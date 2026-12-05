# 07. Security — LexiFlow Pro

> Этот документ — и модель угроз, и чек-лист. Каждый пункт чек-листа **обязан** быть закрыт до продакшена.

## 1. Модель угроз (STRIDE-based, сокращённо)

| Поверхность | Угроза | Последствие | Меры |
|-------------|--------|-------------|------|
| Telegram webhook | Злоумышленник шлёт поддельные апдейты | Создание «экзаменов», спам, доступ к чужим группам | `{secret}` в URL + заголовок `X-Telegram-Bot-Api-Secret-Token` + hash_equals |
| TWA API | Подмена learner'а через поддельный `initData` | Доступ к чужим данным, накрутка рейтинга | HMAC-SHA256 валидация `initData` по boot-key, срок 24 ч, short-lived JWT |
| TWA API | IDOR (доступ к чужим сессиям) | Чтение/запись чужих ответов | Policy-checks: `sub` (learner_id) из JWT должен быть владельцем личной сессии или активным участником группы сессии (§5) |
| Admin panel | Brute-force пароля | Захват админки | Rate-limit login, mandatory 2FA для admin (через `filament/2fa` или `pragmarx/google2fa-laravel`) |
| Admin panel | XSS через импорт JSON | Угон админской сессии | Whitelist html/escape во всех полях, CSP заголовок |
| Admin panel | Privilege escalation через form-tampering | Teacher → Admin | Policy-based авторизация в Filament, не полагаться на hide-in-UI |
| Admin panel | CSRF | Принуждение админа выполнить действие | Laravel CSRF middleware (по умолчанию on) |
| Импорт JSON | JSON injection / large file DoS | Падение воркера, OOM | Лимит размера 2 MB, валидация схемы, парсинг в стриме при необходимости |
| Импорт JSON | XXE | N/A — JSON, не XML | — |
| БД | SQL injection | Полный компромат | Только Eloquent / Query Builder, запрет `DB::raw()` без bindings |
| БД | Данные learner'ов в clear text в логах | Утечка PII | Монитор логов: не писать full update из Telegram, отрезать `from.first_name`/`username` до `***` |
| Очереди | Unsafe unserialize в job payload | RCE | Не кладём в job полные модели; только IDs + примитивы |
| Практика (18.x, docs/16 §12) | Утечка правильных ответов в JSON/сети | Ученик читает ответ до проверки и «проходит» режим без знаний | Ожидаемые ответы, `pairs`, `correct_ids`, `accepted`, `expected`, `audio_path`, `word_id`/`version_id` живут **только** в серверном `snapshot` (jsonb); Resource — белый список через `PracticeModeHandler::project` плюс повторная очистка `PracticeSessionResource::NEVER_SHOWN` на любой глубине; разбор (`reveal`) приходит только **после** принятого ответа; контрактные тесты с запретными ключами (`CONTRACT_FORBIDDEN_PRACTICE_KEYS`) и проверкой, что текст чужих/следующих элементов не просачивается |
| Практика | Вывод ответа из идентификаторов и порядка | Правильный порядок/пара «читаются» по id | id элементов, фрагментов, вариантов и карточек пар — случайные 10 символов (`OpaqueId`), порядок показа — HMAC-перестановка от случайного seed'а, который **не хранится**; индексов, `word_id`, готовой таблицы пар в ответах нет; слово-вариант показывается строкой |
| Практика | IDOR: чужая сессия | Чтение/запись чужих ответов, чужого аудио | Все выборки с `learner_id = me` (владелец), `learner_id` не берётся из тела; чужой и несуществующий id дают один и тот же **404** `practice_session_not_found` (в отличие от 403 у тренировок: существование сессии не раскрывается); то же для аудио и `retry_of` |
| Практика | Подмена элемента / варианта / фрагмента / двойной ответ | Засчитать ответ чужого элемента, дубль фрагмента, повторную попытку | Все id проверяются по снимку (422 `unknown_element_id`); перестановка обязана содержать **все** фрагменты по разу (`invalid_answer_shape`); ответ на не текущий элемент — 409; `request_id` (uuid, обязателен) + unique `(session_id, request_id)` — повтор возвращает **первый** результат; состояние меняется только под `FOR UPDATE` строки сессии; время клиента (`time_spent_ms`) — телеметрия |
| Практика | Аудио диктанта — расшифровка из имени файла / прямой ссылки | Ответ диктанта в открытом виде | Озвучка фраз — на приватном диске `practice_audio` (`storage/app/practice-audio`), **nginx его не раздаёт**; имя `{sha1(version_id\|текст\|голос\|версия)}.mp3` не содержит текста; клип отдаёт только `GET …/audio/{element}` по непрозрачному id элемента, владельцу, с `Cache-Control: private, no-store` и `X-Content-Type-Options: nosniff`; Web Speech для диктанта запрещён (нужен текст на клиенте) |
| Практика | Накрутка запросов (перебор ответов, открытие сессий) | Нагрузка на БД, подбор | Лимитеры `twa-practice-open` 10/мин, `twa-practice-answer` 240/мин и `twa-practice-audio` 60/мин (оба вне `twa-api`); остальные маршруты практики — под общим `twa-api` 100/мин; ключ — `learner_id`; одна активная сессия на ученика — факт БД (unique `active_learner_id`); размеры входа ограничены (`answer.text` ≤ 200 символов, `order` ≤ 8 id по ≤ 16 символов, тело ответа ≤ 4 КБ, `request_id` — строго uuid) |
| Практика / админка | XSS и мусор из импортируемого контента | Угон админской сессии, разметка в заданиях | Строки заданий — untrusted: Filament экранирует, TWA выводит через `{{ }}` без `v-html`; при сохранении версии `strip_tags` + удаление управляющих символов (`PracticeContentValidator`); импорт ≤ 2 МБ и ≤ 300 заданий, формат `lexiflow-practice/1`, «всё или ничего», неизвестное поле — ошибка; публикует только админ (`PracticeItemPolicy`), «опубликовать сразу» — отдельное подтверждение при импорте |
| Практика | Практика меняет обучение | Накрутка серии, лиги, SRS | Практика не вызывает `TrainingFlowService`, `ReviewSubmissionService`, `CardPicker`, `DailyStatsService`, `StreakService`, `LeagueService`, `AchievementService`, `ChallengeService` и не пишет их таблицы; инвариант закреплён `PracticeIsolationTest` (контрольные суммы до/после полного прогона 4 режимов и баттла обоих игроков); из общих таблиц практика пишет только `product_events`, баттл — ещё маркер ЛС-приглашения в `notifications_log` (`type = battle_dm`). Наград за матчи и реванши нет, поэтому сговор двух аккаунтов ничего не накручивает |
| Баттл (18.6 / 18.6b, docs/16 §8, §12) | Утечка ответа соперника, очков раунда и правильного ответа до разбора | Игрок подсматривает чужой ответ или проходит раунд без знаний | Правильные ответы, `pairs`, `accepted`, `expected`, пути клипов живут только в `battles.snapshot`; `BattleRoundResource` — белый список через `project()` плюс очистка `NEVER_SHOWN` на любой глубине; пока раунд не разрешён, опрос и `BattleResource` несут лишь флаги `my_answered` / `opponent_answered`, `round.reveal = null`, а счёт растёт **при разрешении** раунда (в транзакции второго ответа или по дедлайну + грейс) — по счёту чужой вердикт не угадать; разбор (`reveal.correct`, ответ и очки соперника) приходит только после разрешения. `BattleContractTest` проверяет по всем статусам и режимам: запретные ключи снимка и тексты ответов, пояснений, переводов, путей клипов не встречаются ни в одном ответе до разбора |
| Баттл | IDOR: чужой матч | Чтение чужого раунда и счёта, действия в чужом матче, проверка, существует ли id | Каждая выборка сверяет участника (`Battle::involves`); чужой и несуществующий `{id}` дают один и тот же **404** `battle_not_found` — с одинаковым телом на всех маршрутах, включая аудио (`BattleHttpRulesTest`), без записи присутствия и без изменений матча; `learner_id` не берётся из тела; `battle_busy.details.battle_id` называет только матчи самого спрашивающего; `rematch_of` чужого матча — 404; `{id}` длиннее 18 цифр — 404 роутера, а не 500 |
| Баттл | Аудио будущих раундов, прямые ссылки на файлы | Диктант «решается» заранее, текст читается из имени файла | Клип отдаёт только `GET …/battles/{id}/audio/{element}` участнику по непрозрачному id элемента: раунд элемента ≤ `current_round` либо статус `room` / `countdown` (предзагрузка пяти клипов для «Готов» — звук текст не раскрывает); клип будущего раунда, чужой матч, неизвестный элемент и элемент без записи — один и тот же 404; `Cache-Control: private, no-store`, `nosniff`; диск `practice_audio` и имена файлов — как у соло (nginx не раздаёт, имя не содержит текста); 503 пути не раскрывает и матч не трогает |
| Баттл | Подделка `request_id` / `element_id` / номера раунда | Двойной зачёт, ответ на закрытый или чужой раунд, аннулирование матча чужим отчётом | `request_id` — строго uuid, хранится в нижнем регистре, unique `(battle_id, learner_id, request_id)` и `(battle_id, round, learner_id)`, поиск повтора — в пределах `learner_id = me`; повтор возвращает **первый** результат (и после конца раунда или матча), новый `request_id` на тот же раунд — 409 `answer_already_accepted`; `round` обязан быть текущим (`round_not_open`, `round_closed`); id вариантов, фрагментов и карточек — по снимку (422 `unknown_element_id`), перестановка — все фрагменты по разу, пары — биекция (`invalid_answer_shape`); `audio-failed` берёт только элемент этого матча с записью и **сам проверяет файл** — отчёт клиента матч не аннулирует. `request_id` строк `timeout` — случайный uuid v4 (18.6-fix): uuid5 от `battle:round:learner` клиент мог вычислить и прислать ответом на прошлый раунд — INSERT таймаута бился бы в unique `(battle_id, learner_id, request_id)`, опрос отдавал 500, дворник падал, а «застрявший» выигрывал по отсутствию соперника (docs/16 §2.7, Б1) |
| Баттл | Гонки: двойной тап, два приглашения одному адресату, `answer` ∥ дворник, `surrender` ∥ `answer` | Два живых матча, двойной зачёт раунда, двойная финализация | Состояние меняется только под `FOR UPDATE` строки `battles`; «один живой матч на ученика» — unique `battle_participants.active_learner_id` (нарушение → 409 `battle_busy`, проверок-в-PHP как источника истины нет); переходы по времени — одна идемпотентная функция `BattleClock::advance` под той же блокировкой (её вызывает опрос, действие или дворник — кто первый), событие пишет та транзакция, что сменила статус; транзакции баттла не блокируют `learners`, `friendships`, `courses` (порядок — docs/16 §9). `BattleConcurrencyTest`: 7 сценариев на PostgreSQL, без блокировки падают 5 из 7, два остальных держит unique |
| Баттл | Клиентское время, «затягивание» раунда, исчезновение | Ответ после дедлайна, остановка таймера, зависший матч | Дедлайны, `accepted_at` и грейс (`deadline_grace_ms` = 1500 мс) — серверные, клиентский таймер — отображение; раунд без ответа закрывается по `deadline + грейс` любым обращением участника и дворником (`timeout`, 0 очков); тишина игрока дольше `presence_grace_seconds` (30 с) — техническое поражение (оба пропали — `closed / both_absent`); присутствие игрока пишут только его собственные запросы (исключение — момент принятия, он ставит его обоим), чужой запрос присутствия не пишет; сдача требует `{confirm: true}` |
| Баттл | Спам приглашениями и ЛС другу, перебор | Нагрузка на БД и Telegram, раздражение друга | Только принявший дружбу, не сам себе, друг не заблокирован и имеет доступ к практике; один живой матч, встречное приглашение отклоняется (409 `battle_busy`); `twa-battle-invite` 5/мин и `twa-practice-open` 10/мин считают и отказанные попытки; срок приглашения 5 минут; ЛС — одно на приглашение (маркер `notifications_log`), для отклонённого, отозванного, принятого и просроченного приглашения оно не уходит, 403 Telegram → `dm_blocked_at`; опрос — свой бакет `twa-battle-poll` 90/мин вне `twa-api`, ответ ≤ 600 байт, без блокировок, пока ничего не назрело |
| Рефералка (2C.1, 2C.9) | Фарм наград: самоприглашение, старые аккаунты, массовые «друзья» | Бесплатный Pro | Друг засчитывается только после онбординга и активации (10 оценок за локальный день в окне 14 дней, по серверным `learner_daily_stats`), только для learner'ов, созданных этим `/start`; приглашённый по рефералу ничего не получает; пригласивший — по вехам 3 и 6 друзей (максимум 14 дней за всё время, книга `referral_milestones` с unique), коды `referral_code` непредсказуемы (8 символов, не id), ≥ 20 привязок за сутки → `flagged_at` и ручной ревью (audit) — docs/13 §7.1, §10 |
| Пробный Pro (2C.9) | Повторный пробный через «удалить аккаунт → зарегистрироваться снова», два пробных от параллельных `/start` + TWA | Бесплатный Pro | Книга `pro_trials` с unique HMAC-SHA256 от Telegram id (`APP_KEY`; сырой id не хранится и переживает purge), маркер только у строк, созданных новым кодом (старым не выдаётся), `learners` FOR UPDATE при решении — docs/13 §7.1 «Реализация 2C.9» |
| Инфра | Слабые секреты в env | Компромет | `.env` не в git, секреты через CI/CD secret store, ротация `APP_KEY` (перед ротацией записать старое значение в `BILLING_TRIAL_HASH_KEY`: иначе хеши книги пробного Pro станут недействительны и пробный откроется повторно), `TELEGRAM_WEBHOOK_SECRET` раз в 6 мес |
| Инфра | HTTP вместо HTTPS | MITM на TWA/webhook | Force HTTPS, HSTS (6 мес), Telegram webhooks **требуют** HTTPS |
| Зависимости | Уязвимости в composer / npm | RCE / supply chain | `composer audit` и `npm audit` в CI, Renovate/Dependabot, lockfiles в git |

## 2. Telegram Webhook — безопасность

### 2.1 Регистрация webhook
```bash
curl -X POST "https://api.telegram.org/bot${TOKEN}/setWebhook" \
  -d "url=https://lexiflow.example.com/telegram/webhook/${SECRET_IN_URL}" \
  -d "secret_token=${SECRET_HEADER}" \
  -d "allowed_updates=[\"message\",\"my_chat_member\",\"chat_member\",\"callback_query\",\"pre_checkout_query\"]"
```

Используем **два разных секрета**: один в URL, другой в заголовке, который Telegram подставляет сам. Docker-конфигурации nginx маскируют путь вебхука и параметры страницы возврата оплаты в access log, сохраняя метод, статус и время запроса.

`pre_checkout_query` (оплата Telegram Stars, docs/13 §4.1) проходит те же две проверки секретов и отвечается синхронно в запросе вебхука (`PreCheckoutResponder` → `StarsPreCheckoutGuard`): одно чтение заказа по `invoice_payload`, сравнение `from.id` с владельцем заказа, суммы и валюты — с `payment_orders` (сумма от клиента не принимается); чужому плательщику ничего о заказе не сообщается. Деньги зачитываются только по `message.successful_payment` того же вебхука через `PaymentApplier` (идемпотентность по `telegram_payment_charge_id`, docs/13 §10). `invoice_payload` (токен заказа) маскируется в логе апдейтов (`UpdateSanitizer`) и в админке (`PayloadMasker`).

### 2.2 Проверка на входе
```php
public function handle(Request $r, string $secret): Response
{
    abort_unless(
        hash_equals(config('telegram.url_secret'), $secret),
        404
    );

    abort_unless(
        hash_equals(
            config('telegram.header_secret'),
            $r->header('X-Telegram-Bot-Api-Secret-Token', '')
        ),
        403
    );

    // ограничиваем по IP диапазонам Telegram (опционально, жёсткое правило)
    // Актуальные диапазоны: 149.154.160.0/20 и 91.108.4.0/22
    if (!$this->isTelegramIp($r->ip())) {
        abort(403);
    }

    HandleTelegramUpdate::dispatch($r->all())->onQueue('high');
    return response()->json(['ok' => true]);
}
```

### 2a. Вебхуки платёжных провайдеров (docs/13 §4, §10)

Маршруты `/billing/webhook/*` — без сессии/cookies/CSRF (как `/telegram/webhook`), `throttle:billing-webhook` 120/мин per IP, тело ≤ 64 КБ, необязательный allowlist IP (`BillingIpAllowlist:<provider>`, адреса — из кабинета провайдера; чужой IP → 403 до аутентификации).

- **Payme (2A.4)** — `POST /billing/webhook/payme`: `Authorization: Basic base64("Paycom:" + ключ)`, пароль сравнивается `hash_equals` с `PAYME_KEY` и `PAYME_TEST_KEY` (оба сравнения выполняются всегда; пустой ключ не совпадает ни с чем). Неверно → **HTTP 200 + JSON-RPC `-32504`**, тело декодируется только ради эха `id` в ответе — до аутентификации и бизнес-логики (методы не вызываются, в БД ничего не пишется). Сумма берётся из `payment_orders` (несовпадение → `-31001`, ничего не пишется); транзакция идентифицируется `params.id` Payme, заказ — `account.order_id` = непредсказуемый `token`. Идемпотентность: `(provider, provider_transaction_id)` unique + `payments (provider, provider_event_id)` (`<id>:perform`, `<id>:cancel`) + блокировка строки заказа — повтор любого метода возвращает первый ответ, параллельная доставка сериализуется (`BillingConcurrencyTest`). Сбой инфраструктуры → HTTP 500 (`-32400`) без частичной записи.
- **Выключенный провайдер** (`PAYME_ENABLED` / `CLICK_ENABLED` = false) не отвечает по существу, даже если ключ задан: Payme → `-32504`, Click → ответ как на неверную подпись (`error: -1` с эхом полей запроса, чтобы состояние «выключен» не отличалось), без бизнес-логики и без записи в БД.
- Страница `GET /billing/return?order=<token>` показывает только статус заказа (без сумм, имён, подписки), `no-store`, `noindex`, 30/мин per IP: токен — capability плательщика, по нему нельзя ничего изменить.
- **Click (2A.5)** — `POST /billing/webhook/click/prepare|complete` (form-encoded): `sign_string = md5(click_trans_id + service_id + CLICK_SECRET_KEY + merchant_trans_id [+ merchant_prepare_id] + amount + action + sign_time)`; digest считается с нашими `CLICK_SERVICE_ID`/`CLICK_SECRET_KEY` и сравнивается `hash_equals` (как и `service_id`; пустой секрет не совпадает ни с чем). Неверно → **HTTP 200 + `error: -1`**, в БД ничего не пишется; `sign_string` и секрет не попадают ни в `provider_transactions.raw`, ни в логи (`SecretRedactor`). Сумма — строка UZS, переводится в тийины строковой арифметикой и сверяется с `payment_orders.amount` (≠ → `-2`); заказ — по непредсказуемому `merchant_trans_id` = `token`; чужой провайдер/нет заказа → `-5` без деталей. Идемпотентность: `(click, click_trans_id)` unique + `payments (click, <click_trans_id>:complete)` + блокировка строки заказа — повторный Complete отвечает как первый, параллельные сериализуются (`BillingConcurrencyTest`). Сбой инфраструктуры → HTTP 500 (`-7`) без частичной записи. См. docs/13 §4.3, docs/04 D.2.

## 3. TWA initData — HMAC валидация

Согласно [Telegram Web Apps Docs](https://core.telegram.org/bots/webapps#validating-data-received-via-the-web-app):

Пустой `TELEGRAM_BOT_TOKEN` = пустой ключ HMAC, поэтому `InitDataValidator` при пустом токене отказывает всегда (401 `not_configured`), а `/health/ready` в production падает (`checks.config`) при пустых токене бота, `TELEGRAM_URL_SECRET`, `TELEGRAM_HEADER_SECRET` или `TWA_JWT_SECRET` короче 32 байт.

Алгоритм:
1. Парсим `init_data` как query string в массив пар.
2. Извлекаем поле `hash`, остальные поля сортируем по ключу и склеиваем в `dataCheckString` через `\n`.
3. `secretKey = HMAC_SHA256("WebAppData", bot_token)`.
4. `calc = HMAC_SHA256(secretKey, dataCheckString)`.
5. `hex(calc) === hash` → валидно.
6. Проверяем `auth_date` — не старше 86400 секунд и не более чем на 30 секунд в будущем.

```php
<?php
namespace App\Support\Telegram;

final class InitDataValidator
{
    public function __construct(private string $botToken) {}

    public function validate(string $initData, int $maxAgeSeconds = 86400): array
    {
        parse_str($initData, $data);
        if (empty($data['hash']) || empty($data['auth_date'])) {
            throw new \DomainException('missing_fields');
        }

        $hash = $data['hash'];
        unset($data['hash']);

        ksort($data);
        $lines = [];
        foreach ($data as $k => $v) {
            $lines[] = "{$k}={$v}";
        }
        $dataCheckString = implode("\n", $lines);

        $secretKey = hash_hmac('sha256', $this->botToken, 'WebAppData', true);
        $calc = hash_hmac('sha256', $dataCheckString, $secretKey);

        if (!hash_equals($calc, $hash)) {
            throw new \DomainException('invalid_hash');
        }

        $age = time() - (int) $data['auth_date'];
        if ($age > $maxAgeSeconds) {
            throw new \DomainException('expired');
        }

        // user — JSON-string в data['user']
        $user = json_decode($data['user'] ?? '[]', true);
        if (empty($user['id'])) {
            throw new \DomainException('no_user');
        }

        return $user; // id, first_name, username, language_code, ...
    }
}
```

## 4. JWT для TWA

- Алгоритм: `HS256`.
- Payload (формат **v2**): `{ iss: 'lexiflow', sub: learner_id, v: 2, iat, exp }`. Группы в токене нет: learner один на все свои группы, доступ к сессии проверяется политиками по членству на каждом запросе (§5).
- `verify()` требует `v === 2` и `iss === 'lexiflow'`; токен без `v` (старый формат: `sub` = `students.id`, есть `gid`) или с другой версией → 401 `invalid_token`. Без версии `students.id` № 42 читался бы как `learners.id` № 42 — чужой аккаунт. Клиент по 401 сам вызывает `/auth` заново (`api/client.ts`), поэтому переход прозрачен. Претензия `v` остаётся для будущей смены формата.
- Срок: 15 минут.
- Отзыв: `learners.blocked_at` проверяется middleware `TwaAuth` на каждом запросе (401 `learner_blocked`, в т.ч. на `/auth`); удалённый (soft-delete) learner → 401 `learner_not_found`. `jti`-denylist не вводим (docs/12 §8).
- Refresh — повторный `/auth` с тем же `initData` (валиден 24 часа).
- Библиотека: `firebase/php-jwt` или `lcobucci/jwt`.

## 5. Авторизация (policies)

Gate/Policy-правила на бэке:

| Ресурс | Действие | Правило |
|--------|----------|---------|
| `TrainingSession` (групповая, `mode = group_lesson`) | view/participate | Только **активный участник активной группы** сессии (`group_members.status = 'active'` и `telegram_groups.status = 'active'`); participate — ещё и `status='open'` |
| `TrainingSession` (личная, `mode <> group_lesson`) | view/participate | Только владелец (`learner_id == sub`); членства в группах не влияют |
| `ExamSession` | view/join | Активный участник активной группы экзамена; join/answer — ещё `status='open'` и `ends_at > now()` (410 после конца); результат — только после закрытия |
| Любая сессия | — | Заблокированный learner (`blocked_at`) не проходит ни одну проверку; `learner_id` никогда не берётся из тела запроса |
| `Learner` в Filament | view | `admin` — любой; учитель — только learner'ы с **активным** членством в его группах (`PanelDataScope::learners()`); имя/username и метрики по его группам, без Telegram ID, настроек и личных сессий |
| `TrainingReview` в Filament | view | учитель — только отзывы **групповых** сессий его групп (личные занятия ученика скрыты) |
| `ExamSession` | close досрочно | Только `started_by_user_id == current teacher` |
| `Lesson` в Filament | edit | Пользователь с ролью `admin` |
| `PracticeSession` (сольная практика, docs/16 §12) | view / answer / replace / audio / `retry_of` | Только владелец (`learner_id == sub`); чужая или несуществующая сессия — **404** `practice_session_not_found` (не 403); доступ к практике проверяется раньше всего (`PracticeAccess`: 403 `practice_unavailable` / `practice_pro_required`) |
| `Battle` (баттл 1 на 1, docs/16 §12) | view / poll / round / accept / decline / cancel / ready / answer / surrender / audio-failed / audio | Только участники (`challenger_id`, `opponent_id`; `Battle::involves`): чужой и несуществующий матч — **404** `battle_not_found` (не 403); `accept` и `decline` — только приглашённый (`opponent_id`; иначе 403 `battle_not_recipient`), `cancel` приглашения — только инициатор (403 `battle_not_challenger`), комнату и отсчёт покидает любой из двух. Доступ к практике проверяется раньше всего (`PracticeAccess`: 403 `practice_unavailable` / `practice_pro_required`); приглашать можно только принявшего друга, не заблокированного и с доступом к практике |
| Кубок группы (`Cup`, docs/33 §4) | view / join / start | Личность — `learner` из JWT; членство — **свежий** `getChatMember(cups.telegram_group.chat_id, learner.telegram_user_id)` на сервере (`CupMembershipGate`): `creator`, `administrator`, `member` или `restricted` с `is_member`. Код кубка, `start_param`, `chat_instance` — не пропуск: пересланное приглашение не даёт доступа. По числовому id (просмотр **и вступление**) не-участнику при любом отказе — пауза, бот не может проверить, сбой Telegram, занятая проверка — одинаковый 403 `cup_not_member` (как «нет кубка»); причины (409 / 503 / 429) — только участнику (по БД) и по коду ссылки. Участник `active` смотрит без Telegram; `left` (вышел / исключён, в т. ч. в завершённом кубке) — только со свежим «член чата». Смена имени — только `active` и член чата сейчас (свежая проверка). Бот удалён (`bot_status` left/kicked) — пауза, Telegram не спрашиваем; `meta.cups_blocked` — пауза 409 `cup_paused` для новых раундов, вступлений и имён. Ответ «член», спрошенный до события «вышел», не переиспользуется (метка времени события) и не возвращает участника в `active`. Сбой Telegram при старте раунда — пускаем `active`-участника с успешной проверкой не старше 24 ч (по БД, не по кэшу). **Выход из кубка** (`POST /cups/{id}/leave`, docs/33 §11.12): дверь по базе без Telegram (не-участнику и «нет кубка» — тот же 403 `cup_not_member`); вышедший сам (`withdrawn_at`) — 403 `cup_not_member` без вызова Telegram на всех маршрутах кубка, даже будучи членом чата: ни вступление, ни свежий «член» (`markMember` — условие `withdrawn_at IS NULL` в самом UPDATE) не возвращают его в `active` |
| Кубок группы | publish / settings / cancel | Только админ чата: `getChatMember` **каждый раз, без кэша** (`CupAdminCheck`), id — `callback_query.from.id` подписанного вебхука или `telegram_user_id` из JWT; публикация — ещё и бот-администратор (решение владельца К1). Ошибка Telegram — отказ, не допуск |
| Попытка раунда кубка (`CupRoundAttempt`) | view / answer / audio | Только владелец (`learner_id` из JWT); чужая и несуществующая — **404** `cup_round_not_found`. Время, срок, очки и состав заданий — серверные; ответ после `expires_at` + 1,5 с закрывает попытку; один ответ на задание, повтор `request_id` — сохранённый ответ |
| Дуэль кубка (`CupDuel`, docs/33 §5.7, §11.9–§11.10; docs/04 A.23d) | view / challenge / accept / decline / cancel | Личность — `learner` из JWT. Выключатели до БД: `CUP_ACCESS=off` → 403 `cup_unavailable`, дуэли выключены (`CUP_DUELS`, баттлы, практика) → 409 `cup_duel_disabled` (одно тело на всех маршрутах). Дверь кубка по id — **только участник `active`**, по базе, без Telegram: нет кубка, посторонний (и член чата без участия), вышедший / исключённый — один 403 `cup_not_member`. Дуэль — только **своего** кубка (проверяется в том же операторе двери): нет дуэли, дуэль другого кубка, адресный вызов другому — один 404 `cup_duel_not_found`; видна игрокам, публичная и открытая всем — любому участнику. Тот, кто действует (вызов, принятие), проходит свежую проверку членства ядра (`admitToRound`, 24 ч по БД при сбое Telegram); второй игрок — по БД (`active`, проверка не старше 24 ч); блокировка в `friendships` — 403 `cup_duel_unavailable` без причины. Наружу — `participant_id` и имя в кубке, никогда `learner_id` / Telegram id / `request_id`. Зачётность (`rated`) решает сервер при принятии (`expect_rated` клиента — только сверка, 409 при расхождении; что показать и отправить, сервер отдаёт в `rated_for_me`); `kind` вызова (docs/33 §11.12) только **понижает**: `friendly` фиксирует `rated = false`, `rated` не делает зачётной дуэль, которую не позволяют слоты (ни при вызове, ни при принятии — слоты решают под блокировкой, вторую зачётную в день не открыть); очки — только свои верные ответы баттла. Матч дуэли (`battles.cup_duel_id`) читается и играется без `assertCanPractice` (пилот / `plan=pro` не мешают — дверь дуэли уже проверила участие); игрок матча и блокировка ученика проверяются как у любого баттла; ученик с `blocked_at` / `deleted_at` не может быть вызван, его открытый вызов при принятии закрывается (`canceled/left`) |
| `PracticeItem` в Filament (задания практики, 18.7a) | всё | Только активный `admin` (`PracticeItemPolicy`: `viewAny/create/update/review/publish/archive/restore`; `delete` — никому, задание уходит в архив); учитель — 403, у кабинета `/org` такого ресурса нет |
| Пилот практики на `Learner` | включить / исключить | Только `admin` (действие на строке и странице ученика); каждое реальное изменение — `audit_logs` `learner.practice_pilot_changed {from, to}` |
| `AnalyticsDashboard` | view | `admin` или учитель (видит только свои группы) |
| `User` CRUD в Filament | всё | `admin` |
| Кабинет центра `/org` (2B.3) | всё | Отдельная панель, guard `org`, tenancy по `Organization` (slug): пользователь без строки `organization_users` в этой организации → **404** на любой URL tenant'а (`User::canAccessTenant`); модели ресурсов (`TelegramGroup`, `OrganizationMember`, `OrganizationInvite`, `OrganizationUser`) получают global scope `organization_id = tenant` на время запроса; политики `App\Policies\Org\*` подставляются `OrgPolicyResolver` **только** в этой панели (в `/admin` — прежние); чужая запись по прямому URL → 404, действие над ней → `ActionNotResolvableException` |
| `/org`: роль `owner` | всё | Ученики (add/remove через `OrganizationMembershipService`), группы (link только после `getChatMember(chat, owner) ∈ {creator, administrator}`, unlink), инвайты, персонал (`OrganizationStaffService`: invite/role/groups/remove, последний owner неснимаем), настройки, Billing. **2FA обязательна** (`RequireOrgTwoFactor`: нет TOTP → redirect на setup; метка сессии должна принадлежать этому пользователю — `2fa.user_id`) |
| `/org`: роль `teacher` | чтение | Только группы из `teacher_groups` и активные ученики этих групп (`OrgTenantScope`), Dashboard без мест/подписки, Assignments/Reports; Invites/Teachers/Billing → 403, Settings → 404. 2FA по желанию (включённая — проверяется) |
| `/org`: Telegram-аккаунт персонала | self-service, только через бота | Аудит 2026-11-10 H1: числовой ввод убран. В `/org/profile` пользователь получает одноразовую ссылку `t.me/<bot>?start=link_<token>` (CSPRNG 192 бит, в БД только SHA-256, TTL 15 мин, привязана к `user_id`). Ревью W2: ссылка **ничего не подключает сама** — бот спрашивает «Подключить этот Telegram к кабинету центра «X» (аккаунт Имя, маскированный e-mail)?» с кнопками «Да, подключить» / «Нет»; на токене запоминается `prompted_telegram_user_id` спросившего, и «Да» принимается **только от него** (чужой `from.id`, кнопка в чужом чате, callback без вопроса — отказ, токен цел); токен гасится только на «Да» (`TelegramAccountLinkService::prompt/confirm`, под блокировкой строк). Бот пишет `from.id` в `users.telegram_user_id` + `telegram_verified_at`. Ревью W1: Telegram, уже **подтверждённый** у другого пользователя, — отказ `telegram_taken`; **неподтверждённый** (введён в `/admin`, legacy) держатель id теряет его в той же транзакции (аудит `user.telegram_superseded`, в его профиле «Telegram отключён: аккаунт подтвердил другой пользователь» по `telegram_superseded_at`). `/unlink` в личке — владелец Telegram сам отключает его от любого держателя (с подтверждением; аудит `via: bot`), после чего бот снова работает с ним как с учеником. Владелец видит лишь «подключён / нет» (одна учётка может быть персоналом нескольких центров). Введённый суперадмином id **не подтверждён**: доказательством владения считается только `telegram_verified_at`; его требуют выдача ссылки на привязку группы (`OrgGroupLinkService::issueLink`) и ЛС о продлении подписки (`RenewalReminderSender` — неподтверждённым только письмо). **Кто «сотрудник» в личке** (`DmLearnerResolver::isStaff`, одно правило для `/start`, `/help`, `/today` и прочих ученических потоков): подтверждённый id, **или** неподтверждённый id, за которым нет записи ученика (старые учителя); неподтверждённый id, который носит и ученик, — ученик. Команды учителя в группах (`TeacherAuthority`: `teacher_groups` + `is_active`) работают и с неподтверждённым id — остаточный риск: опечатка суперадмина даёт чужому Telegram команды учителя в назначенных группах (ввод только суперадмина; владелец центра id не вводит) |
| `/org`: привязка группы | owner с подтверждённым Telegram, из самого чата | `t.me/<bot>?startgroup=grp_<token>` / `/link <token>` в группе (`OrgGroupLinkService::linkFromChat`): отправитель — подтверждённый активный аккаунт персонала, токен выдан ему, он владелец активной организации токена, `getChatMember(chat, sender)` ∈ {creator, administrator}, группа не чужая; токен гасится атомарно в транзакции с привязкой. L8: в чате один нейтральный ответ на любой отказ, причина — только владельцу в кабинете (`telegram_link_tokens.last_result`). Лимиты: выдача 10 ссылок / 10 мин на пользователя, попытки `/link` 10 / мин на отправителя (сверх — молчание) |
| `/org`: добавление ученика | owner, с согласия ученика | M2 + ревью B1: «Пригласить» пишет строку `organization_member_invitations` **на каждую попытку** — найден ученик или нет (`invited_handle` = нормализованный `@username` / id, `expires_at` = +7 дн.); `learner_id`, `dm_sent_at`, `declined_at` — внутренние (`$hidden`, ни одна колонка/экспорт их не читает). Членство (`organization_members`) — только после «Вступить» в боте (`acceptInvite`), кнопки действуют только на собственное приглашение ученика. Кабинет видит **только введённый handle, дату и состояние** `pending` → `expired` (`MemberInvitationState`; отказ ученика, недоставленное ЛС и несуществующий ученик неотличимы от молчания), `accepted` — когда ученик и так появился в списке, `revoked` — своё действие. Ответ кабинету одинаков при любом исходе; единственный отказ — формат (`telegram_invalid`, до любого поиска). Повтор того же handle при открытом приглашении — та же строка, без ЛС. W7: `revokeInvite` помечает, не удаляет; ЛС тому же ученику от того же центра — не чаще одного раза в `member_invite.dm_cooldown_days` (7) и не раньше `redecline_cooldown_days` после отказа, при любых отзывах/повторах. Лимиты на организацию и сотрудника в час считают и промахи. Метрики (серия, «был в сети») в списке учеников — только у `active`; ушедший — имя без метрик |

Реализация (`app/Policies/TrainingSessionPolicy.php`, `ExamSessionPolicy.php`; правило членства — `GroupMembershipService`):
```php
public function denial(Learner $learner, TrainingSession $s): ?string   // null = доступ разрешён
{
    if ($learner->blocked_at !== null) return 'forbidden';

    if ($s->mode !== 'group_lesson') {
        return (int) $s->learner_id === (int) $learner->id ? null : 'forbidden';   // личная
    }

    return $this->memberships->denialReason($learner, $s->group);   // null | 'not_a_member' | 'group_inactive'
}
```
Контроллеры отвечают 403 с этим кодом: `not_a_member` (нет активного членства, вышел/исключён/забанен — чужие группы не раскрываются),
`group_inactive` (участник группы, которая ещё/уже не активна), `forbidden` (чужая личная сессия); закрытая сессия — отдельно 410 `session_closed`.

## 6. Rate limits

| Endpoint | Limit | Комментарий |
|----------|-------|-------------|
| `POST /api/twa/auth` | 60/min per IP (`throttle:twa-auth`) + 10/min per `telegram_user_id` (`AuthController`, `RateLimiter` `twa-auth-user\|<id>`) | IP-лимит широкий — мобильные операторы (CGNAT) прячут целые классы за одним адресом. Персональный лимит считается **после** проверки HMAC initData: подделанный `init_data` с чужим `id` не расходует бюджет жертвы. Превышение → 429 `rate_limited` + `Retry-After`, learner не создаётся и не обновляется |
| `POST /api/twa/training/*/review` | 60/min per learner | Нормальный темп — не больше |
| `POST /api/twa/exam/*/answer` | 30/min per learner | |
| `POST /api/twa/promo/redeem` | 5/min per learner + 60/min per IP | Подбор промокодов; бот `/promo` — **отдельный** лимит 5/min на learner'а (`RateLimiter` `bot-promo:<learner_id>`), счётчики бота и TWA не складываются. По IP — мягко: мобильные операторы (CGNAT) сажают десятки учеников за один адрес, лимит ловит только перебор с многих аккаунтов. Каждая ошибка — событие `promo.rejected`; ≥ 5 отказов одного learner'а за 10 мин — `billing.promo_rejected_burst` (warning, docs/12 §8) |
| `POST /api/twa/billing/checkout` | 10/min per learner + 120/min per IP (`throttle:twa-checkout`) | Каждый вызов — строка `payment_orders` и обращение к платёжному провайдеру; сверх этого — `too_many_pending` (3 неоплаченных заказа, 429). Бот: нажатия `/pro` — 10/min на learner'а (`RateLimiter` `bot-pro:<learner_id>`). Сумма заказа всегда серверная (docs/13 §4) |
| Отказы `TwaAuth` (нет/битый/просроченный токен, learner не найден/заблокирован) | 60/min per IP (`TWA_UNAUTHORIZED_PER_MINUTE`) | `TwaAuth` стоит перед throttle, поэтому у отказов свой лимит; выше — 429 `rate_limited`. Успешные запросы не считаются и не блокируются |
| `POST /api/twa/practice/sessions` | 10/min per learner (`throttle:twa-practice-open`) + `twa-api` | Открытие сессии = снимок + запросы материала |
| `POST /api/twa/practice/sessions/{id}/answer\|replace` | 240/min per learner (`throttle:twa-practice-answer`), вне `twa-api` | Игра на время: каждое сопоставление — запрос, человек делает ≤ 2–3 касаний в секунду |
| `GET /api/twa/practice/sessions/{id}/audio/{element}` и `GET /api/twa/practice/battles/{id}/audio/{element}` | 60/min per learner (`throttle:twa-practice-audio`), **вне** `twa-api` | Записи грузятся пачкой (пять клипов при входе в комнату диктанта); отдельный бакет, чтобы предзагрузка не съедала общий бюджет. Бакет общий для соло и баттла |
| `POST /api/twa/practice/battles` | 5/min per learner (`throttle:twa-battle-invite`) + `twa-practice-open` 10/min + `twa-api` | Приглашение = снимок на 5 раундов, три строки, ЛС другу; отказанные попытки (409, 422) тоже считаются |
| `POST /api/twa/practice/battles/{id}/accept\|decline\|cancel\|ready\|surrender\|answer\|audio-failed` | 60/min per learner (`throttle:twa-battle-action`) + `twa-api` 100/min | Один бакет на все семь действий; чтения матча (`GET /battles`, `/battles/{id}`, `…/round`, `options`) — только `twa-api` |
| `GET /api/twa/practice/battles/{id}/poll` | 90/min per learner (`throttle:twa-battle-poll`), **вне** `twa-api` | Опрос раз в 2 с — 30 запросов в минуту (две вкладки — 60). Внутри `twa-api` он съел бы общий бюджет (100) и душил раунды и ответы, поэтому свой бакет; лимит всё же есть: цикл в клиенте или скрипт упрутся в 90/мин, а не в БД. Опрос — это ещё и heartbeat игрока: 429 на нём не должен выбить игрока из матча — поэтому он не делит бакет с остальным API |
| `POST /api/twa/share/prepare` | 20/min **и** 100/день per learner (`throttle:twa-share`, `config/share.php`) + `twa-api` | Каждый промах кэша — вызов Bot API `savePreparedInlineMessage` в HTTP-запросе ученика; ответы из кэша тоже считаются. `user_id` для Telegram — только из JWT, текст и фото — только серверные (docs/04 A.22): бот не может разослать от своего имени чужой текст. Чужое / неоткрытое достижение и чужой город неотличимы от несуществующих (404). 429 Telegram ставит на паузу общий исходящий бюджет бота (≤ 60 с); пока пауза идёт, prepare сразу отвечает 503 без вызова — нажатия учеников не продлевают флуд |
| `POST /api/twa/share/story` | тот же `throttle:twa-share` (20/min и 100/день per learner) + `twa-api` | Карточка 9:16 для `shareToStory` (docs/40 §2.4, docs/04 A.26): рендер на диск (файл по хэшу содержимого — повтор бесплатен), без вызова Bot API. Предмет — только своя строка (серия из JWT-ученика, своё достижение; чужое / неоткрытое = 404), текст, ссылка и картинка — только серверные; личных данных на картинке нет (число дней, не имя). Без https-адреса картинки — 403, клиент уходит в сообщение через бота |
| `POST /api/twa/share/events` | 30/min per learner (`throttle:twa-share-event`) + `twa-api` | Только аналитика `share.sent` / `share.fallback` (и `story_sent` / `story_fallback` — те же события с `via: story`), клиенту не верим — от этих строк ничего не зависит |
| `PUT /api/twa/onboarding/steps/{step}`, `POST /api/twa/onboarding/complete` | 30/min per learner (`throttle:twa-onboarding`) + `twa-api` | Онбординг Mini App (docs/40 §2.1): шаги — быстрые нажатия, подбирать нечего; белые списки на каждое значение, имя — правила `DisplayName` |
| `POST /api/twa/onboarding/placement`, `…/placement/answers` | 10/min per learner (`throttle:twa-session-create`) + `twa-api` | Тест уровня (docs/40 §2.1a, docs/04 A.27): ключ ответов — только в `learners.meta`, клиенту уходят варианты без правильного; один набор оценивается один раз (повтор отдаёт сохранённый результат, не пересчитывает) — перебором индексов ключ не узнать, новый старт даёт новые случайные слова. Ничего не пишет в прогресс, очки и серию |
| `/api/twa/cups/*`, `/api/twa/cup-rounds/*` (docs/33 §7.2, K7) | `twa-cup-read` 30/min (by-code, show — в них вызов Telegram), `twa-cup-join` 10/min (вступление, имя, выход из кубка — docs/33 §11.12), `twa-cup-start` 10/min, `twa-cup-answer` 90/min, `twa-cup-admin` 10/min per learner + `twa-api` | Плюс в ядре: не больше одного `getChatMember` на пару (кубок, ученик) за 10 с (`cup:member-check:*`), отказ просмотра помнится 30 с; лишний одновременный запрос — 429 `cup_check_busy` |
| `/api/twa/cups/{id}/duels*` (docs/04 A.23d, D2) | `twa-cup-duel` 20/min (вызов, принятие, отказ, отмена; `CUP_DUEL_ACTIONS_PER_MINUTE`), `twa-cup-duel-poll` 40/min (`GET …/duels/{duel}` — опрос экрана ожидания раз в 3 с; `CUP_DUEL_POLLS_PER_MINUTE`), список — `twa-cup-read`; per learner + `twa-api` | Плюс в ядре: один открытый вызов на участника, 20 вызовов в день кубка, 3 одному участнику, публичных 3 на участника и 10 на чат; ЛС бота о вызове — только адресату личного вызова, о принятии — вызвавшему |
| Остальные `/api/twa/*` | 100/min per learner | ключ rate limiter'а — `learner_id` из JWT |
| Filament login | 5/15min per IP + per email | Против brute-force |
| Webhook Telegram | не ограничиваем (но валидация по secret обязательна) | |
| `POST /billing/webhook/*` (Payme, Click) | 120/min per IP (`throttle:billing-webhook`) + allowlist IP по желанию | Провайдер повторяет вызов при не-200; тело ≤ 64 КБ |
| `GET /billing/return` | 30/min per IP (`throttle:billing-return`) | Публичная страница статуса заказа по токену |

**Доверенные прокси (Octane, R13).** Лимиты «per IP» и allowlist вебхуков платёжных провайдеров читают `$request->ip()`. За nginx это адрес клиента только если Laravel верит `X-Forwarded-For` от nginx: `config/trustedproxy.php`, `TRUSTED_PROXIES` — **один адрес контейнера nginx** (`NGINX_IPV4`, закреплён в `docker-compose.prod.yml` вне `ip_range` сети). Не подсеть: соединения через docker-proxy (IPv6-клиенты на `[::]:443`, hairpin с хоста) приходят в nginx с адреса шлюза сети (`172.28.0.1`), который внутри `172.28.0.0/16`, и доверие подсети заставило бы `app` (php-fpm, читает `.env` целиком, FastCGI отдаёт клиентские `HTTP_X_FORWARDED_*`) верить подделанному `X-Forwarded-For`. Поэтому `app`, очереди и планировщик получают `TRUSTED_PROXIES=""` из compose (`x-lru-env`) при любом `.env`, а доверие nginx-адресу есть только у `app-api`. `*` запрещён: любой, кто достучится до порта приложения, подделал бы свой IP и обошёл лимиты и allowlist. nginx заменяет `X-Forwarded-For` на `$remote_addr`, а не дописывает клиентский. Пустой список (`app`) — заголовкам не верим, адрес берётся из `REMOTE_ADDR` FastCGI; у `app-api` под fpm адрес nginx в списке безвреден (по FastCGI `REMOTE_ADDR` никогда не равен ему). Неверная настройка: лимиты схлопываются в одно ведро (429) или allowlist отдаёт 403 — `deploy.sh` при Octane проверяет `config:show trustedproxy` на адрес nginx (STOP), smoke `POST /api/twa/auth` — лишь дополнительный сигнал.

**Cloudflare перед nginx (решение владельца 05.11.2026).** За Cloudflare `REMOTE_ADDR` — адрес его узла, и без поправки все per-IP лимиты схлопываются в несколько вёдер, а allowlist Telegram и платёжных провайдеров даёт 403. При `CLOUDFLARE_PROXY=true` nginx восстанавливает адрес из `CF-Connecting-IP` через `set_real_ip_from` **только для опубликованных диапазонов Cloudflare** (список скачивается и обновляется раз в сутки, запасной — `docker/nginx/cloudflare-ips.txt`). Прямой клиент (в обход Cloudflare) с поддельным `CF-Connecting-IP` в диапазон не попадает, его `$remote_addr` остаётся настоящим; приложение заголовку не верит никогда — оно верит только `X-Forwarded-For` от nginx (подсеть compose). `CLOUDFLARE_ONLY=true` закрывает origin: на 443 пускаются только адреса Cloudflare, иначе обход Cloudflare (прямой запрос на IP сервера) снимает с домена WAF и rate limiting. `docs/23_CLOUDFLARE_RU.md`.

Реализация через `Route::middleware('throttle:...')`. `TwaAuth` стоит в списке приоритетов middleware **перед** `ThrottleRequests` (`bootstrap/app.php`), иначе лимитеры не видели бы `learner_id` и считали всех по IP.

## 7. Секреты и конфигурация

- `.env` **никогда** не коммитим. В репо — `.env.example` с плейсхолдерами.
- Для продакшена секреты хранятся в:
  - GitHub Actions Secrets / GitLab CI variables (для CI).
  - На сервере — в `.env` с правами `600`, владелец — `www-data`.
  - Или в HashiCorp Vault / AWS Secrets Manager при росте команды.
- Ротация секретов:
  - `APP_KEY` — раз в 6 мес (требует перешифровки `encrypted` колонок, если есть).
  - `TELEGRAM_WEBHOOK_SECRET` — раз в 6 мес (плановый `setWebhook` с новым).
  - `TWA_JWT_SECRET` — раз в 3 мес (invalidates все активные JWT — OK).
- Все секреты минимум 32 байта рандома: `openssl rand -base64 48`.

## 8. Защита админки Filament

- **2FA обязательна для роли admin.** Можно использовать `pxlrbt/filament-google-2fa` или кастомно через `pragmarx/google2fa-laravel`.
- **Панель `/org` (кабинет центра):** тот же кастомный TOTP-поток (`/2fa/*`, маршруты под `auth:web,org`), обязателен для владельцев центров (`RequireOrgTwoFactor`), для учителей центра — опционально. Сессия у guard'ов общая, поэтому все отметки хранятся по guard'у (`2fa.{web|org}.passed_at|user_id|pending_secret|show_recovery_codes`) и привязаны к user_id — панель принимает только отметку своего пользователя в своём guard'е; контроллер выбирает guard явно (`?guard=web|org`) и берёт пользователя из него. Лимиты: 5 неверных попыток/мин на аккаунт+guard и 20/мин на IP (429 + `Retry-After`, `Log::warning`), успех сбрасывает счётчик аккаунта; повтор уже принятого TOTP-шага отклоняется (`verifyKeyNewer`, кэш 3 мин). Сброс пароля / приглашение персонала — broker `org` (токен 24 ч, одноразовый, хранится хэшем).
- **Livewire и 2FA.** Запросы `POST /livewire-<hash>/update` проходят только *persistent*-middleware, поэтому у обеих панелей `authMiddleware([...], isPersistent: true)` (`RequireTwoFactor`, `RequireOrgTwoFactor`). Без флага вошедший по паролю админ без 2FA мог бы вызывать действия компонентов по валидному `wire:snapshot`. Тест `TwoFactorLivewirePersistenceTest` закрепляет persistent-список и отказ на update без отметки 2FA.
- **Параллельная настройка 2FA.** Подтверждение заново проверяет состояние учётной записи под блокировкой строки. Только первый сеанс сохраняет секрет и получает коды восстановления. Остальные переходят к проверке уже включённой 2FA.
- **`/org` «Забыли пароль»** — `OrgRequestPasswordReset`: на неизвестный e-mail (и на троттлинг брокера) отвечает тем же «письмо отправлено», что и на существующий, письмо уходит только существующему; лимит частоты страницы (2 запроса/мин) сохранён. Иначе форма раскрывала бы, есть ли e-mail у персонала.
  - *Ответ:* уведомление одно и то же, форма очищается при любом исходе (раньше e-mail оставался при неизвестном адресе и троттлинге брокера).
  - *Время:* собственный `Timebox` брокера (`auth.timebox_duration`, 200 мс) неизвестный адрес укладывает, а существующий — нет: bcrypt токена при `BCRYPT_ROUNDS=12` сам занимает ~250 мс, плюс запись токена и постановка письма в очередь (замер: неизвестный 207 мс, отправлено 270–320 мс). Поэтому вызов брокера на странице обёрнут во второй, длинный `Timebox` — `auth.password_reset_timebox_duration` (`AUTH_PASSWORD_RESET_TIMEBOX_DURATION`, по умолчанию 1 с); он должен с запасом перекрывать самый долгий синхронный путь. Письмо — Filament `ResetPassword`, `ShouldQueue`: в продакшене уходит через очередь `default` (`docker-compose.prod.yml`), задержка SMTP в ответ не попадает. Фиктивного `Hash::make` на неизвестный адрес нет — время задаёт бокс, а не лишняя работа. Замер после правки (bcrypt 12, sync-очередь): все три исхода 1007–1010 мс. Если работа внутри бокса заняла больше 75 % бюджета, в лог уходит `warning` `org.password_reset.timebox_near_limit` (`worked_us`, `budget_us`, без e-mail) — бюджет надо поднять. Глобальный `auth.timebox_duration` не менялся: он же ограничивает `Auth::attempt` на `/admin/login` и `/org/login`.
  - *Остаётся:* бокс — минимум, а не максимум: при деградации БД/Redis или на медленном CPU (bcrypt дольше бюджета) время снова зависит от исхода — это видно по предупреждению в логе. Перерасход выдаёт исход: неизвестный адрес почти ничего не делает и бокс не превышает, поэтому ответ дольше бюджета сам указывает на существующий адрес — уже по одному запросу, если перерасход больше сетевого шума. Поэтому нужны бюджет с запасом и раннее предупреждение (75 %); лимит 2 запроса/мин сужает перебор. Брокер `org` использует провайдер `users`, поэтому ответ одинаков и для пользователей только `/admin` — письмо им не уходит (`canAccessPanel`), но и не отличается в ответе. На `MAIL_MAILER=log`/`QUEUE_CONNECTION=sync` (локально) письмо рендерится синхронно — бюджета 1 с и на это хватает.
  - *Остаётся (нагрузка):* бокс в 1 с держит воркер php-fpm целую секунду (прод-образ: `pm.max_children = 16` по умолчанию, `PHP_FPM_MAX_CHILDREN`; у образа без правки было бы 5); при лимите 2/мин на IP это угроза масштаба ботнета. Бюджет настраивается через `AUTH_PASSWORD_RESET_TIMEBOX_DURATION`.
- **IP allowlist** для `/admin` — опционально, если языковой центр работает из офиса. Middleware с list из env.
- **Auditing:** своя `audit_logs` для доменных событий. `owen-it/laravel-auditing` стоял в composer, но не использовался и удалён (R13); если понадобится аудит моделей (`User`, `TelegramGroup`, `Word`) — добавлять заново осознанно, с таблицей `audits` и резолвером пользователя.
- **Session security:**
  - `SESSION_SECURE_COOKIE=true`.
  - `SESSION_SAME_SITE=lax` (или `strict` если не будет OAuth).
  - `SESSION_LIFETIME=120` минут.
- **Сжатие и BREACH** (16.11.2026; до этого — `gzip off` для панелей, docs/11 §13). Сжатый HTTPS-ответ, в котором есть секрет (CSRF-токен в `<meta>` Filament и в `data-csrf` скрипта Livewire; токен постоянен в пределах сессии) и отражённый ввод атакующего (строка поиска, параметр URL), отдаёт секрет через *длину после сжатия*: угаданный префикс сжимается на байт лучше. nginx сжимает `/admin`, `/org`, `/2fa`, `/livewire-*`, а сигнал убирает глобальный middleware `App\Http\Middleware\RandomizeResponseLength`. Правило — **любой HTML/JSON-ответ запроса с сессией** (`$request->hasSession()`: секрет живёт только в ответах маршрутов со `StartSession` — страницы и логин обеих панелей, `/2fa/*`, `POST livewire-*/update`; у публичного сайта, вебхуков Telegram/платежей, `/billing/return`, `/health/ready` и `/api/*` сессии нет) **плюс пути панелей в нормализованном виде** (`rawurldecode(getPathInfo())`, схлопнутые слэши — так же, как роутер сопоставляет маршруты; покрывает ответ панельного пути до `StartSession`, например 404 роутера). Решение не зависит от записи URL: `/%61dmin/…` и `/admin%2F…` открывают тот же маршрут и сжимаются nginx — ревью 16.11.2026 нашло, что проверка по сырому `Request::path()` обходилась одним `%61`. К HTML-ответу добавляется комментарий после `</html>`, к JSON-объекту — ключ верхнего уровня `_pad`, содержимое — 32–160 base64-символов из `random_bytes` (несжимаемо: размер после gzip/brotli гуляет на ~100–128 случайных байт, разница в один байт не читается). Приём Heal-the-BREACH (Django 4.2 `GZipMiddleware` кладёт шум в gzip-заголовок; у нас — в тело, потому что Cloudflare может пережать gzip в brotli, docs/23 §4). Не трогаются `StreamedResponse`/`BinaryFileResponse` (экспорт CSV, `livewire.min.js`), редиректы, пустые тела, HEAD, `/api/*` (CSRF-токена нет, JWT не отражается), публичные страницы (`Cache-Control: public`). Список путей middleware и nginx-`location` сверяет `tests/Unit/DeployInfraConfigTest.php`. Честно об остаточном риске: при ограниченном равномерном шуме атакующему выгоднее брать не среднее, а **минимум** сжатой длины по выборке на кандидата — минимум упирается в истинную длину плюс наименьший шум, и в него попадает один запрос из 129, т.е. увидеть «пол» с уверенностью 1−δ стоит ≈ 129·ln(1/δ) ≈ 600 запросов на кандидата (δ = 1 %), для алфавита из 62 символов — ≈ 37 тыс. запросов на символ токена, ≈ 1,5 млн на 40-символьный токен, и все их должен выдать браузер жертвы при живой сессии (пол ещё размыт разной длиной кодов у разных символов); шум — множитель стоимости, не доказательство; настоящая преграда — `SameSite=Lax` (чужой сайт не заставит браузер послать сессионную cookie панели с тысячами cross-site POST), 2FA на обеих панелях и бесполезность CSRF-токена без сессии. Кроме токена в ответах есть контрольные суммы снимков Livewire (HMAC от `APP_KEY`, сами по себе не секрет) и персональные данные учеников в таблицах — их BREACH извлёк бы только символ за символом тем же способом, с тем же множителем. Маскирование CSRF-токена на каждый ответ убрало бы секрет вместо того, чтобы прятать его; пока не делается.
- **Content Security Policy:**
  ```
  default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; connect-src 'self'; frame-ancestors 'self';
  ```
  Для TWA отдельный less-restrictive CSP с разрешением на Telegram-домены.
  Аватар в меню пользователя и переключателе центра обеих панелей рисуется локально (`App\Filament\Support\InitialAvatarProvider`: первая буква имени на тёмном фоне, `data:` SVG), а не берётся у ui-avatars.com: внешняя картинка блокировалась бы `img-src`, а имена сотрудников уходили бы третьей стороне.
- **HTTP security headers** (middleware):
  - `Strict-Transport-Security: max-age=15552000; includeSubDomains`
  - `X-Content-Type-Options: nosniff`
  - `X-Frame-Options: SAMEORIGIN` (для TWA — уточнить, т.к. открывается внутри Telegram WebView)
  - `Referrer-Policy: strict-origin-when-cross-origin`

## 9. Защита импорта JSON

1. **Schema validation.** Jsonschema через `justinrainbow/json-schema` или Laravel Validator с правилами.
2. **Size limit.** `php.ini`: `post_max_size = 4M`, отдельная валидация на 2 MB.
3. **Parse в транзакции.** Откатить при любой ошибке валидации.
4. **XSS-hardening.** Все строки из JSON считаются untrusted; в Filament отображаем через `{{ $value }}` (Blade автоматом escape).
5. **Path traversal.** Не используем поле `word` как часть filesystem path.
6. **Idempotency.** Повторная загрузка того же файла не создаёт дубликатов — upsert по `(lesson_id, word)`.

## 10. PII и приватность

- Храним минимум:
  - `telegram_user_id` (как int, не секретный).
  - `first_name`, `username`, `language_code`.
  - Не храним `phone`, `photo_url`.
  - Онбординг Mini App (docs/40 §2.1): `display_name` (правила `DisplayName`, как имя в кубке), `age_range` (диапазон, не дата рождения),
    `goals` (белый список). `display_name` — только на своих экранах ученика (В1: лига, друзья, баттлы, бот — по-прежнему `first_name`);
    `age_range` и `goals` не уходят ни в один ответ, кроме `GET /onboarding` самого ученика, ни в бота, ни в карточки, ни в `product_events`
    (в событиях — только шаг и `channel`). Возраст ничего не ограничивает (В5). Удаляются вместе со строкой `learners` (purge).
- **Восстановление аккаунта.** Ученик может вернуться через `/start` в личном чате или новый запуск Mini App. При восстановлении `/auth` сверяет подписанный Telegram `auth_date` с `deleted_at`. Обновление токена из старого окна получает 401. Пассивные события группы не восстанавливают профиль, не создают ему членство и не обновляют `last_seen_at`.
  **Известное ограничение:** soft-deleted learner, вошедший в группу, членства не получает; после собственного `/auth` / `/start` он восстанавливается, но доступ к группе появится только со следующим событием `chat_member` / `new_chat_members`.
- Шифрование в purpose:
  - `users.email` и `users.name` — в clear (нужны для UI).
  - `audit_logs.meta` — может содержать IP учителя/администратора; JSONB — без шифрования, но логи не экспортируем наружу.
- **Удаление learner'а по запросу** (решение владельца 03.11.2026 — автоматически, до запуска): soft-delete (`learners.deleted_at`) → через `config('learners.purge.after_days')` (30) дней `learners:purge-deleted` (`LearnerPurgeService`, ежедневно) удаляет строку окончательно. FK-каскады удаляют персональные и учебные данные (прогресс, сессии, членства, друзей, вызовы, баттлы, лиги, достижения, рефералы, скидки, журнал уведомлений), `exam_answers.learner_id` / `exam_results.learner_id` / `product_events.learner_id` обнуляются (`SET NULL`) — полный список и порядок в docs/03 §8 п. 2.
  **Платёжные записи остаются полностью** (`payment_orders`, `payments`, `provider_transactions`, `subscriptions`; без FK на `learners`): «кто и когда платил» хранит снимок плательщика в самой записи — `payer_telegram_user_id`, `payer_name`, `payer_username` на момент заказа / платежа (docs/03 §2.27, §2.29) — и `occurred_at`. По снимку работает возврат Stars удалённому плательщику (`refundStarPayment(payer_telegram_user_id, charge_id)`) и показ в админке. Срок хранения платёжных записей — по требованиям учёта и закона (`[для юриста]` в политике), не 30 дней.
  Живые подписки перед удалением завершаются (`endNow`, `learner_purged`), автопродление Stars снимается best-effort. Повторный `/start` того же Telegram-пользователя после окончательного удаления создаёт нового ученика с чистого листа — ничего из старого не наследуется, кроме того, что его старые платежи по-прежнему находятся по `payer_telegram_user_id`. Пока срок не вышел, собственный `/start` / `/auth` восстанавливает аккаунт целиком (выше). Анонимизация вместо удаления не делается.
- **Экспорт данных learner'а (GDPR):** endpoint в admin `GET /admin/learners/{id}/export` — JSON дампа его данных. Не в MVP, но заложить.
- **Кубок группы (docs/33):** имя в турнире (`cup_participants.display_name`, 1–32 графемы без управляющих, bidi и невидимых символов; ничего, из чего Telegram сделал бы ссылку: URL / домен / `@` / `/` / `#` / `$` в начале слова — 422 `{reason}`; при выводе в бота старые имена обезвреживаются `DisplayName::forChat()`) публикуется в чате группы и видно её участникам — об этом предупреждает экран вступления; наружу уходит только `participant_id`, ни `learner_id`, ни Telegram id. `seed_secret` и снимки дней — только сервер. При окончательном удалении ученика его участие, попытки, ответы и очки кубков уходят каскадом (`cup_participants.learner_id` CASCADE → попытки → ответы); в `product_events` (`cup.*`) — только id и числа.
- **Баттл:** о другом игроке в API уходит только имя (`opponent.first_name`, `from.first_name`) и только принявшего друга — ни id, ни username, ни прогресса, ни присутствия сверх `opponent_present`. В ЛС-приглашении — имя пригласившего и название курса и урока; в логах — `learner_id` и причина отказа Telegram (`telegram.battle_dm_forbidden`), без chat id и текстов;
  в `product_events` (`battle.*`) — id матча, формат, причина конца, число раундов и длительность. Матчи хранятся вместе с ответами игроков (`battle_answers.payload`); при окончательном удалении learner'а его матчи уходят каскадом (`ON DELETE CASCADE`) — и из истории соперника.

## 11. SQL Injection — превентивные меры

- ✅ Только Eloquent / Query Builder.
- ❌ `DB::raw("... $variable ...")` без bindings.
- ❌ `orderByRaw`, `selectRaw` с интерполяцией юзер-инпута.
- Правило в PR-ревью: любой `Raw`-вызов требует explicit bindings и комментария, зачем он нужен.

## 12. Защита от abuse со стороны учителя

- Учитель может импортить гигантский JSON — лимит 2 MB защищает.
- Учитель может запустить 100 экзаменов — ставим soft-limit 5 активных экзаменов на группу.
- Учитель может сменить `teacher_groups` на чужую — CRUD Filament это не позволит (policy).

## 13. Log hygiene

- Не логируем: пароли, полные JWT-токены, `initData` целиком (только user_id).
- Маскируем: email до `a***@domain.com`.
- Логи в Sentry — без PII в breadcrumbs.
- **Секреты в сообщениях исключений.** Guzzle/SDK кладут в message полный URL `https://api.telegram.org/bot<TOKEN>/…`.
  Единый редактор `App\Domain\Operations\Support\SecretRedactor` маскирует `bot<id>:<token>`, значения
  `TELEGRAM_BOT_TOKEN` / `TELEGRAM_URL_SECRET` / `TELEGRAM_HEADER_SECRET` / `TWA_JWT_SECRET`, сегмент
  `/telegram/webhook/{secret}`, `Bearer …`, `secret=`/`token=`/`init_data=`. Применяется в трёх местах:
  (1) Monolog-процессор `RedactingLogProcessor` (tap `RedactSecretsInLogs` на каждом канале в `config/logging.php`) —
  `message`, `context`, `extra`, исключения в context заменяются замаскированным текстом без аргументов вызовов;
  с 2A.4 — также литералы `PAYME_KEY` / `PAYME_TEST_KEY` / `CLICK_SECRET_KEY`, `Basic <base64>` (заголовок Payme) и ключ/пара `sign_string` (Click);
  `provider_transactions.raw` хранится без заголовков (`{method, params}`), в админке `PayloadMasker` маскирует `order_id`, `*key*`, `sign*`;
  (2) границей Telegram-клиента: `IrazasyedTelegramClient` бросает `TelegramApiException` с замаскированным
  сообщением и без `previous` — поэтому токена нет и в `failed_jobs.exception`; (3) Sentry (`SentryScrubber`,
  включая `before_send_log`). Подробности — DEVOPS_GUIDE §15.1a. Новый канал логов обязан получить тот же `tap`.
- Срок хранения production-логов — 30 дней, audit_logs — 2 года.

## 14. Pen-testing checklist (перед релизом)

- [ ] OWASP ZAP baseline scan против staging.
- [ ] Попытка подделать `initData` — 401.
- [ ] Токен старого формата (без `v`, `sub` = `students.id`) — 401 `invalid_token`.
- [ ] Токен заблокированного learner'а (`blocked_at`) — 401 `learner_blocked`.
- [ ] Попытка открыть чужую `exam_session` / `training_session` по id (не участник группы, вышедший, чужая личная сессия) — 403.
- [ ] Учитель не видит learner'а, вышедшего из его группы, и личные сессии учеников.
- [ ] Попытка отправить `review` с `quality=10` — 422.
- [ ] SQL injection в поиске по словам в админке — запросы через bindings.
- [ ] XSS в JSON-импорте (`<script>alert(1)</script>` в `translation`) — экранировано.
- [ ] Rate-limit срабатывает на `/auth`: после 60 запросов с одного IP и после 10 проверенных входов в минуту одного `telegram_user_id`.
- [ ] Webhook без `X-Telegram-Bot-Api-Secret-Token` — 403.
- [ ] Webhook с правильным secret, но из левого IP (опция) — 403.
- [ ] 2FA для админа работает, recovery codes работают, нельзя отключить без пароля.
- [ ] Payme: вебхук без/с чужим Basic — HTTP 200 + `-32504`; `PerformTransaction` дважды и параллельно — один `payments`; `CreateTransaction` с другой суммой — `-31001`; просроченная транзакция — `-31008`, state −1 reason 4; IP вне `PAYME_IP_ALLOWLIST` (если задан) — 403; `grep -E "Basic |PAYME_" storage/logs/laravel.log` пуст.
- [ ] Click: Prepare/Complete с неверной `sign_string` или чужим `service_id` — HTTP 200 + `-1`, в БД ничего; Complete дважды и параллельно — один `payments`; Prepare с другой суммой — `-2`; Complete без Prepare — `-6`; IP вне `CLICK_IP_ALLOWLIST` (если задан) — 403; `grep -E "CLICK_SECRET|sign_string=" storage/logs/laravel.log` пуст.
- [ ] Чужой `GET /billing/return?order=<случайный токен>` — нейтральная страница без данных заказа.
- [ ] Практика (соло, docs/16 §12): ответ `GET /practice/sessions/{id}` и `POST …/answer` не содержит `pairs` / `accepted` / `expected` / `correct_ids` / `audio_path` (любой глубины) и текста следующих элементов; чужой `GET /practice/sessions/{id}` и чужое `…/audio/{element}` — **404**;
      `order` без одного фрагмента — 422 `invalid_answer_shape`; неизвестный `element_id` / `option_id` — 422 `unknown_element_id`; повтор `request_id` с другим телом — ответ **первого** запроса; два ответа на один элемент — один засчитан, второй 409 `answer_already_accepted`;
      `GET /storage/practice-audio/…` и любой прямой URL файла — 404 (nginx не раздаёт каталог); аудио без JWT — 401; практика при `PRACTICE_ACCESS=off` — 403 `practice_unavailable` на каждом эндпоинте, а Free-ученик при `PRACTICE_PLAN=pro` — 403 `practice_pro_required`;
      учитель в `/admin/practice-items` — 403. Баттл — следующие два пункта.
- [ ] Баттл (docs/16 §12; `BattleContractTest`, `BattleHttpRulesTest`, `BattleRateLimitTest`, `BattleAudioTest`):
      чужой `GET /practice/battles/{id}`, `…/poll`, `…/round`, `…/audio/{element}` и любое действие над чужим матчем (`accept`, `ready`, `answer`, `surrender`, …) — один и тот же **404** `battle_not_found`, тело совпадает с телом несуществующего id, в матче ничего не меняется (даже `last_seen_at`); `{id}` из 20 цифр — 404 роутера, не 500;
      до разбора раунда ни `poll`, ни `GET /battles/{id}`, ни `GET …/round` не содержат ответа, вердикта и очков раунда соперника, правильного ответа и ключей `pairs` / `accepted` / `expected` / `correct_ids` / `audio_path` (любой глубины); `reveal` — `null`, `scores` не двигаются, пока раунд не разрешён;
      клип раунда, который не начался, — 404 (кроме `room` / `countdown` диктанта), без JWT — 401; `answer` после `round_deadline_at` + 1,5 с — 409 `round_closed`, в отсчёте — 409 `round_not_open`; второй ответ на раунд с новым `request_id` — 409 `answer_already_accepted`; повтор `request_id` с другим телом — **первый** результат (и после закрытия раунда);
      `order` без одного фрагмента, пары не биекцией, `request_id` не uuid, `surrender` без `confirm` — 422; `audio-failed` с чужим или неизвестным `element_id` — 422, и он не аннулирует матч, пока файл на месте;
      второй `accept` другого приглашения при занятом матче — 409 `battle_busy`; приглашение самому себе, не другу, в ожидающую дружбу, заблокированному, колоду как курс — отказ (404 / 403); шестой запрос приглашения за минуту (отказанные считаются) — 429; 91-й `poll` за минуту — 429, остальной API жив;
      `PRACTICE_BATTLE=false` — новое приглашение и `accept` дают 409 `battle_disabled`, идущий матч доигрывается; `PRACTICE_ACCESS=off` — 403 на каждом маршруте, а дворник `practice:battles-sweep` за минуту переводит живые матчи в `closed / voided`;
      ЛС-приглашение уходит один раз и только адресату открытого приглашения (после `decline`, `cancel`, принятия и истечения — не уходит); кнопка ведёт на `{twa.base_url}/twa/battles/{id}`.
- [ ] Баттл: логи и `product_events` (`battle.*`, `practice.audio_failed`) содержат только числа, id и коды (`end_reason`, `result`, `rounds_played`, `duration_ms`), без имён, ответов и текстов; `telegram.battle_dm_forbidden` — `learner_id` и причина без chat id; снимок матча не попадает ни в лог, ни в ответ API.
- [ ] Практика: логи и `product_events` содержат только числа, id и коды причин (`practice.audio_failed` — `version_id`, `reason`; `practice.collocation_content_unplayable` — `item_id`, `version_id`; события — docs/04 A.16), без текстов заданий и ответов учеников; снимок сессии не попадает ни в лог, ни в ответ API.

## 15. Инциденты (playbook)

1. **Утечка `APP_KEY`:**
   - Ротация немедленно, перезашифровать зашифрованные колонки.
   - Инвалидация сессий (`php artisan session:flush`).
   - Рассылка «Войдите заново» админам.
2. **Утечка `TELEGRAM_BOT_TOKEN`:**
   - Revoke токена в BotFather, генерация нового.
   - Обновить webhook.
   - Проверить логи бота за последние 24 ч на аномалии.
3. **Компромат БД:**
   - Отключить публичный доступ.
   - Восстановить из backup (T-1 day).
   - Уведомить админов языкового центра о возможной утечке PII.

## 16. Security build-в-CI

```yaml
# .github/workflows/security.yml (скелет)
jobs:
  security:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v7
      - uses: shivammathur/setup-php@v2
        with: { php-version: '8.5' }
      - run: composer install
      - run: composer audit
      - uses: actions/setup-node@v7
        with: { node-version: '26' }
      - run: cd resources/twa && npm ci && npm audit --audit-level=high
      - uses: github/codeql-action/init@v4
        with: { languages: 'javascript, php' }
      - uses: github/codeql-action/analyze@v4
```

Дополнительно: `psalm` или `phpstan level 8` + `larastan` как статический анализ (ловит, например, Mass Assignment).

## 17. Финальный чек-лист перед выходом в продакшн

- [ ] HTTPS с валидным сертификатом (Let's Encrypt через caddy/nginx).
- [ ] `APP_DEBUG=false`, `APP_ENV=production`.
- [ ] Все секреты сгенерены заново (не из dev).
- [ ] Webhook secret установлен и валидация работает.
- [ ] `initData` валидация покрыта тестом.
- [ ] 2FA для админов включена.
- [ ] Rate limits настроены.
- [ ] CSP, HSTS, X-Frame headers поставлены.
- [ ] `composer audit` и `npm audit` — clean.
- [ ] Бэкапы БД настроены и проверены restore.
- [ ] Sentry/аналог подключён.
- [ ] Логи без PII.
- [ ] Smoke-test в проде (тренировка + экзамен на тестовой группе).
