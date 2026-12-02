import { afterEach, describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import PracticeSummary from '../PracticeSummary.vue'
import { setLocale } from '@/i18n'
import { summary } from '@/api/__tests__/practiceFixtures'
import type { PracticeMode } from '@/api/types'

afterEach(() => setLocale('ru'))

const render = (props: Partial<InstanceType<typeof PracticeSummary>['$props']> = {}, mode: PracticeMode = 'sentence') =>
  mount(PracticeSummary, { props: { summary: summary(), mode, ...props } })

const text = (wrapper: ReturnType<typeof render>, testid: string): string => wrapper.get(`[data-testid=${testid}]`).text()

describe('PracticeSummary — the numbers', () => {
  it('done / right from the first try / hints', () => {
    const wrapper = render()

    expect(text(wrapper, 'stat-done')).toBe('5 / 5')
    expect(text(wrapper, 'stat-first')).toBe('3')
    expect(text(wrapper, 'stat-third')).toBe('1')
    const labels = wrapper.get('[data-testid=summary-stats]').text()
    expect(labels).toContain('Выполнено')
    expect(labels).toContain('Верно с первой попытки')
    expect(labels).toContain('Подсказки')
  })

  it('pairs: rounds / right from the first try / wrong matches', () => {
    const wrapper = render({ summary: summary({ total: 3, answered: 3, correct_first: 9, hints: 0, mismatches: 4 }) }, 'pairs')

    expect(text(wrapper, 'stat-done')).toBe('3 / 3')
    expect(text(wrapper, 'stat-first')).toBe('9')
    expect(text(wrapper, 'stat-third')).toBe('4')
    const labels = wrapper.get('[data-testid=summary-stats]').text()
    expect(labels).toContain('Раундов')
    expect(labels).toContain('Ошибок')
    expect(labels).not.toContain('Подсказки')
  })

  it('pairs without a count of wrong matches say none', () => {
    expect(text(render({ summary: summary({ mismatches: null }) }, 'pairs'), 'stat-third')).toBe('0')
  })

  it('a session that was cut short shows what was done of what was planned', () => {
    expect(text(render({ summary: summary({ answered: 3, total: 5, finish_reason: 'expired' }) }), 'stat-done')).toBe('3 / 5')
  })

  it('says how long it took, and how many typos there were, when there were some', () => {
    expect(text(render({ summary: summary({ duration_ms: 93_000, typos: 2 }) }), 'summary-facts')).toBe('Время: 1:33 · Опечаток: 2')
    expect(text(render({ summary: summary({ duration_ms: 7_000, typos: 0 }) }), 'summary-facts')).toBe('Время: 0:07')
  })

  it.each([
    ['completed', 'Практика пройдена.'],
    ['expired', 'Время практики вышло. Вот что успели.'],
    ['replaced', 'Эта практика закрыта: вы начали новую.'],
  ] as const)('says why it ended: %s', (finish_reason, line) => {
    expect(text(render({ summary: summary({ finish_reason }) }), 'summary-reason')).toBe(line)
  })

  it('speaks Uzbek', () => {
    setLocale('uz')

    const wrapper = render()

    expect(wrapper.get('h1').text()).toBe('Tayyor!')
    expect(wrapper.get('[data-testid=summary-stats]').text()).toContain('Bajarildi')
  })
})

describe('PracticeSummary — the mistakes', () => {
  it('one row each: what it was, what was written (struck through, and named for a screen reader) and the kind', () => {
    const wrapper = render()

    const rows = wrapper.findAll('[data-testid=mistake-row]')
    expect(rows).toHaveLength(2)
    expect(rows[0]!.get('[data-testid=mistake-label]').text()).toBe('See you tomorrow')
    expect(rows[0]!.get('[data-testid=mistake-answer]').text()).toContain('see you tomorow')
    expect(rows[0]!.get('[data-testid=mistake-answer] .line-through').text()).toBe('see you tomorow')
    expect(rows[0]!.get('[data-testid=mistake-answer] .sr-only').text()).toContain('Ваш ответ')
  })

  it('each kind has its chip, its symbol and its word', () => {
    const wrapper = render({
      summary: summary({
        mistakes: [
          { element_id: 'a', kind: 'dictation', label: 'A', your_answer: 'a', verdict: 'typo' },
          { element_id: 'b', kind: 'sentence', label: 'B', your_answer: 'b', verdict: 'wrong' },
          { element_id: 'c', kind: 'collocation', label: 'C', your_answer: null, verdict: 'skipped' },
        ],
      }),
    })

    const chips = wrapper.findAll('[data-testid=mistake-chip]')
    expect(chips.map((chip) => chip.text())).toEqual(['Опечатка', 'Неверно', 'Пропущено'])
    expect(chips.map((chip) => chip.classes().find((c) => c.startsWith('chip-')))).toEqual(['chip-warning', 'chip-danger', 'chip-accent'])
    expect(chips.every((chip) => chip.find('svg').exists())).toBe(true)
  })

  it('a row without an answer of the learner (a hint, a word of pairs) has no struck-through line', () => {
    const wrapper = render({ summary: summary({ mistakes: [{ element_id: 'c', kind: 'collocation', label: 'C', your_answer: null, verdict: 'skipped' }] }) })

    expect(wrapper.find('[data-testid=mistake-answer]').exists()).toBe(false)
  })

  it('pairs: several words of one round are several rows, and a Vue key is not repeated among them', async () => {
    const warn = vi.spyOn(console, 'warn').mockImplementation(() => undefined)
    const row = (elementId: string, label: string) => ({ element_id: elementId, kind: 'pairs_round' as const, label, your_answer: null, verdict: 'wrong' as const })
    const first = [row('ePair00001', 'mother — мама'), row('ePair00001', 'father — папа'), row('ePair00002', 'sister — сестра')]
    const wrapper = render({ summary: summary({ mismatches: 3, mistakes: first }) }, 'pairs')

    expect(wrapper.findAll('[data-testid=mistake-label]').map((label) => label.text())).toEqual(['mother — мама', 'father — папа', 'sister — сестра'])

    // A keyed list is compared when it changes (here: the rows come in another order): a key twice is what Vue warns about.
    await wrapper.setProps({ summary: summary({ mismatches: 3, mistakes: [first[2]!, first[0]!, first[1]!] }) })

    expect(wrapper.findAll('[data-testid=mistake-label]').map((label) => label.text())).toEqual(['sister — сестра', 'mother — мама', 'father — папа'])
    expect(warn.mock.calls.filter((call) => String(call[0]).includes('Duplicate keys'))).toEqual([])
    warn.mockRestore()
  })

  it('no mistakes: a word of praise instead of the list', () => {
    const wrapper = render({ summary: summary({ mistakes: [], retry_available: false }) })

    expect(wrapper.find('[data-testid=mistakes]').exists()).toBe(false)
    expect(text(wrapper, 'no-mistakes')).toBe('Ни одной ошибки. Отличная работа!')
  })

  it('shows what the server wrote, as text', () => {
    const wrapper = render({ summary: summary({ mistakes: [{ element_id: 'a', kind: 'sentence', label: '<i>x</i>', your_answer: '<b>y</b>', verdict: 'wrong' }] }) })

    expect(wrapper.get('[data-testid=mistake-label]').text()).toBe('<i>x</i>')
    expect(wrapper.find('[data-testid=mistake-row] i').exists()).toBe(false)
    expect(wrapper.find('[data-testid=mistake-row] b').exists()).toBe(false)
  })
})

describe('PracticeSummary — what next', () => {
  it('"Repeat mistakes" is the one primary button when the server allows it', async () => {
    const wrapper = render()

    expect(wrapper.findAll('.btn-primary')).toHaveLength(1)
    expect(wrapper.get('[data-testid=retry-btn]').classes()).toContain('btn-primary')
    expect(wrapper.get('[data-testid=retry-btn]').text()).toBe('Повторить ошибки')
    expect(wrapper.find('[data-testid=again-btn]').exists()).toBe(false)

    await wrapper.get('[data-testid=retry-btn]').trigger('click')
    expect(wrapper.emitted('retry')).toHaveLength(1)
  })

  it('without mistakes to repeat it is "Again" that is primary', async () => {
    const wrapper = render({ summary: summary({ retry_available: false }) })

    expect(wrapper.find('[data-testid=retry-btn]').exists()).toBe(false)
    expect(wrapper.get('[data-testid=again-btn]').classes()).toContain('btn-primary')
    expect(wrapper.get('[data-testid=again-btn]').text()).toBe('Ещё раз')
    expect(wrapper.findAll('.btn-primary')).toHaveLength(1)

    await wrapper.get('[data-testid=again-btn]').trigger('click')
    expect(wrapper.emitted('again')).toHaveLength(1)
  })

  it('after the server has refused the repeat once, "Again" takes its place', () => {
    const wrapper = render({ retryUnavailable: true })

    expect(wrapper.find('[data-testid=retry-btn]').exists()).toBe(false)
    expect(wrapper.find('[data-testid=again-btn]').exists()).toBe(true)
  })

  it('"To the course" and "Close" are text buttons under the primary one', async () => {
    const wrapper = render()

    expect(wrapper.get('[data-testid=course-btn]').classes()).toContain('btn-plain')
    expect(wrapper.get('[data-testid=course-btn]').text()).toBe('В курс')
    expect(wrapper.get('[data-testid=close-btn]').classes()).toContain('btn-plain')

    await wrapper.get('[data-testid=course-btn]').trigger('click')
    await wrapper.get('[data-testid=close-btn]').trigger('click')
    expect(wrapper.emitted('course')).toHaveLength(1)
    expect(wrapper.emitted('close')).toHaveLength(1)
  })

  it('the buttons are at the bottom of the screen', () => {
    expect(render().get('[data-testid=actions]').findAll('button')).toHaveLength(3)
  })

  it('while a new session is being opened the two that open one wait', () => {
    expect(render({ busy: true }).get('[data-testid=retry-btn]').attributes('disabled')).toBeDefined()
    expect(render({ busy: true, summary: summary({ retry_available: false }) }).get('[data-testid=again-btn]').attributes('disabled')).toBeDefined()
  })
})

describe('PracticeSummary — timed pairs', () => {
  const timedSummary = (overrides = {}) =>
    summary({ total: 10, answered: 3, correct_first: 23, hints: 0, typos: 0, mismatches: 4, mistakes: [], retry_available: false, finish_reason: 'time_over', score: 23, best_score: 23, is_record: false, ...overrides })

  it('says the score and the record, with "Again" and "To the games" only', async () => {
    const wrapper = render({ summary: timedSummary() }, 'pairs_timed')

    expect(text(wrapper, 'timed-summary-score')).toBe('Счёт: 23')
    expect(text(wrapper, 'timed-best')).toBe('Рекорд: 23')
    expect(wrapper.find('[data-testid=timed-new-record]').exists()).toBe(false)
    expect(wrapper.find('[data-testid=confetti]').exists()).toBe(false)
    expect(wrapper.find('[data-testid=retry-btn]').exists()).toBe(false)
    expect(wrapper.find('[data-testid=mistakes]').exists()).toBe(false)
    expect(text(wrapper, 'again-btn')).toBe('Ещё раз')
    expect(text(wrapper, 'hub-btn')).toBe('К играм')

    await wrapper.get('[data-testid=again-btn]').trigger('click')
    await wrapper.get('[data-testid=hub-btn]').trigger('click')
    expect(wrapper.emitted('again')).toHaveLength(1)
    expect(wrapper.emitted('hub')).toHaveLength(1)
  })

  it('says a new record in words, in a success chip, with the mascot of the trophy and no confetti', () => {
    const wrapper = render({ summary: timedSummary({ is_record: true }) }, 'pairs_timed')

    expect(text(wrapper, 'timed-new-record')).toBe('Новый рекорд!')
    expect(wrapper.get('[data-testid=timed-new-record]').classes()).toEqual(expect.arrayContaining(['chip', 'chip-success']))
    expect(wrapper.get('[data-testid=mascot-art]').attributes('data-pose')).toBe('trophy')
    expect(wrapper.find('[data-testid=timed-best]').exists()).toBe(false)
    expect(wrapper.find('[data-testid=confetti]').exists()).toBe(false)
    expect(wrapper.find('[data-testid=summary-icon]').exists()).toBe(false)
  })

  it('sets the numbers of the score and of the record in the mono font, the words around them not', () => {
    const wrapper = render({ summary: timedSummary({ score: 17, best_score: 23 }) }, 'pairs_timed')

    expect(wrapper.get('[data-testid=timed-summary-score] .font-mono').text()).toBe('17')
    expect(wrapper.get('[data-testid=timed-best] .font-mono').text()).toBe('23')
  })

  it('a game that went through all the rounds says so', () => {
    expect(text(render({ summary: timedSummary({ finish_reason: 'completed' }) }, 'pairs_timed'), 'summary-reason')).toBe('Все раунды пройдены!')
  })
})

describe('PracticeSummary — the rating line (docs/44 §4)', () => {
  const rated = (rating: unknown, props: Record<string, unknown> = {}, mode: PracticeMode = 'sentence') =>
    render({ summary: summary({ rating } as never), ...props }, mode)

  it('says what was credited and how many paid games are left; the week first, else the month', () => {
    expect(text(rated({ earned: 20, week: 20, month: 20, reason: 'credited' }, { paidLeft: 2 }), 'summary-rating')).toBe('+20 баллов рейтинга · оплачиваемых игр сегодня осталось 2')
    expect(text(rated({ earned: 8, week: null, month: 8, reason: 'credited' }), 'summary-rating')).toBe('+8 баллов рейтинга')
  })

  it('the other reasons have a line each, and a game without `rating` has none', () => {
    expect(text(rated({ earned: 5, week: 0, month: 0, reason: 'limit' }), 'summary-rating')).toContain('Лимит оплачиваемых игр')
    expect(text(rated({ earned: 0, week: 0, month: 0, reason: 'nothing' }), 'summary-rating')).toContain('баллов нет')
    expect(text(rated({ earned: 3, week: 0, month: 0, reason: 'unpaid' }), 'summary-rating')).toBe('Повтор ошибок и незавершённая игра баллов не дают')
    expect(text(rated({ earned: 3, week: null, month: null, reason: 'not_counted' }), 'summary-rating')).toContain('прежним правилам')
    expect(rated(null).find('[data-testid=summary-rating]').exists()).toBe(false)
  })

  it('a timed game shows it under the facts, in Uzbek too', () => {
    const wrapper = rated({ earned: 12, week: 12, month: 12, reason: 'credited' }, {}, 'pairs_timed')
    expect(text(wrapper, 'summary-rating')).toBe('+12 баллов рейтинга')
    setLocale('uz')
    expect(text(rated({ earned: 12, week: 12, month: 12, reason: 'credited' }, { paidLeft: 1 }), 'summary-rating')).toBe('+12 reyting bali · bugun hisobga olinadigan o\'yinlardan 1 ta qoldi')
  })
})
