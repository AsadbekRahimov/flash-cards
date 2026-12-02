import { afterEach, describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import RatingExplain from '../RatingExplain.vue'
import { setLocale } from '@/i18n'

afterEach(() => setLocale('ru'))

const text = (props: Record<string, unknown>): string => {
  const wrapper = mount(RatingExplain, { props: props as never })
  return wrapper.find('[data-testid=rating-explain]').exists() ? wrapper.get('[data-testid=rating-explain]').text() : ''
}

describe('RatingExplain (docs/44 §4)', () => {
  it('says what the week, the month and all time count, with the table of the month', () => {
    expect(text({ period: 'week', v2: true })).toContain('все 7 дней')
    expect(text({ period: 'month', v2: true, category: 'pro' })).toBe('Месяц: баллы с 1-го числа. Место — среди всех учеников Pro; лучшие могут получить приз.')
    expect(text({ period: 'all_time', v2: true, since: '2027-01-01' })).toContain('Баллы до этой даты сюда не входят')
  })

  it('says nothing on the old rules, and nothing about all time without its date', () => {
    expect(text({ period: 'week', v2: false })).toBe('')
    expect(text({ period: 'all_time', v2: true, since: null })).toBe('')
  })

  it('speaks Uzbek', () => {
    setLocale('uz')
    expect(text({ period: 'week', v2: true })).toContain('barcha 7 kun')
  })
})
