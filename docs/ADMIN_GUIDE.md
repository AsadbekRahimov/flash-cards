# Muhrla — Administrator Guide

This guide covers everything the administrator needs to set up and maintain Muhrla (formerly LexiFlow Pro).

---

## Admin Panel Access

URL: `https://yourdomain.com/admin`

Default credentials (change immediately after first login):
- **Email:** `admin@local`
- **Password:** set during seeding (see DevOps guide)

### 2FA Setup (required for admin accounts)
1. Log in to `/admin`.
2. You are redirected to `/2fa/setup`.
3. Scan the QR code with any TOTP app (Google Authenticator, Authy, etc.).
4. Enter the 6-digit code to confirm.
5. Save your **8 recovery codes** — they are shown only once. Store them securely.

On subsequent logins you will be asked for a 6-digit TOTP code. If you lose your phone, enter a recovery code (each code is single-use).

### Panel language
The panel is in Russian (all captions are in `lang/ru/admin.php`). This guide names menu items and buttons in English and
gives the Russian caption in brackets, for example **Content → Stages** (Контент → Модули). Terms: Course = Курс,
Stage = Модуль, Lesson = Урок, Word = Слово, Learner = Ученик, User (staff) = Сотрудник (roles: admin = Администратор,
teacher = Учитель), Telegram group = Telegram-группа, Exam session = Экзамен, Organization = Учебный центр,
Subscription = Подписка, Payment = Платёж, Payment order = Заказ, Provider transaction = Транзакция провайдера,
Promo code = Промокод. Navigation groups: Content = Контент, Learning = Обучение, Administration = Администрирование,
Billing = Оплата. Dates are shown as `28.10.2026` and `28.10.2026 09:27`. The reason an action was refused (publishing a
course, a refund, a discount annulment, adding a learner, linking a group, a lesson import...) is worded in Russian too
(`admin.<screen>.errors.*` in `lang/ru/admin.php`); an error nobody has worded yet reads as one generic sentence, with the
details in the log.

---

## User Management

Navigate to **Users** (Сотрудники) in the left sidebar.

### Create a teacher account
1. Click **New User** (Создать сотрудника).
2. Fill in name, email, password, `telegram_user_id` (the teacher's Telegram numeric ID).
3. Set **Active** (Активен) = true.
4. Assign the role **teacher**.
5. Save.

> The teacher's `telegram_user_id` must be correct — this is what links their Telegram identity to the platform.

> **A Telegram ID typed here is not verified.** It still lets the bot recognise the teacher in groups, but it proves nothing about
> who owns the account, so the person cannot link a group to a center with it. The user confirms the account themselves with the
> **Connect Telegram** (Подключить Telegram) button in their `/org` profile: they open the one-time link in Telegram and press
> Start, the bot writes the ID of the account that opened it and marks it verified. The **Telegram verified** column of the user
> list shows which accounts did that. Clearing or changing the ID here makes the account unverified again. A typed ID never
> switches a learner's bot off: if a learner uses that Telegram, the bot keeps treating them as a learner (the teacher's group
> commands still work for the typed ID). When the real owner of the Telegram confirms it through the bot, the typed ID is taken
> from this user (audit `user.telegram_superseded`; their profile says "Telegram отключён: аккаунт подтвердил другой
> пользователь"). Only a verified Telegram gets the subscription-renewal DM; an unverified owner gets the e-mail only.

### Assign a teacher to a group
1. Open the teacher's user record.
2. In the **Teacher Groups** relation tab, add the relevant groups.

### Deactivate a user
Set **Active** (Активен) = false. The user cannot log into the admin panel and the bot ignores their commands.

---

## Telegram Group Management

Navigate to **Telegram Groups** (Telegram-группы).

New groups appear here automatically with status `pending` when the bot is added to them.

| Status | Meaning |
|---|---|
| `pending` | Bot joined the group but admin hasn't approved it yet |
| `active` | Fully operational — teachers can run sessions |
| `disabled` | Group is deactivated; bot ignores all commands |

### Activate a group
1. Open the group record.
2. Set **Status** (Статус) = `active` (Активна).
3. Link at least one teacher via the **Teacher Groups** tab.
4. Save.

### Groups linked by a center
A center's owner links a group from `/org` (Groups → Link group): the bot must be added to the group (or already be there) and the
owner must be an administrator of it and have a verified Telegram account. A group linked this way by a center **with a live
subscription is activated at once** — no step in `/admin`. The switch is `ORGANIZATIONS_AUTO_ACTIVATE_LINKED_GROUPS` (default
`true`; `false` returns to manual activation: such groups stay `pending` until you activate them). A group of a center without a
live subscription stays `pending`; when the owner unlinks a group that was activated this way it goes back to `pending`.
The chat only ever gets one neutral refusal when linking fails; the reason (not an administrator, unverified account, expired
link…) is shown to the owner in the link window as «Последняя попытка привязки».

### Set the course of a group
Open the group record and pick **Course** (empty = the `default` course). The teacher commands
`/start_training <stage> <lesson>` and `/start_exam <stage> <lesson>`, and the lesson picker of
`/start_training`, look for the stage number **inside this course** only: two courses may both have
«Модуль 1 / Урок 1». Only admins can change the course of a group.

### Set the bot language of a group
The bot writes to the group (command replies, lesson buttons, exam leaderboard) in Russian by default.
To switch a group to Uzbek (Latin), open the group record, set **Bot language** (Язык бота) = `O'zbekcha` and save
(**Default** (По умолчанию) = Russian). The choice is stored in the group's `meta.locale` and survives the bot being
removed and re-added. Personal messages (e.g. review reminders) follow each learner's interface language
(`learners.interface_locale`; for a new learner it starts from the Telegram language: `uz*` → Uzbek, anything else → Russian).
The Web App follows the learner's Telegram language.

Reminder cadence (owner decision 2026-11-16): at most one personal reminder per local day. After 3 idle days it says "N days without lessons"; after 7 idle days it is sent only on days 10, 14, 21, 30, 45 and 60; after 60 idle days the bot stays silent. A learner who never started gets a "start" reminder (or "choose a course" when they have no active course). Thresholds: `REMINDERS_WINBACK_FROM_DAYS`, `REMINDERS_DAILY_UNTIL_DAYS`, `REMINDERS_SPARSE_DAYS`, `REMINDERS_STOP_AFTER_DAYS`; see docs/12 §7.5. Since 2026-11-17 the reminder of a learner who has words of their own is a question with four answer buttons in the chat (switch off with `REMINDERS_QUIZ_ENABLED=false`); the answer is not a repetition and counts neither for the streak nor for the league.
The group language also decides the language of **exam questions** (answers and distractors) and of the
translations on cards in a group training session; personal sessions use the learner's own language.

---

## Content Management

Navigate to **Content → Courses / Stages / Lessons / Words** (Контент → Курсы / Модули / Уроки / Слова).

Content hierarchy: **Course → Module (stage) → Lesson → Word**. Stage numbers are unique *within a course*.
The platform course `default` (created by the seeder or by the first import) receives everything that does
not name a course.

A module's **title is optional**. A module without one (the field is left empty) is shown to learners as
**«Модуль N»** (in Uzbek **«N-modul»**) in their own language, and in the admin tables as «Модуль N» too; give it a
title only when it is worth reading in one language for everybody (a learner who reads Uzbek sees a Russian title as it is).

### Courses (admins only)
**Content → Courses** (Контент → Курсы) lists the catalog. A course has a unique `slug` (Latin lowercase, digits, dashes;
it cannot be changed after creation), a **title in every language** (RU and UZ are both required),
an optional description, level (A1–C2), goal (General / School / IELTS / SAT), visibility
(`public` — in the catalog, `unlisted` — by link or group, `private`) and a position in the catalog.
The ready course packs (`english-a1-a2`, `english-b1`, `english-b2`, `english-c1`, `english-c2`; 1 000 words each) are
loaded with `php artisan content:import-course <folder> --create` and arrive as drafts (see `docs/CONTENT_C1_C2.md`).
The **Modules (stages)** table (Модули курса) on the course page adds and edits the modules of the course; lessons and
words are edited on the stage / lesson screens.

**Status.** The status is never typed into the form — it moves with the buttons on the course page (and in the
list), each move is written to the audit log (`course.status_changed`):

| From | Button | To |
|---|---|---|
| `draft` | Send to review (Отправить на проверку) | `review` |
| `review` | Publish (Опубликовать) / Back to draft (Вернуть в черновик) | `published` / `draft` |
| `published` | Archive (Архивировать) | `archived` |
| `archived` | Back to draft (Вернуть в черновик) | `draft` |

The `default` course cannot be archived (it serves every group that has no course of its own). Archived courses are not
offered in the group **Course** select.

**Publishing is checked.** A course is published only when (1) its title exists in every language, (2) it has
at least one lesson with active words, and (3) **at least 95% of its active words have a translation in every
language (RU and UZ; a blank text is no translation, and the word's main Translation field counts as the RU text)**; otherwise a red message in Russian says what is missing (e.g. *«Переводы (RU, UZ) есть только
для 18 из 20 слов (90%), а нужно не меньше 95%.»*). The threshold is `CONTENT_PUBLISH_TRANSLATION_THRESHOLD`
(default `0.95`). The check applies to **new publications only**: a course that is already published is never
re-checked, and old content without an Uzbek translation is shown in Uzbek-language sessions with the Russian
text and a small note *"No translation in your language yet — Russian shown"*.

### Translations
Every word has a Russian text (the **Translation** field, also stored as the `ru` translation) and optional
translations into other interface languages. To edit them: **Content → Words** (Контент → Слова; or the **Translations** (Переводы) button
next to a word on the lesson screen) → open the word → **Translations** table:
- **Create** (Добавить перевод) adds a language (one row per language and word); **Edit** changes the text. A changed text becomes
  a `manual` translation and loses its *Reviewed* mark; **Mark reviewed** (Отметить проверенным) is for the native-speaker check.
- Editing the `ru` row also updates the word's main Translation, and editing the main Translation on the
  lesson screen updates the `ru` row, so the two never differ.
- Cards and exams use the translation of the session language and fall back to Russian (see Courses above).
Words are never deleted. The **Active** flag on the word screen hides a word: an inactive word is not counted in the
course word counter or the publishing check, is not asked in exams and is not used as a wrong answer option. Switching
the flag (or adding a word on the lesson screen) refreshes the lesson cache and the course counter at once.
Exam wrong options come from the same lesson / stage first, then other stages of the same course, and only when the
course has too few words from published, non-private courses — never from draft, review, archived or private courses.

### Importing a lesson via JSON (recommended)
**Admins only.** In this phase content belongs to the platform: the **Import Lesson** (Импорт урока) page is hidden from
teachers (direct link → *403*), and the importer itself refuses any user who is not an active admin
(nothing is written). Seeders and artisan commands run without a user and are allowed only in the console.
1. Go to **Import Lesson** (Импорт урока) in the left sidebar.
2. Click **Download sample** (Скачать пример) to get the JSON template.
3. Prepare your JSON file following the rich admin schema:
```json
{
  "course": "english-a1",
  "stage": {"number": 1, "title": "Beginner", "description": "Optional"},
  "lesson": {"number": 1, "title": "Greetings"},
  "words": [
    {
      "word": "hello",
      "translations": {"ru": "привет", "uz": "salom"},
      "example": "Hello, how are you?",
      "example_translations": {"uz": "Salom, qalaysiz?"},
      "part_of_speech": "interjection",
      "transcription": "həˈloʊ"
    }
  ]
}
```
- `course` (optional): the **slug of an existing course** (create it under Courses first). Without it the lesson
  goes into the `default` course. An unknown slug rejects the whole file.
- `translations` (optional): `ru` / `uz` texts. The Russian text may also be given as `translation` (the old
  field; if both are present they must be equal). Russian is always required. `example_translations` is optional.
- `stage.title` (optional): the name of the module. A file without it (or with a blank one) creates a module with
  **no name**, which learners see as «Модуль N» / «N-modul», and never changes the name an existing module already has.

The old files keep working unchanged — without `course` and `translations`:
```json
{
  "stage": {"number": 1},
  "lesson": {"number": 1},
  "words": [{"word": "hello", "translation": "привет"}]
}
```
The original PRD schema is also supported for compatibility (`course` may be added to it too):
```json
{
  "stage": 1,
  "lesson": 1,
  "vocabulary": [
    {
      "word": "hello",
      "translation": "привет",
      "part_of_speech": "interjection",
      "transcription": "həˈloʊ",
      "example": "Hello, how are you?"
    }
  ]
}
```
4. Upload the file and click **Import** (Импортировать).
5. Review the report: `added / updated / skipped / translations new+updated / errors`.

### Import rules
- Max file size: 2 MB.
- Max 500 words per file.
- Allowed `part_of_speech`: `noun`, `verb`, `adjective`, `adverb`, `pronoun`, `preposition`, `conjunction`, `interjection`.
- Allowed translation languages: those enabled for the platform (now `ru`, `uz`).
- Duplicate words within the same lesson are rejected.
- Importing again with the same course/stage/lesson numbers **updates** existing words (upsert); an identical
  file changes nothing (all words are *skipped*). A changed translation overwrites the stored one — including a
  manual edit — and removes its *Reviewed* mark, so re-importing a corrected pack sends the changed texts back to review.
- If any validation error occurs, **nothing is written** (atomic transaction).
- The course's word counter is refreshed after every import.

### Word audio (pre-generation)
Cards play a pre-generated mp3 when the word has one; otherwise the app uses the phone's own voice (Web Speech), and stays silent without it — nothing is synthesized at the moment a learner opens a card. **New words are voiced by themselves** once voicing is switched on (`TTS_DRIVER=deepgram`, set up by the developer, `docs/37_DEEPGRAM_TTS_SETUP_RU.md`; Google — `docs/27_GOOGLE_TTS_SETUP_RU.md` — is the alternative): a word added in the admin panel, the new and changed words of a lesson import and an edit of a word's English text each queue a voice-over in the background (usually ready within a minute or so; until then the card uses the phone voice). Every night at 02:30 UTC a check queues whatever is still missing. Inactive words are skipped; the learners' own decks are never voiced by the paid service (they keep the phone voice). `php artisan audio:pregenerate <course-slug>` (or `--all`) is still there for a whole course — after a change of the voice, or if something was lost; it only queues the words without current audio (`--force` redoes all).

**Example sentences are voiced too** — only the main example of a word (the field *Example* of the word form); the additional examples of a word (its examples tab, shown in turn after the card graduates) stay silent. A new word, an import and an edit of the main example in the word form or the lesson's word list queue the example's voice-over like the word's (an edit of the blanks only keeps the file); the nightly check picks up the missing ones as well. In the Mini App the speaker button next to the example appears **only when its file is ready** — the phone voice never reads an example, so until the job runs there is simply no button. `audio:pregenerate` queues the words and the examples; `--only=words` or `--only=examples` limits it to one kind (e.g. `php artisan audio:pregenerate --all --only=examples` right after the examples release, instead of waiting for the nightly check: up to 2 000 jobs a night, words and examples together).

**Check the coverage before publishing.** `php artisan audio:coverage <course-slug>` prints, per module and in total, how many active words have audio recorded (read-only, nothing is queued). Add `--verify` to also check the files on the disk: it lists the words whose file is missing, empty or belongs to an old text (`--limit=N`, default 20; fix them with `audio:pregenerate`). `--min=95` makes the command end with a non-zero exit code below 95% (checked on the files with `--verify`), so a publish script can stop on it. A second line, `Examples: N of M voiced (X%)`, reports the examples (M — the active words with an example that can be voiced); it is for information only and does not count towards `--min`, which looks at the words alone. Since the jobs run in the background, run the check after the queue is done.

### Manual word editing
Open any Stage → Lesson → click on a word to edit its translation, example, or transcription. The word screen also has:
- **Путают с** (confusable words) — English words of the *same course* this word is mixed up with (up to 10; Enter adds a tag).
  A word that is not in the course is refused. Marked words are not introduced to a learner on the same day, and a hard word is
  shown with its pair.
- the **Переводы** table: one row per language with its **Крючок памяти** (memory hook, see below);
- the **Примеры** table: additional example sentences (text, ru / uz translation); the order is set by drag and drop. At most 10.

### Content for the learning method (docs/06 §12)
Three optional keys of a word in the import file feed the method. A key that is **absent** leaves the stored value alone; a key
that is **present** replaces it (an empty value removes it).
```json
{
  "word": "mother",
  "translations": {"ru": "мать", "uz": "ona"},
  "example": "My mother cooks dinner.",
  "hooks": {"ru": "«мазер» — мама зовёт: «мазер, мазер»", "uz": "«mazer» — ona so'zining ohangi"},
  "examples": [
    {"text": "She is a good mother.", "translations": {"ru": "Она хорошая мать.", "uz": "U yaxshi ona."}},
    {"text": "Mother is at home.", "translations": {"ru": "Мама дома."}}
  ],
  "confusable_with": ["father", "brother"]
}
```
- `hooks` — a short memory hook per language (`ru`, `uz`), up to 500 characters: a sound association, a familiar word, a split
  into parts. **No fallback between languages**: a Russian sound association means nothing to an Uzbek reader, so write it for
  each language separately. The language must have a translation. It is shown on a new word, after a mistake and on a hard word.
  Also editable in **Words → Translations → Крючок памяти**.
- `examples` — ADDITIONAL examples (up to 10); `example` stays the first one. Until a word is learned the learner sees only `example`;
  after that the sentences rotate, one per repetition, and a gap-fill exercise is cut from a sentence the learner did not just read.
  The list replaces the stored ones; `[]` deletes them. Each sentence should contain the word itself (otherwise gap-fill falls
  back to typing the word).
- `confusable_with` — up to 10 English words of the same course that are easy to mix up with this one (matched by text, case
  does not matter). Mark pairs in both directions or one — either is enough to keep them apart on one day.
Rules: `hooks` ≤ 500 characters per language, example text ≤ 2000, translations only in the supported languages (`ru`, `uz`).
Edits made in the panel and by import end in the same fields; both refresh the caches.

### Learning method settings (`LEARNING_*`)
Set in `.env` (defaults in `.env.example`, details in `docs/06_SPACED_REPETITION.md` §12). A change needs a config reload.

| Variable | Default | What it does |
|---|---|---|
| `LEARNING_LADDER_ENABLED` | `true` | The ladder of exercises by the maturity of a card; `false` brings back the old rotation |
| `LEARNING_LADDER_CHOICE_FROM_REPETITIONS` | `3` | Passes after which a card gets four-option exercises instead of self-grading |
| `LEARNING_LADDER_TYPED_FROM_INTERVAL_DAYS` | `21` | Interval (days) from which a word is typed / put into a sentence |
| `LEARNING_LADDER_TYPED_IN_FREE` | `false` | `true` opens typed exercises to Free learners (otherwise they stay a Pro feature) |
| `LEARNING_ACCEPT_LEGACY_CHOICE_QUALITY` | `true` | Accept a self-grade from an old Mini App on a four-option card (reduced to right/wrong); set `false` once the new Mini App is out |
| `LEARNING_LEECH_THRESHOLD` | `4` | Failures after which a word is "hard" (chip, hook, pair; the teacher's «Трудные слова» page). `0` — off |
| `LEARNING_HOOKS_ENABLED` | `true` | Show memory hooks and the learner's own note |
| `LEARNING_EXAMPLES_ROTATE` | `true` | Rotate additional examples after a word is learned |
| `LEARNING_CONFUSABLES_ENABLED` | `true` | Do not introduce confusable words on the same day |
| `LEARNING_CONFUSABLES_WINDOW_HOURS` | `20` | The length of that "same day" |
| `LEARNING_PRETEST_ENABLED` | `false` | Before the first show of a new word: "do you know it?" with four meanings |
| `LEARNING_SESSION_TTL_HOURS` / `LEARNING_GROUP_SESSION_TTL_HOURS` | `12` / `24` | When a personal / a group session expires |

`FSRS_DESIRED_RETENTION` (`0.9`) is the target retention of FSRS learners; a learner can pick a calmer or more intense mode in the
Mini App settings. `FSRS_ROLLOUT_PERCENT` is not touched by the method.

---

## Practice tasks (docs/16)

Navigate to **Practice → Practice tasks / Import tasks** (Практика → Задания практики / Импорт заданий). **Admins only**: a teacher
gets *403*, and the cabinet of a center has no such screen. The practice itself is off until `PRACTICE_ACCESS` in `.env` says
otherwise: `off` (default, nobody), `pilot` (only the learners put into the pilot, see *Learners* below) or `all`.

### Switching the practice on

Four learner-facing modes (*Найди пары*, *Подбери сочетание*, *Собери предложение*, *Слушай и пиши*) are switched by `.env` (read from `config/practice.php`);
after a change run `php artisan config:cache` and restart the queue workers (`docs/DEVOPS_GUIDE.md` §14).

| Variable | Values | What it does |
|---|---|---|
| `PRACTICE_ACCESS` | `off` (default) · `pilot` · `all` | Who may practise. `off` — nobody: the entries disappear from the TWA and every practice endpoint answers 403. `pilot` — only the learners with the pilot mark (below). `all` — everybody. Anything else (a typo) counts as `off`: a mistake in `.env` never opens the practice to everybody |
| `PRACTICE_PLAN` | `all` (default) · `pro` | `pro` — the practice is a Pro feature: a Free learner still sees the entries, with a **Pro** chip, and is shown the paywall instead of the hub (the server answers 403 `practice_pro_required`). Applies on top of `PRACTICE_ACCESS` |
| `PRACTICE_MODE_PAIRS` · `_COLLOCATION` · `_SENTENCE` · `_DICTATION` · `_PAIRS_TIMED` · `_WORD_FORM` · `_ERROR_HUNT` | `true` (default) · `false` | Switches one mode off. The hub shows it as «Выключено» and **no new session** of that mode can be opened; sessions already started are played to the end |
| `PRACTICE_BATTLE` | `true` (default) · `false` | The switch of the 1-on-1 battle (see *Battle 1-on-1* below). `false` hides the battle entries in the TWA (the card in the hub, the «Баттл» buttons in Friends) and refuses a **new invitation** and the **acceptance** of one that was already sent (409 `battle_disabled`); matches that are on go to the end, invitations that were sent run out by themselves |

Recommended roll-out: keep `off` while the tasks are imported and checked; set `pilot`, put a few learners into the pilot (button on **Learners**), watch them; then `all`. To stop the practice in a hurry
set `PRACTICE_ACCESS=off`: the sessions that are open die by their own term (24 hours; `practice:close-expired` runs every 15 minutes), nothing of the lessons, the streak or the leagues is touched —
the practice never writes them. Tasks, versions and results stay in the database whatever the switch says.

**Three types of task** (the fourth mode, *pairs*, needs no task: it is made of the words of the course): *Подбери сочетание*
(a phrase with one gap `___`, three options, one or two of them correct), *Собери предложение* (fragments the learner puts in order; other
accepted orders, an optional canonical writing to show after the answer), *Слушай и пиши* (a phrase the learner hears and writes; other
accepted writings are optional). Every task has a **key** (Latin lower case, digits, `.` `-` `_`; unique in the course; chosen once), a course,
an optional lesson ("Модуль N · Урок M"; empty = a task of the whole course), a level and the **target words** — active words of the course.
A task is handed out to a learner only when the learner has been introduced to *all* its target words.
In a *sentence* the order of the fragments you type is always a right answer, and it is the first one (the review of an answer shows it). The field
**«Другие допустимые порядки»** takes only the OTHER right orders, one per line, fragments told apart by ` | ` (an order that repeats the one above, or an earlier line, is
dropped); leave it empty if there is no other. Text fields take plain text: a `<` or a `>` is refused («разметка не поддерживается»), `&` and quotes are fine.

**Two more types** (solo only; not in the battle and not in the game «Караван»): *Форма слова* (`word_form`: a sentence with one gap `___`, the **base word**
the learner must change, e.g. `decide`, and the **right forms**, one per line — the first is the one the review shows; up to 4, each at most 3 words of letters,
apostrophes and hyphens; a form equal to the base word is refused) and *Найди ошибку* (`error_hunt`: a sentence with exactly ONE wrong word, marked by
**asterisks** right in the text — `I am very interested *on* modern art.` — one whole word, punctuation outside the asterisks: `*informations*.`;
4–16 words; **three corrections**, exactly one of them right, none equal to the wrong word). Both need the translation of the **correct** sentence and the
explanation in Russian and Uzbek to be published. The form shows the sections of the chosen type.

**Versions.** The text of a task is never changed: **Save** writes a *new version* (a draft). The task moves by buttons:
**Проверено** (the current version has been checked) → **Опубликовать** (learners get this version; the previous published one is
superseded, but whoever is playing it finishes with it) · **В архив** (nobody is given the task any more) · **Вернуть** (back from the archive).
A draft cannot be published directly. A published task that has been edited stays published with the **old version handed out**; the list marks
it «Есть неопубликованная правка» until the new version is checked and published. The **target words, the lesson and the level belong to the version**, like the text:
a change of any of them is a new version too, and takes effect only when that version is published (the form says so under «Курс, урок и слова»; it shows the values of
the version you edit, and the learners keep getting the lesson and the words of the published one meanwhile). Publishing is stricter than saving: at least one target word **in the version
being published** and a text in **both** languages (the meaning/prompt and explanation of a sentence, the translation and explanation of a collocation, the translation of a dictation).
**Проверено** and **Опубликовать** act on the version you were looking at: if an import or another editor wrote a newer one meanwhile, the answer is
«Задание изменили, пока вы его смотрели. Откройте его заново.» (code `version_changed`) and nothing is changed — open the task again and read the new version.
The audio of a dictation is made in the background after saving; the column **Аудио** shows `В очереди / Готово / Ошибка` of the version the learners get
(the published one; while the task is not published, the current one), with a small note «Правка: …» when the draft behind it has another status. The button **Сгенерировать аудио
заново** voices the version you edit again (the draft; a task with one version — that version) and the published version behind it only when its audio is **not** ready
(`Ошибка` or `В очереди`); a published version whose audio is `Готово` is left alone, so learners keep getting it while the draft is mended. A dictation whose audio is not ready is not handed out.
Every move is written to the audit log (`practice_item.reviewed / published / archived / restored`).

**Import (JSON, format `lexiflow-practice/1`).** The page **Import tasks** takes a file with `"course"` (the slug of an existing course, not a deck) and a
list `"items"` (1–300 tasks, ≤ 2 MB); **Download sample** gives a valid file. The same service runs as
`php artisan practice:import {file} [--publish]`. Rules:
- every task has a `key`; importing the same file again **skips** a task whose text, target words, lesson and level are all the same as the current version's, writes a
  **new version** when ANY of the four differs (shown as «обновлено»), and refuses the key of an **archived** task (restore it first);
- `target_words` are texts of active words of the course (case does not matter); `lesson` is `{"stage": N, "number": N}`; sentences give ALL the accepted
  orders as lists of the fragment texts, the first of them being the order of `fragments`, collocations name the correct options by their text; an unknown field
  (also a key besides `stage` and `number` inside `lesson`) is an error, so a misspelt name never loses text;
- **all or nothing**: any fault refuses the whole file, and the report lists every fault with the **number of the task and its key**;
- tasks are written as **drafts**; the box **«Опубликовать сразу (только проверенный контент)»** (`--publish`) writes them as published (and publishes identical
  drafts of an earlier import). It is your confirmation that the texts are checked — a file cannot publish itself. The strict rules of publishing apply.

A file looks like this (the real pilot package, `database/data/practice/pilot-a1-a2.json`, has 90 such tasks):

```json
{ "format": "lexiflow-practice/1", "course": "default",
  "items": [
    { "key": "pilot-time-s01", "type": "sentence", "lesson": {"stage": 1, "number": 2}, "level": "A1", "target_words": ["monday", "friday"],
      "prompt": {"ru": "…", "uz": "…"}, "fragments": ["I", "…"], "accepted": [["I", "…"]], "explanation": {"ru": "…", "uz": "…"} },
    { "key": "…-c01", "type": "collocation", "lesson": {"stage": 2, "number": 1}, "target_words": ["meeting"],
      "text": "Let's ___ a meeting on Monday.", "options": ["have", "make", "do"], "correct": ["have"],
      "translation": {"ru": "…", "uz": "…"}, "explanation": {"ru": "…", "uz": "…"} },
    { "key": "…-d01", "type": "dictation", "lesson": {"stage": 1, "number": 2}, "target_words": ["tomorrow"],
      "text": "See you tomorrow", "accepted": ["See you tomorrow"], "translation": {"ru": "До завтра", "uz": "Ertagacha"} }
  ] }
```

The pilot package: 90 tasks — ten tasks of each of the three types in each of three lessons of the `default` course: *Module 1 · Lesson 2* (time and days of the week, A1), *Module 1 · Lesson 3* (family, A1), *Module 2 · Lesson 1* (work, A2). Its target words and lessons must exist in the course, otherwise the whole file is refused.
The Uzbek texts of the pack wait for a native speaker's review (`docs/I18N_UZ_REVIEW.md`). On a local machine the seeder `PracticeDemoSeeder` (part of `db:seed`) imports it published, puts the demo learners into the pilot and voices the phrases itself
with `ffmpeg` + `flite` — whatever `TTS_SERVICE_URL` says, and without queueing a single voicing job (no TTS service is called during `db:seed`). Without `ffmpeg` (or its `flite` filter) the phrases that are left go to the voicing queue by themselves when the queue is asynchronous (the Docker setup: a worker and the `tts` container voice them a little later, `db:seed` prints a notice); on the `sync` queue (a bare local run) they stay `В очереди` with a warning in the output of `db:seed`: press **Сгенерировать аудио заново** for them. **On production import it as drafts** (`php artisan practice:import database/data/practice/pilot-a1-a2.json`), read the tasks in the list, press **Проверено** and **Опубликовать** (or re-import with `--publish` once the texts are checked).

### Audio of the dictations

A dictation task is voiced in the background after it is saved or imported (`GeneratePracticeAudioJob`, queue `low`, a queue worker must run): the column **Аудио** shows `В очереди` (the job waits or is being retried),
`Готово`, or `Ошибка` with the reason (for example, the `tts` service is not reachable; with no `TTS_SERVICE_URL` at all the job fails at once with `tts_service_not_configured` and is not retried).
The column shows the version the learners get — the published one — and notes a draft behind it whose status differs. A dictation without ready audio is **not handed out** to learners: when too few are voiced, the hub of the lesson says
«Записи для заданий ещё готовятся» and the mode stays closed. The button **Сгенерировать аудио заново** voices the version being edited again, even if its audio is ready (use it after a failure, once the `tts` service is back), and the published version behind it only if that one is not ready — a published version with ready audio is not touched: queueing it would take it from the learners (`В очереди` is not handed out) for the time of the job, and for good once the retries are spent if the `tts` service is still down. Editing the text of a task makes a new version and a new voice-over; the
old file stays for the sessions that are playing the old version. The voice is the one of the word audio (`TTS_VOICE`, `TTS_SERVICE_URL`; bumping `TTS_AUDIO_VERSION` re-voices everything under new file names). The phrases are stored in the private directory `storage/app/practice-audio`, which the web server does **not** serve — learners hear
them only through the API (`docs/DEVOPS_GUIDE.md` §10.2). The *word* part of a dictation uses the ordinary pre-generated word audio (`php artisan audio:pregenerate <course-slug>`, see *Word audio* above): a word without current audio is simply not taken.

### Battle 1-on-1

Two friends play **5 rounds** of one of the four modes on the same tasks; the one with more points wins (the rules — `docs/15` §3.5, the technical design — `docs/16` §8, the API — `docs/04` A.17). The battle has **no screen in the admin panel** and no tasks of its own: it uses the words of the course and the published tasks of the practice
(a dictation needs voiced phrases — *Audio of the dictations* above), and it writes nothing to the lessons, the streak, the leagues, the centre assignments or the achievements — its points are its own. A learner sees the battle only while the practice is open to them.

**What the switches do to a battle**

| Setting | Effect |
|---|---|
| `PRACTICE_BATTLE=false` | No new invitation and no acceptance of a sent one (409 `battle_disabled`); the TWA hides the entries. Matches that are on are played to the end |
| `PRACTICE_MODE_*=false` | No new invitation in that mode (409 `practice_mode_disabled`); matches of that mode that are on finish |
| `PRACTICE_ACCESS=pilot` / `PRACTICE_PLAN=pro` | **Both** players need access. An invitation to a friend who is not in the pilot (or a Free friend while the plan is `pro`) is refused: the setup screen says «у друга нет доступа к практике» |
| `PRACTICE_ACCESS=off` | Every battle endpoint answers 403, and the scheduler **voids** the matches that are on within a minute (`closed / voided`, «Матч аннулирован»): nobody wins, nobody loses |

**The numbers** are fixed in `config/practice.php` (a release changes them, not `.env`): 5 rounds; a round lasts 30 s (*Подбери сочетание*), 45 s (*Найди пары*, *Собери предложение*) or 60 s (*Слушай и пиши*); a countdown of 3 s; the review between rounds 4 s;
an invitation waits **5 minutes**, a room **2 minutes**; the opponent is warned about after **10 s** of silence, and a player silent for **30 s** loses (in a room or a countdown the match is just canceled); an answer that reaches the server up to 1.5 s after the end of a round is still taken.
A round is worth up to 100 points (a right answer 100, anything else 0; pairs — 25 for each right pair); there is no bonus for speed, equal points are a draw.

**Enough material, in both languages.** The material is counted for the languages of **both** players (ru and uz), over every active word and every published task of the chosen course or lesson — the progress of the players is not looked at. *Найди пары* needs 20 words with distinct translations (5 rounds × 4 pairs),
the other modes 5 published tasks (a dictation: phrases with ready audio). Otherwise the format is grey in the setup («Мало материала») and the invitation is refused (422 `battle_material_unavailable`). One learner can be in one battle at a time.

**A match that "hangs".** A match cannot stay open for long by itself: an invitation lives 5 minutes, a room 2 minutes, a round at most 60 s + 1.5 s + the 4 s review, and a player who has gone is dropped after 30 s. Everything that is due is done by **whoever looks first** — a request of either player moves the match — and by the scheduler command
**`practice:battles-sweep`** (every minute): it closes expired invitations, moves the matches that are on (absence, deadlines, the end) and, with `PRACTICE_ACCESS=off`, voids them. If **both** players closed the app, the match ends as `closed / both_absent` (no winner) by this command (about 1.5 minutes after they left) or earlier, by the first request of either player who comes back after the 30 s grace: the clock decides the outcome before the returning player counts as present again (task 18.12a), so coming back first never wins a match both had left.
So a match, or a learner's «you are busy with another battle», that stays for more than a few minutes means the **scheduler is not running**: check `/health/ready` (`scheduler`), `php artisan schedule:list` (the line `practice:battles-sweep`, every minute) and the cron entry (`docs/DEVOPS_GUIDE.md` §11). Running `php artisan practice:battles-sweep` by hand is safe and repeatable (it prints `Battles swept: N`);
**do not edit the rows of `battles` by hand.** A learner who is stuck can also open «Идёт баттл» in Friends and leave it (✕ → cancel or surrender): their own visit moves the match too.

**Where to look.** There is no battle list in the panel. Open **Learners →** the learner **→ Recent events** and pick an event in the *Event* filter: `battle.invited`, `battle.accepted`, `battle.started`, `battle.finished`, `battle.closed` (properties: `battle_id`, `mode`, `end_reason`, `result` — `challenger` / `opponent` / `draw`, `rounds_played`, `duration_ms`),
`practice.audio_failed` (a dictation clip that did not play: `battle_id`, `source`, `reason`, `verified`) and `practice.not_enough_material` (`battle: true`). The events of a match are written to the learner who **invited** (the challenger); `practice.audio_failed` — to the one who reported. The rows themselves (`battles`, `battle_participants`, `battle_answers`; `docs/03` §2.45–§2.47) are for DevOps to read.

`end_reason` of a finished or closed match:

| `end_reason` | What happened |
|---|---|
| `completed` | All 5 rounds were played; the winner is the one with more points (a draw if equal) |
| `surrender` | One side pressed «Сдаться»; the other wins, the points stay as they were |
| `absent` | A player was silent for 30 s in the game; the one who stayed wins |
| `declined` · `invite_expired` | The friend pressed «Отклонить» · nobody answered in 5 minutes (no result) |
| `room_expired` | Both did not press «Готов» in 2 minutes (no result) |
| `canceled` | The inviter withdrew, or somebody left the room or the countdown, or was silent there for 30 s, or the friendship ended before the acceptance (no result) |
| `both_absent` | Both players were silent for 30 s in the game (no winner) |
| `voided` | A technical problem: a dictation clip is missing from the disk (regenerate the audio — *Audio of the dictations*), or `PRACTICE_ACCESS=off` (no result) |

**The invitation** reaches the friend as a message of the bot with the button «Открыть баттл» (the text is in the friend's language). If the friend never opened the bot or blocked it, the message does not come (the learner gets `dm_blocked_at`; it is cleared when they write to the bot), but the invitation is in the app (Friends, the practice hub) for its 5 minutes.
The bot sends nothing else about battles: no results, no reminders.

---

## Learners

Navigate to **Administration → Learners** (Администрирование → Ученики). An admin sees every learner; a teacher sees only the active members
of their own groups, with name / username and the learning metrics of their groups (no Telegram ID, plan,
onboarding state, subscriptions or events).

**List (admin).** Columns: name, @username, Telegram ID, **Plan** (`Free`, `Pro` — own subscription,
`Pro (sponsored)`, shown as `Pro (от центра)` — through an organization), blocked, **Bot unreachable** (Бот недоступен — see below),
onboarded, **Referrals** (how many learners this one invited, rejected ones excluded), last seen.

- **Search** (box above the table): by name, by @username (`@anna` and `anna` both work, partial match) or by
  **Telegram ID** (exact: type the whole number, `12345` does not find `123456789`).
- **Filters:** *Group*; *Plan* — Free / Pro (own **or** sponsored; the rule is the same as in the bot and the TWA:
  a subscription counts until its end, an auto-renewing provider gets the grace days, a suspended organization or a
  member who left sponsors nothing); *Onboarding* — Done / Not done; **Bot unreachable** (Бот недоступен) — Бот недоступен / Бот доступен.
- **Bot unreachable** (Бот недоступен; column, filter and a line on the learner page; admin only, docs/34 §4в п. 3-4): the bot cannot write to
  this learner in private messages, and since when («с 20.11.2026»). The reason: *Заблокировал бота* (the learner blocked the bot — Telegram's
  403 or the `my_chat_member` update), *Не запускал бота* (never pressed Start), *Аккаунт удалён* / *Чат не найден* (the Telegram account is
  gone — no reminders are planned for it any more), *Telegram запретил отправку* (another 403), *Причина не записана* (closed before the reason
  was stored). Nothing is sent to such a learner (reminders, league results, achievements, offers); the mark goes away by itself as soon as the
  learner writes to the bot, taps a button or unblocks it. Opening the Mini App does **not** remove it. There is nothing to do by hand: the
  learner keeps their progress and their plan; to bring reminders back the learner has to open the bot and press Start.
- **Block / Unblock** (Заблокировать / Разблокировать; row button, confirmation required): the learner's next TWA request answers
  `401 learner_blocked` (the TWA is closed to them) and review reminders stop; progress is kept. Every change is written to the audit log
  (`learner.blocked` / `learner.unblocked`). Unblocking restores access at once.

- **Delete account** (Удалить аккаунт; row button and the button on the learner page, confirmation required; admin only, like Block): see
  *Account deletion* below.

- **Practice pilot** (Пилот практики; column, filter *In the pilot / Not in the pilot*, and the button **Включить в пилот практики** /
  **Исключить из пилота** on the row and on the learner page; admin only): with `PRACTICE_ACCESS=pilot` only the learners in the pilot get the practice.
  Every real change is written to the audit log (`learner.practice_pilot_changed`: `from`, `to` — the moment the learner entered the pilot, or empty).
- **SRS algorithm** (Алгоритм повторений; row button, admin only): switches one learner between **SM-2** and **FSRS-5**. The choice
  is made automatically when a learner is created (`FSRS_ROLLOUT_PERCENT` in `.env`: the share of *new* learners
  that gets FSRS, `0` by default = nobody; changing it never moves existing learners). Switching to FSRS seeds the
  memory of the learner's graduated cards from their SM-2 state; switching back to SM-2 changes no card. Every real
  change is written to the audit log (`learner.scheduler_changed`: from, to, number of initialised cards). The learner page
  shows the current algorithm ("(default)" = no own bucket, the platform default applies). Rollback of the whole
  experiment: `FSRS_ROLLOUT_PERCENT=0` and `UPDATE learners SET scheduler = 'sm2'`.

### Onboarding: goals and time zone (`LEARNERS_*`)

Set in `.env` (defaults in `.env.example`, `config/learners.php`). A change needs a config reload.

| Variable | Default | What it does |
|---|---|---|
| `LEARNERS_GOALS` | `general` | The goals the bot offers at `/start` and in `/settings`, comma-separated: `general`, `ielts`, `sat`, `school`. Unknown names are ignored; an empty list means `general`. With **one** goal the question is skipped (the onboarding is three steps: language, level, reminder time) and that goal is written for the learner; the «Цель» item is not in `/settings`. With two or more, the question comes back showing only the enabled goals. To bring IELTS / SAT back once they are ready: `LEARNERS_GOALS=general,ielts,sat,school` (no code change; the captions are in `lang/{ru,uz}/onboarding.php`). Goals already stored for learners are never changed |
| `LEARNERS_DEFAULT_TIMEZONE` | `Asia/Tashkent` | The time zone of every **new** learner. There is no time zone question or picker in the bot and in the Mini App; existing learners keep their zone (their streak days and reminder times depend on it). To change a zone of one learner use the admin tools, not `.env` |

### Account deletion

A learner deletes their account themselves (Mini App: Profile → Settings → Danger zone → *Delete account*; bot: `/delete_account` or the
button in `/settings`; both ask for a confirmation). Support can do the same for them with **Delete account** in the panel — for example
when the person asked in a message. What happens:

1. **At once (soft delete).** The learner disappears from the lists, the Mini App stops opening (`401 learner_not_found`), reminders, battle
   and friend messages stop, and the Stars auto-renewal is canceled at Telegram (the paid period is not cut: a learner who returns keeps the Pro they
   paid for). If Telegram refuses, the deletion still goes through and the purge below ends the subscription anyway. Payments are not touched.
2. **Within 30 days the person can come back** by writing `/start` to the bot (opening the Mini App again does the same): the account returns as it
   was. Nothing is done by an admin — there is no «restore» button.
3. **After 30 days** the command `learners:purge-deleted` (daily, 03:30) deletes the data for good (progress, sessions, friends, leagues,
   memberships, reminders log). A new `/start` then creates a **new** learner from scratch.

Every deletion is written to the audit log: `learner.deleted` (`meta.by` = `self` or `admin`, the admin's name in the *User* column; no personal
data in the record), the learner coming back within the 30 days as `learner.restored` (`meta.by` = `self`, no personal data), and the final one as `learner.purged`. A **blocked** learner cannot delete themselves in the bot (otherwise the block would
disappear with the account); an admin can.

**How a deleted learner reads in Payments.** Payment records are kept by law. In **Payments**, **Payment orders** and **Subscriptions** the
*Payer* column shows `Name @username · tg:<Telegram id> #<learner id> (удалён)` for such a person: «(удалён)» means the learner row is deleted (soft
or for good); `tg:<id>` is their Telegram id from the payer snapshot, taken when the order / payment was made. The page of a payment or an order
has the snapshot as a line of its own — **Плательщик (снимок)** (`payer_telegram_user_id`, `payer_name`, `payer_username`) — also for a
learner who is still alive: it is who paid *at that time*. A Stars refund of such a payment works the same, by the Telegram id of the snapshot.

**Learner page (admin).** Besides the profile it shows the onboarding state and the **effective plan** (source:
captioned *Free* / *Pro* / *Pro (от центра)* (sponsored) as in the list, then the organization #N for sponsored Pro and until when), and three read-only tabs:

- *Subscriptions* — the learner's own subscriptions (plan, status, provider, until, reason). The button
  **Open in Subscriptions** (Открыть в разделе «Подписки») opens the Billing screen filtered to this learner, where Grant Pro / Revoke live.
  Sponsored Pro is a subscription of the organization and is not listed here.
- *Recent events* — the last 50 product events of the learner (time, name, properties). The properties contain
  no personal data by design (no promo codes, no message text). The login event `twa.authenticated` is hidden
  (it is written on every TWA open); pick it in the *Event* filter to see it, or pick any other name to narrow the list.
- *Last 14 days* — daily stats: reviews, correct answers, new words, time, whether the daily goal was met.
- *Referrals* — the learners this one invited ("Invite a friend", docs/13 §7.1 "2C.9"). **Above the table** the milestones of this
  inviter: one line per reached milestone — "Веха «3 засчитанных друзей»: +7 дн. Pro, достигнута 20.11.2026 — выдано, подписка до …"
  (or "награда ещё не выдана" while the grant is owed — `referrals:recover` retries it — or "не выдано (причина)": a perpetual
  subscription, a deleted or blocked learner); before the first milestone the line says how many friends are counted. Below,
  the table: the invited learner (link to their page), the state (`pending` — came, not counted yet; `activated` — started, the
  count waits; `rewarded`, shown as **Засчитан** — counted towards the milestones: the setup is done and 10 cards were rated in a day within
  14 days; `rejected` with the reason: `self`, `existing_learner`, `referrer_capped` — legacy rows only, `flagged`), the
  **Flagged** mark and the dates. The invited learner gets nothing by the referral — they have the welcome trial of every new learner, 14 days
  (`BILLING_TRIAL_DAYS`; provider `trial`, **Пробный**, in *Subscriptions*). The inviter gets +7 days of Pro (`reward`) at 3 and at 6 counted friends, nothing after.
  A referral is flagged automatically when the inviter collected 20 or more
  links within 24 hours (a farm is likely); it is not counted meanwhile. Two row buttons for a flagged row, both written
  to the audit log: **Clear flag** (Снять пометку; `referral.unflagged`) — the referral is genuine, an activated one is
  counted at once; **Reject** (Отклонить; `referral.rejected`) — it will never be counted. The numbers come from
  `config/referrals.php` (`REFERRALS_*` in `.env`). The invite link needs `TELEGRAM_BOT_USERNAME`; without
  it the learners only see their code.

---

## Billing: subscriptions, payments, promo codes, organizations

Navigate to **Billing → Subscriptions / Promo codes / Organizations / Payments / Payment orders / Provider
transactions** (Оплата → Подписки / Промокоды / Учебные центры / Платежи / Заказы / Транзакции провайдеров). These screens are for **admins only** (teachers do not see them; an inactive admin does not either).
Free learners get 10 new words a day (`BILLING_FREE_NEW_WORDS_PER_DAY`) and 3 practice sessions a day; **Pro** removes the limits. Pro comes from a subscription of the learner, or from
the subscription of an **organization** whose group the learner is an active member of (sponsored Pro). Online payment
(Telegram Stars, Payme, Click) is switched on per provider by DevOps (see DEVOPS_GUIDE §17); until a provider is enabled
the payment screens stay empty and Pro is granted by hand or with promo codes.

### Subscriptions
The table shows every subscription: subject (learner or organization), plan, status, provider (`manual` — granted
by an admin, `promo` — from a promo code, `reward` — a referral milestone, `trial` — the welcome trial of a new learner), start, **Until** (empty = no end), who granted it and the reason.
Filters: status, provider, plan, subject, and *Live status* (live = trialing / active / past due).

- **Grant Pro** (Выдать Pro; button above the table): pick the subject — a *Learner* (search by name, @username or Telegram ID)
  or an *Organization* — and either switch on **No end date** or set **Pro until**. The **Reason** is required and
  is stored in the audit log (`subscription.granted`). If the subject already has a live subscription it is
  extended / replaced in place (no second subscription is created).
  If the learner has a **Stars subscription with auto-renewal**, the form warns that Telegram keeps charging them and
  that a manual grant replaces the row (the renewal can no longer be canceled from Muhrla): ask the learner to turn
  the renewal off in /pro first, then tick **I understand: grant anyway** (Понимаю, всё равно выдать). If the date is earlier than the end of a
  period the learner has already paid for, the **Pro until** hint says it will shorten the paid period.
  For an *Organization* you can also pick the **Tier** (Tutor 30 seats, Center S 100, Center M 300, Center L
  unlimited — the table is `billing.org_tiers`): it sets the subscription's tier and **seats limit** and is written to
  the audit log. This is how the Center L tier (not sold online) and a paid-by-invoice center are activated. Leave it
  empty to grant without a seat limit (the previous behaviour). A tier on a Learner grant is ignored. The table also
  has *Tier* and *Seats* columns.
- **Manual activation of a center (invoice flow).** A center owner presses *Request an invoice* in the `/org`
  cabinet (Billing): you get an e-mail "Invoice request from center …" (to `BILLING_INVOICE_REQUEST_EMAIL`, else
  `SITE_LEGAL_EMAIL`; *Reply-To* is the owner's address; the request is audited as `organization.invoice_requested`).
  Send the invoice (the owner can also open a printable one from Billing → *Orders* once an online order exists;
  the seller details come from `SITE_LEGAL_*`), and after the money arrives use **Grant Pro** → *Organization* →
  **Pro until** (period end) + **Tier**. The seats limit is set from the tier and the waiting list is seated
  automatically right after the grant. Center L is always done this way.
- **Annual payment of centers.** The cabinet sells **1 month** or **1 year** (Payme / Click). The year price is the
  tariff's month price x 12 minus `BILLING_ORG_YEAR_DISCOUNT_PERCENT` (default 17; `0` = no discount), rounded to whole sums; `BILLING_PRICE_<TIER>_YEAR_UZS` sets an explicit price instead. A year is added
  to the end of the live period (365 days); a refund takes back exactly the year it paid; renewal reminders work as
  for a month. A changed discount affects new orders only: an open order keeps its amount. A tier cannot be changed
  online during a year either (below).
- **Changing a center's tier is always manual.** While a center's subscription is live, the cabinet sells only a
  *renewal of the current tier*; an attempt to pay for another tier online is refused with "To change the tariff,
  contact us" (a different tier applied to the whole prepaid period would turn 12 months of Tutor + 1 month of
  Center M into 13 months of Center M, or strip a prepaid Center M down to Tutor seats). Agree the change with the
  owner (extra payment or a credit on the next invoice) and apply it with **Grant Pro** → *Organization* → **Tier**
  + **Pro until**; the seats limit changes at once and the waiting list is seated.
- **`tier_mismatch` on a payment order.** If an online order was created for one tier and paid after the tier had
  been changed by hand (or by another payment), the money is credited and the period extended, but the tier and
  the seats are **left as they were**: the order carries `meta.tier_mismatch = true` (with `tier_mismatch_live_tier`),
  the log has `billing.org_tier_mismatch` and the audit log an entry `subscription.tier_mismatch`. Look at such
  orders (Billing → **Payment orders** (Оплата → Заказы), the order's meta): decide with the owner whether the paid month is for the
  live tier (nothing to do) or the ordered one (Grant Pro with the right tier, or a refund).
  Such orders are rare by construction: a Payme / Click payment on an organization order whose tier is not the live
  one is refused before the money is taken (Payme `-31053`, Click `-9`), and a payment that sets or keeps a tier
  cancels the center's other pending orders of another tier (*Canceled reason* `tier_changed`, see below) — only
  a payment that was already in flight at the provider gets through.
  In the **Payment orders** table such an order has a red **Tier mismatch** badge ("tier mismatch (live: tutor)"),
  there is a **Tier mismatch** filter, and the dashboard tile **Tier mismatches** (Payment webhook errors, last
  24 h) counts the ones paid in the last day. In the center's `/org` Billing page the buttons for any tier other than
  the live one are disabled with the hint "contact us"; renewing the current tier works as usual.
- **Promo / referral days on top of a Stars subscription.** Days of a promo code or a referral reward are added to
  the end of the live subscription of the learner. If it is a **running Stars auto-renewal**, those days only insure
  against a failed charge and are **not carried over**: the next Telegram renewal sets the end from Telegram's own
  period, so the extra days are absorbed. If the Stars subscription is already **canceled**, the days extend it and it
  **stays canceled** (live until the extended end, no grace, reminders work); the learner can still resume it in /pro.
- **Revoke** (Отозвать; row button, live subscriptions only): ends the subscription now; **Reason** required, audit
  `subscription.revoked`. The learner loses Pro within seconds (the cached plan is dropped at once).
- A subscription that ran out of time is closed automatically by the hourly job `subscriptions:expire`.

### Payments, payment orders, provider transactions
Three read-only screens (nothing can be created, edited or deleted there):

- **Payments** — the ledger: one row per provider event. *Kind*: `charge` (first payment), `renewal` (Stars
  auto-renewal), `refund` (the mirror row of a returned charge). *Status*: `succeeded`, `refunded` (the charge was
  returned), `failed` (money arrived that could not be credited — amount / currency mismatch, dead order, orphan
  renewal; **the learner got no Pro, support has to look at it**). Amounts are shown in whole sums (UZS) or Stars
  (XTR). Filters: status, kind, provider, currency, subject. Search by provider charge / event id. Open a row for the
  details, the links to its order / provider transaction and the (masked) raw provider payload.
- **Payment orders** — the intent to buy and the only source of the amount: subject, tier (organizations), period,
  provider, amount after discount and list price, status (`pending` → `paid` / `canceled` / `expired` / `failed`),
  expiry, who created it (`twa`, `bot`, `org_panel`, `admin`). Pending orders expire by themselves after
  `BILLING_ORDER_TTL_MINUTES` (job `billing:expire-orders`). Offer bookkeeping badges (columns, also on the order page):
  *Canceled reason* `offer_moved` (the learner's discount moved to a newer order) / `offer_redeemed` (the discount was
  used by another payment) / `tier_changed` (a center's order of one tier was closed because a payment set another
  tier on its subscription; the meta carries `tier_changed_by_order_id` and `tier_changed_to`) — all normal and harmless; *Paid after cancel* — a payment that was already in flight
  reached such a canceled order and was credited in full (the money is never lost); **Double discount** (red) — that
  late payment came after the discount had been used by another order, so the learner got the discount twice. Filter
  **Double discount** lists them. What to do: nothing is required to keep the customer — the subscription is already
  valid; if the second discount is not acceptable, agree on a correction with the owner (the case is rare: it needs two
  payments to be confirmed within seconds). Look at the matching offer (**Learners → Offers**) for the first order.
- A red **Double Stars subscription** badge (filter of the same name) marks an order of a learner who already had a
  running Stars subscription when this one was paid — the second invoice was already open at the payment screen. The
  money is credited (Pro is extended) and both Telegram subscriptions are remembered; **nothing is canceled
  automatically**. What to do: ask the learner whether they want the second one refunded (**Payments → Refund** on that
  payment), and note that **Cancel auto-renewal** (the learner in /pro) stops both subscriptions at Telegram. The dashboard
  tile **Double Stars subscriptions** counts such orders of the last 24 hours; normally 0. A pending Stars *month* order is
  also closed by us (*Canceled reason* `already_subscribed`) when the learner's Stars subscription starts; Stars orders
  are no longer expired by the scheduler (their deadline is checked when the learner pays).
- **Provider transactions** — Payme / Click transaction state (created → performed / canceled, cancel reason) and the
  journal of webhook calls (`history`).

**Secrets are never shown.** The raw payloads, the order meta and the webhook journal are masked on screen: values
under keys that look like secrets (keys, signatures, tokens, `Authorization`, the order token carried as
`invoice_payload` / `order_id` / `merchant_trans_id`) appear as `[redacted]`, bot tokens inside text too; the order
token is shown shortened (`AbCd…wXyZ`) and the payment link of an order is not shown at all. If you need a value that
is masked, look at the provider's cabinet.

#### Refund
Open **Payments** (Платежи) and use **Refund** (Вернуть деньги) on a `succeeded` charge or renewal (row button or the button on the payment page).
Only an admin can; the **Reason** is required and is written to the audit log (`payment.refunded`, with the reason,
the payment, the amount, whether the subscription was ended, your IP).

1. **Telegram Stars** — the money is returned through the Bot API (`refundStarPayment`) when the Stars adapter is
   deployed (task 2A.3); then the refund is recorded.
2. **Payme / Click** cannot be refunded from the panel. First return the money in the provider's cabinet. Then press
   **Refund**, switch on **"The money was already returned by hand in the provider's cabinet"** (it is never on by
   default: you assert it yourself) and give the reason: only the local record is made. Without the switch the panel
   refuses ("Return it in the provider's cabinet…") and changes nothing. Do not switch it on if the money has not really been
   returned.
   - *Payme*: a refund made in the Payme cabinet normally reaches us by itself (Payme calls `CancelTransaction`) and
     appears as a `refund` row without your help; record it by hand only if it did not arrive.
   - *Click*: Click sends **no** refund notification, so every Click refund is recorded this way: refund in the Click
     cabinet (by the `click_trans_id` shown as *Charge id*), then **Refund → returned by hand** here.
3. Recording the refund marks the charge `refunded`, adds a `refund` row, and **ends the subscription now** if this
   payment paid for the period that is running (the learner is back on Free within seconds). A refund of an older,
   already used period only marks the ledger.
4. A refund can be recorded **once**: the button disappears from a refunded charge, and a second click or a second
   admin gets "already refunded" with no second provider call.

If the provider returned the money but the panel then reported an error, do not repeat the refund blindly: check the
**Payments** list; if the charge is still `succeeded`, repeat with the "returned by hand" switch (the money is already
back) and tell DevOps (log `billing.admin_refund_unrecorded`).

### Pro funnel (dashboard widget «Воронка Pro — 30 дней»)
Admin only, on the dashboard under the money widgets. Definitions: docs/13 §5.1. In unique learners over the last 30 days:

- **Показ** — saw a Pro offer in the Mini App (`billing.offer_viewed`, once a day per place). The learner's language is that of
  the first view of the period.
- **Начал оплату** — after that view started a checkout with the provider of the row («Все провайдеры» counts a learner once).
- **Оплатил** — the first payment after the start (renewals are not counted).
- **Учился 7 дней** — opened a training session within 7 days after the payment, counted only among the payers whose 7 days are
  already over: the cell reads «studied / (paid − still maturing)». «ещё идут 7 дней: N» — paid less than 7 days ago; they are in
  neither number of the share yet (even if they studied already) and enter it once their 7 days end.
- Every step cell reads «n / of · %»: the learners of the step out of the learners of the step before (for «Учился 7 дней» — out
  of the matured payers, see above).
- **Потеряны до оплаты** (viewed, never started with any provider) — on the «Все провайдеры» rows only; a provider row shows a dash
  there, because a learner who started with another provider is not lost. **Потеряны при оплате** (started with the provider of
  the row, did not pay with it): if the losses are before the
  checkout, look at how the value of Pro is explained (the places table shows where the offer was seen); if they are between the
  start and the payment, look first at the **Заказы учеников** table — expired / canceled / failed orders with their reasons.
- **Вне воронки** — starts and payments with no offer view before them (the bot, an old app, purchases made before the event existed).

The figures are cached for 10 minutes (the time of the count is under the heading); the page never waits for them after the first open.
Telegram Stars only for now: Payme / Click rows appear by themselves once those providers sell.

### Promo codes
**Billing → Promo codes → New** (Оплата → Промокоды → Создать промокод). The code is suggested automatically (10 characters); you may type your own —
spaces and dashes are ignored and the code is stored in upper case (`summer-2026` → `SUMMER2026`), 6–32 Latin
letters / digits, unique. Set the **plan**, **duration (days)**, optional **max redemptions** and **valid until**,
and a note (who the code is for). *Valid until* (like *Pro until* in Grant Pro) is entered in local time
(Asia/Tashkent by default) and stored in UTC. Creation is written to the audit log (`promo.created`), every edit of
the limits / validity / *Active* / note too (`promo.updated`, with the old and new values).

- *Redeemed* is read-only: it grows only when a learner redeems the code. One learner can redeem a code once.
- To stop a code, switch **Active** off (edit). A code that was already redeemed cannot be deleted — only deactivated.
- The learner enters the code in the TWA ("Have a promo code?" on the finish screen) or sends `/promo CODE` to the
  bot in a private chat. A learner who already has Pro with an end date gets the days added to it.

### Offers (personal discounts)
A learner who **loses a seated place** in a center (left, or removed) and has no personal Pro gets a one-time offer
**30 % off the first month, 14 days** (`BILLING_POST_ORG_DISCOUNT_PCT`) and a bot message with the pay buttons. Waitlisted
members and learners who already pay get nothing. The discount is applied to the order on the server; the offer is used up
only by a **paid** order (an expired or canceled order leaves it available until its own deadline).

- **Learners → open a learner → Offers** (admin only): kind, discount, state (*open / redeemed / expired*), deadline, the
  center it came from and the order that used it. Read-only.
- **Annul** on an open offer makes it expire at once (use it when the discount was given by mistake). It is written to the
  audit log (`offer.annulled`). A used or expired offer has no button.

### Organizations (sponsored Pro for a learning center)
1. **Billing → Organizations → New** (Оплата → Учебные центры → Создать учебный центр): name, slug (Latin, cannot be changed), time zone, language.
2. Open the organization → **Groups** table → **Link group** (Привязать группу) and pick the Telegram group (only groups that belong
   to no organization are offered). **Unlink** takes it away again. Both are written to the audit log
   (`organization.linked_group` / `organization.unlinked_group`).
   Make the bot an **administrator** of the group: then Telegram reports every leave / removal; without admin rights
   only the service message "left the group" arrives, which can be missed (a member who left may keep sponsored Pro).
3. **Billing → Subscriptions → Grant Pro** (Оплата → Подписки → Выдать Pro) with the *Organization* subject (pick the **Tier** to set its seat limit).

Every **active member of an active linked group** now has Pro (source "sponsor" in `/me`); after unlinking, leaving the
group, suspending the organization or the end of the subscription they are back on Free (their progress stays).
**Status: Suspended** switches the sponsorship off without deleting anything; a suspended center cannot pay online
either — its pending orders are refused at Payme (`-31054`) and Click (`-9`) until the status is back to Active; every
status change is written to the audit log (`organization.status_changed`). An organization with a live subscription or linked groups cannot be
deleted (the Delete button explains why): revoke the subscription and unlink the groups, or just suspend it.
Changes apply within seconds.

**Members table statuses.** The table lists memberships only: `active`, `left` and `removed` (`active` by default). A center's
staff adds a learner by @username or Telegram ID as an *invitation* (`organization_member_invitations`, not a member row): the
learner gets a message in the bot and becomes a member — a row here — only when they press **Join**. An invited learner holds no
seat, has no sponsored Pro and is not counted anywhere; the center's cabinet sees only what its staff typed and "waiting / expired",
never whether the learner exists or declined (the cabinet must not be an oracle of who uses Muhrla). Invitations are not shown
in `/admin`; the audit log keeps `organization.member_invited` / `organization.member_invite_revoked` with the handle.

---

## Caravan game (docs/18 §12.10)

The game «Караван» has its own group in the left menu, **Караван** (Караван), and a tab on the learner's page. All of it is **admin only**
(a teacher gets 403). The one exception is the caravan of a class: the cabinet of a center (`/org`) has its own page «Караваны» where the owner sees every group of the
center and a teacher runs their own groups; here the admin sees them all (below, **Class caravans**).

**Items — Предметы** (`/admin/game-items`). The catalogue of the shop: cosmetics (a *slot*: camel, carpet, tent, frame) and boosters (an *effect*:
hint, extra flask, second chance). The list shows kind, slot, effect, price, availability, status and order; filters by kind, status and availability.

- **Create / edit.** *Key* — lower-case latin letters, digits and `_`, up to 48 characters, the first one a letter or a digit; it is set once and then
  read-only. Title (ru, uz) is required, description is optional. *Image* is chosen from the list of the Mini App images (a link is refused).
  A cosmetic needs a slot, a booster an effect; the availability *За достижение* needs the achievement. A new item is a **draft**.
- **Опубликовать / В архив** (row buttons, confirmation). Only published items are in the shop. Nothing is deleted: an archived item leaves the
  shelf and stays with those who already have it. Every save moves the version of the cached catalogue on, so the shop shows the change at once.
- **Warning.** A cosmetic with availability *Базовый* and price 0 is given to **every** learner by default. Giving such an item a price (or another
  availability) takes it out of everybody's wardrobe: the price field says so and the save is followed by a warning.

**Runs — Забеги** (`/admin/game-runs`). Read-only. Filters: kind, status, course, learner (by id), dates of the start. The page of a run shows the
learner, kind, course, result, **the composition by kind of task** («Перевод на английский × 3, …»), the answers of the journal (verdict, first try,
time), the rewards (*coins awarded*, *league points*) and *words pulled into repetition* (`srs_pulled`). The snapshot of the run is **never shown**: it
holds the expected answers.

**Class caravans — Караваны классов** (`/admin/class-caravans`). Read-only list of the week-long caravans of the classes (docs/18 §12.11) of every center:
group, center, course, status (*В пути* / *Завершён* / *Отменён*), stars against the target, the week, the state of the class boss (*Закрыт* / *Открыт* /
*Побеждён*) and when the summary went to the chat (`summary_posted_at`; empty — not sent yet or skipped because the group is inactive). Filters: status,
center. The page of a caravan shows the contributions of the members (first names only). The only action is **Отменить** (confirmation): the caravan stops,
no summary is sent, the runs of the members stay theirs, and the group chat gets «Караван класса отменён». The cancel is recorded in the caravan
(`meta.canceled_reason`: `admin`, or `teacher` if you are also a teacher of that group; `not_delivered` — Telegram did not take the message about the start, the caravan was withdrawn at once). The chat is told «canceled» only if this very click canceled it (not after the weekly summary, not twice). Caravans are started by teachers (`/start_caravan`, `/org`) and only with `GAME_ACCESS=all`.

**The «Караван» tab of a learner** (Learners → open a learner). The balance, the coins earned and spent, the tickets and the last 50 entries of the
ledger. Buttons — **Начислить монеты** / **Списать монеты** (amount 1–100 000 and a reason up to 200 characters; confirmation required) and **Выдать билеты**.

- Each move first writes the **audit record** `game.coins_adjusted` (who, which learner, amount, reason) and then the entry of the ledger with the key
  `admin:{audit record id}` — so every manual entry has its record. The entry is *Начисление от поддержки* / *Списание поддержкой*.
- A debit **never takes the balance below zero**: the admin sees «У ученика N монет…», nothing is written to the ledger, and the audit record stays,
  marked `rejected: coins_insufficient`.
- **Выдать билеты** (tickets; a number from -100 to 100 without 0, and a reason): a positive number grants, a negative one takes (never below 0). The balance
  stops at the cap (`tickets.max`, 10): if some tickets did not fit, a notice says how many. The audit record `game.tickets_adjusted` is written first.

**Widget «Караван — 7 дней»** (dashboard, admin only): runs started in 7 days (all kinds, abandoned ones included), learners who played, and their
share among the learners active in 7 days. Three pilot numbers follow (docs/18 §10): **runs per player a day** (runs that ended completed or failed,
divided by the learners who started a run and by 7, one decimal); **from the game paywall to payment** («N из M (x %)»: M = learners refused by a Free limit
in 7 days, N = those of them with a payment after the first refusal); **right answers in cards** (share of grades 3+ in the training of the last 7 days,
for the players, i.e. at least one completed or failed run in the week, and for the other active learners; «—» when there are no answers). Cached for
5 minutes (a figure past its time is shown once while it is recomputed); no polling. Retention D7/D30 by A/B group is not here: it is counted once the group exists.

---

## Monthly rating (Рейтинг месяца, docs/13 §7.6)

Navigate to **Administration → Рейтинг месяца**. Admin only (an active `admin`; teachers do not see the item or the pages). The menu item carries a
yellow badge «Ждёт проверки» with the number of months that wait for your review (normally 1 in the first days of a month).

**What happens.** Every learner earns league points for each session (the same points as the weekly leagues); the month's total counts at most
`LEAGUES_MONTHLY_DAILY_CAP` (300) points per local day. The month ends on the 1st at 00:00 (`LEAGUES_TIMEZONE`) and is closed
`LEAGUES_MONTHLY_CLOSE_DELAY_MINUTES` (180) later by `leagues:close-month`: the scores become final, the best `LEAGUES_MONTHLY_CANDIDATES` (10) eligible
participants are frozen as **candidates** with their anti-abuse signals, the month goes to status «Ждёт проверки». Eligible = at least
`LEAGUES_MONTHLY_MIN_ACTIVE_DAYS` (10) days with points and an account at least `LEAGUES_MONTHLY_MIN_ACCOUNT_DAYS` (14) days old at the month's end.
Nothing is given automatically: you decide.

**The list** shows every month: status (Идёт / Закрывается / Ждёт проверки / Подтверждён), participants, candidates, when it was closed, who confirmed it.
**«Открыть»** opens the month.

**The month page** shows the prizes (RU / UZ by place, and whether they are the month's own or the defaults) and the candidates by rank: the provisional place
(1–3 go to the best candidates that are not disqualified), the learner (a link to the learner's page), points, active days, **signals**, status, the reason of a
disqualification, and for a confirmed month «Приз вручён» with the date. Next to a candidate who holds a place you see `@username` (a link to `t.me`) and the
Telegram ID (a `tg://user?id=…` link): this is how you contact the winner to give the prize. These are shown to admins only and never leave the panel.

**Reading the signals.** The facts are under the badges (accuracy, mean time per answer, days at the cap, best day, spike, account age, overall place);
the coloured badges are flags with a tooltip. A flag is a reason to look, not a verdict — nothing is decided automatically:

| Flag | Means | Look at |
|---|---|---|
| Низкая точность | fewer than 55 % correct answers (50+ grades): cards may be tapped at random for points | «Баллы по дням», the learner's page |
| Слишком высокая точность | more than 98 % correct (50+ grades): a script, or always «easy» | the same |
| Слишком быстро | under 1.5 s per graded card on average: words cannot be read that fast | the time per answer |
| Новый аккаунт | the account is under 30 days old at the month's end: a fresh account with a huge total | the account age, the referrals of the learner |
| Всплеск | the best day is 3+ times the mean active day: points made in one burst | «Баллы по дням» |
| Часто упирался в потолок | 5+ days at the daily cap: thousands of grades a day | «Баллы по дням» (the «Засчитано» column is cut by the cap) |

The thresholds are `LEAGUES_MONTHLY_SIGNAL_*`. **«Баллы по дням»** opens a window with every day of the month: repetitions, correct, new words, goal, points and
the points counted after the cap.

**Order of work.**
1. **Check** the candidates (signals, «Баллы по дням», the learner's page).
2. **Disqualify** whoever played unfairly: «Дисквалифицировать» → a reason is required (it stays with the row and in the audit log) → confirm. The next
   candidate takes the place at once (the page shows it). A mistaken decision is taken back with «Вернуть» — only until the month is confirmed.
3. **Prizes** (see below) — before the confirmation.
4. **Confirm**: «Подтвердить итоги». The window lists the final places 1–3 with the prize of each and warns that the action is **irreversible**: after it
   the places, disqualifications and prizes never change, and the bot sends every winner a congratulation in their language («Вы заняли N-е место … Ваш приз: …;
   мы свяжемся с вами в Telegram»; without prizes the message has no prize sentences). The Mini App shows the winners in «last month».
5. **Give the prize** by hand (e.g. Telegram Premium as a gift via the winner's contact) and press **«Приз вручён»** on the winner's row (confirmation; once, cannot be undone). The date
   is shown in the row.

If another administrator is faster, your click ends with a notification («Месяц не ждёт проверки…») and the page refreshes: nothing is done twice.
Every decision is written to the audit log (`league_month.*`).

**Prizes.** By default there are **no prizes** (the prize block is hidden in the Mini App, the rating works). Two ways to set them:
- **For one month**, in the panel: «Изменить призы» — a form with places 1–3 × RU / UZ (a place with empty titles has no prize; up to 200 characters). «Убрать призы» = no prizes this month;
  «По умолчанию» = back to the defaults of the environment. Not available after the confirmation.
- **Defaults for every month** without its own prizes: `.env` variables `LEAGUES_MONTHLY_PRIZE_{1..3}_{RU,UZ}` (for example `LEAGUES_MONTHLY_PRIZE_1_RU="Telegram Premium на 3 месяца"`). Empty by default, because a published prize is a promise to every learner.
  Set the prizes **before** the month starts, or at the latest before the confirmation — learners read them on the rating screen.

---

## Retention (Удержание)

Navigate to **Administration → Удержание**. Admin only (an active `admin`; teachers do not see it). The page answers one question: **do people come back**,
and it is what you compare before and after a change of the training. The figures are cached for 10 minutes (the line at the top shows when they were
computed); **«Обновить»** recomputes them at once. The page is read-only and does not change any data.

**Definitions.**
- **Studied on a day** — the learner has a daily-stats row of that day with at least one graded card (`reviews_count > 0`). A day that only has a game run does
  not count. The day is the learner's own **local** calendar day, so a learner in another time zone is judged by his own midnight.
- **D-N** — the share of the cohort that studied exactly on day N after the local day of registration (D1 is the next day). **«За 7 дней»** — studied on any of
  the days 1-7. The percentage is of the whole cohort; under it — **«count / of»** (learners who did it / learners in the base).
- **Uncertainty of a small base** — when the base of a share is below **200** learners (`WilsonInterval::SMALL_BASE`), a third line shows its **Wilson 95 %
  interval** («95 %: 23,7–76,3»): with the same learners the share could have come out anywhere in it by chance. Two cohorts whose intervals overlap widely
  are not different yet. Shown in every table and in the first-session block.
- **Cohort** — learners registered in one week, Monday-Sunday in Tashkent time; the last 12 weeks, the current one is partial. Deleted learners are not counted.
  «Онбординг» is how many of them finished the onboarding, «Начали занятие» — how many have at least one graded answer.
- **A dash** means the day has not ended yet for at least one learner of the cohort (in his own zone) — it is **not** 0 %. A cell appears when the whole
  cohort has lived through day N.

**First session** (learners registered in the last 30 days, their first personal training session): the share that opened it, finished it (pressed «Завершить»),
abandoned it (the session expired or was left open past its time), how many are in progress right now, the median number of graded cards, the median time on the
cards (the sum of the card times, not the time from opening to closing), and the share that **came back**: started a second session within 24 hours / 7 days of
the first one's start (among learners whose first session began at least that long ago). A second session counts only if it began **at least 60 minutes** after the
first one began (`RetentionReportService::ROUND_GAP_MINUTES`): «Ещё раунд» on the finish screen opens a new session a minute later, and that is not coming back.
Such sessions are counted on their own line, **«Сыграли ещё раунд сразу»** — the share of learners whose next session began **sooner than 60 minutes** after the first
one (among learners whose first session began at least an hour ago); it is an engagement signal (the learner wanted more), not retention. A learner can be in both lines.
«Finished» is `done_reason = finished`: a round that ended with `sprint_complete` is closed by the Mini App with «finish» and is stored as `finished` (`sprint_complete`
is only the reason cards stopped coming, it is never a session's closing reason). Games (the Caravan) and the practice are not training sessions and are not here.

**Activation in 24 hours** («Активация за 24 часа», per cohort week; audit 2026-11-18 «Как оценивать успех продукта»):
- **Activated** — the learner gave the **first accepted learning answer** (any graded card: a `training_reviews` row, personal or group session, any exercise)
  **earlier than 24 hours** after registration (`learners.created_at`): an answer at 23 h 59 counts, at 24 h 00 it does not. The share is of the whole cohort.
- **Cuts:** «Все»; «Русский» / «Узбекский» — the learner's interface language (`interface_locale`; another value is only in «Все»); «Самостоятельно» / «Класс» —
  **class** = the learner joined a Telegram group that is **linked to a learning center now** (`telegram_groups.organization_id` set) earlier than 24 hours after
  registration, by `group_members.joined_at` (leaving the group later does not change it; a group unlinked from its center since does not count); everybody else is
  **solo**. Center membership by invitation without a group (`organization_members`) is not "class" here.
- **A dash** until 24 hours have passed since the registration of the cohort's **youngest** learner (the same rule as the D-N cells), or when the cut has nobody.
- For the diagnosis of a low activation look at «Онбординг» and «Начали занятие» of the same week and at the first-session block.

**Learning and the game** («Учёба и игра: D1 и D7», per cohort week): two rows per week. «Учился» is the learning D1 / D7 of the cohort table. «Играл» — the share
of the cohort with a **Caravan run on that local day** (`learner_daily_stats.game_runs_count > 0`: completed and failed runs; abandoned runs are not counted). The
rows are **never added together**: a learner who played and studied is in both, a learner who only played is only in «Играл» and does not raise D1 / D7. Same
maturity rule (a dash until the day has ended for the whole cohort). **The practice is not shown**: it has no per-day counter.

**Slice** — D1 and D7 of the last four weeks by interface language (ru / uz) and by «had a trial Pro» (a subscription with provider `trial`, at any time).
Only the weeks whose day has ended for the whole cohort take part; if none has, a dash.

**How to read it after a change of the training.**
1. Compare cohorts, not days: the week before the change against the first full week after it. A cohort of fewer than about 100 learners moves by several points
   by chance — wait for more weeks rather than reading a trend into it.
2. The first signal appears in **«Начали занятие»** and in the first-session block (opened, finished, cards, «ещё раунд сразу», came back in 24 hours) within days; D1 and the
   «within 7 days» a week or two later; D7 two weeks later; D30 — only after a month and a half. Do not judge a change by D30 first.
3. Rough orientation, not a promise: for educational apps D1 around 14 % and D30 around 3 % is typical; good is D1 25-30 % and D7 10-15 %. A change that works
   should move D1 and D7 up by several points and the first-session «finished» share and the second session in 24 hours up, without «начали занятие» falling.
4. Check the slice: if the change helped Russian-speaking learners but not Uzbek ones (or the trial ones but not the others), the cohort average hides it.
   The same for the activation: compare RU with UZ and solo with class — a class learner is usually brought to the first answer by the teacher.
5. Learners who registered in different time zones are read in their own days; the week borders are Tashkent time only.

---

## Reminder experiment (question vs plain text)

The audit of 2026-11-18 («Причина вернуться завтра», row 1) checks whether one familiar question in the reminder brings the
learner back to the lesson better than the plain "time to review" text. Owner decision: 50/50, each learner keeps their arm.

**Turn it on** (server `.env`, then `php artisan config:cache` and a worker restart): `REMINDERS_QUIZ_EXPERIMENT=true`,
`REMINDERS_QUIZ_EXPERIMENT_STARTS_AT=<UTC date of the first day, e.g. 2026-11-24>`; keep `REMINDERS_QUIZ_EXPERIMENT_SHARE=50`
and the salt. Only reminders that may be a question at all take part (review, streak at risk, new words, the first 7 idle
days; `REMINDERS_QUIZ_ENABLED` must stay `true`): `quiz` gets the question, `plain` the old text. Time and frequency are the
same for both. Turning it off (`false`) brings back the question for everybody. Run it **2–3 weeks**; do not change the share or
the salt meanwhile (a new salt reshuffles everybody).

**Read it:** `php artisan analytics:reminder-experiment --from=2026-11-24 --to=2026-12-07` (`--from` defaults to
`STARTS_AT`; a bare `--to` date includes that day; `--experiment=<salt>` reads another experiment, default: the configured
salt). Every reminder of the experiment carries its salt (`experiment` next to `variant` in the events and the log row). The
report takes the learners whose **first reminder of this experiment** (sent, or failed with a block) falls in the window — a
learner first reminded before `--from` is not in it, however often reminded inside it; a learner of an earlier experiment
(another salt) counts again in the new one. Each counts once, at that first reminder, in their arm. Every share is over **all assigned** learners of the arm (never over those who answered): delivered,
question built (quiz arm), answered in the chat within 24 h (quiz arm; the plain text has no question), opened a session from
the reminder within 24 h, **the primary one — at least one review within 24 h after the reminder**, and the guardrail —
turned reminders off / blocked the bot within 7 days. Each line shows `numerator/denominator percent [Wilson 95 % interval]`;
intervals of the primary line that do not overlap are a clear difference; overlapping ones do not prove "no difference" on a
small base — compare the gap with the smallest effect worth having, chosen before the start. Read a
window that ended at least 7 days ago — the command warns about learners whose 24 h / 7 d have not passed yet.

| Result | Next decision |
|---|---|
| Learners answer in the chat and more of them review within 24 h | Keep the question; check the effect after the first week and the share who turned reminders off |
| They answer in the chat but reviewing within 24 h stays rare | Walk the path from the answer to the first card on a phone; try a wording with the real number of due words |

## Open speed (Скорость открытия)

The audit of 2026-11-18 («Как увидеть выигрыш», «Скорость для ученика») asks how long a learner really waits on their phone: for the
button of «Сегодня», for the first word to sound and for the first answer to be accepted, and how long they need to understand the
screen. Owner decision: the Mini App reports timing marks from **10 % of opens** (`CLIENT_TIMING_SAMPLE_PERCENT`, `0` switches it
off on both sides, then `php artisan config:cache`), as `client.timing` events (docs/04 A.21).

**What is collected:** a random id of the open (new every time, not of the device), the Telegram platform (`android`, `ios`,
`tdesktop`, `macos`, `web`, `weba`, `webk`, `unknown`, else `other`), cold (the first open in this Telegram webview) or warm
(a return), the entry (`home`, `deep_link` — a group-chat link or a reminder / announcement button, `other`), the interface
language, whether the learner has assignments of a center (`class`, when the server knows it without a query), and up to six
offsets in milliseconds from the start of the open. **Not collected:** names, usernames, Telegram ids in the props, device model,
OS version, user agent, IP, screen size, any text or page address.

**Read it:** `php artisan analytics:client-timing --days=7` (1..90). One table, a block of four lines per cell; the first cell
`all / all / all` is everything together, then each `platform × cold / warm × class / solo / unknown`:

| Measure | Meaning |
|---|---|
| `start → button` (`button_ready`) | from the start of loading to the moment the primary button of «Сегодня» is drawn and enabled: network, sign-in, `/today` and drawing together |
| `button → tap` (`first_tap − button_ready`) | how long the person needed to understand what to press; a fast API with an unclear wording shows up here |
| `start → 1st answer` (`first_answer_ack`) | the server accepted the first answer of the open |
| `start → 1st audio` (`first_audio`) | the first word began to sound |

`Opens` counts every open of the cell, `n` only those that have the measure (an open closed before the first answer has no
`1st answer`; a session started from a reminder link has no Home button). Values are p50 / p75 / p95 in milliseconds; decide by
**p75 and p95**. A cell of fewer than 30 opens is marked `too small (< 30 opens)` — read its numbers as a hint, never as a result.
`unknown` in the segment means the server had no fresh `/today` snapshot of that learner at the moment of the report.

Example (abridged):

```
+----------+-------+---------+-------+-------------------+----+------+------+------+------------------------+
| Platform | Start | Segment | Opens | Measure           | n  | p50  | p75  | p95  | Note                   |
+----------+-------+---------+-------+-------------------+----+------+------+------+------------------------+
| all      | all   | all     | 46    | start → button    | 46 | 1750 | 2875 | 3775 |                        |
| android  | cold  | class   | 40    | button → tap      | 40 | 500  | 500  | 500  |                        |
| ios      | warm  | solo    | 5     | start → 1st audio | 5  | 3000 | 4000 | 4800 | too small (< 30 opens) |
+----------+-------+---------+-------+-------------------+----+------+------+------+------------------------+
```

For a release decision compare the real distributions of Android and iOS and of class and solo learners, before and after; for a
purely technical comparison repeat the scenario on one device with the same network instead. The server p95 of `/today` and
`/review` (monitoring) tells the cause when `start → button` grows.

## Main panel (Панель, redesign 2026-11)

The home page of `/admin` is **«Панель»**: the title, today's date and, for an active admin, two tabs — **«Учёба»** (learning, the
default) and **«Деньги»** (money: Pro subscriptions, revenue, payment webhook errors, the Pro funnel, the seats of the centers). The tab
is in the address (`/admin?tab=money`), so a link opens the same view; only the widgets of the open tab are loaded. A teacher and an
inactive admin always get «Учёба», with only the widgets they are allowed to see (a teacher — the figures of their own groups).

**«Учёба»** starts with four cards — *Учились сегодня* (learners who answered a card today, Tashkent date, against the same hour a
week ago), *Активация за 24 часа*, *Возврат на 7-й день* (the latest registration week where the figure is known; see *Retention*
below) and *Требуют внимания* — then the blocks *Требуют внимания*, *Первый день новичка* (with «Время до первой кнопки», the p75 of
the open speed, recomputed every 30 minutes in the background — see *Open speed*; right after a deploy it may say that the figure is
being computed), *Возврат на 7-й день по неделям*, *Центры: до первого задания*, *Путь к Pro · Stars*, *Занятия по неделям*, and
the older learning widgets listed in *Dashboard Widgets*.

**«Требуют внимания»** lists what someone should look at today; «Всё в порядке» when there is nothing. Urgent lines (red) come
first, then warnings (amber), then notes:

| Line | Level | What it means | What to do |
|---|---|---|---|
| *Вебхуки оплаты* — «Не зачислено платежей за 24 часа: N» | urgent | N payments of the last 24 hours were recorded as `failed` | Open the link (**Payments → Status: failed**) and check each with the provider; see *Payments* above |
| *Заказы с расхождениями* | urgent | Orders paid in 24 hours with a double discount, a tier mismatch or a double Stars subscription | **Payment orders**, the red badges and their filters |
| A center's name — «Нет выполненного задания с момента создания», *N дней* | warning | An active center created **7 or more days ago** (`analytics.attention.center_wait_days`) where no learner has completed an assignment yet; the three oldest one by one, the rest as one line *Другие центры* | Call the center: is a group linked, is an assignment created? (*Центры: до первого задания* shows the step it is stuck on) |
| *<course slug> · озвучка* — «Покрытие X %, порог публикации 95 %» | warning | A published course, or one on review, where fewer than 95 % of the active words have audio recorded (the same count as `audio:coverage <course>`; files are not checked here). Updated within 5 minutes after the audio queue runs | Run the audio pre-generation for the course (*Word audio*), then `audio:coverage --verify` |
| *Google TTS · вход отклонён* — «Google отклонил ключ (…): озвучка остановлена» | urgent | Google refused the service-account key (`tts_auth_failed` — key deleted or wrong; `tts_forbidden` — API off, no billing, no role). Voicing stops for 10 minutes at a time and every voicing job fails | The developer replaces the key or fixes the Google project, then runs `php artisan audio:sample --clear-halt` and `php artisan queue:retry all` (`docs/27` C8) |
| *Deepgram · озвучка остановлена* — «Deepgram отклонил запрос (…)» | urgent | With `TTS_DRIVER=deepgram`: Deepgram refused the key (`tts_auth_failed` — wrong, deleted or expired; `tts_forbidden` — no permission) or the payment (`tts_payment_required` — the account is out of money). Voicing stops for 10 minutes at a time | The developer replaces the key or the owner tops up the account, then `php artisan audio:sample --clear-halt` and `php artisan queue:retry all` (`docs/37`) |
| *Deepgram · расход кредита* — «Израсходовано X % предела кредита …» / «Предел кредита исчерпан …» | warning from 90 %, urgent when spent | With `TTS_DRIVER=deepgram`: the characters sent to Deepgram **in all** against `DEEPGRAM_TTS_CHAR_LIMIT` (default 6 000 000 ≈ $180 of the one-off $200 credit). The counter never starts over | Near: check the balance in the Deepgram console. Spent: top up, then raise `DEEPGRAM_TTS_CHAR_LIMIT` (spent + new); the nightly check voices the words; dictations failed with `tts_credit_limit_reached` — **Сгенерировать аудио заново** |
| *Google TTS · расход за месяц* — «Израсходовано X % …» / «Предел исчерпан …» | warning from 90 %, urgent when spent | Only with `TTS_DRIVER=google`: the characters sent to Google this month against `TTS_MONTHLY_CHAR_LIMIT` (default 900 000, below the free million). The month follows Pacific time, like Google's bills | Near: check what used the volume. Spent: nothing to do for words — the nightly check voices them next month; dictations failed with `tts_monthly_limit_reached`, press **Сгенерировать аудио заново** next month |
| *Очередь озвучки* — «В очереди tts N заданий при пороге M» | warning | More than `TTS_QUEUE_ATTENTION_SIZE` (3000) voicing jobs are waiting | Normal during a mass run (`audio:pregenerate --all`); otherwise ask the developer whether the `queue-low` worker runs with `--queue=low,tts` |
| *Сравнение напоминаний* | note | Shown only while the reminder experiment is switched on: its day, and from **day 14** (`analytics.attention.reminder_read_after_days`) that the report can be read; «деление начнётся позже» before the start date, «Дата начала не читается» when `starts_at` is not a date | From day 14: `php artisan analytics:reminder-experiment` (see *Reminder experiment*) |

The two thresholds are plain settings in `config/analytics.php` (`attention.center_wait_days`, default 7; `attention.reminder_read_after_days`,
default 14), not environment variables; after a change deploy and run `php artisan config:cache`. The list reads only figures the
dashboard already caches, so it follows their timers (payments — up to a minute, centers — up to 10 minutes, audio — up to 5 minutes).

## Polls in the bot (Опросы в боте, docs/35)

A poll is a message of the bot (a picture with a caption, or a text) with one button per answer. Every learner gets their own
message; the answers are counted by Muhrla, not by Telegram. After answering, a learner sees only «Спасибо» — never the results.
Only an active admin sees the polls (Администрирование → Опросы в боте); teachers and centers do not.

**How to run a poll**

1. **Create** («Новый опрос»): an internal title (learners do not see it), the question in Russian and Uzbek (up to 700 characters
   each), 2–10 options in both languages (up to 40 characters each), an optional picture (a photo or an image, up to
   `POLLS_IMAGE_MAX_KB`, 5 MB by default). Choose: one or several answers (and how many at most), whether the answer may be changed,
   the deadline (Tashkent time; empty = until you close it by hand). If an option is longer than 24 characters, the options go as a
   numbered list into the text and the buttons show numbers.
2. **Audience** («Кому отправить»): plan (all / Free / Pro), interface language, course, region (14 regions and «Другая страна» —
   learners outside Uzbekistan; empty = everybody, including those who did not give a region), and whether only learners who
   finished the introduction get it. Press **«Посчитать получателей»** to see how many learners match right now. Blocked, deleted,
   banned learners and those who blocked the bot never get a poll. The audience is fixed at the launch.
3. **Save**, then check the **preview** (the caption and the buttons a learner will see, in both languages).
4. **«Отправить себе»**: the saved poll goes to your own Telegram (link it in your profile first; then open the bot and press Start).
   Vote, change the answer — test answers never count. **A poll cannot be launched without at least one test send that arrived.**
   If you change the poll afterwards, send it to yourself again.
5. **«Запустить»**: the dialog shows how many learners will get it. After the launch the question, the options, the picture, the
   answer rules and the audience are locked (the server refuses changes); only the title and the deadline can change. The broadcast
   goes out gradually (at most 15 messages a second, and it yields to the other messages of the bot); 10 000 learners take about
   11 minutes. Do not launch between 19:00 and 21:00 (reminder time).
6. **«Остановить рассылку»** stops sending to those who have not got it yet; **«Закрыть сейчас»** ends the poll: no more answers,
   the totals are fixed. A poll with a deadline closes by itself within 5 minutes after it (`polls:close-due`); answers after the
   deadline are refused at once.

**Results** («Результаты» on the poll): recipients, sent, skipped, blocked the bot, errors, answered (share of the sent); votes per
option with the share of those who answered (with several answers the shares add up to more than 100 %); breakdowns by message
language, Free / Pro, course and region (the learner's current plan, course and region, not at the moment of the answer); the answers
by person (learner, option, time). Two CSV files (Excel opens them, `;`-separated): **«Скачать итоги»** and **«Скачать ответы»**
(delivery, learner id, language, plan, region, options, time — no names). Every download is written to the audit log.

**Retention.** The answers of a poll are deleted 365 days after it was closed or stopped (`polls:prune`, nightly,
`POLLS_RETENTION_DAYS`); the totals stay on the results page.

**If something goes wrong.** «Telegram не доставил сообщение» on the test send — open the bot and press Start. «Текст не помещается» —
shorten the question or the options (a caption with a picture holds 1 024 characters together with the list of options).

## Announcements in the bot (Объявления, docs/41)

An announcement is news you send from the bot to the learners' private chats and/or to the Telegram groups the bot is in. Two kinds:
**your own message** (a text in Russian and Uzbek, an optional picture, one optional link button) or **a post of your channel,
forwarded as it is** (with the «Переслано из…» header, no button). Only an active admin sees them (Администрирование → Объявления);
teachers and centers do not.

**How to send one**

1. **Create** («Новое объявление»): an internal title (recipients do not see it) and what to send.
   - *«Своё объявление»*: the text in Russian and Uzbek (plain text, no formatting; links and @names become clickable by themselves;
     up to 4 096 characters, with a picture up to 1 024 — the text becomes the caption), an optional picture (JPEG or PNG, up to
     `BROADCASTS_IMAGE_MAX_KB`, 5 MB by default) and an optional button: the label in both languages (up to 40 characters) **and** the
     address (http or https) — all three fields or none.
   - *«Переслать пост канала»*: paste the link to the post (in Telegram: «Копировать ссылку» on the post, e.g. `t.me/muhrla_news/123`;
     a private channel `t.me/c/…/123` also works). There is no text, picture or button of your own. **The bot must be an administrator
     of the channel** — add it in the channel settings first. A post that is an album forwards **one message only** (the one the link
     points to): publish the news you want to forward as a single message (one photo with a caption).
2. **Recipients** («Кому отправить»): «Ученикам (личные сообщения)» and/or «Группам с ботом» — at least one. For learners the filters are
   the same as in a poll (plan, language, course, region, only those who finished the introduction); groups get it only if they are
   activated in Администрирование → Telegram-группы and the bot is still in them. The language of a group is the one set on the group,
   otherwise Russian; a learner gets their own interface language. Press **«Посчитать получателей»** to see the numbers right now.
   Learners who blocked the bot, deleted and banned ones never get an announcement. The list is fixed at the launch.
3. **Save** and look at the **preview** (the text and the button in both languages).
4. **«Отправить себе»**: the saved announcement goes to your own Telegram (link it in your profile first, then open the bot and press
   Start). For a forward this also checks the channel: the bot sees it, is its administrator, and the post exists — otherwise a clear
   message says what to fix. **An announcement cannot be launched without a test send that arrived after the last change of its
   content**: changing the kind, the text, the picture, the button or the link to the post removes the earlier test sends, so send it to
   yourself again (a new title, other recipients or another audience do not need a new test).
5. **«Запустить»**: the dialog names how many learners and how many groups will get it. After the launch only the title can change.
   The sending is gradual (at most 15 messages a second, shared with every other mass sending, and it yields to the other messages of
   the bot). **Do not launch it while a poll is still going out** — both slow down (about twice as long, the voice tasks wait too);
   there is no hard ban, so an urgent news can still go out. For the first big sending, look at «Заблокировали бота» on the status page:
   news is blocked more often than a poll.
6. **«Остановить рассылку»** stops sending to those who have not got it yet; what is sent stays. A sending that is not finished within
   24 hours is stopped by itself (the rest is skipped).

**Status** («Статус рассылки» on the announcement; refreshes itself every 10 seconds while it is going out): the learners and the groups
apart — recipients, sent, skipped, blocked the bot / the bot was removed from the group, errors, unknown (Telegram did not answer — such
a message is never sent again), still waiting. Test sends are not counted. If it was stopped, the page says why: by an administrator, the
picture file is gone, the post was deleted, the channel forbids saving its content, the bot no longer sees the channel (or is no longer
its administrator), Telegram refused every message the same way (`BROADCASTS_MAX_REPEATED_REFUSALS` in a row - check the text, the
picture and the button address), or the recipients could not be listed within the deadline. After 180 days
the delivery rows are deleted (`broadcasts:prune`, nightly, `BROADCASTS_RETENTION_DAYS`); the numbers stay.

**If something goes wrong.** «Telegram не доставил сообщение» on the test send — open the bot and press Start. «Добавьте бота
администратором канала» — add the bot as a channel admin and send the test again. «Пост не найден» — the post was deleted or the link
has a wrong number. «Запрещено сохранение содержимого» — the channel forbids forwarding: turn the restriction off in the channel settings
or send your own announcement. «Текст не помещается» — shorten it (a caption with a picture holds 1 024 characters).

## Friends' cup (Кубки друзей, docs/33)

A friends' cup is a 7-day tournament inside a Telegram group: anyone in the chat proposes it with the button of the bot or `/cup`, an
administrator of the chat publishes it, members join from the link in the chat and play one round of 10 tasks a day in the Mini App.
The best 5 days count. Only an active admin of the platform sees the cups (Администрирование → Кубки друзей); teachers do not.

**Switching it on** (`CUP_ACCESS` in `.env`): `off` — nothing of the cup works anywhere (the default); `pilot` — only the groups you
marked; `all` — every group. For the pilot open **Telegram-группы**, find the group and press **«Кубок: включить пилот»** (the same
button turns it off). Every change is written to the audit log.

**The list of cups** shows the group, the status (Черновик, Ждёт старта, Идёт, Завершён, Отменён), the pause, the level and course,
«День N из 7», how many joined and how many played at least one round, the start and the finish. Filters: status, «Только на паузе»,
«Только группы пилота»; the search looks in the names of the groups. A cup is **on pause** when the bot was removed from the chat or
cups are forbidden in the group: no new rounds and no messages in the chat; the days of the cup still run out.

**The page of a cup** has two tabs: **«Участники и таблица»** (the name in the tournament, in the chat or left it, points, round
points, days played, from which day the person plays) and **«Попытки дня»** (choose the day: who played, how many answers, right
answers, points, when).

**What you can do**

- **«Отменить кубок»** — write the reason (required; only the audit log sees it) and confirm. No more rounds, no final message in the
  chat, the card in the chat says the cup is canceled; the points stay in the table. A finished cup cannot be canceled.
- **«Сбросить имя»** (on a participant) — for an offensive name: it becomes the person's first name from Telegram. The participant's
  own name changes (3 per cup) are not spent. The new name shows in the table and in the card of the chat.
- **«Запретить кубки»** (on the group, in Telegram-группы and on the page of a cup) — the group can no longer create a cup, and a
  running cup goes on pause. **«Разрешить кубки»** takes it back; a cup that has not ended continues.

**Pilot numbers**: `php artisan cups:pilot-report --since=2026-12-01` (add `--json` for the raw numbers). It prints the cups by
status; how many people opened an invitation and how many of them joined; how many participants played a round and how many left the
chat; how many rounds were played to the last task or ran out of time, and the average points; of those who played on day 1 or 2,
how many came back on day 3 or later; of the groups with a finished cup, how many published the next one within 14 days.

## Dashboard Widgets

| Widget | Who sees it | What it shows |
|---|---|---|
| Total Learners (Всего учеников) | admin, teacher | Learners visible to you (admin: all; teacher: active members of your groups) and how many were active in the last 7 days (`last_seen_at`). **Admin only**, a third tile: **Заблокировали бота: N** with «за 7 дней: M» — learners the bot cannot write to in private messages (blocked the bot, deleted the account, …; deleted learners excluded) and how many of them closed it in the last 7 days. Cached for 60 seconds and refreshed at once when a learner blocks or unblocks the bot. A jump of *M* after a wave of reminders or league results means the messages annoy; the list behind it is **Learners → filter Bot unreachable** |
| Exams Last 30 Days (Экзаменов за 30 дней) | admin, teacher | Number of exam sessions in the past month |
| Activity Chart (Активность тренировок за 30 дней) | admin, teacher | Line chart of **repetitions per day** over the last 30 days: how many cards were answered in training sessions that day (the dataset is called «Повторений»). It is not the number of learners: a learner who answers 30 cards counts 30. Admin: all sessions, including personal practice; teacher: group trainings of their own groups only |
| Top Learners (Лучшие ученики за 30 дней) | admin, teacher | Top 10 learners by reviews in group trainings (last 30 days; a learner's personal practice is never counted for teachers) |
| Hardest Words (Самые трудные слова за 30 дней) | admin, teacher | Top 20 words with lowest accuracy |
| Pro subscriptions (Подписки Pro) | **admin only** | *Pro learners* — learners whose effective plan is Pro right now (own or sponsored, each counted once), with the split "own subscriptions / welcome trials / sponsoring organizations" (the trials, **пробных**, are a figure of their own and are not part of "own"); *Pro ending in 7 days* — own and organization subscriptions whose paid access ends within a week (for an auto-renewing provider: the end of the grace period) |
| Onboarding funnel — 7 days (Первичная настройка — 7 дней) | **admin only** | Learners who started onboarding in the last 7 days (`onboarding.started`), how many of them have completed it (`onboarding.completed`) and the conversion %. Distinct learners; a learner who started earlier and finished this week is not in the cohort |
| Organizations — members / seats (Учебные центры — места и очередь) | **admin only** | Per organization: active groups, **members** (distinct learners with an active membership in an active group of the organization; deleted learners are not counted), **seats** (`seats_limit` of the organization's live subscription; empty when none was set) and whether it is sponsoring Pro |
| SM-2 vs FSRS — 28 days (SM-2 и FSRS за последние 28 дней) | **admin only** | The SRS A/B, one figure per algorithm (`SM-2 / FSRS`, from `training_reviews.scheduler`): *pass rate of due cards* (graduated cards answered 3+ out of 5), *reviews per graduated word* (fewer at the same pass rate means FSRS is more efficient), *D7 retention by bucket* (learners who signed up 28–7 days ago and still studied 7+ days after signing up). `—` = no data yet; with `FSRS_ROLLOUT_PERCENT=0` and no manual switches the FSRS side stays empty. A fourth tile, *Honesty of self-grading* (Честность самооценки), is the share of wrong answers in four-option and typed exercises (last 28 days) that came right after the learner had rated the same word «Легко» (`review.self_grade_mismatch` events / wrong objective answers); a high share means learners overrate themselves. Cached for 10 minutes |
| Revenue, last 30 days (Выручка за 30 дней) | **admin only** | One figure per currency, **UZS and XTR are never added together**. *Revenue* = the charges and renewals of the last 30 days (by payment time) that are still `succeeded`, i.e. gross minus the `refunded` ones; the line below shows the number of payments, the gross and the refunded amount. Failed events and the `refund` bookkeeping rows are not counted; a charge older than 30 days that is refunded today does not change this figure |
| Payment webhook errors, last 24 h (Ошибки вебхуков оплаты за 24 часа) | **admin only** | *Failed payments* — ledger rows recorded as `failed` in the last 24 hours (by provider); *Canceled provider transactions* — Payme / Click transactions canceled in that time (a customer closing the page also cancels, so only a spike matters). Any failed payment deserves a look: open **Payments → Status: failed**. *Double discounts* — orders paid in the last 24 hours with the red **Double discount** badge (**Payment orders → filter Double discount**); normally 0. *Double Stars subscriptions* — orders paid in the last 24 hours with the red **Double Stars subscription** badge (**Payment orders → filter Double Stars subscription**); normally 0 |
| Caravan — 7 days (Караван — 7 дней) | **admin only** | Game runs started in the last 7 days (all kinds, abandoned included), distinct learners who played, and their share among the learners active in 7 days (`last_seen_at`), plus runs per player a day, paywall-to-payment conversion and right answers in cards (players vs others). Cached for 5 minutes; see *Caravan game* above |
| Learning centers — path to the first result (Учебные центры — путь до первого результата) | **admin only** | Per center, the time from its creation (`organizations.created_at`) to **the first group link** (the earliest `organization.linked_group` audit entry — a group linked without an audit entry, e.g. seeded or by SQL, leaves it «ещё нет»), to **the first assignment created** (`assignments.created_at`) and to **the first assignment completed by a learner** (the earliest `assignment_results.completed_at` of the center's assignments). An unlink or a closed assignment does not undo a step. The description shows the **median** of each step over the centers that reached it («N из M») and how many centers have **no completed assignment** yet; those come **first, the oldest on top** (the ones to walk through with the teacher), then the others, the slowest first. Cached for 10 minutes |
| Exercise formats — 7 days (Форматы заданий — 7 дней) | **admin only** | The share of each exercise format (`training_reviews.exercise`: card, choice of translation, reverse, by ear, spelling, gap, new-word check) among the cards **answered** in the last 7 days — overall and by the learner's interface language, «12,5 % (45 из 360)». A card shown and left without an answer is not stored and not counted. If a format (audio) is much rarer in one language, check the audio coverage (`audio:coverage`) and the learners' sound settings first. Cached for 10 minutes |

The *admin only* widgets show platform-wide data: a teacher never sees them (they are not on the dashboard and
cannot be opened directly; an inactive admin gets the same). The seat limit is informational in
this part of the panel (enforcement belongs to the organization-membership work, 2B): it is filled when the
subscription has a tier — chosen in Grant Pro or bought online — and empty otherwise; members are derived from group
membership.

The Pro and funnel figures are cached for 2 minutes and the SM-2 / FSRS comparison for 5, so a new subscription, event or
review may take up to that long to show up (and one more open of the dashboard: past its time a figure is still shown once
while it is recomputed in the background, as described below). The funnel reads `product_events` through the `(name, occurred_at)` index; events older than the retention period
(`PRODUCT_EVENTS_RETENTION_DAYS`, 400 days) are pruned and do not affect a 7-day window.

**Every other figure of the dashboard is cached too** (docs/19 K1, docs/20 F5): the learner counts and the exam tiles for 2
minutes, the activity chart, top learners and hardest words for 5, the league and organization tables for 1-2. A figure past
its time is still shown once while it is recomputed in the background, so the next open is fresh; opening the dashboard never
waits for the heavy queries. A teacher's figures are cached separately from the admin's and from other teachers' and follow
the teacher's groups at once. **Money is not left to the timer:** *Revenue* and *Payment webhook errors* are recomputed right
after a payment, a renewal, a refund or a provider's cancel is saved. The exception is the three anomaly tiles of the webhook
widget that count **payment orders** (*Double discounts*, *Tier mismatches*, *Double Stars subscriptions*): an order is flagged by
the order itself, not by a payment row, so they follow the timer and may take up to a minute (and one more open of the dashboard) to show a
new flagged order. The widgets no longer refresh themselves every 5
seconds; reload the page to see new numbers. The dashboard of a learning center (`/org`) caches its tiles for 90 seconds and
drops them when a member joins, leaves or gets a seat, when a group is linked or unlinked, and when the subscription changes.

---

## Exam Logs

Open **Learning → Exam Logs** (Обучение → Экзамены) to see every exam session, its group, lesson, status, dates, participant count, and answer count. Open a session for two read-only drilldowns:

- **Learner results** — score, correct/answered totals, total response time, and rank.
- **Per-word answers** — learner, word, selected and correct translations, correctness, score, and server-measured response time.

Teachers see only exams from their assigned groups; administrators see all groups.

---

## Telegram Bot Configuration

### Register the webhook (once after deploy)
```bash
php artisan telegram:set-webhook
```

### Command menu and the «Muhrla» button (once after deploy)
```bash
php artisan telegram:setup-bot
```
Sets the list of bot commands that Telegram shows after «/» (in private chats: `/today`, `/settings`, `/language` — «Язык / Til» —, `/invite`, `/pro`, `/promo`, `/delete_account`, `/help`; Russian and Uzbek; private chats and group chats have
their own lists; in a group the teacher's commands `/start_training`, `/start_exam`, `/close_exam` are shown to the group
administrators only, every other member sees `/help`; a teacher who is not an administrator of the group types the
command by hand) and the permanent menu button captioned with `APP_BRAND` (**«Muhrla»** by default) that opens the Mini App at `{TWA_BASE_URL}/twa/`.
Telegram accepts the button only for an https address: with any other address the command warns and skips the button
(the command list is still set). It is safe to repeat — run it again after a deploy that changes the bot's commands.
Without it the «/» menu stays empty. See `docs/VPS_DEPLOY_GUIDE_RU.md` for the BotFather side (Main Mini App).

### Product name (brand)

What people see is called **Muhrla**, the paid plan **Muhrla Pro** (renamed from LexiFlow on 25.11.2026, docs/36 §5).
The name lives in its own keys, not in `APP_NAME`:

| Key | Default | Where it shows |
|---|---|---|
| `APP_BRAND` | `Muhrla` | the bot menu button (`telegram:setup-bot`), the public site (header, `<title>` of the legal pages, `og:site_name`), `/billing/return`, the 2FA pages, the letters (header, footer, signature) and the default sender name (`MAIL_FROM_NAME`) |
| `APP_BRAND_PRO` | `Muhrla Pro` | the name of both panels (`/admin`, `/org`) |
| `APP_BRAND_LOGO` | empty | a path to a PNG logo for the share cards (docs/36 A2); empty = the text name |
| `VITE_BRAND` | `Muhrla` | the Mini App: `<title>` and the screen opened outside Telegram; read at **build** time of `resources/twa` |

The texts of the bot, the reminders, the site and the Mini App (`lang/{ru,uz}`, `resources/twa/src/i18n/{ru,uz}.ts`)
carry the word itself. A new name is one replace there plus these env values; the guard tests
(`tests/Feature/BrandTest.php`, `resources/twa/src/__tests__/brand.spec.ts`) fail while the old word is left in a text.
After changing a key: `php artisan config:cache`, `php artisan telegram:setup-bot` (menu button), rebuild the Mini App
for `VITE_BRAND`, and in BotFather the bot's display name, description, short description and the Mini App name.

**Do not rename** with the brand (they are technical and changing them breaks things):

- `APP_NAME` — it derives `REDIS_PREFIX` (queues, locks, cache) and the backup folder `storage/app/private/<APP_NAME>`;
  changing it on a live server loses queued jobs and locks.
- `REDIS_PREFIX`, `CACHE_PREFIX`, `SESSION_COOKIE` — new values drop the cache and log everybody out of the panels.
- `TWA_JWT_ISS` — every Mini App token in flight becomes invalid.
- The bot username (`@…lexiflow_bot`): old `t.me/<bot>?start=ref_…` links would stop working; a new username is a new bot.
- The domain, the nginx / docker / database names, the PHP namespaces and packages, the `localStorage` keys of the Mini
  App (`lexiflow:*` — learners would lose their settings), the practice file format `lexiflow-practice/1`, the panel CSS
  id `lexiflow-panel`.
- The 2FA issuer of the authenticator apps stays `APP_NAME`: already enrolled admins keep their entry; signing in is not affected.

### Remove the webhook
```bash
php artisan telegram:set-webhook --delete
```

### Required `.env` values
```env
TELEGRAM_BOT_TOKEN=          # Bot token from @BotFather
TELEGRAM_URL_SECRET=         # Random hex string (openssl rand -hex 24)
TELEGRAM_HEADER_SECRET=      # Random hex string (openssl rand -hex 24)
TELEGRAM_WEBHOOK_URL=        # Your public HTTPS domain
```

---

## Backups

Backups are scheduled automatically:
- `01:00` — clean old backups
- `01:30` — run backup
- `02:00` — monitor backup health

### Manual backup
```bash
make backup
# or in production:
docker compose -f docker-compose.prod.yml exec -T app php artisan backup:run
```

Backup files are encrypted with `BACKUP_ARCHIVE_PASSWORD`, verified after creation, and stored in `storage/app/private/<APP_NAME>/` (`local` disk) and/or in the off-site Cloudflare R2 bucket (`backups` disk, `BACKUP_DISKS=local,backups`); every 6 hours, database only. Setup and restore: docs/DEVOPS_GUIDE.md §11.1. Keep that password in a separate secret store; it is required for restore.

### Restore from backup
1. Extract the `.zip` backup file.
2. Inside you find a `.sql` dump of the PostgreSQL database.
3. Restore with:
```bash
psql -U lexiflow -d lexiflow < dump.sql
```

---

## Security Checklist

| Item | Status |
|---|---|
| `APP_DEBUG=false` in production | Must be set in `.env` |
| `APP_KEY` is unique | Generated with `php artisan key:generate` |
| 2FA enabled for admin account | Setup on first login |
| Webhook secrets set | `TELEGRAM_URL_SECRET` + `TELEGRAM_HEADER_SECRET` |
| IP allowlist in production | Set `TELEGRAM_IP_ALLOWLIST_ENABLED=true` in `.env` |
| HTTPS configured | Via Certbot (see DevOps guide) |
| Database backups running | Verify in backup monitor emails |
| Backup archive encryption | Set a unique `BACKUP_ARCHIVE_PASSWORD` of at least 32 random bytes |

---

## Frequently Asked Questions

**A teacher says the bot ignores their commands.**
Check: (1) group status is `active`, (2) teacher is linked to the group, (3) teacher's `telegram_user_id` is correct.

**"Stage not found" error when starting training.**
The requested stage/lesson hasn't been imported yet — or it exists in a different course. The teacher commands look
for the stage number in the **course of the group** (group record → Course; empty = the `default` course).

**A learner says they paid but have no Pro.**
Open **Billing → Payments** (Оплата → Платежи) and search by the charge id (from the receipt / Telegram) or filter by the learner's subject.
`succeeded` + an active subscription (**Subscriptions**) means access is there (ask the learner to reopen the app; the
plan cache is dropped on payment). A `failed` row means the money arrived but could not be credited (see the raw payload
and **Payment orders** for the reason: expired order, amount mismatch): fix it by granting Pro (**Grant Pro**) or refund
the payment, and tell DevOps if it looks systematic. No row at all: the provider's webhook did not reach us (DEVOPS_GUIDE §17).

**A learner says "you are busy with another battle", or a battle never ends.**
Almost always the scheduler is not running: `practice:battles-sweep` (every minute) is what ends a match that both players left and frees the learners when neither of them comes back (a player who opens the match again ends it the same way at once) (see *Practice tasks → Battle 1-on-1 → A match that "hangs"*). Check `/health/ready`, `php artisan schedule:list` and the cron entry; the learner can also open «Идёт баттл» in Friends and leave the match (✕).

**Admin panel shows a blank page after login.**
Run `php artisan optimize:clear` (or `make cache-clear`) to clear cached views.

**How do I reset the 2FA for an admin?**
Via database:
```sql
UPDATE users SET two_factor_secret = NULL,
                 two_factor_recovery_codes = NULL,
                 two_factor_confirmed_at = NULL
WHERE email = 'admin@local';
```
Then the user goes through the 2FA setup flow again on next login.
