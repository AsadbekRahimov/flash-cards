import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { ofetch } from 'ofetch'
import { createApiClient, onNetworkSignal, RETRY_DELAY_MS, type NetworkSignal } from '../client'

vi.mock('ofetch', () => ({ ofetch: vi.fn() }))

const client = () => createApiClient({ getToken: () => 'jwt', onUnauthorized: async () => '' })
const fetchFailed = () => Object.assign(new TypeError('Failed to fetch'), { response: undefined })
const status = (code: number) => Object.assign(new Error(String(code)), { response: { status: code }, data: {} })

describe('api client — what a request says about the connection (F5, docs/40 §2.6)', () => {
  let signals: NetworkSignal[]
  let stop: () => void

  beforeEach(() => {
    vi.mocked(ofetch).mockReset()
    signals = []
    stop = onNetworkSignal((s) => signals.push(s))
  })
  afterEach(() => {
    stop()
    vi.useRealTimers()
  })

  /** A GET is repeated once after a lost connection or a 502 / 503 / 504 (`RequestOptions.retry`): it ends after the pause and the second try. */
  async function ended(request: Promise<unknown>): Promise<unknown> {
    const outcome = request.then(() => undefined, (e: unknown) => e)
    await vi.advanceTimersByTimeAsync(RETRY_DELAY_MS)
    return outcome
  }

  it('a request the server answered has reached it, an error status included', async () => {
    vi.mocked(ofetch).mockResolvedValueOnce({} as never)
    await client().get('/today')
    vi.mocked(ofetch).mockRejectedValueOnce(status(422))
    await expect(client().post('/me/course', { slug: 'x' })).rejects.toMatchObject({ kind: 'validation' })

    expect(signals).toEqual([
      { outcome: 'reached', method: 'GET' },
      { outcome: 'reached', method: 'POST' },
    ])
  })

  it('a fetch that threw and a request that ran out of time are failures, with their method', async () => {
    vi.useFakeTimers()
    vi.mocked(ofetch).mockRejectedValue(fetchFailed())
    expect(await ended(client().get('/today'))).toMatchObject({ kind: 'network' })
    vi.mocked(ofetch).mockRejectedValueOnce(fetchFailed())
    await expect(client().put('/words/1/note', { note: null })).rejects.toMatchObject({ kind: 'network' })

    expect(signals).toEqual([
      { outcome: 'failed', method: 'GET' },
      { outcome: 'failed', method: 'PUT' },
    ])
  })

  it('a background read lost to the network says nothing of a failure; one that reached the server says so', async () => {
    vi.useFakeTimers()
    vi.mocked(ofetch).mockRejectedValue(fetchFailed())
    expect(await ended(client().get('/cups', undefined, { background: true }))).toMatchObject({ kind: 'network' })
    vi.mocked(ofetch).mockRejectedValue(status(503))
    expect(await ended(client().get('/achievements', undefined, { background: true }))).toMatchObject({ kind: 'server' })
    vi.mocked(ofetch).mockReset()
    vi.mocked(ofetch).mockResolvedValueOnce({} as never)
    await client().get('/referrals', undefined, { background: true })

    expect(signals).toEqual([
      { outcome: 'reached', method: 'GET' },
      { outcome: 'reached', method: 'GET' },
    ])
  })

  it('a background read that ran out of its time is no failure of the screen either; the main load is', async () => {
    vi.useFakeTimers()
    try {
      vi.mocked(ofetch).mockImplementation((_path, opts) => new Promise((_resolve, reject) => {
        ;(opts as { signal?: AbortSignal }).signal?.addEventListener('abort', () => reject(new Error('aborted')))
      }) as never)
      const background = expect(client().get('/practice/battles/1/poll', undefined, { timeoutMs: 100, background: true })).rejects.toMatchObject({ code: 'timeout' })
      const main = expect(client().get('/today', undefined, { timeoutMs: 100 })).rejects.toMatchObject({ code: 'timeout' })
      // each ran out of its time, waited, and ran out of it once more (the repeat has a limit of its own)
      await vi.advanceTimersByTimeAsync(100 + RETRY_DELAY_MS + 100)
      await background
      await main
    } finally {
      vi.useRealTimers()
    }

    expect(signals).toEqual([{ outcome: 'failed', method: 'GET' }])
  })

  it('a listener that stopped hears nothing more', async () => {
    stop()
    vi.mocked(ofetch).mockResolvedValueOnce({} as never)
    await client().get('/today')

    expect(signals).toEqual([])
  })
})
