import { computed, getCurrentScope, onScopeDispose, ref, toRaw, type InjectionKey } from 'vue'
import { api } from '@/api'
import { RemoteAudio, type ClipBody } from '@/api/remoteAudio'
import { usePracticeStore, type AudioSlot, type AudioState } from '@/stores/practice'

/**
 * Fetches a clip by the `audio_url` of an element; the signal fires when the load is dropped. The bytes (a `Blob`), or the public
 * address of a word on R2 that the client has already loaded into the cache of the device (`RemoteAudio`, docs/26 §9.9).
 */
export type ClipFetcher = (url: string, signal?: AbortSignal) => Promise<ClipBody>

/**
 * Where the mode component finds the clips of the screen it is drawn on. A battle gives the recordings that the room has already
 * loaded before it goes to the network, and every "Retry" of the round - the one of the screen and the one of the dictation itself -
 * must play THAT clip, not fetch another copy; the solo session provides nothing, and the component takes the endpoint of a session.
 */
export const PRACTICE_CLIP_SOURCE: InjectionKey<ClipFetcher> = Symbol('practice-clip-source')

/**
 * What belongs to a slot but is not shown: which clip it holds, which load is the newest, what is playing. Kept by
 * slot, so that every `usePracticeAudio()` over the same slot (the screen that loads, the component that plays) works
 * with one clip.
 */
interface SlotRuntime {
  url: string | null
  seq: number
  player: HTMLAudioElement | null
  /** Stops the request of the load that is on its way: a load that nobody waits for any more must not keep a connection. */
  controller: AbortController | null
}

const runtimes = new WeakMap<AudioSlot, SlotRuntime>()

function runtimeOf(slot: AudioSlot): SlotRuntime {
  const key = toRaw(slot)
  let runtime = runtimes.get(key)
  if (!runtime) {
    runtime = { url: null, seq: 0, player: null, controller: null }
    runtimes.set(key, runtime)
  }
  return runtime
}

/** The load on its way is dropped: its request is stopped (the reply, if one still comes, is ignored by `seq`). */
function stopLoad(runtime: SlotRuntime): void {
  const controller = runtime.controller
  runtime.controller = null
  controller?.abort()
}

function stopPlayer(runtime: SlotRuntime): void {
  const player = runtime.player
  runtime.player = null
  if (player === null) return
  try {
    player.pause()
  } catch {
    // best effort: the clip is being dropped anyway
  }
}

/** Gives a `blob:` URL back to the browser; the public address of a word on R2 has nothing to give back. */
export function revokeSource(source: string | null): void {
  if (source !== null && source.startsWith('blob:')) URL.revokeObjectURL(source)
}

export interface PracticeAudioOptions {
  /** Where the clip lives; the practice store's `audio` by default. A battle keeps one slot per clip. */
  slot?: AudioSlot
  /**
   * Fetches the clip by the `audio_url` of an element; the solo endpoint by default (`api.battles.audioBlob` for a battle).
   * The signal fires when the load is dropped (`revoke()`, a newer `load()`): a function that can stop its request should.
   */
  fetchBlob?: ClipFetcher
}

/**
 * The clip of a dictation (docs/16 §10.2, §11.5).
 *
 * The recording is behind the learner's token, so it is fetched with `fetch` + `Authorization` (`api.practice.audioBlob`)
 * and played from a `blob:` URL; the server never gives a link of THIS server that works without it. A word on R2 is a public
 * file: the endpoint answers its public address, the client loads it into an `<audio>` (never with `fetch`, never with the
 * token) and plays that address (docs/26 §9.9); the slot then holds the address instead of a `blob:` URL. Nothing is read aloud by the
 * browser: the text of the task is not on the device, so there is nothing to give a speech synthesizer — Web Speech is
 * not used here and must not be (the dictation would be solved by the machine).
 *
 * - `load(url)` — fetch the clip of an element (once per URL; `force` loads it again, e.g. "Retry"). The state goes
 *   `loading` → `ready` | `failed`; a clip that does not come within 15 s (the client's limit, shared by its quiet repeat; a clip on R2 that cannot be loaded gets one more try after 1 s) is `failed` too, so the
 *   screen offers "Retry" / "Replace the task" instead of waiting for ever. A load that is overtaken by a newer one is
 *   dropped, and its request is stopped.
 * - `play()` — call it straight from the tap handler: the `<audio>` is created there, which keeps the gesture on iOS.
 *   Every press starts the clip from the beginning. Returns false when nothing could be played.
 * - `revoke()` — gives the `blob:` URL back and empties the slot (the element changed, the screen is left); a clip that is
 *   still coming is not waited for: its request is stopped.
 *
 * The slot is a reactive `{ state, blobUrl }`: the screen reads `state` to show the loading and the failure, the
 * component reads it to enable its button.
 */
export function usePracticeAudio(options: PracticeAudioOptions = {}) {
  const slot: AudioSlot = options.slot ?? usePracticeStore().audio
  const fetchBlob = options.fetchBlob ?? ((url: string, signal?: AbortSignal) => api.practice.audioBlob(url, signal))
  const runtime = runtimeOf(slot)
  const playing = ref(false)

  const state = computed((): AudioState => slot.state)
  const blobUrl = computed((): string | null => slot.blobUrl)

  function release(): void {
    stopPlayer(runtime)
    playing.value = false
    revokeSource(slot.blobUrl)
    slot.blobUrl = null
  }

  async function load(url: string, { force = false }: { force?: boolean } = {}): Promise<void> {
    if (!force && runtime.url === url && (slot.state === 'loading' || slot.state === 'ready')) return

    const seq = ++runtime.seq
    runtime.url = url
    stopLoad(runtime) // the load this one replaces has nobody to wait for it
    const controller = new AbortController()
    runtime.controller = controller
    release()
    slot.state = 'loading'
    try {
      const body = await fetchBlob(url, controller.signal)
      // A newer load (another element, "Retry") or `revoke()` has taken over: this clip is nobody's.
      if (seq !== runtime.seq) return
      if (body instanceof RemoteAudio) {
        slot.blobUrl = body.url
      } else {
        if (body.size === 0) throw new Error('empty clip')
        slot.blobUrl = URL.createObjectURL(body)
      }
      slot.state = 'ready'
    } catch {
      if (seq !== runtime.seq) return
      slot.state = 'failed'
    } finally {
      if (runtime.controller === controller) runtime.controller = null
    }
  }

  /** Not async on purpose: the `<audio>` must be created and started in the same turn as the tap. */
  function play(): Promise<boolean> {
    const source = slot.blobUrl
    if (slot.state !== 'ready' || source === null) return Promise.resolve(false)

    stopPlayer(runtime)
    const player = new Audio(source)
    runtime.player = player
    playing.value = true
    player.addEventListener('ended', () => {
      if (runtime.player === player) playing.value = false
    })
    player.addEventListener('error', () => {
      if (runtime.player !== player) return
      playing.value = false
      slot.state = 'failed'
    })

    return Promise.resolve(player.play()).then(
      () => true,
      (error: unknown) => {
        // `pause()` of a newer press (or of `revoke()`) interrupts this one: not a fault of the clip.
        if (runtime.player !== player || (error as Error | null)?.name === 'AbortError') return false
        playing.value = false
        slot.state = 'failed'
        return false
      },
    )
  }

  function revoke(): void {
    runtime.seq += 1
    runtime.url = null
    stopLoad(runtime) // the screen is left: a clip that is still coming is not waited for
    release()
    slot.state = 'idle'
  }

  // The screen that ends stops what it was playing; the clip itself stays for whoever holds the slot.
  if (getCurrentScope()) {
    onScopeDispose(() => {
      stopPlayer(runtime)
      playing.value = false
    })
  }

  return { state, blobUrl, playing, load, play, revoke }
}
