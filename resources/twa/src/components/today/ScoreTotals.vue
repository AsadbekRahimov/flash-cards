<script setup lang="ts">
import { computed, ref } from 'vue'
import AppIcon from '@/components/ui/AppIcon.vue'
import { formatDate } from '@/composables/format'
import { useI18n } from '@/i18n'
import type { ScoreCategory, ScoreTotals } from '@/api/types'

/**
 * The three numbers of the rating (docs/44 §4): the week, the month and all the time, side by side, with the "?" that opens a short
 * explanation of what each one is and why they differ (`score.explain.*`). A count that is still on the old rules is `null`: the month
 * before 1 January says so in one line, all the time before it starts says "counted since {date}". Used by "Today" and the profile.
 */
const props = defineProps<{ totals: ScoreTotals; category: ScoreCategory }>()

const { t, locale } = useI18n()
const open = ref(false)

const number = (value: number | null): string => (value === null ? '—' : new Intl.NumberFormat(locale.value === 'uz' ? 'uz-UZ' : 'ru-RU').format(value))

const since = computed(() => {
  const date = props.totals.counted_since ? formatDate(props.totals.counted_since, 'dayMonthYear', locale.value) : ''
  return date === '' ? '' : t('score.totals.all_time_since', { date })
})

/** One quiet line under the numbers: the month on the old rules, or when "all time" begins. */
const note = computed(() => {
  if (props.totals.month === null) {
    const date = props.totals.counted_since ? formatDate(props.totals.counted_since, 'dayMonthYear', locale.value) : ''
    return date === '' ? t('score.totals.month_v1_plain') : t('score.totals.month_v1', { date })
  }
  if (props.totals.all_time === null) return since.value
  return ''
})
</script>

<template>
  <div class="flex flex-col gap-2" data-testid="score-totals">
    <div class="flex items-stretch">
      <div class="flex min-w-0 flex-1 flex-col items-center gap-0.5 text-center" data-testid="score-total-week">
        <span class="t-numeric-l tabular-nums">{{ number(totals.week) }}</span>
        <span class="t-label-s text-muted">{{ t('score.totals.week') }}</span>
      </div>
      <span class="my-1 w-px shrink-0 bg-divider" aria-hidden="true" />
      <div class="flex min-w-0 flex-1 flex-col items-center gap-0.5 text-center" data-testid="score-total-month">
        <span class="t-numeric-l tabular-nums">{{ number(totals.month) }}</span>
        <span class="t-label-s text-muted">{{ t('score.totals.month') }}</span>
      </div>
      <span class="my-1 w-px shrink-0 bg-divider" aria-hidden="true" />
      <div class="flex min-w-0 flex-1 flex-col items-center gap-0.5 text-center" data-testid="score-total-all-time">
        <span class="t-numeric-l tabular-nums">{{ number(totals.all_time) }}</span>
        <span class="t-label-s text-muted">{{ t('score.totals.all_time') }}</span>
      </div>
      <button
        type="button"
        class="tap-target flex shrink-0 items-center justify-center self-center text-muted"
        :aria-label="t('score.totals.help')"
        :aria-expanded="open"
        data-testid="score-totals-help"
        @click="open = !open"
      >
        <AppIcon name="information-circle" :size="20" />
      </button>
    </div>
    <p v-if="note" class="t-label-s text-center text-muted" data-testid="score-totals-note">{{ note }}</p>
    <div v-if="open" class="t-label-s flex flex-col gap-1.5 text-muted" data-testid="score-totals-explain">
      <p>{{ t('score.explain.week') }}</p>
      <p>{{ t('score.explain.month', { category: t(category === 'pro' ? 'score.category.pro' : 'score.category.free') }) }}</p>
      <p v-if="totals.counted_since">{{ t('score.explain.all_time', { date: formatDate(totals.counted_since, 'dayMonthYear', locale) }) }}</p>
      <p>{{ t('score.explain.why') }}</p>
    </div>
  </div>
</template>
