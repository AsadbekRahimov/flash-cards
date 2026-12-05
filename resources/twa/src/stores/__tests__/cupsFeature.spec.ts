import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { api } from '@/api'
import { resetCupsInFlight, useCupsStore } from '../cups'
import { useAuthStore } from '../auth'

vi.mock('@/api', () => ({ api: { cups: { list: vi.fn() } } }))

/** `features.cup` of `/auth` (docs/04 A.1): a switched-off cup is not asked for at all. */
describe('cups store - the flag of /auth', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()
    resetCupsInFlight()
  })

  it('does not ask GET /cups when /auth said the cup is off, not even for the list screen', async () => {
    useAuthStore().cupEnabled = false
    const store = useCupsStore()

    await store.load()
    await store.load(true)

    expect(api.cups.list).not.toHaveBeenCalled()
    expect(store.unavailable).toBe(true) // the state a 403 `cup_unavailable` leaves
    expect(store.running).toBeNull()
    expect(store.hasAny).toBe(false)
  })

  it.each([true, null])('asks as before when the flag is %s (on, or not known: an older server)', async (flag) => {
    useAuthStore().cupEnabled = flag
    vi.mocked(api.cups.list).mockResolvedValue({ cups: [] } as never)

    await useCupsStore().load()

    expect(api.cups.list).toHaveBeenCalledTimes(1)
  })
})
