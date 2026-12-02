<?php

declare(strict_types=1);

return [

    // Plural forms (ru): 1 слово | 2–4 слова | 5+ слов (see trans_choice).
    'review' => "Пора повторить :count слово в Muhrla.\n\nИзменить время или отключить: /settings|Пора повторить :count слова в Muhrla.\n\nИзменить время или отключить: /settings|Пора повторить :count слов в Muhrla.\n\nИзменить время или отключить: /settings",
    // :count = current streak in days (docs/12 §7.5: sent when the daily goal is not met yet).
    'streak_at_risk' => "Ваша серия — :count день. Выполните цель дня, чтобы не прервать её.\n\nИзменить время или отключить: /settings|Ваша серия — :count дня. Выполните цель дня, чтобы не прервать её.\n\nИзменить время или отключить: /settings|Ваша серия — :count дней. Выполните цель дня, чтобы не прервать её.\n\nИзменить время или отключить: /settings",
    // Break in learning (owner decision 2026-11-16, docs/12 §7.5). :count = local days without lessons;
    // the plural form follows it (1 день | 2–4 дня | 5+ дней). :due is the number of due words, written
    // after a colon so it needs no agreement.
    'inactive' => "Вы :count день не занимались. Слова забываются без повторения — хватит 5 минут, чтобы вернуться.\n\nИзменить время или отключить: /settings|Вы :count дня не занимались. Слова забываются без повторения — хватит 5 минут, чтобы вернуться.\n\nИзменить время или отключить: /settings|Вы :count дней не занимались. Слова забываются без повторения — хватит 5 минут, чтобы вернуться.\n\nИзменить время или отключить: /settings",
    'inactive_due' => "Вы :count день не занимались. Слов к повторению: :due. Хватит 5 минут, чтобы вернуться.\n\nИзменить время или отключить: /settings|Вы :count дня не занимались. Слов к повторению: :due. Хватит 5 минут, чтобы вернуться.\n\nИзменить время или отключить: /settings|Вы :count дней не занимались. Слов к повторению: :due. Хватит 5 минут, чтобы вернуться.\n\nИзменить время или отключить: /settings",
    'never_started' => "Вы ещё не начали заниматься в Muhrla. Первое занятие займёт всего 5 минут.\n\nИзменить время или отключить: /settings",
    'new_words' => "Сегодня вас ждут новые слова в Muhrla. Хватит 5 минут.\n\nИзменить время или отключить: /settings",
    'choose_course' => "Выберите курс в Muhrla, чтобы начать заниматься.\n\nИзменить время или отключить: /settings",
    'open_button' => 'Открыть Muhrla',

    // The reminder after a lesson (docs/31 §5б): :count = the new words of the lesson met today (1 слово | 2–4 слова | 5+ слов),
    // :lesson = its title. About fixing the words, never about points: the words learned today give no points in a game today.
    'lesson_nudge' => [
        'text' => "Урок «:lesson» пройден: :count новое слово. Закрепите его в игре «Пары на время» — одна минута, до 20 баллов рейтинга за игру.\n\nИзменить время или отключить: /settings|Урок «:lesson» пройден: :count новых слова. Закрепите их в игре «Пары на время» — одна минута, до 20 баллов рейтинга за игру.\n\nИзменить время или отключить: /settings|Урок «:lesson» пройден: :count новых слов. Закрепите их в игре «Пары на время» — одна минута, до 20 баллов рейтинга за игру.\n\nИзменить время или отключить: /settings",
        'text_untitled' => "Урок пройден: :count новое слово. Закрепите его в игре «Пары на время» — одна минута, до 20 баллов рейтинга за игру.\n\nИзменить время или отключить: /settings|Урок пройден: :count новых слова. Закрепите их в игре «Пары на время» — одна минута, до 20 баллов рейтинга за игру.\n\nИзменить время или отключить: /settings|Урок пройден: :count новых слов. Закрепите их в игре «Пары на время» — одна минута, до 20 баллов рейтинга за игру.\n\nИзменить время или отключить: /settings",
    ],

    // The reminder of the day after a lesson (docs/31 §5б, ReviewScoreHint): replaces the `review` text when the words of yesterday's
    // lesson are due and the word points count. Honest and without numbers: a review in time earns points (within the daily limits).
    'score_due' => "Слова вчерашнего урока пришли на повторение. Повторите их сегодня: за повторение в срок начисляются баллы рейтинга.\n\nИзменить время или отключить: /settings",

    // The reminder as a question with four buttons (owner decision 2026-11-17, docs/12 §7.5). Plain text, no markup.
    'quiz' => [
        // Plural forms (ru) follow :count — the due words, the streak days, the idle days.
        'lead' => [
            'review' => 'Пора повторить :count слово. Начнём с одного прямо здесь.|Пора повторить :count слова. Начнём с одного прямо здесь.|Пора повторить :count слов. Начнём с одного прямо здесь.',
            'streak_at_risk' => 'Серия — :count день. Выполните цель дня, чтобы не прервать её. Разминка:|Серия — :count дня. Выполните цель дня, чтобы не прервать её. Разминка:|Серия — :count дней. Выполните цель дня, чтобы не прервать её. Разминка:',
            'inactive' => 'Вы :count день не занимались. Проверим одно слово:|Вы :count дня не занимались. Проверим одно слово:|Вы :count дней не занимались. Проверим одно слово:',
            'new_words' => 'Разминка перед новыми словами:',
            'score_due' => 'Слова вчерашнего урока пришли на повторение — за повторение в срок начисляются баллы. Начнём с одного прямо здесь.',
        ],
        'question' => [
            'meaning' => 'Что значит «:word»?',
            'reverse' => 'Как по-английски «:translation»?',
        ],
        'footer' => 'Изменить время или отключить: /settings',
        'correct' => '✅ Верно! :word — :answer.',
        'wrong' => '❌ Не совсем. :word — :answer.',
        'after_due' => 'В приложении ждут :count слово — хватит 5 минут.|В приложении ждут :count слова — хватит 5 минут.|В приложении ждут :count слов — хватит 5 минут.',
        'after_none' => 'Продолжите в приложении — там новые слова.',
        'open_more' => 'Открыть Muhrla',
        'expired' => 'Этот вопрос устарел. Откройте приложение — там свежие слова.',
    ],

];
