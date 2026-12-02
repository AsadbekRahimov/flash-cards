# Изменение правил очков: урок без баллов, баллы за игру, неделя из 7 дней, три числа

Документ architect'а · 30 ноября 2026 года (понедельник). Проект, кода нет. Основа: жалобы и решения владельца от 30.11.2026 (ниже), действующий код очков v1 (`learner_daily_stats`, `LeaguePoints`) и готовое, но не включённое ядро v2 (docs/32, `app/Domain/Engagement/Services/Scoring/*`, контракт `AnswerScoreRecorder`). На проде `LEAGUES_SCORING_MODE=off`, `LEAGUES_SCORING_V2_STARTS_ON` пуст: **ни один период не записан с версией 2** (`league_weeks.rules_version` и `league_months.rules_version` везде 1, `learner_score_periods` пуста). Значит, правила версии 2 не опубликованы и меняются **на месте**, без версии 3 — это не нарушает принцип неизменяемости docs/32 §6.1 (он защищает открытые периоды, которых у v2 нет).

Где этот документ расходится с docs/32, docs/28, docs/31 §5б, docs/06 §15, docs/16 §5.5a — верен этот документ; правки туда перечислены в §6.3 и делаются **до кода**.

**Статус (02.12.2026):** решения владельца по §7 получены (О1–О4 — «решено», там же); T2–T10 реализованы (§6.2, §6.2a; T4, T6–T10 — coder), ревью фичи пройдено, правки по ревью — §6.2b (в т. ч. уточнения правил §2.1–§2.2 для неподтверждённой лексемы вне «Тренировки» и метка `lesson_fail`), замеры T11 — §6.2c.

**Решения владельца 30.11.2026:**
1. Урок с новыми словами баллов не даёт. Балл за новое слово (2) — за верный ответ на него в «Тренировке» после урока (шаг 2 плана дня). Повторения в срок (3 / 5) — как в v2. Игра и практика дают баллы.
2. Практика: 1 балл за верный ответ / пару, не больше 20 за сессию, не больше 3 оплачиваемых сессий в день; сверх лимита — без баллов.
3. Неделя считает все 7 дней (не 5 лучших); на экранах — короткое пояснение, у ученика рядом три числа: за неделю, за месяц, за всё время.
4. Баллы за всё время показываются.

Термины — как в docs/32: рейтинговый день (Ташкент), лексема, зачёт (недельный / месячный), категория (free / pro), v1 / v2.

---

## 0. Рекомендация

**Запускать v2 с поправленными правилами версии 2, не латать v1.** Доводы:

- Жалоба 1 — это ровно то, что v2 умеет, а v1 нет: у v1 единица учёта — карточка (`reviews_count + correct_count`, по 1 + 1 за **любую** оценку, `new_words_count` по каждой копии слова), нет состояния «ученик × слово», нет лимитов недели, нет категорий. Чтобы «урок не давал баллов» в v1, пришлось бы различать режимы сессии в `learner_daily_stats` (новые колонки), а 1 + 1 за карточку всё равно начисляются в уроке. В v2 есть `learner_lexemes` (одна попытка в день, подтверждение один раз за историю), лимиты и потолок, журнал, исправление дня, таблицы Free / Pro, «За всё время» — всё сделано и покрыто тестами (S1–S16, R6–R7, экраны S13 и «За всё время» в TWA есть: `LeagueView` v2, `MonthlyRatingView` v2, `AllTimeRatingView`, `ScoreTodayCard`).
- «За всё время» по решению В1 считается только из очков v2 (`learner_score_totals` ← `learner_score_days.month_version >= 2`). Делать «всё время» для v1 — второй параллельный механизм, который умрёт при запуске v2.
- Правки v2 локальны: три правила начисления (§2), одна миграция (§3.1), один новый сервис начисления за сессию практики (§3.2), одна цифра в конфиге (`best_days`), тексты. Ядро `WordScoreService`, порядок блокировок, таблицы недели / месяца / «За всё время», исправление дня, /admin — остаются.

Отвергнуто:
- **Минимальные правки v1 + «всё время» для v1** — не закрывает накрутку (1 + 1 за карточку в уроке остаются), требует колонок в `learner_daily_stats`, противоречит В1, дублирует v2.
- **Версия 3 поверх нетронутой v2** — лишняя сущность: v2 не стартовала, её строки версии нигде не записаны.
- **Стоп-гэп на проде сегодня** (`LEAGUES_POINTS_NEW_WORD=0`): уменьшает накрутку вдвое, но не убирает (1 + 1 за карточку), и меняет формулу открытой недели v1 задним числом. Не рекомендуется; владелец может включить сам, если не хочет ждать запуска.

---

## 1. Как сейчас по коду

### 1.1. Точки начисления

| Путь | v1 (`learner_daily_stats`) | v2 (`WordScoreService::record`, только `mode ≠ off`) |
|---|---|---|
| Тренировка `/review` (`ReviewSubmissionService::accept`) — режимы `lesson`, `daily_review`, `hard_review`, `group_lesson` | карточка 1 + верно 1 + новое слово 2 (`isNewCard` = первая оценка карточки) + цель дня 10 | `ScoredAnswer(verdict, before, …)` → `new` 2 / `review` 3 / `long` 5 по лексеме |
| `lesson_review` (`LessonReviewService::answer`) | ничего не пишет | `record()` не вызывает |
| Игра «Караван» (`RunService::scoreWord` на словесных задачах; `RunFinisher`) | `game_points` (верный 2, прочие 1, потолок 40) | те же лексемные очки; `RunFinisher` в v2 `game_points` не пишет |
| Практика (7 solo-режимов, `PracticeSessionService`), баттлы, кубок, экзамены, тест уровня, квиз бота | 0 | 0 |

### 1.2. Что в v2 даёт «new» в уроке — источник накрутки

`WordScoreService::record()`: любой `Passed` на лексеме с `confirmed_on IS NULL` → **`new` (+2)**, состояние карточки не важно (docs/32 §3.3 шаг 1). Вердикты ставит `ReviewSubmissionService::scoreVerdict`: `flash` новой карточки → `Introductory` (попытка не тратится); **любой серверно проверяемый ответ** (`meaning` / `reverse` / `audio` по варианту, `spelling` / `gap_fill`, `pretest`) → `Passed` / `Failed`. В уроке с ранней лестницей новое слово показывается `flash` (знакомство), через минуты — `meaning` / `reverse` в шагах → `Passed` → `new` +2. Ученик Pro: 30 новых слов = 60 очков за «учить слова» по новым темам без единого настоящего повторения. `pretest` (выключен, `learning.pretest.enabled = false`) и «Знаю» (q5 на `flash` — это `Introductory`, но следующий шаг-выбор даёт `new`) — тот же путь. Игра тоже: первый верный ответ на неподтверждённую лексему в «Караване» → `new`, хотя слово выпущено час назад.

Побочный эффект того же кода: `Failed` в минутных шагах урока **закрывает попытку дня** лексемы (`last_attempt_on = today`). Для новых правил это блокирует «Тренировку» того же дня — учтено в §2.2.

### 1.3. `lesson_review` (docs/06 §15, `LessonReviewService`)

Слова ОДНОГО урока, впервые встреченные **сегодня** (локальный день ученика; `word_repetitions.created_at ≥ начала дня`, `state <> new`), до 20; каждое слово — пока не ответит верно, не больше 3 показов (`max_serves_per_word`); только `meaning` / `reverse` / `audio` (без трёх дистракторов — `flash` с самооценкой). Ни одной записи вне `training_sessions.meta` (ни `word_repetitions`, ни `training_reviews`, ни `learner_daily_stats`); `/finish` → `league_points = 0`; `SessionScoreService` отдаёт `null` для этого режима. Карточка на экране — одноразовый `serve_token`, повтор — 409 `card_not_due`. Одна открытая сессия на ученика; пройденная до конца закрывается `finished`, и открывается новая — **повторять можно сколько угодно** (ничего не начисляет). Параллельно другой агент меняет `LessonReviewService` / `LessonReviewState` (перемешивание слов) — задачи ниже идут после его правок.

### 1.4. Практика: что знает сервер о сессии

`practice_sessions` (docs/16 §2.5): `mode`, `course_id`, `lesson_id`, `source` (`hub` / `after_training` / `retry` / `deeplink` — шаг 3 плана дня открывает `pairs_timed` с `source = deeplink`), `retry_of_session_id`, `status` (`active` / `finished`), `finish_reason` (`completed` / `expired` / `replaced` / `time_over`), `total`, `answered`, **`correct_first`** (элементов / пар верно с первой попытки; опечатка не считается), `hints` («Не знаю»), `mismatches`, **`score`** (`pairs_timed`: все верные пары, с любой попытки), `deadline_at`, `state` (jsonb: `elements[id] = {answered, verdict, first, …}`, `pairs[id] = {matched, mismatches, wrong_left}`), `started_at`, `finished_at`. Одна активная сессия на ученика (`active_learner_id` unique). `practice_attempts` — журнал `(session_id, request_id)` unique: повтор запроса отдаёт сохранённый `result`. Все изменения — под `practice_sessions FOR UPDATE`; завершение: `accept()` на последнем элементе (`completed`), `swap()` (диктант), `finish()` (`time_over` из `timedGate` / `closeTimeOver` / `open()` / `start()`; `expired`; `replaced`), `claimExpired` (планировщик `practice:close-expired`, раз в 15 мин, условный UPDATE без замка). Рекорд `practice_records` пишется в транзакции финала (`completed` / `time_over`), порядок замков `practice_sessions → practice_records`. Retry ошибок — новая сессия с `retry_of_session_id`, у `pairs_timed` retry нет. Лимит Free — 3 сессии в **локальный** день (`PracticeLimits`, окно `LearnerClock::limitWindowUtc`), один retry на источник бесплатно. Бюджет (`PracticeQueryBudgetTest`): ответ ≤ 6, последний ответ ≤ 7, открытие ≤ 11, хаб ≤ 10. Баттл — свои очки (`practice.battle.points`), PvP, в проде выключен.

### 1.5. Где показываются числа

| Число | API | TWA |
|---|---|---|
| Неделя | `GET /league` → `membership.points` (v2: сумма `best_days` лучших `week_points` дней, `LeagueService::rankedStandingsV2`), `best_days`, `rules_version`; `GET /today.league.points` | `LeagueView` (таблица группы, блок правил: «В зачёт недели идут {days} лучших дней…» — `league.rules_v2.best_days`), строка «Лига · {tier}» на «Сегодня», `ProfileView` — только место |
| Месяц | `GET /league/month` → `me.points`; `GET /league/month/me` | `MonthlyRatingView` |
| Всё время | `GET /league/all-time` → `me.points`, `my_total {points, free, pro}`, `counted_since` | `AllTimeRatingView` («Мои очки за всё время», «Учёт с …») |
| Сегодня | `GET /today.score_today` (`ScoreTodayService`, 0 новых операторов — пять подзапросов в общем операторе скаляров K10) | `ScoreTodayCard` («Баллы сегодня N из {cap}», полоски new / review) |
| Занятие | `POST /finish.score_session {earned, week_added, month_added, week_rating_delta, capped_off}` | `FinishedView`: «За занятие +N · в недельный рейтинг +M» |

Трёх чисел рядом нет: ученик собирает их по трём вкладкам, при этом неделя — top-5 дней внутри группы до 30 человек, месяц — все дни с 1-го среди всех учеников. Отсюда «6 место и 153 / 12 место и 215».

### 1.6. Расхождения docs ↔ код (где верен код)

- docs/28 и docs/32 §3.2: «игра даёт очки за слово при тех же условиях» — в коде игра даёт и **`new`** любой неподтверждённой лексеме (§1.2), что docs/31 §5б называет невозможным («слова, выученные сегодня, в тот же день очков в игре не дадут» — верно только для `review`, не для `new`).
- docs/32 §3.5 и `config/leagues.php` → `best_days = 5`; docs/13 §7.3 (абзац v2) — «сумма 5 лучших». Меняется этим документом.
- docs/16 §5.5a: «Очки рейтинга — нет». Меняется.
- docs/32 §12.4 / DEVOPS §14.4: backfill `learner_lexemes:backfill` обязателен перед `live` («иначе каждое старое слово даст +2»). При новых правилах `new` даёт только `lesson_review` по словам, встреченным сегодня, — старое слово `new` дать не может; backfill становится необязательным (§5).

---

## 2. Новые правила

### 2.1. Режим → вердикт → очки

Все очки — рейтинговые дни по Ташкенту, два независимых зачёта (неделя, месяц), категория фиксируется первым начислением периода — как в v2. Веса: `new` 2, `review` 3, `long` 5 (интервал ≥ 7 сут), практика — 1 за верный элемент.

| Режим | Что произошло | Вердикт для ядра | Очки | Попытка дня лексемы |
|---|---|---|---|---|
| Урок (`lesson`, `daily_review`, `group_lesson`): карточка в состоянии **`new` или `learning`** (знакомство и минутные шаги) | любой ответ: `flash`, выбор, ввод, `pretest`, «Знаю», ошибка | **`Introductory`** (новое: по состоянию карточки, а не по упражнению) | **0** | **не тратится**, ничего не пишется (0 операторов) |
| `lesson_review` («Тренировка», шаг 2) | **первый показ** слова в раунде, верный выбор, лексема не подтверждена | `Passed` → **`new`** | **2** | тратится |
| `lesson_review` | первый показ, ошибка | `Failed` | 0 | **закрывается**, лексема помечается `confirmed_source = lesson_fail`: слово `new` не получит ни сегодня, ни позже (О4) — и после полуночи Ташкента во втором раунде тоже (ревью, п. 6) |
| `lesson_review` | 2-й и 3-й показ слова, повторное прохождение раунда | `record()` **не вызывается** / `already_today` | 0 | — |
| `lesson_review` | лексема уже подтверждена (копия в другом курсе) | `Passed` → `not_due` | 0 | тратится |
| `lesson_review` | слово без дистракторов (`flash` с самооценкой) | `Introductory` | 0 | не тратится |
| `daily_review`, `hard_review`, `group_lesson`: карточка `review`, срок наступил (`last_reviewed_at + interval_days ≤ now`), прошлая оценка в другой рейтинговый день | верный проверяемый ответ | `Passed` → `review` / `long` | **3 / 5** | тратится; лексема **молча подтверждается**, если не была (`confirmed_on`, без `new`) |
| то же | ошибка, `flash` (раскрытие), устаревший `quality` | `Failed` / `Revealed` / `NotChecked` | 0 | закрывается |
| карточка `review`, подтянутая (`ReviewPull`: ошибка в игре, раунд трудных) или раньше срока, лексема **подтверждена** | верный | `early` | 0 | тратится |
| карточка `review` **неподтверждённой** лексемы, за которую сегодня нечего платить (`early` / `same_cycle` / `not_due`: слово выпущено из шагов урока час назад, подтянутая карточка) — в `daily_review`, групповом уроке, «Караване» | любой (верный, ошибка, подсказка, `flash`) | причина классификации | 0 | **не тратится, ничего не пишется** (ревью, п. 3): слово «не в игре», «Тренировка» того же дня даёт `new` |
| карточка `review` неподтверждённой лексемы, **срок наступил** | верный | `Passed` → `review` / `long` + молчаливое подтверждение | 3 / 5 | тратится |
| то же | ошибка / подсказка / `flash` | `Failed` / … | 0 | закрывается (как у любого слова) |
| карточка `relearning` | любой | `not_due` (попытка уже закрыта ошибкой того же дня) | 0 | — |
| «Караван»: словесные задачи | верный / опечатка без подсказки | `Passed` → только `review` / `long` по циклу срока (§3.3 docs/32); **`new` из игры больше нет** | 3 / 5 | тратится |
| «Караван» | подсказка, пропуск, ошибка | `Assisted` / `Failed` | 0 | закрывается, **кроме** карточек `new` / `learning` → `Introductory` |
| «Караван»: `pairs_round`, `collocation`, `sentence`, `dictation` | — | не вызывается | 0 | — |
| Практика (7 solo-режимов), сессия `completed` / `time_over`, не retry | элементы / пары **верно с первой попытки** (опечатка — верно) | `PracticeScoreService::record` при завершении | **1 за элемент, ≤ 20 за сессию, первые 3 оплачиваемые сессии дня** | лексемы не трогаются |
| Практика: `expired`, `replaced`, retry ошибок (`retry_of_session_id`), сессия с 0 верных | — | ничего | 0 | — |
| Баттл 1-на-1, дуэли и раунды кубка | — | ничего (PvP, свои очки; кубок — docs/33 §11.1) | 0 | — |
| Экзамены, тест уровня, квиз бота, слова колоды ученика (`lexeme_id = NULL`) | — | как сейчас | 0 | — |

Контрольные примеры. Урок 10 новых слов → 0. «Тренировка» после урока, 8 с первого раза верно, 2 с ошибкой → 16 (новое 8 × 2). Игра «Пары на время» на словах урока: 27 верных пар, 3 из них после промаха → 20 (потолок сессии; первой попытки — 24). Назавтра 10 слов в срок верно → 30. Пятая игра дня → 0, с пометкой «лимит оплачиваемых игр». Новое слово, выученное в `daily_review` без урока (шага 2 нет) → `new` не даст никогда, назавтра даст `review` 3 — «новое» это бонус за шаг 2, а не долг системы.

### 2.2. Решения по спорным случаям (одной строкой — с доводом)

**Урок и попытка дня**
- «Новое слово» ≠ повторение по **состоянию карточки до ответа** (`CardStateBefore::state ∈ {new, learning}` → `Introductory`), а не по упражнению: это единственный признак, видный и тренировке (строка в руках), и игре (читает строку без замка), и он один для всех режимов. Утренний урок **не закрывает** попытку для «Тренировки»: на `new` / `learning` ядро не пишет ни одного оператора.
- Ошибка в минутных шагах урока тоже не закрывает: в уроке слово **учат**, а не проверяют; закрывать — значит отнять шаг 2 за первую же ошибку.
- `relearning` — без изменений: туда карточка попадает ошибкой того же дня, попытка уже закрыта.
- Групповой урок — те же правила (урок = 0 за новые, повторения в срок — 3 / 5). Снимается оговорка docs/32 §12.1 «`flash` на ступени 0 закрывает попытку, подтверждение на следующий день».
- `pretest` → `Introductory` (карточка `new`): «Знаю заранее» баллов не даёт, иначе это та же накрутка с 25 % угадывания.

**`lesson_review`**
- `new` даёт **только первый показ** слова в раунде: 2-й и 3-й показы — это второй шанс после ошибки, иначе 3 попытки × 25 % = 58 % угадывания, а с повторным прохождением раунда — 100 %. На 2-м / 3-м показе `record()` не вызывается вовсе (0 операторов), по признаку `LessonReviewState::triesAt(pos) > 0`.
- Ошибка на первом показе — `Failed`, закрывает день: это правило docs/28 («ошибка в любом режиме закрывает попытку») и единственная защита от перебора. Слово `new` не получит **ни сегодня, ни позже** (решение владельца О4; завтра оно уже «в срок» → 3), это **мягче**, чем кажется: ученик теряет 2, а не повторение.
- Повторное прохождение раунда: ничего (`already_today` для слов первого показа — по 1 оператору; это редкий путь).
- Лексема уже подтверждена (копия в другом курсе) → 0 (`not_due`): «новое» один раз за историю — правило docs/28.
- Слово, выпущенное из шагов урока и встреченное **до** «Тренировки» того же дня в «Караване» или подтянутое в `daily_review` (ревью, п. 3): пока лексема не подтверждена и за карточку сегодня нечего платить (`early` / `same_cycle` / `not_due`), ядро **ничего не пишет** при любом вердикте — попытка дня остаётся «Тренировке», ошибка в игре день не закрывает. Молчаливое подтверждение — **только на оплачиваемом повторении** (`review` / `long`); ошибка на созревшей неподтверждённой карточке закрывает день как у любого слова. Накрутки нет: единственная выплата неподтверждённой лексемы — `new` за первый показ в «Тренировке» (один раз) или созревшее повторение; что ученик увидел перевод в игре после ошибки — не отличается от самого урока часом раньше.
- Ошибка на первом показе в «Тренировке» помечает лексему `confirmed_source = lesson_fail` (ревью, п. 6): набор слов раунда — по локальному дню ученика, попытка — по Ташкенту, и без метки ученик западнее Ташкента после 00:00 по Ташкенту открывал бы новый раунд и получал `new`. С меткой лексема считается «решённой»: `new` не даётся никогда, созревшее повторение — 3 / 5 как обычно (ровно О4).
- Слово, не прошедшее «Тренировку» в день урока, `new` **не получает позже**: назавтра первое верное повторение в срок даёт `review` (3), а не `new` (2) — так ученик, пропустивший шаг 2, не выигрывает (2 + 3 = 5 против 3), а честное «вспомнил в срок» не называется «новым словом». Это отменяет docs/32 §3.3 шаг 1 («new — при первом верном проверяемом ответе»). Техника: `Passed` на неподтверждённой лексеме вне `lesson_review` → `confirmed_on = день`, `confirmed_source = training|game` **без очков**, дальше обычная классификация повторения.
- `flash`-запасной вариант (нет дистракторов) → `Introductory`: вина контента, не ученика; `new` слово не получит (самооценка = 0 — принцип), но и день не закроется.
- `source = lesson_review`, `source_id = training_sessions.id`; `confirmed_source = lesson_review` (верный первый показ) / `lesson_fail` (ошибка первого показа).

**Лимиты дня и практика**
- Практика — **третий вид начисления со своим лимитом** (3 сессии × ≤ 20 = 60 в день) **сверх** потолка словесных очков (решение владельца О2): при Free 20 новых + 20 повторений потолок 100 и так достижим словами, и игра «внутри потолка» давала бы 0 почти всем активным — это противоречит решению «игра даёт баллы». Максимум дня: Free 100 + 60 = 160, Pro 150 + 60 = 210; на экране «Сегодня 68 из 160: слова 48 из 100, игры 20 из 60». Альтернатива (внутри потолка, цифры не трогать) — одной строкой в §7.
- Free и Pro — одинаково (3 × 20); лимиты лежат в `limits.{free|pro}` на будущее.
- В недельный и месячный зачёт — одинаково, своими счётчиками в каждом зачёте (`week_practice_sessions`, `month_practice_sessions`): зачёты независимы (переход, разные версии).
- Слот сессии тратится, только если `earned > 0`: нечего платить — нечего и тратить (сбой / пустая сессия слот не сжигает).

**Практика: что верно и что оплачивается**
- «Верный ответ» = элемент (задание, слово диктанта, пара) **верно с первой попытки**, опечатка — верно (В8); решение владельца О3. Пары: последняя пара угадывается исключением, а неверная-затем-верная — это перебор; `pairs_timed` штрафует перебор временем, но правило одно на все режимы. Источник — `state.elements[*].{first, verdict}` и `state.pairs[*].{matched, wrong_left}` в руках у транзакции финала, без запроса. (`correct_first` не годится: исключает опечатку.)
- Оплачиваются только `completed` и `time_over`; `expired` (24 ч) и `replaced` — брошенные, 0. Retry ошибок — 0 и без слота: те же 1–5 элементов, что ученик только что видел, и он уже «бесплатен» для лимита Free — пусть будет бесплатен и для рейтинга.
- День и момент — **момент транзакции финала** (`now`), как у ответа (docs/32 §3.4 «граница суток»); слот — первые 3 **завершённые** сессии рейтингового дня, а не начатые: не нужен замок дня на открытии, брошенная игра не сжигает слот, игра, закрытая планировщиком в 00:10, уходит в понедельник (та же принятая аномалия, что у ответов). Экран показывает «оплачиваемых игр сегодня осталось N» из строки дня.
- Сессии по заданию центра — те же `practice_sessions`, те же правила; задание само очков не добавляет.
- Та же лексика подряд (8 слов урока в `pairs_timed`) — ограничено 3 × 20 = 60 в день, других защит не нужно; выключатель `leagues.scoring.practice_enabled` (`LEAGUES_SCORING_PRACTICE_ENABLED`) — как `game_enabled`.
- Баттлы, дуэли, раунды кубка — 0: PvP, свои очки, свои таблицы; баттлы в проде выключены.
- «Караван» — лексемные `review` / `long` по циклу срока как в v2; **`new` из игры снято** (следствие «новое — только в Тренировке»): теперь игра на словах урока того же дня даёт 0 честно и по `new`, и по `review` (срок не наступил), а «Пары на время» на тех же словах — практика, 1 за пару.

### 2.3. Неделя из 7 дней

`best_days` 5 → **7** в версии 2. Всё читает `ScoreRuleVersion::bestDays`: `LeagueService::rankedStandingsV2` (`row_number() ≤ 7` = все дни недели), `SessionScoreService::weekRatingDelta` (при 7 всегда равен `week_added`), `LeagueResource.best_days`, `ScoreRulesOverview`, TWA `weekBestDays()`. Механизм оставить (одна цифра, тесты уже параметризованы: `LeagueView.spec` «best_days: 7»), менять только показ:
- TWA: `league.rules_v2.best_days` при `days ≥ 7` → «В зачёт недели идут все 7 дней» (ru) / «Hafta hisobiga barcha 7 kun kiradi» (uz); фраза про ничьи остаётся.
- `/finish`: «в недельный рейтинг +N» показывать, только если `week_rating_delta ≠ week_added` (при 7 — никогда); API-поле не трогать.
- Ничьи без изменений: `long_words` = Σ `week_long` по дням, `active_days` = дни с очками (теперь до 7). Рамки дней «в зачёт идут N лучших» в TWA — только у кубка (`cup.best_days`, `counted_days` — своя настройка docs/33), лигу не касается.
- docs/13 §7.3 (абзац v2), docs/28 («Недельный максимум по пяти лучшим дням 500 / 750» → 7 дней: 1 120 / 1 470 с практикой), docs/32 §3.5, §5.1 — поправить.

---

## 3. Данные

### 3.1. Схема — одна миграция `2026_12_01_200001_add_practice_scoring_columns` (с `down()`; сделана в T2, §6.2)

| Таблица | Изменение | Почему |
|---|---|---|
| `learner_score_days` | `+ practice_count smallint default 0`, `+ practice_raw smallint default 0` (сырые факты: сессий с очками, сумма их `earned`), `+ week_practice_sessions smallint default 0`, `+ week_practice smallint default 0`, `+ month_practice_sessions smallint default 0`, `+ month_practice smallint default 0` | слоты (3) и очки практики в каждом зачёте; `week_points` / `month_points` остаются **итогом дня** (слова + практика) — таблицы недели, месяца и «За всё время» не меняются. `ADD COLUMN … DEFAULT` на PG — только каталог, без перезаписи; UPDATE остаётся HOT (индексов на новых колонках нет) |
| `score_credits` | `lexeme_id` → NULL-able, `word_id` → NULL-able; `source varchar(12)` → `varchar(16)`, `kind varchar(6)` → `varchar(8)`; `+ raw_points smallint null`; CHECK `source IN ('training','group_lesson','game','lesson_review','practice')`, `kind IN ('new','review','long','practice')`; partial unique `score_credits_practice_session_unique (source_id) WHERE source = 'practice'` (CONCURRENTLY на PG) | один журнал на все начисления (admin-страница дня, очистка, отчёт, исправление, `/finish`); `raw_points` — очки сессии до лимитов (у словесных NULL: выводится из `kind`); unique по сессии — гарантия БД «одна сессия — одно начисление» за замком сессии. Расширение `varchar` на PG — каталог. `unique(learner_id, rating_day, lexeme_id)` с NULL не конфликтует (PG и sqlite: NULL различны) — несколько практических строк в день допустимы |
| `learner_lexemes` | `confirmed_source varchar(8)` → `varchar(16)`; CHECK `+ 'lesson_review'` | источник подтверждения |
| `practice_sessions` | `+ rating_earned smallint null`, `+ rating_week smallint null`, `+ rating_month smallint null` | итог для `summary` без запроса в журнал; NULL — не оценивалась (сессии до выката, `off`, `expired`) |

`config/leagues.php` → `scoring`: `+ 'practice_enabled' => (bool) env('LEAGUES_SCORING_PRACTICE_ENABLED', true)`; версия 2: `best_days => 7`, `limits.free += ['practice_sessions' => 3, 'practice_per_session' => 20]`, то же `pro`. `ScoreRules::parse` требует оба ключа (иначе версия невалидна — как остальные). `ScoreLimits` += `practiceSessions`, `practicePerSession`. Enum'ы: `ScoreSource::LessonReview = 'lesson_review'`, `ScoreSource::Practice = 'practice'`, `ScoreKind::Practice = 'practice'`, `LexemeConfirmSource::LessonReview`.

`ScoreCount` (чистая функция, общая с исправлением дня) += `practice int`, `practiceSessions int`; `add(kind, rules, category, at, ?raw)`:
- словесный `kind`: как сейчас, но потолок считается по **словесной части**: `added = min(base, max(0, day_cap − (points − practice)))`;
- `Practice`: `practiceSessions ≥ limits.practiceSessions` → `[0, this]` (ничего не меняется, слот не тратится); иначе `added = min(raw, practicePerSession)`, `practiceSessions + 1`, `practice + added`, `points + added`. `cappedAt` — только словесный потолок (смысл `week_capped_at` не меняется).
- `replay()` получает `raw` из `score_credits.raw_points`.

### 3.2. Начисление за сессию практики — `Scoring\PracticeScoreService`

Контракт в домене Practice (`PracticeIsolationTest` запрещает практике импортировать сервисы Learning и ряд сервисов Engagement — `LeagueService`, `AchievementService`, …; новый сервис начисления в этот список добавить), привязка в `AppServiceProvider` через ту же обёртку хуков:

```php
namespace App\Domain\Practice\Contracts;
interface SessionScoreRecorder
{
    public function records(): bool;                                   // mode ≠ off, версии есть, practice_enabled
    public function record(ScoredSession $session): PracticeScoreOutcome; // ВНУТРИ транзакции финала, под practice_sessions FOR UPDATE
}
// Practice\DTO\ScoredSession (readonly): learnerId, sessionId, mode, earned (верных с первой попытки, без потолка),
//   eligible (completed|time_over и не retry), plan: Plan|Closure, now
// Practice\DTO\PracticeScoreOutcome: reason (credited|capped|limit|unpaid|nothing_earned|already|off), earned, weekAdded, monthAdded,
//   week/month: ?ScoreDayCount, firstCreditOfDay, firstCreditOfWeek, visible; toApi()
```

Алгоритм (`record()`), все операторы по PK / unique:

```
if !records() or !eligible or earned == 0: return reason (0 операторов)
day = ratingDay(now)
D = lockOrCreateDay(learnerId, day, plan)             // тот же код, что WordScoreService::lockDay — вынести в Scoring\Support\ScoreDayLocker
for T in [week, month]:
    if version(T) < 2: added[T] = 0; continue
    [added[T], after[T]] = ScoreCount::of(D, T)->add(Practice, rules(T), category(T), now, raw: earned)
INSERT score_credits (learner, day, lexeme_id NULL, word_id NULL, source 'practice', source_id, kind 'practice',
                      raw_points = earned, week_points = added.week, month_points = added.month) ON CONFLICT DO NOTHING
if 0 rows: return already                             // сессия уже оплачена (unique по source_id) — день не трогаем
UPDATE learner_score_days: практические и итоговые колонки обоих зачётов, practice_count += 1, practice_raw += earned
return outcome(firstCreditOfDay = строка дня создана этим вызовом, …)
```

Вызывающий (`PracticeSessionService`) пишет `rating_earned / rating_week / rating_month` в **тот же** UPDATE строки сессии, что и финал. Три точки финала сводятся в один приватный `settle(session, reason, now)`: ветка `completed` в `accept()`, ветка `completed` в `swap()`, `finish()` (`time_over`; `expired` / `replaced` → `settle` считает `eligible = false`, пишет `rating_* = 0`). `claimExpired` (планировщик, условный UPDATE без замка) — `expired`, не оплачивается, не трогать. `earned` считается из `state` в PHP: элементы с `first && verdict ∈ {correct, typo}`; раунды пар — `|matched| − |wrong_left ∩ matched|`.

Правка `WordScoreService` (ядро, §2.2): (1) после `lexemeId`-проверки: `before.state ∈ {new, learning}` и `source ≠ lesson_review` → `Introductory` (в игре `before` ленивый — читается здесь; это +1 оператор на `Failed` / `Assisted` игры и −2 на карточках в шагах тренировки); (2) `confirmed_on IS NULL`: `source = lesson_review` → `credit(New)`; иначе `changes += confirmation()` и далее `repetition()` как есть; (3) `ScoreSource::LessonReview` в `confirmation()` → `confirmed_source = lesson_review`. `confirmation()` по-прежнему оплачивает наступивший срок (`last_credit_due_at`) — для молчаливого подтверждения на созревшем повторении это и есть тот цикл, который дальше кредитуется `review`: оставить порядок «подтвердить → классифицировать → `last_credit_due_at = due`» без двойной записи.

Хуки: `WordScoreHooks` → `ScoreHooks implements AnswerScoreRecorder, SessionScoreRecorder`: размещение в группу недели по `firstCreditOfDay` (ученик, играющий только в практику, должен попасть в таблицу недели), `score.day_capped` — только для словесных зачётов, достижение — как есть.

### 3.3. Идемпотентность и гонки

| Сценарий | Защита |
|---|---|
| Повтор запроса, завершающего сессию (последний ответ, `/start`, `GET` после `time_over`) | финал происходит один раз под `practice_sessions FOR UPDATE` (статус проверяется под замком: `refuseEnded`, `isTimeOver`); повтор `request_id` отдаёт `practice_attempts.result`; последняя линия — partial unique `(source_id) WHERE source = 'practice'`, `INSERT … ON CONFLICT DO NOTHING` → 0 строк → день не трогается |
| Два «финала» одной таймерной игры (ответ после дедлайна в одной вкладке ∥ `GET /sessions/{id}` → `closeTimeOver` в другой) | оба берут `FOR UPDATE` строки сессии; второй видит `finished` и выходит до `settle` |
| Две сессии одного ученика | невозможны (`active_learner_id` unique); `replaceActive` закрывает старую (`replaced` → 0) и создаёт новую в одной транзакции |
| Финал практики ∥ ответ тренировки / игры того же ученика | строка дня `FOR UPDATE` сериализует: слоты и потолок не превышаются (READ COMMITTED, второй читает зафиксированные счётчики) |
| Финал практики ∥ исправление дня | исправление: `league_groups FOR SHARE → learner_lexemes → learner_score_days`; практика: `practice_sessions → practice_records → learner_score_days` — общая только строка дня, цикла нет |
| Первое начисление дня с двух путей (практика и тренировка) | `insertOrIgnore` строки дня + повторное чтение под замком — как `lockDay` сейчас |
| Полночь | день — `now` финала; `pairs_timed` живёт 60 с, расхождение в минуты |

**Порядок замков (общий, дополняет docs/32 §3.7 и docs/16 §9):** `learners → {training_sessions | game_runs | practice_sessions} → {word_repetitions | practice_records} → league_groups(S) → learner_lexemes → learner_score_periods → learner_score_days → learner_daily_stats → …`. Ни одна транзакция не берёт `practice_*` после `learner_score_days`, ни `learners` / `training_sessions` / `word_repetitions` после неё. Тест на взаимную блокировку на PG (fork): тренировка `/review` ∥ ответ игры ∥ финал практики ∥ исправление дня одного ученика — без deadlock, день = сумма журнала.

### 3.4. Бюджет SQL горячих путей

| Путь | Сейчас | После | Чем закрепить |
|---|---|---|---|
| ответ практики (не последний), любой режим | ≤ 6 | **≤ 6** (0 новых: `earned` не считается до финала) | `PracticeQueryBudgetTest::BUDGET_ANSWER` |
| последний ответ / `time_over` в `live`, строка дня есть | ≤ 7 | **+3** (день FOR UPDATE, INSERT журнала, UPDATE дня); первое начисление дня **+5**; первое начисление недели и месяца **+8** (+1 чтение подписки при холодном кэше тарифа); `off` — 7 (замерено, T3) | `PracticeScoreSessionTest`, `PracticeScoreServiceTest` |
| `/review` на карточке `new` / `learning` в `live` | +2 (`closed` / `not_due`) | **+0** | `WordScoreQueryBudgetTest` |
| `/review` на созревшем повторении | 19 | 19 | без изменений |
| ответ игры `Failed` / `Assisted` | +2 | +3 (чтение карточки для проверки «учится ли») | `WordScoreQueryBudgetTest` |
| созревшее слово без подтверждения (молчаливое подтверждение + `review`) | 5 (как `new`) | 5; первая встреча с `long` — 6 (метки) | `WordScoreQueryBudgetTest` |
| `lesson_review` ответ, первый показ | 0 очков | как тренировка: +2 без начисления, +5 начисление, +7…+10 первое начисление дня | новый бюджет в `LessonReviewFlowTest` |
| `lesson_review` ответ, 2-й / 3-й показ | 0 | 0 | там же |
| `GET /today` | 5 (K10) | 5: новые колонки — в том же скаляре `score_day`, три итога — три подзапроса в том же операторе (§4) | `TwaTodayMeQueryBudgetTest` / `LeagueApiV2Test` |

### 3.5. Влияние на остальное

- **Месяц v2** (`MonthlyRatingService::upsertScoresV2`): `SUM(month_points)` уже включает практику — без изменений; `long_words` фильтрует `kind = 'long'` — практика не попадает. Сигналам администратора можно добавить `practice_points` (из дня) — необязательно.
- **«За всё время»** (`ScoreTotalsService`): `SUM(month_points)` — включает; `long_words` из `learner_lexemes` — не затронуто. Без изменений.
- **Исправление дня** (`ScoreCorrectionService`): `creditedLexemes()` / `lockLexemes()` — только `lexeme_id IS NOT NULL`; `credits()` читает `raw_points`; `ScoreCount::replay` воспроизводит практику по `id` (первые 3 оплаченные). Аннулирование начисления практики не меняет `practice_sessions.rating_*` (итог старой игры останется с «+20» — принято, редкий путь администратора; при желании — одно UPDATE по `source_id`). Неделя «заморожена» — как сейчас.
- **Очистка** (`ScoreCreditPruner`): по `rating_day` — практические строки уходят вместе с днём.
- **Отчёт** `score.credited` (`ScoreDayReport`): считает строки журнала — добавить `practice_credits`, `practice_points` (из строк дня).
- **Удаление ученика:** каскады FK `learner_score_days`, `score_credits`, `practice_sessions` — как сейчас.
- **/admin** «Очки по дням» и журнал дня: строка практики — «Игра: {режим} #{id}, верных {raw_points} → +{week}/+{month}», колонка лексемы пустая; «Правила» — лимиты практики и «все 7 дней». Бюджеты страниц (`ScoreAdminPagesTest`) — числа прежние (новые колонки в тех же строках).
- **Напоминание после урока** (docs/31 §5б, `lang/*/reminders.php`): текст «игра даёт закрепить» дополняется «и до 20 баллов рейтинга» — теперь это правда; напоминание следующего дня (`score_due`) — без изменений.

---

## 4. Три числа и пояснение

**Эндпоинт.** Не новый: расширяется `GET /today.score_today` (`ScoreTodayService`, K10 — скаляры одного оператора, 0 новых операторов):

```json
"score_today": {
  "points": 68, "cap": 160, "category": "free",
  "words": {"points": 48, "cap": 100}, "new": [10, 20], "review": [6, 20],
  "practice": {"points": 20, "max": 60, "sessions": [1, 3]},
  "remaining": 92, "day_ends_at": "2026-12-02T19:00:00Z", "month": null,
  "totals": {"week": 153, "month": 215, "all_time": 1420, "counted_since": "2027-01-01"}
}
```

- `points` / `cap` — **итог дня** (всё, что идёт в рейтинг) и его максимум (`day_cap + practice_sessions × practice_per_session`); `words` — словесная часть с своим потолком. Форма `new` / `review` прежняя.
- `totals`: три подзапроса в том же операторе по unique `(learner_id, rating_day)`: `week = SUM(week_points) WHERE rating_day ∈ [понедельник, воскресенье] AND week_version >= 2` (≤ 7 строк; при 7 днях равно очкам в таблице группы), `month = SUM(month_points) WHERE rating_day ∈ [1-е, конец] AND month_version >= 2` (≤ 31; то же, что `league_month_scores.points` после ближайшего обновления — свежее его), `all_time = SUM(month_points) WHERE month_version >= 2` (индексный диапазон всех дней ученика: ~365 строк в год, доли мс; свежее `learner_score_totals`, который отстаёт до 10 мин — иначе «всего» не сходилось бы с «+3» только что). Риск роста через 2–3 года — заменить на `learner_score_totals.points` + дни новее его `updated_at` (запас: ещё один скаляр). `counted_since` = 1-е число первого месяца на v2 (`ScoreRules::allTimeStart()`: сам `starts_on`, если это 1-е, иначе следующее 1-е; тот же день отдаёт `GET /league/all-time`) — с него реально суммируются дни (`month_version >= 2`), см. §5.
- Кэш: не нужен (K10 читает строки ученика в одном операторе, docs/19 §3 п. 1 — своё состояние не кэшируем). Ключи Redis не меняются.
- Места (`rank`) остаются во вкладках: место недели — в группе, месяца — среди всех, «За всё время» — среди всех; собирать их в один блок дорого (три разных таблицы) и не просилось.

**Где в TWA.**
- «Сегодня» — `ScoreTodayCard`: верх «Баллы сегодня 68 из 160», две строки «Слова 48 из 100 · новые 10/20 · повторения 6/20» и «Игры 20 из 60 · игр 1 из 3»; низ — **три числа** «Неделя 153 · Месяц 215 · Всё время 1 420» с иконкой «?» → лист пояснений.
- Профиль (`ProfileView`) — те же три числа из уже загруженного `today` (0 запросов; сейчас профиль берёт из него место лиги).
- Вкладка «Рейтинг»: под сегментами одна строка пояснения выбранного периода (ниже) — в `LeagueView`, `MonthlyRatingView`, `AllTimeRatingView`; у «За всё время» уже есть «Учёт с {date}».
- Итог практики (`PracticeSessionView`): «+20 баллов рейтинга · оплачиваемых игр сегодня осталось 2» / «Лимит оплачиваемых игр на сегодня исчерпан — игра без баллов» / «Повтор ошибок баллов не даёт»; хаб (`PracticeHubView`) — «Зачётных игр сегодня: 1 из 3» из стора `today`, если он загружен (API хаба не меняется, бюджет 10 держится). **API уже отдаёт (T3):** `summary.rating: {earned, week: int|null, month: int|null, reason} | null` — `earned` — верных с первой попытки, `week`/`month` — что получил зачёт (`null` — зачёт на v1), `reason` — `credited` («+N») | `limit` («лимит оплачиваемых игр исчерпан») | `nothing` («верных с первой попытки нет») | `unpaid` (повтор ошибок / брошенная) | `not_counted` (оба зачёта на v1, показывать как «прежние правила»); `null` — блок не показывать. Показывать `week`, если > 0, иначе `month` (как чип ответа). Остаток оплачиваемых игр — из `score_today.practice.sessions` (T6), в итоге сессии его нет.
- Итог урока (`FinishedView`, `mode = lesson`): вместо «+0» — «Баллы за новые слова — в Тренировке: +2 за каждое» (кнопка шага 2 уже там).
- Чип «+2» после ответа в «Тренировке» — уже общий (`training.noteScore` по `score.week`), нужен только `score` в ответе `lesson_review`.

**Тексты пояснений** (ключи `score.explain.*`, ru / uz; коротко, без вёрстки):
- `week`: «Неделя: баллы с понедельника, все 7 дней. Место — среди вашей группы до 30 человек своей лиги; в понедельник лучшие поднимаются выше.» / «Hafta: dushanbadan boshlab barcha 7 kun ballari. O'rin — o'z ligangizdagi 30 kishigacha guruh ichida; dushanba kuni eng yaxshilar yuqoriga ko'tariladi.»
- `month`: «Месяц: баллы с 1-го числа. Место — среди всех учеников {Free|Pro}; лучшие трое получают приз.» / «Oy: oyning 1-kunidan boshlab ballar. O'rin — barcha {Free|Pro} o'quvchilar orasida; eng yaxshi uchtasi sovrin oladi.»
- `all_time`: «За всё время: баллы с {date} — с запуска новых правил. Баллы до этой даты сюда не входят.» / «Barcha vaqt: {date} dan — yangi qoidalar boshlangan kundan. Bu sanagacha olingan ballar bu yerga kirmaydi.»
- `why`: «Почему числа разные? Неделя начинается в понедельник, месяц — 1-го числа, а место зависит от соперников: в неделе это ваша группа, в месяце — все ученики.» / «Nima uchun raqamlar farq qiladi? Hafta dushanbadan, oy 1-kundan boshlanadi; o'rin esa raqiblarga bog'liq: haftada — guruhingiz, oyda — barcha o'quvchilar.»

«История v1 не переносится» (В1) — **показывать явно**, одной фразой в `all_time` («Баллы до этой даты сюда не входят»): иначе ученик с 4 000 очков v1 решит, что их потеряли. Старые очки видны в месяцах v1 как закрытые таблицы (пока их не скрыли) — не обещаем ничего больше.

---

## 5. Переход на сервере

Решение владельца (О1, 30.11.2026): **«сразу же»** — не ждать 01.01.2027. Старт — ближайшая граница периода после выкладки кода §6 и проверки на стенде.

**Что может стартовать когда (по коду).** Версию период получает при создании своей строки: `LeagueService::currentWeek` / `MonthlyRatingService::currentMonth` пишут `rules_version = ScoreRules::versionFor(первый день)` — версия ≥ 2 только в `live` и только если `starts_on ≤ первого дня периода` (понедельник недели, **1-е число месяца**); дальше строка не меняется (`LeagueScoringCutoverTest`). Значит:
- **неделя** стартует с ближайшего понедельника ≥ `starts_on`;
- **месяц — только с 1-го числа**: декабрь создан 01.12 с версией 1 и доигрывает по v1 до конца (`learner_daily_stats`, потолок 300, одна общая таблица, призы декабря — как обычно); первый месяц v2 — **январь 2027**;
- **«За всё время»** считается из месячного зачёта дней v2 (`learner_score_days.month_version >= 2`, `ScoreTotalsService`) — то есть **с 01.01.2027**, `counted_since` = первый день v2-месяца; декабрьские недели v2 в него не входят.

**Дата:** `LEAGUES_SCORING_V2_STARTS_ON` = ближайший понедельник после готовности T3–T7 и стенда — **07.12.2026**, если код выкачен и проверен к пятнице 04.12, иначе **14.12.2026**. Январь и «всё время» — автоматически с 01.01.2027 той же датой (она меньше любого 1-го января).

**Что увидит ученик в декабре** (неделя v2, месяц v1):
- «Сегодня»: карточка `ScoreTodayCard` с **недельным** зачётом («Сегодня N из 160», слова / игры); для месяца — подпись «Месяц декабря считается по прежним правилам до 1 января» (`score_today.month.version = 1` — TWA показывает подпись, не числа; `totals.month` — пусто до января, `totals.all_time` — пусто с подписью «учёт с 01.01.2027»);
- вкладка «Неделя» — новые правила с понедельника старта: группа своей категории, «+2» в «Тренировке», баллы за игры, «все 7 дней»; баллов за урок нет;
- вкладка «Месяц» — декабрь по старым правилам (одна таблица, прежние числа и пояснение «до 1 января — прежние правила»); с 01.01 — две таблицы Free / Pro;
- вкладка «За всё время» — появляется с 01.01.2027 (`enabled: false` до первого дня v2-месяца — так уже работает `AllTimeRatingService`), «Учёт с 1 января 2027»;
- `/finish` урока — «Баллы за новые слова — в Тренировке», после «Тренировки» — «+N», после игры — «+N баллов рейтинга · осталось K зачётных игр».

**Вариант «всё время» с понедельника старта** (не реализовывать без владельца): считать `learner_score_totals` не из месячного, а из **недельного** зачёта дней (`week_version >= 2`, категория недели), пока месяц v1, и переключиться на месячный с января. Цена: две разные категории у одного дня (неделя Free, месяц Pro) дают расхождение «всё время» с таблицей месяца; `ScoreTotalsService`, `MonthlyRatingService::upsertScoresV2` и «свежесть своей строки» (docs/32 §12.11) привязаны к `month_*` — переделка на день-два плюс отдельная ветка тестов, ради трёх недель декабря. Не рекомендую; альтернатива с тем же эффектом и без кода — честная подпись «Учёт с 1 января 2027».

**Порядок (владелец / devops), всё — `make shell` на проде:**
1. Выкатить код с `LEAGUES_SCORING_MODE=off`; `php artisan migrate --force` (`2026_12_01_200001`: каталожные изменения колонок, partial unique CONCURRENTLY — секунды). Проверить, что `lexemes:backfill` (и `--decks`) уже выполнялись (DEVOPS §14.4 п. 2); `learner_lexemes:backfill` — **необязателен** (§1.6), но безвреден.
2. `LEARNING_ACCEPT_LEGACY_CHOICE_QUALITY=false` (иначе `reverse` / `audio` старых клиентов — `NotChecked`, 0 и закрытая попытка). Проверить по `product_events`, что старых клиентов нет.
3. За 1–3 дня до понедельника старта: `LEAGUES_SCORING_V2_STARTS_ON=2026-12-07` (или `-14`), `LEAGUES_SCORING_MODE=live`, `php artisan config:cache`, перезапуск воркеров и Octane. До понедельника все периоды — версия 1: начисления **пишутся** в `learner_lexemes` / строки дня / журнал (версия 1 → очки 0, ничего не видно — поведение `shadow`), экраны v2 закрыты (`visible = false`, `score_today = null`, «За всё время» `enabled: false`); `LadderPolicy::scoringForm` сразу подаёт `meaning` вместо `flash` на зрелой ступени (В3). `php artisan leagues:scoring-cutover` — план без записи: текущая неделя — 1, следующая — 2, декабрь — 1, январь — 2.
4. В понедельник старта после 00:05 по Ташкенту (`leagues:close-week` закрыл прошлую неделю по v1) — `php artisan leagues:scoring-cutover --apply` (или дождаться планировщика): строка новой недели создаётся с версией 2. 01.01 после закрытия декабря (03:00, `leagues:close-month`) январь получает версию 2 сам (`currentMonth`); `--apply` ещё раз — не повредит.
5. После первого начисления января — `php artisan leagues:refresh-month --full` один раз (строки месяца и «За всё время»); дальше расписание. В декабре эта команда для v2 ничего не строит (месяц v1).

**Откат.** `LEAGUES_SCORING_MODE=off` + `config:cache` + перезапуск: новые периоды — v1 (`learner_daily_stats` пишется всё время), новых начислений v2 нет. Открытые периоды с записанной версией 2 **остаются v2 и замирают** (таблица считается из строк дня, которые перестали расти). Для отката посреди периода — команда `leagues:set-period-version {week|month} {starts_on} 1` (задача T10: UPDATE строки периода; `learner_score_periods` и строки дня не трогать — таблица v1 их не читает; аудит). Миграцию `2026_12_01_200001` откатывать не нужно (колонки пассивны); её `down()` сворачивает журнал (`practice`-строки удаляются, `lesson_review` → `training`).

---

## 6. Задачи реализации

Исполнители: **A** — architect (ядро, блокировки, схема), **C** — coder. Оценка: S — до половины дня агента, M — день, L — два-три дня. Порядок — сверху вниз; T2 и T3 можно вести параллельно после T1; T4 — после того как параллельный агент закончит правки `LessonReviewService` / `LessonReviewState`.

| # | Задача | Кто | Файлы | Definition of Done и тесты |
|---|---|---|---|---|
| T1 (S) | Docs до кода: §6.3 | C | docs/32, 28, 31, 13, 03, 04, 06, 16, 19, 42, 43, USER_GUIDE, DEVOPS | правки согласованы с этим документом; docs/32 получает §13 «Изменение 30.11.2026» со ссылкой сюда |
| T2 (M) ✅ | **Ядро слов:** `config/leagues.php` v2 (`best_days` 7, `practice_*` лимиты, `practice_enabled`), `ScoreRules::parse`, `ScoreLimits`, `ScoreCount` (практика, потолок по словесной части), enum'ы, миграция §3.1, `WordScoreService` (Introductory по состоянию, `new` только `lesson_review`, молчаливое подтверждение), `LearnerLexeme`/`ScoreCredit` модели — **сделано 30.11.2026, §6.2** | **A** | `app/Domain/Engagement/{Services/Scoring,Support,Enums,DTO}`, `app/Domain/Learning/Enums`, `database/migrations` | `WordScoreServiceTest`: матрица §2.1 — `new`/`learning` любого источника → 0 операторов, попытка открыта; `lesson_review` первый показ → `new`; `lesson_review` на подтверждённой → `not_due`; неподтверждённая на созревшем повторении → `review` + `confirmed_on`, без `new`; игра → `new` нет; `relearning` без изменений; `ScoreCountTest`: практика 3 слота, 20 за сессию, сверх — 0 и слот не тратится, словесный потолок не учитывает практику, `replay` с `raw`; `WordScoreQueryBudgetTest` §3.4; `WordScoreSchemaTest` up/down/up на PG и sqlite; `ScoreRulesTest` (версия без `practice_*` невалидна) |
| T3 (L) ✅ | **Начисление практики:** контракт `SessionScoreRecorder` + DTO (Practice), `Scoring\PracticeScoreService`, `Scoring\ScoreDayLocker` (вынос `lockDay` из `WordScoreService`), `WordScoreHooks` на оба контракта, `PracticeSessionService::settle()` в трёх точках финала + расчёт `earned` из `state`, колонки `rating_*`, `summary.rating` — **сделано 30.11.2026, §6.2a** | **A** | `app/Domain/Practice/{Contracts,DTO,Services/PracticeSessionService.php}`, `app/Domain/Engagement/Services/Scoring/*`, `AppServiceProvider` | `PracticeScoreTest`: completed / time_over платят, expired / replaced / retry / 0 верных — нет; 4-я сессия дня → 0 (`limit`), слот при `earned = 0` не тратится; опечатка — верно, не-первая попытка — нет; пары — `wrong_left`; оба зачёта, неделя v1 + месяц v2 (переход); `off` / `practice_enabled = false` — 0 операторов; первое начисление дня сажает в группу недели (хук); `PracticeScoreRaceTest` (PG, fork): два финала одной таймерной игры → одно начисление; финал ∥ `/review` ∥ игра ∥ исправление дня — без deadlock, день = журнал; `PracticeQueryBudgetTest` §3.4; `PracticeIsolationTest` зелёный (практика не импортирует Engagement) |
| T4 (S) | `lesson_review` → `record()` на первом показе (`triesAt(pos) === 0`), `Passed`/`Failed`/`Introductory` (flash-запасной), `ScoredAnswer(source: LessonReview, before из $repetition, plan из entitlement)` внутри транзакции ответа после `training_sessions FOR UPDATE`, `ReviewOutcome.score` | C (спека здесь; ревью A) | `LessonReviewService::answer`, `LessonReviewFlowTest` | тесты: первый показ верно → `+2` и чип; ошибка → 0 и `last_attempt_on = today`; 2-й показ → 0 операторов очков; повтор раунда → `already_today`; после утреннего урока (шаги) `new` даётся; бюджет §3.4; `word_repetitions` / `training_reviews` / `learner_daily_stats` по-прежнему не меняются |
| T5 (M) ✅ | Исправление дня с практикой: `ScoreCorrectionService` (NULL-лексемы, `raw_points`, replay), `ScoreDayReport` (+`practice_points`), `ScoreCreditPruner` (без изменений) — **сделано 30.11.2026, §6.2a** | **A** | `Scoring/ScoreCorrectionService.php`, `ScoreDayReport.php` | `ScoreCorrectionTest`: аннулировать начисление практики → день пересчитан, 4-я сессия становится оплаченной при replay? — **нет**: replay по `id` воспроизводит первые 3 из неаннулированных (документировать); повтор ничего не меняет; `PruneScoreCreditsTest` |
| T6 (M) | API: `score_today` (§4, `ScoreTodayService` + `ScoreDayCount`/`ScoreToday.toArray`), `SessionScoreService` для `lesson_review` (убрать исключение, `source IN (training, group_lesson, lesson_review)`), `summary.rating` практики (`PracticeSessionResource`, из `rating_*` сессии и `score_today`-слотов — 0 запросов), `types.ts` | C | `Http/Resources/Twa/*`, `Scoring/ScoreTodayService.php`, `Scoring/SessionScoreService.php`, `Practice/DTO/SummaryView.php` | контракт docs/04 A.2a, A.3, docs/16 §6.4 / §7.2; `LeagueApiV2Test` / `TwaTodayMeQueryBudgetTest` бюджет 5; `/finish` урока в `live` отдаёт `earned = 0` с ключом (TWA решает текст) |
| T7 (L) | TWA (§4): `ScoreTodayCard` (слова / игры / три числа / пояснения), `ProfileView` три числа, строки пояснения в трёх вкладках, `league.rules_v2.best_days` при 7, `FinishedView` (дельта недели скрыта при равенстве; подсказка про Тренировку в уроке), `PracticeSessionView` итог, `PracticeHubView` остаток, i18n ru / uz | C | `resources/twa/src/{views,components,i18n,api/types.ts}` | vitest-снимки всех состояний (нет `score_today`, неделя v1 + месяц v2, лимит игр исчерпан, retry), `LeagueView.spec` «все 7 дней», uz-строки в `I18N_UZ_REVIEW.md` |
| T8 (S) | /admin: журнал дня и «Очки по дням» — строки / колонки практики, `ScoreRulesOverview` (лимиты практики, 7 дней), `LeagueMonthReview` — колонка «Игры» в днях кандидата | C | `app/Filament/...`, `ScoreRulesOverview.php` | `ScoreAdminPagesTest` бюджеты прежние |
| T9 (S) | Тексты бота: напоминание после урока («…и до 20 баллов рейтинга»), USER_GUIDE §5 (лиги, месяц, всё время, игры), `PROGRESS.md` | C | `lang/{ru,uz}/reminders.php`, docs | тесты текстов `LessonNudge*` |
| T10 (S) | `leagues:set-period-version {week|month} {Y-m-d} {1|2}` — откат посреди периода (UPDATE строки периода, аудит, `--dry-run`), docs/43 | C | `app/Console/Commands`, docs/43 | тест: открытый период v2 → v1, таблица недели считается по `learner_daily_stats`; закрытый — отказ |
| T11 (S) | Стенд PG (`PerfSeeder`): EXPLAIN трёх итогов `/today` на ученике с годом истории; замер финала практики | A | `tests/Feature/Perf`, docs/38 | числа в docs/44 §3.4 подтверждены |
| T12 | Ревью раздела (один раз на весь diff) | reviewer | — | — |

### 6.2. T2: что сделано (architect, 30.11.2026)

- **Конфиг** (`config/leagues.php`): `scoring.practice_enabled` (`LEAGUES_SCORING_PRACTICE_ENABLED`, в `.env.example`); версия 2: `best_days => 7`, `limits.{free|pro} += practice_sessions: 3, practice_per_session: 20`. `ScoreRules::parse` требует оба ключа (версия без них невалидна), `ScoreRules::practiceEnabled()`; `ScoreLimits` += `practiceSessions`, `practicePerSession`, `practiceMax()`, `dayMax()`; `ScoreRuleVersion::pointsFor(Practice) = 0` (очки практики — свои, `raw_points`).
- **Enum'ы:** `ScoreSource::LessonReview = 'lesson_review'`, `ScoreSource::Practice = 'practice'`, `ScoreKind::Practice = 'practice'` (+ `isWord()`), `LexemeConfirmSource::LessonReview`.
- **`ScoreCount`** (чистая функция, общая с исправлением дня): `practice`, `practiceSessions`, `wordPoints()`; `add(kind, rules, category, at, ?raw)`: словесный потолок считается по `points − practice`; `Practice` — слот, пока `practiceSessions < limit` и `raw > 0`, `added = min(raw, per_session)`, потолок дня не трогает; `replay()` берёт `raw` из начисления. Тест — `tests/Unit/Engagement/ScoreCountTest.php`.
- **Миграция `2026_12_01_200001_add_practice_scoring_columns`** (одна для T2–T4, `down()` сворачивает: `practice`-строки журнала удаляются, `lesson_review` → `training`): `learner_score_days` + `practice_count`, `practice_raw`, `week_practice_sessions`, `week_practice`, `month_practice_sessions`, `month_practice`; `score_credits`: `lexeme_id` / `word_id` NULL-able (PG — `DROP NOT NULL`; sqlite — правка определения таблицы, как `2026_10_28_400001`), `source` → varchar(16), `kind` → varchar(8), `+ raw_points smallint null`, CHECK'и (`source`, `kind`, **`score_credits_practice_shape_check`**: `(source = 'practice') = (lexeme_id IS NULL)` и у практики `raw_points IS NOT NULL`), partial unique `score_credits_practice_session_unique (source_id) WHERE source = 'practice'` (CONCURRENTLY, `$withinTransaction = false`); `learner_lexemes.confirmed_source` → varchar(16) + CHECK; `learner_score_days_practice_check` (`0 ≤ *_practice ≤ *_points`); `practice_sessions` + `rating_earned`, `rating_week`, `rating_month` (модель `PracticeSession` не тронута — T3). Тесты — `WordScoreSchemaTest` (колонки, уникальность практики, down/up со сворачиванием и возвратом NOT NULL).
- **`WordScoreService`:** (1) карточка `new` / `learning` до ответа и источник ≠ `lesson_review` → `Introductory`, 0 операторов (игра читает карточку для этого: +1 на `Failed` / `Assisted`); (2) `confirmed_on IS NULL`: `lesson_review` → `new`, иначе молчаливое подтверждение (`confirmed_on`, `confirmed_source = training|game`) и обычная классификация повторения — созревшее слово без подтверждения платит `review` / `long` сразу; (3) первая встреча лексемы вставляет строку с итоговыми значениями и для `review` / `long` (длинное — ещё `+1 UPDATE` меток); (4) `countOf(row, prefix)` — общий разбор строки дня для T3; `ScoreDayCount` += `practicePoints`, `practiceSessions`, `practiceSessionsLimit`, `practicePerSession`, `wordPoints()`, `dayMax()` (`toArray()` не менялся — T6); `WordScoreHooks::justCapped` — по словесной части. Бюджет: `WordScoreQueryBudgetTest` (учебные карточки — 0; молчаливое подтверждение не в срок — 2; первая встреча + long — 6; остальное прежнее, `/review` ≤ 19).
- **Точка входа T4** готова и покрыта на уровне ядра (`WordScoreServiceTest`: `wssNew()` = `Passed` с `source: LessonReview`; ошибка первого показа — `Closed`, назавтра `review`; подтверждённая — 0; `flash`-запасной — вердикт `Introductory` от вызывающего). `LessonReviewService` вызывает `record()` на первом показе слова (T4 сделана).
- **Вытянуто из T8 ради зелёных тестов:** `lang/ru/admin.php` — подписи `kind.practice`, `source.lesson_review`, `source.practice`; строка правил в `/admin` («новое слово — 2 (только в закреплении урока) … неделя — все 7 дней», `best_days_all` / `best_days_some`). Остальной /admin — T8.
- **Тесты, переписанные под новые правила:** `WordScoreServiceTest` (матрица §2.1: `Introductory` по состоянию для урока / группового урока / игры, `new` только из `lesson_review`, молчаливое подтверждение, игра без `new`, `relearning`, практика сверх потолка), `WordScoreTrainingTest` / `PhraseWordScoreTest` / `DeckWordScoreTest` / `ReviewScoreBlockTest` (урок по HTTP — 0; созревшее слово назавтра — `review` 3 с молчаливым подтверждением), `GameWordScoreTest` (shadow: `long`, не `new`), `LeagueV2Test` (все 7 дней = 350; механизм «лучших дней» проверяется при `best_days = 5` через конфиг), `LeagueApiV2Test` (`best_days: 7`), `ScoreRulesTest`, `ScoreAdminPagesTest`; хелперы «новое слово» в `LeagueV2BudgetTest`, `LongRecallAchievementTest`, `LeagueScoringCutoverTest`, `AllTimeRatingTest`, PG-гонках (`WordScoreRaceTest`, `LeagueV2RaceTest`) — через `lesson_review`.
- **Отклонения от §3.1:** добавлены два CHECK'а (`score_credits_practice_shape_check`, `learner_score_days_practice_check`) — бесплатная последняя линия для T3; `ScoreDayCount.toArray()` пока без практических ключей (T6). PG-гонки на стенде не прогонялись (PostgreSQL недоступен в этой сессии) — обязательны до `live` (T3/T11).

### 6.2a. T3 и T5: что сделано (architect, 30.11.2026)

**T3 — начисление за сессию практики.**
- Контракт `App\Domain\Practice\Contracts\SessionScoreRecorder` (`recordsPractice(): bool`, `recordSession(ScoredSession): PracticeScoreOutcome`), DTO `Practice\DTO\ScoredSession` (`learnerId, sessionId, mode, earned, eligible, plan: Plan|Closure, now`), `Practice\DTO\PracticeScoreOutcome` (`reason, earned, weekAdded, monthAdded, week/month: ?ScoreDayCount, visible, firstCreditOfWeek, firstCreditOfDay`; `sessionColumns()` → `rating_earned / rating_week / rating_month`), enum `Practice\Enums\PracticeScoreReason` (`credited | limit | nothing | unpaid | already | off`). Привязка — `AppServiceProvider`: `SessionScoreRecorder → WordScoreHooks` (та же обёртка хуков, что у слов: имплементирует оба контракта, `seat()` — размещение в группу недели после commit по `firstCreditOfDay`; T4 этот класс не трогает).
- `Scoring\ScoreDayLocker::lockOrCreate(learnerId, day, plan, now)` — вынесенная из `WordScoreService::lockDay` строка дня (создание с фиксацией периодов; тариф спрашивается только при создании). `ScoreCount::fromDayRow(row, prefix)` — общий разбор строки дня. `WordScoreService` переведён на них.
- `Scoring\PracticeScoreService` (`#[Scoped]`): алгоритм §3.2 как спроектирован — `records`/`eligible`/`earned` без операторов; `lockOrCreate` → `ScoreCount::add(Practice, raw: earned)` в обоих зачётах → `INSERT score_credits (source practice, source_id = сессия, kind practice, lexeme_id/word_id NULL, raw_points) ON CONFLICT DO NOTHING` (0 строк → `already`, день не трогается) → `UPDATE learner_score_days` (`*_points`, `*_practice`, `*_practice_sessions`, `practice_count`, `practice_raw`). `visible` — как у слов.
- `PracticeSessionService::settle(session, snapshot, state, reason, learner, now)` в трёх точках финала — `accept()` (последний элемент), `swap()` (диктант), `finish()` (`time_over`, `expired`, `replaced`) — **после** `practice_records`, в том же UPDATE строки сессии (`rating_*`); `claimExpired` планировщика (условный UPDATE без замка) не рассчитывает ничего (`expired` не платится, `rating_* = NULL`). `eligible` = `completed | time_over` и не retry. `earned` — статический `PracticeSessionService::earned(snapshot, state)`: элементы с `first && verdict ∈ {correct, typo}`; у раундов пар — `|matched| − |wrong_left ∩ matched|` (и у раунда, прерванного часами). Порядок замков: `[learners →] practice_sessions → practice_records → learner_score_periods → learner_score_days` — ни одна транзакция практики не берёт ничего после строки дня (deadlock-тест на PG, ниже).
- `SummaryView::rating(earned, week, month, paid)` → блок `summary.rating` (`PracticeSessionResource`, 0 операторов — из колонок сессии): `{earned, week: int|null, month: int|null, reason: credited|limit|nothing|unpaid|not_counted}`; `null`, пока сессия не рассчитана (до выката, `off`, `practice_enabled=false`, `expired` планировщиком). `PracticeContractTest` — ключ `rating` в контракте итога. Модель `PracticeSession` — `rating_*` в `$fillable`/casts.
- Исправление дня аннулированием начисления практики **не меняет** `rating_*` сессии (итог старой игры остаётся как был) — принято (§3.5).

**T5 — исправление дня и отчёт.** `ScoreCorrectionService`: лексемы берутся только у словесных начислений (`lexeme_id IS NOT NULL`), повтор транзакции — только если новая лексема появилась у словесного начисления; `credits()` читает `raw_points`; `replay()` воспроизводит практику через `ScoreCount::replay(..., raw)` — первые 3 **активные** практические начисления дня по `id` оплачены (аннулированное освобождает слот следующему), `practice_count` / `practice_raw` / `*_practice` / `*_practice_sessions` пересчитываются; метки длинных повторов — только у словесных. `ScoreDayReport` (`score.credited`): `credits` включает `practice_count`, новый проп `practice_points` (Σ `month_practice` дней с месяцем v2) — ровно 20-й проп (`ProductEventRecorder::MAX_PROPS = 20`, больше не добавлять без удаления другого).

**Бюджет финала практики** (`PracticeScoreSessionTest`, `PracticeScoreServiceTest`): `off` / `practice_enabled=false` / retry / `expired` / `replaced` / 0 верных — **0** операторов очков; завершающий ответ в `live` на дне со строкой — **+3** (день FOR UPDATE, INSERT журнала, UPDATE дня); первое начисление дня при зафиксированных периодах — **+5**; первое начисление недели и месяца — **+8** (+1 чтение подписки для тарифа при холодном кэше тарифа). Промежуточные ответы практики — +0 (`earned` считается на финале из `state`). `PracticeQueryBudgetTest` (`off`) без изменений: ответ ≤ 6, последний ≤ 7.

**Тесты.** sqlite: `tests/Feature/Engagement/PracticeScoreServiceTest.php` (матрица §2.2: 20 за сессию, 3 слота, 4-я — `limit` с журналом 0, `nothing` без слота, `already`, `off` / выключатель / retry — 0 операторов, сверх потолка слов и обратно, неделя v1 + месяц v2, shadow, размещение в группу, тариф только на первом начислении дня, бюджет 8/5/3/2), `tests/Feature/Practice/PracticeScoreSessionTest.php` (HTTP: completed с right/typo/wrong/skip → 3, 4 сессии → `limit`, `nothing`, retry → `unpaid`, `replaced` → `unpaid`, `expired` планировщиком → `rating: null`, `pairs_timed` по часам — пары первой попытки, повтор чтения / поздний ответ не платят дважды, `off` / выключатель → `rating: null`, бюджет), `ScoreCorrectionTest` (аннулирование оплаченной практической сессии освобождает слот 4-й, restore возвращает), `LeagueApiV2Test` (`practice_points`, ≤ 20 пропов). PostgreSQL (`DatabaseTruncation`, fork): `tests/Feature/Practice/PracticeScoreRaceTest.php` — два финала одной таймерной игры (поздний ответ, два чтения, планировщик) → одно начисление; две сессии на границе 3-го слота + повтор одной → ровно одна оплачена; финал практики ∥ два ответа тренировки ∥ исправление дня одного ученика — без deadlock, день = журнал.

### 6.2b. Правки по ревью фичи (architect, 02.12.2026)

1. `summary.rating` — `null`, пока ни один зачёт дня не на v2 (`shadow`, `live` до даты старта): `PracticeScoreOutcome::sessionColumns()` пишет `rating_*` только у видимого исхода; начисление при этом журналируется (калибровка). HTTP-тест `PracticeScoreSessionTest` (shadow, live до старта).
2. Один смысл блока очков дня во всех ответах: `ScoreDayCount::toArray()` отдаёт `{points, cap, category, words: {points, cap}, new, review, practice: {points, max, sessions}}` — `points` / `cap` — весь день и его максимум (слова + игры), `words` — словесная часть под своим потолком; `ScoreToday::count()` (`/today`, `/finish`) = тот же массив + `remaining`. TWA: `WordScoreDay = Omit<ScoreTodayCount,'remaining'>`, чип «лимит дня» в `stores/training.ts` смотрит на `words` (старый сервер — на `points`/`cap`); `TrainingScore.spec` — случаи «40 слов + 60 игр — не потолок», старый сервер.
3. Неподтверждённая лексема вне `lesson_review` на карточке, за которую сегодня нечего платить, — ничего не пишется (§2.1, §2.2); тест-репродукция в `WordScoreServiceTest` («leaves a lexeme never confirmed alone…», 6 случаев: игра / `daily_review` / групповой урок × верный / ошибка / подсказка / `flash`), бюджет — 1 оператор (`WordScoreQueryBudgetTest`).
4. `leagues:set-period-version`: путь вверх (1 → 2) открытого периода — отказ без `--force` (у учеников периода зафиксирована версия 1); при откате в `live` — предупреждение «выключите режим»; неделя — сброс кэша `league:standings:v2|v3` всех групп недели; месяц — удаление строк `league_month_scores` месяца (иначе ученик без `learner_daily_stats` остался бы с суммой v2 в таблице v1) + сброс топов + подсказка `leagues:refresh-month --full`; в аудите `forced`, `month_scores_dropped`. Тесты — `LeagueSetPeriodVersionTest`.
5. Миграция разделена: `2026_12_01_200001_add_practice_scoring_columns` — одна транзакция (колонки, nullable, расширение varchar, CHECK'и **`NOT VALID`** — каталожно, без скана `learner_lexemes`/журнала под ACCESS EXCLUSIVE); `2026_12_01_200002_validate_practice_scoring_constraints` — вне транзакции: `VALIDATE CONSTRAINT` ×5 (SHARE UPDATE EXCLUSIVE, ответы идут) и `CREATE UNIQUE INDEX CONCURRENTLY IF NOT EXISTS` (невалидный после обрыва индекс сбрасывается и строится заново); повтор второй — no-op. На PG `lexiflow_test`: rollback → migrate → все CHECK'и `convalidated = true`, индекс на месте.
6. Обход О4 после полуночи Ташкента закрыт меткой `lesson_fail` (§2.2).
7. `Already` при финале практики (гонка, пойманная unique) не перезаписывает `rating_*` первого финала; докблок `PracticeScoreService` — ссылка на реальные тесты.
8. T11 — замеры в §6.2c.

### 6.2c. T11: замеры на PostgreSQL 16.15 (architect, 02.12.2026)

Стенд — `lexiflow_test`, таблица `learner_score_days` 60 365 строк (400 учеников × 150 дней + один ученик с **годом** истории, 365 дней), `VACUUM ANALYZE`, `EXPLAIN (ANALYZE, BUFFERS)` трёх подзапросов `totals` из `GET /today` (`ScoreTodayService::addScalars`, скаляры одного оператора K10) для ученика с годом истории:

| Подзапрос | План | Время, буферы |
|---|---|---|
| `week` — `SUM(week_points)` за 7 дней недели, `week_version >= 2` | Index Scan `learner_score_days_learner_id_rating_day_unique` (`learner_id` + диапазон дней), 7 строк | 0,04 мс, 7 буферов |
| `month` — `SUM(month_points)` за дни месяца | тот же индекс, диапазон месяца, 6 строк | 0,02 мс, 3 буфера |
| `all_time` — `SUM(month_points)` по всем дням ученика | Index Scan по тому же unique (`learner_id`), 365 строк, фильтр `month_version >= 2` | 0,11 мс, 14 буферов |

Рост «всё время» — линейный по дням истории ученика (~14 буферов на год); при 3 годах — ~40 буферов, доли миллисекунды: план замены на `learner_score_totals` (§4) остаётся «когда понадобится». На пустой/маленькой таблице планировщик берёт Seq Scan (10 страниц) — ожидаемо и неважно.

Финал практики на дне со строкой (3 оператора: день FOR UPDATE, INSERT журнала, UPDATE дня; `recordSession` в транзакции, 40 разных сессий): **медиана 2,9 мс, p90 5,5 мс** на стенде (включая накладные расходы PHP/транзакции). Миграция `2026_12_01_200001` на `lexiflow_test` — 22 мс, `200002` (VALIDATE ×5 + индекс CONCURRENTLY) — 8–260 мс (пустые/малые таблицы; на проде VALIDATE пройдёт по `learner_lexemes` под SHARE UPDATE EXCLUSIVE, ответы не ждут).

### 6.3. Правки существующих docs (T1, до кода)

| Документ | Что |
|---|---|
| docs/32 | §3.2 (таблица вердиктов: `Introductory` по состоянию; `lesson_review`; практика), §3.3 шаг 1 (`new` только `lesson_review`, молчаливое подтверждение), §3.4 (практика в псевдокоде, потолок по словесной части), §3.5 (7 дней), §3.6 (игра без `new`), §3.7 (порядок замков с практикой), §2.4 / §2.5 (колонки), §6.1 (конфиг), §8.2 (`score_today`), §12.1 («практика… очков не дают» → дают; групповой урок), §12.3 S7 (backfill необязателен), §12.4; новый §13 — ссылка сюда |
| docs/28 | «Как слово приносит очки»: новое слово — за верный ответ в Тренировке после урока; строка «практика: 1 за верный элемент, ≤ 20, 3 сессии»; «Лимиты и периоды»: 7 дней, максимум недели; статус |
| docs/31 | §5б «Про очки честно» (игра даёт баллы практики; `lesson_review` даёт `new`), §2 выпуск 2 |
| docs/13 | §7.3 абзац v2 («5 лучших» → все 7), §7.6, §7.7 (ссылка на 44) |
| docs/03 | §2.67 (`confirmed_source`), §2.69 (6 колонок), §2.70 (`lexeme_id`/`word_id` NULL, `raw_points`, источники, виды, partial unique), практика §2.5 docs/16 → `rating_*`; список миграций |
| docs/04 | A.2a `score_today` (§4), A.3 `lesson_review` (`score`), `/finish` для `lesson_review`, A.13 (`best_days` 7); практика — docs/16 §7.2 `summary.rating` |
| docs/06 | §15 («Очки, цель, серия, квота»: `new` за первый показ; §12.7 pretest → 0; §13.1 про `Introductory` по состоянию) |
| docs/16 | §5.5a («Очки рейтинга — нет» → правила), §6.4 (`summary.rating`), §2.5 (колонки), §9 (порядок замков: `practice_sessions → practice_records → learner_score_days`), §13 (бюджеты) |
| docs/18 | §5 / §12: игра не даёт `new`; `Introductory` на `learning` |
| docs/19 | §2.2: ключей не добавлено (отметить), `score_today` — без кэша |
| docs/42 | `LEAGUES_SCORING_PRACTICE_ENABLED`; описание `LEAGUES_SCORING_MODE` (экраны готовы); `LEAGUES_SCORING_V2_STARTS_ON` — рекомендация даты |
| docs/43 | `leagues:set-period-version`; `learner_lexemes:backfill` — «необязателен» |
| USER_GUIDE | §5 «Рейтинг»: три периода, что даёт баллы, что нет, игры 3 × 20, «учёт с …» |
| DEVOPS_GUIDE | §14.4 порядок включения (§5 здесь), откат |

---

## 7. Вопросы владельцу и риски

**Вопросы — решены владельцем 30.11.2026:**

| # | Вопрос | Решение владельца |
|---|---|---|
| О1 | Дата старта | **«Сразу же, всё готово к старту»**: ближайший понедельник после выкладки и проверки (07.12 или 14.12.2026) — неделя по новым правилам; месяц и «За всё время» — с ближайшего 1-го числа, которое код допускает: **январь 2027** (§5: месяц стартует только с 1-го; декабрь — по старым правилам). Вариант «всё время с понедельника старта» описан в §5, не реализуется без отдельного решения |
| О2 | Баллы практики — сверх потолка словесных очков или внутри | **Сверх** потолка: день до 160 (Free) / 210 (Pro), у практики свой потолок 3 × 20 |
| О3 | «Верный ответ» в практике | **Только верно с первой попытки** (пара после промаха — 0; опечатка — верно, В8) |
| О4 | Ошибка на первом показе в «Тренировке» | **Балла за новое слово нет ни сегодня, ни позже**; назавтра слово даёт 3 как повторение в срок |

Решения, принятые здесь без владельца (можно переиграть без остановки работ): `Introductory` по состоянию карточки для всех режимов и источников; retry ошибок — без баллов и без слота; слот только при `earned > 0`; день практики — момент финала; `expired` / `replaced` — 0; групповой урок — те же правила; `new` из игры снято; `best_days` остаётся настройкой со значением 7; три итога в `/today` считаются из строк дня (не из `learner_score_totals`); явная фраза «баллы до {date} сюда не входят».

**Риски:**
1. **Методика против рейтинга — в другую сторону.** Урок без баллов: ученик, которому важны баллы, может перестать проходить уроки и жить на повторениях и играх. Смягчение: шаг 2 даёт 2 за слово (урок → Тренировка — одна цепочка на экране), напоминание после урока зовёт в игру с баллами. Смотреть долю учеников с новыми словами в день до / после (`learner_daily_stats.new_words_count` и завершённые `training_sessions` режима `lesson` — данные есть, события не нужны).
2. **Угадывание в «Тренировке».** 4 варианта, первый показ: честный ученик после урока отвечает почти всё; угадывающий — 25 % × 2 = 0,5 за слово при лимите 20 новых. Приемлемо (тот же довод, что у `pretest` в docs/32 §3.2). Дистракторы — те же слои, что в тренировке (`ExercisePromptBuilder`).
3. **Практика на 8 словах.** 60 в день за три минутные игры на одной теме — по решению владельца; при желании поднять порог «разных слов» позже (`min_words` уже 8).
4. **Бюджет финала практики** +3…+7 операторов в `live` — замер на PG (T11) обязателен, но путь редкий (один финал на 10–30 ответов).
5. **Порядок замков.** Новая цепочка `practice_sessions → practice_records → learner_score_days` — тест на четыре параллельных пути (T3) обязателен до `live`.
6. **`SUM` «за всё время» в `/today`** растёт с историей (365 строк в год на ученика) — доли мс сейчас; план замены в §4.
7. **Параллельная правка** `LessonReviewService` / `PairsTimedMode` / `config/practice.php` другим агентом — T4 и правки `config/practice.php` (если понадобятся) ставить после его слияния; этот документ их не трогает.
8. **Старые клиенты Mini App** без `best_days` показывают «5 лучших дней» (`WEEK_BEST_DAYS` в сборке) — обновить константу на 7 вместе с T7; `LEARNING_ACCEPT_LEGACY_CHOICE_QUALITY` выключить до `live` (§5).
9. **Исправление дня и `rating_*` сессии** расходятся после аннулирования — принято; видно только в итоге старой игры.
10. **Понимание учеником трёх чисел.** День рейтинга — Ташкент, день цели — локальный; неделя — группа, месяц — все; «всё время» — с даты. Тексты §4 — минимум; проверить на uz-носителе (`I18N_UZ_REVIEW.md`).
