# 03. Database Schema — LexiFlow Pro

## 1. ERD

```mermaid
erDiagram
    USERS ||--o{ TEACHER_GROUPS : owns
    USERS ||--o{ USER_ROLES : has
    TELEGRAM_GROUPS ||--o{ TEACHER_GROUPS : assigned_to
    TELEGRAM_GROUPS ||--o{ TRAINING_SESSIONS : hosts
    TELEGRAM_GROUPS ||--o{ EXAM_SESSIONS : hosts
    STAGES ||--o{ LESSONS : contains
    LESSONS ||--o{ WORDS : contains
    LESSONS ||--o{ TRAINING_SESSIONS : about
    LESSONS ||--o{ EXAM_SESSIONS : about
    LEARNERS ||--o{ WORD_REPETITIONS : tracks
    WORDS ||--o{ WORD_REPETITIONS : tracked_as
    LEARNERS ||--o{ EXAM_ANSWERS : gives
    LEARNERS ||--o{ EXAM_RESULTS : ranked
    LEARNERS ||--o{ EXAM_QUESTION_ATTEMPTS : served
    LEARNERS ||--o{ NOTIFICATIONS_LOG : receives
    LEARNERS ||--o{ PRODUCT_EVENTS : emits
    LEARNERS ||--o{ TRAINING_SESSIONS : personal
    EXAM_SESSIONS ||--o{ EXAM_ANSWERS : contains
    WORDS ||--o{ EXAM_ANSWERS : about
    LEARNERS ||--o{ TRAINING_REVIEWS : makes
    TRAINING_SESSIONS ||--o{ TRAINING_REVIEWS : logs
    LEARNERS ||--o{ GROUP_MEMBERS : joins
    TELEGRAM_GROUPS ||--o{ GROUP_MEMBERS : has
    ORGANIZATIONS ||--o{ TELEGRAM_GROUPS : owns
    COURSES ||--o{ STAGES : modules
    COURSES ||--o{ TELEGRAM_GROUPS : group_course
    COURSES ||--o{ LEARNERS : active_course
    WORDS ||--o{ WORD_TRANSLATIONS : uz_ru
    LEARNERS ||--o{ LEARNER_DAILY_STATS : per_day
    LEARNERS ||--o{ SUBSCRIPTIONS : personal
    ORGANIZATIONS ||--o{ SUBSCRIPTIONS : sponsor
    USERS ||--o{ SUBSCRIPTIONS : granted_by
    PROMO_CODES ||--o{ PROMO_REDEMPTIONS : redeemed
    LEARNERS ||--o{ PROMO_REDEMPTIONS : redeems
    SUBSCRIPTIONS ||--o{ PROMO_REDEMPTIONS : result
    LEARNERS ||--o{ PAYMENT_ORDERS : buys
    ORGANIZATIONS ||--o{ PAYMENT_ORDERS : buys
    PAYMENT_ORDERS ||--o{ PROVIDER_TRANSACTIONS : provider_state
    PAYMENT_ORDERS ||--o{ PAYMENTS : settles
    SUBSCRIPTIONS ||--o{ PAYMENTS : funds
    PAYMENTS ||--o| PAYMENTS : refunds
    LEARNERS ||--o{ OFFERS : personal_discount
    OFFERS ||--o| PAYMENT_ORDERS : applied_to
    ORGANIZATIONS ||--o{ ORGANIZATION_MEMBERS : seats
    LEARNERS ||--o{ ORGANIZATION_MEMBERS : member
    ORGANIZATIONS ||--o{ ORGANIZATION_INVITES : codes
    ORGANIZATION_INVITES ||--o{ ORGANIZATION_MEMBERS : joined_via
    ORGANIZATIONS ||--o{ ORGANIZATION_USERS : staff
    USERS ||--o{ ORGANIZATION_USERS : role
    COURSES ||--o{ PRACTICE_ITEMS : tasks
    PRACTICE_ITEMS ||--o{ PRACTICE_ITEM_VERSIONS : versions
    PRACTICE_ITEMS ||--o{ PRACTICE_ITEM_WORDS : target_words
    WORDS ||--o{ PRACTICE_ITEM_WORDS : targeted_by
    LEARNERS ||--o{ PRACTICE_SESSIONS : plays
    COURSES ||--o{ PRACTICE_SESSIONS : about
    PRACTICE_SESSIONS ||--o{ PRACTICE_ATTEMPTS : journal
    LEARNERS ||--o{ BATTLE_PARTICIPANTS : takes_part
    BATTLES ||--o{ BATTLE_PARTICIPANTS : two_players
    BATTLES ||--o{ BATTLE_ANSWERS : final_answers
    COURSES ||--o{ BATTLES : about
    FRIENDSHIPS ||--o{ BATTLES : invited_through
```

> **Практика и баттл 1 на 1 (docs/16 §2, задачи 18.x).** Добавлены `practice_items`, `practice_item_versions` (текст, целевые слова, урок и уровень версии),
> `practice_item_words` (проекция целевых слов одной версии) (авторские задания, §2.40–§2.42), `practice_sessions`, `practice_attempts` (сольные сессии, §2.43–§2.44), `battles`,
> `battle_participants`, `battle_answers` (баттл, §2.45–§2.47) и колонка `learners.practice_pilot_at` (§2.17). Практика **не пишет**
> таблицы обучения (`word_repetitions`, `training_*`, `learner_daily_stats`, серия, лиги, `assignment_results`, `achievements`,
> `challenges`) — только свои таблицы и `product_events`; инвариант закреплён тестом `PracticeIsolationTest`.

> **Фаза 2, оплата (docs/13 §1.2, задача 2A.1).** Добавлены `offers`, `payment_orders`, `provider_transactions`,
> `payments` (§2.26–§2.29); `subscriptions` получила `tier`, а статус `canceled` стал live (предикат partial unique).

> **Фаза 2, центры (docs/13 §1.3, задача 2B.1).** Добавлены `organization_users`, `organization_invites`,
> `organization_members` (§2.30–§2.32). Членство learner'а в организации теперь **явное**: спонсорский Pro даёт
> только место (`organization_members.status = active AND seat_state = seated`) в активной организации с live-подпиской;
> группа организации лишь создаёт членство (`joined_via = group`).

> **Learner-first (docs/12, Sprint 14).** Прогресс, оценки, ответы и напоминания принадлежат человеку —
> `learners` (один на Telegram-пользователя); членство в группе — `group_members`. Таблицы `students` **больше нет**
> (удалена в задаче 1.1b), все `student_id` заменены на `learner_id`. Задача 1.1a добавила `learners`, `group_members`,
> `courses`, `organizations`, `word_translations`, `learner_daily_stats`, `subscriptions`, `promo_codes`,
> `promo_redemptions` (§2.17–§2.25).

## 2. Таблицы

Все таблицы содержат `id` (bigint, PK), `created_at`, `updated_at` (если не указано иное).

### 2.1 `users` — администраторы и учителя
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| name | string(100) | ФИО |
| email | string(150) unique | Логин |
| password | string(255) | bcrypt |
| telegram_user_id | bigint nullable unique | Для учителя — обязательно. Пишет бот по `/start link_<token>` (`TelegramAccountLinkService`); суперадмин может ввести в `/admin` — тогда значение не подтверждено |
| telegram_verified_at | timestamp nullable | Аудит 2026-11-10 H1: ставит только бот, когда владелец аккаунта сам открыл свою ссылку `link_<token>`; единственное доказательство владения id (нужно для выдачи ссылки на привязку группы). Ручная смена id в `/admin` обнуляет |
| telegram_username, telegram_name | string(64) / string(129) nullable | Что бот увидел в `message.from` при подключении — показ «Telegram подключён: @username» в профиле кабинета |
| telegram_superseded_at | timestamp nullable | Ревью 2026-11-10 W1: неподтверждённый id забрал пользователь, подтвердивший этот Telegram через бота (аудит `user.telegram_superseded`); профиль объясняет, почему Telegram отключён. Сбрасывается следующим подключением или отключением |
| is_active | boolean default true | |
| last_login_at | timestamp nullable | |
| created_at, updated_at | | |

Роли через `spatie/laravel-permission`: `admin`, `teacher`.

### 2.2 `telegram_groups`
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| chat_id | bigint unique | Telegram chat_id (может быть отрицательный для supergroup) |
| title | string(255) | Название группы |
| status | enum('pending','active','disabled') default 'pending' | решение платформы. `disabled` ставят `my_chat_member` `left` / `kicked` и 403 при отправке в группу (`GroupBotRemoval`, через Eloquent — наблюдатель сбрасывает тарифы участников; docs/34 §4в п. 3) |
| bot_status | string(16) nullable | статус бота из последнего `my_chat_member`: `member`, `administrator`, `left`, `kicked` *(K2, docs/33 §2.1)*. Только зеркало Telegram: повторно добавленный бот здесь `member`, а `disabled`-группа остаётся `disabled` |
| bot_status_at | timestamp nullable | `date` того апдейта. `MyChatMemberHandler` под `FOR UPDATE` строки не применяет апдейт старше записанного (ни `bot_status`, ни `status`); одна и та же секунда — по порядку прихода. При слиянии строк при переходе в супергруппу более новый статус переезжает на выжившую строку |
| organization_id | bigint nullable FK → organizations, ON DELETE SET NULL | организация-владелец (спонсор Pro для участников) |
| course_id | bigint nullable FK → courses, ON DELETE SET NULL | курс для команд учителя; `NULL` = курс `default` |
| meta | jsonb default '{}' | Member count, type и т.п. Кубок (docs/33): `cup_pilot` (bool, группа пилота при `CUP_ACCESS=pilot`), `cups_blocked` (bool, админ платформы запретил кубки — активный кубок на паузе) |
| created_at, updated_at | | |

**Индексы:** `chat_id` unique, `status`, `organization_id`, `course_id`.

### 2.3 `teacher_groups` — pivot учитель ↔ группа
| Колонка | Тип |
|---------|-----|
| id | bigint PK |
| user_id | bigint FK → users |
| telegram_group_id | bigint FK → telegram_groups |
| is_primary | boolean default true |

**Индексы:** `(user_id, telegram_group_id)` unique.

### 2.4 ~~`students`~~ — удалена (learner-first)
Таблица `students` (запись на пару «Telegram-пользователь + группа») удалена в задаче 1.1b. Её роль разделили:
**человек** — `learners` (§2.17), **вхождение человека в группу** — `group_members` (§2.18). Один и тот же человек в двух
группах — **один** `learners` и **два** `group_members`, а значит один прогресс в `word_repetitions`.
Прежний флаг `students.is_active` заменён двумя понятиями: выход/исключение из группы — `group_members.status` (`left` / `removed` / `banned`), бан на уровне платформы — `learners.blocked_at`.

### 2.5 `stages` — модули курса
| Колонка | Тип |
|---------|-----|
| id | bigint PK |
| course_id | bigint FK → courses, ON DELETE CASCADE, NOT NULL |
| number | int |
| title | string(255) **nullable** — название на ru |
| title_uz | string(255) **nullable** — название на uz (R3c); пусто — uz-ученик читает `title` |
| description | text nullable |

**Индексы:** `(course_id, number)` unique — номер модуля уникален внутри курса (одинаковый `number` в разных курсах разрешён).

**Название на языке ученика (R3c, `2026_11_03_100001_add_title_uz_to_stages_and_lessons_tables`).** У модуля и урока два строковых
названия — `title` (ru) и `title_uz`; выбирает одно место, `DeckTitles` (`stageIn` / `lessonIn` по локали, `stage` / `lesson` /
`forLesson` — по `LocaleResolver::forLearner`): uz-читателю — `title_uz`, если непустое, иначе `title`; ru-читателю — `title`;
пустое и пробелы = «нет названия» → `null`, и клиент подписывает модуль по номеру («Модуль N» / «N-modul»). Через `DeckTitles` идут
дерево курса (`CourseCatalogService::buildCourseTree` — ключ кэша K3 уже на локаль, названия выбираются **до** записи в кэш, так что
ru-дерево никогда не достаётся uz-ученику), «Сегодня» (`TodayService`), старт тренировки (`TrainingFlowService`, модуль приходит
в join-строке — `title_uz` входит в `STAGE_COLUMNS`), хаб практики и снимок сессии/баттла (`PracticeSnapshotBuilder` кладёт в
снимок карту `lesson_title {locale => название}`, читатель берёт свою локаль — у баттла два участника с разными языками).
Админка показывает `title` (панель русская) и даёт поле «Название (uz)» у модуля и урока. Отвергнуто: `title` как JSON `{ru, uz}`
по образцу `courses.title` — пришлось бы переписать все читатели строки (`LIKE` в поиске админки, `relationship('stage', 'title')`,
миграцию 48 с её `'Stage ' || number`, задания центров, сидеры, фабрики) ради двух локалей; третья локаль — ещё одна колонка.

**`title` = NULL — модуль без собственного названия** (17.14-S). Его подпись строится при показе на языке читателя: «Модуль N» /
«N-modul» (docs/14 §8) — TWA из `number`, админка из `admin.stages.untitled`; в API `stages[].title` приходит `null`
(docs/04 A.5a). Раньше импорт без `stage.title` и демо-сидер писали английское «Stage N», которое видел и uz-ученик; миграция
`2026_10_28_400001_make_stages_title_nullable` сняла NOT NULL и превратила в NULL названия, равные ровно «Stage {свой number}»
(«Stage 3» у модуля №5 и любое настоящее название остаются; `down()` возвращает «Stage N» в NULL-строки). Импорт без названия
создаёт модуль с NULL и **не затирает** название существующего; пустая строка и пробелы — то же, что «нет названия».
У колод learner'а название техническое («Моя колода», см. §2.20) и в API заменяется локализованным.

### 2.6 `lessons`
| Колонка | Тип |
|---------|-----|
| id | bigint PK |
| stage_id | bigint FK → stages |
| number | int |
| title | string(255) nullable — название на ru |
| title_uz | string(255) nullable — название на uz (R3c); правило выбора — как у `stages.title_uz`, §2.5 |

**Индексы:** `(stage_id, number)` unique.

### 2.7 `words`
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| lesson_id | bigint FK → lessons | |
| word | string(100) | английское слово |
| translation | string(500) | русский перевод по умолчанию (NOT NULL); читать переводы в коде — только через `WordTranslationResolver` (см. 2.21) |
| example | text nullable | пример предложения |
| part_of_speech | string(30) nullable | noun/verb/... (белый список `VocabularyImporter::ALLOWED_POS`); `phrase` — карточка-фраза курса фраз (docs/35 §3.3 a, выпуск 7) |
| transcription | string(100) nullable | IPA |
| audio_path | string(255) nullable | предгенерированное аудио (задача 1.2c) |
| is_active | boolean default true | слово не удаляем, а деактивируем; учитывается в `courses.words_count` и в проверке публикации курса |
| meta | jsonb default '{}' | `confusable_with` (список слов курса, docs/06 §12.5); `phrase` — только у `part_of_speech = phrase` (docs/35 §3.4): `{kind, register, variant, gap, literal?, cefr?, frequency?, synonyms?}` — `kind` `formula`/`fixed`/`idiom`/`phrasal_verb`/`proverb`, `register` `neutral`/`informal`/`formal`/`slang`/`rude`, `variant` `both`/`uk`/`us` (по умолчанию `both`), `gap` — ключевое слово пропуска (одно слово a–z, входит во фразу ровно один раз, не вся фраза), `literal` `{ru, uz}` — дословный перевод, `cefr` `A1`..`C2`, `frequency` 1–3, `synonyms` — до 10 английских синонимов. Пишет только импорт (`VocabularyImporter`), проверка — там же; читает `App\Domain\Content\Support\Phrase` |
| lexeme_id | bigint nullable FK → lexemes, ON DELETE SET NULL | лексема написания (§2.66, docs/32 §2.1): единица учёта очков за слова. Курсы платформы и организаций создают лексему, колода ученика только сопоставляется (нет совпадения — `NULL`: слово учится, но очков не даёт). Пишет `LexemeCatalog` (импорт, правка в `/admin`, колоды, `lexemes:backfill`) через query builder — `updated_at` слова не двигается |

**Индексы:** `(lesson_id, word)` unique, `lesson_id`, `word` (точное совпадение); `words_lexeme_id_idx (lexeme_id)` (CONCURRENTLY на PostgreSQL); `(id) WHERE is_active = false` — partial
`words_inactive_idx`: под анти-join `DueRepetitionCriteria` (`NOT EXISTS (… words.is_active = false)`, docs/06 §6) —
выведенных слов мало, и хэш их id строится с пары страниц индекса вместо seq scan всех активных слов.
**PostgreSQL, `pg_trgm`** (docs/20 F2, миграция `2026_11_02_100001_add_filament_list_indexes`): поиск `/admin/words` — `like '%…%'`, b-tree по `word`
ему не помогает; GIN-триграммы `words_word_lower_trgm_idx (lower(word) gin_trgm_ops)` и `words_translation_lower_trgm_idx (lower(translation) gin_trgm_ops)`
в форме `lower(колонка) like`, которую выдаёт поиск Filament на PostgreSQL.

### 2.8 `word_repetitions` — состояние SM-2 для пары (learner, слово)
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| learner_id | bigint FK → learners, ON DELETE CASCADE | |
| word_id | bigint FK → words | |
| repetitions | smallint default 0 | счётчик успешных повторений в состоянии `review` (сброс при провале) |
| interval_days | smallint default 0 | текущий интервал в днях (0, пока карточка в минутных шагах) |
| easiness_factor | decimal(4,2) default 2.50 | EF из SM-2 |
| last_quality | smallint nullable | 0..5, последняя оценка |
| last_reviewed_at | timestamp nullable | |
| next_review_at | timestamp | индексируем для запроса «что пора повторить»; для `learning`/`relearning` — минуты |
| is_hard | boolean default false | провалена и ещё не прошла успешное review-повторение (docs/06 §3.5) |
| introduced_mode | varchar(16) NOT NULL default 'lesson' | режим сессии, в которой слово было выдано впервые: `group_lesson` / `lesson` / `daily_review` (`TrainingScope::$sessionMode` → `CardPicker`); квота Free не считает строки `group_lesson` (docs/12 §5.3). Дефолт — для строк не от пикера (сидеры) |
| state | varchar(16) default 'new' | `new` / `learning` / `review` / `relearning` (docs/06 §3.1) |
| learning_step | smallint default 0 | индекс текущего минутного шага внутри learning/relearning |
| lapses | smallint default 0 | сколько раз карточка в `review` была провалена |
| served_ahead_at | timestamp nullable | метка learn-ahead: карточка выдана до `next_review_at`; обнуляется при приёме оценки |
| served_ahead_token | varchar(64) nullable | одноразовый билет learn-ahead (32 hex); уходит клиенту как `card.serve_token`, обязан вернуться в `POST /review`; обнуляется при приёме оценки (docs/06 §5.2) |
| stability | decimal(9,4) nullable | FSRS: стабильность S, дни; `NULL`, пока карточку не вела FSRS *(2D.3, docs/06 §9.4)* |
| difficulty | decimal(6,4) nullable | FSRS: сложность D, 1..10 *(2D.3)* |
| scheduler | varchar(8) default 'sm2' | `sm2` / `fsrs` — кто писал строку последним *(2D.3)* |
| scheduled_days | smallint nullable | интервал, назначенный FSRS (метрики); 0 при провале *(2D.3)* |
| note | string(200) nullable | «моя подсказка» ученика к слову, простой текст (docs/06 §12.3; `PUT /api/twa/words/{word}/note`) |
| meta | jsonb default '{}' | `ladder_floor` (0..2 — потолок после провала, docs/06 §12.1), `last_exercise` (упражнение последней оценки) |

Backfill миграции `add_learning_state_to_word_repetitions`: `repetitions >= 1` → `review`;
`repetitions = 0` и `last_quality` не null → `relearning` (в напоминания они возвращаются по правилу
«брошенных» карточек, docs/06 §6); остальные → `new`.

**Индексы:**
- `(learner_id, word_id)` unique — **один прогресс по слову на человека**, независимо от числа его групп.
- `(learner_id, next_review_at)` — для «что показывать».
- ~~`(learner_id) WHERE is_hard = true`~~ (`word_repetitions_learner_is_hard_idx`) — **удалён** миграцией `2026_10_28_200001_drop_word_repetitions_learner_is_hard_idx`:
  partial index обслуживает только запрос с `WHERE is_hard = true`, а такого запроса в коде нет — `is_hard` стоит лишь в `ORDER BY` пикера
  (его обслуживает `word_repetitions_next_card_idx`) и читается по `(learner_id, word_id)` в `ExamAnswerService`. EXPLAIN на 90 000 строк
  (30 learner'ов, 12 % `is_hard`) по всем путям кода и `idx_scan = 0` за весь прогон тестов на PostgreSQL; индекс только удорожал записи
  `POST /review` по трудным карточкам. Если когда-нибудь понадобится выборка «трудные слова learner'а» — вернуть вместе с этим запросом.
  **Запрос появился** — кандидаты раунда трудных слов (`HardRoundService::candidates`, docs/06 §14), и индекс вернулся под другим именем, вместе с ним:
- partial `(learner_id, next_review_at) WHERE is_hard = true OR lapses >= 1` (`word_repetitions_hard_idx`, миграция `2026_11_18_300002`, CONCURRENTLY на PostgreSQL, `$withinTransaction = false`) —
  кандидаты раунда трудных слов, читаются на каждом `/today` без раунда дня и на `/finish` ежедневной сессии / урока. Предикат в запросе записан константами слово в слово как в индексе
  (планировщик доказывает применимость partial-индекса только для того же текста; порог ученика `lapses >= :lapses_from` — вторым условием, оно следует из первого). Ключ — срок, а не число провалов:
  кандидат — трудное слово, срок которого наступил или наступит в ближайшие `due_within_days` (2) дней (`next_review_at <= now + N·24ч`, docs/06 §14), так что запрос — диапазон `learner_id = ? AND next_review_at <= ?`
  по десяткам строк; ключ `(learner_id, lapses DESC)` для него бесполезен (читал бы все строки ученика с провалами). EXPLAIN (ANALYZE, BUFFERS) на 100 000 строк (20 учеников × 5 000, ≈ 8 % слов с провалами):
  Index Scan по нему (а не по общим `(learner_id, next_review_at)` / `next_card_idx`), 41 буфер на индекс, 146 на весь оператор, 0,16 мс. Индекс частичный (строки с провалами); **цена (Р-А6):** запись трудной карточки трогает его при смене
  `is_hard` / `lapses` **и `next_review_at`**, то есть на каждой оценке слова с провалами (раньше — только при смене `is_hard` / `lapses`); индекс маленький — принято, следить за `pg_stat_user_indexes` после выката, как за `in_steps_idx`.
- `(learner_id, is_hard DESC, next_review_at, id)` (`word_repetitions_next_card_idx`) — hot path выбора следующей карточки:
  ровно порядок `CardPicker::pickNext` шаг 1 (`WHERE learner_id = ? AND next_review_at <= now ORDER BY is_hard DESC, next_review_at, id LIMIT 1`,
  docs/06 §4.2), поэтому due-карточка — первая подходящая запись индекса, а не top-N sort по всем просроченным (1500 просроченных:
  5977 буферов / 2,8 мс → 7 буферов / 0,05 мс). Заменил `(learner_id, is_hard, next_review_at)` (`word_repetitions_learner_hard_due_idx`):
  по `is_hard` сортирует только пикер, остальным запросам хватает индексов по `learner_id` / `(learner_id, next_review_at)`.
  В sqlite создаётся так же (`DESC` поддерживается).
- partial `(learner_id) WHERE state IN ('new', 'learning', 'relearning')` (`word_repetitions_in_steps_idx`, миграция `2026_11_17_100002`) — счётчик
  `pending` раунда (`CardPicker::stepCounts`, docs/06 §13.2): сколько оценок ещё должны карточки ученика в минутных шагах, читается на каждом `/next`
  и `/review` ежедневной сессии. Ни один индекс не начинается со `state`, поэтому счётчик обходил все строки ученика по `learner_id` и фильтровал:
  5 000 строк — 5 007 буферов / 24 мс на шаг (EXPLAIN ANALYZE, 2 000 000 строк, 400 учеников × 5 000, по 8 в шагах). Строк в шагах у ученика единицы,
  индекс крошечный (48 КБ при таблице 284 МБ): 11 буферов / 0,07 мс. Предикат в запросе должен быть записан ровно так же (`state IN (...)`, не
  `state <> 'review'`) — иначе планировщик не докажет применимость частичного индекса. PostgreSQL строит `CONCURRENTLY`.
- ~~`(next_review_at, learner_id)`~~ (`word_repetitions_due_learners_idx`) — **удалён** миграцией `2026_10_28_300001_drop_word_repetitions_due_learners_idx`
  (17.12). Задумывался под «batch scan learner'ов, которым пора напомнить о повторении», но этот скан — `learners.next_reminder_at`
  (`learners_next_reminder_at_idx`, `ReminderDispatcher`), а запроса к `word_repetitions` с фильтром по `next_review_at` **без** learner'а в приложении нет:
  три запроса с этим фильтром (due-выбор и learn-ahead в `CardPicker`, `dueCount` для `/today`, `/me` и напоминаний) содержат `learner_id = ?` и обслуживаются
  `word_repetitions_next_card_idx` и `(learner_id, next_review_at)`; в `app/`, командах, виджетах Filament и отчётах других нет (`DueRepetitionCriteria`
  вызывается только из `LearnerStatsService::dueCount`). Замер на PostgreSQL 16, 900 000 строк (300 learner'ов × 3000 слов): EXPLAIN (ANALYZE, BUFFERS) всех
  реальных путей (`/me`, `/today`, `/courses`, `/league`, `/friends`, `/achievements`, `/assignments`, daily- и lesson-сессия с оценками, `CardPicker`,
  `LearnerStatsService`, каталог, поиск `is_hard` в экзамене, список learner'ов Filament — 36 разных запросов) и generic-планы 163 запросов, которые тестовый
  набор шлёт в таблицу, не содержат его ни в одном плане, `idx_scan = 0` за прогон реальных путей, а планы трёх запросов без индекса те же
  (1,98 / 0,058 / 0,064 мс с индексом, 2,19 / 0,050 / 0,068 мс без). Индекс стоил 36 МБ на этом объёме и запись в него при каждой оценке (`POST /review`
  двигает `next_review_at`). Единственное, что он ускорял бы, — запрос по **всем** learner'ам («у кого карточка наступит в ближайшие 15 минут»: 0,05 мс
  против 21 мс без него, `count(*)` «сколько всего просрочено»: 37 против 98 мс), но такого запроса нет; кто его добавит, вернёт индекс в том же изменении.
- `(learner_id, created_at)` — квота новых слов за локальный день (docs/12 §5.3) и окно «недавно введённых» слов в `CardPicker::firstUnblocked` (`learner_id = ? AND created_at >= ?`, ревью: отдельный индекс не нужен).

### 2.9 `training_sessions`
Одна таблица для групповых (`mode = group_lesson`, открывает учитель) и личных сессий (`lesson`, `daily_review` — открывает сам learner через `TrainingSessionService::openPersonal`, задача 1.3a; `hard_review` — раунд трудных слов, открывает `HardRoundService::open`, docs/06 §14).

| Колонка | Тип |
|---------|-----|
| id | bigint PK |
| telegram_group_id | bigint FK nullable, ON DELETE CASCADE — `NULL` у личной сессии |
| lesson_id | bigint FK nullable, ON DELETE RESTRICT — `NULL` у `daily_review` |
| started_by_user_id | bigint FK nullable → users — `NULL` у личной сессии |
| learner_id | bigint FK nullable → learners, ON DELETE CASCADE — владелец личной сессии |
| mode | varchar(16) default 'group_lesson' — `group_lesson` / `lesson` / `daily_review` / `hard_review` |
| source | varchar(16) default 'command' — `command` / `picker` / `self` / `reminder` / `onboarding` |
| course_id | bigint FK nullable → courses, ON DELETE SET NULL — откуда брать новые слова в `daily_review` |
| status | enum('open','closed') default 'open' |
| started_at | timestamp |
| ended_at | timestamp nullable |
| expires_at | timestamp nullable — автозакрытие личных сессий планировщиком |
| completed_at | timestamp nullable *(2026_11_17_100001, docs/06 §13.2)* — личная сессия пройдена до конца: сервер ответил `card: null` после её оценок (раунд / урок окончен), независимо от `/finish`. Пустая сессия (без оценок) не помечается. Читают `TrainingSessionService::openPersonal` (пройденная `daily_review` при следующем открытии закрывается `finished` и заменяется новой), `closeExpired` (пройденная закрывается `finished`, а не `expired`) и `TodayService` (`open_session_id` только у не пройденной) |
| meta | jsonb NOT NULL default '{}' *(2026_11_18_300001, docs/06 §14)* — `{"hard_words": [word ids]}` у `hard_review`: набор раунда, зафиксированный при открытии (`TrainingScope::hard`, итог «N из 10»); `{}` у остальных режимов |
| done_reason | varchar(16) nullable — почему закрыта: `finished` (learner нажал «Завершить», либо раунд был пройден до конца — `completed_at` — и закрыт при следующем открытии или планировщиком) / `expired` (планировщик `training:close-expired` или замена просроченной / вчерашней незаконченной при повторном открытии); `NULL` пока открыта *(1.3a)* |

**Ограничения:**
- `(telegram_group_id, lesson_id) WHERE status = 'open'` unique — одна открытая тренировка урока на группу даже при параллельных командах (у личных сессий группа `NULL`, они не конфликтуют);
- `(learner_id) WHERE status = 'open' AND mode = 'daily_review'` unique (`training_sessions_one_open_daily_per_learner`);
- `(learner_id, lesson_id) WHERE status = 'open' AND mode = 'lesson'` unique (`training_sessions_one_open_lesson_per_learner`);
- `(learner_id) WHERE status = 'open' AND mode = 'hard_review'` unique (`training_sessions_one_open_hard_per_learner`) — один открытый раунд трудных слов на ученика; раунд трудных слов и ежедневный открыты одновременно — это разные режимы;
- PostgreSQL-only CHECK `training_sessions_mode_shape_check`: `group_lesson` ⇒ есть группа и урок, любой другой режим ⇒ есть `learner_id` (на других драйверах инвариант держит сервис);
- индексы `(learner_id, status, started_at)`, `(status, expires_at)`, `course_id`. Отдельный индекс `(status)` (`training_sessions_status_index`, создавался вместе с таблицей) **снят** миграцией `2026_11_26_200001` (PostgreSQL — `DROP INDEX CONCURRENTLY`, `down()` возвращает): он был началом индекса `(status, expires_at)`, который обслуживает те же запросы (поиск просроченных — 0,14 мс, счёт открытых — 0,05 мс), а каждая открытая и закрытая сессия платила за запись в него (20 000 вставок: 610 мс с ним, 407 мс без; `docs/38` §5.1).

### 2.10 `training_reviews` — каждая оценка карточки
| Колонка | Тип |
|---------|-----|
| id | bigint PK |
| training_session_id | bigint FK |
| learner_id | bigint FK → learners, ON DELETE CASCADE |
| word_id | bigint FK |
| quality | smallint (0..5) |
| exercise | varchar(12) default `'flash'` — `flash` / `reverse` / `audio` / `spelling` / `gap_fill` (2D.2, docs/13 §2.5) |
| answer_text | varchar(100) nullable — ответ learner'а в `spelling`/`gap_fill`, обрезка до 100; `null` при оценке клиентом (2D.2) |
| scheduler | varchar(8) default `'sm2'` — `sm2` / `fsrs`, кто применил оценку (2D.3; колонка добавлена в 2D.2) |
| interval_before_days | smallint nullable — `word_repetitions.interval_days` до этой оценки (метрики 2D.4) |
| time_spent_ms | int |
| created_at | timestamp |

**Индексы:** `(learner_id, created_at)`, `(word_id, quality)` для аналитики «трудных слов».
Дополнительно для нагрузки:
- `(created_at, learner_id)` — отчёты по активности за период.
- `(training_session_id, learner_id)` — прогресс ученика внутри занятия.
- `(learner_id, word_id, id)` (`training_reviews_learner_word_idx`, миграция `2026_11_12_100001`) — `LeechInsight::confusedWith`: последние 5 неверных `reverse`-ответов пары (ученик, слово) `ORDER BY id DESC LIMIT 5`. PostgreSQL строит `CONCURRENTLY`. Это ещё один индекс на самой горячей таблице вставок — принято осознанно.
- `(word_id, quality)` в запросах `app/` не читается, но это индекс внешнего ключа `word_id` (`ON DELETE RESTRICT`): PostgreSQL проверяет им каждое удаление слова. Не удалять без замены индексом `(word_id)`.

### 2.11 `exam_sessions`
| Колонка | Тип |
|---------|-----|
| id | bigint PK |
| telegram_group_id | bigint FK nullable | — группа (`group_exam`); у `personal_mock` NULL |
| lesson_id | bigint FK nullable | — урок (`group_exam`); у `personal_mock` NULL (слова берутся из курса) |
| started_by_user_id | bigint FK nullable | — учитель (`group_exam`); у `personal_mock` NULL |
| learner_id | bigint FK nullable cascade | — владелец `personal_mock` и `level_quiz` (2D.4, docs/13 §1.6, §8.5) |
| mode | varchar(16) default 'group_exam' | — `group_exam` / `personal_mock` / `level_quiz` (тест недели, docs/13 §8.5) |
| course_id | bigint FK nullable cascade | — курс `personal_mock` (процентиль считается по курсу) и `level_quiz` |
| status | enum('open','closed') default 'open' |
| started_at | timestamp |
| ends_at | timestamp |
| closed_at | timestamp nullable |
| leaderboard_posted_at | timestamp nullable | — защита от повторной публикации результата |
| config | jsonb default '{}' | — параметры и канонический набор вопросов, см. ниже |

`config` (пишется `ExamSessionService::open`, неизменяем после создания):
- `total_questions`, `seconds_per_question`, `duration_minutes` — параметры сессии;
- `locale` — язык текстов вопросов: локаль **группы** (`LocaleResolver::forGroup`) на момент открытия экзамена,
  переводы с fallback на `ru` (см. 2.21); вопросы канонические и не пересчитываются при смене языка группы;
- `question_order` — `'per_learner'`: порядок вопросов и вариантов у каждого learner'а свой
  (`ExamQuestionPersonalizer`, HMAC от `session_id` + `learner_id`). Отсутствие ключа =
  legacy-сессия с общим порядком — доигрывается как есть;
- `order_secret` — случайные 32 байта (hex), HMAC-ключ перестановки этой сессии; независим от `app.key`, поэтому
  ротация ключа приложения посреди экзамена не сдвигает вопросы. У сессий без `order_secret` (созданных до
  появления поля) ключом остаётся `app.key`. **Секрет никогда не отдаётся наружу**: `ExamSession::$hidden = ['config']`,
  Resource-классы TWA — по белому списку, Filament показывает отдельные поля (не `config` целиком) — это закреплено тестами;
- `questions[]` — **канонический** список `{word_id, word, correct_translation, options[]}`; `options`
  содержит правильный перевод и 1–3 реальных дистрактора. `correct_index` **не хранится** — он зависит
  от learner'а и вычисляется на сервере при выдаче/ответе (legacy-записи с `correct_index` читаются корректно).

Следствие: `exam_question_attempts.question_index` — позиция в личной последовательности learner'а, а не в
`config.questions`. Перестановка — биекция, поэтому unique `(exam_session_id, learner_id, word_id)` в
`exam_answers` по-прежнему защищает от повторного ответа на слово.

`config` у `personal_mock` (пишется `MockExamService::open`): те же ключи плюс `seconds` (лимит всего теста);
`seconds_per_question = seconds` — таймер один на весь тест; `locale` — локаль learner'а.

`config` у `level_quiz` (пишется `LevelQuizService::open`, docs/13 §8.5): ключи mock'а (`seconds = seconds_per_question = 600`) плюс
`week_start` (`Y-m-d`, понедельник ISO-недели в поясе learner'а на момент открытия), `scored` (bool: тест открыт как зачётный),
`met_count` / `unmet_count` (сколько вопросов из встреченных и не встреченных слов). Форма режимов — PG CHECK
`exam_sessions_mode_shape_check`: `group_exam` — группа + урок + учитель; `personal_mock` и `level_quiz` — `learner_id` + `course_id`.
Не больше одного открытого теста на learner'а: partial unique `exam_sessions_one_open_quiz_per_learner (learner_id) WHERE status = 'open' AND mode = 'level_quiz'`
(рядом с `…_one_open_mock_per_learner`; sqlite — без CHECK, форму держит сервис).

**Индексы:** `status`, `ends_at` (для scheduler).
Дополнительно для нагрузки:
- `(status, ends_at)` — закрытие истёкших экзаменов одним range scan.
- `(telegram_group_id, status, started_at)` — поиск открытого/последнего экзамена группы.
- `(telegram_group_id) WHERE status = 'open'` unique — не более одного открытого экзамена в группе, включая параллельные команды.
- `(learner_id) WHERE status = 'open' AND mode = 'personal_mock'` unique (`exam_sessions_one_open_mock_per_learner`) — не
  более одного открытого mock'а у learner'а (2D.4).
- `(learner_id, status, started_at)`, `(course_id, mode, closed_at)` — открытый mock learner'а и выборка процентиля по курсу.
- `exam_sessions_started_at_id_idx (started_at, id)` — сортировка по умолчанию списка `/admin/exam-sessions` (`started_at desc, id desc`;
  docs/20 F2, миграция `2026_11_02_100001_add_filament_list_indexes`): первая страница — первые записи индекса, а не сортировка всей таблицы.
- PG CHECK `exam_sessions_mode_shape_check`: `group_exam` ⇒ `telegram_group_id`, `lesson_id`, `started_by_user_id` NOT NULL;
  `personal_mock` ⇒ `learner_id`, `course_id` NOT NULL (миграция `2026_10_23_400001_generalize_exam_sessions_for_personal_mock`;
  на sqlite таблица перестраивается, partial-индекс группы пересоздаётся явно).

### 2.12 `exam_answers`
| Колонка | Тип |
|---------|-----|
| id | bigint PK |
| exam_session_id | bigint FK |
| learner_id | bigint FK nullable → learners, ON DELETE SET NULL |
| word_id | bigint FK |
| selected_translation | string(500) nullable |
| is_correct | boolean |
| score | int default 0 |
| time_spent_ms | int |
| answered_at | timestamp |

**Индексы:** `(exam_session_id, learner_id)`, `(learner_id, answered_at)`.
Дополнительно для нагрузки:
- `(exam_session_id, learner_id, word_id)` unique (`exam_answers_session_learner_word_unique`) — защита от двойного ответа при параллельных запросах.
- `(answered_at, learner_id)` — аналитика и cleanup по периоду.

### 2.12.1 `exam_question_attempts`

Серверный тайминг показа экзаменационного вопроса. Клиентское `time_spent_ms` не используется для начисления баллов.

| Колонка | Тип |
|---------|-----|
| id | bigint PK |
| exam_session_id | bigint FK |
| learner_id | bigint FK → learners, ON DELETE CASCADE |
| question_index | smallint unsigned |
| served_at | timestamp |
| answered_at | timestamp nullable |

**Ограничение:** `(exam_session_id, learner_id, question_index)` unique. Повторный `GET question` не перезапускает таймер.

У `personal_mock` — ровно одна строка на сессию (`learner_id` = владелец, `rank = 1`), `total_count` = число вопросов
теста, а не число ответов; пишется `MockExamService::finalize` только если был хотя бы один ответ.

### 2.13 `exam_results` (materialized-style snapshot)
Заполняется при закрытии экзамена. Денормализация для быстрого лидерборда.

| Колонка | Тип |
|---------|-----|
| id | bigint PK |
| exam_session_id | bigint FK |
| learner_id | bigint FK nullable → learners, ON DELETE SET NULL |
| total_score | int |
| correct_count | int |
| total_count | int |
| rank | int |

**Индексы:** `(exam_session_id, rank)`, `(exam_session_id, learner_id)` unique.

### 2.14 `notifications_log` — аудит пушей learner'ам
| Колонка | Тип |
|---------|-----|
| id | bigint PK |
| learner_id | bigint FK → learners, ON DELETE CASCADE |
| type | string(50) | вид записи. Напоминания о занятиях (docs/06 §6, docs/12 §7.5): `review_reminder`, `streak_reminder`, `inactive_reminder` (перерыв 3+ дня), `never_started_reminder`, `new_words_reminder`, `choose_course_reminder`. Остальные ЛС: `renewal_reminder`, `trial_offer` (предложение Pro после пробного, docs/34 §2д), `trial_offer_deferred` (не сообщение: шаг предложения перенесён на следующий день из-за напоминания о подписке, тот же `payload.key`), `achievement`, `league_result`, `friend_dm`, `battle_dm`, `game_card`, `referral_milestone` (ключ `payload.key = milestone:<N>` — одно сообщение «вам +7 дней Pro» на (ученик, веха), docs/13 §7.1 «2C.9»), `league_month_won` (ключ `payload.key = month:<id>`, `payload.place` — одно поздравление победителю месячного рейтинга на (ученик, месяц), docs/13 §7.6) |
| payload | jsonb | — что отправили: `{kind, due_count, streak, scheduled_for}` |
| sent_at | timestamp |

**Индексы:** `(learner_id, type, sent_at)` — идемпотентность «не больше одного напоминания любого вида за локальный день learner'а и не чаще раза в 2 ч» (`ReminderSender`), `(type, sent_at)` — batch-аудит рассылок.

### 2.15 `audit_logs` — минимальный аудит админки
| Колонка | Тип |
|---------|-----|
| id | bigint PK |
| user_id | bigint FK nullable |
| action | string(100) | e.g. `import.uploaded`, `group.activated` |
| entity_type | string(100) nullable |
| entity_id | bigint nullable |
| ip | string(45) nullable |
| meta | jsonb |
| created_at | timestamp |

### 2.16 `product_events` — продуктовые события
Append-only журнал для продуктовой аналитики (не путать с Laravel events). Пишется только через
`App\Domain\Analytics\Services\ProductEventRecorder`; сбой записи логируется warning'ом и не ломает основной поток.
В HTTP-запросах группы `api` (TWA API) события не пишутся по одному: `ProductEventRecorder` отдаёт строки (после commit
транзакции, в которой они записаны) в scoped-буфер `ProductEventBuffer`, а middleware `DeferProductEvents` после ответа
(`terminate`) пишет их **одним** многострочным `INSERT` (сбой пачки — построчная запись с тем же warning'ом). Вебхуки, панели,
консоль и очередь пишут сразу. Аналитика — best effort: падение процесса между ответом и записью теряет события запроса.

| Колонка | Тип |
|---------|-----|
| id | bigint PK |
| name | string(100) | см. `ProductEventName`, например `exam.started` |
| learner_id | bigint FK nullable → learners, ON DELETE SET NULL |
| telegram_group_id | bigint FK nullable → telegram_groups, ON DELETE SET NULL |
| user_id | bigint FK nullable → users, ON DELETE SET NULL (учитель) |
| props | jsonb | только скаляры, ≤ 20 ключей, строки ≤ 100 символов, **без PII** |
| occurred_at | timestamp |

События раунда трудных слов (docs/06 §14): открытие — `training.session_opened {mode: hard_review, source: self | finish, reused}`; конец — `training.session_finished` с `hard_won`, `hard_total`; отказ — `hard_round.refused {reason: disabled | not_enough | played_today | no_objective_exercise, source}`.

**Индексы:** `(name, occurred_at)`, `(learner_id, occurred_at)`, `(telegram_group_id, occurred_at)`, `(user_id)`, `(occurred_at)` (пакетный prune)
(индексы на FK нужны для `ON DELETE SET NULL` и аналитики по группе/учителю).

**Ретенция:** модель `ProductEvent` — `MassPrunable`; события старше `operations.product_events.retention_days`
(env `PRODUCT_EVENTS_RETENTION_DAYS`, по умолчанию 400 дней) удаляются ежедневно в 03:00 командой
`model:prune --model=App\Models\ProductEvent` (см. `routes/console.php`). `occurred_at` кастится в `immutable_datetime`.

**События (MVP):** `twa.authenticated`, `training.session_opened`, `exam.started`, `exam.closed`
(пока только ручной `/close_exam`), `exam.leaderboard_posted`, `reminder.sent`, `reminder.failed` (`reason`:
`bot_blocked` / `not_started` / `user_deactivated` / `forbidden`), `group.bot_added`, `group.member_joined` (`via`: `group` / `chat_member`), `group.member_left` (`reason`: `left` / `removed`).

Ключи props с признаками PII (`name`, `username`, `text`, `message`, `title`, `token`, `hash`, `init_data`, ...)
отбрасываются рекордером автоматически.

### 2.17 `learners` — профиль ученика (один на Telegram-пользователя)
Центральный объект Фазы 1: прогресс и подписка принадлежат человеку, а не паре (человек, группа). Заменил `students` (задача 1.1b).

| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| telegram_user_id | bigint NOT NULL unique | |
| first_name, last_name | string(100) nullable | из Telegram |
| username | string(100) nullable | |
| display_name | varchar(64) nullable (02.12.2026, docs/40 §2.1) | имя, выбранное в онбординге Mini App (правила `DisplayName`: 1–32 графемы, ≤ 64 кодовых точек — поэтому 64, varchar PostgreSQL считает кодовые точки); `NULL` — показываем `first_name`. Пишет только `TwaOnboardingService`; показывается только на своих экранах ученика (docs/40 §3, В1) |
| language_code | string(10) nullable | сырой код Telegram |
| interface_locale | string(5) default 'ru' | `ru` / `uz` — язык бота и TWA |
| timezone | string(64) default 'Asia/Tashkent' | IANA; дефолт — `config('learners.default_timezone')` |
| goal | string(20) nullable | `general` / `ielts` / `sat` / `school` |
| level | string(2) nullable | `A1`..`C2` |
| age_range | varchar(8) nullable (02.12.2026, docs/40 §2.1) | `lt14` / `14_17` / `18_24` / `25_34` / `35_44` / `45p`. Пишет только `TwaOnboardingService`; только хранится — не отдаётся ни в одном ответе, кроме `GET /onboarding` самого ученика, ничего не ограничивает (В5) |
| goals | jsonb nullable (02.12.2026, docs/40 §2.1) | зачем учит английский: 1–6 из `career` / `study` / `travel` / `relocation` / `communication` / `media` (не exam-tag `goal`). Пишет только `TwaOnboardingService`; другим не показывается |
| active_course_id | bigint nullable FK → courses, ON DELETE SET NULL | курс для новых слов экрана «Сегодня» |
| daily_goal | smallint default 20 (колонка; новым ученикам — 10 из config) | карточек (оценок) в день |
| daily_goal_before_limit | smallint nullable (25.11.2026, docs/34 §2б.2) | цель, которую ученик выбрал до автоснижения к лимиту Free (`DailyGoalLimiter`); возвращается при покупке Pro; стирается ручной сменой цели. `NULL` — снижения не было |
| reminder_time | time nullable default '19:00' | локальное время напоминания; `NULL` = выключено |
| next_reminder_at | timestamp nullable | ближайшее напоминание, UTC |
| dm_blocked_at | timestamp nullable | с какого момента бот не может писать в ЛС (403 / `chat not found` на отправку или `my_chat_member` `kicked`); при повторном отказе дата не сдвигается. Пишет **только** `DmReachability` (тест-страж `DmReachabilityGuardTest`) |
| dm_blocked_reason | varchar(24) nullable | почему *(B2, docs/34 §4в п. 3)*: `bot_blocked`, `not_started`, `user_deactivated`, `chat_not_found`, `forbidden` (ответ Telegram на отправку), `kicked` (`my_chat_member`); обновляется при каждом отказе, снимается вместе с датой. Для «мёртвых» `user_deactivated` / `chat_not_found` `next_reminder_at` обнуляется (B7). Переходы пишут события `bot.dm_closed {reason, via}` / `bot.dm_reopened {via}` |
| onboarding_state | string(16) default 'new' | `new` → `locale` → `region` (25.11.2026, docs/35 §2.3) → `goal` (только если целей несколько) → `level` → `reminder` → `done`; `timezone` — устаревший шаг, ученик на нём переводится дальше |
| region_code | varchar(8) nullable, индекс `learners_region_code_idx` (25.11.2026, docs/35 R1; аудит `docs/38` §5.3: планировщик берёт его только для редкой или отсутствующей области — 0,03 мс против 11–20 мс чтения всей таблицы; колонка меняется раз в 30 дней, на HOT не влияет — оставлен, снять, если на рабочей базе `idx_scan = 0`) | регион ученика: код ISO 3166-2:UZ (`UZ-TK` … `UZ-XO`, 14 единиц) или `other` («другая страна»); `NULL` — не указан / «Не указывать». CHECK нет: справочник — `config/regions.php`, проверяет `Regions` / `LearnerRegionService` (единственный, кто пишет колонку). Названия — `lang/{ru,uz}/regions.php`. Чужим ученикам не показывается |
| region_changed_at | timestamp nullable (25.11.2026) | момент последнего принятого выбора региона (не сброса): следующая смена — не раньше чем через `regions.change_days` (30) дней. Снимок для отмены за 10 минут — `meta.region_change_undo` `{code, changed_at, previous_changed_at}`; «Не сейчас» карточки на вкладке «Рейтинг» — `meta.region_prompt_dismissed_at` |
| pro_emoji | varchar(32) nullable (25.11.2026, docs/31 §5а, E1) | **код** эмодзи Pro из `config/pro_emoji.php` (не сам символ и не текст); `NULL` — не выбран. Выбирает только ученик с действующим Pro; без Pro не показывается, но хранится и возвращается вместе с Pro (`ProEmojiService`) |
| onboarding_completed_at | timestamp nullable | |
| acquisition_source | string(64) nullable | `ref`, `org`, `src:<channel>`, `course:<slug>`, `group` |
| start_payload | string(64) nullable | сырой payload `/start` |
| referrer_learner_id | bigint nullable FK → learners, ON DELETE SET NULL | реферер (только фиксируется) |
| referral_code | string(12) nullable unique | код приглашения *(2C.1, docs/13 §1.5)*: генерируется лениво (`ReferralService::codeFor`, 8 символов алфавита без `0/O/1/I`), ссылка `t.me/<bot>?start=ref_<code>` |
| streak_current, streak_best | smallint default 0 | |
| streak_last_date | date nullable | последний **удержанный** локальный день серии: дневная цель выполнена или день заморожен (`learner_daily_stats.frozen_at`, 2C.2) |
| streak_lost_days, streak_lost_on | smallint nullable, date nullable (02.12.2026, docs/40 §2.5) | «Серия прервалась»: длина серии, сгоревшей при последнем сгорании, и локальный день, когда это заметили; `NULL` — показывать нечего. Пишет `StreakService::burn()` в своём условном `UPDATE`, очищает `project()` с первым днём новой серии (задача T9) |
| streak_freezes | smallint default 0 | инвентарь заморозок серии (Pro, docs/13 §7.2): ≤ `config('learners.streak_freeze.max')` (2); тратится `StreakFreezeService::tryFreeze` условным `UPDATE … WHERE streak_freezes > 0` *(2C.2)* |
| streak_freezes_refilled_on | date nullable | понедельник локальной недели, за которую пополнение уже выдано (или отмечено при полном инвентаре) *(2C.2)* |
| scheduler | varchar(8) nullable | A/B-бакет SRS: `sm2` / `fsrs`; `NULL` = `config('learning.algorithm')`. Ставится при создании: `crc32(telegram_user_id) % 100 < config('learning.fsrs.rollout_percent')`; позже — только админом в Filament с аудитом *(2D.3, docs/06 §9.1)* |
| practice_pilot_at | timestamp nullable | ученик включён в пилот практики (`PRACTICE_ACCESS=pilot`, docs/16 §2.1, §3.2): ставит и снимает админ действием «Включить в пилот практики» / «Исключить из пилота» (`PracticePilotService`), `audit_logs` `learner.practice_pilot_changed {from, to}`; `NULL` — не в пилоте. При `PRACTICE_ACCESS=all` колонка не читается; индекса нет (редкий флаг) |
| last_seen_at | timestamp nullable | |
| blocked_at | timestamp nullable | бан платформой |
| deleted_at | timestamp nullable | `SoftDeletes`: удаление аккаунта. Пока строка soft-deleted, `telegram_user_id` за ней закреплён и собственный `/start` / `/auth` её восстанавливает (`LearnerRegistrar`). Через `config('learners.purge.after_days')` (30) дней `LearnerPurgeService` удаляет строку окончательно (§8 п. 2) |
| meta | jsonb default '{}' | |
| created_at, updated_at | | |

**Индексы:** `telegram_user_id` unique; `next_reminder_at` — **partial** `WHERE next_reminder_at IS NOT NULL AND dm_blocked_at IS NULL`
(`learners_next_reminder_at_idx`, PostgreSQL; на sqlite — обычный индекс); `dm_blocked_at` — **partial** `WHERE dm_blocked_at IS NOT NULL` (`learners_dm_blocked_at_idx`, под счётчик дашборда и фильтр «Бот недоступен» `/admin`, docs/34 B5); `onboarding_state`; `last_seen_at`; `active_course_id`; `referrer_learner_id`; `referral_code` unique.
Под список `/admin/learners` (docs/20 F2, миграция `2026_11_02_100001_add_filament_list_indexes`): `learners_first_name_id_idx (first_name, id)` —
сортировка по умолчанию (Filament добавляет первичный ключ вторым ключом); **PostgreSQL, `pg_trgm`:** GIN-триграммы под поиск `like '%…%'` —
`learners_first_name_lower_trgm_idx (lower(first_name) gin_trgm_ops)`, `learners_last_name_lower_trgm_idx (lower(last_name) gin_trgm_ops)` — в форме
`lower(колонка) like`, которую выдаёт поиск Filament на PostgreSQL (и свои поиски учеников — `AdminTable::whereLearnerContains`: участники `/org`, выбор ученика в `/admin`),
`learners_username_trgm_idx (username gin_trgm_ops)` — под `ilike` по самой колонке (`AdminTable::whereContains`: `learners.username ilike ? escape '!'`).
Форма запроса и форма индекса должны совпадать: `lower(col) like` не использует индекс по `col`, и наоборот.
Под виджеты дашборда (docs/20 F5, миграция `2026_11_02_200001_add_deleted_learners_partial_index`): **partial** `learners_deleted_idx (id) WHERE deleted_at IS NOT NULL` — удалённых
единицы, и вопрос «удалён ли ученик» (таблица мест центров, рейтинг лучших учеников) задаётся анти-джойном `not exists (… deleted_at is not null)` по этому крошечному
индексу, а не поиском по первичному ключу для каждой строки членства (оба драйвера; на PostgreSQL `CONCURRENTLY` вне транзакции мигратора, `down()` снимает индекс).

### 2.18 `group_members` — членство learner'а в Telegram-группе
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| telegram_group_id | bigint FK → telegram_groups, ON DELETE CASCADE | |
| learner_id | bigint FK → learners, ON DELETE CASCADE | |
| status | string(12) default 'active' | `active` / `left` / `removed` / `banned` |
| joined_at | timestamp NOT NULL | |
| left_at | timestamp nullable | |
| created_at, updated_at | | |

**Индексы:** `(telegram_group_id, learner_id)` unique; `(learner_id, status)`; `(telegram_group_id, status)`.

### 2.19 `organizations` — минимальные организации (центр / репетитор)
| Колонка | Тип |
|---------|-----|
| id | bigint PK |
| name | string(150) |
| slug | string(64) unique |
| type | string(16) default 'center' (`center` / `tutor`) |
| status | string(16) default 'active' (`active` / `suspended`) |
| timezone | string(64) default 'Asia/Tashkent' |
| locale | string(5) default 'ru' |
| settings | jsonb default '{}' |
| created_at, updated_at | |

~~Членство learner'а в организации выводится из активного членства в её группах; отдельной таблицы участников в Фазе 1 нет.~~
**Изменено в 2B.1 (docs/13 §1.3):** членство явное — `organization_members` (§2.32); группа организации создаёт его автоматически
(`joined_via = group`, хук `GroupMembershipService::join/leave`), инвайт-код — `organization_invites` (§2.31), персонал кабинета —
`organization_users` (§2.30). Спонсирует только место (`seated`), лимит мест — `subscriptions.seats_limit` live-подписки организации.

### 2.20 `courses`
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| slug | string(64) unique | `default` — платформенный курс для демо-контента и импорта без указания курса |
| owner_type | string(16) default 'platform' | `platform` / `organization` / `learner` (колода learner'а, docs/13 §8.1) |
| owner_id | bigint nullable | полиморфный (`organizations.id` / `learners.id`), FK не ставим (целостность — в сервисе) |
| title | jsonb NOT NULL | `{"ru": "...", "uz": "..."}` |
| description | jsonb default '{}' | по локалям |
| target_language | string(5) default 'en' | |
| level | string(2) nullable | `A1`..`C2` |
| exam_tag | string(16) nullable | `ielts` / `sat` / `school` / `general` / `phrases` (курс фраз, docs/35 §3: раздел «Фразы» каталога, онбордингом не рекомендуется, в нём только карточки `part_of_speech = phrase`) |
| source | string(12) default 'platform' | происхождение для фильтров: `platform` / `organization` / `learner` |
| visibility | string(10) default 'public' | `public` / `unlisted` / `private` |
| status | string(10) default 'draft' | `draft` → `review` → `published` (→ `archived`) |
| published_at | timestamp nullable | |
| position | int default 0 | порядок в каталоге |
| is_featured | boolean default false | |
| words_count | int default 0 | денормализация |
| meta | jsonb default '{}' | |
| created_at, updated_at | | |

**Индексы:** `slug` unique; `(status, visibility, position)`; `(owner_type, owner_id)`.

**Колоды learner'а** (Фаза 2, 2D.1, `LearnerDeckService`): `owner_type = learner`, `owner_id = learners.id`, `source = learner`,
`visibility = private`, `status = published` сразу (без модерации и публикационного гейта), `slug = deck-<learner_id>-<случайный суффикс>`,
`title = {ru, uz}` (одно и то же название в обеих локалях). Содержимое — обычные `stages` / `lessons` / `words`: один stage
«Моя колода» (`number = 1`), уроки «Часть N» по 50 слов — в БД технические русские заголовки, а в TWA (`CourseCatalogService::lessonsWithProgress` → `CourseDetailResource`) для `owner_type = learner` заголовки выводятся локализованными (`lang/*/decks.php`: `decks.stage`, `decks.part`) по языку интерфейса learner'а. `private` доступен **только** владельцу
(`CourseCatalogService::isAvailable($course, $learner)` / `Course::availableTo($learnerId)`); для всех остальных — как несуществующий.
Лимиты колод — `config/decks.php` (Free 1 колода × 50 слов, Pro 20 × 2000; считаются неархивные колоды и активные слова).
«Удаление» колоды = `courses.status = archived` + `words.is_active = false` у её слов (правило §8.1: строки не удаляем),
`word_repetitions` остаются, `learners.active_course_id` на эту колоду сбрасывается.

**Жизненный цикл** (`CoursePublisher::transition`, только активный admin, каждый переход — строка `audit_logs`
`course.status_changed` с `from`/`to`): `draft → review`, `review → draft | published`, `published → archived`,
`archived → draft`; прочие переходы — ошибка. **Публикация** (`→ published`) требует: заголовок на каждом
поддерживаемом языке (`config('localization.supported')`), ≥ 1 урока, ≥ 1 активного слова и переводы **всех**
поддерживаемых локалей (сейчас `uz` + `ru`) не менее чем у `config('content.publish_translation_threshold')`
(0.95) активных слов. Проверка — только при новой публикации: уже опубликованный курс не пересматривается,
контент без `uz` показывается с ru-fallback и пометкой. `words_count` — число активных слов курса,
пересчитывается `CoursePublisher::recount` после импорта. Это **читаемое** значение: `total` прогресса в каталоге
(`GET /courses`, колоды, `active_course` на «Сегодня») берётся из него, слова каталога при открытии не считаются
(`done` — запросом по строкам `word_repetitions` самого learner'а). Поэтому любой путь, меняющий активные слова
(импорт, колоды learner'а, правка слова в админке), обязан вызвать `recount` и `LearningCache::forgetLesson`;
текущие пути перечислены в `WordChangePathsTest` и `WordTranslationsAdminTest`. Ремонт расхождений (дамп, ручной SQL, релиз, меняющий правило) —
`php artisan courses:recount-words` (17.12): `CoursePublisher::recount` для каждого курса, **включая колоды learner'ов и архивные**
(пишет только тех, у кого число неверно), и сброс `LearningCache::forgetLesson` по всем урокам; идемпотентна, выводит, сколько курсов
изменила; `deploy.sh` вызывает её после миграций (DEVOPS_GUIDE §14.2).
**Писатели одного курса идут по очереди через его строку** (17.12): `VocabularyImporter` первым выражением своей транзакции берёт строку
курса (`CoursePublisher::lockForWriting`, `FOR NO KEY UPDATE` на PostgreSQL; её же берёт ремонт), как `LearnerDeckService` (`addWords` / `removeWord` / `archive`) и `CoursePublisher::transition`
берут её `FOR UPDATE`. Без этого два параллельных импорта в один курс считали активные слова из снимков без чужих незакоммиченных строк,
и позднейший commit оставлял `words_count` без слов раннего импорта; двойная отправка одного файла в существующий урок падала на unique
`(lesson_id, word)`. Порядок замков единый (курс — первым, уроки и слова — после), цикла нет; правка слова в админке: само слово пишется одиночным
выражением без транзакции панели (`databaseTransactions()` не включён, это закреплено `CourseWriterLocksTest`), а пересчёт после
него (`LessonContentRefresher::wordChanged`) идёт в своей короткой транзакции, где строка курса берётся первой (17.14-S; +1 запрос
на пути правки слова): иначе `COUNT` мог пройти, пока импорт держит свои слова незакоммиченными, и после его commit записать
число без них. Слабее `FOR UPDATE`
выбран намеренно: он не конфликтует с `FOR KEY SHARE` проверки внешнего ключа, поэтому вставки `training_sessions.course_id`,
`learners.active_course_id` и `stages` не ждут конца импорта (замер на PG 16: при удержании строки курса 3 с вставка в `stages` ждала остаток
удержания, 2,0 с, а при `FOR NO KEY UPDATE` — 0,05 с). Гонки проверены на
PostgreSQL в `ImportConcurrencyTest` (pcntl). Курс `default` создаётся `CourseCatalogService::defaultCourse()`
(сидер, первый импорт без `course`) сразу в статусе `published`; группа с `telegram_groups.course_id = NULL` работает в нём.

### 2.21 `word_translations` — переводы слов по локалям
| Колонка | Тип |
|---------|-----|
| id | bigint PK |
| word_id | bigint FK → words, ON DELETE CASCADE |
| locale | string(5) NOT NULL (`ru` / `uz`) |
| translation | string(500) NOT NULL |
| example_translation | text nullable |
| hook | string(500) nullable — авторский «крючок памяти» на этом языке (docs/06 §12.3); читается `WordHookResolver` (кэш `word:hook:v1:{word_id}`, сброс наблюдателем) |
| source | string(16) default 'import' (`import` / `manual` / `ai`) |
| reviewed_at | timestamp nullable (проверено носителем) |
| created_at, updated_at | |

**Индексы:** `(word_id, locale)` unique.

### 2.21a `word_examples` — дополнительные примеры слова (docs/06 §12.4)
| Колонка | Тип |
|---------|-----|
| id | bigint PK |
| word_id | bigint FK → words, ON DELETE CASCADE |
| position | smallint unsigned — 1.. (`words.example` — якорь, позиция 0) |
| text | string(2000) — английское предложение |
| translations | json nullable — `locale => перевод предложения` |
| created_at, updated_at | |

**Индексы:** `(word_id, position)` unique. Пишет импорт (`VocabularyImporter`, ключ `examples` заменяет набор целиком);
читается только через кэш `LearningCache::wordExamples` (`word:examples:v1:{word_id}`, сброс `forgetWordExamples` после коммита).

**Чтение** — только `WordTranslationResolver`: `word_translations[locale]` → `word_translations[ru]` →
`words.translation`; пустая строка = нет перевода. Признак `is_fallback` = «показан не запрошенный язык»
(запрос `ru` не бывает fallback'ом). Батч (`map`/`resolveMany`) — один запрос на пачку слов. Язык выбирается так:
личная сессия — `learners.interface_locale`; групповая тренировка и экзамен — локаль группы
(`telegram_groups.meta.locale`, по умолчанию `ru`). **Запись** дублирует русский текст в обе стороны:
`words.translation` ↔ строка `ru` (импорт `VocabularyImporter` и админка через `WordTranslationWriter`).
`source`: `import` — из файла; `manual` — правка в админке; изменённый текст теряет `reviewed_at`.

### 2.22 `learner_daily_stats` — агрегат за локальный день
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| learner_id | bigint FK → learners, ON DELETE CASCADE | |
| date | date NOT NULL | локальная дата learner'а (`LearnerClock::today()` в момент оценки) |
| reviews_count | int default 0 | все принятые оценки |
| new_words_count | int default 0 | карточек **впервые оценено** за день (`state = new` до оценки); квота Free считается не по нему, а по `word_repetitions.created_at` в границах локального дня (docs/12 §1.6, §5.3) |
| correct_count | int default 0 | `quality >= 3` |
| time_spent_ms | bigint default 0 | |
| goal_met_at | timestamp nullable | момент первого достижения `reviews_count >= learners.daily_goal`; ставится один раз под `FOR UPDATE` строки; один из трёх фактов «день удержан» для streak (`goal_met_at` / `game_held_at` / `frozen_at`; `learners.streak_*` — проекция, обновляемая после commit) |
| frozen_at | timestamp nullable | день закрыт заморозкой серии (`goal_met_at` остаётся `NULL`; строка со счётчиками 0 создаётся, если её не было); ставится один раз условным `UPDATE … WHERE frozen_at IS NULL AND goal_met_at IS NULL AND game_held_at IS NULL` вне транзакции оценки — docs/06 §6a *(2C.2; условие по `game_held_at` — G2.10)* |
| game_runs_count | smallint default 0 | завершённых (`completed` / `failed`) забегов «Каравана» за локальный день *(G2.1)* |
| game_points | smallint default 0 | очки лиги от игры за день после потолка `game.league.daily_cap` (40); пишутся в транзакции завершения забега; формула лиги прибавляет колонку как есть (docs/13 §2.4, G2.10) *(G2.1)* |
| game_held_at | timestamp nullable | первый завершённый забег дня: день удержан серией и считается в неё `+1`, как день с целью (docs/18 §12.6, docs/12 §7.4); ставится один раз, пока `NULL`; читается `StreakService` вместе с `goal_met_at` / `frozen_at` *(G2.1; серия — G2.10)* |
| created_at, updated_at | | |

**Индексы:** `(learner_id, date)` unique; `learner_daily_stats_date_idx (date)` — пересчёт месячного рейтинга по диапазону дат (§2.63; 2026-11-16).

**Представление `date` (17.12).** Eloquent пишет `date`-каст как `Y-m-d 00:00:00`. PostgreSQL приводит это к DATE в любом виде, а в sqlite колонка —
текст, и `'2026-10-28'` ≠ `'2026-10-28 00:00:00'`: запись, равенство, границы диапазона и unique `(learner_id, date)` обязаны идти в одном
представлении, иначе unique не увидит дубль, а диапазон потеряет граничный день. Это представление строит **одно** место —
`App\Domain\Learners\Support\StoredDate::of('Y-m-d')` (раньше — семь приватных копий `storedDate()` в `DailyStatsService`, `StreakService`,
`StreakFreezeService`, `ReferralService`, `ChallengeService`, `LeagueService`, `OrgActivityReport`); любой код, строящий границу или значение для
`learner_daily_stats.date` и для `date`-колонок недель лиг и вызовов (`league_weeks`, `challenges`), берёт его оттуда. Поведение на sqlite и PostgreSQL
закреплено `StoredDateTest`.

### 2.23 `subscriptions`
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| subscriber_type | string(16) | `learner` / `organization` |
| subscriber_id | bigint | полиморфный, без FK |
| plan | string(16) | `pro` |
| tier | string(16) nullable | тариф организации `tutor` / `center_s` / `center_m` / `center_l` (docs/13 §6.1), `NULL` у learner'а *(2A.1)* |
| status | string(12) | `trialing` / `active` / `past_due` / `canceled` / `expired`; `canceled` — live до `current_period_ends_at` без grace *(2A.1, docs/13 §2.1)* |
| provider | string(16) | `manual` / `promo` / `reward` / `telegram_stars` / `payme` / `click`; grace (`past_due`) — только у `telegram_stars` |
| provider_ref | string(191) nullable | |
| starts_at | timestamp NOT NULL | |
| current_period_ends_at | timestamp nullable | `NULL` = бессрочно (только `manual`) |
| grace_until | timestamp nullable | |
| canceled_at, ended_at | timestamp nullable | |
| seats_limit | int nullable | для организаций (Фаза 2) |
| granted_by_user_id | bigint nullable FK → users, ON DELETE SET NULL | |
| note | string(255) nullable | |
| meta | jsonb default '{}' | |
| created_at, updated_at | | |

**Индексы:** `(subscriber_type, subscriber_id, status)`; `(status, current_period_ends_at)`; `(status, grace_until)`; `granted_by_user_id`;
partial unique `subscriptions_one_live_per_subscriber` `(subscriber_type, subscriber_id) WHERE status IN ('trialing','active','past_due','canceled')`
(PostgreSQL и sqlite; на других драйверах — проверка в сервисе под `lockForUpdate`).

`meta` (2A.1): `history[]` — журнал переходов (`manual_grant` / `charge` / `renewal` / `promo_extension` / `reward` / `canceled` / `resumed` / `ended` / `revoked`
с `from {plan,status,provider,until}`); `stars.charge_id` — `telegram_payment_charge_id` первого платежа Stars-подписки (нужен `editUserStarSubscription`);
`renewal_reminders[]` — маркеры `"<days>@<ISO конца периода>"` уже поднятых напоминаний о продлении (`SubscriptionService::remindExpiring`).

### 2.24 `promo_codes`
| Колонка | Тип |
|---------|-----|
| id | bigint PK |
| code | string(32) unique (upper-case) |
| plan | string(16) |
| duration_days | smallint |
| max_redemptions | int nullable |
| redemptions_count | int default 0 |
| expires_at | timestamp nullable |
| is_active | boolean default true |
| created_by_user_id | bigint nullable FK → users, ON DELETE SET NULL |
| note | string(255) nullable |
| created_at, updated_at | |

### 2.25 `promo_redemptions`
| Колонка | Тип |
|---------|-----|
| id | bigint PK |
| promo_code_id | bigint FK → promo_codes, ON DELETE CASCADE |
| learner_id | bigint FK → learners, ON DELETE CASCADE |
| subscription_id | bigint nullable FK → subscriptions, ON DELETE SET NULL |
| redeemed_at | timestamp |
| created_at, updated_at | |

**Индексы:** `(promo_code_id, learner_id)` unique.

### 2.26 `offers` — персональные скидки *(2A.1, docs/13 §1.2)*
| Колонка | Тип |
|---------|-----|
| id | bigint PK |
| learner_id | bigint FK → learners, ON DELETE CASCADE |
| kind | string(24): `post_org_discount` / `winback` / `campaign` |
| plan, period | string(16), string(8) nullable (`NULL` = любой период) |
| discount_pct | smallint 1..90 |
| expires_at | timestamp NOT NULL |
| redeemed_at | timestamp nullable |
| payment_order_id | bigint nullable → payment_orders (FK ON DELETE SET NULL **только на PostgreSQL**: на sqlite `ALTER TABLE` пересоздаёт таблицу и теряет предикат partial-индекса) |
| source_organization_id | bigint nullable FK → organizations, ON DELETE SET NULL |
| meta, created_at, updated_at | |

**Индексы:** `(learner_id, kind, expires_at)`; `payment_order_id`; partial unique `offers_one_open_per_learner_kind (learner_id, kind) WHERE redeemed_at IS NULL`
(считает и просроченные непогашенные — `OfferService::createPostOrgDiscount` удаляет просроченную непогашенную того же вида перед вставкой).

### 2.27 `payment_orders` — намерение купить, единственный источник суммы *(2A.1)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| token | string(32) unique | `Str::random(32)`; уходит провайдеру как `invoice_payload` / `account.order_id` / `merchant_trans_id` |
| subscriber_type / subscriber_id | string(16) / bigint | `learner` / `organization`, без FK (как `subscriptions`) |
| plan | string(16) | `pro` |
| tier | string(16) nullable | тариф организации |
| period | string(8) | `month` / `year` (дни — `config('billing.periods')`) |
| provider | string(16) | `telegram_stars` / `payme` / `click` |
| amount, list_amount | bigint | минорные единицы (тийины / Stars) после и до скидки |
| currency | string(8) | `UZS` / `XTR` |
| offer_id | bigint nullable FK → offers, ON DELETE SET NULL | |
| status | string(12) default `pending` | `pending` → `paid` / `canceled` / `expired` / `failed`; Stars-подписка остаётся `paid` как якорь продлений |
| provider_ref | string(2048) nullable | ссылка на оплату (не id транзакции); вид ссылки — `meta.checkout.kind`; 2A.4: 191 не вмещал Payme-ссылку с base64-параметрами |
| expires_at | timestamp NOT NULL | `now + checkout.order_ttl_minutes` |
| paid_at | timestamp nullable | первая успешная оплата |
| subscription_id | bigint nullable FK → subscriptions, ON DELETE SET NULL | |
| created_via | string(16) | `twa` / `bot` / `org_panel` / `admin` |
| meta | jsonb | `{learner_locale, checkout: {kind, expires_at}, checkout_error?}` |
| payer_telegram_user_id | bigint nullable | **снимок плательщика** на момент создания заказа (`PayerSnapshot`): Telegram id ученика; `NULL` для организации |
| payer_name | string(201) nullable | имя и фамилия ученика / название организации на момент заказа |
| payer_username | string(100) nullable | `@username` ученика на момент заказа |

Снимок плательщика — единственное, что говорит «кто платил» после окончательного удаления ученика (§8 п. 2): `subscriber_id` остаётся, но строки `learners` уже нет. Заполняет `CheckoutService` при создании заказа; backfill — миграция 58.

**Индексы:** `token` unique; `(subscriber_type, subscriber_id, status)`; `(status, expires_at)`; `subscription_id`; `offer_id`; `payer_telegram_user_id`.

### 2.28 `provider_transactions` — состояние транзакции провайдера *(2A.1, +`perform_time`/`cancel_time` в 2A.4)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | для Click — `merchant_prepare_id` |
| provider | string(16) | `payme` / `click` |
| provider_transaction_id | string(64) | Payme `params.id`, Click `click_trans_id` |
| payment_order_id | bigint FK → payment_orders, ON DELETE RESTRICT | |
| state | smallint | Payme: 1 / 2 / −1 / −2; Click: 1 / 2 / −1 |
| amount | bigint | как пришло от провайдера (сверяется с заказом) |
| provider_time | bigint nullable | Payme `params.time` (мс) |
| created_at_provider, performed_at, canceled_at | timestamp nullable | |
| perform_time, cancel_time | bigint nullable | Payme `perform_time` / `cancel_time` в мс (2A.4): первый ответ, который повторяется на ретрай; `timestamp` терял бы миллисекунды |
| cancel_reason | smallint nullable | Payme reason 1–5, 10 (4 = таймаут) |
| raw | jsonb | последний запрос без секретов (`{method, params}`) |
| history | jsonb | `[{method, at, state_from, state_to}]` |

**Индексы:** `(provider, provider_transaction_id)` unique; `payment_order_id`; `(provider, state, created_at_provider)`.

### 2.29 `payments` — леджер *(2A.1)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| payment_order_id | bigint nullable FK → payment_orders, ON DELETE SET NULL | |
| provider_transaction_id | bigint nullable FK → provider_transactions, ON DELETE SET NULL | |
| subscription_id | bigint nullable FK → subscriptions, ON DELETE SET NULL | |
| subscriber_type / subscriber_id | string(16) / bigint | дублируется из заказа |
| provider | string(16) | |
| provider_event_id | string(191) | ключ идемпотентности (Stars `telegram_payment_charge_id`; Payme `<id>:perform` / `:cancel`; Click `<click_trans_id>:complete`; ручной возврат из админки — `admin-refund:<payment id>`, 2A.7/2A.5) |
| provider_charge_id | string(191) nullable | что нужно для возврата |
| kind | string(12) | `charge` / `renewal` / `refund` |
| status | string(12) | `succeeded` / `refunded` / `failed` (`failed` = деньги могли прийти, но заказ/сумма не сошлись — `raw.failure_reason`) |
| amount, currency | bigint, string(8) | положительные; возврат — отдельная строка с `refunded_payment_id` |
| refunded_payment_id | bigint nullable FK → payments, ON DELETE SET NULL | |
| period_starts_at, period_ends_at | timestamp nullable | за какой период уплачено |
| occurred_at | timestamp NOT NULL | момент у провайдера |
| raw | jsonb | нормализованное событие без секретов |
| payer_telegram_user_id | bigint nullable | **снимок плательщика** на момент платежа (`PayerSnapshot`, как в §2.27): Telegram id ученика — по нему делается возврат Stars (`refundStarPayment(user_id, charge_id)`) и после окончательного удаления ученика; `NULL` для организации |
| payer_name | string(201) nullable | имя и фамилия ученика / название организации на момент платежа |
| payer_username | string(100) nullable | `@username` ученика на момент платежа |

«Кто и когда платил» = снимок плательщика + `occurred_at`; эти строки при удалении ученика **не трогаются** (§8 п. 2). Снимок пишет `PaymentApplier` в каждую строку леджера: с живой строки `learners`, если она ещё есть, иначе — копией с заказа (продление после удаления) или с возвращаемого платежа (возврат). `BillingDisplay::subscriber` в админке показывает снимок, когда строки ученика уже нет.

**Индексы:** `(provider, provider_event_id)` unique; `(subscriber_type, subscriber_id, occurred_at)`; `(status, occurred_at)`; `subscription_id`; `payment_order_id`; `provider_charge_id`; `payer_telegram_user_id`.

### 2.30 `organization_users` — персонал кабинета `/org` *(2B.1, docs/13 §1.3)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| organization_id | bigint FK → organizations, ON DELETE CASCADE | |
| user_id | bigint FK → users, ON DELETE CASCADE | |
| role | string(12) | `owner` / `teacher` — tenant-роль (не spatie: у одного пользователя разные роли в разных организациях) |
| invited_by_user_id | bigint nullable FK → users, ON DELETE SET NULL | |
| created_at, updated_at | | |

**Индексы:** `(organization_id, user_id)` unique; `(user_id, role)`. Читается панелью `/org` (2B.3): `User::getTenants()` / `canAccessTenant()`.

### 2.31 `organization_invites` — инвайт-коды *(2B.1)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| organization_id | bigint FK → organizations, ON DELETE CASCADE | |
| code | string(16) unique | 10 символов из алфавита без `0/O/1/I` (`OrganizationInviteService::generateCode`); deep-link `t.me/<bot>?start=org_<code>` |
| label | string(64) nullable | метка («группа 7Б») |
| telegram_group_id | bigint nullable FK → telegram_groups, ON DELETE SET NULL | только метка; в чат человек вступает сам |
| max_uses | int unsigned nullable | NULL = без лимита |
| uses_count | int unsigned default 0 | инкремент под блокировкой `organizations` при каждом реальном вступлении (включая `waitlisted`) |
| expires_at | timestamp nullable | |
| is_active | boolean default true | |
| created_by_user_id | bigint nullable FK → users, ON DELETE SET NULL | |
| created_at, updated_at | | |

**Индексы:** `code` unique; `(organization_id, is_active)`.

### 2.32 `organization_members` — членство и место *(2B.1)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| organization_id | bigint FK → organizations, ON DELETE CASCADE | |
| learner_id | bigint FK → learners, ON DELETE CASCADE | |
| status | string(12) | `active` / `left` (сам или вышел из всех групп организации) / `removed` (персонал/суперадмин). Приглашение персонала — **не членство** и не строка здесь (§2.32b; ревью 2026-11-10 B1 убрало статусы `invited` / `declined`) |
| seat_state | string(12) | `seated` / `waitlisted` (мест нет) / `none` (status ≠ active) |
| joined_via | string(12) | `invite` / `group` / `admin`; `group` → `invite` при погашении кода уже участником группы; `admin` — предложение персонала из `/org` (после согласия) или прямое добавление суперадмином |
| invite_id | bigint nullable FK → organization_invites, ON DELETE SET NULL | |
| seated_at, waitlisted_at | timestamp nullable | `waitlisted_at` — порядок FIFO |
| joined_at | timestamp NOT NULL | |
| left_at | timestamp nullable | |
| meta | jsonb default '{}' | |
| created_at, updated_at | | |

**Индексы:** `(organization_id, learner_id)` unique; `(organization_id, status, seat_state)`; `(learner_id, status)`;
`organization_members_waitlist_fifo_idx (organization_id, seat_state, waitlisted_at)`.

**Правила (docs/13 §1.3, §6.1):** место = `status = active AND seat_state = seated`; спонсорский Pro — только у `seated` в организации
`status = active` с live-подпиской (`EntitlementResolver`, `PaidSubscriptionQuery::sponsorFor/sponsoredLearnerIds`). Все записи — через
`OrganizationMembershipService` под `organizations FOR UPDATE` (порядок блокировок docs/13 §3): вступление садит, если
`seated < seats_limit` (NULL при live = без лимита; нет live-подписки = все `waitlisted`); освобождённое место отдаётся самому раннему
`waitlisted` в той же транзакции; повышение тарифа — `reseat()` после commit подписки; понижение никого не снимает (виджет показывает превышение).

### 2.32a `telegram_link_tokens` — одноразовые deep-link-токены кабинета *(аудит 2026-11-10 H1 / P1, docs/13 §6.2)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| kind | string(8) | `account` — `t.me/<bot>?start=link_<token>` подключает Telegram сотрудника; `group` — `?startgroup=grp_<token>` / `/link <token>` привязывает группу |
| token_hash | char(64) unique | SHA-256 токена (сам токен — 32 символа `[A-Za-z0-9_-]` из 24 байт CSPRNG — не хранится) |
| user_id | bigint FK → users, ON DELETE CASCADE | кому выдан; гасится только им (`group`) / пишет его строку (`account`) |
| organization_id | bigint nullable FK → organizations, ON DELETE CASCADE | для `group` — организация, к которой привязывают |
| expires_at | timestamp | `account` — 15 мин, `group` — 30 мин (`organizations.telegram_link.*`) |
| used_at | timestamp nullable | ставится только при успехе условным `UPDATE … WHERE used_at IS NULL` — гонка двух погашений невозможна |
| last_result | string(32) nullable | причина последнего отказа (`GroupLinkResult` / `AccountLinkResult`) — показывается только владельцу токена в кабинете; в чате ответ нейтральный |
| last_attempt_at | timestamp nullable | |
| prompted_telegram_user_id | bigint nullable | Ревью W2 (`account`): `from.id` того, кому бот задал вопрос «Подключить?»; «Да» принимается только от него, повторное открытие ссылки перепривязывает вопрос |
| created_at, updated_at | | |

**Индексы:** `token_hash` unique; `(user_id, kind, created_at)`. Новая ссылка того же вида удаляет живые токены пользователя (для `group` — той же организации). Пишет только `TelegramLinkTokens`; использованные и просроченные строки чистит `model:prune` через 30 дней.

### 2.32b `organization_member_invitations` — приглашения учеников персоналом *(аудит 2026-11-10 M2, ревью B1, docs/13 §6.2)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| organization_id | bigint FK → organizations, ON DELETE CASCADE | |
| invited_handle | string(65) | Что ввёл сотрудник, нормализованно: `@username` в нижнем регистре или цифры Telegram id. **Единственное, что кабинет показывает о получателе** |
| learner_id | bigint nullable FK → learners, ON DELETE SET NULL | **Внутреннее**: ученик, которому соответствовал handle в момент попытки (NULL — никому). `$hidden`, ни одна колонка/экспорт не читает |
| invited_by_user_id | bigint nullable FK → users, ON DELETE SET NULL | |
| expires_at | timestamp | `created_at + organizations.member_invite.ttl_days` (7): до него строка «ожидает ответа», после — «истекло» |
| dm_sent_at | timestamp nullable | **Внутреннее**: момент резервирования ЛС «Вступить / Отклонить» (W7: не чаще раза в `dm_cooldown_days` на ученика и центр) |
| accepted_at | timestamp nullable | ученик вступил (любым путём — кнопка, код, группа) |
| declined_at | timestamp nullable | **Внутреннее**: ученик отклонил; для кабинета строка остаётся «ожидает» до `expires_at` |
| revoked_at | timestamp nullable | сотрудник отозвал (след остаётся — W7) |
| created_at, updated_at | | |

**Индексы:** `(organization_id, created_at)`, `(organization_id, learner_id)`, `(organization_id, invited_handle)`. Видимое состояние — `OrganizationMemberInvitation::state()`: `accepted` / `revoked` / `pending` / `expired` и ничего больше. Пишет только `OrganizationMembershipService` под `organizations FOR UPDATE`. Миграция перенесла строки `organization_members` со статусами `invited` / `declined` сюда и удалила их оттуда.

### 2.33 `referrals` — «Пригласить друга» *(2C.1, docs/13 §1.5, §7.1)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| referrer_learner_id | bigint FK → learners, ON DELETE CASCADE | пригласивший |
| referee_learner_id | bigint FK → learners, ON DELETE CASCADE, **unique** | приглашённый — один реферал на learner'а, повторный `/start` ничего не меняет |
| status | string(12) | `pending` → `activated` → `rewarded`; `rejected` |
| reject_reason | string(24) nullable | `self` (своя ссылка), `existing_learner` (learner существовал до этого `/start`), `referrer_capped` (исторический: до 2C.6 лимит наград пригласившего отклонял реферал; теперь лимит лишь пропускает награду пригласившего — `meta.rewards.referrer.skipped = referrer_capped`, статус `rewarded`), `flagged` (отклонён админом) |
| linked_at | timestamp NOT NULL | момент `/start ref_<code>` |
| activated_at | timestamp nullable | правило активации выполнено (`config('referrals.activation')`: ≥ 3 локальных дня с `learner_daily_stats.reviews_count ≥ 10` в окне 14 дней от локального дня привязки) |
| rewarded_at | timestamp nullable | клейм (`activated → rewarded`): с 2C.9 — «засчитан пригласившему»; награды — `referral_milestones` (§2.33a) |
| flagged_at | timestamp nullable | всплеск (≥ 20 привязок пригласившего за 24 ч): не засчитывается до снятия флага админом |
| meta | jsonb default '{}' | `active_days` (локальные дни активации), `counted` (номер друга у пригласившего, 2C.9); `rewards` / `reward_subscription_ids` — только у строк до 2C.9 (гранты обеим сторонам старой схемы), никем не читаются |
| created_at, updated_at | | |

**Индексы:** `referee_learner_id` unique; `(referrer_learner_id, status, linked_at)`; `(status, activated_at)`, `(status, rewarded_at)`.

**Правила:** строки пишет только `ReferralService` (docs/13 §2.4). Порядок блокировок (docs/13 §3 п.4, 2C.9): клейм — `referrals` (FOR UPDATE, строки пригласившего по `id`) → INSERT `referral_milestones`; выдача вехи — `referral_milestones` (FOR UPDATE) → `learners` (FOR UPDATE внутри `SubscriptionService::grantReward`) → `subscriptions`; два learner'а в одной транзакции не блокируются никогда; в транзакцию оценки ничего не добавляется (`evaluate` — после commit). Активация с 2C.9: `onboarding_state = done` и ≥ 1 локальный день с `reviews_count ≥ 10` в окне.

### 2.33a `referral_milestones` — вехи пригласившего *(2C.9, docs/13 §1.5, §7.1)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| referrer_learner_id | bigint FK → learners, ON DELETE CASCADE | пригласивший |
| milestone | smallint | число засчитанных друзей (`config('referrals.milestones')`: 3, 6) |
| days | smallint | дни Pro вехи на момент достижения (`referrals.milestone_days`) |
| referral_id | bigint FK → referrals, ON DELETE SET NULL | реферал, закрывший веху |
| reached_at | timestamp NOT NULL | момент клейма, под замком строк `referrals` пригласившего |
| granted_at | timestamp nullable | выдача (`SubscriptionService::grantReward`, `provider_ref = referral_milestone:<referrer>:<milestone>`); `NULL` = награда ещё должна (`referrals:recover`) |
| subscription_id | bigint nullable (без FK) | продлённая / созданная подписка |
| skipped | string(24) nullable | выдано без Pro: `perpetual` / `learner_missing` / `learner_deleted` / `learner_blocked` |
| created_at, updated_at | | |

**Индексы:** **unique `(referrer_learner_id, milestone)`** — «каждая веха ровно один раз»; `(granted_at, reached_at)`. Пишет только `ReferralService` (`insertOrIgnore` в клейме, `grantMilestone` под `FOR UPDATE` строки).

### 2.33b `pro_trials` — книга пробного Pro *(2C.9, docs/13 §7.1)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| telegram_hash | string(64) **unique** | HMAC-SHA256 от Telegram id с `APP_KEY` (`ProTrialService::hashFor`); сам id не хранится — строка переживает purge learner'а (§8 правило 2) и запрещает второй пробный тому же аккаунту |
| learner_id | bigint FK → learners, ON DELETE SET NULL | кому выдан (пока строка learner'а есть) |
| subscription_id | bigint nullable (без FK) | пробная подписка (`provider = trial`, `status = trialing`) |
| days | smallint | `billing.trial.days` на момент выдачи |
| granted_at | timestamp NOT NULL | |
| ends_at | timestamp nullable | конец пробного (`NULL` — бессрочная подписка уже была) |
| created_at, updated_at | | |

Пишет только `ProTrialService` (`learners` FOR UPDATE → INSERT в savepoint → `subscriptions`). Маркер претендента — `learners.meta.pro_trial_pending` (пишет `LearnerRegistrar` при создании строки), уведомление — `learners.meta.pro_trial_notice`.

### 2.34 `league_weeks` — неделя лиг *(2C.3, docs/13 §1.5, §7.3)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| starts_on | date **unique** | понедельник недели в `config('leagues.timezone')` (`Asia/Tashkent`) — одна граница для всех |
| ends_on | date | воскресенье |
| status | string(10) default `open` | `open` → `closing` (барьер: с этого момента в неделю никого не размещают; группы финализируются по одной транзакции) → `closed` (все группы проштампованы) |
| closed_at | timestamp nullable | момент шага `closing → closed` (`LeagueService::closeWeek`); ЛС итогов считаются «этой недели» по `notifications_log.sent_at >= closed_at` |
| created_at, updated_at | | |

Строка создаётся при первом размещении недели (`currentWeek`, `firstOrCreate` через savepoint — гонка создателей безопасна). Закрытие — `leagues:close-week` (ежедневно 00:00 tz лиг + страховочный 00:05 на том же мьютексе; реально работает в понедельник). Размещение держит строку недели `FOR SHARE` на время взятия места: UPDATE статуса закрывателя ждёт идущие размещения, а неделю в `closing` / `closed` размещение пропускает (docs/13 §7.3, P1-2).

### 2.35 `league_groups` — группа одного tier'а внутри недели *(2C.3)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| league_week_id | bigint FK → league_weeks, ON DELETE CASCADE | |
| tier | smallint | 0 Bronze … 4 Diamond (`config('leagues.tiers')`) |
| capacity | smallint default 30 | `LEAGUES_GROUP_CAPACITY` на момент создания группы (конфиг режет значение до 500: итоги группы пишутся одним UPDATE по 4 параметра на участника, а PostgreSQL принимает не больше 65 535 параметров) |
| members_count | smallint default 0 | число мест занято; меняется только под блокировкой строки в `LeagueService::place` |
| closed_at | timestamp nullable | штамп финализации группы (`LeagueService::closeGroup`, P1-2): `final_*` всех её участников записаны одним UPDATE; `NOT NULL` ⇔ standings читаются из `final_*`, место в группе больше не выдаётся. Ставится закрытием недели (по группе в транзакции) или размещением участника в следующую неделю, которому вердикт нужен раньше закрытия |
| created_at, updated_at | | |

**Индексы:** `league_groups_week_category_tier_idx (league_week_id, category, tier)` — выбор группы с местом (с S8, миграция `2026_11_26_100001`: фильтр по категории и в v1, где все группы `free`); он же (по префиксу `league_week_id`) — FK и выбор групп недели без штампа при закрытии. `members_count` не индексируется: условие `members_count < capacity` сравнивает две колонки и по индексу не ищется, а инкремент на каждом размещении без индексированной колонки остаётся HOT. Прежние `(league_week_id, tier, members_count)` и `(league_week_id, category, tier, members_count)` сняты.

### 2.36 `league_members` — место learner'а в группе недели *(2C.3)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| league_group_id | bigint FK → league_groups, ON DELETE CASCADE | |
| league_week_id | bigint FK → league_weeks, ON DELETE CASCADE | денормализация для уникальности «один раз в неделю» |
| learner_id | bigint FK → learners, ON DELETE CASCADE | |
| tier_before | smallint | tier недели (= `league_groups.tier`): результат прошлой закрытой недели learner'а или 0 |
| final_points | int nullable | очки на момент закрытия (до закрытия очки **не хранятся** — считаются из `learner_daily_stats`, §2.22) |
| final_rank | smallint nullable | место в группе на момент закрытия (ничьи — по более раннему размещению, `id`) |
| result | string(10) nullable | `promoted` / `stayed` / `demoted`; пишется один раз при финализации группы — вместе с `final_*` всех участников группы одним `UPDATE … FROM (VALUES …)` (sqlite — `CASE`) |
| created_at, updated_at | | |

**Индексы:** unique `(league_week_id, learner_id)`; `(league_group_id)`; `(learner_id, league_week_id)` — членства learner'а (последнее по дате недели через join `league_weeks` — tier следующего размещения).

**Правила:** строки пишет только `LeagueService` (docs/13 §2.4). Размещение — после commit транзакции оценки (`DailyStatsService` → `DB::afterCommit` на первой оценке локального дня), блокирует строку `league_weeks` `FOR SHARE` (барьер закрытия) и затем `league_groups` (`FOR UPDATE SKIP LOCKED`, при отсутствии свободной группы — advisory-lock `(week, tier)` + ожидающий `FOR UPDATE`, затем новая группа; финализированные группы `closed_at IS NOT NULL` не рассматриваются); `learners` не блокируется, двух learner'ов в одной транзакции нет. Закрыватель держит либо строку недели (`FOR UPDATE`, миллисекунды), либо одну строку группы — никогда обе. Очки недели: `Σ reviews_count×1 + correct_count×1 + new_words_count×2 + (goal_met_at IS NOT NULL ? 10 : 0)` по `learner_daily_stats.date ∈ [starts_on, ends_on]` (веса — `config('leagues.points')`), один агрегирующий запрос на группу, кэш `league:standings:{group}` 60 с. `learners.meta.leagues_opt_out = true` — learner не размещается (настройки TWA).

### 2.37 `friendships` — друзья *(2C.5, docs/13 §1.5, §7.5)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| learner_id | bigint FK → learners, ON DELETE CASCADE | **меньший** id пары |
| friend_id | bigint FK → learners, ON DELETE CASCADE | **больший** id пары |
| status | string(10) | `pending` / `accepted` / `blocked`. Отклонённая, отозванная или удалённая дружба **строки не имеет** (пара может запросить снова) |
| requested_by_learner_id | bigint FK → learners, ON DELETE CASCADE | кто пригласил; для `blocked` — кто заблокировал |
| accepted_at | timestamp nullable | |
| created_at, updated_at | | |

**Индексы:** unique `(learner_id, friend_id)`; `(friend_id, status)`; `requested_by_learner_id`. **На PostgreSQL** CHECK `friendships_pair_order_check (learner_id < friend_id)` — A→B и B→A физически одна строка (на sqlite пару нормализует `FriendshipService::pair()`). Пишет только `FriendshipService`; блокировок learner'ов нет (docs/13 §3 п.4): каждая запись — одна инструкция по строке пары.

### 2.38 `challenges` — вызовы между друзьями *(2C.5, docs/13 §1.5, §7.5)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| challenger_id, opponent_id | bigint FK → learners, ON DELETE CASCADE | кто бросил вызов / кому |
| metric | string(12) | `reviews` (Σ `learner_daily_stats.reviews_count`) / `new_words` (Σ `new_words_count`) |
| days | smallint | длина вызова (`config('friends.challenges.days')`, 7) |
| status | string(10) | `pending` → `active` → `finished`; `declined`, `expired` (не принят за `pending_ttl_hours`, 72), `canceled` (дружба закончилась) |
| open_pair | string(40) nullable **unique** | `<меньший id>:<больший id>`, пока вызов открыт (`pending`/`active`), иначе `NULL`: «один открытый вызов на пару» — факт БД |
| starts_at, ends_at | timestamp nullable | задаются при принятии; `ends_at` — момент, когда `ends_on` закончился в поясах **обоих** игроков (позднейший) |
| starts_on, ends_on | date nullable | диапазон локальных дат `learner_daily_stats.date` (включительно) |
| winner_learner_id | bigint FK nullable → learners, ON DELETE SET NULL | `NULL` при ничьей |
| scores | jsonb nullable | `{challenger: int, opponent: int}` после закрытия |
| finished_at | timestamp nullable | закрытие / отказ / истечение / отмена |
| created_at, updated_at | | |

**Индексы:** `open_pair` unique; `(status, ends_at)` (планировщик); `(challenger_id, status)`; `(opponent_id, status)`; `winner_learner_id`. Пишет только `ChallengeService` (+ `FriendshipService` при удалении дружбы: `UPDATE … SET status='canceled', open_pair=NULL` по паре).

### 2.39 `achievements` — достижения learner'а *(2C.4, docs/13 §1.5, §7.4)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| learner_id | bigint FK → learners, ON DELETE CASCADE | |
| key | string(32) | `first_session`, `streak_7` / `streak_30` / `streak_100`, `words_100` / `words_500` / `words_1000`, `league_top1`, `first_friend`, `game_first_boss` (первая победа над боссом, G2.4) (`App\Domain\Engagement\Enums\AchievementKey`); `course_completed:<slug>` из §1.5 пока не выдаётся |
| unlocked_at | timestamp | момент выдачи |
| shared_at | timestamp nullable | learner открыл диалог «Поделиться» в TWA (один раз) |
| meta | json nullable | значение на момент выдачи (`{value: 7}`, `{league_week_id}`) |
| created_at, updated_at | | |

**Индексы:** unique `(learner_id, key)` — именно он делает выдачу «ровно один раз»: `AchievementService::unlock` — `INSERT … ON CONFLICT DO NOTHING` (`insertOrIgnore`), и только вставивший (affected rows = 1) пишет событие `achievement.unlocked` и ставит ЛС с карточкой. Строки пишет только `AchievementService`, после commit (docs/13 §3 п.5).

### Практика и баттл 1 на 1 *(задачи 18.x, docs/16 §2)*

Общие правила: перечисления — `varchar` (допустимые значения держат enum'ы `App\Domain\Practice\Enums\*`, а на **PostgreSQL** ещё и CHECK; на SQLite
CHECK не создаются — инвариант дублируют сервисы и тесты). «Один активный» — факт БД: nullable **unique-колонка** `active_learner_id`
(как `challenges.open_pair`): у активной строки она равна владельцу, у завершённой — `NULL`, а `NULL` не конфликтуют; одинаково на PostgreSQL и SQLite.
`snapshot` (`jsonb`) — **серверный** снимок выдачи (тексты, раскладка, ожидаемые ответы, непрозрачные id; ≤ 40 КБ в UTF-8): во время игры проверка читает только его
(`practice_items` и `words` не читаются), в ответы API он не попадает — клиент получает белый список через `PracticeModeHandler::project`.

### 2.40 `practice_items` — авторское задание *(18.1, 18.7a)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| course_id | bigint FK → courses, ON DELETE CASCADE | курс задания; колоды learner'ов заданий не имеют (проверка `PracticeItemService`, ошибка `course_invalid`) |
| lesson_id | bigint nullable FK → lessons, ON DELETE SET NULL | урок («практика урока»); `NULL` — задание курса. **Проекция версии** (опубликованной, а пока её нет — текущей), см. §2.41–§2.42 |
| type | varchar(12) | `collocation` / `sentence` / `dictation` (у режима «Найди пары» заданий нет — он собирается из слов) |
| key | varchar(64) | стабильный ключ автора (`/\A[a-z0-9][a-z0-9._-]{0,63}\z/`): идемпотентность импорта; после создания не меняется (как курс и тип) |
| level | varchar(2) nullable | `A1`..`C2`; проекция версии, как `lesson_id` |
| status | varchar(10) default 'draft' | `draft` / `reviewed` / `published` / `archived` — **проекция версий**: `archived`, если `archived_at` задан; иначе `published`, если есть `published_version_id`; иначе состояние текущей версии |
| current_version_id | bigint nullable | последняя версия (**без FK**: цикл items ↔ versions; целостность держит `PracticeItemService`) |
| published_version_id | bigint nullable | версия, которую получают ученики; `NULL` — не публиковалось. Правка опубликованного задания создаёт новую версию-черновик (`current_version_id` переезжает), `published_version_id` и выдача остаются прежними |
| created_by_user_id | bigint nullable FK → users, ON DELETE SET NULL | |
| archived_at | timestamp nullable | |
| created_at, updated_at | | |

**Индексы:** unique `(course_id, key)`; `(course_id, status, type)`; `(lesson_id, status, type)`; `current_version_id`; `published_version_id`. **PostgreSQL CHECK:**
`practice_items_type_check`, `practice_items_status_check`, `practice_items_published_shape_check ((status = 'published') = (published_version_id IS NOT NULL AND archived_at IS NULL))`.
`practice_items_type_check` — `type IN ('collocation','sentence','dictation','word_form','error_hunt')` (два последних — миграция `2026_11_19_100001_add_word_form_and_error_hunt_to_practice`, docs/16 §5.6–§5.7; колонка `varchar(12)` не менялась).
Пишет только `PracticeItemService` (редактор админки, импорт, `practice:import`), под блокировкой курса (`CoursePublisher::lockForWriting`).

### 2.41 `practice_item_versions` — неизменяемая версия задания: текст, целевые слова, урок, уровень *(18.1, 18.7a, 18.9a)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| item_id | bigint FK → practice_items, ON DELETE CASCADE | |
| number | smallint | 1, 2, … внутри задания |
| state | varchar(10) | `draft` → `reviewed` → `published` → `superseded` (прямой `draft → published` — только импорт с «опубликовать сразу») |
| content | jsonb | тексты и структура по типу (`sentence`: `prompt`, `fragments`, `accepted` — перестановки индексов, `display`, `explanation`; `collocation`: `text` с одним `___`, `options`, `correct`, `translation`, `explanation`; `dictation`: `text`, `accepted`, `translation`, `explanation`); **не меняется после INSERT** |
| target_word_ids | jsonb NOT NULL default '[]' | `words.id` целевых слов версии, по возрастанию, без повторов; **не меняется после INSERT** *(18.9a)* |
| lesson_id | bigint nullable FK → lessons, ON DELETE SET NULL | урок версии (при удалении урока — `NULL`, как у `practice_items.lesson_id`); не меняется после INSERT *(18.9a)* |
| level | varchar(2) nullable | `A1`..`C2`; не меняется после INSERT *(18.9a)* |
| audio_key | varchar(40) nullable | только `dictation`: `sha1(version_id\|нормализованный текст\|голос\|TTS_AUDIO_VERSION)` — имя файла `{audio_key}.mp3` на диске `practice_audio`; наружу не уходит |
| audio_status | varchar(8) default 'none' | `none` (не диктант) / `pending` / `ready` / `failed` |
| audio_error | varchar(100) nullable | причина последнего `failed` |
| audio_generated_at | timestamp nullable | |
| created_by_user_id, reviewed_by_user_id, published_by_user_id | bigint nullable FK → users, ON DELETE SET NULL | |
| reviewed_at, published_at, superseded_at | timestamp nullable | |
| created_at | timestamp default now | **без `updated_at`**: содержимое неизменно, служебные колонки аудио меняет только job `GeneratePracticeAudioJob` |

**Индексы:** unique `(item_id, number)`; `lesson_id` *(18.11b: внешний ключ без индекса заставлял бы удаление урока сканировать все версии)*; **partial** `practice_item_versions_audio_pending_idx (audio_status) WHERE audio_status = 'pending'` (PostgreSQL и SQLite — для виджета «аудио в очереди» и повторной постановки). **PostgreSQL CHECK:** `practice_item_versions_state_check`, `practice_item_versions_audio_status_check`.
Версия — отдельная таблица, а не `version int` у задания: аудио принадлежит конкретному тексту, снимки ссылаются на `version_id` для аналитики, а «проверено / опубликовано» относится к тексту. Текст, целевые слова, урок и уровень — четыре составляющие версии: изменилась любая — `PracticeItemService` пишет новую версию (изменения задания без новой версии нет), поэтому черновик опубликованного задания не меняет выдачу.

### 2.42 `practice_item_words` — проекция целевых слов задания *(18.1, 18.7a, 18.9a)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| item_id | bigint FK → practice_items, ON DELETE CASCADE | |
| word_id | bigint FK → words, ON DELETE CASCADE | активное слово **того же курса** (любого урока); для публикации нужно ≥ 1 слова |

**Индексы:** unique `(item_id, word_id)`; `word_id`. Целевые слова версии лежат в `practice_item_versions.target_word_ids` (§2.41); строки этой таблицы вместе с `practice_items.lesson_id` и `practice_items.level` — **проекция одной версии**: опубликованной, если у задания есть `published_version_id`, иначе текущей. Её читает выдача (`PracticeMaterialService`). Пишет проекцию только `PracticeItemService`: для задания без опубликованной версии — при каждой новой версии, для опубликованного — когда новая версия публикуется (в той же транзакции, что и `published_version_id`); черновик правки её не трогает. Ученику выдаётся только задание, у которого **все** целевые слова (проекции) активны и введены ему (есть `word_repetitions`).

### 2.43 `practice_sessions` — сольная сессия *(18.1)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| learner_id | bigint FK → learners, ON DELETE CASCADE | владелец; чужая сессия отвечает 404, как несуществующая |
| active_learner_id | bigint nullable **unique** | `= learner_id`, пока `status = active`, иначе `NULL` — «одна активная сессия на ученика» |
| mode | varchar(12) | `pairs` / `collocation` / `sentence` / `dictation` / `pairs_timed` |
| course_id | bigint FK → courses, ON DELETE CASCADE | |
| lesson_id | bigint nullable FK → lessons, ON DELETE SET NULL | |
| source | varchar(16) | откуда открыта: `hub` / `after_training` (хаб, открытый кнопкой «Практика урока / курса» на итоге занятия) / `retry` («Повторить ошибки») / `deeplink`; для аналитики |
| retry_of_session_id | bigint nullable FK → practice_sessions, ON DELETE SET NULL | исходная сессия «Повторить ошибки» |
| status | varchar(10) default 'active' | `active` / `finished` |
| finish_reason | varchar(12) nullable | `completed` / `expired` (TTL) / `replaced` (ученик начал новую с `replace_active`) / `time_over` (вышли часы `pairs_timed`) |
| snapshot | jsonb | выдача целиком (серверная) |
| state | jsonb default '{}' | прогресс по элементам: текущий, ответы, пары (`matched`, `wrong_left`), замены; меняется только под `FOR UPDATE` строки |
| total | smallint | число элементов (у пар — раундов) |
| answered, correct_first, hints, mismatches | smallint default 0 | счётчики для итогов и отчётов: завершено / верно с первой попытки (`typo` не считается) / «Не знаю» / неверных сопоставлений пар |
| score | smallint default 0 | `pairs_timed`: сопоставлено верно пар; меняет только ответ под `FOR UPDATE` |
| deadline_at | timestamp(3) nullable | `pairs_timed`: `NULL` до `POST …/start`, затем `start + 60 с`, неверный ответ сдвигает на 2 с раньше; миллисекунды |
| locale | varchar(5) | язык текстов снимка (локаль ученика при открытии) |
| expires_at | timestamp | `started_at + practice.solo.session_ttl_hours` (24 ч) |
| started_at | timestamp | |
| finished_at | timestamp nullable | |
| created_at, updated_at | | |

**Индексы:** `active_learner_id` unique; `(learner_id, status, started_at)`; `(status, expires_at)` (планировщик `practice:close-expired`); `retry_of_session_id`; `(course_id, mode, finished_at)` (отчёты пилота).
**PostgreSQL CHECK:** `practice_sessions_mode_check`, `practice_sessions_status_check`, `practice_sessions_active_shape_check ((status = 'active') = (active_learner_id IS NOT NULL))`, `practice_sessions_active_owner_check`.
`practice_sessions_mode_check` — `mode IN ('pairs','collocation','sentence','dictation','pairs_timed','word_form','error_hunt')` (`pairs_timed` — `2026_11_18_200001`, `word_form` / `error_hunt` — `2026_11_19_100001`; откат последней отказывает, если есть задания или сессии новых типов, на SQLite — no-op). `practice_records_mode_check` новых значений не получил: рекорды — только у `pairs_timed`.
Пишет только `PracticeSessionService` (+ одиночный `UPDATE` планировщика): порядок блокировок docs/16 §9 — строка сессии `FOR UPDATE` → `practice_attempts` → `product_events`; строки `learners`, `courses`, `words` практика **не блокирует**.

### 2.44 `practice_attempts` — журнал принятых запросов *(18.1)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| session_id | bigint FK → practice_sessions, ON DELETE CASCADE | |
| learner_id | bigint FK → learners, ON DELETE CASCADE | |
| request_id | uuid (PostgreSQL `uuid`, SQLite `char(36)`) | клиентский ключ запроса: повтор того же `request_id` возвращает прежний результат |
| element_id | varchar(16) | непрозрачный id элемента снимка |
| kind | varchar(8) | `answer` / `pair` (одно сопоставление) / `skip` («Не знаю») / `replace` (замена диктанта) |
| payload | jsonb | ответ как прислан (после валидации формы) |
| verdict | varchar(8) nullable | `correct` / `typo` / `wrong` / `skipped`; `NULL` у `replace` |
| is_first | boolean default true | первая попытка по элементу / по левому слову пары |
| result | jsonb | тело ответа API без `session` — для побайтово одинакового повтора |
| time_spent_ms | int nullable | телеметрия клиента, на вердикт не влияет |
| accepted_at | timestamp | серверное время приёма |
| created_at | timestamp default now | **без `updated_at`**: строки не меняются |

**Индексы:** unique `(session_id, request_id)` — идемпотентность и защита от двойной отправки (нарушение при гонке → перечитать победителя); `(session_id, element_id)`; `(learner_id, accepted_at)`.

### 2.44a `practice_records` — личный рекорд *(«Пары на время»)*
`id`, `learner_id` FK → learners ON DELETE CASCADE, `mode` varchar(12) (`pairs_timed`; PG CHECK как у сессий), `best_score` smallint, `best_session_id` FK → practice_sessions ON DELETE SET NULL, `achieved_at` timestamp, `created_at`/`updated_at`. **Индекс:** unique `(learner_id, mode)`. Пишет только `PracticeRecords::record()` в транзакции, завершающей сессию (`completed` / `time_over`), под `FOR UPDATE` своей строки после строки сессии (docs/16 §2.10, §9 правило 24). Миграция `2026_11_18_200001_add_timed_pairs_to_practice` (откат отказывает, если есть строки `pairs_timed`).

### 2.45 `battles` — матч «Баттл 1 на 1» *(18.1; ядро — 18.6, HTTP и ЛС — 18.6b; контракт — docs/04 A.17)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| challenger_id, opponent_id | bigint FK → learners, ON DELETE CASCADE | инициатор / приглашённый; **PostgreSQL CHECK** `battles_distinct_players_check (challenger_id <> opponent_id)` |
| friendship_id | bigint nullable FK → friendships, ON DELETE SET NULL | пара на момент приглашения (играют только принявшие дружбу); у реванша — пара, найденная по сопернику прежнего матча |
| open_pair | varchar(64) nullable **unique** *(18.6-fix)* | `"<меньший learner_id>:<больший>"`, пока матч не завершён; `NULL` после любого конца — «одна пара — один незавершённый матч» как факт БД (встречные приглашения не проходят обе, docs/16 §8.2); **PostgreSQL CHECK** `battles_open_pair_shape_check (open_pair IS NULL OR status NOT IN ('finished','closed'))` |
| course_id | bigint FK → courses, ON DELETE CASCADE | курс матча (опубликованный, не колода) |
| lesson_id | bigint nullable FK → lessons, ON DELETE SET NULL | `NULL` — матч на весь курс |
| mode | varchar(12) | формат матча (один на матч): `pairs` / `collocation` / `sentence` / `dictation` |
| status | varchar(10) | `invited` → `room` → `countdown` → `playing` → `finished` (есть результат: победа, поражение, ничья) / `closed` (без результата). Терминальные — `finished` и `closed`; «живые» — `room`, `countdown`, `playing` |
| end_reason | varchar(16) nullable | `finished`: `completed` / `surrender` / `absent`; `closed`: `declined` / `invite_expired` / `room_expired` / `canceled` / `both_absent` / `voided`; `NULL`, пока матч не закончился |
| snapshot | jsonb NOT NULL | 5 раундов, общих для обоих игроков (элементы режима, ожидаемые ответы, локали обоих — docs/16 §2.8); **серверный**, в API целиком не отдаётся |
| current_round | smallint default 0 | 0 до старта; с `countdown` — 1…5 (у закончившегося матча остаётся номер последнего раунда; CHECK `battles_round_check`). По нему аудио отдаёт клипы только начавшихся раундов |
| phase | varchar(10) nullable | `answering` / `reveal`; **только в `playing`**, в остальных статусах (в том числе в `countdown`: раунд 1 уже назван, фазы ещё нет) `NULL` — CHECK `battles_phase_shape_check`. Любой терминальный переход обнуляет `phase` |
| round_deadline_at | timestamp nullable | конец приёма ответов текущего раунда (серверное время): у раунда 1 ставится вторым «Готов» (`starts_at + round_seconds`), у следующих — в момент перехода в раунд (`+ round_seconds`). Грейс `deadline_grace_ms` в колонку не входит; в `reveal` остаётся значением прошедшего дедлайна |
| phase_ends_at | timestamp nullable | конец показа разбора (`reveal`, `+ reveal_seconds`); в `answering` `NULL` |
| invite_expires_at | timestamp NOT NULL | срок приглашения (`practice.battle.invite_ttl_seconds`, 300 с) |
| room_expires_at | timestamp nullable | срок комнаты: `accepted_at + room_ttl_seconds` (120 с) |
| accepted_at, starts_at, finished_at | timestamp nullable | принятие; конец обратного отсчёта (второе «Готов» + `countdown_seconds`, 3 с); конец матча — и у `finished`, и у `closed` |
| winner_learner_id | bigint nullable FK → learners, ON DELETE SET NULL | `NULL` — ничья или матч без результата; у `completed` победитель — по `battle_participants.score`, у `surrender` — соперник сдавшегося, у `absent` — оставшийся |
| rematch_of_id | bigint nullable FK → battles, ON DELETE SET NULL | реванш какого матча; «реванш этого матча» в API — самый поздний (по `id`) матч с таким `rematch_of_id` |
| state_version | int default 0 | растёт на 1 при каждом изменении, видимом игрокам (принятие, готовность, ответ, смена фазы или раунда, конец); присутствие его **не** меняет. Клиент по нему узнаёт, что состояние новее |
| meta | jsonb default '{}' | служебное, ключи — ниже |
| created_at, updated_at | | |

**Индексы:** `status`; `(status, invite_expires_at)` (дворник: просроченные приглашения); `(challenger_id, status)`; `(opponent_id, status)` (встречное приглашение, `incoming`, список); `rematch_of_id`; `winner_learner_id`; `friendship_id`; unique `open_pair` *(18.6-fix, миграция `2026_10_30_100005`: одна пара — один незавершённый матч; `openBattleOfPair` ищет по нему встречное приглашение)*.
**PostgreSQL CHECK:** `battles_distinct_players_check`, `battles_round_check (current_round BETWEEN 0 AND 5)`, `battles_status_check (status IN ('invited','room','countdown','playing','finished','closed'))`, `battles_phase_shape_check ((status = 'playing') = (phase IS NOT NULL))`, `battles_open_pair_shape_check (open_pair IS NULL OR status NOT IN ('finished','closed'))` *(18.6-fix)*.
На SQLite эти инварианты держат сервисы и enum'ы (`BattleStatus`, `BattleEndReason`, `BattlePhase`).

**Ключи `meta`** — все необязательны; пишет только ядро (`BattleService`, `BattleClock`, `BattleJanitor`), клиенту отдаётся не `meta`, а то, что из неё считается:

| Ключ | Значение | Кто и когда пишет | Что из него читается |
|------|----------|-------------------|----------------------|
| `answered` | `{"challenger": n, "opponent": n}` — номер последнего раунда, на который ответил игрок | `BattleService::answer` при каждом принятом ответе (строки `timeout`, которые пишет сервер, ключ не двигают) | флаги `round.my_answered` / `round.opponent_answered` опроса и `BattleResource` без запроса к `battle_answers`: «ответил» ⇔ значение ≥ `current_round` |
| `rounds_played` | int — сколько раундов разрешено к концу матча | `BattleClock::finish` и `close` при любом терминальном переходе (раунд, оборванный сдачей или отсутствием, не считается) | `result.rounds` и разбор — только для этих раундов; `battle.finished.rounds_played`. У приглашений, закрытых дворником по сроку (`invite_expired`, шаг 1 — одним условным UPDATE), ключа нет: читается как 0 |
| `left` | `"challenger"` / `"opponent"` — кто ушёл | `cancel` в `room` / `countdown` (роль отменившего); `BattleClock::advance`, когда участник молчит дольше `presence_grace_seconds` в `room` / `countdown` (роль молчавшего) | причина отмены `closed / canceled`; в API не отдаётся |
| `voided_reason` | `"audio_missing"` / `"practice_off"` | `ready` и `audio-failed`, когда файла клипа диктанта нет (`audio_missing`); дворник при `PRACTICE_ACCESS=off` (`practice_off`) | диагностика `closed / voided` |
| `audio_failed_by` | `"challenger"` / `"opponent"` | `audio-failed`, когда сервер подтвердил, что файла нет | диагностика: кто сообщил |
| `audio_reports` | `{"<request_id>": true/false}` — результат проверки (`verified`) по `request_id` отчёта; хранятся последние 20 | `audio-failed` при каждом новом `request_id` | идемпотентность: повтор того же `request_id` отвечает прежним `verified` и не пишет второго события `practice.audio_failed` |

Порядок блокировок (`battles` `FOR UPDATE` → `battle_participants` → `battle_answers` → `product_events`; строки `learners` не блокируются) — docs/16 §9; переходы и сроки — docs/16 §8.
Из других таблиц баттл пишет события `battle.invited` · `battle.accepted` · `battle.started` · `battle.finished` · `battle.closed` (а также `practice.audio_failed` и `practice.not_enough_material`) в `product_events` (§2.16; актёр — инициатор) и маркер ЛС-приглашения в `notifications_log` (§2.14: `type = battle_dm`, `payload.key = invited:<battle_id>`, пишется до отправки).

### 2.46 `battle_participants` — два игрока матча *(18.1, 18.6)*
Ровно две строки на матч, создаются вместе с ним в одной транзакции.

| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| battle_id | bigint FK → battles, ON DELETE CASCADE | |
| learner_id | bigint FK → learners, ON DELETE CASCADE | |
| role | varchar(10) | `challenger` / `opponent` |
| active_learner_id | bigint nullable **unique** | `= learner_id`, пока игрок «занят» матчем: инициатор — с приглашения, приглашённый — с принятия; `NULL` при любом завершении (у обоих сразу, одним UPDATE в транзакции перехода). **«Один живой баттл на ученика» как факт БД**: нарушение unique при приглашении или принятии — 409 `battle_busy` |
| ready_at | timestamp nullable | момент «Готов» |
| last_seen_at | timestamp nullable | присутствие (heartbeat): условный UPDATE не чаще раза в `heartbeat_write_seconds` (5 с) на игрока, пишут опрос и действия; принятие ставит обоим `= accepted_at`. Игрок молчит дольше `presence_warn_seconds` (10 с) — предупреждение, дольше `presence_grace_seconds` (30 с) — отсутствует (конец матча) |
| surrendered_at | timestamp nullable | момент сдачи |
| score | smallint default 0 | сумма очков **разрешённых** раундов (0..500): растёт одним UPDATE на обе строки в момент разрешения раунда, в той же транзакции, что и ответы; при конце матча не пересчитывается (источник один) |
| locale | varchar(5) | язык игрока при приглашении — язык его стороны снимка (название курса, `prompt`, `translation`, `explanation`) |
| created_at, updated_at | | |

**Индексы:** unique `(battle_id, learner_id)`; `active_learner_id` unique; `(learner_id, battle_id)`. **PostgreSQL CHECK:** `battle_participants_active_owner_check (active_learner_id IS NULL OR active_learner_id = learner_id)`.

### 2.47 `battle_answers` — окончательные ответы раундов *(18.1, 18.6)*
Строки не меняются и не удаляются: `updated_at` нет.

| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| battle_id | bigint FK → battles, ON DELETE CASCADE | |
| learner_id | bigint FK → learners, ON DELETE CASCADE | |
| round | smallint | 1..5 (CHECK `battle_answers_round_check`) |
| request_id | uuid (PostgreSQL `uuid`, SQLite `char(36)`) | клиентский ключ запроса (хранится в нижнем регистре): повтор того же `request_id` отвечает прежним результатом. У `timeout` — **случайный uuid v4** (`Str::uuid()`, 18.6-fix): прежний детерминированный uuid v5 от `battle:round:learner` игрок мог вычислить и занять своим ответом на предыдущий раунд — INSERT таймаута бился в unique `(battle_id, learner_id, request_id)`, раунд не разрешался (docs/16 §2.7). Повтор таймаута держит unique `(battle_id, round, learner_id)` |
| payload | jsonb | принятый ответ в форме, в которой его присылает клиент: `{pairs: {left_id: right_id}}` (весь набор, по порядку левых карточек) / `{option_id}` / `{order: [fragment_id…]}` / `{text}` (обрезан до 200 символов) / `{skip: true}`; у `timeout` — `{timeout: true}` |
| verdict | varchar(8) | `correct` / `typo` (диктант: одна безопасная опечатка, 0 очков) / `wrong` / `skipped` («Не знаю», пустой текст) / `timeout` (пишет сервер, когда дедлайн + `deadline_grace_ms` прошли без ответа) |
| points | smallint | 0..100 (CHECK `battle_answers_points_check`): 100 за `correct`; пары — 25 за каждую верную пару; остальные вердикты — 0 |
| accepted_at | timestamp | серверное время приёма |
| created_at | timestamp default now | |

**Индексы:** unique `(battle_id, round, learner_id)` — один окончательный ответ на раунд; unique `(battle_id, learner_id, request_id)` — повтор запроса. Читают ответы раунда одним запросом при приёме ответа и при разрешении раунда по времени, разбор и итог — `BattleReader`.

## Игра «Караван» *(G2.1; проект — docs/18 §12.2, API — docs/04 A.18)*

Карта игры своих таблиц не имеет: город = `stages`, стоянка = `lessons` (docs/18 §12.0). Таблицы ниже хранят забеги, прогресс, кошелёк, лавку и караван класса. Стиль как у практики (§2.43): перечисления — `varchar`, CHECK только на PostgreSQL, «один активный» — nullable unique-колонка (работает и на SQLite). Правило из docs/18 §12.4: игра в `word_repetitions` трогает только `next_review_at`, `is_hard`, `updated_at`.

### 2.48 `game_runs` — забег *(G2.1)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| learner_id | bigint FK → learners, ON DELETE CASCADE | владелец; чужой забег отвечает 404 |
| active_learner_id | bigint nullable **unique** | `= learner_id`, пока `status = active` — один активный забег на ученика |
| kind | varchar(12) | `stop` / `boss` / `daily` / `class_boss` (открытое перечисление: арена G3 расширяет CHECK) |
| course_id | bigint FK → courses, ON DELETE CASCADE | |
| stage_id | bigint nullable FK → stages, ON DELETE SET NULL | город (`stop`, `boss`); `NULL` у `daily` |
| lesson_id | bigint nullable FK → lessons, ON DELETE SET NULL | стоянка (`stop`) |
| class_caravan_id | bigint nullable FK → class_caravans, ON DELETE SET NULL | забег шёл во время активного каравана группы; у `class_boss` обязателен. FK добавляет миграция `class_caravans` (на SQLite — пересборкой таблицы) |
| daily_key | varchar(32) nullable **unique** | `"{learner_id}:{local_date}"` у `daily`: один ежедневный караван в локальный день |
| class_boss_key | varchar(40) nullable **unique** | `"{class_caravan_id}:{learner_id}"` у `class_boss`: одна попытка; бой, закрытый без единого ответа, отдаёт ключ (`NULL`) и попыткой не считается (G2.13, docs/18 §12.11) |
| local_date | date NOT NULL | локальный день ученика в момент старта (лимиты дня, строка `learner_daily_stats`) |
| status | varchar(10) default 'active' | `active` / `finished` |
| finish_reason | varchar(12) nullable | `completed` / `failed` / `expired` / `abandoned` |
| free_slot | varchar(8) nullable | чем оплачен забег `stop`/`boss` у Free: `daily` / `ticket`; `NULL` у Pro, `daily` и `class_boss` |
| snapshot | jsonb NOT NULL | серверная выдача (docs/18 §12.3), наружу только через `project()` |
| state | jsonb NOT NULL default '{}' | прогресс по элементам; меняется только под `FOR UPDATE` строки |
| total | smallint | число элементов |
| answered, correct, typos, wrong, hints | smallint default 0 | `answered = correct + typos + wrong + hints`; `wrong` включает `skipped` |
| flasks, flasks_max | smallint | текущие / максимум фляг (у боссов `flasks_max = 0`) |
| combo_best | smallint default 0 | |
| score | int default 0 | |
| stars | smallint nullable | 0..3 после завершения |
| coins_awarded | int default 0 | |
| league_points | smallint default 0 | очков лиги, зачтённых забегом после потолка |
| srs_pulled | smallint default 0 | слов, которым приблизили повторение |
| locale | varchar(5) | |
| expires_at | timestamp NOT NULL | `started_at + game.run.ttl_minutes` (30) |
| started_at, finished_at | timestamp (finished_at nullable) | |
| created_at, updated_at | | |

**Индексы:** `active_learner_id`, `daily_key`, `class_boss_key` — unique; `(learner_id, status, started_at)`; `(learner_id, kind, local_date)`; `(status, expires_at)`; `(class_caravan_id, status)`; `(course_id, kind, finished_at)`; `(started_at, learner_id)` (миграция 66).
**PostgreSQL CHECK:** `game_runs_kind_check`, `game_runs_status_check`, `game_runs_active_shape_check ((status = 'active') = (active_learner_id IS NOT NULL))`, `game_runs_active_owner_check`, `game_runs_daily_shape_check ((kind = 'daily') = (daily_key IS NOT NULL))`, `game_runs_class_boss_shape_check ((class_boss_key IS NULL OR kind = 'class_boss') AND (kind <> 'class_boss' OR class_boss_key IS NOT NULL OR (status = 'finished' AND answered = 0)))` (с G2.13, миграция 67; до неё — `(kind = 'class_boss') = (class_boss_key IS NOT NULL)`), `game_runs_flasks_check (flasks BETWEEN 0 AND flasks_max)`.

### 2.49 `game_run_attempts` — журнал принятых запросов забега *(G2.1)*
Копия `practice_attempts` (§2.44): `run_id` FK → `game_runs` CASCADE, `learner_id` FK CASCADE, `request_id` uuid, `element_id` varchar(16), `kind` varchar(8) (`answer` / `pair` / `skip` / `hint` / `booster`), `payload` jsonb, `verdict` varchar(8) nullable (`correct` / `typo` / `wrong` / `skipped`; `NULL` у `hint` и `booster`), `is_first` boolean default true, `result` jsonb, `time_spent_ms` int nullable, `accepted_at` timestamp, `created_at` (без `updated_at`). **Индексы:** unique `(run_id, request_id)`; `(run_id, element_id)`; `(learner_id, accepted_at)`.

### 2.50 `game_stop_progress` — прогресс по стоянке (уроку) *(G2.1)*
`learner_id` FK CASCADE, `lesson_id` FK CASCADE, `course_id` FK CASCADE, `stage_id` FK CASCADE, `stars` smallint default 0 (лучший, 0..3), `best_score` int default 0, `runs_count` smallint default 0, `first_cleared_at` timestamp nullable, `last_run_at` timestamp, `created_at`, `updated_at`. **Индексы:** unique `(learner_id, lesson_id)`; `(learner_id, course_id)`; `(course_id, stage_id, learner_id)`. Строка появляется при первом завершённом забеге стоянки; «открыта» ли стоянка, не хранится — выводится из `word_repetitions` (docs/18 §12.2.3).

### 2.51 `game_city_progress` — прогресс по городу (модулю) *(G2.1)*
`learner_id` FK CASCADE, `stage_id` FK CASCADE, `course_id` FK CASCADE, `boss_attempts` smallint default 0, `boss_defeated_at` timestamp nullable, `boss_best_accuracy` smallint default 0 (0..100), `boss_wins` smallint default 0, `shared_at` timestamp nullable, `created_at`, `updated_at`. **Индексы:** unique `(learner_id, stage_id)`; `(learner_id, course_id)`.

### 2.52 `game_word_misses` — промахи игры по слову *(G2.1)*
`learner_id` FK CASCADE, `word_id` FK → words CASCADE, `misses` int default 0, `last_missed_at` timestamp, `last_pulled_at` timestamp nullable (когда игра в последний раз приблизила `next_review_at`), `created_at`, `updated_at`. **Индекс:** unique `(learner_id, word_id)`. Пишет только `GameSrsAdjuster` (`upsert()` билдера).

### 2.53 `game_wallets` — кошелёк монет *(G2.1)*
`learner_id` FK CASCADE **unique**, `balance` int NOT NULL default 0 (PostgreSQL CHECK `game_wallets_balance_check (balance >= 0)`), `earned_total` bigint default 0, `spent_total` bigint default 0, `created_at`, `updated_at`. Строка создаётся лениво; баланс меняется только под `FOR UPDATE`.

### 2.54 `game_coin_ledger` — леджер монет, только добавление *(G2.1)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| learner_id | bigint FK → learners, ON DELETE CASCADE | |
| amount | int NOT NULL | `> 0` начисление, `< 0` списание; PostgreSQL CHECK `game_coin_ledger_amount_check (amount <> 0)` |
| kind | varchar(24) | `run_reward` / `boss_reward` / `daily_reward` / `class_reward` / `bazaar_hint` / `item_purchase` / `admin_grant` / `admin_revoke` / `refund` |
| idempotency_key | varchar(96) NOT NULL **unique** | `run:{run_id}:reward`, `run:{run_id}:hint:{element_id}`, `shop:{learner_id}:{request_id}`, `admin:{audit_log_id}`, `class:{caravan_id}:{learner_id}` |
| ref_type, ref_id | varchar(24) nullable, bigint nullable | |
| balance_after | int NOT NULL | баланс после проводки |
| meta | jsonb default '{}' | |
| created_at | timestamp default now | без `updated_at` |

**Индексы:** unique `idempotency_key`; `(learner_id, created_at)`; `(kind, created_at)`. **Инвариант:** `SUM(amount) = game_wallets.balance` по ученику.

### 2.55 `game_items` — каталог предметов *(G2.1)*
`key` varchar(48) **unique**, `kind` varchar(10) (`cosmetic` / `booster`), `slot` varchar(10) nullable (`camel` / `carpet` / `tent` / `frame`), `effect` varchar(16) nullable (`hint` / `extra_flask` / `second_chance`), `price_coins` int default 0, `availability` varchar(12) (`base` / `achievement` / `seasonal` / `exclusive`), `achievement_key` varchar(32) nullable, `season_id` bigint nullable (задел G4, без FK), `status` varchar(10) default 'draft' (`draft` / `published` / `archived`), `sort` smallint default 0, `title` jsonb `{ru, uz}`, `description` jsonb nullable, `asset` varchar(64) nullable, `created_at`, `updated_at`. **Индексы:** unique `key`; `(kind, status, sort)`. **PostgreSQL CHECK:** `game_items_kind_shape_check` (косметика ⇔ `slot`, бустер ⇔ `effect`).

### 2.56 `game_inventory` — владение предметами *(G2.1)*
`learner_id` FK CASCADE, `item_id` FK → game_items CASCADE, `qty` int default 1 (PostgreSQL CHECK `qty >= 0`), `acquired_at` timestamp, `source` varchar(12) (`purchase` / `achievement` / `admin` / `default`), `created_at`, `updated_at`. **Индекс:** unique `(learner_id, item_id)`.

### 2.57 `game_profiles` — игровой профиль *(G2.1)*
`learner_id` FK CASCADE **unique**, `equipped` jsonb default '{}' (`{slot: item_id}`), `tickets` smallint NOT NULL default 0 (PostgreSQL CHECK `tickets >= 0`; меняется под замком `learners`), `tickets_earned_total` int default 0, `stops_cleared` smallint default 0, `cities_cleared` smallint default 0, `last_run_at` timestamp nullable, `created_at`, `updated_at`.

### 2.58 `game_ticket_ledger` — леджер билетов, только добавление *(G2.1)*
`learner_id` FK CASCADE, `delta` smallint, `source` varchar(12) (`streak` / `referral` / `admin` / `spend` / `refund` — G2.8b, возврат билета забега без ответа), `idempotency_key` varchar(96) **unique** (`streak:{learner_id}:{local_date}`, `referral:{referral_id}`, `spend:run:{run_id}`, `refund:run:{run_id}`, `admin:{audit_log_id}`), `run_id` bigint nullable FK → game_runs ON DELETE SET NULL, `created_at` (без `updated_at`). **Индексы:** unique ключ; `(learner_id, created_at)`. **PostgreSQL CHECK** `game_ticket_ledger_source_check` — список расширен миграцией 65.

### 2.59 `game_booster_uses` — расход бустеров *(G2.1)*
`learner_id` FK CASCADE, `run_id` FK → game_runs CASCADE, `item_id` FK → game_items, `element_id` varchar(16) nullable, `used_at` timestamp, `week_start` date (понедельник локальной недели ученика), `created_at`, `updated_at`. **Индексы:** `(learner_id, week_start)`; unique `(run_id, item_id, element_id)` (при `element_id = NULL` unique ничего не держит — «один на забег» обеспечивает сервис под замком забега).

### 2.60 `class_caravans` — караван класса *(G2.1; логика — G2.9)*
`telegram_group_id` FK → telegram_groups CASCADE, `organization_id` nullable FK → organizations SET NULL, `course_id` FK → courses CASCADE, `started_by_user_id` nullable FK → users SET NULL, `active_group_id` bigint nullable **unique** (`= telegram_group_id`, пока `status = active`), `status` varchar(10) (`active` / `finished` / `canceled`), `starts_at`, `ends_at` timestamp, `target_stars` int, `stars_total`, `runs_total` int default 0, `boss_snapshot_words` jsonb nullable, `boss_unlocked_at`, `boss_defeated_at`, `summary_posted_at`, `finished_at` timestamp nullable, `meta` jsonb default '{}', `created_at`, `updated_at`. **Индексы:** unique `active_group_id`; `(status, ends_at)`; `(telegram_group_id, starts_at)`. **PostgreSQL CHECK:** `class_caravans_status_check`, `class_caravans_active_shape_check ((status = 'active') = (active_group_id IS NOT NULL))`.

### 2.61 `class_caravan_members` — вклад участников *(G2.1; логика — G2.9)*
`class_caravan_id` FK CASCADE, `learner_id` FK CASCADE, `runs` smallint default 0, `stars` smallint default 0, `best_score` int default 0, `boss_won_at` timestamp nullable, `last_run_at` timestamp nullable, `created_at`, `updated_at`. **Индексы:** unique `(class_caravan_id, learner_id)`; `(class_caravan_id, stars, runs)`.

Пишут таблицы игры только сервисы домена `Game` (`app/Domain/Game`); порядок блокировок и транзакция завершения — docs/18 §12.5.

## Месячный рейтинг с призами *(docs/13 §7.6, решение владельца 2026-11-16; API — docs/04 A.19)*

### 2.62 `league_months` — месяц рейтинга
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| starts_on | date **unique** | 1-е число месяца в `config('leagues.timezone')` — одна граница для всех, как у недель лиг |
| ends_on | date | последний день месяца |
| status | string(16) default `open` | `open` (баллы движутся) → `closing` (барьер: пересчёты больше не пишут; закрыватель считает всё) → `pending_review` (кандидаты заморожены, решает администратор) → `confirmed` (места окончательны) |
| prizes | jsonb nullable | `[{place, ru, uz}]` — призы месяца, редактирует администратор; `NULL` = дефолт `config('leagues.monthly.prizes')`, `[]` = без призов (блок скрыт) |
| participants_count | int default 0 | участников (`league_month_scores.participant = true`) на момент последнего пересчёта / закрытия |
| refreshed_at | timestamp nullable | последний пересчёт планировщиком или закрытие |
| closed_at | timestamp nullable | момент `closing → pending_review` |
| confirmed_at, confirmed_by_user_id | timestamp nullable, FK → users SET NULL | подтверждение администратором |
| created_at, updated_at | | |

Строка создаётся при первом обращении (`MonthlyRatingService::currentMonth`: `GET /league/month`, `leagues:refresh-month`; create в savepoint — гонка создателей безопасна). Закрытие — `leagues:close-month` (ежедневно в `LEAGUES_MONTHLY_CLOSE_DELAY_MINUTES` после 00:00 1-го по зоне лиг + страховочный запуск через 5 минут той же записью). Пересчёт держит строку `FOR SHARE` и пишет только в `open`-месяц; барьер, закрытие и каждое действие администратора — `FOR UPDATE` (docs/13 §3 правило 25).

### 2.63 `league_month_scores` — материализованные баллы ученика за месяц
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| league_month_id | bigint FK → league_months, ON DELETE CASCADE | |
| learner_id | bigint FK → learners, ON DELETE CASCADE | |
| points | int default 0 | баллы рейтинга: Σ по дням месяца `min(баллы дня, LEAGUES_MONTHLY_DAILY_CAP)`; баллы дня — формула недельных лиг (§2.36, `LeaguePoints`) |
| raw_points | int default 0 | та же сумма без потолка |
| active_days | smallint default 0 | дней с баллами > 0 |
| capped_days | smallint default 0 | дней, упёршихся в потолок |
| max_day_points | int default 0 | лучший день (сырой) |
| reviews, correct, new_words, goal_days, game_points, time_spent_ms | int / smallint / bigint | суммы счётчиков дней — сигналы для ревью (доля верных, средняя скорость ответа) |
| participant | boolean default true | в рейтинге: не удалён, не заблокирован, `onboarding_state = done`, нет `meta.leagues_opt_out` — считается при пересчёте строки |
| final_rank | int nullable | место среди участников, пишется закрытием один раз (оконная функция; порядок — `points desc, active_days desc, learner_id`); у не-участников `NULL` |
| created_at, updated_at | | |

**Индексы:** unique `(league_month_id, learner_id)`; `league_month_scores_standings_idx (league_month_id, participant, points desc, active_days desc, learner_id)` — топ-N и «участников впереди меня».

*(R6, docs/35 §2.4)* `region_code` string(8) nullable — область месяца ученика (из `learner_score_periods.region_code` месяца, пишет обновление месяца v2; у месяца v1 — `NULL`). Индекс *(миграция `2026_11_27_200002`, CONCURRENTLY)* partial `league_month_scores_region_standings_idx (league_month_id, category, region_code, points desc, long_words desc, active_days desc, learner_id) WHERE participant AND region_code IS NOT NULL` — таблица области месяца; цена записи — docs/32 §12.11.

**Правила:** пишет только `MonthlyRatingService::upsertScores` — ОДИН `INSERT … SELECT … ON CONFLICT (league_month_id, learner_id) DO UPDATE … WHERE <любая колонка изменилась>` по строкам `learner_daily_stats` месяца для множества учеников (все / недавно активные / один), **никогда** в транзакции оценки (docs/13 §3 правило 5): планировщик каждые 10 минут, строка зрителя при показе рейтинга. Пока месяц `open`, строки других учеников отстают не больше чем на 10 минут; закрытие пересчитывает всех.

### 2.64 `league_month_candidates` — кандидаты на приз, снимок закрытия
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| league_month_id | bigint FK → league_months, ON DELETE CASCADE | |
| learner_id | bigint FK → learners, ON DELETE CASCADE | |
| rank | int | место среди **подходящих** участников на момент закрытия (1 — лучший); лучшие `LEAGUES_MONTHLY_CANDIDATES` (10) |
| points, active_days | int, smallint | на момент закрытия |
| signals | jsonb default '{}' | `{active_days, reviews, correct, accuracy, avg_ms_per_review, new_words, goal_days, game_points, raw_points, capped_days, max_day_points, spike_ratio, account_age_days, overall_rank, flags[]}` — факты для ревью, ничего не решают |
| status | string(16) default `candidate` | `candidate` → `winner` (при подтверждении, с `place`) \| `disqualified` |
| place | smallint nullable | 1..`places`, выдаётся при подтверждении по рангу среди не дисквалифицированных |
| disqualified_at, disqualified_by_user_id, disqualify_reason | timestamp, FK → users SET NULL, string(500) | дисквалификация (только `pending_review`; возврат — `reinstate`) |
| prize_delivered_at, prize_delivered_by_user_id | timestamp, FK → users SET NULL | «приз вручён» (только у `winner` подтверждённого месяца, один раз) |
| created_at, updated_at | | |

**Индексы:** unique `(league_month_id, learner_id)`; `(league_month_id, rank)`.

**Правила:** строки пишет закрытие (`snapshotCandidates`, под `FOR UPDATE` месяца; строки прерванного запуска заменяются) и `MonthlyRatingReviewService` (под тем же замком, с `audit_logs` `league_month.*` в той же транзакции). После `confirmed` меняется только `prize_delivered_*`.

**`learner_daily_stats`** +: индекс `learner_daily_stats_date_idx (date)` *(2026_11_16_200002, §2.22)* — полный пересчёт месяца читает диапазон дат всех учеников; `date` не меняется после вставки, так что UPDATE'ы оценок остаются HOT (индекс по `updated_at` отвергнут). PostgreSQL строит его `CONCURRENTLY`.

### 2.65 `level_quiz_results` — результаты теста недели *(docs/13 §8.5)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| learner_id | bigint FK → learners, ON DELETE CASCADE | |
| course_id | bigint FK → courses, ON DELETE CASCADE | |
| exam_session_id | bigint FK → exam_sessions, ON DELETE CASCADE | сессия `level_quiz` с вопросами и ответами; unique |
| week_start | date | понедельник ISO-недели в поясе learner'а на момент **открытия** теста; пишется и сравнивается через `StoredDate::of` (§2.22) |
| scored | boolean | зачётный: первый завершённый тест learner'а по курсу за эту неделю; остальные — тренировочные |
| correct | smallint | верных ответов |
| total | smallint | число вопросов (неотвеченные — неверные) |
| finished_at | timestamp | |
| created_at | timestamp nullable | |

**Индексы:** unique `exam_session_id`; `(learner_id, course_id, week_start)` — строка недели и история одним range-чтением; partial unique
`level_quiz_results_one_scored_per_week (learner_id, course_id, week_start) WHERE scored` (pgsql и sqlite) — «один зачётный тест в неделю» держит БД.

**Правила:** строку пишет `LevelQuizService::finalize` под `FOR UPDATE` строки сессии, **только если был хотя бы один ответ**; вставка зачётной строки — во вложенной транзакции
(savepoint), нарушение partial unique → та же строка записывается как `scored = false`. Тест не пишет в `word_repetitions`, `training_*`, `learner_daily_stats`.
Читают: `LevelQuizService::weekLine` (`/today`, один запрос) и `overview` / `history` (экран готовности, один запрос).

## Очки за слова v2, таблицы Free / Pro *(выпуск 2, docs/28, проект — docs/32 §2; решения владельца — docs/31 §5)*

Фундамент (S1–S3) готов: каталог лексем заполняется, остальные таблицы созданы, но **пока никем не пишутся** — начисление
(`WordScoreService`, S4) подключается следующим шагом, до него `leagues.scoring.mode = off`. Все даты — **рейтинговые дни**
по поясу лиги (`leagues.timezone`, Ташкент), пишутся через `StoredDate::of` (как `learner_daily_stats.date`). Все FK на
`learners` — `ON DELETE CASCADE` (окончательное удаление ученика забирает строки). CHECK (только PostgreSQL) дублируют enum'ы
`ScoreCategory` / `ScorePeriod` / `ScoreKind` / `ScoreSource` / `LexemeConfirmSource`.

### 2.66 `lexemes` — каталог лексем *(S1, docs/32 §2.1)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| language | string(5) | `courses.target_language` курса, создавшего лексему (`en`) |
| key | string(100) | нормализованное написание `LexemeKey::of`: trim, нижний регистр, схлопнутые пробелы, ASCII-апострофы и дефисы, без финальной `.,!?;:` и артикля `a/an/the` в начале (если что-то остаётся); `to ` не снимается |
| created_at | timestamp nullable | |

**Индексы:** unique `(language, key)`. **Правила:** пишет только `LexemeCatalog` — `insertOrIgnore` + select (гонка двух импортов одного слова безопасна); строки не меняются и не удаляются. Связывание старых слов — `php artisan lexemes:backfill` (пачками по `words.id`, идемпотентно; `--decks` — только отвязка слов колод). **Слова колод учеников (`owner_type = learner`) с каталогом не связываются никогда** (`words.lexeme_id = NULL`, решение владельца 27.11.2026, docs/32 §12.12; миграция `2026_12_01_100001` отвязала прежние связи).

### 2.67 `learner_lexemes` — ученик × лексема *(S2, docs/32 §2.2)*

> С 01.12.2026 (миграция `2026_12_01_200001`, docs/44 §3.1): `confirmed_source` varchar(16) + CHECK — добавлено значение `lesson_review`.
| Колонка | Тип | Описание |
|---------|-----|----------|
| learner_id | bigint FK → learners, CASCADE | PK `(learner_id, lexeme_id)` |
| lexeme_id | bigint FK → lexemes, ON DELETE RESTRICT | правило записано явно (26.11.2026): лексемы не удаляются. Индекса на этой стороне ключа **нет намеренно** — он нужен был бы только удалению лексемы, а таблица пишется на каждом ответе; все чтения идут по PK (`docs/38` §4) |
| confirmed_on | date nullable | день первого подтверждения нового слова (`NULL` — не подтверждено) |
| confirmed_source | string(8) nullable | `training` / `game` / `legacy` (разовая загрузка изученных слов, S7) |
| last_attempt_on | date nullable | день последней засчитанной попытки — одна попытка в день |
| last_credit_due_at | timestamp nullable | назначенный срок (`last_reviewed_at + interval`), за который повторение уже оплачено |
| first_long_on | date nullable | первый засчитанный длинный повтор (достижение `long_recall_25`) |
| long_free_on, long_pro_on | date nullable | первый длинный повтор в **месячном** зачёте категории (ничьи «За всё время») |

**Индексы:** PK; partial `learner_lexemes_first_long_idx (learner_id) WHERE first_long_on IS NOT NULL`. PostgreSQL: `fillfactor = 90` (строка обновляется в транзакции ответа).

### 2.68 `learner_score_periods` — категория и версия недели / месяца *(S2–S3, docs/32 §2.3)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| learner_id | bigint FK → learners, CASCADE | PK `(learner_id, period, starts_on)` |
| period | string(5) | `week` / `month` |
| starts_on | date | понедельник / 1-е число по поясу лиги |
| category | string(4) | `free` / `pro` — тариф (`EntitlementResolver`: пробный Pro и место в организации — Pro) в момент первого начисления периода |
| rules_version | smallint | `ScoreRules::versionFor(starts_on)` на момент фиксации |
| fixed_at | timestamp | |
| region_code | string(8) nullable | *(R6, docs/35 §2.4; миграция `2026_11_27_200001`)* область ученика (`learners.region_code`) в момент первого начисления периода — тем же оператором `INSERT … SELECT`, скалярным подзапросом по PK `learners`; `NULL` — области не было |

**Правила:** пишет только `ScorePeriodService::fix/fixDay` — `INSERT … ON CONFLICT DO NOTHING` + чтение: побеждает первый, строка не меняется до конца периода (смена тарифа действует со следующего периода). Неделя и месяц фиксируются независимо. Область месяца не меняется сменой области (новая действует со следующего месяца, очки остаются там, где набраны); **исключение** — пустая область открытого месяца v2 заполняется один раз первой выбранной областью (`MonthlyRatingService::regionChanged` после commit смены, затем пересчёт строки месяца). Сброс области («не указывать») зафиксированную область месяца не трогает.

### 2.69 `learner_score_days` — итоги рейтингового дня *(S2, docs/32 §2.4)*

> С 01.12.2026 (docs/44 §3.1): + `practice_count`, `practice_raw`, `week_practice_sessions`, `week_practice`, `month_practice_sessions`, `month_practice`; CHECK `learner_score_days_practice_check` (`0 ≤ *_practice ≤ *_points`).
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| learner_id | bigint FK → learners, CASCADE | |
| rating_day | date | день по поясу лиги |
| week_starts_on, week_category, week_version | date, string(4), smallint | неделя дня — копия из `learner_score_periods` при создании строки |
| month_starts_on, month_category, month_version | date, string(4), smallint | месяц дня — так же |
| raw_points | int default 0 | очки без лимитов |
| new_count, review_count, long_count | smallint default 0 | события без лимитов (`review_count` включает длинные) |
| week_points, week_new, week_review, week_long | smallint default 0 | недельный зачёт с лимитами категории недели |
| week_capped_at | timestamp nullable | момент упора в дневной потолок недельного зачёта |
| month_points, month_new, month_review, month_long, month_capped_at | — | то же для месячного зачёта |
| revision | int default 0 | растёт при исправлении дня |
| created_at, updated_at | | |

**Индексы:** unique `(learner_id, rating_day)`; `(rating_day)`. PostgreSQL: `fillfactor = 70` (как `learner_daily_stats`). Хранится всегда.

### 2.70 `score_credits` — журнал начислений *(S2, docs/32 §2.5)*

> С 01.12.2026 (docs/44 §3.1): `lexeme_id` / `word_id` NULL-able (начисление за сессию практики не привязано к слову), `source` ∈ `training | group_lesson | game | lesson_review | practice` (varchar 16), `kind` ∈ `new | review | long | practice` (varchar 8), + `raw_points` smallint null; CHECK `score_credits_practice_shape_check`; partial unique `score_credits_practice_session_unique (source_id) WHERE source = 'practice'`.
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| learner_id | bigint FK → learners, CASCADE | |
| rating_day | date | |
| lexeme_id | bigint (на PostgreSQL без FK с 300101) | лексема; лексемы не удаляются и не меняются, а проверка FK на каждой вставке брала `FOR KEY SHARE` на общую строку популярного слова |
| word_id | bigint (без FK) | карточка, давшая начисление; журнал переживает слово |
| source | string(12) | `training` / `group_lesson` / `game` |
| source_id | bigint (без FK) | `training_sessions.id` или `game_runs.id` |
| kind | string(6) | `new` / `review` / `long` |
| week_points, month_points | smallint | добавлено в каждый зачёт (0 — срезано лимитом / потолком) |
| voided_at, voided_by_user_id, void_reason | timestamp, FK → users SET NULL, string(255) | аннулирование (`ScoreCorrectionService`, S11) |
| created_at | timestamp nullable | |

**Индексы:** unique `(learner_id, rating_day, lexeme_id)` — одно начисление лексемы в день (вторая линия обороны за блокировкой `learner_lexemes`; ядро пишет `INSERT … ON CONFLICT DO NOTHING`) и все чтения по ученику (месяц, финиш занятия и забега); PostgreSQL (миграция `2026_11_25_300101`): **BRIN** `score_credits_rating_day_brin (rating_day)` вместо B-tree — его читает только очистка (`DELETE … WHERE rating_day < ?`, S16), строки приходят в порядке дня, BRIN занимает десятки КБ и не обновляется на каждой вставке; partial `score_credits_voided_by_idx (voided_by_user_id) WHERE voided_by_user_id IS NOT NULL` — для `ON DELETE SET NULL` при удалении администратора (вставка его не касается). На sqlite (тесты) — B-tree `(rating_day)` и FK, как в 300004. Хранение — `leagues.scoring.credits_retention_days` (180), очистка только дней закрытых месяцев (S16). **BRIN заменён обратно на B-tree** `score_credits_rating_day_index (rating_day)` (миграция `2026_11_26_100003`, PostgreSQL, CONCURRENTLY): ночная очистка удаляет «голову» кучи, VACUUM отдаёт это место новым вставкам, физический порядок дней ломается, и BRIN перестаёт отсекать страницы (план очистки уходил в Seq Scan всей таблицы); ключ B-tree только растёт — вставка всегда в правый лист, это самая дешёвая форма B-tree. С S9 (миграция `2026_11_26_100002`, CONCURRENTLY): partial `score_credits_long_idx (learner_id, rating_day, lexeme_id) WHERE kind = 'long' AND month_points > 0 AND voided_at IS NULL` — `long_words` месяца v2 (`COUNT(DISTINCT lexeme_id)` для ученика, «недавних» и всех при закрытии) читается index-only, без просмотра всего месяца журнала; в индекс попадают только длинные повторы с месячными очками (обычное начисление его не трогает), аннулирование (редкое) выводит строку из него (docs/32 §12.6).

### 2.71 `learner_score_totals` — «За всё время» *(S2, docs/32 §2.6)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| learner_id | bigint FK → learners, CASCADE | PK `(learner_id, category)` |
| category | string(4) | `free` / `pro` |
| points, long_words, active_days | int default 0 | сумма месячного зачёта по категории месяца, лексемы с длинным повтором, дни с очками |
| first_day, last_day | date | |
| participant | boolean default true | как в месяце: не удалён, не заблокирован, без opt-out |
| updated_at | timestamp nullable | момент пересчёта (сравнивается с `learner_score_days.updated_at` для свежести своей строки; более старый пересчёт строку не перезаписывает) |
| region_code | string(8) nullable | *(R6)* **текущая** область ученика (`learners.region_code`): «За всё время» — «люди области» (docs/35 §2.4) |

**Индексы:** PK; `learner_score_totals_standings_idx (category, participant, points desc, long_words desc, active_days desc, learner_id)`; *(R6, миграция `2026_11_27_200003`, CONCURRENTLY)* partial `learner_score_totals_region_standings_idx (category, region_code, points desc, long_words desc, active_days desc, learner_id) WHERE participant AND region_code IS NOT NULL` — таблица области в порядке таблицы (топ, страница, место, соседи; редкая область — диапазон индекса, а не фильтр всей категории); ученики без области и не-участники в него не пишут.

**Запись (S10, `Scoring\ScoreTotalsService`, docs/32 §12.11):** никогда в ответе; один `INSERT … SELECT … ORDER BY learner_id, category ON CONFLICT DO UPDATE … WHERE learner_score_totals.updated_at <= excluded.updated_at` из `learner_score_days` (`month_version >= 2`, сумма `month_points` по `month_category`, дни с очками, первый/последний день), `learner_lexemes` (`COUNT(long_free_on)` / `COUNT(long_pro_on)` по partial `learner_lexemes_first_long_idx`) и `learners` (участие, область). Наборы: один ученик (хуки: исправление дня, смена участия, смена области, своя строка устарела); «недавние» — ученики, чьи дни записаны с начала прошлого запуска минус `leagues.all_time.refresh_margin_seconds` (маркер `league:alltime:refreshed:v1` на невытесняемом хранилище; `leagues:refresh-month`, раз в 10 минут); все — пачками по `leagues.all_time.reconcile_batch` (5 000) id после закрытия месяца и `--full`.

`learner_score_legacy` (docs/32 §2.6) **не создаётся**: по решению владельца (docs/31 §5, В1) старые очки не переносятся.

**Изменения таблиц лиг** *(S2, docs/32 §2.6; читаются с S8/S9, до этого v1-код их не трогает)*:
- `league_weeks.rules_version`, `league_months.rules_version` — smallint default 1: версия правил периода, пишется при создании строки и не меняется;
- `league_groups.category` — string(4) default `free` (категория группы недели v2; в неделе v1 все группы `free`); индекс выбора места — `(league_week_id, category, tier)` (§2.35, S8);
- `league_members.category` string(4) nullable, `final_long_words`, `final_days` smallint nullable — итог v2-недели для ничьих;
- `league_month_scores.category` string(4) nullable (`NULL` — месяц v1, одна общая таблица), `long_words` int default 0; новый индекс `league_month_scores_category_standings_idx (league_month_id, category, participant, points desc, long_words desc, active_days desc, learner_id)` (CONCURRENTLY), v1-индекс `league_month_scores_standings_idx` остаётся (нужен открытым и проверяемым v1-месяцам; каждое изменение строки v2 пишет запись и в него — предложение: снять отдельной миграцией после подтверждения последнего v1-месяца, docs/32 §12.6). Аудит 26.11.2026 (`docs/38` §5.2) предложение подтвердил: пока режим `off`, месяцы идут по v1 и индекс читается; цена — около 15–20 % записи при обновлении месяца (20 000 изменённых строк: 313–359 мс с ним, 267–286 мс без). С S9 таблица месяца v2 читается только по новому индексу: топ, страница после курсора, соседи, свой ранг (`ScoreBoard`) — index-only по `points` как диапазону;
- `league_month_candidates.category` string(4) nullable.

## Опросы в боте *(выпуск 4, проект — docs/35 §1; решения владельца — docs/31 §5г)*

Фото с подписью (или текст) и inline-кнопки `pl1:<token>:<n>`, свой учёт голосов (вариант A docs/35 §1.3). Модели — `Poll`,
`PollOption`, `PollDelivery`, `PollVote` (`app/Models`), enum'ы статусов — `App\Domain\Polls\Enums\PollStatus` /
`PollDeliveryStatus`; CHECK (только PostgreSQL) дублируют их. Тексты — jsonb `{ru, uz}`. Индексы — только под запросы docs/35 §1.5;
FK без индекса перечислены с причиной.

### 2.72 `polls` — опрос *(O2, docs/35 §1.4)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| title | string(120) | внутреннее название для `/admin` |
| question | jsonb | `{ru, uz}`, оба обязательны, ≤ 700 символов каждое (проверяет форма, O6) |
| image_path | string(255) nullable | файл на приватном диске `local`, каталог `polls/` |
| image_file_id | string(255) nullable | `file_id` Telegram (наибольший `PhotoSize`) после первой удачной отправки; дальше фото уходит по нему |
| allows_multiple | boolean default false | несколько ответов |
| max_choices | smallint nullable | предел выбора при нескольких ответах; CHECK `1..10` |
| allow_change | boolean default true | можно ли сменить ответ до закрытия |
| audience | jsonb | `{plan: all\|free\|pro, locales: [], course_ids: [], region_codes: [], onboarded_only: true}` |
| status | string(10) default `draft` | `draft` → `sending` → `sent` → `closed`; `cancelled` из `draft`/`sending` (CHECK) |
| closes_at | timestamp nullable | срок; пусто — до ручного закрытия |
| launched_at, closed_at | timestamp nullable | |
| created_by_user_id, launched_by_user_id | bigint FK → users, SET NULL nullable | |
| results_snapshot | jsonb nullable | итоги на момент закрытия (не меняются после окончательного удаления учеников) |
| recipient_count | integer nullable | *(O3, миграция `2026_11_27_100005`)* получателей вставлено при запуске; пишется один раз, когда вставка закончена. `NULL` у опроса `sending` = вставка не дошла до конца (упал запускающий процесс) — `polls:sweep` её продолжает. Это же «получателей» в `/admin` без подсчёта |
| created_at, updated_at | | |

**Индексы:** partial `polls_close_due_idx (closes_at) WHERE status IN ('sending','sent') AND closes_at IS NOT NULL` — `polls:close-due`
каждые 5 минут читает только открытые опросы со сроком. FK на `users` **без индекса**: таблица маленькая (десятки строк в год),
индекс нужен был бы только удалению пользователя.

### 2.73 `poll_options` — варианты ответа *(O2)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| poll_id | bigint FK → polls, CASCADE | |
| position | smallint | `0..9` (CHECK) — `n` кнопки `pl1:<token>:<n>` |
| label | jsonb | `{ru, uz}`, ≤ 40 символов каждое (форма) |

**Индексы:** unique `(poll_id, position)` — он же индекс FK (варианты всегда читаются по опросу).

### 2.74 `poll_deliveries` — получатель опроса *(O2; запись — O3/O4)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| poll_id | bigint FK → polls, CASCADE | |
| learner_id | bigint FK → learners, CASCADE, nullable | `NULL` только у тестовой отправки (CHECK `is_test = (learner_id IS NULL)`) |
| telegram_user_id | bigint | куда отправлено; с ним сверяется `from.id` нажатия |
| is_test | boolean default false | тестовая отправка администратору: в итоги не входит |
| token | char(12) | `Str::random(12)`, токен кнопок |
| locale | string(5) | язык сообщения (`interface_locale` ученика при вставке) |
| status | string(10) default `pending` | `pending`, `sending`, `sent`, `skipped`, `forbidden`, `failed`, `unknown` (CHECK) |
| message_id | bigint nullable | |
| sent_at | timestamp nullable | |
| error_code | string(40) nullable | причина: `bot_blocked`/`not_started`/… (403), `http_<код>` (прочий отказ), `transport` (таймаут — `unknown`), `stuck` (`polls:sweep`), `unreachable` (ученик стал недоступен до отправки), `cancelled`/`closed`/`expired`/`stopped` (не отправлено) |
| draft | jsonb nullable | отмеченные, но не отправленные варианты (id `poll_options`) |
| answered_at | timestamp nullable | |
| changed_count | smallint default 0 | CHECK `>= 0` |
| claimed_at | timestamp nullable | *(O3, миграция `2026_11_27_100005`)* последний захват воркером. `pending` + `claimed_at` — аренда: строка в пачке воркера (`FOR UPDATE SKIP LOCKED`), сообщение ещё **не** отправлялось; другие воркеры её пропускают до `polls.lease_seconds` (300 с), после — забирают (упавший воркер ничего не теряет и не дублирует). `sending` + `claimed_at` — момент шага `pending → sending` прямо перед вызовом Telegram: `polls:sweep` через `polls.stuck_minutes` (15) делает такую строку `unknown`. Без индекса: читается только через `poll_deliveries_unsent_idx`; не входит ни в индекс, ни в предикат — запись аренды идёт HOT-обновлением |

**Индексы** (таблица большая — опросы × аудитория — и горячая на запись во время рассылки, поэтому только эти):
- unique `token` — каждое нажатие находит строку по токену кнопки;
- unique `(poll_id, learner_id)` — одна доставка на ученика и опрос; цель `ON CONFLICT` вставки при запуске. **Не частичный**
  (в docs/35 — `WHERE learner_id IS NOT NULL`): NULL в уникальном индексе различны и в PostgreSQL, и в sqlite, поэтому тестовые
  строки не конфликтуют так же, но индекс содержит и их и обслуживает все чтения «все строки опроса» — счётчики страницы итогов,
  CSV, `polls:prune`, каскад удаления опроса;
- `(learner_id)` — окончательное удаление ученика каскадом идёт сюда; без индекса каждое удаление читало бы всю таблицу;
- partial `poll_deliveries_unsent_idx (poll_id, id) WHERE status IN ('pending','sending')` — пачки рассылки, проверка «что-то
  осталось» перед `sending → sent`, `polls:sweep` (зависшие `sending`). Вместо полного `(poll_id, status)` из docs/35: в нём только
  неотправленные строки, законченная строка в него больше не попадает.

### 2.75 `poll_votes` — голоса *(O2; запись — O4)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| poll_id | bigint FK → polls, CASCADE | копия из доставки — для подсчёта |
| poll_delivery_id | bigint FK → poll_deliveries, CASCADE | |
| poll_option_id | bigint FK → poll_options, CASCADE | |
| created_at | timestamp nullable | |

**Индексы:** unique `(poll_delivery_id, poll_option_id)` — один голос за вариант; через него `DELETE` голосов доставки при смене
ответа и каскад доставки (а значит, ученика); `(poll_id, poll_option_id)` — подсчёт `GROUP BY poll_option_id`, CSV, каскад опроса.
FK `poll_option_id` **без своего индекса**: вариант удаляется только вместе с опросом (покрыто выше) или в черновике из формы
(O6), где есть самое большее тестовые голоса администраторов — редкий последовательный просмотр вместо записи в индекс на
каждом голосе.

**Правила:** голос не пишет ничего в `learner_daily_stats`, очки и серию. Окончательное удаление ученика забирает его доставки и
голоса; итоги закрытого опроса остаются в `polls.results_snapshot`. Хранение доставок и голосов — 365 дней после закрытия
(`polls:prune`, O7).

## Кубок друзей в группе *(выпуск 5, проект — docs/33 §2; решения владельца — docs/31 §5)*

Модели — `Cup`, `CupParticipant`, `CupDay`, `CupDayScore`, `CupRoundAttempt`, `CupRoundAnswer`, `CupMessage` (`app/Models`), enum'ы —
`App\Domain\Cup\Enums\*`; CHECK (только PostgreSQL) дублируют их. Время — UTC, границы дней — полночь пояса кубка. Очки кубка живут
только здесь: ни `learner_daily_stats`, ни лига, ни очки за слова, ни SRS кубок не пишет. Индексы — только под запросы docs/33 §11.3;
счётчики `best_*`, `round_points`, `state` не индексируются, их обновления — HOT (fillfactor 90 / 80 / 80).

### 2.76 `cups` — кубок чата *(K4, docs/33 §2.2)*
Колонки — как docs/33 §2.2. `status` draft/scheduled/running/finished/canceled; `active_group_id` = `telegram_group_id`, пока кубок
открыт (draft/scheduled/running), иначе NULL — UNIQUE: один открытый кубок на чат. `public_code` string(22) UNIQUE (128 бит).
`seed_secret` (64 hex) и `word_plan` (`{"1": [word ids], …}`) — только сервер (`$hidden`). `course_id` FK → courses **RESTRICT** —
курс с кубками не удаляется.
**Индексы:** `active_group_id` unique, `public_code` unique, `(telegram_group_id, created_at)` (история чата и FK), частичные
`cups_draft_created_idx (created_at) WHERE status='draft'`, `cups_scheduled_start_idx (starts_at) WHERE status='scheduled'`,
`cups_running_end_idx (ends_at) WHERE status='running'` — планировщик читает только открытые строки. FK `course_id` без индекса
(RESTRICT при удалении курса читает тысячи строк, удаление курса — редкость). **CHECK:** статус; `(status открыт) = (active_group_id
IS NOT NULL)`; `(status='canceled') = (cancel_reason IS NOT NULL)` и причина из списка; размеры (`counted_days ≤ days`,
`round_tasks ≤ 10`); у не-draft/не-canceled есть `starts_at < ends_at`.

### 2.77 `cup_participants` — участник *(K4, docs/33 §2.3)*
Как docs/33 §2.3 плюс `rename_count` smallint (смена имени ≤ 3 раз). `cup_id` FK CASCADE, `learner_id` FK → learners CASCADE.
**Индексы:** unique `(cup_id, learner_id)` (одна строка на ученика; таблица кубка; FK `cup_id`), `(learner_id)` («мои кубки», каскад
ученика). Индекса по `(cup_id, best_total, best_round_points)` из docs/33 **нет**: таблица кубка (десятки строк) сортируется в памяти,
а очки меняются с каждым верным ответом — с индексом обновление не было бы HOT. **CHECK:** статус active/left, `first_day ≥ 1`,
`0 ≤ best_round_points ≤ best_total`.
`withdrawn_at` timestamp null (миграция `2026_12_01_100002`, docs/33 §11.12): участник **сам вышел из кубка** («Выйти из кубка») —
статус `left` навсегда: ни вступление, ни свежий «член чата» не делают его `active`, кубок ему не виден и не входит в «мои кубки».
Без индекса (читается в строке участника, которую и так читают по unique). **CHECK** `cup_participants_withdrawn_check`:
`withdrawn_at IS NULL OR status = 'left'` (PostgreSQL, `NOT VALID` + `VALIDATE`).

### 2.78 `cup_days` — день кубка *(K4/K5, docs/33 §2.4)*
`snapshot` jsonb — задания дня на всех языках (только сервер), `built_at` — снимок построен **или** день закрыт без снимка (отмена /
финиш). **Индексы:** unique `(cup_id, day)`; частичный `cup_days_unbuilt_idx (starts_at) WHERE built_at IS NULL` — планировщик снимков.

### 2.79 `cup_day_scores` — очки дня *(K4, docs/33 §2.7)*
`round_points` 0–20, `duel_points` 0–5, только `updated_at`. **Индексы:** unique `(participant_id, day)`, `(cup_id)` — каскад кубка и
«есть новые результаты» (K6: `EXISTS … WHERE cup_id = ? AND updated_at > ?` читает строки одного кубка); `(cup_id, updated_at)` из
docs/33 не сделан — `updated_at` меняется с каждым очком. **CHECK** диапазонов.

### 2.80 `cup_messages` — исходящие кубка (outbox) *(K4 схема, K6 логика, docs/33 §2.8)*
**Индексы:** unique `(cup_id, dedupe_key)`; частичный `cup_messages_outbox_idx (created_at) WHERE status IN ('pending','sending')`.
**CHECK** `kind`, `status`. Строку `final` создаёт финиш (`ON CONFLICT DO NOTHING`).

### 2.81 `cup_round_attempts` — попытка раунда дня *(K5, docs/33 §2.5)*
`cup_day_id` FK CASCADE, `participant_id` FK CASCADE; `cup_id` и `learner_id` — **копии без FK** (строки уходят каскадом участника
и дня; FK потребовал бы ещё двух индексов на самой большой таблице кубка). **Индексы:** unique `(cup_day_id, participant_id)` —
одна попытка в день; `(participant_id)`; частичный `cup_round_attempts_active_expiry_idx (expires_at) WHERE status='active'`.
**CHECK:** статус/причина/`finished_at` согласованы, `points 0–20`, `correct ≤ answered ≤ 10`, `expires_at > started_at`.

### 2.82 `cup_round_answers` — принятые ответы *(K5, docs/33 §2.6)*
Без `learner_id` (он у попытки). **Индексы:** unique `(attempt_id, element_id)` — один ответ на задание; unique `(attempt_id,
request_id)` — повтор запроса. **CHECK:** вердикт из списка, `points ∈ {0, 2}`, `points = 2 ⇔ verdict = 'correct'` (опечатка — 0,
решение владельца К4).

### 2.83 `cup_duels` — дуэль кубка *(D1, docs/33 §2.9, §5.7, §11.9; миграция `2026_11_29_100001_create_cup_duels_tables`)*
Вызов участника (адресный — `opponent_participant_id`, открытый — NULL до принятия) и его живой баттл. `day` — день вызова (не
меняется), `accepted_day` — день принятия (в него идут очки), `rated_offered` — что видели оба до принятия, `rated` — что решило
принятие; `status` `open → accepted → done | void`, `open → declined | expired | canceled`; `end_reason` — причина (docs/33 §11.9);
`challenger_points` / `opponent_points` — свои верные ответы (0–5); `winner_participant_id` — копия без FK (победитель — один из двух
игроков, их строки уносят дуэль каскадом). FK: `cup_id`, `challenger_participant_id`, `opponent_participant_id` — CASCADE;
`battle_id` → `battles` SET NULL. **Индексы:** `(cup_id, day)` — дуэли дня кубка (лимиты, список, финиш) и каскад кубка; unique
`(challenger_participant_id, request_id)` — повтор запроса и FK вызывающего; `(opponent_participant_id)` — вызовы мне и FK; частичные
unique `open_challenger_id WHERE NOT NULL` («один открытый вызов от участника») и `battle_id WHERE NOT NULL` (одна дуэль на матч, FK);
частичные `cup_duels_open_expiry_idx (expires_at) WHERE status = 'open'` и `cup_duels_accepted_idx (accepted_at) WHERE status =
'accepted'` — `cups:sweep-duels`. **CHECK (PG):** статус и причина из списков, форма открытого / принятого / закрытого вызова,
`challenger ≠ opponent`, очки 0–5; причина `battle_voided` (матч аннулирован системой) — миграция `2026_11_30_100001` (docs/33 §11.11).

### 2.84 `cup_duel_slots` — зачётная дуэль дня *(D1, docs/33 §2.9)*
`cup_id` (копия без FK), `participant_id` (FK CASCADE), `day`, `cup_duel_id` (FK CASCADE), `created_at`. **Индексы:** unique
`(participant_id, day)` — «одна зачётная дуэль на участника в день» (две строки вставляются одним оператором при принятии; нарушение —
409 `cup_duel_rating_changed`), `(cup_duel_id)` — освобождение слотов несостоявшейся дуэли и FK.

`battles` (D1): `cup_duel_id` (FK → `cup_duels` SET NULL; частичный unique `WHERE cup_duel_id IS NOT NULL`) — матч дуэли кубка, его
конец ставит `ScoreCupDuelJob`; `limit_exempt` bool default false — зачётная дуэль не считается в лимит баттлов Free (без индекса:
фильтр подсчёта баттлов одного ученика по `(challenger_id, status)`).

## Объявления из `/admin` *(выпуск 5, проект — docs/41 §3; решения владельца — docs/41 шапка)*

Своё сообщение (текст ru + uz, картинка, одна кнопка-ссылка) или пересланный пост канала — в личные чаты учеников и/или в группы с
ботом. Модели — `Broadcast`, `BroadcastDelivery` (`app/Models`), enum'ы — `App\Domain\Broadcasts\Enums\BroadcastKind` /
`BroadcastStatus` / `BroadcastDeliveryStatus`; CHECK (только PostgreSQL) дублируют их. Рассылка устроена как у опросов
(docs/35 §1.6а), таблицы отдельные (docs/41 §2.1): без токенов и голосов.

### 2.85 `broadcasts` — объявление *(миграция `2026_11_30_100001`, docs/41 §3)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| title | string(120) | внутреннее название: получатели его не видят |
| kind | string(10) default `message` | `message` (своё) / `forward` (пост канала); CHECK |
| text | jsonb nullable | `{ru, uz}`, оба обязательны при `message`; ≤ 1 024 (с картинкой) / 4 096 (без) единиц UTF-16; при `forward` — `NULL` |
| image_path | string(255) nullable | файл на приватном диске `local`, каталог `broadcasts/` (`<40 случайных символов>.jpg\|png`) |
| image_file_id | string(255) nullable | `file_id` Telegram после первой удачной отправки; сбрасывается при смене картинки |
| button | jsonb nullable | `{label: {ru, uz}, url}`; подпись ≤ 40, `url` — `http(s)` ≤ 1 000; только при `message` |
| source_url | string(255) nullable | ссылка на пост, как ввели (только `forward`) |
| source_chat | string(64) nullable | `@username` или `-100…` из ссылки (`PostLink::parse`) |
| source_message_id | bigint nullable | номер поста |
| source_chat_id | bigint nullable | числовой id канала из `getChat` (пишет тестовая отправка); дальше пересылка идёт по нему |
| to_learners | boolean default true | личные чаты учеников |
| to_groups | boolean default false | группы с ботом; CHECK `to_learners OR to_groups` |
| audience | jsonb | снимок `PollAudience::toArray()` для ЛС (при запуске нормализуется) |
| status | string(10) default `draft` | `draft` → `sending` → `sent`; `cancelled` из `draft` / `sending`; CHECK |
| launched_at, finished_at | timestamp nullable | запуск; `sending → sent` или остановка |
| created_by_user_id, launched_by_user_id | bigint FK → users, SET NULL, nullable | |
| recipient_count | integer nullable | вставлено строк (ЛС + группы); `NULL` у `sending` — вставка не закончена, `broadcasts:sweep` продолжит |
| totals | jsonb nullable | снимок `BroadcastReport::totals()` перед `broadcasts:prune` |
| created_at, updated_at | timestamp | |

**Индексов, кроме первичного ключа, нет:** десятки строк в год.

### 2.86 `broadcast_deliveries` — получатель объявления *(миграция `2026_11_30_100002`, docs/41 §3)*
| Колонка | Тип | Описание |
|---------|-----|----------|
| id | bigint PK | |
| broadcast_id | bigint FK → broadcasts, CASCADE | |
| learner_id | bigint FK → learners, CASCADE, nullable | получатель-ученик (личный чат) |
| telegram_group_id | bigint FK → telegram_groups, CASCADE, nullable | получатель-группа |
| chat_id | bigint | `telegram_user_id` ученика / `chat_id` группы (копия при вставке) / чат администратора у тестовой |
| is_test | boolean default false | тестовая отправка администратору: ни ученика, ни группы, в итоги не входит |
| locale | string(5) | язык сообщения: `interface_locale` ученика; у группы — `meta.locale`, иначе язык по умолчанию (`ru`) — docs/04 B.5c |
| status | string(10) default `pending` | `pending`, `sending`, `sent`, `skipped`, `forbidden`, `failed`, `unknown`; CHECK |
| message_id | bigint nullable | |
| sent_at | timestamp nullable | |
| error_code | string(40) nullable | `unreachable`, `cancelled`, `stopped`, `expired` (срок рассылки, в т. ч. остановка sweep'ом незаконченной вставки), `stuck`, `transport`, `http_<код>`, причины 403 (`bot_blocked`, `not_started`, `user_deactivated`, `chat_not_found`, `forbidden`), причины остановки (`image_missing`, `source_missing`, `source_protected`, `source_unavailable`, `repeated_refusals`) |
| claimed_at | timestamp nullable | аренда пачки / момент шага `pending → sending`, как `poll_deliveries.claimed_at` (§2.74); без индекса. У строки группы после 429 — «парковка»: `claimed_at = now + retry_after − lease_seconds`, аренда истекает ровно в `retry_after` (docs/41 §2.3) |

**Индексы:**
- unique `(broadcast_id, learner_id)` и unique `(broadcast_id, telegram_group_id)` — одна доставка на получателя и объявление, цели
  `ON CONFLICT` двух вставок запуска (NULL различны: строки другого вида и тестовые не конфликтуют); первый же обслуживает все
  чтения «все строки объявления» — итоги, `broadcasts:prune`, каскад;
- `(learner_id)`, `(telegram_group_id)` — каскады окончательного удаления ученика и группы;
- partial `broadcast_deliveries_unsent_idx (broadcast_id, id) WHERE status IN ('pending','sending')` — пачки рассылки, «осталось ли что-то»,
  `broadcasts:sweep`.

**CHECK (PostgreSQL):** `status`; `(learner_id IS NOT NULL)::int + (telegram_group_id IS NOT NULL)::int = CASE WHEN is_test THEN 0 ELSE 1 END`
— у настоящей доставки ровно один получатель, у тестовой ни одного.

**Правила:** хранение строк — 180 дней после `finished_at` (`broadcasts:prune`, 04:05, порциями по 5 000); перед удалением числа пишутся в
`broadcasts.totals`, сама строка `broadcasts` остаётся. Осиротевшие файлы `broadcasts/` старше суток удаляются той же командой.

## 3. Порядок миграций

Миграции создаём в таком порядке (порядок имеет значение из-за FK). Пока на дисках лежат исходные create-миграции
(до пересоздания БД `migrate:fresh --seed`), правки схемы вносятся **в них на месте**, а новые таблицы получают более
ранние/поздние метки времени, чтобы цели FK создавались раньше (docs/12 §2.2–§2.3):

1. `create_users_table` (стандартный Laravel, правим)
2. `create_permission_tables` (spatie)
3. `2026_04_23_095900_create_organizations_table` *(1.1a)*
4. `2026_04_23_095901_create_courses_table` *(1.1a)*
5. `2026_04_23_095902_create_learners_table` *(1.1a; + `referral_code` на месте — 2C.1)*
6. `create_telegram_groups_table` (+ `organization_id`, `course_id`) *(1.1a)*
7. `create_teacher_groups_table`
8. ~~`create_students_table`~~ *(удалена в 1.1b)*
9. `create_stages_table` (+ `course_id`, unique `(course_id, number)`) *(1.1a)*
10. `create_lessons_table`
11. `create_words_table` (+ `audio_path`, `is_active`) *(1.1a)*
12. `create_word_repetitions_table` (`learner_id`) *(1.1b)*
13. `create_training_sessions_table` (обобщена: `learner_id`, `mode`, `source`, `course_id`, `expires_at`) *(1.1b)*
14. `create_training_reviews_table` (`learner_id`) *(1.1b)*
15. `create_exam_sessions_table`
16. `create_exam_question_attempts_table`
17. `create_exam_answers_table`
18. `create_exam_results_table`
19. `create_notifications_log_table`
20. `create_audit_logs_table`
21. `2026_04_23_100014_create_group_members_table` *(1.1a)*
22. `2026_04_23_100015_create_word_translations_table` *(1.1a)*
23. `2026_04_23_100016_create_learner_daily_stats_table` *(1.1a)*
24. `2026_04_23_100017_create_subscriptions_table` *(1.1a)*
25. `2026_04_23_100018_create_promo_codes_table` *(1.1a)*
26. `2026_04_23_100019_create_promo_redemptions_table` *(1.1a)*
27. `create_product_events_table`
28. `2026_10_20_000001_create_offers_table` *(2A.1; до `payment_orders` из-за FK `payment_orders.offer_id`)*
29. `2026_10_20_000002_create_payment_orders_table` *(2A.1; добавляет FK `offers.payment_order_id` — PostgreSQL)*
30. `2026_10_20_000003_create_provider_transactions_table` *(2A.1)*
31. `2026_10_20_000004_create_payments_table` *(2A.1; self-FK `refunded_payment_id`)*
32. `2026_10_21_000001_create_organization_users_table` *(2B.1)*
33. `2026_10_21_000002_create_organization_invites_table` *(2B.1; до `organization_members` из-за FK `invite_id`)*
34. `2026_10_21_000003_create_organization_members_table` *(2B.1)*
35. `2026_10_21_000004_create_assignments_table`, `2026_10_21_000005_create_assignment_results_table` *(2B.4)*
36. `2026_10_22_000003_create_achievements_table` *(2C.4; по имени файла идёт раньше `…_100001`, FK только на `learners`)*
37. `2026_10_22_100001_create_referrals_table` *(2C.1)*
38. `2026_10_22_200001_add_streak_freeze_columns` — `learners.streak_freezes`, `streak_freezes_refilled_on`; `learner_daily_stats.frozen_at` *(2C.2)*
39. `2026_10_22_300001_create_league_tables` — `league_weeks`, `league_groups`, `league_members` (одна миграция, три таблицы) *(2C.3)*
40. `2026_10_22_500001_create_friendships_table`, `2026_10_22_500002_create_challenges_table` *(2C.5)*
41. `2026_10_23_200001_add_exercise_columns_to_training_reviews_table` — `training_reviews.exercise`, `answer_text`, `scheduler`, `interval_before_days` *(2D.2)*
42. `2026_10_23_300001_add_scheduler_to_learners_table` — `learners.scheduler`; `2026_10_23_300002_add_fsrs_columns_to_word_repetitions_table` — `stability`, `difficulty`, `scheduler`, `scheduled_days` *(2D.3; отдельные forward-миграции с `down()`, а не правка на месте)*
43. `2026_10_23_400001_generalize_exam_sessions_for_personal_mock` — `exam_sessions.mode`, `learner_id`, `course_id` *(2D.4)*
44. `2026_10_28_000001_add_next_card_and_inactive_words_indexes` — `word_repetitions_next_card_idx (learner_id, is_hard DESC, next_review_at, id)`
    вместо `word_repetitions_learner_hard_due_idx`; partial `words_inactive_idx` на `words (id) WHERE is_active = false`. На PostgreSQL индексы
    строятся и удаляются `CONCURRENTLY` (без SHARE-блокировки `word_repetitions` на время сборки — её пишет каждый `POST /review`), поэтому
    миграция идёт вне транзакции мигратора (`$withinTransaction = false`); внутри чужой транзакции (тесты) — обычные `CREATE/DROP INDEX`.
    Перед каждой сборкой `DROP INDEX IF EXISTS` — повторный запуск после прерванной сборки убирает INVALID-индекс *(perf 2026-10-28, P2-3 / P2-9)*
45. `2026_10_28_100001_add_closed_at_to_league_groups_table` — `league_groups.closed_at` + штамп групп уже закрытых недель значением `league_weeks.closed_at` *(P1-2, docs/13 §7.3)*
46. `2026_10_28_200001_drop_word_repetitions_learner_is_hard_idx` — убирает неиспользуемый partial index `word_repetitions_learner_is_hard_idx`
    `(learner_id) WHERE is_hard = true` (см. §2.8). Как и 44: на PostgreSQL `DROP INDEX CONCURRENTLY IF EXISTS` вне транзакции мигратора
    (`$withinTransaction = false`), внутри чужой транзакции (тесты) — обычный `DROP INDEX IF EXISTS`; индекс есть и в sqlite, там тот же обычный `DROP`.
    `down()` пересоздаёт его ровно в исходном виде *(17.10)*
47. `2026_10_28_300001_drop_word_repetitions_due_learners_idx` — убирает неиспользуемый индекс `word_repetitions_due_learners_idx (next_review_at, learner_id)`
    (см. §2.8): запроса по `next_review_at` без learner'а нет. Как 44 и 46: `DROP INDEX CONCURRENTLY IF EXISTS` на PostgreSQL вне транзакции мигратора,
    обычный `DROP` внутри чужой транзакции и в sqlite; `down()` пересоздаёт индекс ровно в исходном виде *(17.12)*
48. `2026_10_28_400001_make_stages_title_nullable` — `stages.title` необязателен: безымянный модуль — `NULL` и «Модуль N» в интерфейсе, а не английское «Stage N» *(17.14-S)*
49. `2026_10_30_100001_add_practice_pilot_at_to_learners_table` — `learners.practice_pilot_at` *(18.1, §2.17)*
50. `2026_10_30_100002_create_practice_items_tables` — `practice_items`, `practice_item_versions`, `practice_item_words` (одна миграция, три таблицы; без FK на версии из `practice_items`; partial-индекс `practice_item_versions_audio_pending_idx` — `CREATE INDEX … WHERE` для pgsql и sqlite; CHECK — только pgsql) *(18.1, §2.40–§2.42)*
51. `2026_10_30_100003_create_practice_sessions_tables` — `practice_sessions`, `practice_attempts` (unique `active_learner_id`; CHECK — только pgsql) *(18.1, §2.43–§2.44)*
52. `2026_10_30_100004_create_battles_tables` — `battles`, `battle_participants`, `battle_answers`; созданы вместе с практикой, чтобы баттл (18.6) стартовал на готовой схеме *(18.1, §2.45–§2.47)*
53. `2026_10_30_100010_add_scope_to_practice_item_versions_table` — `practice_item_versions.target_word_ids` (jsonb NOT NULL default `'[]'`), `lesson_id` (nullable FK → `lessons`, ON DELETE SET NULL), `level`; backfill всех существующих версий из их заданий (слова — из `practice_item_words` по возрастанию, урок и уровень — из `practice_items`; query builder, чанки по 500 заданий, переносимо для SQLite и PostgreSQL). На SQLite FK добавляется пересборкой таблицы, а пересборка пересоздаёт индексы без предиката — поэтому partial-индекс `practice_item_versions_audio_pending_idx` перед ней снимается и после неё ставится заново. `down()` снимает FK и три колонки *(18.9a, §2.41–§2.42)*
54. `2026_10_30_100011_add_lesson_index_to_practice_item_versions_table` — индекс `practice_item_versions (lesson_id)` (`practice_item_versions_lesson_id_index`): внешний ключ `lesson_id` с `ON DELETE SET NULL` не имел своего индекса, а PostgreSQL его для ссылающегося столбца не создаёт — удаление урока сканировало бы всю таблицу версий (она только растёт). `down()` снимает индекс *(18.11b, §2.41)*
55. `2026_11_02_100001_add_filament_list_indexes` — индексы под страницы списков Filament по `EXPLAIN` реальных запросов на 200 тыс. учеников (docs/20 F2, §4):
    b-tree `learners_first_name_id_idx (first_name, id)` и `exam_sessions_started_at_id_idx (started_at, id)` под сортировки по умолчанию (оба драйвера);
    на PostgreSQL — `CREATE EXTENSION IF NOT EXISTS pg_trgm` и GIN-триграммы под поиск `like '%…%'`: `learners_first_name_lower_trgm_idx`,
    `learners_last_name_lower_trgm_idx`, `learners_username_trgm_idx`, `words_word_lower_trgm_idx`, `words_translation_lower_trgm_idx` (§2.7, §2.17).
    Как 44: `CONCURRENTLY` вне транзакции мигратора (`$withinTransaction = false`), обычные инструкции внутри чужой транзакции и на sqlite, `DROP INDEX IF EXISTS`
    перед каждой сборкой. `down()` снимает индексы, расширение `pg_trgm` оставляет (общая инфраструктура — от неё могут зависеть другие индексы;
    снятие расширения — отдельное решение); на sqlite расширения и GIN нет — только b-tree *(W2-A)*
56. `2026_11_02_200001_add_deleted_learners_partial_index` — partial-индекс `learners_deleted_idx (id) WHERE deleted_at IS NOT NULL` под анти-джойн по удалённым ученикам виджетов дашборда (§2.17; docs/20 F5). Как 44 и 55: `CONCURRENTLY` вне транзакции мигратора, `DROP INDEX IF EXISTS` перед сборкой, рабочий `down()` *(W2-C)*
57. `2026_11_03_100001_add_title_uz_to_stages_and_lessons_tables` — `stages.title_uz`, `lessons.title_uz` (string(255) nullable, последняя колонка таблицы): название
    модуля / урока на узбекском рядом с русским `title` (§2.5–§2.6, выбор по локали — `DeckTitles`). Простой `ADD COLUMN` на обоих драйверах;
    `down()` снимает обе колонки (`DROP COLUMN`, на sqlite ≥ 3.35 — без пересборки таблицы). Проверяет `LocalizedTitlesTest` *(R3c)*
58. `2026_11_03_200001_add_payer_snapshot_to_payment_tables` — снимок плательщика `payer_telegram_user_id` (bigint nullable, индекс), `payer_name` (string(201) nullable),
    `payer_username` (string(100) nullable) в `payment_orders` и `payments` (§2.27, §2.29) — «кто платил» после окончательного удаления ученика (§8 п. 2).
    Backfill тем же файлом: коррелированным `UPDATE … SET … = (SELECT … FROM learners WHERE learners.id = subscriber_id)` по строкам `subscriber_type = 'learner'`
    (включая soft-deleted учеников) и из `organizations.name` по `organization`; оба драйвера. `down()` снимает индексы и колонки *(purge)*

59. `2026_11_05_100001_create_game_runs_tables` — `game_runs` (без FK на `class_caravans`), `game_run_attempts`; CHECK — только pgsql *(G2.1, §2.48–§2.49)*
60. `2026_11_05_100002_create_game_progress_tables` — `game_stop_progress`, `game_city_progress`, `game_word_misses` *(G2.1, §2.50–§2.52)*
61. `2026_11_05_100003_create_game_economy_tables` — `game_wallets`, `game_coin_ledger`, `game_items`, `game_inventory`, `game_profiles`, `game_ticket_ledger`, `game_booster_uses`; CHECK — только pgsql *(G2.1, §2.53–§2.59)*
62. `2026_11_05_100004_add_game_columns_to_learner_daily_stats_table` — `game_runs_count`, `game_points`, `game_held_at` (§2.22) *(G2.1)*
63. `2026_11_05_100005_create_class_caravans_tables` — `class_caravans`, `class_caravan_members`; FK `game_runs.class_caravan_id` (на SQLite — пересборкой таблицы) *(G2.1, §2.60–§2.61)*
64. `2026_11_06_100000_add_organization_index_to_class_caravans_table` — индекс `class_caravans (organization_id, starts_at)` для страницы «Караваны» в `/org` *(G2.9b)*
65. `2026_11_07_100000_add_refund_to_game_ticket_ledger_source_check` — PG CHECK `game_ticket_ledger.source` += `refund` (только pgsql; `down()` возвращает прежний список и требует отсутствия строк `refund`) *(G2.8b, §2.58)*
66. `2026_11_08_100000_add_started_at_index_to_game_runs_table` — индекс `game_runs (started_at, learner_id)` для `GameActivityStats` и фильтра дат `GameRunResource` *(G2.13)*
67. `2026_11_08_100001_let_unanswered_class_boss_runs_free_their_key` — PG CHECK `game_runs_class_boss_shape_check` допускает `class_boss_key IS NULL` у завершённого без ответа боя с боссом класса (только pgsql; `down()` даёт отданным ключам заглушку `freed:{id}` и возвращает прежний CHECK проверенным — настоящие ключи не восстановить) *(G2.13, §2.48)*
68. `2026_11_10_120000_add_telegram_verification_to_users_table` — `users.telegram_verified_at`, `telegram_username`, `telegram_name` *(аудит 2026-11-10 H1, §2.1)*
69. `2026_11_10_120001_create_telegram_link_tokens_table` — одноразовые deep-link-токены кабинета *(аудит 2026-11-10 H1 / P1, §2.32a)*
70. `2026_11_10_120002_add_invitation_columns_to_organization_members_table` — `organization_members.invited_at`, `invited_by_user_id` для статуса `invited` *(аудит 2026-11-10 M2, §2.32; снято миграцией 72)*
71. `2026_11_10_130000_create_organization_member_invitations_table` — `organization_member_invitations`; переносит `invited` / `declined` строки `organization_members` и снимает `invited_at`, `invited_by_user_id` (`down()` возвращает колонки и открытые приглашения с `learner_id`) *(ревью 2026-11-10 B1, §2.32b)*
72. `2026_11_10_130001_add_prompt_to_telegram_link_tokens_table` — `telegram_link_tokens.prompted_telegram_user_id` *(ревью W2, §2.32a)*
73. `2026_11_10_130002_add_telegram_superseded_at_to_users_table` — `users.telegram_superseded_at` *(ревью W1, §2.1)*
74. `2026_11_12_100001_add_training_reviews_learner_word_idx` — индекс `training_reviews (learner_id, word_id, id)` для `LeechInsight` (CONCURRENTLY на PostgreSQL) *(ревью, §2.10)*
75. `2026_11_16_100001_create_pro_trials_table` — книга пробного Pro *(2C.9, §2.33b)*
76. `2026_11_16_100002_create_referral_milestones_table` — вехи пригласившего *(2C.9, §2.33a)*
77. `2026_11_16_200001_create_league_month_tables` — `league_months`, `league_month_scores`, `league_month_candidates` *(месячный рейтинг, docs/13 §7.6, §2.62–2.64)*
78. `2026_11_16_200002_add_date_index_to_learner_daily_stats_table` — индекс `learner_daily_stats (date)` (CONCURRENTLY на PostgreSQL, `$withinTransaction = false`) *(§2.22, §2.63)*
79. `2026_11_17_100001_add_completed_at_to_training_sessions_table` — `training_sessions.completed_at`: раунд / урок пройден до конца без `/finish` *(docs/06 §13.2, §2.9)*
80. `2026_11_17_100002_add_word_repetitions_in_steps_idx` — partial `word_repetitions (learner_id) WHERE state IN ('new','learning','relearning')` для счётчика `pending` раунда (CONCURRENTLY на PostgreSQL, `$withinTransaction = false`) *(§2.7)*

81. `2026_11_18_100001_add_level_quiz_mode_to_exam_sessions` — режим `level_quiz`: partial unique `exam_sessions_one_open_quiz_per_learner`, PG CHECK `exam_sessions_mode_shape_check` расширен (DROP + ADD); `down()` удаляет quiz-сессии и возвращает прежний CHECK *(docs/13 §8.5, §2.11)*
82. `2026_11_18_100002_create_level_quiz_results_table` — `level_quiz_results` и partial unique «один зачётный на неделю» *(§2.65)*
82a. `2026_11_18_300001_add_hard_review_to_training_sessions` — `training_sessions.meta` jsonb и partial unique `training_sessions_one_open_hard_per_learner` (режим `hard_review`) *(docs/06 §14, §2.9)*
82b. `2026_11_18_300002_add_word_repetitions_hard_idx` — partial `word_repetitions (learner_id, next_review_at) WHERE is_hard = true OR lapses >= 1` для кандидатов раунда трудных слов (CONCURRENTLY на PostgreSQL, `$withinTransaction = false`, `down()` — `DROP INDEX`; на sqlite откатывается раньше миграции, снимающей `lapses`) *(§2.8)*

Очки за слова v2 (docs/32 S1–S2; откат и повтор — `WordScoreSchemaTest`):

83. `2026_11_25_300001_create_lexemes_table` — каталог лексем *(§2.66)*
84. `2026_11_25_300002_add_lexeme_id_to_words_table` — `words.lexeme_id` FK SET NULL (на sqlite — `ADD COLUMN … REFERENCES` на месте: пересборка таблицы теряла предикат `words_inactive_idx`; `down()` на sqlite пересобирает и возвращает partial-индекс) *(§2.7)*
85. `2026_11_25_300003_add_words_lexeme_id_index` — `words_lexeme_id_idx` (CONCURRENTLY на PostgreSQL, `$withinTransaction = false`) *(§2.7)*
86. `2026_11_25_300004_create_word_score_tables` — `learner_lexemes`, `learner_score_periods`, `learner_score_days`, `score_credits`, `learner_score_totals`, fillfactor и CHECK (PostgreSQL) *(§2.67–2.71)*
87. `2026_11_25_300005_add_scoring_columns_to_league_tables` — версии правил, категории и признаки ничьих в таблицах лиг *(§2.71, «Изменения таблиц лиг»)*
88. `2026_11_25_300006_add_category_standings_index_to_league_month_scores` — индекс таблицы месяца по категории (CONCURRENTLY на PostgreSQL) *(§2.63)*
89. `2026_11_25_300101_tune_score_credits_indexes` — только PostgreSQL: B-tree `score_credits (rating_day)` → BRIN, снят FK `score_credits.lexeme_id`, partial-индекс `voided_by_user_id`; `down()` возвращает форму 300004 *(§2.70, S4)*
90. `2026_11_26_100001_reindex_league_groups_seat_lookup` — `league_groups`: `(league_week_id, category, tier)` вместо `(league_week_id, tier, members_count)` и `(league_week_id, category, tier, members_count)`; `down()` возвращает оба *(§2.35, S8)*
91. `2026_11_26_100002_add_long_credits_index_to_score_credits` — partial `score_credits_long_idx` (CONCURRENTLY на PostgreSQL) *(§2.70, S9)*
92b. `2026_12_01_200001_add_practice_scoring_columns` — колонки практики в `learner_score_days`, `score_credits` (`raw_points`, NULL-able слово/лексема, источники и виды), `learner_lexemes.confirmed_source`, `practice_sessions.rating_earned / rating_week / rating_month`, partial unique практики; `down()` сворачивает журнал *(docs/44 §3.1)*
92. `2026_11_26_100003_replace_score_credits_rating_day_brin` — только PostgreSQL: BRIN `score_credits (rating_day)` → B-tree (CONCURRENTLY); `down()` возвращает BRIN *(§2.70, S16)*
92a. `2026_11_27_200001_add_region_code_to_score_tables` — `region_code` в `learner_score_periods`, `league_month_scores`, `learner_score_totals` (nullable, без перезаписи таблиц) *(§2.63, §2.68, §2.71; docs/35 R6)*
92b. `2026_11_27_200002_add_region_standings_index_to_league_month_scores` — partial `league_month_scores_region_standings_idx` (CONCURRENTLY на PostgreSQL) *(§2.63)*
92c. `2026_11_27_200003_add_region_standings_index_to_learner_score_totals` — partial `learner_score_totals_region_standings_idx` (CONCURRENTLY на PostgreSQL) *(§2.71)*

Опросы в боте (docs/35 O2; откат и повтор — `PollSchemaTest`):

93. `2026_11_27_100001_create_polls_table` — `polls`, partial `polls_close_due_idx`, CHECK (PostgreSQL) *(§2.72)*
94. `2026_11_27_100002_create_poll_options_table` — `poll_options` *(§2.73)*
95. `2026_11_27_100003_create_poll_deliveries_table` — `poll_deliveries`, partial `poll_deliveries_unsent_idx`, CHECK (PostgreSQL) *(§2.74)*
96. `2026_11_27_100004_create_poll_votes_table` — `poll_votes` *(§2.75)*
97. `2026_11_27_100005_add_broadcast_columns_to_polls_tables` — `poll_deliveries.claimed_at`, `polls.recipient_count` (O3) *(§2.72, §2.74)*
98. `2026_11_28_100001_create_cups_tables` — `cups`, `cup_participants`, `cup_days`, `cup_day_scores`, `cup_messages`, частичные индексы планировщика, CHECK и fillfactor (PostgreSQL) *(§2.76–§2.80)*
99. `2026_11_28_100002_create_cup_rounds_tables` — `cup_round_attempts`, `cup_round_answers` *(§2.81–§2.82)*
100. `2026_11_29_100001_create_cup_duels_tables` — `cup_duels`, `cup_duel_slots`, `battles.cup_duel_id` / `limit_exempt`, частичные индексы, CHECK (PostgreSQL); `down()` сначала обнуляет `battles.cup_duel_id` *(§2.83–§2.84)*. Вне транзакции мигратора (`$withinTransaction = false`): таблицы — в своей транзакции; на `battles` (PostgreSQL) колонки без перезаписи, FK `NOT VALID` + отдельный `VALIDATE CONSTRAINT`, частичный unique `CONCURRENTLY`; SQLite — как раньше
101. `2026_11_30_100001_add_battle_voided_to_cup_duel_end_reasons` — CHECK причин `cup_duels` с `battle_voided` (PostgreSQL; `NOT VALID` + `VALIDATE`); `down()` переводит `battle_voided` в `battle_gone` *(§2.83)*
102. `2026_12_01_100001_unlink_deck_words_from_lexemes` — только данные: `words.lexeme_id = NULL` у слов колод учеников (docs/32 §12.12), пачками по 1 000 `words.id`, вне транзакции мигратора, перезапускаемая; `down()` связывает их обратно с существующими лексемами по написанию *(§2.66)*
103. `2026_12_01_100002_add_withdrawn_at_to_cup_participants` — `cup_participants.withdrawn_at` (без перезаписи таблицы) и CHECK `withdrawn_at IS NULL OR status = 'left'` (PostgreSQL, `NOT VALID` + отдельный `VALIDATE`; вне транзакции мигратора, `IF NOT EXISTS` — перезапускаемая); `down()` снимает CHECK и колонку *(§2.77)*
104. `2026_12_02_100001_add_profile_fields_to_learners_table` — `learners.display_name`, `age_range`, `goals` (без индексов); `down()` снимает три колонки *(docs/40 §2.1, §2.17)*
105. `2026_12_02_100002_add_streak_lost_to_learners_table` — `learners.streak_lost_days`, `streak_lost_on` (без индексов); `down()` снимает обе *(docs/40 §2.5, §2.17)*
106. `2026_11_30_100001_create_broadcasts_table` — `broadcasts`, CHECK `status` / `kind` / `to_learners OR to_groups` (PostgreSQL); `down()` удаляет таблицу *(§2.85)*
107. `2026_11_30_100002_create_broadcast_deliveries_table` — `broadcast_deliveries`, два unique, индексы FK, partial `broadcast_deliveries_unsent_idx`, CHECK `status` и получателя (PostgreSQL); `down()` удаляет таблицу *(§2.86)*

Миграции игры (59–63) — forward-миграции с рабочим `down()` (обратный порядок таблиц; `down()` 63 сначала снимает FK `game_runs.class_caravan_id`); откат проверяет `DatabaseSchemaTest`.

Миграции практики (49–54) — отдельные **forward**-миграции с рабочим `down()` (он удаляет таблицы в обратном порядке зависимостей; индексы и CHECK уходят вместе с таблицами; `down()` 49 снимает колонку, `down()` 53 — FK и три колонки, `down()` 54 — индекс); откат всех проверяет `DatabaseSchemaTest`, backfill и откат 53 — `PracticeVersionScopeMigrationTest`. Цикл `practice_items` ↔ `practice_item_versions` разорван сознательно (версии ссылаются на задание FK, обратные ссылки `current_version_id` / `published_version_id` — без FK).

Индексные миграции (`add_performance_indexes`, `add_open_session_unique_indexes`) и `create_exam_*`, `create_notifications_log_table`,
`create_product_events_table` переведены на `learner_id` на месте; `add_open_session_unique_indexes` дополнительно создаёт
partial unique `training_sessions_one_open_daily_per_learner` / `..._lesson_per_learner` и (PostgreSQL) CHECK
`training_sessions_mode_shape_check`.

Правило: до первого прод-релиза история миграций правится на месте (все среды — `php artisan migrate:fresh --seed`);
с первого прод-релиза — только forward-миграции.

## 4. Сидеры (для локальной разработки)

- `DemoAdminSeeder` — создаёт админа `admin@local` / `password`.
- `DemoTeacherSeeder` — создаёт учителя.
- `DemoContentSeeder` — платформенный курс `default` (slug из `config('content.default_course_slug')`, `published`, `public`) и в нём 2 stages × 3 lessons × 20 words (из JSON-fixture). Запускается до `DemoGroupSeeder`.
- `DemoGroupSeeder` — тестовая группа со статусом `active` и `course_id` = курс `default`.
- `DemoLearnersSeeder` — 5 learner'ов (`onboarding_state = 'done'`) с активным членством в демо-группе; первый также состоит во второй демо-группе (`Demo English Class B`, создаётся здесь): `learners = 5`, `group_members = 6`.
- `DemoRepetitionsSeeder` — разбрасывает состояния SM-2 по learner'ам демо-группы так, чтобы у некоторых слов `next_review_at <= now()`.
- `DemoActivitySeeder` — историю тренировок и экзаменов демо-группы (виджеты дашборда).

## 5. Ключевые запросы (примеры)

### 5.1 Слова, которые пора повторить learner'у
```sql
SELECT wr.*, w.word, w.translation, w.example
FROM word_repetitions wr
JOIN words w ON w.id = wr.word_id
WHERE wr.learner_id = :learner_id
  AND wr.next_review_at <= NOW()
ORDER BY wr.is_hard DESC, wr.next_review_at ASC, wr.id ASC   -- порядок индекса word_repetitions_next_card_idx
LIMIT 30;
```

### 5.2 Топ-20 «трудных слов» по группе
```sql
SELECT w.id, w.word, w.translation,
       COUNT(*) AS attempts,
       SUM(CASE WHEN tr.quality < 3 THEN 1 ELSE 0 END)::float / COUNT(*) AS hard_ratio
FROM training_reviews tr
JOIN words w ON w.id = tr.word_id
JOIN training_sessions ts ON ts.id = tr.training_session_id
WHERE ts.telegram_group_id = :group_id
  AND ts.mode = 'group_lesson'
  AND tr.created_at >= NOW() - INTERVAL '30 days'
GROUP BY w.id, w.word, w.translation
HAVING COUNT(*) >= 10
ORDER BY hard_ratio DESC
LIMIT 20;
```

### 5.3 Лидерборд экзамена
```sql
SELECT l.first_name, l.username, er.total_score, er.correct_count, er.rank
FROM exam_results er
JOIN learners l ON l.id = er.learner_id
WHERE er.exam_session_id = :session_id
ORDER BY er.rank ASC;
```

## 6. Партиционирование (на будущее)

Когда `training_reviews` или `exam_answers` перерастут 10M строк — партиционировать по `created_at` (месячные партиции Postgres). В MVP не нужно.

Для ожидаемой нагрузки около 300 учеников в день достаточно:
- держать hot path индексы выше;
- не считать лидерборд на каждый запрос — использовать `exam_results` и Redis cache;
- не считать количество слов урока через `COUNT(*)` каждый старт TWA — использовать Redis cache с инвалидизацией после импорта;
- выполнять Telegram webhook и рассылки через Redis queue.

## 7. Бэкап-стратегия

- Ежедневно `pg_dump --format=custom` в S3-совместимое хранилище.
- Ретеншн: 14 дней + 4 еженедельных.
- Раз в месяц — тест restore в staging.

## 8. Важные правила

1. **Никогда не удаляем `words`** — только soft-deactivate (`words.is_active`). Иначе сломается история `word_repetitions`.
2. **Удаление learner'а** — в два шага (решение владельца 03.11.2026; docs/07 §10).
   **Шаг 1, мягкое:** `learners.deleted_at` (ставит `LearnerDeletionService`: кнопка «Удалить аккаунт» в настройках Mini App (`POST /me/delete`), команда `/delete_account` и кнопка в `/settings` бота — с подтверждением, и действие «Удалить аккаунт» админа в карточке ученика; аудит `learner.deleted {by: self|admin}`; автопродление Stars снимается сразу, оплаченный период и платежи не трогаются). Пока строка soft-deleted, ничего не удаляется: `telegram_user_id` закреплён за ней, собственный `/start` / `/auth` того же Telegram-пользователя её восстанавливает (`LearnerRegistrar`, условным `UPDATE … WHERE deleted_at IS NOT NULL`), пассивные события группы — нет. При таком возвращении `AccountRestoreNotice::markPending` кладёт в `learners.meta` ключ `restored_notice_at` (ISO-время; другие ключи `meta` не затираются) и пишет аудит `learner.restored {by: self}` (без PII); ключ живёт, пока ученику не показали «Аккаунт восстановлен» (бот `/start` или Mini App (`/auth`), кто первый — тот снимает ключ под `lockForUpdate`). Новый ученик и «строку уже стёрла очистка → новая строка» ключа не получают.
   **Шаг 2, окончательное:** через `config('learners.purge.after_days')` (30, `LEARNERS_PURGE_AFTER_DAYS`) дней после `deleted_at` команда `learners:purge-deleted` (ежедневно 03:30, `LearnerPurgeService`) удаляет строку `learners`. Один ученик — одна транзакция: `SELECT … FOR UPDATE` с повторной проверкой `deleted_at <= cutoff` (восстановление, успевшее между выборкой и блокировкой, оставляет строку), затем `DELETE`. Пачками (`learners.purge.batch`), не больше `learners.purge.max_per_run` за запуск, под `Cache::lock('learners:purge')`; повторный или параллельный запуск ничего не меняет.
   *Уходит каскадом (`ON DELETE CASCADE`):* `group_members`, `organization_members` (место центра освобождается), `word_repetitions`, `training_reviews`, личные `training_sessions`, личные `exam_sessions` (`personal_mock`) со своими ответами и результатами, `exam_question_attempts`, `notifications_log`, `learner_daily_stats`, `achievements`, `assignment_results`, `offers`, `promo_redemptions` (счётчик `promo_codes.redemptions_count` не уменьшается), `referrals` (как пригласивший и как приглашённый; уже выданные награды не отзываются), `friendships`, `challenges`, `battles` с `battle_participants` / `battle_answers` (и из истории соперника — docs/07 §10), `league_members`, `practice_sessions` / `practice_attempts`.
   *Обнуляется (`ON DELETE SET NULL`):* `exam_answers.learner_id`, `exam_results.learner_id` (статистика группового экзамена остаётся, анонимно), `product_events.learner_id`, `learners.referrer_learner_id` у приглашённых, `challenges.winner_learner_id`, `battles.winner_learner_id`.
   *Остаётся целиком (без FK на `learners`):* `payment_orders`, `payments`, `provider_transactions`, `subscriptions` — платёжные записи с `subscriber_id` старого ученика и снимком плательщика (`payer_*`, §2.27, §2.29): «кто и когда платил» видно и в админке, и для возврата Stars. Живые подписки ученика перед удалением сервис завершает (`SubscriptionService::endNow`, reason `learner_purged`), у Stars — пробует снять автопродление (`cancelAutoRenew`, best-effort: отказ Telegram пишется в лог, удаление не останавливает; пришедшее позже продление ляжет `failed`-строкой `subscriber_missing` со снимком плательщика с заказа — его возвращают из админки). `audit_logs` (без FK) хранят строку `learner.purged` (`entity_id` = старый id, `meta.deleted_at`).
   *После удаления:* `EntitlementResolver::forget`, `OrgOverviewService::forget` по организациям ученика, сброс `league:standings` его групп (docs/19 §3 п. 5). Повторный `/start` того же Telegram-пользователя создаёт **нового** ученика с новым `id`: прогресс, подписки, друзья и рефералы не наследуются; старые платежи остаются на старом `subscriber_id` и находятся по `payer_telegram_user_id`.
   **Известное окно:** `/start`, пришедший в ту же секунду, что и удаление, может восстановить уже удаляемую строку только до её блокировки; после — условный `UPDATE` регистратора не находит строки, и он создаёт нового ученика в том же запросе.
2a. **Выход из группы** не удаляет ничего: `group_members.status` становится `left` / `removed`, прогресс остаётся у learner'а.
3. **FK всегда с `onDelete` явно**. Не полагайся на дефолты.
4. **Всегда транзакция** для: импорта JSON, закрытия экзамена, подсчёта лидерборда.
