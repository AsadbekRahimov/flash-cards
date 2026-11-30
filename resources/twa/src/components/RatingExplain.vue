<script setup lang="ts">
import { computed } from 'vue'
import { formatDate } from '@/composables/format'
import { useI18n } from '@/i18n'
import type { ScoreCategory } from '@/api/types'

/**
 * One quiet line under the switch of the "Rating" tab that says what the chosen period counts (docs/44 §4, `score.explain.*`): the week
 * (all 7 days, the group of up to 30 of the league), the month (from the 1st, everyone of the table) or all time (since the start of the
 * new rules). Shown only with the word points v2 (`v2`); `since` is `counted_since` (`Y-m-d`) of "all time".
 */
const props = defineProps<{ period: 'week' | 'month' | 'all_time'; v2: boolean; category?: ScoreCategory | null; since?: string | null }>()

const { t, locale } = useI18n()

const text = computed((): string => {
  if (!props.v2) return ''
  if (props.period === 'week') return t('score.explain.week')
  if (props.period === 'month') return t('score.explain.month', { category: t(props.category === 'pro' ? 'score.category.pro' : 'score.category.free') })
  const date = props.since ? formatDate(props.since, 'dayMonthYear', locale.value) : ''
  return date === '' ? '' : t('score.explain.all_time', { date })
})
</script>

<template>
  <p v-if="text" class="t-label-s mb-3.5 text-muted" data-testid="rating-explain">{{ text }}</p>
</template>
