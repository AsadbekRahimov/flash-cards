import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { ofetch } from 'ofetch'
import { BLOB_TIMEOUT_MS, createApiClient, onNetworkSignal, RETRY_DELAY_MS, type NetworkSignal } from '../client'

vi.mock('ofetch', () => ({ ofetch: vi.fn() }))

/*
 * The one quiet repeat (`RequestOptions.retry`): a deploy takes the app away for ~45 s (502 / 503 of nginx and Cloudflare), a mobile
 * network drops a reply. A GET repeats by default, a write only when it is marked; the screen hears `failed` only if the repeat failed.
 */

/** What ofetch throws for an error status: a FetchError with the parsed body in `data` (a proxy page has none of ours). */
const fetchError = (status: number, data?: unknown) => Object.assign(new Error(`HTTP ${status}`), { response: { status }, data })
const lost = () => new TypeError('Failed to fetch')

const client = () => createApiClient({ getToken: () => 'jwt', onUnauthorized: async () => '' })
const calls = (): number => vi.mocked(ofetch).mock.calls.length

let signals: NetworkSignal[] = []
let stop: () => void

beforeEach(() => {
  vi.mocked(ofetch).mockReset()
  vi.useFakeTimers()
  signals = []
  stop = onNetworkSignal((s) => signals.push(s))
})
afterEach(() => {
  stop()
  vi.useRealTimers()
})

describe('api client - the quiet repeat', () => {
  it.each([
    ['a lost connection', lost()],
    ['a 502 of the proxy', fetchError(502)],
    ['a 503 of the proxy', fetchError(503, '<html>')],
    ['a 504 of the proxy', fetchError(504)],
  ])('repeats a GET once after %s, after the pause, and gives the second answer', async (_name, failure) => {
    vi.mocked(ofetch).mockRejectedValueOnce(failure).mockResolvedValueOnce({ ok: true } as never)

    const result = client().get('/today')
    await vi.advanceTimersByTimeAsync(RETRY_DELAY_MS - 1)
    expect(calls()).toBe(1)
    await vi.advanceTimersByTimeAsync(1)

    await expect(result).resolves.toEqual({ ok: true })
    expect(calls()).toBe(2)
    // Nothing was said about the connection but "reached".
    expect(signals).toEqual([{ outcome: 'reached', method: 'GET' }])
  })

  it('says `failed` only when the repeat fails too, and repeats no more than once', async () => {
    vi.mocked(ofetch).mockRejectedValue(lost())

    const result = client().get('/today').catch((e: unknown) => e)
    await vi.advanceTimersByTimeAsync(RETRY_DELAY_MS)
    await vi.advanceTimersByTimeAsync(RETRY_DELAY_MS * 3)

    expect(await result).toMatchObject({ kind: 'network' })
    expect(calls()).toBe(2)
    expect(signals).toEqual([{ outcome: 'failed', method: 'GET' }])
  })

  it('gives every attempt its own `timeoutMs`', async () => {
    vi.mocked(ofetch).mockImplementation(((_p: string, o: { signal?: AbortSignal }) =>
      new Promise((_res, rej) => o.signal?.addEventListener('abort', () => rej(new DOMException('x', 'AbortError'))))) as never)

    const result = client().get('/x', undefined, { timeoutMs: 8000 }).catch((e: unknown) => e)
    await vi.advanceTimersByTimeAsync(8000 + RETRY_DELAY_MS) // the first one timed out, the pause is over
    expect(calls()).toBe(2)
    await vi.advanceTimersByTimeAsync(7999)
    expect(calls()).toBe(2)
    await vi.advanceTimersByTimeAsync(1)

    expect(await result).toMatchObject({ kind: 'network', code: 'timeout' })
  })

  it.each([
    ['500', fetchError(500, { error: { code: 'server_error', message: 'x' } })],
    ['500 of a proxy', fetchError(500)],
    ['429', fetchError(429, { error: { code: 'rate_limited', message: 'x' } })],
    ['404', fetchError(404, { error: { code: 'nope', message: 'x' } })],
    ['403', fetchError(403, { error: { code: 'cup_unavailable', message: 'x' } })],
    ['422', fetchError(422, { error: { code: 'validation_failed', message: 'x' } })],
    ['our own 503 (a code of the API)', fetchError(503, { error: { code: 'practice_audio_unavailable', message: 'x' } })],
  ])('does not repeat %s', async (_name, failure) => {
    vi.mocked(ofetch).mockRejectedValue(failure)

    await expect(client().get('/x')).rejects.toBeTruthy()
    await vi.advanceTimersByTimeAsync(RETRY_DELAY_MS * 2)

    expect(calls()).toBe(1)
  })

  it('does not repeat what the caller dropped, and the pause is cut short by the drop', async () => {
    const controller = new AbortController()
    vi.mocked(ofetch).mockRejectedValue(lost())

    const result = client().get('/x', undefined, { signal: controller.signal }).catch((e: unknown) => e)
    await vi.advanceTimersByTimeAsync(10) // the first attempt failed, the pause is on
    controller.abort()

    expect(await result).toMatchObject({ kind: 'network', code: 'aborted' })
    await vi.advanceTimersByTimeAsync(RETRY_DELAY_MS * 2)
    expect(calls()).toBe(1)
  })

  it('`retry: false` turns it off for a GET', async () => {
    vi.mocked(ofetch).mockRejectedValue(lost())

    await expect(client().get('/x', undefined, { retry: false })).rejects.toBeTruthy()
    await vi.advanceTimersByTimeAsync(RETRY_DELAY_MS * 2)

    expect(calls()).toBe(1)
  })

  it('does not repeat a write that is not marked, repeats a marked one once', async () => {
    vi.mocked(ofetch).mockRejectedValue(lost())
    await expect(client().post('/x', { a: 1 })).rejects.toBeTruthy()
    await vi.advanceTimersByTimeAsync(RETRY_DELAY_MS * 2)
    expect(calls()).toBe(1)

    vi.mocked(ofetch).mockReset()
    vi.mocked(ofetch).mockRejectedValueOnce(fetchError(502)).mockResolvedValueOnce({ ok: true } as never)
    const result = client().post('/x', { request_id: 'r1' }, { retry: true })
    await vi.advanceTimersByTimeAsync(RETRY_DELAY_MS)

    await expect(result).resolves.toEqual({ ok: true })
    expect(calls()).toBe(2)
    expect(vi.mocked(ofetch).mock.calls[0]?.[1]).toMatchObject({ method: 'POST', body: { request_id: 'r1' } })
    expect(vi.mocked(ofetch).mock.calls[1]?.[1]).toMatchObject({ method: 'POST', body: { request_id: 'r1' } })
  })

  it('a marked write that fails twice ends as the error of the second try', async () => {
    vi.mocked(ofetch).mockRejectedValue(fetchError(503))

    const result = client().post('/x', {}, { retry: true }).catch((e: unknown) => e)
    await vi.advanceTimersByTimeAsync(RETRY_DELAY_MS * 4)

    expect(await result).toMatchObject({ kind: 'server', status: 503 })
    expect(calls()).toBe(2)
  })

  it('repeats a marked POST after a 502 without our code, with the same body', async () => {
    vi.mocked(ofetch).mockRejectedValueOnce(fetchError(502, '<html>bad gateway</html>')).mockResolvedValueOnce({ ok: true } as never)

    const result = client().post('/practice/sessions/7/answer', { request_id: 'r9' }, { retry: true })
    await vi.advanceTimersByTimeAsync(RETRY_DELAY_MS)

    await expect(result).resolves.toEqual({ ok: true })
    expect(vi.mocked(ofetch).mock.calls.map((c) => (c[1] as { body: unknown }).body)).toEqual([{ request_id: 'r9' }, { request_id: 'r9' }])
  })

  it('the chain: lost connection, the repeat, a 401, the refresh, the third try', async () => {
    let token = 'old'
    const onUnauthorized = vi.fn(async () => (token = 'new'))
    vi.mocked(ofetch)
      .mockRejectedValueOnce(lost())
      .mockRejectedValueOnce(fetchError(401, { error: { code: 'invalid_token', message: 'x' } }))
      .mockResolvedValueOnce({ ok: true } as never)

    const result = createApiClient({ getToken: () => token, onUnauthorized }).post('/x', { request_id: 'r1' }, { retry: true })
    await vi.advanceTimersByTimeAsync(RETRY_DELAY_MS)

    await expect(result).resolves.toEqual({ ok: true })
    expect(onUnauthorized).toHaveBeenCalledTimes(1)
    expect(calls()).toBe(3)
    expect((vi.mocked(ofetch).mock.calls[2]![1] as { headers: Record<string, string> }).headers.Authorization).toBe('Bearer new')
  })

  it('the refresh of a 401 is another mechanism: it still happens after a repeat, and does not count as one', async () => {
    let token = 'old'
    const c = createApiClient({ getToken: () => token, onUnauthorized: async () => (token = 'new') })
    vi.mocked(ofetch)
      .mockRejectedValueOnce(lost())
      .mockRejectedValueOnce(fetchError(401, { error: { code: 'invalid_token', message: 'x' } }))
      .mockResolvedValueOnce({ ok: true } as never)

    const result = c.get('/x')
    await vi.advanceTimersByTimeAsync(RETRY_DELAY_MS)

    await expect(result).resolves.toEqual({ ok: true })
    expect(calls()).toBe(3)
  })
})

describe('api client - the quiet repeat of a clip', () => {
  const fetchMock = vi.fn()
  beforeEach(() => {
    fetchMock.mockReset()
    vi.stubGlobal('fetch', fetchMock)
  })
  afterEach(() => vi.unstubAllGlobals())

  it('repeats the request for a clip only once', async () => {
    fetchMock
      .mockRejectedValueOnce(lost())
      .mockResolvedValueOnce(new Response('bad gateway', { status: 502 }))
      .mockResolvedValueOnce(new Response(new Blob(['x'], { type: 'audio/mpeg' }), { status: 200 }))

    // a lost connection, then a 502 of the proxy: the second try failed too, and that is the end (one repeat, not two)
    const result = client().getBlob('/practice/sessions/7/audio/e1').catch((e: unknown) => e)
    await vi.advanceTimersByTimeAsync(RETRY_DELAY_MS * 4)

    expect(await result).toMatchObject({ kind: 'server', status: 502 })
    expect(fetchMock).toHaveBeenCalledTimes(2)
  })

  it('one budget of BLOB_TIMEOUT_MS for both tries: a request lost early gets the rest of it, a request that used it all is not repeated', async () => {
    const hang = (_url: string, { signal }: { signal: AbortSignal }) =>
      new Promise((_resolve, reject) => signal.addEventListener('abort', () => reject(new DOMException('aborted', 'AbortError'))))

    // lost at once: the second try has 15 s - 1.5 s, and the end comes at 15 s in all
    fetchMock.mockRejectedValueOnce(lost()).mockImplementationOnce(hang)
    const early = client().getBlob('/practice/sessions/7/audio/e1').catch((e: unknown) => e)
    await vi.advanceTimersByTimeAsync(RETRY_DELAY_MS)
    expect(fetchMock).toHaveBeenCalledTimes(2)
    await vi.advanceTimersByTimeAsync(BLOB_TIMEOUT_MS - RETRY_DELAY_MS - 1)
    expect(fetchMock.mock.calls[1]![1].signal.aborted).toBe(false)
    await vi.advanceTimersByTimeAsync(1)
    expect(await early).toMatchObject({ kind: 'network' })

    // hung for the whole budget: nothing is left after the pause, no second try
    fetchMock.mockReset()
    fetchMock.mockImplementation(hang)
    const late = client().getBlob('/practice/sessions/7/audio/e1').catch((e: unknown) => e)
    await vi.advanceTimersByTimeAsync(BLOB_TIMEOUT_MS + RETRY_DELAY_MS * 2)
    expect(await late).toMatchObject({ kind: 'network' })
    expect(fetchMock).toHaveBeenCalledTimes(1)
  })

  it('gives the clip of the second try', async () => {
    fetchMock
      .mockResolvedValueOnce(new Response('', { status: 503 }))
      .mockResolvedValueOnce(new Response(new Blob(['x'], { type: 'audio/mpeg' }), { status: 200 }))

    const result = client().getBlob('/practice/sessions/7/audio/e1')
    await vi.advanceTimersByTimeAsync(RETRY_DELAY_MS)

    expect(await result).toBeInstanceOf(Blob)
  })

  it('does not repeat our own 503 (`practice_audio_unavailable`) or a dropped load', async () => {
    fetchMock.mockResolvedValue(
      new Response(JSON.stringify({ error: { code: 'practice_audio_unavailable', message: 'x' } }), { status: 503, headers: { 'content-type': 'application/json' } }),
    )
    await expect(client().getBlob('/practice/sessions/7/audio/e1')).rejects.toMatchObject({ code: 'practice_audio_unavailable' })
    await vi.advanceTimersByTimeAsync(RETRY_DELAY_MS * 2)
    expect(fetchMock).toHaveBeenCalledTimes(1)

    fetchMock.mockReset()
    fetchMock.mockRejectedValue(lost())
    const controller = new AbortController()
    const result = client().getBlob('/practice/sessions/7/audio/e1', controller.signal).catch((e: unknown) => e)
    await vi.advanceTimersByTimeAsync(10)
    controller.abort()
    await result
    await vi.advanceTimersByTimeAsync(RETRY_DELAY_MS * 2)
    expect(fetchMock).toHaveBeenCalledTimes(1)
  })
})
