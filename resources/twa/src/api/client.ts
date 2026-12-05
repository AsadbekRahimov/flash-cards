import { ofetch, type FetchError } from 'ofetch'
import { getLocale } from '@/i18n'
import { probeRemoteAudioOnce, REMOTE_AUDIO_FAILED, RemoteAudio, RemoteAudioError, remoteAudioUrl, type ClipBody } from './remoteAudio'

/**
 * Categorizes failures from the TWA API so views can render different
 * states (retry button for network, "closed" message for 410, etc.).
 */
export class ApiClientError extends Error {
  constructor(
    public readonly kind:
      | 'network'      // connectivity / CORS / fetch threw
      | 'unauthorized' // 401 — JWT invalid/expired
      | 'forbidden'    // 403 — policy / not a group member
      | 'gone'         // 410 — session closed
      | 'not_found'    // 404
      | 'conflict'     // 409 — already answered / results not ready yet
      | 'validation'   // 422
      | 'rate_limited' // 429
      | 'server'       // 5xx
      | 'unknown',
    public readonly status: number,
    public readonly code: string,
    message: string,
    public readonly raw?: unknown,
    /**
     * `error.details` of the envelope (docs/04 A.6, docs/16 §7.6): the fields a client needs for some codes
     * (`practice_session_active`, `answer_already_accepted`, …); null when the server sent none.
     */
    public readonly details: Record<string, unknown> | null = null,
  ) {
    super(message)
    this.name = 'ApiClientError'
  }
}

export interface ClientOptions {
  baseURL?: string
  /** Returns the currently-cached JWT, or '' if unauthenticated. */
  getToken: () => string
  /**
   * Called when the server returns 401. If the returned promise resolves
   * with a fresh token, the request is retried once. If it rejects or
   * resolves with '', the original 401 is propagated. Concurrent 401s share
   * one call (single-flight). On failure the implementation clears the stored token.
   */
  onUnauthorized: () => Promise<string>
}

/**
 * How long a clip may take, from the request to the last byte. A request that hangs is given up like a lost connection
 * (a `network` error), so that the dictation offers "Retry" / "Replace the task" instead of a spinner for ever (docs/15 §3.4:
 * the sound never blocks the screen).
 */
export const BLOB_TIMEOUT_MS = 15_000

/** What a caller may ask of a JSON request besides its path and body. */
export interface RequestOptions {
  /**
   * Gives the request up after this many milliseconds, the headers and the body alike: it ends as a `network` error with the code
   * `timeout`, the very one a lost connection ends as, so every caller that knows what to do after a lost connection (the poll of a
   * battle slows down, an answer is sent again with its own `request_id`) does it for a request that hangs, too. Without it a JSON request
   * has no limit of its own - the solo practice and the rest of the app are not touched; the battle names its limits in `api/index.ts`.
   */
  timeoutMs?: number
  /**
   * Drops the request when it fires (a newer search has replaced it, the screen was left): it ends as a `network` error with the code
   * `aborted`, which says nothing about the connection - the screen "Нет соединения" is not told (`onNetworkSignal`), no token is
   * refreshed, and the caller, which dropped it itself, ignores it. A signal that has fired already sends nothing.
   */
  signal?: AbortSignal
  /**
   * A best-effort read of the screen that does without it (the achievements of the profile, "my cups" of "Today", a poll, a refresh after
   * an action): its loss to the network is not the loss of the screen, so it never tells the screen "Нет соединения" that it `failed`
   * (`onNetworkSignal`) - only that it `reached` the server, which is just as true of it. The caller keeps swallowing its failure.
   */
  background?: boolean
  /**
   * The one quiet repeat of a request that was lost to the network (a `network` error, the `timeout` too) or answered 502 / 503 / 504 by a
   * proxy (no code of ours in the body; our own 503, `practice_audio_unavailable`, is the server's word and is not repeated). It covers
   * a short hiccup (a mobile network drops a reply, the proxy blinks for a second), not a whole deploy. Rules: docs/04 A.6. Default: a GET repeats, anything else does not. `true` on a write says
   * the server counts it once per `request_id` (a repeat is safe); `false` on a GET: it has a rhythm of its own (a poll). The pause
   * is `RETRY_DELAY_MS`, the `timeoutMs` limit is every attempt's own, and the screen hears of `failed` only if the repeat failed too.
   */
  retry?: boolean
}

/** The pause before the quiet repeat (`RequestOptions.retry`): the length of a short hiccup of the proxy, not of a deploy. */
export const RETRY_DELAY_MS = 1_500

/** The code of the `network` error of a request the caller dropped (`RequestOptions.signal`). */
export const REQUEST_ABORTED = 'aborted'

/**
 * What a JSON request says about the connection (docs/40 §2.6, F5 "Нет сети"): `failed` - it ended as a `network` error (fetch threw, the
 * time ran out), `reached` - the server answered, with any status. `navigator.onLine` is not to be trusted, so the screen "Нет соединения"
 * listens to this too (`composables/useOnline.ts`). `method` lets the listener tell a load (GET) from an action. A background request
 * (`RequestOptions.background`) never says `failed`.
 */
export interface NetworkSignal {
  outcome: 'failed' | 'reached'
  method: 'GET' | 'POST' | 'PATCH' | 'PUT' | 'DELETE'
}

const networkListeners = new Set<(signal: NetworkSignal) => void>()

/** Listens to every JSON request of the API (not the clips, not the keepalive analytics); returns the function that stops it. */
export function onNetworkSignal(listener: (signal: NetworkSignal) => void): () => void {
  networkListeners.add(listener)
  return () => {
    networkListeners.delete(listener)
  }
}

function signal(outcome: NetworkSignal['outcome'], method: NetworkSignal['method']): void {
  for (const listener of [...networkListeners]) listener({ outcome, method })
}

/** The refresh in flight, shared by every request that got a 401 meanwhile. */
let refreshing: Promise<string> | null = null

function refreshToken(refresh: () => Promise<string>): Promise<string> {
  if (!refreshing) {
    const p: Promise<string> = refresh().finally(() => {
      if (refreshing === p) refreshing = null
    })
    refreshing = p
  }
  return refreshing
}

export function createApiClient(opts: ClientOptions) {
  const baseURL = opts.baseURL ?? '/api/twa'

  /**
   * After a 401: the token somebody else has refreshed while the request was in flight, else a fresh one from
   * `onUnauthorized` (single-flight). '' = give up and let the 401 through.
   */
  async function freshToken(sentToken: string): Promise<string> {
    const current = opts.getToken()
    return current && current !== sentToken ? current : await refreshToken(opts.onUnauthorized).catch(() => '')
  }

  async function request<T>(
    path: string,
    init: {
      method?: 'GET' | 'POST' | 'PATCH' | 'PUT' | 'DELETE'
      body?: Record<string, unknown>
      query?: Record<string, unknown>
      withAuth?: boolean
      _retry?: boolean
      /** The quiet repeat (`RequestOptions.retry`) has been made already: not a second one. Not the `_retry` of the 401. */
      _again?: boolean
    } & RequestOptions = {},
  ): Promise<T> {
    const withAuth = init.withAuth ?? true
    // The server picks the language of validation/error texts: by the learner when authenticated,
    // by this header on /auth.
    const headers: Record<string, string> = { Accept: 'application/json', 'Accept-Language': getLocale() }
    const sentToken = withAuth ? opts.getToken() : ''
    if (sentToken) headers.Authorization = `Bearer ${sentToken}`

    // A request the caller has dropped already is not sent at all.
    const callerSignal = init.signal
    if (callerSignal?.aborted) throw aborted()

    // A request with a limit is stopped by a timer of its own: `ofetch` has a `timeout` option, but it lets go of the timer as soon as the
    // headers are in, and a body that hangs would hang the caller (the poll of a battle waits for its reply before it asks again).
    const controller = init.timeoutMs !== undefined || callerSignal !== undefined ? new AbortController() : null
    let timedOut = false
    const timer =
      controller !== null && init.timeoutMs !== undefined
        ? setTimeout(() => {
            timedOut = true
            controller.abort()
          }, init.timeoutMs)
        : null

    const method = init.method ?? 'GET'
    const drop = (): void => controller?.abort()
    callerSignal?.addEventListener('abort', drop, { once: true })
    try {
      const result = await ofetch<T>(path, {
        baseURL,
        method,
        headers,
        body: init.body,
        query: init.query,
        ...(controller !== null ? { signal: controller.signal } : {}),
      })
      signal('reached', method)
      return result
    } catch (err) {
      // The limit has done its work: a refresh of the token (below) must not be counted against it.
      if (timer !== null) clearTimeout(timer)
      // Dropped by the caller: not a word about the connection, nothing to refresh.
      if (callerSignal?.aborted && !timedOut) throw aborted(err)
      const apiErr = timedOut ? new ApiClientError('network', 0, 'timeout', 'The request timed out', err) : mapError(err)
      // The quiet repeat: nothing is said about the connection yet, the screen hears of it only if this one fails too.
      if (init._again !== true && isRepeatable(apiErr, method, init.retry)) {
        if (!(await pause(RETRY_DELAY_MS, callerSignal))) throw aborted(err)
        return request<T>(path, { ...init, _again: true })
      }
      if (apiErr.kind !== 'network') signal('reached', method)
      else if (init.background !== true) signal('failed', method)
      if (apiErr.kind === 'unauthorized' && withAuth && !init._retry) {
        const fresh = await freshToken(sentToken)
        if (fresh) {
          return request<T>(path, { ...init, _retry: true })
        }
      }
      throw apiErr
    } finally {
      if (timer !== null) clearTimeout(timer)
      callerSignal?.removeEventListener('abort', drop)
    }
  }

  /**
   * The address of a file the server named in an answer (`audio_url` is `/api/twa/practice/sessions/7/audio/eK7…`),
   * relative to `baseURL`. Only a path of this very origin under the API prefix is accepted: the token goes in the
   * header of this request, so an absolute URL from a response (or a path that climbs out of the prefix) must never
   * be followed.
   */
  function localPath(path: string): string {
    const rest = path.startsWith(`${baseURL}/`) ? path.slice(baseURL.length) : path
    // eslint-disable-next-line no-control-regex
    if (!rest.startsWith('/') || rest.startsWith('//') || rest.includes('\\') || /[\u0000-\u001f\u007f]/.test(rest) || rest.split('/').includes('..')) {
      throw new ApiClientError('unknown', 0, 'invalid_path', 'Not a path of the API')
    }
    return rest
  }

  /**
   * An authenticated GET of a binary body (the audio of a dictation). Plain `fetch` with the `Authorization` header:
   * an `<audio src>` cannot carry it, and a blob is what iOS needs to play on a tap anyway. Errors (JSON envelope, 401
   * refresh once) are mapped exactly like `request`.
   *
   * A word on R2 comes as `200 {"url"}` instead of bytes (docs/26 §9.9): the address is loaded by an `<audio>` element
   * (`probeRemoteAudio`, never by `fetch` and never with the token) and given back as a {@link RemoteAudio}; a clip the device
   * cannot load from there is a `network` error with the code `remote_audio_failed`. A JSON 200 without a usable address is a
   * `server` error `bad_audio_location`.
   *
   * The request is stopped after `BLOB_TIMEOUT_MS` - ONE budget for both of its tries (a request lost early is repeated once after
   * `RETRY_DELAY_MS` with what is left of it; none left, no repeat) - or when the caller's `signal` fires (the screen was left, a newer
   * clip is wanted): both end as a `network` error - the headers and the body alike are under the same limit - and the
   * caller, which knows it dropped the load, ignores it.
   */
  async function requestBlob(path: string, signal?: AbortSignal, retried = false, again = false, until: number = Date.now() + BLOB_TIMEOUT_MS): Promise<ClipBody> {
    const url = baseURL + localPath(path)
    const headers: Record<string, string> = { Accept: 'audio/mpeg, application/json;q=0.5', 'Accept-Language': getLocale() }
    const sentToken = opts.getToken()
    if (sentToken) headers.Authorization = `Bearer ${sentToken}`

    const controller = new AbortController()
    const stop = (): void => controller.abort()
    // One budget for both tries of the request: the second gets what is left of it (`until`), so the clip fails after `BLOB_TIMEOUT_MS`, not after two.
    const timer = setTimeout(stop, Math.max(0, until - Date.now()))
    signal?.addEventListener('abort', stop, { once: true })

    let apiErr: ApiClientError | undefined
    let remote: string | null = null
    try {
      // A load that was dropped before it started is not sent at all.
      if (signal?.aborted) throw new Error('The request was cancelled')
      const response = await fetch(url, { headers, credentials: 'omit', signal: controller.signal })
      if (response.ok && !isJson(response)) return await response.blob()
      if (response.ok) {
        remote = remoteAudioUrl(await response.json().catch(() => null))
        if (remote === null) throw new ApiClientError('server', response.status, 'bad_audio_location', 'Not an address of a clip')
      } else {
        apiErr = await errorOf(response)
      }
    } catch (err) {
      apiErr = err instanceof ApiClientError ? err : new ApiClientError('network', 0, 'network', (err as Error)?.message ?? 'Request failed', err)
    } finally {
      clearTimeout(timer)
      signal?.removeEventListener('abort', stop)
    }

    if (remote !== null) return loadRemote(remote, signal)
    apiErr ??= new ApiClientError('unknown', 0, 'unknown', 'Request failed')
    if (apiErr.kind === 'unauthorized' && !retried) {
      const fresh = await freshToken(sentToken)
      if (fresh) return requestBlob(path, signal, true, again) // a refreshed token starts a budget of its own
    }
    // The quiet repeat of the request for the clip (not of the load into the `<audio>`: that has its own, in `loadRemote`).
    if (!again && signal?.aborted !== true && isRepeatable(apiErr, 'GET', undefined)) {
      // Nothing left of the budget after the pause: there is no second try, the error goes now.
      if (until - Date.now() > RETRY_DELAY_MS && (await pause(RETRY_DELAY_MS, signal))) return requestBlob(path, signal, retried, true, until)
    }
    throw apiErr
  }

  /** The clip of a word on R2 is loaded by an `<audio>`, without the token and without `fetch` (docs/26 §9.9). */
  async function loadRemote(url: string, signal?: AbortSignal): Promise<RemoteAudio> {
    try {
      await probeRemoteAudioOnce(url, signal)
    } catch (err) {
      if (err instanceof RemoteAudioError) throw new ApiClientError('network', 0, REMOTE_AUDIO_FAILED, err.message, err)
      throw new ApiClientError('network', 0, 'network', (err as Error)?.message ?? 'Request failed', err)
    }
    return new RemoteAudio(url)
  }

  /**
   * A POST that may outlive the page: plain `fetch` with `keepalive` (a request started in `pagehide` still goes out; `sendBeacon` cannot
   * carry the `Authorization` header). For analytics only: no token - not sent; no refresh of the token on a 401 and no retry - the
   * failure is thrown and the caller swallows it.
   */
  async function postKeepalive(path: string, body: Record<string, unknown>): Promise<void> {
    const token = opts.getToken()
    if (!token) throw new ApiClientError('unauthorized', 401, 'missing_token', 'Not authenticated')
    let response: Response
    try {
      response = await fetch(baseURL + localPath(path), {
        method: 'POST',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', Authorization: `Bearer ${token}` },
        body: JSON.stringify(body),
        credentials: 'omit',
        keepalive: true,
      })
    } catch (err) {
      throw new ApiClientError('network', 0, 'network', (err as Error)?.message ?? 'Request failed', err)
    }
    if (!response.ok) throw await errorOf(response)
  }

  return {
    get: <T>(path: string, query?: Record<string, unknown>, options?: RequestOptions) =>
      request<T>(path, { method: 'GET', query, ...options }),
    post: <T>(path: string, body?: Record<string, unknown>, options?: RequestOptions) =>
      request<T>(path, { method: 'POST', body, ...options }),
    patch: <T>(path: string, body?: Record<string, unknown>) =>
      request<T>(path, { method: 'PATCH', body }),
    put: <T>(path: string, body?: Record<string, unknown>) =>
      request<T>(path, { method: 'PUT', body }),
    delete: <T>(path: string) => request<T>(path, { method: 'DELETE' }),
    /** Unauthenticated POST — used only for /auth. */
    postPublic: <T>(path: string, body: Record<string, unknown>) =>
      request<T>(path, { method: 'POST', body, withAuth: false }),
    /**
     * Authenticated GET of a file (audio): the body as a `Blob`, or a {@link RemoteAudio} for a word on R2 (docs/26 §9.9).
     * `path` may carry the `/api/twa` prefix, as `audio_url` does. Gives up after `BLOB_TIMEOUT_MS` in all (the quiet repeat shares that budget), or
     * when `signal` fires: a `network` error either way. A clip on R2 that the `<audio>` cannot load is tried once more after
     * `REMOTE_PROBE_RETRY_MS` (the probe has its own time, on top).
     */
    getBlob: (path: string, signal?: AbortSignal) => requestBlob(path, signal),
    /** Fire-and-forget POST that survives the closing of the page (`keepalive`); no token refresh, no retry. */
    postKeepalive: (path: string, body: Record<string, unknown>) => postKeepalive(path, body),
  }
}

/** Waits `ms`; false when `signal` fired meanwhile (or before): whoever dropped the request does not want its repeat. */
function pause(ms: number, signal?: AbortSignal): Promise<boolean> {
  if (signal?.aborted) return Promise.resolve(false)
  return new Promise<boolean>((resolve) => {
    const onAbort = (): void => {
      clearTimeout(timer)
      resolve(false)
    }
    const timer = setTimeout(() => {
      signal?.removeEventListener('abort', onAbort)
      resolve(true)
    }, ms)
    signal?.addEventListener('abort', onAbort, { once: true })
  })
}

/** Errors whose body is the envelope of OUR API (an `error.code`): the server's own word, as opposed to a page of a proxy. */
const enveloped = new WeakSet<ApiClientError>()

/**
 * Is the request worth the one quiet repeat (`RequestOptions.retry`)? A lost connection or a timeout, and a 502 / 503 / 504 that is not
 * ours: nginx and Cloudflare answer without our `error.code`, the application always has one (so `practice_audio_unavailable`, 503, is
 * not repeated). Not 500, not 429, not any 4xx; a request the caller dropped never gets here.
 */
function isRepeatable(err: ApiClientError, method: NetworkSignal['method'], retry: boolean | undefined): boolean {
  if (retry === false || (method !== 'GET' && retry !== true)) return false
  if (err.kind === 'network') return err.code !== REQUEST_ABORTED && err.code !== REMOTE_AUDIO_FAILED
  return err.kind === 'server' && (err.status === 502 || err.status === 503 || err.status === 504) && !enveloped.has(err)
}

function aborted(raw?: unknown): ApiClientError {
  return new ApiClientError('network', 0, REQUEST_ABORTED, 'The request was cancelled', raw)
}

function mapError(err: unknown): ApiClientError {
  const fe = err as FetchError
  const status = Number(fe?.response?.status ?? 0)
  const data = fe?.data as ErrorEnvelope | undefined
  const code = data?.error?.code ?? fe?.statusText ?? 'unknown'
  const message = data?.error?.message ?? fe?.message ?? 'Request failed'

  return errorFromStatus(status, code, message, err, detailsOf(data), typeof data?.error?.code === 'string')
}

/** The answer is JSON (an error envelope, or the address of a clip on R2), not the bytes of a clip. */
function isJson(response: Response): boolean {
  return (response.headers.get('content-type') ?? '').toLowerCase().includes('application/json')
}

/** The answer of an error status read with plain `fetch` (a blob request): the JSON envelope, when there is one. */
async function errorOf(response: Response): Promise<ApiClientError> {
  let data: ErrorEnvelope | undefined
  try {
    data = (await response.json()) as ErrorEnvelope
  } catch {
    // not JSON (a proxy page, an empty body): the status alone tells the kind
  }
  return errorFromStatus(
    response.status,
    data?.error?.code ?? (response.statusText || 'unknown'),
    data?.error?.message ?? `HTTP ${response.status}`,
    response,
    detailsOf(data),
    typeof data?.error?.code === 'string',
  )
}

interface ErrorEnvelope {
  error?: { code?: string; message?: string; details?: unknown }
}

/** `error.details` when it is an object (the envelope never sends a list or a scalar there). */
function detailsOf(data: ErrorEnvelope | null | undefined): Record<string, unknown> | null {
  const details = data?.error?.details
  return typeof details === 'object' && details !== null && !Array.isArray(details) ? (details as Record<string, unknown>) : null
}

function errorFromStatus(
  status: number,
  code: string,
  message: string,
  raw: unknown,
  details: Record<string, unknown> | null,
  hasCode = false,
): ApiClientError {
  const err = build(status, code, message, raw, details)
  if (hasCode) enveloped.add(err)
  return err
}

function build(
  status: number,
  code: string,
  message: string,
  raw: unknown,
  details: Record<string, unknown> | null,
): ApiClientError {
  if (status === 0) return new ApiClientError('network', 0, code, message, raw, details)
  if (status === 401) return new ApiClientError('unauthorized', 401, code, message, raw, details)
  if (status === 403) return new ApiClientError('forbidden', 403, code, message, raw, details)
  if (status === 404) return new ApiClientError('not_found', 404, code, message, raw, details)
  if (status === 409) return new ApiClientError('conflict', 409, code, message, raw, details)
  if (status === 410) return new ApiClientError('gone', 410, code, message, raw, details)
  if (status === 422) return new ApiClientError('validation', 422, code, message, raw, details)
  if (status === 429) return new ApiClientError('rate_limited', 429, code, message, raw, details)
  if (status >= 500) return new ApiClientError('server', status, code, message, raw, details)
  return new ApiClientError('unknown', status, code, message, raw, details)
}
