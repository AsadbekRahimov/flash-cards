<script setup lang="ts">
import { computed } from 'vue'
import AppIcon from '@/components/ui/AppIcon.vue'
import ScoreTotals from '@/components/today/ScoreTotals.vue'
import ProgressLine from '@/components/ui/ProgressLine.vue'
import { formatDate } from '@/composables/format'
import { useI18n } from '@/i18n'
import type { ScoreToday, ScoreTodayCount } from '@/api/types'

/**
 * "Today N of 100" of the word points v2 (docs/32 §8.2, docs/04 A.2a `score_today`), drawn as a card of the kit (radius lg, no shadow): the plate with a star,
 * «40 / 100 баллов» with the table (Free / Pro) as a quiet pill, what is left on the right and a thin line. The cap, the points and what
 * is left are the server's (`cap`, `points`, `remaining`); the day is the rating day of the league (Tashkent), so at the cap the card says
 * honestly that no more points come today while the words are still learned, and when the next rating day begins in the learner's
 * time (`day_ends_at` in `timezone`, the zone of `/today`; the phone's without it). `month` (only when the monthly count differs from the
 * weekly one) is one more muted line. The day is over only when both counts are full: a week at its cap while the month still takes
 * points (its own table or sum - a Free week, a Pro month) says "the maximum to the weekly rating, N more to the month".
 *
 * docs/44 §4: `cap` is the whole day (the words under their own cap and the games on top: "68 of 160"); two quiet lines say what it
 * is made of - "Words 48 of 100 · new 10/20 · reviews 6/20" and "Games 20 of 60 · games 1 of 3" - and under them, the three numbers
 * of the rating (week, month, all time: `totals`, with the "?" explanation). An older server sends neither: the card is as it was.
 *
 * A day on the old rules has no cap (`cap: null`): then the points alone, no line.
 */
const props = defineProps<{ score: ScoreToday; timezone?: string }>()

const { t, tn, locale } = useI18n()

/** What is left of the cap of a count today; null - the count has no cap. */
const leftOf = (count: ScoreTodayCount): number | null =>
  count.cap === null ? null : (count.remaining ?? Math.max(0, count.cap - count.points))

const cap = computed(() => props.score.cap)
/** The weekly count (the one the card draws) is full today. */
const capped = computed(() => {
  const left = leftOf(props.score)
  return left !== null && left <= 0
})
/**
 * The monthly count still takes points while the weekly one is full: the points it has left (null - no cap of its own, it takes them
 * all); undefined - there is nothing more today (no separate month, or it is full too).
 */
const monthOpen = computed((): number | null | undefined => {
  const month = props.score.month
  if (!capped.value || !month) return undefined
  const left = leftOf(month)
  return left === null || left > 0 ? left : undefined
})
/** No more points today in either count. */
const dayOver = computed(() => capped.value && monthOpen.value === undefined)
const percent = computed(() => (cap.value !== null && cap.value > 0 ? (props.score.points / cap.value) * 100 : 0))

const countText = computed(() =>
  cap.value === null ? tn('league.score', props.score.points) : tn('score.today.count', cap.value, { points: props.score.points }),
)

const aside = computed(() => {
  if (cap.value === null) return ''
  if (capped.value) return t('score.today.max')
  return tn('score.today.more', leftOf(props.score) ?? 0)
})

const category = computed(() => t(props.score.category === 'pro' ? 'score.category.pro' : 'score.category.free'))

/** When the next rating day begins, in the learner's own time ("00:00" in Tashkent, "22:00" further west). */
const dayEnds = computed(() => {
  const when = formatDate(props.score.day_ends_at, 'time', locale.value, props.timezone)
  return when === '' ? '' : t('score.today.day_ends', { time: when })
})

/** The week is full, the month is not: "the maximum to the weekly rating today, N more to the month". */
const weekCappedLine = computed(() => {
  const left = monthOpen.value
  if (left === undefined) return ''
  return left === null ? t('score.today.week_capped_month_open') : t('score.today.week_capped', { points: tn('league.score', left) })
})

const limitOf = (pair: [number, number | null]): string => `${pair[0]}/${pair[1] ?? '—'}`

const wordsLine = computed(() => {
  const words = props.score.words
  if (!words || words.cap === null) return ''
  return t('score.today.words', { points: words.points, cap: words.cap, new: limitOf(props.score.new), review: limitOf(props.score.review) })
})

const gamesLine = computed(() => {
  const games = props.score.practice
  if (!games || games.max === null) return ''
  return t('score.today.games', { points: games.points, max: games.max, used: games.sessions[0], limit: games.sessions[1] ?? '—' })
})

const monthLine = computed(() => {
  const month = props.score.month
  return month ? t('score.today.month', { points: tn('league.score', month.points) }) : ''
})
</script>

<template>
  <section class="card flex flex-col gap-3 px-4 py-3.5" data-testid="score-today">
    <div class="flex min-h-11 items-center gap-3">
      <span class="icon-tile"><AppIcon name="star" :size="20" /></span>
      <span class="flex min-w-0 flex-1 flex-col">
        <span class="flex min-w-0 items-center gap-2">
          <span class="t-body-m-strong truncate">{{ t('score.today.title') }}</span>
          <span class="chip chip-accent shrink-0" data-testid="score-today-category">{{ category }}</span>
        </span>
        <span class="t-label-s text-muted tabular-nums" data-testid="score-today-count">{{ countText }}</span>
      </span>
      <span
        v-if="aside"
        class="t-label-s shrink-0 text-right"
        :class="capped ? 'font-semibold text-success-ink' : 'text-muted'"
        data-testid="score-today-aside"
      >{{ aside }}</span>
    </div>
    <ProgressLine v-if="cap !== null" :value="percent" :tone="capped ? 'success' : 'accent'" data-testid="score-today-bar" />
    <div v-if="wordsLine || gamesLine" class="t-label-s flex flex-col gap-0.5 text-muted tabular-nums">
      <p v-if="wordsLine" data-testid="score-today-words">{{ wordsLine }}</p>
      <p v-if="gamesLine" data-testid="score-today-games">{{ gamesLine }}</p>
    </div>
    <div v-if="capped || monthLine" class="t-label-s flex flex-col gap-0.5 text-muted">
      <p v-if="weekCappedLine" data-testid="score-today-week-capped">{{ weekCappedLine }}</p>
      <p v-else-if="dayOver" data-testid="score-today-capped">{{ t('score.today.capped') }}<template v-if="dayEnds">. {{ dayEnds }}</template></p>
      <p v-if="monthLine" data-testid="score-today-month">{{ monthLine }}</p>
    </div>
    <ScoreTotals v-if="score.totals" :totals="score.totals" :category="score.category" class="border-t border-divider pt-3" />
  </section>
</template>
