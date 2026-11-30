# Объявления из `/admin`: рассылка новости и пересылка поста канала — проект и план задач

Документ architect'а · 30 ноября 2026 года. Статус: **проект; ядро (§6 «Реализовано») написано в той же задаче, обвязка `/admin` — задачи coder'а (§9).** Решения владельца (получены 30.11.2026, не пересматриваются): получатели — личные чаты учеников **и** Telegram-группы с ботом, галочками в каждом объявлении; для ЛС — фильтры аудитории ровно как у опросов; пост канала по ссылке — **пересылается** (`forwardMessage`, с шапкой «Переслано из…»), бот должен быть администратором канала; своё объявление — текст ru + uz, необязательная картинка, одна необязательная кнопка-ссылка (подпись ru/uz + URL); у пересланного поста кнопки нет.

Соседние документы: [35 §1 — опросы в боте](35_POLLS_REGIONS_PHRASES_RU.md) (механика рассылки, которую повторяем), docs/34 §4в (спецификация отправителей: 403/429, `DmReachability`), docs/33 §2.1 и §4.6 (группы: `bot_status`, миграция в супергруппу). Перед обвязкой координатор переносит §3 в docs/03 (таблицы 2.80–2.81) и §4 в docs/04 / ADMIN_GUIDE (задача B0).

Обозначения: **C** — coder, **A** — architect, **коорд.** — координатор.

---

## 1. Что есть в коде и что переиспользуется

| Что | Где | Для объявлений |
|---|---|---|
| Рассылка опроса без дублей | `PollDeliverySender`, `PollLauncher`, `SendPollBatchJob`, `PollSweeper` (docs/35 §1.6а, §1.6в) | **Образец один в один**: аренда пачки `FOR UPDATE SKIP LOCKED`, условный шаг `pending → sending`, цепочки по слотам с `ShouldBeUniqueUntilProcessing`, `reserveGlobalBelow`, 429 → `retry_after`, sweep `sending → unknown`, срок 24 ч, `halt` при пропавшей картинке. Код **не выносится** (§2.1), опросы не трогаются |
| Аудитория ЛС | `PollAudienceQuery::for()/count()/reachableSql()`, `PollAudience` | **Переиспользуются как есть** (одно определение «можно написать» для вставки и для шага к `sending`). Снимок аудитории хранится в `broadcasts.audience` в том же виде |
| Группы с ботом | `telegram_groups` (`status` pending/active/disabled, `bot_status` из `my_chat_member`, `meta.locale`), `GroupBotRemoval` (403 → `disabled`), `GroupChatMigrator` + `IrazasyedTelegramClient::followingMigration` (миграция в супергруппу повторяет отправку в новый чат один раз), `LocaleResolver::forGroup()` | Отбор получателей-групп (§4.2), 403 в группе, язык группы |
| Клиент Telegram | `sendPhotoMessage(PhotoSource)`, `sendTextMessage` → `SentMessage{messageId, photoFileId}`; `getChatMember`; 429 → `TelegramRateLimitedException`; 403 / «chat not found» → `TelegramForbiddenException` | Нет `forwardMessage` и `getChat` — добавлены (§5.1) |
| Бюджет бота | `TelegramMessageRateLimiter::reserveGlobalBelow(15)` — один Lua на проверку и `INCR`, рассылка встаёт при отказе обычному отправителю | Используется как есть; **общий потолок на все массовые рассылки** (§2.2) |
| Картинка | `PollEditor::IMAGE_DISK` (`local`), проверка типа/размера, `image_file_id` после первой отправки, `PollDeliverySender::pictureReadable()/refusesFileId()` | Тот же диск, каталог `broadcasts/`; `refusesFileId()` вызывается как статический помощник |
| Длина текста | `TelegramText` (UTF-16, 1 024 подпись / 4 096 текст) | Как есть |
| Кнопки | `BotButtons::url()` + `keyboard($chatId, rows)` | Одна URL-кнопка |
| Аудит, права | `audit_logs`; `PanelDataScope::isAdmin()`, `PollPolicy`, `PollResource` не регистрируется в `/org` | То же для объявлений |

## 2. Ключевые развилки: выбрано / отвергнуто / почему

### 2.1. Новые таблицы `broadcasts` + `broadcast_deliveries`, параллельная реализация по образцу опросов

**Выбрано.** Две новые таблицы, получатель строки — `learner_id` **или** `telegram_group_id` (тестовая отправка — ни того ни другого), без токенов и голосов. Сервисы `App\Domain\Broadcasts\Services` повторяют `PollLauncher`/`PollDeliverySender`/`PollSweeper`/`PollPruner` строка в строку там, где логика совпадает; общего кода **не вынесено**.

Почему не обобщили опросные таблицы: `poll_deliveries` несёт `token`, `draft`, `answered_at`, CHECK «не тест ⇔ есть ученик», и каждый шаг голоса читает её по токену; добавлять туда `telegram_group_id` и `kind` — менять CHECK, частичный индекс и `PollVoteService` на живой функции ради того, чтобы объявление хранилось рядом с опросом. Отдельная таблица без лишних колонок дешевле и безопаснее.

Почему не вынесли общий «движок рассылки» сейчас: общие части (аренда, шаг к `sending`, итог строки, sweep) — это 6–8 SQL-операторов с именами таблиц и колонок внутри; абстракция потребовала бы переписать `PollDeliverySender` и переоткрыть все гонки O3 на ревью. Два потребителя — рано (правило трёх). Если появится третий (например, персональные уведомления об оплате пачками) — выносить `BulkSender` с параметрами таблиц, тогда и опросы переводить на него отдельной задачей с теми же тестами гонок.

Отвергнуто: один `kind` в `polls` («опрос без вариантов») — путает итоги и голоса; одна таблица `outbound_messages` для всего — переписывание опросов.

### 2.2. Общий бюджет бота при одновременных опросе и объявлении

**Выбрано: существующего счётчика хватает, запрет двух запусков не нужен.** `reserveGlobalBelow(15)` считает **все** отправки секунды (фоновые + учтённые ответы) одним атомарным Lua: сколько бы массовых рассылок ни шло, вместе они не перешагнут 15/с, и все вместе встают на 2 с после любого отказа обычному отправителю. Обычным остаётся ≥ 10/с всегда. Два одновременных массовых потока просто делят 15/с между собой.

Что ещё важно знать: очередь `low` в проде обслуживает **один** воркер (`--queue=low,tts`, docker-compose.prod.yml), поэтому `polls.workers = 2` и `broadcasts.workers = 2` — это 4 цепочки, которые чередуются на одном процессе по 30 с (`batch_seconds`); реальный темп — одно сообщение за раз, 10–15/с при простое бота. Одновременный опрос и объявление удлиняют оба примерно вдвое, TTS в это время ждёт. Рекомендация в ADMIN_GUIDE: не запускать второе, пока первое `sending`; жёсткого запрета нет (владелец может захотеть срочную новость во время опроса).

Отвергнуто: запрет запуска при любом `sending` опросе/объявлении (блокирует срочное оповещение); отдельный счётчик для объявлений (два потолка по 15 = 30/с массовых, обычным ничего не остаётся).

### 2.3. Группы-получатели

**Выбрано.** Группа получает объявление, если `telegram_groups.status = 'active'` **и** `bot_status` не `left`/`kicked` (`NULL` — старые строки до K2 — допускается). Одно определение — `BroadcastGroupQuery::eligibleSql($alias)` — и для вставки при запуске, и для шага к `sending` (группа отключена между запуском и отправкой → строка `skipped` `unreachable`). Один `chat_id` копируется в строку доставки при вставке.

- **403 / «bot was kicked» / «not a member» / «chat not found»** (`TelegramForbiddenException`) → строка `forbidden` с причиной, группа → `GroupBotRemoval::disable(…, 'broadcast')` (`status = disabled`, как у всех групповых отправителей docs/34 §4в п. 3).
- **Миграция в супергруппу** (400 `migrate_to_chat_id`) обрабатывает клиент: строка `telegram_groups` переезжает на новый `chat_id`, отправка повторяется в новый чат один раз (первая была отказана, дубля нет). Отправителю это не видно; `broadcast_deliveries.chat_id` остаётся старым — он больше не нужен (одна строка на группу).
- **Боту запрещено писать** (400 «have no rights to send a message», `CHAT_WRITE_FORBIDDEN`, «not enough rights») → обычный отказ строки: `failed` + `http_400`, группа **не** отключается (бот в чате, его просто замьютили).
- **Лимит на группу** (20 сообщений/мин): объявление шлёт в группу одно сообщение, отдельный темп не нужен. 429 из группы ставит паузу только этому чату (клиент), строка возвращается в `pending`, остаток аренды освобождается, преемник приходит через `retry_after` — та же ветка, что у ЛС (§4.4). Отвергнуто: «пропустить группу и продолжить» (строка с живой арендой зависала бы до `lease_seconds`).
- **`pending`-группы** (бот добавлен, в `/admin` не активированы) **не получают**: платформа их не приняла, слать туда новости — спам в чужой чат. Вопрос владельцу В1.

### 2.4. Пересылка поста канала

**Разбор ссылки** — чистый класс `PostLink::parse()` (юнит-тесты):

| Ссылка | `chat` | `message_id` | Примечание |
|---|---|---|---|
| `https://t.me/muhrla_news/123`, `t.me/muhrla_news/123?single`, `t.me/s/muhrla_news/123`, `telegram.me/...` | `@muhrla_news` | 123 | имя канала 5–32 символа `[A-Za-z0-9_]`, с буквы; `?single`, `?comment=…` отбрасываются |
| `https://t.me/c/1234567890/123` (приватный канал) | `-1001234567890` | 123 | `t.me/c/<внутренний id>/…` → `chat_id = -100<id>` |
| `t.me/c/123/45/678`, `t.me/name/45/678` (темы/треды) | как выше | **678** — последнее число | |
| `t.me/+abc`, `t.me/joinchat/…`, `t.me/name` без номера, `tg://…` | — | — | не ссылка на пост → `source_invalid` |

**Хранится:** `source_url` (как ввели), `source_chat` (`@name` или `-100…`), `source_message_id`; после удачной проверки — `source_chat_id` (числовой id из `getChat`): дальше пересылаем по нему, переименование канала не ломает рассылку.

**Проверка до запуска — обязательна и совпадает с тестовой отправкой** (`BroadcastTestSender::send`, запуск без `sent`-тестовой строки запрещён, как у опросов):
1. `getChat(source)` — канал существует и виден боту; отказ → `source_unavailable`; тип не `channel` → `source_not_channel` (из групп не пересылаем — там нет публичной ссылки с гарантией доступа).
2. `getChatMember(source, bot_id)` (`bot_id` — число до `:` в токене, `ChatMemberStatusCache::botId()`) — статус `administrator`/`creator`, иначе `not_channel_admin` с внятным текстом «Добавьте бота администратором канала». Решение владельца; поведение Telegram для публичного канала без прав **не проверено на живом боте** — требование админа снимает вопрос.
3. `forwardMessage(admin_chat, source, message_id)` — пост существует и пересылается. «message to forward not found» / «MESSAGE_ID_INVALID» → `source_missing`; «message can't be forwarded» (в канале запрещено сохранение контента) → `source_protected`.

**Пост удалён или канал пропал посреди рассылки** → остановка по образцу `halt` (`cancelled` без пользователя, аудит `broadcast.cancelled {reason}`, остаток `skipped` с кодом причины, один `report()`), не цикл до срока. Тонкость: у `forwardMessage` ответ 400 «chat not found» **не говорит, какой чат** — получатель (удалённый аккаунт) или источник. Поэтому на `chat_not_found` при пересылке отправитель один раз вызывает `getChat(source)`: канал жив → это получатель (`forbidden`, `DmReachability::markUnreachable`); канал недоступен → `halt(source_unavailable)`, строка `skipped`, ученик **не** помечается. Дополнительный вызов API только на редком пути ошибки, не на каждой пачке.

**Альбом (media group).** Ссылка указывает на одно сообщение; `forwardMessage` перешлёт **только его** (у первого элемента — с подписью). Пересылка всего альбома требует `forwardMessages` со списком id, которых в ссылке нет. **Не проверено на живом боте**; рекомендация в ADMIN_GUIDE — новости для пересылки публиковать одним сообщением (одно фото + подпись). Вопрос В2.

**Кнопки у пересланного поста нет** — `forwardMessage` не принимает `reply_markup`; форма при `kind = forward` скрывает текст, картинку и кнопку; `BroadcastLauncher` отказывает `button_forbidden`, если кнопка всё же задана.

### 2.5. Текст без `parse_mode`

**Выбрано: plain text, как у опросов.** Ничего, что напечатает администратор, не станет разметкой; `https://…` и `@username` Telegram делает кликабельными сам; на обоих языках длина проверяется в UTF-16 (`TelegramText`). Отвергнуто: HTML-подмножество (нужен санитайзер; одна незакрытая `<b>` — и каждая отправка рассылки отказана 400); MarkdownV2 (экранирование `.`, `-`, `!` в живом тексте — источник отказов). Если жирный заголовок понадобится — отдельная задача: безопасный `TelegramHtml::escapeAndAllow(['b','i','a'])`, вопрос В3.

### 2.6. Не больше одного раза и страница статуса

Как у опросов (docs/35 §1.6а п. 1): единственность решает `UPDATE … SET status='sending' WHERE id=? AND status='pending' AND <объявление sending> AND <получатель доступен>` прямо перед вызовом Telegram; упавший после него воркер оставляет `sending`, `broadcasts:sweep` через 15 минут делает `unknown` без повтора. Тестовая отправка — тот же путь (`sending` до вызова, итог после).

Страница статуса (`BroadcastReport::totals()`, один `GROUP BY (learner_id IS NOT NULL), status`): по ЛС и по группам отдельно — получателей, отправлено, пропущено (`skipped`), заблокировали бота / бот удалён из группы (`forbidden`), ошибок (`failed`), неизвестно (`unknown`), ещё ждут (`pending` + `sending`). После `broadcasts:prune` строки удалены — числа берутся из снимка `broadcasts.totals`, записанного перед удалением.

### 2.7. Язык получателя

Ученику — `interface_locale` на момент вставки (`PollMessenger::locale()`: `ru`/`uz`, иначе `ru`). Группе — `LocaleResolver::forGroup()`: `meta.locale`, если задан в `/admin` → Telegram-группы; **иначе язык платформы по умолчанию (`localization.default` = `ru`)** — то же правило, по которому группа получает приветствие, карточки кубка и караван. Отвергнуто: язык большинства участников (лишний запрос на группу ради редкого случая, и результат менялся бы от недели к неделе); оба языка одним сообщением (вдвое длиннее, подпись 1 024 не вмещает). Правило записать в docs/04 (B0).

### 2.8. Хранение, prune, аудит, права

- `audit_logs`: `broadcast.launched` (meta: `audience`, `to_learners`, `to_groups`, `kind`), `broadcast.cancelled` (meta: `from`, при остановке «изнутри» — `reason`).
- Только платформенный администратор (`BroadcastPolicy` по образцу `PollPolicy`; в `/org` ресурс не регистрируется).
- `broadcasts.finished_at` ставится при `sending → sent` и при остановке; `broadcasts:prune` (ежедневно 04:05) через `broadcasts.retention_days` = **180** дней от `finished_at` пишет `totals` и удаляет строки доставок порциями по 5 000 (без `DELETE … WHERE id IN (SELECT … LIMIT)`, см. docs/35 §1.6б); сам `broadcasts` остаётся с числами. Осиротевшие файлы `broadcasts/` старше суток удаляются той же командой. 180, а не 365: в строках нет ответов, только факт доставки.

## 3. Модель данных

Миграции `2026_11_30_100001_create_broadcasts_table`, `2026_11_30_100002_create_broadcast_deliveries_table`, обе с `down()`, PG и sqlite.

**`broadcasts`**

| Колонка | Смысл |
|---|---|
| `id`, `title varchar(120)` | внутреннее название |
| `kind varchar(10)` | `message` (своё объявление) / `forward` (пост канала) |
| `text jsonb null` | `{ru, uz}`, оба обязательны при `message`; ≤ 1 024 UTF-16 с картинкой, ≤ 4 096 без |
| `image_path varchar(255) null`, `image_file_id varchar(255) null` | как у опросов; каталог `broadcasts/` диска `local` |
| `button jsonb null` | `{label: {ru, uz}, url}`; подпись ≤ 40, `url` — `http(s)` до 1 000 символов; только при `message` |
| `source_url varchar(255) null`, `source_chat varchar(64) null`, `source_message_id bigint null`, `source_chat_id bigint null` | источник при `forward` (§2.4) |
| `to_learners bool default true`, `to_groups bool default false` | галочки получателей; хотя бы одна |
| `audience jsonb` | снимок `PollAudience::toArray()` для ЛС |
| `status varchar(10)` | `draft` → `sending` → `sent`; `cancelled` из `draft`/`sending` |
| `launched_at`, `finished_at`, `created_by_user_id`, `launched_by_user_id` (FK users `nullOnDelete`) | |
| `recipient_count int null` | строк вставлено (ЛС + группы); `NULL` у `sending` = вставка не закончена (sweep продолжит) |
| `totals jsonb null` | снимок `BroadcastReport::totals()` перед prune |
| `timestamps` | |

PG CHECK: `status`, `kind`, `to_learners OR to_groups`. Индексов, кроме pkey, нет (десятки строк в год).

**`broadcast_deliveries`**

| Колонка | Смысл |
|---|---|
| `id`, `broadcast_id` FK `cascadeOnDelete` | |
| `learner_id` FK `cascadeOnDelete` null, `telegram_group_id` FK `cascadeOnDelete` null | ровно один из двух; у тестовой — оба `NULL` |
| `chat_id bigint` | `telegram_user_id` ученика / `chat_id` группы / Telegram администратора |
| `is_test bool`, `locale varchar(5)` | |
| `status varchar(10)` | `pending`, `sending`, `sent`, `skipped`, `forbidden`, `failed`, `unknown` |
| `message_id bigint null`, `sent_at`, `error_code varchar(40) null`, `claimed_at timestamp null` | как у `poll_deliveries` |

Индексы: `unique(broadcast_id, learner_id)`, `unique(broadcast_id, telegram_group_id)` (NULL различны — конфликтные цели двух вставок), `(learner_id)`, `(telegram_group_id)` (каскады), частичный `broadcast_deliveries_unsent_idx (broadcast_id, id) WHERE status IN ('pending','sending')`. PG CHECK: `status`; `(learner_id IS NOT NULL)::int + (telegram_group_id IS NOT NULL)::int = CASE WHEN is_test THEN 0 ELSE 1 END`.

Коды `error_code`: `unreachable`, `cancelled`, `stopped`, `expired`, `stuck`, `transport`, `http_<код>`, причины `TelegramForbiddenException` (`bot_blocked`, `not_started`, `user_deactivated`, `chat_not_found`, `forbidden`), причины остановки `image_missing`, `source_missing`, `source_protected`, `source_unavailable`.

## 4. Сценарии и правила

### 4.1. Создание (`/admin`, `BroadcastResource`, только админ)
Форма: название; вид (`message`/`forward`); при `message` — текст ru и uz, картинка (`FileUpload`, JPEG/PNG, `BROADCASTS_IMAGE_MAX_KB` = 5 120 КБ, диск `local`, каталог `broadcasts/`), кнопка (подпись ru/uz + URL, все три или ничего); при `forward` — ссылка на пост (разбор `PostLink::parse`, ошибка формы при `null`), поля текста/картинки/кнопки скрыты и очищены; галочки «Ученикам (личные чаты)» и «Группам с ботом» (хотя бы одна); при «Ученикам» — аудитория как у опроса. **Предпросмотр**: текст и кнопка на обоих языках; числа получателей — `PollAudienceQuery::count($audience)` и `BroadcastGroupQuery::count()` (по одному оператору). **Тестовая отправка себе** — обязательна до запуска (`BroadcastTestSender::send`), для `forward` она же проверяет канал (§2.4). После запуска меняется только название.

### 4.2. Запуск (`BroadcastLauncher::launch(Broadcast, User): bool`)
Одна транзакция под `broadcasts FOR UPDATE`: `draft → sending`, `launched_at`, снимок аудитории, `recipient_count = NULL`, аудит. Проверки (`BroadcastLaunchException`, ничего не пишется): `no_recipients`, `untested`, при `message` — `too_long` (пусто или сверх лимита в любом языке), `button_invalid`, `image_missing`; при `forward` — `source_invalid`, `button_forbidden`. Затем `fill()`: ученики диапазонами id по 2 000 (`PollAudienceQuery::for($audience, $launchedAt, $from, $to)`, `created_at ≤ launched_at`, `ON CONFLICT (broadcast_id, learner_id) DO NOTHING`), потом группы диапазонами id (`BroadcastGroupQuery::for($from, $to)`, язык — `LocaleResolver::forGroup`, `ON CONFLICT (broadcast_id, telegram_group_id) DO NOTHING`); каждый диапазон — своя короткая транзакция под `broadcasts FOR SHARE` (остановка видна следующему диапазону). В конце `recipient_count` и `startWorkers()` — `broadcasts.workers` (2) цепочек `SendBroadcastBatchJob(broadcastId, notAfter, slot)`, уникальных по (объявление, слот) до взятия воркером. Повторный запуск — `false`; упавшая вставка — `broadcasts:sweep` через 10 минут продолжает.

### 4.3. Сообщение
`message`: с картинкой — `sendPhotoMessage(chat, file_id | файл, text[locale], keyboard)`, без — `sendTextMessage`. Без `parse_mode`. Клавиатура — одна URL-кнопка (`BotButtons::url` → `keyboard`), в группе тот же вид. Первая удачная загрузка сохраняет `image_file_id`; отказ в самом `file_id` (`PollDeliverySender::refusesFileId`) — одна повторная загрузка, файл пропал → `halt(image_missing)`.
`forward`: `forwardMessage(chat, source_chat_id ?? source_chat, source_message_id)`; без кнопки.

### 4.4. Рассылка (`BroadcastDeliverySender::sendBatch(int $broadcastId, int $budgetSeconds): BroadcastBatchOutcome`)
Пачка `broadcasts.batch_size` (100): аренда (`claimed_at`, `FOR UPDATE SKIP LOCKED`, срок `lease_seconds` = 300 с) → на строку: слот `reserveGlobalBelow(broadcasts.send_per_second = 15)` (нет слота за `sync_wait_ms` — аренда возвращается, преемник через 1–5 с) → шаг к `sending` (условия: объявление `sending`; ученик `reachableSql` / группа `eligibleSql`) → Telegram → итог:
- ok → `sent`, `message_id`, `sent_at`;
- `TelegramForbiddenException`: ЛС → `forbidden` + `DmReachability::markUnreachable`; группа → `forbidden` + `GroupBotRemoval::disable`; при `forward` и `chat_not_found` — сначала `getChat(source)`: канал недоступен → `halt(source_unavailable)` (строка `skipped`, никто не помечен);
- 429 → строка в `pending` без аренды, остаток освобождён, преемник через `max(retry_after, globalRetryDelay)`;
- 400 про источник (`source_missing`/`source_protected`) → `halt`, строка и остаток `skipped`;
- другой 4xx → `failed` `http_<код>`, `report()`, дальше;
- транспорт/5xx → `unknown` `transport`, остаток освобождён, исключение (backoff задания), счётчики — в лог `broadcasts.transport_failed`.
Остановка посреди пачки видна в шаге к `sending`: уходит не больше одного начатого сообщения на цепочку. Срок — `broadcasts.ttl_hours` (24) от запуска: после него не шлём, sweep делает остаток `skipped` `expired`. Нет `pending`/`sending` (тестовые не в счёт) и вставка закончена → `sending → sent`, `finished_at`.

### 4.5. `broadcasts:sweep` (каждые 5 минут) и `broadcasts:prune` (04:05)
Как `polls:sweep`: `sending` старше 15 мин → `unknown` `stuck`; незаконченная вставка старше 10 мин → `fill()`; срок вышел → `expired`; `pending` есть и живой аренды нет → `startWorkers()` только слотам без ожидающего задания; остановленные за сутки с `pending` → `skipped` `stopped`; `sending → sent`. Prune — §2.8.

## 5. Интерфейсы (контракт для coder'а)

### 5.1. Клиент
```php
// App\Domain\Telegram\Contracts\TelegramClient — новые методы
public function forwardMessage(int|string $chatId, int|string $fromChatId, int $messageId): SentMessage;
//   403 / 400 «chat not found» → TelegramForbiddenException (чат получателя ИЛИ источника — см. §2.4); 429 → TelegramRateLimitedException;
//   прочее → TelegramApiException (isApiResponse() при 4xx; «message to forward not found» и т. п. — в описании)
public function getChat(int|string $chatId): ChatInfo;   // ChatInfo { int $id; string $type; ?string $title; ?string $username }
//   любой отказ → TelegramApiException (без отображения в Forbidden: это не отправка получателю)
```
Фейк тестов (`Tests\Support\FakeTelegramClient`): `forwards[]` (`chat_id`, `from_chat_id`, `message_id`, `message_id_sent`), `chats` (`chat_id → ChatInfo|Throwable`, по умолчанию канал), `failSends*` действует и на `forwardMessage`; `getChat` без записи в `chats` отвечает каналом с тем же id.

### 5.2. Домен
```php
App\Domain\Broadcasts\Support\PostLink::parse(string $url): ?PostLink   // { string $chat; int $messageId; bool $private; string $url }
App\Domain\Broadcasts\Support\BroadcastButton::from(mixed $button): ?BroadcastButton   // null = кнопки нет; InvalidArgumentException = задана с ошибкой
App\Domain\Broadcasts\Services\BroadcastGroupQuery::for(?int $fromId = null, ?int $toId = null): Builder<TelegramGroup>; ::count(): int; ::eligibleSql(string $alias): string
App\Domain\Broadcasts\Services\BroadcastMessenger::text(Broadcast, string $locale): string; ::keyboard(Broadcast, string $locale, int|string $chatId): ?array; ::fits(Broadcast): bool
App\Domain\Broadcasts\Services\BroadcastSourceChecker::check(Broadcast): PostLink   // getChat + admin; throws BroadcastLaunchException
App\Domain\Broadcasts\Services\BroadcastLauncher::launch(Broadcast, User): bool; ::cancel(Broadcast, User): bool; ::halt(int, string): bool; ::fill(Broadcast): ?int; ::startWorkers(int, CarbonImmutable): int
App\Domain\Broadcasts\Services\BroadcastTestSender::send(Broadcast, User, string $locale = 'ru'): BroadcastDelivery   // статус в строке; throws BroadcastLaunchException
App\Domain\Broadcasts\Services\BroadcastDeliverySender::sendBatch(int, int, ?CarbonImmutable = null): BroadcastBatchOutcome
App\Domain\Broadcasts\Services\BroadcastSweeper::sweep(): array; BroadcastPruner::prune(): array; ::pruneOrphanImages(): int
App\Domain\Broadcasts\Services\BroadcastReport::totals(Broadcast): array{learners: array{recipients:int, statuses: array<string,int>}, groups: array{…}, at: string}
App\Jobs\SendBroadcastBatchJob; команды broadcasts:sweep, broadcasts:prune; config/broadcasts.php
```
`BroadcastLaunchException::$reason`: `no_telegram`, `finished`, `untested`, `no_recipients`, `too_long`, `image_missing`, `button_invalid`, `button_forbidden`, `source_invalid`, `source_unavailable`, `source_not_channel`, `not_channel_admin`, `source_missing`, `source_protected`. Тексты — `admin.broadcasts.errors.<reason>` через `AdminErrors` (coder).

Правила формы по виду: `forward` — поля `text`, `image_path`, `button` запрещены (скрыты, сервер очищает), `source_url` обязателен и разбирается; `message` — `source_*` пусты, `text.ru` и `text.uz` обязательны, кнопка — все три поля или ни одного. После запуска сервер отказывает в правке всего, кроме `title` (`BroadcastEditException::LOCKED`, под `broadcasts FOR UPDATE`, как `PollEditor`).

## 6. Реализовано (A, 30.11.2026)

Миграции и модели (`Broadcast`, `BroadcastDelivery`, фабрики), enum'ы `BroadcastKind`, `BroadcastStatus`, `BroadcastDeliveryStatus`, `BroadcastLaunchException`, `BroadcastBatchOutcome`, `PostLink`, `BroadcastButton`, сервисы §5.2, `SendBroadcastBatchJob`, команды и расписание, `TelegramClient::forwardMessage/getChat` (боевой клиент, фейк, два анонимных клиента тестов), `ChatInfo`. Тесты: `tests/Unit/Broadcasts/PostLinkTest.php`, `tests/Unit/TelegramBroadcastMessagesTest.php` (клиент), `tests/Feature/Broadcasts/{BroadcastSchemaTest,BroadcastLaunchTest,BroadcastSendTest,BroadcastConcurrencyTest}.php` (последний — PG + pcntl, иначе пропускается, как `PollConcurrencyTest`).

**Бюджеты операторов (закреплены тестами, sqlite и PG):** пачка из n — 2 + 2n (объявление, аренда; шаг к `sending` и итог на строку), пустая пачка — 3 (объявление, аренда, завершение); предпросмотр групп — 1 оператор (учеников — 1, `PollAudienceQuery::count`); запуск с одним диапазоном учеников — 11 (блокировка, проверка теста, переход, аудит; границы id + блокировка/выборка/вставка диапазона; подсчёт, отметка; `refresh`), каждый следующий диапазон учеников или групп — +3 (+1 на границы групп); `totals` — 1. Гонки на PG (4 воркера на 60 получателей ЛС+группы, истёкшие аренды, остановка под нагрузкой, 4 одновременных запуска, 4 одновременных sweep на Redis) — зелёные на стенде PG 16 + Redis.

**Проверено дополнительно:** известный падающий `PollLaunchTest > it launches once…` — причина в тесте: `launched_at` зафиксирован на `2026-11-28 09:00:00`, а ученики создаются «сейчас», и фильтр `created_at ≤ launched_at` их отсекает (`recipient_count` 0). Лечится `travelTo` до создания учеников или относительным временем, как в `BroadcastLaunchTest`. Не исправлялось в рамках B1.

## 7. Вопросы владельцу

| № | Вопрос | Рекомендация |
|---|---|---|
| В1 | Слать ли в `pending`-группы (бот добавлен, в `/admin` не активирована) | Нет: только `active`. Если нужно — флаг «включая неактивированные» отдельной задачей |
| В2 | Пост-альбом: пересылается только одно фото по ссылке | Публиковать новости для пересылки одним сообщением; если альбомы нужны — задача на `forwardMessages` с ручным перечислением id |
| В3 | Нужно ли форматирование (жирный заголовок) в своём объявлении | Пока plain text; при необходимости — безопасное HTML-подмножество отдельной задачей |
| В4 | Срок хранения статусов доставки | 180 дней, затем числа остаются в `totals` |

## 8. Риски

- **Не проверено на живом боте:** `forwardMessage` (форма ответа SDK, `message_id` в ответе), `getChat` для `@username` и `-100…`, точные описания ошибок «message to forward not found» / «message can't be forwarded» / «chat not found» (по ним работают `halt` и разбор), поведение для публичного канала без прав админа, альбомы, 400 «have no rights» в замьюченной группе. Проверить на тестовой рассылке (задача B6).
- **Ошибочное `dm_blocked_at` при пропавшем канале** закрыто перепроверкой `getChat` на `chat_not_found` (§2.4); остаётся окно, если Telegram вернёт для исчезнувшего источника другую формулировку — тогда `failed`, а не `forbidden`, учеников не трогаем.
- **Один воркер `low`** — опрос и объявление чередуются; TTS ждёт. Не запускать два массовых потока подряд без нужды.
- **Массовые блокировки** — объявление «рекламнее» опроса; первую рассылку — на часть аудитории, следить за `forbidden`.
- **Длина uz-текста** — проверять в форме по обоим языкам (`BroadcastMessenger::fits`).

## 9. Задачи

| # | Задача | Кто | Definition of Done |
|---|---|---|---|
| B0 ✅ | docs/03 §2.85–2.86 (две таблицы по §3; номера 2.80–2.81 заняты таблицами кубка — взяты 2.85–2.86), docs/04 (правило языка группы §2.7, коды ошибок), ADMIN_GUIDE («Объявления»: как разослать, как переслать пост, что бот должен быть админом канала, не запускать во время опроса) | коорд. | docs согласованы с §3–§5 |
| B1 ✅ | Ядро: миграции, модели, enum'ы, клиент, сервисы, job, команды, тесты | **A** | §6 |
| B2 ✅ | `lang/{ru,uz}/admin.php`: `admin.broadcasts.*` (поля, статусы, кнопки, `errors.<reason>` для всех причин §5.2) | C | все причины `BroadcastLaunchException` имеют текст; `AdminErrors` их находит |
| B3 ✅ | `BroadcastEditor` (форма → сервис, по образцу `PollEditor`: проверки сервера, правила по виду §5.2, картинка на диск `local`/`broadcasts/`, запрет правок после запуска `LOCKED`, удаление картинки, если не используется) + `BroadcastPolicy` (активный админ; удаление — только черновик) | C | тесты: `forward` с кнопкой отклонён; `message` без uz отклонён; после запуска меняется только название; удаление черновика удаляет файл |
| B4 ✅ | `BroadcastResource` (`/admin`, Администрирование → «Объявления»): форма с переключателем вида, предпросмотр на двух языках с числами получателей (ЛС и группы), действия «Отправить себе» (с выбором языка), «Запустить» (диалог с числами), «Остановить», «Удалить черновик»; не регистрируется в `/org` | C | тест прав (`/org`, роль учителя); тест бюджета запросов списка (docs/20 §1, ≤ 6 и не растёт); запуск без тестовой отправки показывает `untested` |
| B5 ✅ | Страница статуса (`ViewBroadcast`): шапка по §2.6 для ЛС и групп отдельно, причины остановки (`broadcast.cancelled.reason` из аудита), ссылка на пост при `forward`; после prune — из `totals` | C | бюджет запросов страницы ≤ 5, не растёт с числом доставок |
| B6 | Проверка на живом боте: тестовая пересылка из публичного и приватного канала, бот без прав, удалённый пост, альбом, картинка по `file_id`, 429 на ~200 сообщениях, группа с замьюченным ботом | коорд. | §8 закрыт или уточнён в docs |

### Сделано в B2–B5 (coder, 30.11.2026)

- **B0.** docs/03: §2.85 `broadcasts`, §2.86 `broadcast_deliveries` (в проекте были «2.80–2.81» — заняты таблицами кубка), миграции 106–107; docs/04: B.5c (сообщение, пересылка, язык группы, какие группы получают, клиент), уточнён B.7; ADMIN_GUIDE: «Announcements in the bot»; docs/00: строка про docs/41.
- **B2.** `lang/ru/admin.php` → `admin.broadcasts.*` (заголовки, поля, виды, статусы, действия, уведомления, страница статуса `view.*`, причины остановки `view.reasons.*`, `errors.<reason>` для всех причин `BroadcastLaunchException` и `BroadcastEditException`). **Узбекского файла нет сознательно:** панель `/admin` русская, `lang/uz/admin.php` не существует (тест `AdminPanelLocalizationTest` «has no admin.php of its own in the other locales»). Полнота текстов — `AdminErrorTextsTest` (по константам обоих классов, области `broadcasts`).
- **B3.** `BroadcastEditor` (`create`/`update`/`delete`/`deleteImageIfUnused`), `BroadcastEditException` (`locked`, `title`, `kind`, `text`, `image`, `button`, `forward_content`, `source`, `recipients`, `audience`), `BroadcastPolicy` (активный админ; удалять только черновик; `run` — тест, запуск, остановка; `view` — страница статуса). `forward` с текстом, картинкой или кнопкой **отклоняется** (`forward_content`), а не молча очищается: форма скрытые поля не присылает. Аудитория — тем же `PollAudience`, проверка скопирована из `PollEditor` (общего кода нет, опросы не трогались).
- **B4.** `BroadcastResource` (+ `Pages\{List,Create,Edit}Broadcast`, `Support\BroadcastRunActions`), только `/admin` (папка `Filament/Resources`; в `/org` не регистрируется). Числа получателей — кнопка «Посчитать получателей» и диалог запуска (`BroadcastResource::recipientCounts`: `PollAudienceQuery::count` + `BroadcastGroupQuery::count`, по одному оператору, не на каждый ввод — как у опросов). Тестовая отправка — с выбором языка. Запуск/остановка ведут на страницу статуса.
- **B5.** `Pages\ViewBroadcast` (маршрут `/{record}/status`, ключ `view`), шаблон `resources/views/filament/pages/broadcast-status.blade.php`; `wire:poll.10s` только пока `sending`; причина остановки — из `audit_logs` (`broadcast.cancelled`, `meta.reason`; нет причины — «остановлено администратором»).
- **Бюджеты запросов** (закреплены `tests/Feature/Broadcasts/BroadcastAdminTest.php`, не растут с числом строк): список — **4** оператора при 10 и при 50 строках (потолок ≤ 6); страница статуса — **3** (объявление, один `GROUP BY` по доставкам, аудит остановки; у `sending` — 2) при 5 и при 120 доставках (потолок ≤ 5).

