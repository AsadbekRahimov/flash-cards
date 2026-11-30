# 42. Справочник переменных окружения (.env)

> Статус: 30.11.2026. Источник истины — `.env.example` и `config/*.php`; при расхождении прав код. Для выкладки на Coolify (`docker-compose.coolify.yml`) и на обычный VPS (`docker-compose.prod.yml`, `deploy.sh`). Справочник отвечает на четыре вопроса по каждой переменной: что это, на что влияет, что ставить на проде и как применить.

## 0. Как пользоваться

- Разделы 1–17 — переменные прода, 18 — только для разработки и тестов, 19 — стандартные настройки Laravel, 20 — расхождения между `.env.example`, кодом и инфраструктурой.
- Колонка **Умолчание**: значение из `.env.example`. Если в коде `env('…', умолчание)` стоит другое, показаны оба (`.env.example`: … ; код: …). Для переменных, которые читает не PHP, — умолчание из compose или скрипта.
- Колонка **Прод**: что ставить на сервере. «Как умолчание» = можно не задавать. «Не задавать» = переменная не нужна или её ставит compose сам. «Секрет, задать обязательно» = пустое значение ломает функцию или безопасность.
- Колонка **Где читается**: файл конфига, compose или скрипт; пометка «нет в `.env.example`» значит, что строки для неё в шаблоне нет.
- ⚠️ — секрет либо переменная, неверное значение которой ломает прод или безопасность. Секреты в документ не вписаны: только заглушки.
- Булевы значения пишите `true` / `false` строчными. Значение с пробелами или `#` берите в кавычки. После `=` пробелов нет.
- Реальный `.env` в репозиторий не коммитится. Секреты: `openssl rand -hex 32` (пароли Redis, секреты вебхука), `openssl rand -base64 48` (пароль архивов бэкапа), `php artisan key:generate --show` (APP_KEY).

## 0.1. Как применить изменение

Где задавать:

| Выкладка | Где лежат значения | Как применить |
|---|---|---|
| Coolify (`docker-compose.coolify.yml`) | Coolify → ресурс → Environment Variables. Coolify сам пишет `.env` рядом с compose-файлом | Кнопка **Redeploy** |
| Обычный VPS (`docker-compose.prod.yml`) | Файл `.env` в папке проекта (`--env-file .env` и `env_file: .env`) | `./deploy.sh` или `docker compose -f docker-compose.prod.yml --env-file .env up -d` |

Три способа, которыми значение попадает в работу:

1. **Читает PHP через кэш конфига (почти все переменные).** При старте каждого контейнера на образе приложения `docker/entrypoint.sh` при `APP_ENV=production` выполняет `config:cache`, `route:cache`, `event:cache` (а вне контейнера API ещё `view:cache` и `filament:optimize`). После этого `.env` уже не читается: правка действует только в новом контейнере. Нужен redeploy (Coolify) или пересоздание контейнеров (`up -d`). ⚠️ `docker restart` и «перезапуск» контейнера переменные из `env_file` **не перечитывает**: контейнер надо пересоздать. Это касается всех контейнеров на образе приложения: `app`/`lf-app`, API, три воркера очередей, планировщик, одноразовый `lf-migrate`. Если контейнер не пересоздался, добавьте `--force-recreate`. При `APP_ENV` не `production` кэш не строится, и `.env` читается на лету (так устроена разработка).
2. **Читает сам compose или Coolify (подстановка `${…}` в compose-файле).** Это лимиты памяти и сети Coolify (`API_MEM_LIMIT`, `LF_*`), `OCTANE_WORKERS`, `OCTANE_MAX_REQUESTS`, `APP_SERVER`, `PHP_FPM_*`, `PG_*`, `PGBOUNCER_*`, `REDIS_MAXMEMORY`, `REDIS_CACHE_MAXMEMORY`, `CLOUDFLARE_*`, `NGINX_IPV4`, `COMPOSE_*`, `AUDIO_PUBLIC_URL`, `GOOGLE_TTS_KEY_FILE`, `IMAGE_TAG`. Применяются при следующем `up -d` / Redeploy и касаются только тех сервисов, где их используют (например, `PG_*` — `docker compose up -d postgres`). `AUDIO_PUBLIC_URL` пишет в CSP nginx при его старте: пересоздайте контейнер nginx (в Coolify — `lf-nginx`).
3. **Зашито при сборке образа (ENV/ARG Dockerfile).** `UID`, `GID`, `PHPREDIS_VERSION`, умолчания `PHP_FPM_*`, `APP_SURFACE`, `COMPOSER_*`; `VITE_BRAND` для Mini App берётся из окружения процесса сборки. Меняется только пересборкой образа (Coolify: Redeploy со сборкой; VPS: `deploy.sh` собирает образы).

Приоритет: `environment:` сервиса в compose сильнее `env_file`. Поэтому значение из `.env` / Coolify **не действует** на то, что compose задаёт сам: `APP_SURFACE`, `TRUSTED_PROXIES` (пусто у всех, кроме контейнера API: на VPS — адрес nginx, на Coolify — `LF_TRUSTED_PROXIES`), `OCTANE_HTTPS=true`, на VPS `REDIS_LRU_HOST/PORT/PASSWORD` и `DB_DIRECT_HOST/PORT`; в Coolify также `DB_PERSISTENT` (у `lf-app` `true`, у `lf-api` `false`) и `PHP_FPM_*` у `lf-app`.

Telegram: меню бота, кнопка Mini App и вебхук заново регистрируются при каждом деплое (`docker/telegram-setup.sh`: на Coolify — в конце команды `lf-migrate`, на VPS — `deploy.sh`). Без `TELEGRAM_BOT_TOKEN` шаг пропускается с предупреждением, без `TELEGRAM_WEBHOOK_URL` / `TELEGRAM_URL_SECRET` / `TELEGRAM_HEADER_SECRET` — пропускается только вебхук.

Проверить значение внутри контейнера: `docker exec <контейнер> printenv ИМЯ` (то, что получил процесс). Что видит PHP после кэша конфига, показывает `php artisan config:show <файл>` в том же контейнере.

## 0.2. Что чаще всего настраивают на проде

| Что | Переменные | Раздел |
|---|---|---|
| Воркеры API и память | `OCTANE_WORKERS`, `OCTANE_MAX_REQUESTS`, `API_MEM_LIMIT` (Coolify); `PHP_FPM_API_MAX_CHILDREN` (VPS, fpm) | 5, 16 |
| Пул pgbouncer | `PGBOUNCER_POOL_SIZE`, `PGBOUNCER_RESERVE_POOL_SIZE`, `PGBOUNCER_MAX_CLIENT_CONN` | 3 |
| Настройки PostgreSQL под сервер | `PG_SHARED_BUFFERS`, `PG_EFFECTIVE_CACHE_SIZE`, `PG_WORK_MEM` | 3 |
| Размеры Redis | `REDIS_MAXMEMORY`, `REDIS_CACHE_MAXMEMORY` | 4 |
| Пароли Redis | `REDIS_PASSWORD`, `REDIS_CACHE_PASSWORD` | 4 |
| Sentry | `SENTRY_LARAVEL_DSN`, `SENTRY_ENVIRONMENT`, `SENTRY_TRACES_SAMPLE_RATE` | 2 |
| Режим и безопасность | `APP_ENV`, `APP_DEBUG`, `APP_KEY`, `SESSION_SECURE_COOKIE` | 1, 4 |
| Домены и доверенные хосты/прокси | `APP_URL`, `APP_TRUSTED_HOSTS`, `TRUSTED_PROXIES` / `LF_TRUSTED_PROXIES`, `LF_PROXY_CIDRS` | 1, 5, 16 |
| База данных | `DB_HOST`, `DB_PASSWORD`, `DB_PERSISTENT`, `DB_DIRECT_HOST` | 3 |
| Токены и секреты бота | `TELEGRAM_BOT_TOKEN`, `TELEGRAM_BOT_USERNAME`, `TELEGRAM_URL_SECRET`, `TELEGRAM_HEADER_SECRET`, `TELEGRAM_WEBHOOK_URL`, `TELEGRAM_IP_ALLOWLIST_ENABLED` | 6 |
| JWT Mini App | `TWA_JWT_SECRET` | 6 |
| Платёжные провайдеры | `PAYME_*`, `CLICK_*`, `BILLING_STARS_ENABLED`, `BILLING_PAYWALL_MODE` | 9 |
| Цены и пробный период | `BILLING_PRICE_*`, `BILLING_TRIAL_DAYS` | 9 |
| Лимиты Free | `BILLING_FREE_NEW_WORDS_PER_DAY`, `BILLING_FREE_DAILY_GOAL_MAX`, `PRACTICE_FREE_*`, `GAME_FREE_*` | 9, 10 |
| Озвучка | `TTS_DRIVER`, `DEEPGRAM_API_KEY`, `DEEPGRAM_TTS_CHAR_LIMIT`, `TTS_AUDIO_DISK`, `AUDIO_*` | 12 |
| Бэкапы | `BACKUP_DISKS`, `BACKUP_ARCHIVE_PASSWORD`, `BACKUP_*` (R2) | 13 |
| Почта | `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | 14 |
| Включение новых функций | `CUP_ACCESS`, `CUP_DUELS`, `PRACTICE_BATTLE`, `LEAGUES_SCORING_MODE`, `REMINDERS_QUIZ_EXPERIMENT` | 8, 10 |
| Cloudflare | `CLOUDFLARE_PROXY`, `CLOUDFLARE_ONLY` | 5 |

## 0.3. Пары и группы, которые меняют вместе

| Группа | Правило |
|---|---|
| `OCTANE_WORKERS` ↔ `API_MEM_LIMIT` ↔ `PGBOUNCER_POOL_SIZE` / `PGBOUNCER_MAX_CLIENT_CONN` | Каждый воркер Octane ≈ 80–150 МБ и держит одно соединение с pgbouncer. 7 воркеров = около 1,1 ГБ → `API_MEM_LIMIT` 1536m. Клиентов pgbouncer должно хватать на воркеры API, `app`, три очереди и планировщик; пул не больше 4 × vCPU. После смены смотрите `cl_waiting` (`SHOW POOLS`). |
| `PHP_FPM_API_MAX_CHILDREN` ↔ `PGBOUNCER_*` (VPS, fpm) | То же: 2–4 воркера на ядро, ученикам около двух третей. |
| `REDIS_QUEUE_RETRY_AFTER` > `--timeout` воркера | Таймаут воркеров — 120 с, `REDIS_QUEUE_RETRY_AFTER` не меньше 130 (по умолчанию 180). |
| `REDIS_MAXMEMORY` и `REDIS_CACHE_MAXMEMORY` | Первый Redis (`noeviction`) нельзя переполнять (очереди, сессии), второй (`volatile-lru`) вытесняет сам. Сумма с PostgreSQL, Octane и очередями должна помещаться в память сервера. |
| `APP_SERVER=octane` ↔ `APP_API_DB_PERSISTENT=false` ↔ `TRUSTED_PROXIES` (VPS) | Для Octane постоянное соединение с БД выключают, а прокси — один адрес nginx (`NGINX_IPV4`). |
| `COMPOSE_SUBNET` ↔ `COMPOSE_IP_RANGE` ↔ `NGINX_IPV4` (VPS) и `LF_INTERNAL_SUBNET` ↔ `LF_TRUSTED_PROXIES` (Coolify) | Менять вместе: от подсети зависит, чьим заголовкам верит приложение. |
| `CLOUDFLARE_ONLY=true` требует `CLOUDFLARE_PROXY=true` | Иначе nginx не стартует. |
| `TTS_AUDIO_DISK=audio` ↔ `AUDIO_*` ↔ `AUDIO_PUBLIC_URL` | Домен бакета попадает в CSP nginx: после смены пересоздайте nginx. |
| `TTS_VOICE` / `DEEPGRAM_TTS_BIT_RATE` ↔ `TTS_AUDIO_VERSION` | Смена голоса или битрейта = новые файлы: поднимите версию. |
| `APP_KEY` ↔ `APP_PREVIOUS_KEYS` ↔ `BILLING_TRIAL_HASH_KEY` | При ротации APP_KEY старый ключ положите в `APP_PREVIOUS_KEYS` и в `BILLING_TRIAL_HASH_KEY` (если тот пуст). |
| `TELEGRAM_OUTBOUND_GLOBAL_PER_SECOND` ≥ `POLLS_/BROADCASTS_SEND_PER_SECOND`, `REMINDERS_SEND_RATE_PER_SECOND` | Лимит Telegram ≈ 30 сообщений/с на бота: суммарная скорость фоновых отправок не должна его превышать. |
| `CUP_DUELS=true` ↔ `PRACTICE_BATTLE=true` и `PRACTICE_ACCESS` не `off` | Иначе дуэли кубка не работают. |

## 0.4. Самые опасные переменные

⚠️ Неверное значение ломает прод или безопасность: `APP_ENV`, `APP_DEBUG`, `APP_KEY`, `APP_PREVIOUS_KEYS`, `APP_TRUSTED_HOSTS`, `TRUSTED_PROXIES` / `LF_TRUSTED_PROXIES` / `LF_PROXY_CIDRS`, `SESSION_SECURE_COOKIE`, `DB_PERSISTENT` (при Octane — `false`), `DB_DISABLE_PREPARES`, `CACHE_STORE` / `CACHE_LIMITER_STORE` / `CACHE_PURE_STORE`, `REDIS_MAXMEMORY`, `REDIS_QUEUE_RETRY_AFTER`, `TELEGRAM_IP_ALLOWLIST_ENABLED`, `TELEGRAM_URL_SECRET`, `TELEGRAM_HEADER_SECRET`, `TWA_JWT_SECRET`, `PAYME_KEY`, `PAYME_ALLOW_TEST_KEY`, `PAYME_IP_ALLOWLIST`, `CLICK_SECRET_KEY`, `CLICK_IP_ALLOWLIST`, `BILLING_TRIAL_HASH_KEY`, `BACKUP_ARCHIVE_PASSWORD`, `CLOUDFLARE_ONLY`, `PG_SYNCHRONOUS_COMMIT`, `SENTRY_TRACES_SAMPLE_RATE`, `APP_DEMO_SEED`, `XDEBUG_MODE`. Все они помечены ⚠️ в таблицах.

## 1. Приложение, бренд, домены и URL

Читает `config/app.php`, `config/site.php` и др. Все значения идут через кэш конфига: после правки нужен redeploy / перезапуск контейнеров.

| Переменная | Что делает | Умолчание | Прод | Где читается |
|---|---|---|---|---|
| `APP_NAME` | Техническое имя приложения: префиксы ключей Redis, имя папки бэкапов, имя cookie сессии по умолчанию. ⚠️ На живом сервере не менять: потеряются сессии, ключи кэша и путь к старым бэкапам (docs/36 §5а). | `.env.example`: `LexiFlow`; код: `Laravel` / `laravel-backup` / `laravel` | как умолчание (не менять после запуска) | app.php, backup.php, cache.php, database.php, logging.php, session.php |
| `APP_BRAND` | Название продукта, которое видят люди: бот, панели, сайт, письма, карточки достижений. | `Muhrla` | `Muhrla` (или своё название) | app.php, mail.php |
| `APP_BRAND_PRO` | Название платного тарифа в текстах (`Muhrla Pro`). | `"Muhrla Pro"` | как умолчание | app.php |
| `APP_BRAND_LOGO` | Путь к PNG-логотипу для панелей и карточек; пусто = без логотипа. | пусто | пусто или путь к PNG | app.php |
| `APP_ENV` | Окружение. ⚠️ `production` включает кэш конфигурации/маршрутов/видов при старте контейнера (docker/entrypoint.sh) и строгие проверки; любое другое значение кэш не строит, а `.env` читается на лету. С `local` на проде открываются отладочные режимы. | `.env.example`: `local`; код: `production` | `production` | app.php |
| `APP_KEY` | ⚠️ Секрет. Ключ шифрования: cookie сессий (SESSION_ENCRYPT), зашифрованные поля в БД. Потеря = все сессии и шифрованные данные нечитаемы. | пусто | секрет, задать обязательно (`php artisan key:generate --show`), хранить отдельно | app.php |
| `APP_PREVIOUS_KEYS` | ⚠️ Секрет. Старые значения APP_KEY через запятую: при ротации ключа старые данные ещё расшифровываются. Если ключ меняли, `BILLING_TRIAL_HASH_KEY` нужно зафиксировать отдельно. | `.env.example`: пусто; код: `` | пусто; при ротации — прежний APP_KEY | app.php |
| `APP_DEBUG` | ⚠️ Показ ошибок с кодом, путями и окружением. `true` на проде раскрывает секреты и пути (deploy.sh предупреждает). | `.env.example`: `true`; код: `false` | `false` | app.php |
| `APP_URL` | Публичный адрес сайта (`https://…`). От него зависят ссылки в письмах, адреса карточек достижений и озвучки, кнопки Mini App, а также разрешённый Host (см. APP_TRUSTED_HOSTS). Должен быть `https`. | `http://localhost` | `https://ваш-домен` | app.php, filesystems.php, mail.php, twa.php |
| `APP_TRUSTED_HOSTS` | ⚠️ Дополнительные хосты через запятую (кроме хоста APP_URL), на которые отвечает прод; любой другой Host получает 400 (App\Support\TrustedHosts). Забыли второй домен — он перестанет открываться. | пусто | пусто или `www.ваш-домен,второй-домен` | app.php |
| `APP_DOMAIN` | Домен для nginx и сертификатов Let's Encrypt на VPS (docker-compose.prod.yml, deploy.sh). В Coolify не используется: домен назначается в Coolify. | `localhost` | VPS: домен без `https://`; Coolify: не нужен | docker-compose.prod.yml, deploy.sh, nginx-entrypoint |
| `CERTBOT_EMAIL` | E-mail для сертификатов Let's Encrypt (VPS). Без него deploy.sh не выпустит сертификат. | пусто | VPS: рабочий e-mail; Coolify: не нужен | docker-compose.prod.yml, deploy.sh |
| `APP_SURFACE` | Поверхность процесса: `full` (панели, вебхуки) или `api` (только API Mini App). ⚠️ Руками не задавать: образ и compose сами ставят `api` для контейнера API (в Coolify — lf-api), остальным `full`; значение из `.env` compose перекрывает. | `full` (закомментировано) | не задавать | Dockerfile ENV, App\Support\Surface |
| `APP_LOCALE` | Язык интерфейса по умолчанию. | `.env.example`: `ru`; код: `en` | `ru` | app.php |
| `APP_FALLBACK_LOCALE` | Язык, на который переключаются тексты без перевода. | `ru` | `ru` | app.php |
| `APP_FAKER_LOCALE` | Язык фейковых данных (фабрики, демо-сидеры). На проде не влияет. | `.env.example`: `ru_RU`; код: `en_US` | как умолчание | app.php |
| `APP_DEMO_SEED` | Демо-сидеры (`admin@local` / `password`) идут только в local/testing; `true` включает их и в других окружениях. ⚠️ На проде не включать: создаётся известный админ. | `false` | `false` | app.php |
| `APP_MAINTENANCE_DRIVER` | Где хранится флаг режима обслуживания (`php artisan down`): `file` — в файле контейнера, `cache` — общий для всех контейнеров. | `file` | `file` (как умолчание) | app.php |
| `APP_MAINTENANCE_STORE` | Хранилище кэша для режима обслуживания при драйвере `cache`. | `.env.example`: `redis`; код: `database` | как умолчание | app.php |
| `BCRYPT_ROUNDS` | Сложность bcrypt для паролей панелей. Влияет на время «забыл пароль» (см. AUTH_PASSWORD_RESET_TIMEBOX_DURATION). | `12` | `12` | config фреймворка (hashing.php) |
| `AUTH_PASSWORD_RESET_TIMEBOX_DURATION` | Минимальное время ответа формы «забыл пароль» в /org, микросекунды: одинаково для любого исхода, чтобы нельзя было узнать, есть ли такой e-mail. Должно быть больше времени bcrypt + запись + постановка в очередь. | `1000000` | `1000000` | auth.php |

## 2. Логи и Sentry

Sentry (или GlitchTip с тем же DSN): пустой DSN = выключено. Тонкие настройки Sentry стоят умолчаниями пакета `sentry/sentry-laravel`; для прода достаточно DSN, ENVIRONMENT и `SENTRY_TRACES_SAMPLE_RATE`. Трейсы отправляются синхронно и занимают воркер API.

| Переменная | Что делает | Умолчание | Прод | Где читается |
|---|---|---|---|---|
| `LOG_CHANNEL` | Главный канал логов Laravel. | `stack` | `stack` | logging.php |
| `LOG_STACK` | Какие каналы входят в `stack`, через запятую (`single` = один файл `storage/logs/laravel.log`, `daily` = по файлу в день, `stderr` = в консоль контейнера). | `single` | `single` или `stderr` (если логи собирает Coolify) | logging.php |
| `LOG_DEPRECATIONS_CHANNEL` | Куда писать предупреждения об устаревшем коде. `null` = никуда. | `null` | `null` | logging.php |
| `LOG_DEPRECATIONS_TRACE` | Писать ли стек вызовов к предупреждениям об устаревшем. | `false` | `false` | logging.php |
| `LOG_LEVEL` | Минимальный уровень записи в логи. `debug` пишет очень много. | `debug` | `warning` (или `error`) | logging.php, sentry.php |
| `LOG_DAILY_DAYS` | Сколько дней хранить файлы при канале `daily`. | `14` | как умолчание | logging.php |
| `LOG_PAPERTRAIL_HANDLER` | Обработчик канала `papertrail`. Не используется. | `SyslogUdpHandler::class` (код) | не задавать | logging.php; нет в `.env.example` |
| `LOG_SLACK_EMOJI` | Эмодзи сообщения канала `slack`. Не используется. | `:boom:` (код) | не задавать | logging.php; нет в `.env.example` |
| `LOG_SLACK_USERNAME` | Имя отправителя канала `slack`. Не используется. | `env('APP_NAME', 'Laravel')` (код) | не задавать | logging.php; нет в `.env.example` |
| `LOG_SLACK_WEBHOOK_URL` | Вебхук Slack для канала `slack` (секрет, если используется). Не используется. | не задано | не задавать | logging.php; нет в `.env.example` |
| `LOG_STDERR_FORMATTER` | Формат записей канала `stderr`; пусто = формат по умолчанию. | не задано | не задавать | logging.php; нет в `.env.example` |
| `LOG_SYSLOG_FACILITY` | Facility канала `syslog`. Не используется. | `LOG_USER` (код) | не задавать | logging.php; нет в `.env.example` |
| `PAPERTRAIL_PORT` | Порт Papertrail (канал `papertrail`). Не используется. | не задано | не задавать | logging.php; нет в `.env.example` |
| `PAPERTRAIL_URL` | Адрес Papertrail (канал `papertrail`). Не используется. | не задано | не задавать | logging.php; нет в `.env.example` |
| `TELEGRAM_LOG_CHANNEL` | Канал логов, в который пишет клиент Telegram (запросы к Bot API, ошибки). Название канала из `config/logging.php`. | `telegram` | как умолчание | telegram.php |
| `SENTRY_LARAVEL_DSN` | ⚠️ Секрет. Адрес приёмника ошибок (DSN Sentry или GlitchTip). Пусто = ошибки не отправляются. Ключи и токены из сообщений маскирует SecretRedactor. | пусто (в коде запасное имя: SENTRY_DSN) | секрет, задать (иначе ошибок на проде не видно) | sentry.php |
| `SENTRY_DSN` | Запасное имя того же DSN: читается, если `SENTRY_LARAVEL_DSN` пуст. | не задано | не задавать (использовать SENTRY_LARAVEL_DSN) | sentry.php; нет в `.env.example` |
| `SENTRY_ENVIRONMENT` | Метка окружения в Sentry. Пусто = берётся из APP_ENV. | пусто | `production` | sentry.php |
| `SENTRY_RELEASE` | Метка релиза в Sentry (например, хеш коммита). Пусто = без метки. | не задано | пусто или SHA деплоя | sentry.php; нет в `.env.example` |
| `SENTRY_TRACES_SAMPLE_RATE` | ⚠️ Доля запросов с трейсами (0..1). Трейсы уходят синхронно и тормозят воркер API; deploy.sh предупреждает, если больше 0,01. | `0` (в коде умолчания нет) | `0` (максимум `0.01`) | sentry.php |
| `SENTRY_SAMPLE_RATE` | Доля отправляемых событий об ошибках (0..1); пусто = все. | не задано | как умолчание (все) | sentry.php; нет в `.env.example` |
| `SENTRY_PROFILES_SAMPLE_RATE` | Доля запросов с профилированием; пусто = выключено. | не задано | как умолчание | sentry.php; нет в `.env.example` |
| `SENTRY_SEND_DEFAULT_PII` | Отправлять ли персональные данные (IP, пользователь) в Sentry. | `false` | `false` | sentry.php |
| `SENTRY_ORG_ID` | ID организации Sentry для проверки продолжения трейса между сервисами. Нужен только при трейсах. | не задано | не задавать | sentry.php; нет в `.env.example` |
| `SENTRY_STRICT_TRACE_CONTINUATION` | Строгая проверка, что входящий трейс принадлежит той же организации. | `false` (код) | как умолчание | sentry.php; нет в `.env.example` |
| `SENTRY_SPOTLIGHT` | Отправка событий в локальный Spotlight (инструмент разработчика). | `false` (код) | `false` | sentry.php; нет в `.env.example` |
| `SENTRY_ENABLE_LOGS` | Отправлять ли записи логов в Sentry как отдельный поток. | `false` (код) | `false` | sentry.php; нет в `.env.example` |
| `SENTRY_ENABLE_METRICS` | Отправлять ли метрики в Sentry. | `true` (код) | как умолчание | sentry.php; нет в `.env.example` |
| `SENTRY_LOG_LEVEL` | Уровень записей, уходящих в Sentry Logs (по умолчанию как LOG_LEVEL). Читается так же, как `SENTRY_LOGS_LEVEL`. | `env('SENTRY_LOGS_LEVEL', env('LOG_LEVEL', 'debug'))` (код) | как умолчание | sentry.php; нет в `.env.example` |
| `SENTRY_LOGS_LEVEL` | То же имя в другой форме: запасной источник для `SENTRY_LOG_LEVEL`. | `env('LOG_LEVEL', 'debug')` (код) | как умолчание | sentry.php; нет в `.env.example` |
| `SENTRY_LOG_FLUSH_THRESHOLD` | Сколько записей накопить перед отправкой в Sentry Logs; пусто = умолчание пакета. | не задано | как умолчание | sentry.php; нет в `.env.example` |
| `SENTRY_BREADCRUMBS_SQL_QUERIES_ENABLED` | Хлебные крошки с SQL: лишние аллокации на каждый запрос. | `.env.example`: `false`; код: `true` | `false` (умолчание пакета true, поэтому в `.env.example` стоит false) | sentry.php |
| `SENTRY_BREADCRUMBS_CACHE_ENABLED` | Хлебные крошки операций кэша: лишняя нагрузка на горячем пути API. | `.env.example`: `false`; код: `true` | `false` | sentry.php |
| `SENTRY_BREADCRUMBS_SQL_BINDINGS_ENABLED` | Добавлять ли значения параметров SQL в крошки (могут содержать персональные данные). | `false` (код) | `false` | sentry.php; нет в `.env.example` |
| `SENTRY_BREADCRUMBS_LOGS_ENABLED` | Крошки из записей лога. | `true` (код) | как умолчание | sentry.php; нет в `.env.example` |
| `SENTRY_BREADCRUMBS_QUEUE_INFO_ENABLED` | Крошки с информацией о задании очереди. | `true` (код) | как умолчание | sentry.php; нет в `.env.example` |
| `SENTRY_BREADCRUMBS_COMMAND_JOBS_ENABLED` | Крошки для artisan-команд и заданий. | `true` (код) | как умолчание | sentry.php; нет в `.env.example` |
| `SENTRY_BREADCRUMBS_HTTP_CLIENT_REQUESTS_ENABLED` | Крошки исходящих HTTP-запросов. | `true` (код) | как умолчание | sentry.php; нет в `.env.example` |
| `SENTRY_BREADCRUMBS_NOTIFICATIONS_ENABLED` | Крошки отправки уведомлений. | `true` (код) | как умолчание | sentry.php; нет в `.env.example` |
| `SENTRY_BREADCRUMBS_LIVEWIRE_ENABLED` | Крошки Livewire. Compose выключает их для контейнера API (там нет Livewire). | `true` (код) | не задавать (compose сам ставит `false` для API) | sentry.php; нет в `.env.example` |
| `SENTRY_TRACE_LIVEWIRE_ENABLED` | Трейсы Livewire. Compose выключает их для контейнера API. | `true` (код) | не задавать (compose сам ставит `false` для API) | sentry.php; нет в `.env.example` |
| `SENTRY_TRACE_QUEUE_ENABLED` | Трейсы очереди (общий переключатель). | `true` (код) | как умолчание (работает только при ненулевом TRACES_SAMPLE_RATE) | sentry.php; нет в `.env.example` |
| `SENTRY_TRACE_QUEUE_JOBS_ENABLED` | Трейсы выполнения заданий очереди. | `true` (код) | как умолчание | sentry.php; нет в `.env.example` |
| `SENTRY_TRACE_SQL_QUERIES_ENABLED` | Трейсы SQL-запросов. | `true` (код) | как умолчание | sentry.php; нет в `.env.example` |
| `SENTRY_TRACE_SQL_BINDINGS_ENABLED` | Значения параметров SQL в трейсах. | `false` (код) | как умолчание | sentry.php; нет в `.env.example` |
| `SENTRY_TRACE_SQL_ORIGIN_ENABLED` | Место в коде, откуда пришёл медленный SQL (в трейсе). | `true` (код) | как умолчание | sentry.php; нет в `.env.example` |
| `SENTRY_TRACE_SQL_ORIGIN_THRESHOLD_MS` | Порог (мс), с которого SQL считается медленным для записи места в коде. | `100` (код) | как умолчание | sentry.php; нет в `.env.example` |
| `SENTRY_TRACE_VIEWS_ENABLED` | Трейсы рендера Blade-видов. | `true` (код) | как умолчание | sentry.php; нет в `.env.example` |
| `SENTRY_TRACE_HTTP_CLIENT_REQUESTS_ENABLED` | Трейсы исходящих HTTP-запросов. | `true` (код) | как умолчание | sentry.php; нет в `.env.example` |
| `SENTRY_TRACE_HTTP_CLIENT_REQUESTS_ORIGIN_ENABLED` | Место в коде для медленных исходящих запросов. | `true` (код) | как умолчание | sentry.php; нет в `.env.example` |
| `SENTRY_TRACE_HTTP_CLIENT_REQUESTS_ORIGIN_THRESHOLD_MS` | Порог (мс) медленного исходящего запроса. | `250` (код) | как умолчание | sentry.php; нет в `.env.example` |
| `SENTRY_TRACE_CACHE_ENABLED` | Трейсы операций кэша. | `true` (код) | как умолчание | sentry.php; нет в `.env.example` |
| `SENTRY_TRACE_REDIS_COMMANDS` | Трейсы отдельных команд Redis. | `false` (код) | как умолчание (`false`) | sentry.php; нет в `.env.example` |
| `SENTRY_TRACE_REDIS_ORIGIN_ENABLED` | Место в коде для медленных команд Redis. | `true` (код) | как умолчание | sentry.php; нет в `.env.example` |
| `SENTRY_TRACE_NOTIFICATIONS_ENABLED` | Трейсы отправки уведомлений. | `true` (код) | как умолчание | sentry.php; нет в `.env.example` |
| `SENTRY_TRACE_MISSING_ROUTES_ENABLED` | Трейсы запросов к несуществующим маршрутам. | `false` (код) | как умолчание (`false`) | sentry.php; нет в `.env.example` |
| `SENTRY_TRACE_CONTINUE_AFTER_RESPONSE` | Продолжать трейс после отправки ответа клиенту. | `true` (код) | как умолчание | sentry.php; нет в `.env.example` |
| `SENTRY_TRACE_DEFAULT_INTEGRATIONS_ENABLED` | Включены ли интеграции трейсов по умолчанию. | `true` (код) | как умолчание | sentry.php; нет в `.env.example` |
| `SENTRY_TRACE_GEN_AI_ENABLED` | Трейсы ИИ-вызовов (общий переключатель). Нужен пакет laravel/ai, в проекте его нет. | `true` (код) | как умолчание | sentry.php; нет в `.env.example` |
| `SENTRY_TRACE_GEN_AI_CHAT_ENABLED` | Трейсы ИИ: чат. Нужен пакет laravel/ai, в проекте его нет. | `true` (код) | как умолчание | sentry.php; нет в `.env.example` |
| `SENTRY_TRACE_GEN_AI_EMBEDDINGS_ENABLED` | Трейсы ИИ: эмбеддинги. Нужен пакет laravel/ai, в проекте его нет. | `true` (код) | как умолчание | sentry.php; нет в `.env.example` |
| `SENTRY_TRACE_GEN_AI_EVALUATE_ENABLED` | Трейсы ИИ: оценка. Нужен пакет laravel/ai, в проекте его нет. | `true` (код) | как умолчание | sentry.php; нет в `.env.example` |
| `SENTRY_TRACE_GEN_AI_EXECUTE_TOOL_ENABLED` | Трейсы ИИ: вызов инструмента. Нужен пакет laravel/ai, в проекте его нет. | `true` (код) | как умолчание | sentry.php; нет в `.env.example` |
| `SENTRY_TRACE_GEN_AI_INVOKE_AGENT_ENABLED` | Трейсы ИИ: вызов агента. Нужен пакет laravel/ai, в проекте его нет. | `true` (код) | как умолчание | sentry.php; нет в `.env.example` |

## 3. База данных и pgbouncer

Прод-схема: приложение ходит в PostgreSQL через pgbouncer (`DB_HOST=pgbouncer`, режим transaction), а миграции и `pg_dump` — напрямую (соединение `pgsql_direct`). Бюджет соединений: `docs/DEVOPS_GUIDE.md` §0. Меняйте вместе: число воркеров API и очередей, `PGBOUNCER_POOL_SIZE`, `PGBOUNCER_MAX_CLIENT_CONN`.

| Переменная | Что делает | Умолчание | Прод | Где читается |
|---|---|---|---|---|
| `DB_CONNECTION` | Драйвер БД приложения. | `.env.example`: `pgsql`; код: `mysql` / `sqlite` | `pgsql` | backup.php, database.php, queue.php |
| `DB_URL` | Единая строка подключения (переопределяет host/port/…). ⚠️ Относится только к соединению `pgsql` (через pgbouncer); для прямого есть `DB_DIRECT_URL`. | не задано | не задавать | database.php; нет в `.env.example` |
| `DB_HOST` | Адрес БД для приложения. На проде — pgbouncer; без pgbouncer — сам PostgreSQL (`postgres`). Для Postgres на самом сервере (Coolify) — `host.docker.internal`. | `.env.example`: `postgres`; код: `127.0.0.1` / `localhost` | VPS: `pgbouncer`; Coolify: `pgbouncer` (ресурс server-infra) или `host.docker.internal` (pgbouncer на самом сервере) | database.php |
| `DB_PORT` | Порт БД для приложения (у pgbouncer в compose тот же 5432). | `5432` | VPS: `5432`; Coolify: порт вашего pgbouncer (при установке на хост — `6432`) | database.php |
| `DB_DATABASE` | Имя базы. Читает также compose (создаёт БД и настраивает pgbouncer). | `.env.example`: `lexiflow`; код: `database_path('database.sqlite')` / `laravel` | `lexiflow` или своё; не менять на живой БД | database.php |
| `DB_USERNAME` | Пользователь БД. Читает и compose (POSTGRES_USER, pgbouncer): только буквы, цифры, `_`. | `.env.example`: `lexiflow`; код: `root` | своё имя (не `lexiflow` по умолчанию, если хотите) | database.php |
| `DB_PASSWORD` | ⚠️ Секрет. Пароль БД: PostgreSQL, pgbouncer и приложение читают одно значение. Смена на живой БД требует смены пароля внутри PostgreSQL отдельно. | `.env.example`: `secret`; код: `` | секрет, задать обязательно (не `secret`) | database.php |
| `DB_PORT_HOST` | Порт PostgreSQL, который dev-compose пробрасывает на хост. На проде не используется. | `5432` | не нужен | docker-compose.yml |
| `DB_SSLMODE` | Режим SSL соединения с PostgreSQL (`prefer`, `require`…). | `prefer` | `prefer` (при общей docker-сети достаточно) | database.php |
| `DB_PERSISTENT` | ⚠️ Держать ли соединение PDO между запросами в воркере. `true` для php-fpm (панели `app`, очереди) за pgbouncer; для Octane — `false` (compose задаёт сам через APP_API_DB_PERSISTENT). В dev и тестах — `false` (тесты форкают процессы). | `false` | VPS: `true`; Coolify: не задавать (compose ставит `true` для lf-app и `false` для lf-api); очереди читают из `.env` | database.php |
| `DB_DISABLE_PREPARES` | Отправлять запросы без серверных prepared statements. ⚠️ Оставить `true`: за pgbouncer это обязательно, при `false` после миграции «cached plan must not change result type» и нагрузка на pgbouncer ×1,9. | `true` | `true` | database.php |
| `DB_DIRECT_HOST` | Куда идут миграции и `pg_dump` (минуя pgbouncer). Пусто = DB_HOST. В prod-compose задаёт сам (`postgres`); в Coolify укажите сервис `postgres` или `host.docker.internal`. | `postgres` (закомментировано); код: значение DB_HOST | VPS: не нужен (compose ставит `postgres`); Coolify: `postgres` | database.php |
| `DB_DIRECT_PORT` | Порт для прямого соединения. Пусто = DB_PORT. | `5432` (закомментировано); код: значение DB_PORT | `5432` | database.php |
| `DB_DIRECT_URL` | Единая строка для прямого соединения (имеет приоритет над DB_DIRECT_HOST/PORT). | пусто (в `.env.example` закомментировано) | не задавать | database.php |
| `DB_SOCKET` | Unix-сокет MySQL (для mysql/mariadb-соединений; не используется). | `` (код) | не задавать | database.php; нет в `.env.example` |
| `DB_CHARSET` | Кодировка соединения (mysql по умолчанию `utf8mb4`, pgsql `utf8`). Не меняется. | `utf8mb4` / `utf8` (код) | не задавать | database.php; нет в `.env.example` |
| `DB_COLLATION` | Сортировка MySQL. Не используется. | `utf8mb4_unicode_ci` (код) | не задавать | database.php; нет в `.env.example` |
| `DB_ENCRYPT` | Шифрование соединения SQL Server. Не используется. | `yes` (код) | не задавать | database.php; нет в `.env.example` |
| `DB_FOREIGN_KEYS` | Внешние ключи SQLite (для тестов на sqlite). | `true` (код) | не задавать | database.php; нет в `.env.example` |
| `DB_TRUST_SERVER_CERTIFICATE` | Доверие сертификату SQL Server. Не используется. | `false` (код) | не задавать | database.php; нет в `.env.example` |
| `MYSQL_ATTR_SSL_CA` | Путь к CA для MySQL. Не используется. | не задано | не задавать | database.php; нет в `.env.example` |
| `PGBOUNCER_POOL_SIZE` | Серверных соединений pgbouncer к PostgreSQL на пару база/пользователь. Не больше 4 × vCPU. Меняйте вместе с числом воркеров (OCTANE_WORKERS / PHP_FPM_*), очередей и `PG_*`. | `20` (закомментировано в .env.example; тот же в compose и entrypoint) | `20` (8 vCPU: `32`); смотреть `cl_waiting` в `SHOW POOLS` | docker-compose.prod.yml, docker/pgbouncer/entrypoint.sh |
| `PGBOUNCER_RESERVE_POOL_SIZE` | Запасные соединения, когда весь пул занят дольше 2 с. `max_db_connections` = POOL + RESERVE. | `4` | `4` | docker-compose.prod.yml, docker/pgbouncer/entrypoint.sh |
| `PGBOUNCER_MAX_CLIENT_CONN` | Сколько клиентов принимает pgbouncer (воркеры fpm/Octane + очереди + планировщик + запас). | `200` | `200` (хватает) | docker-compose.prod.yml, docker/pgbouncer/entrypoint.sh |
| `PGBOUNCER_QUERY_WAIT_TIMEOUT` | Секунд, сколько запрос ждёт свободного серверного соединения, потом ошибка. | `30` | `30` | docker-compose.prod.yml, docker/pgbouncer/entrypoint.sh |
| `PGBOUNCER_ADMIN_USER` | Отдельный админ консоли pgbouncer (SHUTDOWN/PAUSE/KILL). Только вместе с PGBOUNCER_ADMIN_PASSWORD; без них консоль умеет только `SHOW`. | пусто (закомментировано) | не задавать (или имя админа) | docker/pgbouncer/entrypoint.sh |
| `PGBOUNCER_ADMIN_PASSWORD` | ⚠️ Секрет. Пароль админа консоли pgbouncer. | пусто (закомментировано) | секрет, если задан ADMIN_USER | docker/pgbouncer/entrypoint.sh |
| `PGBOUNCER_DB_HOST` | Где PostgreSQL для самого pgbouncer. compose задаёт `postgres`. | `postgres` | не задавать (compose сам) | docker/pgbouncer/entrypoint.sh; нет в `.env.example` |
| `PGBOUNCER_DB_PORT` | Порт PostgreSQL для pgbouncer. compose задаёт `5432`. | `5432` | не задавать | docker/pgbouncer/entrypoint.sh; нет в `.env.example` |
| `PGBOUNCER_LISTEN_PORT` | Порт, на котором слушает pgbouncer. | `5432` | не задавать | docker/pgbouncer/entrypoint.sh; нет в `.env.example` |
| `PGBOUNCER_CONFIG_DIR` | Папка, куда pgbouncer пишет конфиг при старте (для тестов скрипта). | `/etc/pgbouncer` | не задавать | docker/pgbouncer/entrypoint.sh; нет в `.env.example` |
| `PG_SHARED_BUFFERS` | Память кэша страниц PostgreSQL. ≈25% RAM. Только docker-compose.prod.yml (в Coolify PostgreSQL — отдельный ресурс). | `2GB` (закомментировано; то же в compose) | `2GB` (4 vCPU / 8 ГБ); `1GB` для 2 vCPU / 4 ГБ | docker-compose.prod.yml |
| `PG_EFFECTIVE_CACHE_SIZE` | Подсказка планировщику, сколько кэша ОС доступно (≈60% RAM). Память не выделяет. | `5GB` | `5GB`; `2500MB` для 4 ГБ | docker-compose.prod.yml |
| `PG_WORK_MEM` | Память на одну сортировку/хеш в запросе. Умножается на узлы запроса и соединения. | `16MB` | `16MB`; `8MB` для 4 ГБ | docker-compose.prod.yml |
| `PG_MAINTENANCE_WORK_MEM` | Память для VACUUM и CREATE INDEX. | `256MB` | `256MB`; `128MB` для 4 ГБ | docker-compose.prod.yml |
| `PG_RANDOM_PAGE_COST` | Оценка стоимости случайного чтения для планировщика: 1,1 для SSD, 4 для HDD. | `1.1` | `1.1` | docker-compose.prod.yml |
| `PG_EFFECTIVE_IO_CONCURRENCY` | Параллельность ввода-вывода: 200 для SSD/NVMe. | `200` | `200` | docker-compose.prod.yml |
| `PG_JIT` | JIT-компиляция запросов; для коротких запросов только тратит CPU. | `off` | `off` | docker-compose.prod.yml |
| `PG_MAX_WAL_SIZE` | Размер журнала между checkpoint'ами: больше — реже checkpoint'ы. | `2GB` | `2GB` | docker-compose.prod.yml |
| `PG_SYNCHRONOUS_COMMIT` | ⚠️ `off` ускоряет коммиты, но при аварии теряются последние ~0,6 с транзакций. Решение владельца (DEVOPS_GUIDE §0). | `on` | `on` | docker-compose.prod.yml |
| `PG_LOG_MIN_DURATION_STATEMENT` | Запросы дольше N мс попадают в лог контейнера PostgreSQL; `-1` выключает. | `500` | `500` | docker-compose.prod.yml |
| `PG_SHM_SIZE` | Размер `/dev/shm` контейнера PostgreSQL (у Docker по умолчанию 64 МБ — параллельным воркерам не хватает). | `256m` | `256m` | docker-compose.prod.yml |
| `PG_MAJOR` | Основная версия PostgreSQL образа (18). Читает защитный скрипт запуска; задаётся образом, руками не менять. | `18` (по умолчанию скрипта) | не задавать | docker/postgres/entrypoint-guard.sh; нет в `.env.example` |
| `PG_UPGRADE_SOURCE_IMAGE` | Образ старого кластера при переезде PostgreSQL 16 → 18 (`docker/postgres/upgrade.sh`). | `postgres:<старая версия>-alpine` | не задавать | docker/postgres/upgrade.sh; нет в `.env.example` |
| `PG_UPGRADE_TIMEOUT` | Секунд ожидания готовности сервера при переезде версии PostgreSQL. | `180` | не задавать | docker/postgres/upgrade.sh; нет в `.env.example` |
| `PG_UPGRADE_SKIP_SPACE_CHECK` | `1` — не проверять свободное место перед переездом PostgreSQL. ⚠️ Копия всё равно должна поместиться. | `0` | не задавать | docker/postgres/upgrade.sh; нет в `.env.example` |
| `PG_UPGRADE_FAIL_AT` | Только для тестов скрипта переезда: имя шага, на котором нарочно упасть. ⚠️ Не задавать на проде. | пусто | не задавать | docker/postgres/upgrade.sh; нет в `.env.example` |
| `PGPASSWORD` | Пароль для `psql` внутри скрипта переезда PostgreSQL; по умолчанию берётся из POSTGRES_PASSWORD. Служебная переменная. | значение `POSTGRES_PASSWORD` | не задавать | docker/postgres/upgrade.sh; нет в `.env.example` |
| `POSTGRES_DB` | Имя базы для контейнера PostgreSQL: compose берёт из `DB_DATABASE`. Руками не задавать. | значение DB_DATABASE | не задавать (из DB_DATABASE) | docker-compose*.yml; нет в `.env.example` |
| `POSTGRES_USER` | Пользователь контейнера PostgreSQL: compose берёт из `DB_USERNAME`. Руками не задавать. | значение DB_USERNAME | не задавать (из DB_USERNAME) | docker-compose*.yml; нет в `.env.example` |
| `POSTGRES_PASSWORD` | ⚠️ Секрет. Пароль контейнера PostgreSQL: compose берёт из `DB_PASSWORD`. Руками не задавать. | значение DB_PASSWORD | не задавать (из DB_PASSWORD) | docker-compose*.yml; нет в `.env.example` |
| `LEXIFLOW_UPGRADE_CMD` | Команда переезда, которую защитный скрипт PostgreSQL печатает в подсказке. Задаёт compose. | `bash docker/postgres/upgrade.sh` | не задавать | docker/postgres/entrypoint-guard.sh, docker-compose*.yml; нет в `.env.example` |
| `LEXIFLOW_UP_CMD` | Команда запуска стека, которую защитный скрипт PostgreSQL печатает в подсказке. Задаёт compose. | `docker compose up -d` | не задавать | docker/postgres/entrypoint-guard.sh, docker-compose*.yml; нет в `.env.example` |

## 4. Redis (два экземпляра), кэш, сессии, очереди

Первый Redis (`redis`, политика `noeviction`) хранит очереди, сессии, блокировки, лимитеры: его нельзя переполнять. Второй (`redis-cache`, `volatile-lru`) — чистый кэш, теряется без последствий (docs/19 §4). `docker-compose.prod.yml` сам подставляет `REDIS_LRU_*` контейнерам приложения (`.env` для них не действует), поэтому на VPS в `.env` нужны только `REDIS_CACHE_PASSWORD` и `REDIS_CACHE_MAXMEMORY`. На Coolify и без compose `REDIS_LRU_*` задаёте вы.

| Переменная | Что делает | Умолчание | Прод | Где читается |
|---|---|---|---|---|
| `REDIS_CLIENT` | Клиент Redis: `phpredis` (расширение в образе). | `phpredis` | `phpredis` | database.php |
| `REDIS_HOST` | Адрес первого Redis (очереди, сессии, блокировки). Coolify: сервис `redis` из server-infra или `host.docker.internal`. | `.env.example`: `redis`; код: `127.0.0.1` | `redis` (VPS); Coolify: `redis` | database.php |
| `REDIS_USERNAME` | Пользователь Redis ACL. `null` = без пользователя. В Coolify (общий Redis с ACL) может понадобиться. | `null` (в коде умолчания нет) | `null` или пользователь ACL | database.php |
| `REDIS_PASSWORD` | ⚠️ Секрет. Пароль первого Redis. На VPS prod-compose не запустится без него. Слова `null` и `(null)` считаются пустым паролем — deploy.sh их отвергает. | пусто | секрет, задать обязательно (`openssl rand -hex 32`) | database.php |
| `REDIS_PORT` | Порт первого Redis. Для Redis на хосте — порт хоста (обычно 6379). | `6379` | `6379` | database.php |
| `REDIS_PORT_HOST` | Порт первого Redis, который dev-compose пробрасывает на хост. На проде не нужен. | `6379` | не нужен | docker-compose.yml |
| `REDIS_DB` | Номер базы Redis по умолчанию. | `0` | `0` | database.php |
| `REDIS_URL` | Единая строка подключения Redis (переопределяет host/port/password). | не задано | не задавать | database.php; нет в `.env.example` |
| `REDIS_CLUSTER` | Название кластера Redis (не используется). | `redis` (код) | не задавать | database.php; нет в `.env.example` |
| `REDIS_PREFIX` | Префикс ключей Redis. ⚠️ В Coolify с общим Redis (ACL) должен начинаться с `lexiflow-`; по умолчанию строится из APP_NAME. | `<APP_NAME>-database-` (код) | VPS: не задавать; Coolify: `lexiflow-…` | config/database.php; нет в `.env.example` |
| `REDIS_CACHE_CONNECTION` | Имя Redis-соединения для кэша. | `cache` | как умолчание | cache.php |
| `REDIS_CACHE_DB` | Номер базы Redis для кэша на первом экземпляре. | `1` | как умолчание | database.php |
| `REDIS_CACHE_LOCK_CONNECTION` | Соединение Redis для блокировок кэша. | `locks` | как умолчание | cache.php |
| `REDIS_QUEUE_CONNECTION` | Соединение Redis для очереди. | `queue` | как умолчание | queue.php |
| `REDIS_QUEUE_DB` | Номер базы Redis для очередей. | `2` | как умолчание | database.php |
| `REDIS_SESSION_DB` | Номер базы Redis для сессий. | `3` | как умолчание | database.php |
| `REDIS_LOCK_DB` | Номер базы Redis для блокировок. | `4` | как умолчание | database.php |
| `REDIS_QUEUE` | Имя очереди по умолчанию. | `default` | `default` | queue.php |
| `REDIS_QUEUE_RETRY_AFTER` | ⚠️ Секунд, после которых задание считается зависшим и отдаётся другому воркеру. Должно быть больше `--timeout` воркера (120), иначе долгое задание выполнится дважды. | `180` | `180` (не меньше 130) | queue.php |
| `REDIS_QUEUE_BLOCK_FOR` | Секунд, сколько воркер ждёт задание в блокирующем запросе. | `5` | `5` | queue.php |
| `REDIS_PERSISTENT` | Постоянные сокеты phpredis (по одному на воркер и соединение). prod-compose включает для `app` и `app-api` сам; в dev и тестах — `false`. | `false` | VPS: не задавать (compose ставит `true`); Coolify: compose его не задаёт, остаётся `false` | database.php |
| `REDIS_MAX_RETRIES` | Сколько раз повторять команду Redis при сбое соединения. | `3` | `3` | database.php |
| `REDIS_BACKOFF_ALGORITHM` | Алгоритм паузы между повторами Redis (`decorrelated_jitter`). | `decorrelated_jitter` | как умолчание | database.php |
| `REDIS_BACKOFF_BASE` | Базовая пауза повтора Redis, мс. | `100` | `100` | database.php |
| `REDIS_BACKOFF_CAP` | Максимальная пауза повтора Redis, мс. | `1000` | `1000` | database.php |
| `REDIS_MAXMEMORY` | ⚠️ Лимит памяти первого Redis. Политика `noeviction`: при заполнении он отвечает `OOM command not allowed` на запись — очереди и сессии встанут. Следить за `used_memory` (тревога на 80%). Только prod-compose; в Coolify — настройки ресурса Redis. | `256mb` | `256mb` (поднять по замерам) | docker-compose.yml, docker-compose.prod.yml |
| `REDIS_LRU_HOST` | Адрес второго Redis (чистый кэш). В Docker compose задаёт сам (`redis-cache`); в Coolify укажите `redis-cache` или `host.docker.internal`. | `redis-cache` (.env.example); `127.0.0.1` (код) | VPS: не нужен; Coolify: `redis-cache` | database.php |
| `REDIS_LRU_PORT` | Порт второго Redis. Compose: `6379`; на хосте — `6380`. | `6379` (.env.example); `6380` (код) | VPS: не нужен; Coolify на хосте: `6380` | database.php |
| `REDIS_LRU_USERNAME` | Пользователь ACL второго Redis. | `null` (в коде умолчания нет) | `null` | database.php |
| `REDIS_LRU_PASSWORD` | ⚠️ Секрет. Пароль второго Redis для приложения. Compose подставляет из REDIS_CACHE_PASSWORD сам; нужен на Coolify/без compose. | пусто | секрет (= REDIS_CACHE_PASSWORD) | database.php |
| `REDIS_LRU_DB` | Номер базы на втором Redis. | `0` | `0` | database.php |
| `REDIS_CACHE_PASSWORD` | ⚠️ Секрет. Пароль второго Redis (compose передаёт и серверу, и приложению). VPS: prod-compose не запустится без него. | пусто | секрет, задать обязательно (`openssl rand -hex 32`) |  |
| `REDIS_CACHE_MAXMEMORY` | Лимит памяти второго (кэш) Redis; при заполнении вытесняет старое (`volatile-lru`). Поднять, если `evicted_keys` быстро растёт или hit ratio < 0,8. | `256mb` | `256mb` (уточнять по замерам) | docker-compose.yml, docker-compose.prod.yml |
| `REDIS_CACHE_PORT_HOST` | Порт второго Redis на хосте в dev-compose. На проде не нужен. | `6380` | не нужен | docker-compose.yml |
| `CACHE_STORE` | ⚠️ Основной кэш. `redis` — первый экземпляр (не вытесняется): в нём версии ключей и всё, что нельзя терять. Неверное значение ломает кэш и лимиты. | `.env.example`: `redis`; код: `database` | `redis` | cache.php |
| `CACHE_LIMITER_STORE` | ⚠️ Хранилище лимитов запросов (throttle, сброс входа и 2FA). Только непотеряемый Redis, никогда `lru`. | `redis` | `redis` | cache.php |
| `CACHE_PURE_STORE` | ⚠️ Чистый кэш — второй Redis (`lru`). Если второй Redis недоступен, работает цепочка (база), `/health/ready` покажет `degraded`. | `lru` | `lru` | cache.php |
| `CACHE_PREFIX` | Префикс ключей кэша. Смена сбрасывает весь кэш. | `lexiflow_cache` (.env.example); `<APP_NAME>-cache-` (код) | `lexiflow_cache` (не менять без нужды) | cache.php |
| `DB_CACHE_CONNECTION` | Соединение БД для драйвера кэша `database` (не используется). | не задано | не задавать | cache.php; нет в `.env.example` |
| `DB_CACHE_LOCK_CONNECTION` | Соединение БД для блокировок драйвера `database` (не используется). | не задано | не задавать | cache.php; нет в `.env.example` |
| `DB_CACHE_LOCK_TABLE` | Таблица блокировок драйвера `database` (не используется). | не задано | не задавать | cache.php; нет в `.env.example` |
| `DB_CACHE_TABLE` | Таблица кэша драйвера `database` (не используется). | `cache` (код) | не задавать | cache.php; нет в `.env.example` |
| `DYNAMODB_CACHE_TABLE` | Таблица кэша DynamoDB (не используется). | `cache` (код) | не задавать | cache.php; нет в `.env.example` |
| `DYNAMODB_ENDPOINT` | Адрес DynamoDB (не используется). | не задано | не задавать | cache.php; нет в `.env.example` |
| `MEMCACHED_HOST` | Адрес Memcached (не используется). | `127.0.0.1` (код) | не задавать | cache.php; нет в `.env.example` |
| `MEMCACHED_PASSWORD` | Пароль Memcached (не используется). | не задано | не задавать | cache.php; нет в `.env.example` |
| `MEMCACHED_PERSISTENT_ID` | Постоянный id Memcached (не используется). | не задано | не задавать | cache.php; нет в `.env.example` |
| `MEMCACHED_PORT` | Порт Memcached (не используется). | `11211` (код) | не задавать | cache.php; нет в `.env.example` |
| `MEMCACHED_USERNAME` | Пользователь Memcached (не используется). | не задано | не задавать | cache.php; нет в `.env.example` |
| `SESSION_DRIVER` | Где хранятся сессии (панели /admin, /org). `redis` — на первом Redis. | `.env.example`: `redis`; код: `database` | `redis` | session.php |
| `SESSION_CONNECTION` | Соединение Redis для сессий. | `session` (в коде умолчания нет) | `session` (не менять) | session.php |
| `SESSION_STORE` | Хранилище кэша для сессий при драйвере `cache`. | `redis` (в коде умолчания нет) | как умолчание | session.php |
| `SESSION_TABLE` | Таблица сессий при драйвере `database` (не используется). | `sessions` (код) | не задавать | session.php; нет в `.env.example` |
| `SESSION_LIFETIME` | Время жизни сессии панели, минут. | `120` | `120` | session.php |
| `SESSION_EXPIRE_ON_CLOSE` | Сбрасывать сессию при закрытии браузера. | `false` | `false` | session.php |
| `SESSION_ENCRYPT` | Шифровать содержимое сессии (нужен APP_KEY). | `.env.example`: `true`; код: `false` | `true` | session.php |
| `SESSION_COOKIE` | Имя cookie сессии. | `lexiflow-session` (.env.example); из APP_NAME (код) | `lexiflow-session` | session.php |
| `SESSION_PATH` | Путь cookie сессии. | `/` | `/` | session.php |
| `SESSION_DOMAIN` | Домен cookie сессии (`null` = текущий хост). | `null` (в коде умолчания нет) | `null` | session.php |
| `SESSION_SECURE_COOKIE` | ⚠️ Cookie только по HTTPS. На проде `true`; при `false` сессию можно перехватить по http. | `true` (в коде умолчания нет) | `true` | session.php |
| `SESSION_HTTP_ONLY` | Cookie недоступна из JavaScript. | `true` | `true` | session.php |
| `SESSION_SAME_SITE` | Правило SameSite cookie (`lax`). | `lax` | `lax` | session.php |
| `SESSION_PARTITIONED_COOKIE` | Партиционированная cookie (CHIPS) для сторонних контекстов. | `false` | `false` | session.php |
| `QUEUE_CONNECTION` | Драйвер очереди. `redis` на проде; в тестах `sync`. | `.env.example`: `redis`; код: `database` | `redis` | queue.php |
| `QUEUE_FAILED_DRIVER` | Где хранить упавшие задания (`database-uuids` = таблица `failed_jobs`). | `database-uuids` | `database-uuids` | queue.php |
| `DB_QUEUE` | Очередь для драйвера `database` (не используется). | `default` (код) | не задавать | queue.php; нет в `.env.example` |
| `DB_QUEUE_CONNECTION` | Соединение БД для очереди `database` (не используется). | не задано | не задавать | queue.php; нет в `.env.example` |
| `DB_QUEUE_RETRY_AFTER` | Секунд до повтора задания, очередь `database` (не используется). | `90` (код) | не задавать | queue.php; нет в `.env.example` |
| `DB_QUEUE_TABLE` | Таблица очереди `database` (не используется). | `jobs` (код) | не задавать | queue.php; нет в `.env.example` |
| `BEANSTALKD_QUEUE` | Очередь Beanstalkd (не используется). | `default` (код) | не задавать | queue.php; нет в `.env.example` |
| `BEANSTALKD_QUEUE_HOST` | Адрес Beanstalkd (не используется). | `localhost` (код) | не задавать | queue.php; нет в `.env.example` |
| `BEANSTALKD_QUEUE_RETRY_AFTER` | Секунд до повтора, Beanstalkd (не используется). | `90` (код) | не задавать | queue.php; нет в `.env.example` |
| `SQS_PREFIX` | Префикс URL очереди Amazon SQS (не используется). | `https://sqs.us-east-1.amazonaws.com/your-account-id` (код) | не задавать | queue.php; нет в `.env.example` |
| `SQS_QUEUE` | Имя очереди SQS (не используется). | `default` (код) | не задавать | queue.php; нет в `.env.example` |
| `SQS_SUFFIX` | Суффикс URL очереди SQS (не используется). | не задано | не задавать | queue.php; нет в `.env.example` |

## 5. Контейнер API (php-fpm или Octane), прокси, nginx, Cloudflare

Контейнер API (VPS: `app-api`, Coolify: `lf-api`) обслуживает `/api/*` для Mini App. На Coolify он всегда Octane (FrankenPHP); на VPS режим выбирает `APP_SERVER`. Воркеры, лимит памяти контейнера и пул pgbouncer меняют вместе: больше воркеров = больше памяти (≈ 80–150 МБ на воркер Octane) и больше клиентов pgbouncer.

Что задаёт compose само и перекрывает значение из `.env` / интерфейса Coolify (`environment:` сильнее `env_file`): `APP_SURFACE`, `TRUSTED_PROXIES` (у `app`, очередей, планировщика всегда пусто), `OCTANE_HTTPS=true`, у lf-api `DB_PERSISTENT=false`, у lf-app `DB_PERSISTENT=true` и `PHP_FPM_*` (Coolify).

| Переменная | Что делает | Умолчание | Прод | Где читается |
|---|---|---|---|---|
| `APP_SERVER` | Режим контейнера API на VPS: `fpm` (php-fpm) или `octane` (Octane на FrankenPHP). Только `fpm`/`octane` строчными: иначе deploy.sh остановится. Читают docker-compose.prod.yml, deploy.sh и nginx (какой upstream для `/api/`). В Coolify nginx всегда работает в режиме `octane`. | `fpm` | VPS: `fpm` (по умолчанию) или `octane`; Coolify: не используется | docker-compose.prod.yml, deploy.sh, docker/nginx-entrypoint.sh |
| `OCTANE_SERVER` | Сервер Octane: `frankenphp` (образ app-octane) или `roadrunner` (запасной, только с другим образом). | `frankenphp` (закомментировано) | `frankenphp` | config/octane.php |
| `OCTANE_WORKERS` | Число воркеров Octane (запросы API параллельно). Запрос около половины времени ждёт PostgreSQL/Redis; ориентир 6–7 на 4 vCPU, потолок без своего Caddyfile — 7 (FrankenPHP держит 2 × CPU потоков). ⚠️ Меняйте вместе с `API_MEM_LIMIT` (Coolify) и `PGBOUNCER_POOL_SIZE`/`PGBOUNCER_MAX_CLIENT_CONN`. | `6` (.env.example, prod-compose, octane-start.sh); `7` (docker-compose.coolify.yml) | VPS 4 vCPU: `6`; Coolify 4 vCPU: `7` | docker/octane-start.sh, docker-compose.prod.yml, docker-compose.coolify.yml |
| `OCTANE_MAX_REQUESTS` | После скольких запросов воркер пересоздаётся (страховка от медленных утечек памяти). | `5000` | `5000` | docker/octane-start.sh, docker-compose.*.yml |
| `OCTANE_LOG_LEVEL` | Уровень логов FrankenPHP/Caddy (`DEBUG`, `INFO`, `WARN`, `ERROR`). | `WARN` | `WARN` | docker/octane-start.sh; нет в `.env.example` |
| `OCTANE_HTTPS` | Все запросы считаются https, ссылки строятся с `https://`. Compose ставит `true` сам для контейнера API; `false` — только локальный `octane:start` без TLS. | `false` | не задавать (compose ставит `true`) | config/octane.php |
| `TRUSTED_PROXIES` | ⚠️ Чьим заголовкам `X-Forwarded-*` верить. Нужен только контейнеру API в режиме Octane: адрес nginx (VPS: `NGINX_IPV4`; Coolify: через `LF_TRUSTED_PROXIES`). Никогда `*` и не `/16`: иначе подделка IP обходит лимиты и IP-фильтры платежей и Telegram. Остальным контейнерам compose ставит пусто. | `172.28.0.10` (закомментировано) | VPS: не задавать (по умолчанию = NGINX_IPV4); Coolify: не задавать, использовать LF_TRUSTED_PROXIES | config/trustedproxy.php, docker-compose.prod.yml |
| `APP_API_DB_PERSISTENT` | Значение `DB_PERSISTENT` для контейнера API на VPS. При Octane — `false` (один воркер — одно соединение; persistent мешает disconnect()); при fpm — `true`. deploy.sh предупреждает о неверной паре. | `false` (закомментировано, для Octane); compose: `true` | VPS fpm: не задавать (`true`); VPS octane: `false` | docker-compose.prod.yml, deploy.sh |
| `PHP_FPM_PM` | Режим пула php-fpm: `dynamic` (образ по умолчанию, панели) или `static` (контейнер API: воркеры подняты заранее). Compose задаёт сам для API через PHP_FPM_API_PM. | `dynamic` (Dockerfile) | не задавать | Dockerfile, docker/php/zz-lexiflow-pool.conf; нет в `.env.example` |
| `PHP_FPM_MAX_CHILDREN` | Воркеры php-fpm контейнера `app` (панели, вебхуки, сайт). Образ по умолчанию 16, compose — 6. | `6` (.env.example, compose); `16` (Dockerfile) | `6` (4 vCPU); `8` (8 vCPU) | docker-compose.prod.yml, Dockerfile |
| `PHP_FPM_START_SERVERS` | Сколько воркеров php-fpm стартует сразу (`dynamic`, контейнер `app`). | `2` (compose); `4` (Dockerfile) | `2` | docker-compose.prod.yml, Dockerfile |
| `PHP_FPM_MIN_SPARE_SERVERS` | Минимум свободных воркеров (`dynamic`, `app`). | `1` (compose); `2` (Dockerfile) | `1` | docker-compose.prod.yml, Dockerfile |
| `PHP_FPM_MAX_SPARE_SERVERS` | Максимум свободных воркеров (`dynamic`, `app`). | `3` (compose); `6` (Dockerfile) | `3` | docker-compose.prod.yml, Dockerfile |
| `PHP_FPM_API_PM` | Режим пула php-fpm контейнера API: `static` (по умолчанию) или `dynamic`. Только VPS в режиме `fpm`. | `static` | `static` | docker-compose.prod.yml |
| `PHP_FPM_API_MAX_CHILDREN` | Воркеры php-fpm контейнера API (режим `fpm`). Правило: 2–4 воркера на ядро, ученикам около двух третей. | `12` | `12` (4 vCPU); `24` (8 vCPU) | docker-compose.prod.yml |
| `PHP_FPM_API_START_SERVERS` | Стартовые воркеры API при `dynamic`; при `static` не используется. | `3` | `3` | docker-compose.prod.yml |
| `PHP_FPM_API_MIN_SPARE_SERVERS` | Минимум свободных воркеров API при `dynamic`. | `2` | `2` | docker-compose.prod.yml |
| `PHP_FPM_API_MAX_SPARE_SERVERS` | Максимум свободных воркеров API при `dynamic`. | `4` | `4` | docker-compose.prod.yml |
| `PHP_FPM_MAX_REQUESTS` | После скольких запросов воркер php-fpm пересоздаётся (общий для `app` и API). | `500` | `500` | docker/php/zz-lexiflow-pool.conf, Dockerfile |
| `COMPOSE_SUBNET` | Подсеть docker-сети стека (VPS). Менять только если пересекается с сетью хоста; тогда менять все три (COMPOSE_SUBNET, COMPOSE_IP_RANGE, NGINX_IPV4) вместе. | `172.28.0.0/16` | не задавать | docker-compose.prod.yml |
| `COMPOSE_IP_RANGE` | Диапазон адресов, из которого Docker раздаёт адреса остальным контейнерам (VPS). | `172.28.1.0/24` | не задавать | docker-compose.prod.yml |
| `NGINX_IPV4` | Закреплённый адрес nginx внутри сети (VPS) — он же значение TRUSTED_PROXIES по умолчанию. Вне COMPOSE_IP_RANGE, внутри COMPOSE_SUBNET. | `172.28.0.10` | не задавать | docker-compose.prod.yml, deploy.sh |
| `CLOUDFLARE_PROXY` | Домен проксируется Cloudflare: nginx берёт IP ученика из `CF-Connecting-IP`, но только от диапазонов Cloudflare. Без этого лимиты по IP и фильтры вебхуков видят адрес Cloudflare. В Coolify nginx сам принудительно ставит `false` (там Traefik). | `false` | VPS за Cloudflare: `true`; иначе `false` | docker-compose.prod.yml, docker/nginx-entrypoint.sh |
| `CLOUDFLARE_ONLY` | ⚠️ На 443 принимать только адреса Cloudflare (остальным 403). Включать после проверки, что весь трафик идёт через Cloudflare; требует CLOUDFLARE_PROXY=true. Иначе сайт станет недоступен напрямую. | `false` | `false` (включать осознанно) | docker-compose.prod.yml, docker/nginx-entrypoint.sh |
| `CF_IPS_FALLBACK` | Путь к запасному списку IP Cloudflare внутри nginx. Служебная (тесты скрипта). | `/etc/nginx/cloudflare-ips.txt` | не задавать | docker/nginx-entrypoint.sh; нет в `.env.example` |
| `CF_REAL_IP_CONF` | Куда nginx-entrypoint пишет конфиг real-ip Cloudflare. Служебная. | `/etc/nginx/conf.d/00-cloudflare-real-ip.conf` | не задавать | docker/nginx-entrypoint.sh; нет в `.env.example` |
| `CF_ONLY_SNIPPET` | Куда пишется сниппет CLOUDFLARE_ONLY. Служебная. | `/etc/nginx/snippets-generated/cloudflare-only.conf` | не задавать | docker/nginx-entrypoint.sh; нет в `.env.example` |
| `CF_URL_V4` | Откуда nginx-entrypoint скачивает диапазоны IPv4 Cloudflare. Служебная. | `https://www.cloudflare.com/ips-v4` | не задавать | docker/nginx-entrypoint.sh; нет в `.env.example` |
| `CF_URL_V6` | Откуда скачиваются диапазоны IPv6 Cloudflare. Служебная. | `https://www.cloudflare.com/ips-v6` | не задавать | docker/nginx-entrypoint.sh; нет в `.env.example` |
| `PROXY_REAL_IP_SNIPPET` | Куда nginx-entrypoint пишет сниппет real-ip для доверенных прокси. Служебная. | `/etc/nginx/snippets-generated/realip-proxy.conf` | не задавать | docker/nginx-entrypoint.sh; нет в `.env.example` |
| `AUDIO_ORIGIN_CONF` | Куда nginx-entrypoint пишет конфиг CSP-источника озвучки. Служебная. | `/etc/nginx/conf.d/01-audio-origin.conf` | не задавать | docker/nginx-entrypoint.sh; нет в `.env.example` |
| `NGINX_ENTRYPOINT_GENERATE_ONLY` | `1` — только сгенерировать конфиги nginx и выйти (для тестов скрипта). | `0` | не задавать | docker/nginx-entrypoint.sh; нет в `.env.example` |
| `TRUSTED_PROXY_CIDRS` | Coolify: чьему `X-Forwarded-For` верит nginx (адреса Traefik в сети прокси), список CIDR. Compose берёт из `LF_PROXY_CIDRS`; сужать до подсети сети `coolify`. | `10.0.0.0/8,172.16.0.0/12,192.168.0.0/16` | Coolify: не задавать (через LF_PROXY_CIDRS) | docker/nginx-entrypoint.sh, docker-compose.coolify.yml; нет в `.env.example` |

## 6. Telegram-бот и Mini App (токены, вебхук, лимиты) и безопасность (JWT, 2FA)

Токен бота и секреты вебхука читает PHP через кэш конфига. Меню бота, кнопка Mini App и вебхук регистрируются при каждом деплое (`docker/telegram-setup.sh`, в Coolify — конец команды `lf-migrate`): после смены токена/секретов/URL нужен redeploy. 2FA панелей настроек в `.env` не имеет (работает в админке).

| Переменная | Что делает | Умолчание | Прод | Где читается |
|---|---|---|---|---|
| `TELEGRAM_BOT_TOKEN` | ⚠️ Секрет. Токен бота от BotFather. Без него бот не отвечает, платежи Stars и рассылки не работают; Octane не прогревает клиент Telegram. Маскируется в логах и Sentry. | `.env.example`: пусто; код: `` | секрет, задать обязательно | octane.php, telegram.php |
| `TELEGRAM_BOT_USERNAME` | Имя бота без `@`. Нужно для ссылок Mini App из групповых чатов (`t.me/<имя>?startapp=…`), карточек достижений и приглашений. | `.env.example`: пусто; код: `` | имя бота | telegram.php |
| `TELEGRAM_MINI_APP_SHORT_NAME` | Короткое имя Mini App из BotFather `/newapp`. Пусто = основное Mini App бота (URL `https://<домен>/twa/`). | `.env.example`: пусто; код: `` | пусто или short name | telegram.php |
| `TELEGRAM_URL_SECRET` | ⚠️ Секрет. Часть пути вебхука `/telegram/webhook/<секрет>`. Меняете вместе с повторной регистрацией вебхука. | `.env.example`: пусто; код: `` | секрет, задать (`openssl rand -hex 32`) | telegram.php |
| `TELEGRAM_HEADER_SECRET` | ⚠️ Секрет. Значение заголовка `X-Telegram-Bot-Api-Secret-Token`: Telegram присылает его с каждым вебхуком. | `.env.example`: пусто; код: `` | секрет, задать (`openssl rand -hex 32`) | telegram.php |
| `TELEGRAM_WEBHOOK_URL` | Адрес вебхука для регистрации в Telegram (`https://<домен>/telegram/webhook/<секрет>`). Пусто = вебхук не регистрируется. | `.env.example`: пусто; код: `` | полный https-адрес | telegram.php |
| `TELEGRAM_QUEUE` | Очередь заданий бота (ответы, команды). Её должен обслуживать воркер (`queue-high`). | `high` | `high` (не менять) | operations.php, telegram.php |
| `TELEGRAM_OUTBOUND_MAX_PER_MINUTE` | Сколько сообщений в минуту бот отправляет одному чату (защита от лимитов Telegram). | `20` | `20` | telegram.php |
| `TELEGRAM_OUTBOUND_GLOBAL_PER_SECOND` | Сколько сообщений в секунду бот отправляет в сумме (лимит Telegram ≈ 30/с). Рассылки и опросы берут из этого запаса. | `25` | `25` | telegram.php |
| `TELEGRAM_INBOUND_MAX_PER_MINUTE` | Сколько входящих обновлений в минуту принимается от одного пользователя. | `30` | `30` | telegram.php |
| `TELEGRAM_IP_ALLOWLIST_ENABLED` | ⚠️ Принимать вебхук только с адресов Telegram. На проде `true`: иначе вебхук примет запрос от любого, кто знает оба секрета (deploy.sh предупреждает). `false` — для локальной разработки через ngrok. | `false` | `true` | telegram.php |
| `TWA_BASE_URL` | Публичный https-адрес Mini App для кнопок бота. Пусто = APP_URL. Для локальной разработки — адрес ngrok. | пусто (.env.example); значение APP_URL (код) | пусто (= APP_URL) | twa.php |
| `TWA_JWT_SECRET` | ⚠️ Секрет. Ключ подписи JWT выдаваемого Mini App после проверки initData. Смена разлогинит всех учеников (токены короткие, 15 минут). | `.env.example`: пусто; код: `` | секрет, задать обязательно (`openssl rand -hex 64`) | twa.php |
| `TWA_JWT_TTL` | Срок жизни JWT, секунд. | `900` | `900` | twa.php |
| `TWA_JWT_ALG` | Алгоритм подписи JWT. | `HS256` | `HS256` | twa.php |
| `TWA_JWT_ISS` | Значение `iss` в JWT. | `lexiflow` | `lexiflow` | twa.php |
| `TWA_INIT_DATA_MAX_AGE` | ⚠️ Насколько старой может быть подпись initData от Telegram, секунд. Меньше — безопаснее, но Mini App, открытое давно, потребует перезапуска. | `86400` | `86400` | twa.php |
| `TWA_UNAUTHORIZED_PER_MINUTE` | Лимит неудачных попыток входа в API с одного адреса за минуту. | `60` | `60` | twa.php |
| `TWA_MAX_CARDS_PER_SESSION` | Максимум оценённых ответов (не слов) в одной тренировке; при шагах обучения урок из 25 слов требует около 75. | `200` | `200` | twa.php |

## 7. Обучение: повторения, лестница, спринт, трудные слова, ученики, контент

Читает `config/learning.php`, `config/learners.php`, `config/content.php`. Значения в `.env.example` равны умолчаниям кода: на проде эти строки не нужны, пока вы не меняете методику. Менять значения на живых учениках осторожно: они влияют на расписание карточек.

| Переменная | Что делает | Умолчание | Прод | Где читается |
|---|---|---|---|---|
| `LEARNING_ALGORITHM` | Алгоритм интервальных повторений (по умолчанию `sm2`). Постепенный переход части новых учеников на FSRS задаётся отдельно: FSRS_ROLLOUT_PERCENT. | `sm2` | `sm2` | learning.php |
| `LEARNING_STEPS` | Шаги изучения новой карточки, минуты через запятую. После последнего шага карточка переходит на интервалы в днях. | `1,10` | `1,10` | learning.php |
| `RELEARNING_STEPS` | Шаги повторного изучения после ошибки, минуты. | `10` | `10` | learning.php |
| `LEARNING_GRADUATING_INTERVAL_DAYS` | Первый интервал в днях после окончания шагов. | `1` | `1` | learning.php |
| `LEARNING_EASY_INTERVAL_DAYS` | Интервал в днях, если ученик сразу ответил «легко». | `4` | `4` | learning.php |
| `LEARNING_LEARN_AHEAD_MINUTES` | На сколько минут вперёд сессия подтягивает карточки с шагами. Не меньше самого большого шага. | `20` | `20` | learning.php |
| `LEARNING_ABANDONED_AFTER_HOURS` | Через сколько часов брошенная сессия считается заброшенной. | `12` | `12` | learning.php |
| `LEARNING_MAX_INTERVAL_DAYS` | Потолок интервала SM-2, дней (1..32767). | `3650` | `3650` | learning.php |
| `FSRS_ROLLOUT_PERCENT` | Доля НОВЫХ учеников (0..100), попадающих в тест FSRS-5; уже существующие не переходят. | `0` | `0` | learning.php |
| `FSRS_DESIRED_RETENTION` | Целевая доля запоминания для FSRS. | `0.9` | `0.9` | learning.php |
| `FSRS_WEIGHTS` | 19 параметров FSRS-5 через запятую; пусто = официальные. | пусто (закомментировано); официальные веса (код) | не задавать | learning.php |
| `LEARNING_LADDER_ENABLED` | Лестница упражнений по зрелости карточки: карточка → значение → слово среди четырёх → ввод. | `true` | `true` | learning.php |
| `LEARNING_LADDER_MEANING_ENABLED` | Ступень «значение среди четырёх переводов». `false` — подаётся как карточка. | `true` | `true` | learning.php |
| `LEARNING_LADDER_MEANING_FROM_REPETITIONS` | С какого повторения подаётся ступень «значение». | `2` | `2` | learning.php |
| `LEARNING_LADDER_CHOICE_FROM_REPETITIONS` | С какого повторения подаётся «слово среди четырёх» (или на слух). | `3` | `3` | learning.php |
| `LEARNING_LADDER_TYPED_FROM_INTERVAL_DAYS` | С какого интервала (дней) подаётся ввод слова. | `6` | `6` | learning.php |
| `LEARNING_LADDER_TYPED_IN_FREE` | Открыт ли ввод слова на тарифе Free (иначе Pro). | `false` | `false` | learning.php |
| `LEARNING_LADDER_EARLY_ENABLED` | Ранняя лестница: первая встреча — карточка, каждая следующая подача — объективное упражнение. | `true` | `true` | learning.php |
| `LEARNING_LADDER_EARLY_RECOGNITION` | Список форматов для минутных шагов и первых повторений (по кругу). | `meaning,reverse,audio` | `meaning,reverse,audio` | learning.php |
| `LEARNING_LADDER_EARLY_FORM` | Список форматов для зрелых карточек. | `reverse,audio,flash` | `reverse,audio,flash` | learning.php |
| `LEARNING_LADDER_AUDIO_REQUIRES_FILE` | Подавать упражнение на слух только при готовом аудиофайле (`audio:pregenerate`). | `true` | `true` | learning.php |
| `LEARNING_SPRINT_ENABLED` | Спринт: ежедневное повторение само заканчивается после лимита. `false` — идёт, пока карточки не кончатся. | `true` | `true` | learning.php |
| `LEARNING_SPRINT_NEW_WORDS` | Новых слов в раунде спринта. `0` = без лимита этого вида. | `6` | `6` | learning.php |
| `LEARNING_SPRINT_DUE_CARDS` | Повторений по дням в раунде спринта. `0` = без лимита этого вида. | `15` | `15` | learning.php |
| `LEARNING_SPRINT_DEBT_HOLDS_NEW` | Пока долг повторений больше лимита раунда, новые слова не вводятся. | `true` | `true` | learning.php |
| `LEARNING_HARD_ROUND_ENABLED` | Раунд трудных слов (раз в день, 6–10 слов, на которых ученик спотыкается). `false` — блок скрыт. | `true` | `true` | learning.php |
| `LEARNING_HARD_ROUND_WORDS` | Максимум слов в раунде трудных. | `10` | `10` | learning.php |
| `LEARNING_HARD_ROUND_MIN_WORDS` | Минимум подходящих слов для предложения раунда. | `6` | `6` | learning.php |
| `LEARNING_HARD_ROUND_PER_DAY` | Сколько раз в день предлагается раунд. | `1` | `1` | learning.php |
| `LEARNING_HARD_ROUND_LAPSES_FROM` | С скольких ошибок слово считается трудным. | `2` | `2` | learning.php |
| `LEARNING_HARD_ROUND_DUE_WITHIN_DAYS` | Не тянуть слово раньше срока больше чем на столько дней (`0` = только просроченные). | `2` | `2` | learning.php |
| `LEARNING_STAGE_KNOWN_FROM_INTERVAL_DAYS` | С какого интервала слово считается «известным». | `7` | `7` | learning.php |
| `LEARNING_STAGE_MASTERED_FROM_INTERVAL_DAYS` | С какого интервала слово «выучено». | `21` | `21` | learning.php |
| `LEARNING_STAGE_FRESH_REVIEW_DAYS` | Граница «силы памяти» 2 → 3 в Mini App (интервал, дней). | `3` | `3` | learning.php |
| `LEARNING_ACCEPT_LEGACY_CHOICE_QUALITY` | Принимать от старых клиентов Mini App оценку `quality` для карточек с четырьмя вариантами. Выключить, когда у всех вышла новая версия. | `true` | `true` | learning.php |
| `LEARNING_LEECH_THRESHOLD` | С скольких ошибок слово «трудное» (значок, подсказка, пара-близнец); `0` = никогда. | `4` | `4` | learning.php |
| `LEARNING_HOOKS_ENABLED` | Подсказки-ассоциации (авторская и собственная заметка ученика). | `true` | `true` | learning.php |
| `LEARNING_EXAMPLES_ROTATE` | Менять примеры предложений после выпуска карточки. | `true` | `true` | learning.php |
| `LEARNING_CONFUSABLES_ENABLED` | Не вводить похожие слова (`confusable_with`) в одно окно. | `true` | `true` | learning.php |
| `LEARNING_CONFUSABLES_WINDOW_HOURS` | Сколько часов не вводить пару-близнеца слова. | `20` | `20` | learning.php |
| `LEARNING_PRETEST_ENABLED` | Вопрос «знаете ли вы это слово?» перед первым показом нового слова. | `false` | `false` | learning.php |
| `LEARNING_SESSION_TTL_HOURS` | Через сколько часов личная сессия закрывается сама. | `12` | `12` | learning.php |
| `LEARNING_GROUP_SESSION_TTL_HOURS` | Через сколько часов закрываются устаревшие групповые сессии. | `24` | `24` | learning.php |
| `LEARNING_LESSON_REVIEW_ENABLED` | Повторение слов дня после урока (без очков лиги). | `true` | `true` | learning.php |
| `LEARNING_LESSON_REVIEW_MAX_WORDS` | Максимум слов в повторении урока. | `20` | `20` | learning.php |
| `LEARNING_LESSON_REVIEW_MAX_SERVES` | Сколько раз слово подаётся в повторении урока. | `3` | `3` | learning.php |
| `MOCK_EXAM_QUESTIONS` | Вопросов в пробном экзамене IELTS/SAT (Pro). | `40` | `40` | learning.php |
| `MOCK_EXAM_SECONDS` | Время на весь пробный экзамен, секунд. | `1200` | `1200` | learning.php |
| `MOCK_EXAM_PERCENTILE_DAYS` | Окно (дней) для расчёта процентиля результата. | `90` | `90` | learning.php |
| `MOCK_EXAM_PERCENTILE_CACHE_TTL` | Сколько секунд кэшируется распределение результатов по курсу. | `3600` | `3600` | learning.php |
| `LEARNERS_DEFAULT_TIMEZONE` | Часовой пояс нового ученика (IANA). | `Asia/Tashkent` | `Asia/Tashkent` | learners.php |
| `LEARNERS_GOALS` | Цели обучения, которые предлагаются при регистрации и в настройках, через запятую (допустимы только известные коду). Одна цель — шаг выбора цели пропускается; уже выбранные цели учеников не меняются. | `general` | `general` | learners.php |
| `LEARNERS_DEFAULT_REMINDER_TIME` | Время ежедневного напоминания у нового ученика (ЧЧ:ММ). | `19:00` | `19:00` | learners.php |
| `LEARNERS_DEFAULT_DAILY_GOAL` | Дневная цель нового ученика в карточках (10 / 20 / 40). | `10` | `10` | learners.php |
| `LEARNERS_STREAK_FREEZE_MAX` | Сколько «заморозок серии» может держать Pro-ученик (+1 в неделю); `0` = выключено. | `2` | `2` | learners.php |
| `LEARNERS_PURGE_AFTER_DAYS` | Через сколько дней после удаления аккаунта данные ученика стираются окончательно (политика обещает 30). Платёжные записи не удаляются. | `30` | `30` | learners.php |
| `LEARNERS_PURGE_MAX_PER_RUN` | Сколько учеников удаляется за один запуск ночной команды. | `500` | `500` | learners.php |
| `LEARNERS_PURGE_BATCH` | Сколько учеников удаляется за один пакет. | `50` | `50` | learners.php |
| `CONTENT_DEFAULT_COURSE_SLUG` | Slug курса платформы по умолчанию. | `default` | `default` | content.php |
| `CONTENT_PUBLISH_TRANSLATION_THRESHOLD` | Доля активных слов, которым нужны переводы на ru и uz для публикации курса (0..1). | `0.95` | `0.95` | content.php |

## 8. Напоминания ученикам

`config/learning.php`, раздел reminders; отправляет планировщик (`lf-scheduler` / `scheduler`) через очередь. Лимит Telegram ≈ 30 сообщений/с на бота.

| Переменная | Что делает | Умолчание | Прод | Где читается |
|---|---|---|---|---|
| `REMINDERS_DUE_THRESHOLD` | Сколько карточек должно ждать повторения для напоминания «N слов к повторению»; меньше — предупреждение о серии или тишина. | `1` | `1` | learning.php |
| `REMINDERS_MIN_INTERVAL_HOURS` | Минимум часов между любыми двумя напоминаниями (≥ 1). Основное правило: одно напоминание на местный день. | `2` | `2` | learning.php |
| `REMINDERS_MAX_DELAY_MINUTES` | Напоминание, застрявшее дольше этого времени (≥ 15), отбрасывается. | `120` | `120` | learning.php |
| `REMINDERS_BATCH_SIZE` | Сколько учеников выбирается одним запросом при формировании напоминаний. | `200` | `200` | learning.php |
| `REMINDERS_BACKFILL_LIMIT` | Сколько значений `next_reminder_at` дозаполняется за запуск. | `10000` | `10000` | learning.php |
| `REMINDERS_SEND_RATE_PER_SECOND` | Исходящих напоминаний в секунду (≥ 1); запуск растягивается максимум на 14 минут. Должно укладываться в TELEGRAM_OUTBOUND_GLOBAL_PER_SECOND. | `25` | `25` | learning.php |
| `REMINDERS_WINBACK_FROM_DAYS` | После скольких дней без занятий приходит «N дней без уроков». | `3` | `3` | learning.php |
| `REMINDERS_DAILY_UNTIL_DAYS` | До какого дня перерыва напоминания идут ежедневно, дальше — только в «редкие» дни. | `7` | `7` | learning.php |
| `REMINDERS_SPARSE_DAYS` | Дни перерыва (через запятую), когда напоминание ещё приходит после ежедневного периода. | `10,14,21,30,45,60` | `10,14,21,30,45,60` | learning.php |
| `REMINDERS_STOP_AFTER_DAYS` | После скольких дней перерыва напоминания прекращаются. | `60` | `60` | learning.php |
| `REMINDERS_QUIZ_ENABLED` | Напоминание-вопрос с четырьмя ответами в чате. `false` — обычный текст с одной кнопкой. | `true` | `true` | learning.php |
| `REMINDERS_QUIZ_MAX_IDLE_DAYS` | До скольких дней перерыва вопрос приходит вместо текста. | `7` | `7` | learning.php |
| `REMINDERS_QUIZ_TTL_HOURS` | Сколько часов на вопрос можно ответить. | `26` | `26` | learning.php |
| `REMINDERS_QUIZ_EXPERIMENT` | Эксперимент «вопрос против текста». Включает владелец. | `false` | `false` (включать осознанно) | learning.php |
| `REMINDERS_QUIZ_EXPERIMENT_SHARE` | Процент допущенных учеников в группе «вопрос» (остальные получают текст). Группа закреплена за учеником. | `50` | `50` | learning.php |
| `REMINDERS_QUIZ_EXPERIMENT_SALT` | Соль разбиения на группы; смена перемешивает всех заново. | `reminder-quiz-2026-11` | `reminder-quiz-2026-11` | learning.php |
| `REMINDERS_QUIZ_EXPERIMENT_STARTS_AT` | Дата начала эксперимента (UTC, `ГГГГ-ММ-ДД`): до неё разбиения нет; она же — `--from` по умолчанию у `analytics:reminder-experiment`. | пусто | пусто (до запуска эксперимента) | learning.php |
| `REMINDERS_LESSON_NUDGE_ENABLED` | Напоминание после урока: «закрепите слова в игре» через DELAY минут, если игры на этих словах не было. Раз в день, не ночью (22:00–08:00 ученика). | `true` | `true` | learning.php |
| `REMINDERS_LESSON_NUDGE_DELAY_MINUTES` | Через сколько минут после урока с новыми словами приходит это напоминание. | `45` | `45` | learning.php |
| `REMINDERS_LESSON_NUDGE_QUEUE` | Очередь задания (воркер должен её обслуживать). | `default` | `default` | learning.php |

## 9. Тарифы и биллинг: Free/Pro, цены, пробный период, провайдеры, юридические данные, рефералы

`config/billing.php`, `config/site.php`, `config/referrals.php`. Цены в минимальных единицах: UZS — тийины (сум × 100), XTR — целые звёзды; `0` = не продаётся. Провайдер продаётся только при `*_ENABLED=true` и заданных ценах. Секреты и ключи вебхуков ломают приём платежей при ошибке: после смены — redeploy и тестовый платёж.

| Переменная | Что делает | Умолчание | Прод | Где читается |
|---|---|---|---|---|
| `BILLING_FREE_NEW_WORDS_PER_DAY` | Free: сколько новых слов в день (на Pro без лимита). | `10` | `10` | billing.php |
| `BILLING_FREE_DAILY_GOAL_MAX` | Free: максимальная дневная цель в карточках (10/20/40). | `10` | `10` | billing.php |
| `BILLING_GRACE_DAYS` | Льготные дни после конца оплаченного периода (только провайдеры с автопродлением). | `3` | `3` | billing.php |
| `BILLING_TRIAL_DAYS` | Дни пробного Pro новому ученику при первом контакте (раз на аккаунт Telegram); `0` = выключено. | `14` | `14` | billing.php |
| `BILLING_TRIAL_HASH_KEY` | ⚠️ Секрет. Ключ HMAC пробных периодов (антиповтор): задать один раз и НЕ менять. Пусто = APP_KEY; при ротации APP_KEY сначала впишите сюда старое значение, иначе пробный можно получить повторно. | пусто | секрет, задать один раз | billing.php |
| `BILLING_TRIAL_OFFERS_AFTER_DAYS` | Через сколько дней после конца пробного бот предлагает Pro (через запятую, `0` = в день окончания); пусто = выключено. | `0,3,10` | `0,3,10` | billing.php |
| `BILLING_CACHE_TTL` | Сколько секунд кэшируется право ученика на функции тарифа. | `300` | `300` | billing.php |
| `BILLING_PAYWALL_MODE` | Режим окна оплаты: `coming_soon` (провайдеров ещё нет) или `purchase`. Для продаж — `purchase`. | `coming_soon` | `purchase` после подключения провайдера | billing.php |
| `BILLING_SUPPORT_CONTACT` | Контакт для учебных центров (e-mail, `@telegram` или https-ссылка); показывается в окне оплаты и на сайте, если не пусто. | `.env.example`: пусто; код: `` | контакт поддержки | billing.php |
| `BILLING_INVOICE_REQUEST_EMAIL` | Куда уходит «запросить счёт» из кабинета /org. Пусто = SITE_LEGAL_EMAIL; оба пусты — кнопки нет. | `.env.example`: пусто; код: `` | e-mail бухгалтерии | billing.php |
| `BILLING_PROMO_REJECTIONS_ALERT_THRESHOLD` | Сколько неудачных промокодов у одного ученика за окно вызывают запись `billing.promo_rejected_burst` (`0` = выключено). | `5` | `5` | billing.php |
| `BILLING_PROMO_REJECTIONS_ALERT_WINDOW` | Окно подсчёта неудачных промокодов, секунд. | `600` | `600` | billing.php |
| `BILLING_PRICE_PRO_MONTH_XTR` | Цена Pro на месяц в звёздах Telegram; `0` = не продаётся. | `150` | ваша цена | billing.php |
| `BILLING_PRICE_PRO_MONTH_UZS` | Цена Pro на месяц в тийинах (Payme/Click); `0` = не продаётся. | `2900000` (29 000 сум) | ваша цена | billing.php |
| `BILLING_PRICE_PRO_QUARTER_XTR` | Цена Pro на 3 месяца (90 дней) в звёздах; разовая покупка. | `390` | ваша цена | billing.php |
| `BILLING_PRICE_PRO_QUARTER_UZS` | Цена Pro на 3 месяца в тийинах. | `7500000` | ваша цена | billing.php |
| `BILLING_PRICE_PRO_YEAR_XTR` | Цена Pro на год в звёздах. | `1300` | ваша цена | billing.php |
| `BILLING_PRICE_PRO_YEAR_UZS` | Цена Pro на год в тийинах. | `24900000` | ваша цена | billing.php |
| `BILLING_PRICE_TUTOR_MONTH_UZS` | Цена тарифа «Репетитор» на месяц, тийины. | `12900000` | ваша цена | billing.php |
| `BILLING_PRICE_CENTER_S_MONTH_UZS` | Цена тарифа «Центр S» на месяц, тийины. | `34900000` | ваша цена | billing.php |
| `BILLING_PRICE_CENTER_M_MONTH_UZS` | Цена тарифа «Центр M» на месяц, тийины. | `84900000` | ваша цена | billing.php |
| `BILLING_ORG_YEAR_DISCOUNT_PERCENT` | Скидка на год тарифов организаций: год = месяц × 12 × (1 − скидка), `0` = без скидки. | `17` | `17` | billing.php |
| `BILLING_PRICE_TUTOR_YEAR_UZS` | Явная цена «Репетитор» на год, тийины; пусто = считается из месячной со скидкой. | пусто | пусто |  |
| `BILLING_PRICE_CENTER_S_YEAR_UZS` | Явная цена «Центр S» на год; пусто = расчёт. | пусто | пусто |  |
| `BILLING_PRICE_CENTER_M_YEAR_UZS` | Явная цена «Центр M» на год; пусто = расчёт. | пусто | пусто |  |
| `BILLING_ORDER_TTL_MINUTES` | Через сколько минут неоплаченный заказ истекает (Payme/Click отказывают по просроченному). | `1440` | `1440` | billing.php |
| `BILLING_POST_ORG_DISCOUNT_PCT` | Скидка (%) на первый месяц ученику, потерявшему место в центре. | `30` | `30` | billing.php |
| `BILLING_STARS_ENABLED` | Продажа за звёзды Telegram. Нужен токен бота и цены `*_XTR`. | `false` | `true` после проверки | billing.php |
| `BILLING_STARS_MAX_SUBSCRIPTION_PRICE` | Предел Telegram на цену подписки Stars (в звёздах); месячная цена выше предела отклоняется (`price_not_configured`). | `10000` | как умолчание | billing.php |
| `BILLING_STARS_SUBSCRIBE_WINDOW_DAYS` | Подписку Stars продают поверх оплаченного периода, только если он кончается не позже чем через N дней (иначе оплаченные дни пропадут). | `7` | как умолчание | billing.php |
| `PAYME_ENABLED` | Включить Payme. | `false` | `true` при подключении | billing.php |
| `PAYME_MERCHANT_ID` | Идентификатор мерчанта Payme (кабинет Payme). | `.env.example`: пусто; код: `` | идентификатор | billing.php |
| `PAYME_KEY` | ⚠️ Секрет. Боевой ключ Payme: им проверяются вебхуки (basic-auth). Неверный — платежи не проходят. | `.env.example`: пусто; код: `` | секрет, задать при PAYME_ENABLED=true | billing.php |
| `PAYME_TEST_KEY` | ⚠️ Секрет. Тестовый ключ Payme для проверки. | `.env.example`: пусто; код: `` | секрет только при тестировании | billing.php |
| `PAYME_ALLOW_TEST_KEY` | ⚠️ В `APP_ENV=production` тестовый ключ отвергается, пока это не `true`. Оставлять `false` после тестов (deploy.sh предупреждает). | `false` | `false` | billing.php |
| `PAYME_CHECKOUT_URL` | Адрес страницы оплаты Payme. | `https://checkout.paycom.uz` | как умолчание | billing.php |
| `PAYME_IP_ALLOWLIST` | ⚠️ IP/CIDR серверов Payme (через запятую, из кабинета). Пусто = без фильтра по адресу. Требует верных TRUSTED_PROXIES. | `.env.example`: пусто; код: `` | адреса из кабинета Payme | billing.php |
| `PAYME_CANCEL_AFTER_PERFORM_DAYS` | Сколько дней после платежа Payme может отменить его (возврат); пусто = всегда. | пусто | пусто | billing.php |
| `PAYME_FISCAL_IKPU` | Фискальные данные чека для Payme: ИКПУ товара. | `.env.example`: пусто; код: `` | ИКПУ из налоговых данных | billing.php |
| `PAYME_FISCAL_PACKAGE_CODE` | Код упаковки для чека Payme. | `.env.example`: пусто; код: `` | код | billing.php |
| `PAYME_FISCAL_VAT_PERCENT` | НДС (%) в чеке Payme. | `0` | `0` или ваша ставка | billing.php |
| `CLICK_ENABLED` | Включить Click. | `false` | `true` при подключении | billing.php |
| `CLICK_MERCHANT_ID` | Идентификатор мерчанта Click. | `.env.example`: пусто; код: `` | идентификатор | billing.php |
| `CLICK_SERVICE_ID` | Идентификатор сервиса Click. | `.env.example`: пусто; код: `` | идентификатор | billing.php |
| `CLICK_MERCHANT_USER_ID` | Идентификатор пользователя мерчанта Click. | `.env.example`: пусто; код: `` | идентификатор | billing.php |
| `CLICK_SECRET_KEY` | ⚠️ Секрет. Ключ подписи вебхуков Click. | `.env.example`: пусто; код: `` | секрет, задать при CLICK_ENABLED=true | billing.php |
| `CLICK_CHECKOUT_URL` | Адрес страницы оплаты Click. | `https://my.click.uz/services/pay` | как умолчание | billing.php |
| `CLICK_IP_ALLOWLIST` | ⚠️ IP/CIDR серверов Click (через запятую); пусто = без фильтра. | `.env.example`: пусто; код: `` | адреса из кабинета Click | billing.php |
| `CLICK_TRANSACTION_TIMEOUT_MS` | Через сколько мс незавершённая транзакция Click (Prepare) перестаёт держать оффер (у Payme фиксированно 12 часов). | `1800000` | `1800000` | billing.php |
| `SITE_LEGAL_DRAFT` | Плашка «Черновик» и noindex на /offer и /privacy. Пока юрист не одобрил тексты — `true`; `false` убирает плашку. | `true` | `false` после утверждения текстов | site.php |
| `SITE_LEGAL_NAME` | Реквизиты продавца для счетов учебных центров и оферты: наименование. Пусто = не печатается. | `.env.example`: пусто; код: `` | ваши реквизиты | site.php |
| `SITE_LEGAL_INN` | ИНН продавца. | `.env.example`: пусто; код: `` | ваши реквизиты | site.php |
| `SITE_LEGAL_ADDRESS` | Адрес продавца. | `.env.example`: пусто; код: `` | ваши реквизиты | site.php |
| `SITE_LEGAL_BANK` | Банк продавца. | `.env.example`: пусто; код: `` | ваши реквизиты | site.php |
| `SITE_LEGAL_BANK_ACCOUNT` | Расчётный счёт продавца. | `.env.example`: пусто; код: `` | ваши реквизиты | site.php |
| `SITE_LEGAL_MFO` | МФО банка. | `.env.example`: пусто; код: `` | ваши реквизиты | site.php |
| `SITE_LEGAL_PHONE` | Телефон продавца. | `.env.example`: пусто; код: `` | ваши реквизиты | site.php |
| `SITE_LEGAL_EMAIL` | E-mail продавца (и запасной адрес для запроса счёта). | `.env.example`: пусто; код: `` | ваши реквизиты | site.php |
| `REFERRALS_MILESTONES` | Пороги приглашённых друзей для награды, через запятую по возрастанию. | `3,6` | `3,6` | referrals.php |
| `REFERRALS_MILESTONE_DAYS` | Сколько дней Pro получает пригласивший на каждом пороге. | `7` | `7` | referrals.php |
| `REFERRALS_ACTIVATION_DAYS` | Сколько местных дней друг должен позаниматься, чтобы считаться активным. | `1` | `1` | referrals.php |
| `REFERRALS_ACTIVATION_REVIEWS_PER_DAY` | Минимум оценённых карточек в такой день. | `10` | `10` | referrals.php |
| `REFERRALS_ACTIVATION_WINDOW_DAYS` | В течение скольких дней от ссылки друг должен активироваться. | `14` | `14` | referrals.php |
| `REFERRALS_FLAG_LINKS_PER_DAY` | Сколько ссылок одного приглашающего за 24 часа, после которых следующая помечается и не засчитывается, пока админ не снимет пометку. | `20` | `20` | referrals.php |
| `REFERRALS_RECOVER_WINDOW_DAYS` | `referrals:recover` пересоздаёт задания только для рефералов за последние N дней. | `14` | `14` | referrals.php |

## 10. Практика, игра «Караван», баттл, кубок, лиги и рейтинги

`config/practice.php`, `config/game.php`, `config/cup.php`, `config/leagues.php`, `config/readiness.php`, `config/achievements.php`, `config/share.php`. Выключенный режим блокирует только СОЗДАНИЕ новых сессий/приглашений: открытые доигрываются.

| Переменная | Что делает | Умолчание | Прод | Где читается |
|---|---|---|---|---|
| `PRACTICE_ACCESS` | Кто имеет практику: `all` (все), `pilot` (только ученики из пилота, кнопка в /admin), `off` (никто: все точки отвечают 403, живые матчи аннулируются). | `all` | `all` | practice.php |
| `PRACTICE_PLAN` | `all` — Free и Pro; `pro` — Free получает paywall. | `all` | `all` | practice.php |
| `PRACTICE_FREE_SESSIONS_PER_DAY` | Сколько сессий практики в день может открыть Free-ученик (`0` = только Pro; пусто = без лимита). | `3` | `3` | practice.php |
| `PRACTICE_FREE_BATTLES_PER_DAY` | Сколько вызовов на баттл в день у Free (`0` = только Pro; пусто = без лимита). | `1` | `1` | practice.php |
| `PRACTICE_MODE_PAIRS` | Режим «Пары». | `true` | `true` | practice.php |
| `PRACTICE_MODE_COLLOCATION` | Режим «Словосочетания». | `true` | `true` | practice.php |
| `PRACTICE_MODE_SENTENCE` | Режим «Предложение». | `true` | `true` | practice.php |
| `PRACTICE_MODE_DICTATION` | Режим «Диктант». | `true` | `true` | practice.php |
| `PRACTICE_MODE_PAIRS_TIMED` | Режим «Пары на время». | `true` | `true` | practice.php |
| `PRACTICE_MODE_WORD_FORM` | Режим «Форма слова». | `true` | `true` | practice.php |
| `PRACTICE_MODE_ERROR_HUNT` | Режим «Найди ошибку». | `true` | `true` | practice.php |
| `PRACTICE_BATTLE` | Баттл 1 на 1. Включайте после проверки на стенде. | `false` | `true` после проверки | practice.php |
| `PRACTICE_BATTLE_PRESENCE_GRACE` | Секунд, сколько игрок баттла может молчать, прежде чем матч идёт без него. Сервер не опускает ниже 15. | `30` | `30` | practice.php |
| `READINESS_ENABLED` | «Готовность к уровню»: доля слов курса, которые ученик помнит неделю и дольше (на «Сегодня» и отдельный экран). `false` — скрыто. | `true` | `true` | readiness.php |
| `READINESS_QUIZ_ENABLED` | Викторина недели внутри готовности (`false` — 404 level_quiz_disabled). | `true` | `true` | readiness.php |
| `READINESS_QUIZ_QUESTIONS` | Вопросов в викторине (4..30). | `12` | `12` | readiness.php |
| `READINESS_QUIZ_SECONDS` | Один таймер на всю викторину, секунд (не меньше 60). | `600` | `600` | readiness.php |
| `READINESS_QUIZ_MET_SHARE` | Доля вопросов из слов, которые ученик уже встречал (0..1). | `0.67` | `0.67` | readiness.php |
| `READINESS_QUIZ_MIN_ANSWERED_RATIO` | Минимальная доля отвеченных вопросов, чтобы викторина считалась (0..1). | `0.5` | `0.5` | readiness.php |
| `READINESS_QUIZ_HISTORY_WEEKS` | Сколько недель показывает график готовности. | `12` | `12` | readiness.php |
| `GAME_ACCESS` | Кто имеет игру: `all`, `pilot` (пилот практики), `off` (все точки отвечают 403). Любое другое значение = `off`. | `all` | `all` | game.php |
| `GAME_FREE_RUNS_PER_DAY` | Бесплатных заходов на карту в день (дальше — за билет; ежедневный караван без лимита). `0` = только Pro; пусто = без лимита. | `1` | `1` | game.php |
| `GAME_FREE_BOSS_STAGES` | Боссы первых N городов курса доступны Free. | `1` | `1` | game.php |
| `GAME_FREE_BOOSTERS_PER_WEEK` | Бустеров в неделю у Free. | `1` | `1` | game.php |
| `GAME_PRO_BOOSTERS_PER_WEEK` | Бустеров в неделю у Pro. | `5` | `5` | game.php |
| `GAME_TICKETS_PER_STREAK_WEEK` | Билетов за каждые 7 дней серии. | `1` | `1` | game.php |
| `GAME_TICKETS_PER_REFERRAL` | Билетов пригласившему за активного друга. | `3` | `3` | game.php |
| `GAME_TICKETS_MAX` | Максимум билетов на балансе. | `10` | `10` | game.php |
| `GAME_LEAGUE_DAILY_CAP` | Потолок очков лиги от игры за местный день. | `40` | `40` | game.php |
| `GAME_CLASS_CENTERS_ONLY` | Караван класса только для центров с живой подпиской (`true`) или для всех групп (`false`). | `true` | `true` | game.php |
| `CUP_ACCESS` | Кубок друзей Telegram-группы: `off` (выключен, бот не отвечает на /cup), `pilot` (только группы с `meta.cup_pilot`), `all`. Нужны команды планировщика и воркер `default`. | `off` | `off` до запуска кубка | cup.php |
| `CUP_DUELS` | Дуэли кубка. Нужны PRACTICE_BATTLE=true и PRACTICE_ACCESS не `off`. `false` — все точки дуэлей отвечают 409. | `false` | `false` | cup.php |
| `CUP_DUEL_ACTIONS_PER_MINUTE` | Лимит действий дуэли (вызов/принятие/отказ/отмена) на ученика в минуту. | `20` | `20` | cup.php |
| `CUP_DUEL_POLLS_PER_MINUTE` | Лимит опросов состояния одной дуэли на ученика в минуту. | `40` | `40` | cup.php |
| `CUP_TIMEZONE` | Часовой пояс кубка (границы недель). | `Asia/Tashkent` | `Asia/Tashkent` | cup.php |
| `CUP_COURSE_A1` | Slug курса уровня A1 для кубка; пусто = первый опубликованный публичный курс этого уровня. | пусто | пусто |  |
| `CUP_COURSE_A2` | То же для A2. | пусто | пусто |  |
| `CUP_COURSE_B1` | То же для B1. | пусто | пусто |  |
| `CUP_COURSE_B2` | То же для B2. | пусто | пусто |  |
| `CUP_COURSE_C1` | То же для C1. | пусто | пусто |  |
| `LEAGUES_ENABLED` | Недельные лиги (закрытие в понедельник 00:00 по LEAGUES_TIMEZONE, страховочный запуск 00:05). | `true` | `true` | leagues.php |
| `LEAGUES_TIMEZONE` | Часовой пояс лиг и месячного рейтинга. | `Asia/Tashkent` | `Asia/Tashkent` | leagues.php |
| `LEAGUES_GROUP_CAPACITY` | Участников в группе лиги (не больше 500). | `30` | `30` | leagues.php |
| `LEAGUES_PROMOTE` | Сколько лучших в группе повышается при закрытии недели (нижний дивизион не понижает, верхний не повышает). | `5` | `5` | leagues.php |
| `LEAGUES_DEMOTE` | Сколько худших в группе понижается при закрытии недели. | `5` | `5` | leagues.php |
| `LEAGUES_POINTS_REVIEW` | Очков за повторение. | `1` | `1` | leagues.php |
| `LEAGUES_POINTS_CORRECT` | Очков за верный ответ. | `1` | `1` | leagues.php |
| `LEAGUES_POINTS_NEW_WORD` | Очков за новое слово. | `2` | `2` | leagues.php |
| `LEAGUES_POINTS_GOAL_MET` | Очков за выполненную дневную цель. | `10` | `10` | leagues.php |
| `LEAGUES_STANDINGS_CACHE_SECONDS` | Сколько секунд кэшируется таблица лиги. | `60` | `60` | leagues.php |
| `LEAGUES_NOTIFY_TTL_HOURS` | Личное сообщение с итогом недели, которое не удалось отправить за столько часов, отбрасывается. | `12` | `12` | leagues.php |
| `LEAGUES_NOTIFY_BATCH_SIZE` | Сколько сообщений с итогами недели отправляет одно задание. | `100` | `100` | leagues.php |
| `LEAGUES_NOTIFY_BATCH_SECONDS` | Сколько секунд одно задание рассылки итогов отправляет, потом передаёт остаток новому (держать заметно меньше таймаута воркера 120). | `30` | `30` | leagues.php |
| `LEAGUES_MONTHLY_ENABLED` | Месячный рейтинг с призами. | `true` | `true` | leagues.php |
| `LEAGUES_MONTHLY_DAILY_CAP` | Максимум очков в день в месячной сумме (`0` = без потолка). | `300` | `300` | leagues.php |
| `LEAGUES_MONTHLY_TOP` | Сколько строк в публичном месячном топе. | `50` | `50` | leagues.php |
| `LEAGUES_MONTHLY_PLACES` | Сколько мест получают приз при подтверждении месяца. | `3` | `3` | leagues.php |
| `LEAGUES_MONTHLY_FREE_PLACES` | Призовых мест в таблице Free (очки v2). | `3` | `3` | leagues.php |
| `LEAGUES_MONTHLY_FREE_TIE_RESERVE` | Сколько дополнительных победителей при ничьей на призовом месте в Free. | `1` | `1` | leagues.php |
| `LEAGUES_MONTHLY_PRO_PLACES` | Призовых мест в таблице Pro. | `3` | `3` | leagues.php |
| `LEAGUES_MONTHLY_PRO_TIE_RESERVE` | Дополнительные победители при ничьей в Pro. | `1` | `1` | leagues.php |
| `LEAGUES_MONTHLY_CANDIDATES` | Сколько лучших допущенных кандидатов фиксируется при закрытии месяца (запас на дисквалификации). | `10` | `10` | leagues.php |
| `LEAGUES_MONTHLY_MIN_ACTIVE_DAYS` | Минимум дней месяца с очками для права на приз. | `10` | `10` | leagues.php |
| `LEAGUES_MONTHLY_MIN_ACCOUNT_DAYS` | Минимальный возраст аккаунта (дней) на конец месяца для права на приз. | `14` | `14` | leagues.php |
| `LEAGUES_MONTHLY_CLOSE_DELAY_MINUTES` | Через сколько минут после 1-го числа 00:00 закрывается месяц. | `180` | `180` | leagues.php |
| `LEAGUES_MONTHLY_REFRESH_RECENT_DAYS` | За сколько последних дней пересчитывается месячная таблица. | `3` | `3` | leagues.php |
| `LEAGUES_MONTHLY_TOP_CACHE_SECONDS` | Сколько секунд кэшируется месячный топ. | `120` | `120` | leagues.php |
| `LEAGUES_MONTHLY_PRIZE_1_RU` | Приз за 1 место по умолчанию (русский текст); админ меняет призы месяца в /admin. Пусто = блока призов нет. | `.env.example`: пусто; код: `` | текст приза | leagues.php |
| `LEAGUES_MONTHLY_PRIZE_1_UZ` | Приз за 1 место (узбекский). | `.env.example`: пусто; код: `` | текст приза | leagues.php |
| `LEAGUES_MONTHLY_PRIZE_2_RU` | Приз за 2 место (русский). | `.env.example`: пусто; код: `` | текст приза | leagues.php |
| `LEAGUES_MONTHLY_PRIZE_2_UZ` | Приз за 2 место (узбекский). | `.env.example`: пусто; код: `` | текст приза | leagues.php |
| `LEAGUES_MONTHLY_PRIZE_3_RU` | Приз за 3 место (русский). | `.env.example`: пусто; код: `` | текст приза | leagues.php |
| `LEAGUES_MONTHLY_PRIZE_3_UZ` | Приз за 3 место (узбекский). | `.env.example`: пусто; код: `` | текст приза | leagues.php |
| `LEAGUES_MONTHLY_SIGNAL_MIN_ACCURACY` | Сигнал админу: точность ниже порога (0..1) подозрительна. Решение автоматически не принимается. | `0.55` | `0.55` | leagues.php |
| `LEAGUES_MONTHLY_SIGNAL_MAX_ACCURACY` | Сигнал админу: точность выше порога подозрительна. | `0.98` | `0.98` | leagues.php |
| `LEAGUES_MONTHLY_SIGNAL_MIN_MS_PER_REVIEW` | Сигнал: быстрее порога (мс на ответ) подозрительно. | `1500` | `1500` | leagues.php |
| `LEAGUES_MONTHLY_SIGNAL_YOUNG_ACCOUNT_DAYS` | Сигнал: аккаунт моложе порога (дней). | `30` | `30` | leagues.php |
| `LEAGUES_MONTHLY_SIGNAL_SPIKE_RATIO` | Сигнал: резкий скачок очков во сколько раз. | `3.0` | `3.0` | leagues.php |
| `LEAGUES_MONTHLY_SIGNAL_CAPPED_DAYS` | Сигнал: сколько дней упиралось в дневной потолок. | `5` | `5` | leagues.php |
| `LEAGUES_SCORING_MODE` | Очки слов v2: `off`  |  `live`. Не `off` также подаёт `meaning` вместо `flash` на зрелой ступени ранней лестницы. Держать `off`, пока экраны v2 не выпущены. |  `shadow` (пишутся, не показываются)  | `off` до запуска v2 |
| `LEAGUES_SCORING_GAME_ENABLED` | Начислять очки v2 и за игру. | `true` | `true` | leagues.php |
| `LEAGUES_SCORING_CREDITS_RETENTION_DAYS` | Сколько дней хранить журнал начислений `score_credits` (ночная очистка; текущий и неподтверждённый месяц не трогается). | `180` | `180` | leagues.php |
| `LEAGUES_SCORING_V2_STARTS_ON` | Первый день периодов, считающихся по правилам v2 (`ГГГГ-ММ-ДД`, понедельник и/или 1-е число); пусто = не запланировано. | пусто | пусто | leagues.php |
| `LEAGUES_ALL_TIME_TOP_CACHE_SECONDS` | Сколько секунд кэшируется топ «за всё время» и число участников. | `120` | `120` | leagues.php |
| `LEAGUES_REGIONS_MIN_PARTICIPANTS` | С какого числа участников показывается таблица региона (меньше — скрыта). | `5` | `5` | leagues.php |
| `ACHIEVEMENTS_ENABLED` | Достижения и награды. | `true` | `true` | achievements.php |
| `ACHIEVEMENT_CARD_ART_PATH` | Папка с иллюстрациями карточек достижений `<семейство>.png`; пусто = `resources/images/cards`. Нет файла — рисуется медаль. | пусто | пусто | achievements.php |
| `SHARE_ENABLED` | «Поделиться» через бота с кнопкой (`POST /api/twa/share/prepare`). | `true` | `true` | share.php |

## 11. Опросы и объявления (рассылки)

`config/polls.php` (опросы в боте, docs/35 §1) и `config/broadcasts.php` (объявления из /admin, docs/41). Обе рассылки отправляют только пока весь бот ниже `*_SEND_PER_SECOND` сообщений в секунду (всего, с учётом ответов и напоминаний) и ограничены `TELEGRAM_OUTBOUND_GLOBAL_PER_SECOND`. Очередь `low` обслуживает один воркер (`queue-low` / `lf-queue-low`), он же озвучка (`tts`). Не запускайте рассылку во время закрытия недели/месяца лиги и деплоя.

| Переменная | Что делает | Умолчание | Прод | Где читается |
|---|---|---|---|---|
| `POLLS_QUEUE` | Очередь заданий отправки опросов (воркер должен её обслуживать). | `low` | `low` | polls.php |
| `POLLS_SEND_PER_SECOND` | Потолок скорости отправки опросов, сообщений/с по всему боту (`0` = без своего потолка, для тестов). | `15` | `15` | polls.php |
| `POLLS_WORKERS` | Сколько цепочек заданий запускается на один опрос; двух хватает для потолка. | `2` | `2` | polls.php |
| `POLLS_BATCH_SIZE` | Сколько получателей берёт одно задание за раз. | `100` | `100` | polls.php |
| `POLLS_BATCH_SECONDS` | Сколько секунд задание отправляет, прежде чем передать остаток новому. | `30` | `30` | polls.php |
| `POLLS_LEASE_SECONDS` | Через сколько секунд строка, которую никто не отправил (упал воркер), возвращается другим воркерам. Больше пакета. | `300` | `300` | polls.php |
| `POLLS_STUCK_MINUTES` | Строка в состоянии `sending` дольше этого времени становится `unknown` и больше не отправляется (`polls:sweep`). | `15` | `15` | polls.php |
| `POLLS_BROADCAST_TTL_HOURS` | Срок рассылки от запуска: после него задания не выполняются, остаток не отправляется. | `24` | `24` | polls.php |
| `POLLS_INSERT_CHUNK` | Сколько учеников записывается одним INSERT при запуске. | `2000` | `2000` | polls.php |
| `POLLS_IMAGE_MAX_KB` | Максимальный размер картинки опроса (JPEG/PNG), КБ. | `5120` | `5120` | polls.php |
| `POLLS_RETENTION_DAYS` | Через сколько дней после закрытия опроса удаляются доставки и голоса (ночной `polls:prune`); итоги остаются. | `365` | `365` | polls.php |
| `POLLS_PRUNE_CHUNK` | Сколько строк удаляется одним запросом при очистке. | `5000` | `5000` | polls.php |
| `BROADCASTS_QUEUE` | Очередь заданий отправки объявлений. | `low` (код) | `low` | broadcasts.php; нет в `.env.example` |
| `BROADCASTS_SEND_PER_SECOND` | Потолок скорости объявлений, сообщений/с по всему боту (`0` = без потолка). | `15` (код) | `15` | broadcasts.php; нет в `.env.example` |
| `BROADCASTS_WORKERS` | Сколько цепочек заданий на одно объявление. | `2` (код) | `2` | broadcasts.php; нет в `.env.example` |
| `BROADCASTS_BATCH_SIZE` | Сколько получателей берёт одно задание за раз. | `100` (код) | `100` | broadcasts.php; нет в `.env.example` |
| `BROADCASTS_BATCH_SECONDS` | Сколько секунд задание отправляет до передачи остатка. | `30` (код) | `30` | broadcasts.php; нет в `.env.example` |
| `BROADCASTS_LEASE_SECONDS` | Через сколько секунд невыполненная строка возвращается другим воркерам. | `300` (код) | `300` | broadcasts.php; нет в `.env.example` |
| `BROADCASTS_STUCK_MINUTES` | Строка в `sending` дольше этого времени становится `unknown` и не отправляется повторно (`broadcasts:sweep`). | `15` (код) | `15` | broadcasts.php; нет в `.env.example` |
| `BROADCASTS_TTL_HOURS` | Срок объявления от запуска; что не ушло — пропускается (`expired`). | `24` (код) | `24` | broadcasts.php; нет в `.env.example` |
| `BROADCASTS_INSERT_CHUNK` | Сколько учеников/групп записывается одним INSERT при запуске. | `2000` (код) | `2000` | broadcasts.php; нет в `.env.example` |
| `BROADCASTS_IMAGE_MAX_KB` | Максимальный размер картинки объявления (JPEG/PNG), КБ; хранится на приватном диске. | `5120` (код) | `5120` | broadcasts.php; нет в `.env.example` |
| `BROADCASTS_RETENTION_DAYS` | Через сколько дней после завершения удаляются строки доставки объявления (итоги остаются). | `180` (код) | `180` | broadcasts.php; нет в `.env.example` |
| `BROADCASTS_PRUNE_CHUNK` | Сколько строк доставки удаляется одним запросом при очистке. | `5000` (код) | `5000` | broadcasts.php; нет в `.env.example` |

## 12. Озвучка слов (TTS), диски и Cloudflare R2

`config/twa.php`, `config/filesystems.php`. Синтез идёт только заданиями очереди `tts` (воркер `queue-low` / `lf-queue-low`), по запросу ученика — никогда. Смена голоса/битрейта = другие файлы (поднимите `TTS_AUDIO_VERSION`).

| Переменная | Что делает | Умолчание | Прод | Где читается |
|---|---|---|---|---|
| `TTS_DRIVER` | Синтезатор: `deepgram` (основной), `google`, `http` (edge-tts-совместимый сервис `TTS_SERVICE_URL`) или `null` (ничего; задания падают с `tts_service_not_configured`). Не задан: `http`, если задан TTS_SERVICE_URL, иначе `null`. | `deepgram` (.env.example); не задан (код) | `deepgram` | twa.php |
| `TTS_SERVICE_URL` | Адрес edge-tts-совместимого сервиса для драйвера `http`. На проде с Deepgram не нужен. | `http://tts:8000` (.env.example); пусто (код) | пусто (при deepgram) | twa.php |
| `TTS_SERVICE_TIMEOUT` | Таймаут ответа сервиса `http`, секунд. | `8` | `8` | twa.php |
| `DEEPGRAM_API_KEY` | ⚠️ Секрет. API-ключ Deepgram (роль Member). Пусто — озвучка не работает, `/health/ready` покажет `"tts": "degraded"`. | `.env.example`: пусто; код: `` | секрет, задать при TTS_DRIVER=deepgram | twa.php |
| `DEEPGRAM_TTS_CHAR_LIMIT` | Предел символов на ВЕСЬ разовый кредит Deepgram (не в месяц; счётчик не обнуляется). 6 000 000 ≈ 180 $ из 200 $. Пополнили счёт — поднимите предел. `0` — синтез запрещён. Исчерпан: слова ждут, диктанты `tts_credit_limit_reached`. | `6000000` | по остатку кредита | twa.php |
| `DEEPGRAM_TTS_RATE_PER_MINUTE` | Запросов к Deepgram в минуту на все воркеры (задание ждёт до 30 с). | `150` | `150` | twa.php |
| `DEEPGRAM_TTS_BIT_RATE` | Битрейт mp3: `48000` или `32000`. Смена = другой звук: поднимите TTS_AUDIO_VERSION. | `48000` | `48000` | twa.php |
| `DEEPGRAM_TTS_MAX_CHARS` | Самый длинный текст одного запроса, символов (предел Deepgram 2000). | `2000` | `2000` | twa.php |
| `DEEPGRAM_TTS_TIMEOUT` | Секунд ждать ответа Deepgram (соединение 5 с). | `20` | `20` | twa.php |
| `GOOGLE_TTS_CREDENTIALS` | Путь к JSON-ключу сервисного аккаунта Google ВНУТРИ контейнера (не содержимое JSON). В Docker всегда `/run/secrets/google-tts.json`. | `.env.example`: пусто; код: `` | только при TTS_DRIVER=google: `/run/secrets/google-tts.json` | twa.php |
| `GOOGLE_TTS_KEY_FILE` | Путь к файлу ключа Google на ХОСТЕ: compose монтирует его только для чтения в `app`, `queue-low` и `scheduler`. Не задан — монтируется `/dev/null` (`tts_credentials_invalid`). Читает compose (нужен redeploy). | `/dev/null` (compose) | только при google: путь на хосте, права 0400 | docker-compose.prod.yml, docker-compose.coolify.yml |
| `GOOGLE_TTS_TIMEOUT` | Секунд ждать ответа Google. | `20` | `20` | twa.php |
| `TTS_RATE_PER_MINUTE` | Только для google: запросов в минуту на все воркеры. | `150` | `150` | twa.php |
| `TTS_MONTHLY_CHAR_LIMIT` | Только для google: символов в месяц (по тихоокеанскому времени, как счёт Google; бесплатно 1 000 000). Достигнут — слова ждут следующего месяца. | `900000` | `900000` | twa.php |
| `TTS_QUEUE_ATTENTION_SIZE` | «Требуют внимания» в /admin: очередь `tts` длиннее этого числа заданий. | `3000` | `3000` | twa.php |
| `TTS_VOICE` | Голос синтеза. Пусто: `aura-2-thalia-en` для deepgram, иначе `en-US-AriaNeural`. Чужое имя для драйвера = ошибка `tts_voice_unsupported` на каждом слове. Смена = новые файлы. | `.env.example`: пусто; код: `` | пусто | twa.php |
| `TTS_AUDIO_VERSION` | Версия файлов озвучки: входит в хеш; смена перегенерирует все файлы. | `1` | `1` (повышать при смене голоса/битрейта) | twa.php |
| `TTS_AUDIO_DISK` | Где лежат файлы слов: `public` (этот сервер, `https://<APP_URL>/audio/<хеш>.mp3`) или `audio` (Cloudflare R2). Перенос файлов: `php artisan audio:migrate-disk --from=public --to=audio`. | `public` | `public` или `audio` | twa.php |
| `TTS_PUBLIC_DISK_AUDIO_URL` | Начало адреса файла на диске `public`: `{значение}/audio/<хеш>.mp3`. По умолчанию APP_URL. `${APP_URL}/storage` вернёт старые адреса. | не задано (закомментировано); значение APP_URL (код) | не задавать | twa.php |
| `AUDIO_ACCESS_KEY_ID` | ⚠️ Секрет. Ключ доступа R2 для диска `audio` (отдельный бакет и токен только на него). | пусто | секрет, если TTS_AUDIO_DISK=audio | filesystems.php |
| `AUDIO_SECRET_ACCESS_KEY` | ⚠️ Секрет. Секретный ключ R2 для диска `audio`. | пусто | секрет, если TTS_AUDIO_DISK=audio | filesystems.php |
| `AUDIO_DEFAULT_REGION` | Регион R2. | `auto` (в коде умолчания нет) | `auto` | filesystems.php |
| `AUDIO_BUCKET` | Имя бакета R2 для озвучки. | пусто | имя бакета | filesystems.php |
| `AUDIO_ENDPOINT` | Адрес S3 API R2: `https://<account-id>.r2.cloudflarestorage.com` (без имени бакета). | `https://<account-id>.r2.cloudflarestorage.com` (в коде умолчания нет) | адрес вашего аккаунта R2 | filesystems.php |
| `AUDIO_PUBLIC_URL` | Публичный домен бакета (Custom Domain в R2), без `/` в конце, только https. Из него nginx берёт домен для CSP `media-src` Mini App. ⚠️ После смены пересоздайте контейнер nginx (в Coolify — lf-nginx): CSP пишется при его старте; читает и compose. | пусто | `https://audio.ваш-домен` при R2; иначе пусто | config/filesystems.php, docker-compose.prod.yml, docker-compose.coolify.yml, docker/nginx-entrypoint.sh |
| `AUDIO_USE_PATH_STYLE_ENDPOINT` | Адресация бакета через путь (для некоторых S3-совместимых хранилищ). R2: `false`. | `false` | `false` | filesystems.php |

## 13. Файлы и резервные копии

`config/filesystems.php`, `config/backup.php` (spatie/laravel-backup). Бэкап БД делает `lf-migrate` перед миграциями (Coolify) и планировщик по расписанию. Диск `backups` — отдельный приватный бакет Cloudflare R2 со своим токеном (Object Read & Write), никогда не публичный.

| Переменная | Что делает | Умолчание | Прод | Где читается |
|---|---|---|---|---|
| `FILESYSTEM_DISK` | Диск файлов по умолчанию Laravel. | `local` | `local` | filament.php, filesystems.php |
| `BACKUP_DISKS` | ⚠️ Куда класть бэкапы, через запятую: `local` (диск сервера `storage/app/private/<APP_NAME>`), `backups` (R2), `local,backups`. На проде нужен внешний диск: иначе копия гибнет вместе с сервером (deploy.sh предупреждает). | `local` | `backups` или `local,backups` | backup.php |
| `BACKUP_ARCHIVE_PASSWORD` | ⚠️ Секрет. Пароль шифрования архивов бэкапа (минимум 32 случайных байта: `openssl rand -base64 48`). Пусто — бэкап не шифруется или запуск падает. Потеряли — архивы не расшифровать. | пусто | секрет, задать обязательно | backup.php |
| `BACKUP_NOTIFICATION_MAIL` | Куда присылать уведомления об успехе/сбое бэкапа. Нужна рабочая почта (раздел «Почта»). | пусто | e-mail администратора | backup.php |
| `BACKUP_ACCESS_KEY_ID` | ⚠️ Секрет. Ключ доступа R2 диска `backups`. | пусто | секрет, если BACKUP_DISKS содержит backups | filesystems.php |
| `BACKUP_SECRET_ACCESS_KEY` | ⚠️ Секрет. Секретный ключ R2 диска `backups`. | пусто | секрет, если BACKUP_DISKS содержит backups | filesystems.php |
| `BACKUP_DEFAULT_REGION` | Регион R2 диска `backups`. | `auto` (в коде умолчания нет) | `auto` | filesystems.php |
| `BACKUP_BUCKET` | Имя бакета бэкапов (приватный). | пусто | имя бакета | filesystems.php |
| `BACKUP_ENDPOINT` | Адрес S3 API R2 для бэкапов `https://<account-id>.r2.cloudflarestorage.com`. | `https://<account-id>.r2.cloudflarestorage.com` (в коде умолчания нет) | адрес аккаунта R2 | filesystems.php |
| `BACKUP_USE_PATH_STYLE_ENDPOINT` | Адресация бакета через путь. R2: `false`. | `false` | `false` | filesystems.php |
| `AWS_ACCESS_KEY_ID` | Ключ стандартного S3-диска Laravel `s3` (и Amazon SES/SQS, если бы они использовались). Приложение их не использует. | пусто | не задавать | cache.php, filesystems.php, queue.php, services.php |
| `AWS_SECRET_ACCESS_KEY` | Секретный ключ стандартного диска `s3` (секрет, если используется). Не используется. | пусто | не задавать | cache.php, filesystems.php, queue.php, services.php |
| `AWS_DEFAULT_REGION` | Регион стандартного диска `s3`. Не используется. | `.env.example`: пусто; код: `us-east-1` | не задавать | cache.php, filesystems.php, queue.php, services.php |
| `AWS_BUCKET` | Бакет стандартного диска `s3`. Не используется. | пусто | не задавать | filesystems.php |
| `AWS_URL` | Публичный URL стандартного диска `s3`. Не используется. | пусто | не задавать | filesystems.php |
| `AWS_ENDPOINT` | Адрес API стандартного диска `s3`. Не используется. | пусто | не задавать | filesystems.php |
| `AWS_USE_PATH_STYLE_ENDPOINT` | Адресация через путь для стандартного диска `s3`. Не используется. | `false` | не задавать | filesystems.php |

## 14. Почта

`config/mail.php`. Почта нужна для «забыл пароль» панелей /org, уведомлений бэкапа и запросов счетов. По умолчанию письма пишутся в лог (`log`): на проде задайте реальный SMTP.

| Переменная | Что делает | Умолчание | Прод | Где читается |
|---|---|---|---|---|
| `MAIL_MAILER` | Способ отправки: `log` (в лог, никуда не уходит), `smtp`, `sendmail` и т. д. На проде без SMTP письма не доходят. | `log` | `smtp` (почтовый сервис) | mail.php |
| `MAIL_HOST` | Адрес SMTP-сервера. | `mailpit` (.env.example); `127.0.0.1` (код) | хост вашего SMTP | mail.php |
| `MAIL_PORT` | Порт SMTP. | `1025` (.env.example); `2525` (код) | `587` или `465` | mail.php |
| `MAIL_USERNAME` | Логин SMTP. | `null` (в коде умолчания нет) | логин, если нужен | mail.php |
| `MAIL_PASSWORD` | ⚠️ Секрет. Пароль SMTP. | `null` (в коде умолчания нет) | секрет | mail.php |
| `MAIL_ENCRYPTION` | Шифрование SMTP в старых версиях Laravel. Новый код его не читает: схему задаёт `MAIL_SCHEME` (по умолчанию определяется портом). | `null` (в коде умолчания нет) | не задавать |  |
| `MAIL_SCHEME` | Схема SMTP: `smtp` или `smtps`; пусто = схема выбирается автоматически. | не задано | пусто | mail.php; нет в `.env.example` |
| `MAIL_URL` | Единая строка подключения к почтовому серверу (переопределяет host/port/user). | не задано | не задавать | mail.php; нет в `.env.example` |
| `MAIL_EHLO_DOMAIN` | Домен в приветствии SMTP (EHLO). По умолчанию хост APP_URL. | `parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST)` (код) | как умолчание | mail.php; нет в `.env.example` |
| `MAIL_FROM_ADDRESS` | Адрес отправителя писем (также письма бэкапа). | `hello@lexiflow.local` (.env.example); `hello@example.com` (код) | адрес вашего домена | backup.php, mail.php |
| `MAIL_FROM_NAME` | Имя отправителя; по умолчанию название бренда. | `${APP_BRAND}` (.env.example); `APP_BRAND` (код) | как умолчание (`APP_BRAND`) | backup.php, mail.php |
| `MAIL_LOG_CHANNEL` | Канал логов для драйвера почты `log`. | не задано | не задавать | mail.php; нет в `.env.example` |
| `MAIL_SENDMAIL_PATH` | Путь к sendmail для драйвера `sendmail`. | `/usr/sbin/sendmail -bs -i` (код) | не задавать | mail.php; нет в `.env.example` |
| `POSTMARK_API_KEY` | Ключ Postmark (секрет, если используется). Приложение работает через SMTP. | не задано | не задавать | services.php; нет в `.env.example` |
| `POSTMARK_MESSAGE_STREAM_ID` | Поток сообщений Postmark. Не используется. | не задано | не задавать | mail.php; нет в `.env.example` |
| `RESEND_API_KEY` | Ключ Resend (секрет, если используется). Не используется. | не задано | не задавать | services.php; нет в `.env.example` |
| `SLACK_BOT_USER_OAUTH_TOKEN` | Токен Slack-бота (секрет, если используется). Не используется. | не задано | не задавать | services.php; нет в `.env.example` |
| `SLACK_BOT_USER_DEFAULT_CHANNEL` | Канал Slack по умолчанию. Не используется. | не задано | не задавать | services.php; нет в `.env.example` |

## 15. Организации, панели /admin и /org, аналитика, эксплуатация

`config/organizations.php`, `config/filament.php`, `config/operations.php`, `config/analytics.php`, `config/auth.php`.

| Переменная | Что делает | Умолчание | Прод | Где читается |
|---|---|---|---|---|
| `ORGANIZATIONS_INVITE_BURST_PER_DAY` | Сколько вступлений по одному коду приглашения за 24 часа, после которых в лог пишется предупреждение `organizations.join_burst` (вступление не блокируется). | `50` | `50` | organizations.php |
| `ORGANIZATIONS_AUTO_ACTIVATE_LINKED_GROUPS` | Группа, привязанная из чата проверенным владельцем центра с живой подпиской, становится активной сразу. | `true` | `true` | organizations.php |
| `ORGANIZATIONS_MEMBER_INVITES_PER_ORG_PER_HOUR` | Лимит «Добавить ученика» в /org на организацию в час (считаются все вызовы). | `30` | `30` | organizations.php |
| `ORGANIZATIONS_MEMBER_INVITES_PER_STAFF_PER_HOUR` | Лимит «Добавить ученика» на сотрудника в час. | `20` | `20` | organizations.php |
| `ORGANIZATIONS_MEMBER_INVITE_DM_COOLDOWN_DAYS` | Один центр отправляет одному ученику сообщение «Вступить / Отклонить» не чаще раза в N дней. | `7` (код) | `7` | organizations.php; нет в `.env.example` |
| `VITE_PUSHER_APP_KEY` | Закомментировано в config/filament.php (блок Echo): фактически не читается. | не задано | не задавать | filament.php; нет в `.env.example` |
| `VITE_PUSHER_APP_CLUSTER` | Закомментировано в config/filament.php (блок Echo): фактически не читается. | не задано | не задавать | filament.php; нет в `.env.example` |
| `VITE_PUSHER_HOST` | Закомментировано в config/filament.php (блок Echo): фактически не читается. | не задано | не задавать | filament.php; нет в `.env.example` |
| `VITE_PUSHER_PORT` | Закомментировано в config/filament.php (блок Echo): фактически не читается. | не задано | не задавать | filament.php; нет в `.env.example` |
| `READINESS_HEARTBEAT_MAX_AGE` | `/health/ready`: насколько старым может быть пульс планировщика, секунд, прежде чем проба станет красной. | `180` | `180` | operations.php |
| `READINESS_QUEUE_MAX_SIZE` | `/health/ready`: максимальная длина очередей `high` и `default`. | `1000` | `1000` | operations.php |
| `READINESS_QUEUE_HEARTBEAT_MAX_AGE` | `/health/ready`: насколько старым может быть пульс воркеров очередей `high` и `low`, секунд. | `300` | `300` | operations.php |
| `PRODUCT_EVENTS_RETENTION_DAYS` | Сколько дней хранится журнал событий продукта (ночная очистка `model:prune`). | `400` | `400` | operations.php |
| `NOTIFICATIONS_LOG_RETENTION_DAYS` | Сколько дней хранится журнал уведомлений. | `400` | `400` | operations.php |
| `CLIENT_TIMING_SAMPLE_PERCENT` | Какая доля открытий Mini App (0..100) присылает замеры скорости первого экрана и ответа (без персональных данных). `0` — выключено и на сервере, и в Mini App. Читать: `php artisan analytics:client-timing --days=7`. | `10` | `10` | analytics.php |
| `AUTH_GUARD` | Гвард авторизации Laravel по умолчанию (стандарт, не меняется). | `web` (код) | не задавать | auth.php; нет в `.env.example` |
| `AUTH_MODEL` | Класс модели пользователя (стандарт). | `User::class` (код) | не задавать | auth.php; нет в `.env.example` |
| `AUTH_PASSWORD_BROKER` | Брокер сброса паролей (стандарт). | `users` (код) | не задавать | auth.php; нет в `.env.example` |
| `AUTH_PASSWORD_RESET_TOKEN_TABLE` | Таблица токенов сброса пароля (стандарт). | `password_reset_tokens` (код) | не задавать | auth.php; нет в `.env.example` |
| `AUTH_PASSWORD_TIMEOUT` | Секунд до повторного запроса пароля для опасных действий (стандарт). | `10800` (код) | не задавать | auth.php; нет в `.env.example` |

## 16. Лимиты памяти и ресурсы контейнеров (Coolify)

Только `docker-compose.coolify.yml`: читает сам compose (при выкладке), не PHP. Изменение применяется после redeploy в Coolify. Умолчания равны прежним фиксированным значениям. ⚠️ Контейнер, упёршийся в лимит, убивается OOM-killer'ом и перезапускается: следите за `docker stats`.

| Переменная | Что делает | Умолчание | Прод | Где читается |
|---|---|---|---|---|
| `APP_MEM_LIMIT` | Лимит памяти `lf-app` (php-fpm: панели, вебхуки, сайт). | `768m` | `768m` | docker-compose.coolify.yml; нет в `.env.example` |
| `API_MEM_LIMIT` | Лимит памяти `lf-api` (Octane). ⚠️ Поднимать вместе с OCTANE_WORKERS: ≈ 150 МБ на воркер + Caddy (7 воркеров ≈ 1,1 ГБ). | `1536m` | `1536m` (при 7 воркерах) | docker-compose.coolify.yml; нет в `.env.example` |
| `QUEUE_MEM_LIMIT` | Лимит памяти каждого из трёх воркеров очередей (`lf-queue-high/default/low`). | `320m` | `320m` | docker-compose.coolify.yml; нет в `.env.example` |
| `SCHEDULER_MEM_LIMIT` | Лимит памяти планировщика `lf-scheduler`. | `384m` | `384m` | docker-compose.coolify.yml; нет в `.env.example` |
| `NGINX_MEM_LIMIT` | Лимит памяти `lf-nginx`. | `128m` | `128m` | docker-compose.coolify.yml; нет в `.env.example` |
| `LF_INFRA_NETWORK` | Имя docker-сети с PostgreSQL/pgbouncer/Redis. Для полной изоляции создайте отдельную сеть (`docker network create lexiflow-infra`) и укажите её. | `coolify` | `coolify` (или своя сеть для изоляции) | docker-compose.coolify.yml; нет в `.env.example` |
| `LF_PROXY_NETWORK` | Имя сети, где живёт Traefik (coolify-proxy). Только `lf-nginx` входит в неё. | `coolify` | `coolify` | docker-compose.coolify.yml; нет в `.env.example` |
| `LF_INTERNAL_SUBNET` | Фиксированная подсеть внутренней сети стека; от неё зависит TRUSTED_PROXIES контейнера API. Менять, если пересекается с сетью сервера (`docker network ls`); сеть пересоздаётся при redeploy. | `10.254.77.0/24` | `10.254.77.0/24` (как умолчание) | docker-compose.coolify.yml; нет в `.env.example` |
| `LF_TRUSTED_PROXIES` | ⚠️ Чьим `X-Forwarded-For` верит lf-api: адрес или короткий список (по умолчанию подсеть LF_INTERNAL_SUBNET). Никогда `*` и не /0–/8 (App\Support\TrustedProxies). | `${LF_INTERNAL_SUBNET}` | не задавать | docker-compose.coolify.yml; нет в `.env.example` |
| `LF_PROXY_CIDRS` | ⚠️ Чьим `X-Forwarded-For` верит nginx (адреса Traefik): список CIDR; сузьте до подсети сети `coolify` (`docker network inspect coolify`). | `10.0.0.0/8,172.16.0.0/12,192.168.0.0/16` | подсеть сети `coolify` | docker-compose.coolify.yml; нет в `.env.example` |

## 17. Сборка образов и деплой

Эти переменные читает не PHP, а Docker/скрипты: `Dockerfile`, `deploy.sh`, compose, `docker/entrypoint.sh`. Переменные, зашитые в образ (`ENV`/`ARG`), меняются только пересборкой образа; значения по умолчанию в скриптах — переменной окружения процесса, который запускает скрипт.

| Переменная | Что делает | Умолчание | Прод | Где читается |
|---|---|---|---|---|
| `UID` | ID пользователя внутри образа (ARG сборки): права на тома совпадают с пользователем сервера. Читает compose; нужна пересборка образа. | `1000` | `1000` (как у владельца папки проекта) | Dockerfile, docker-compose*.yml |
| `GID` | ID группы внутри образа (ARG сборки). | `1000` | `1000` | Dockerfile, docker-compose*.yml |
| `IMAGE_TAG` | Тег образов `lexiflow/app:<тег>` в `docker-compose.prod.yml`. | `latest` | не задавать | docker-compose.prod.yml; нет в `.env.example` |
| `PHPREDIS_VERSION` | Версия расширения phpredis, собираемая в образ (ARG). Нужна пересборка. | `6.3.0` | не задавать | Dockerfile; нет в `.env.example` |
| `COMPOSER_ALLOW_SUPERUSER` | Разрешает Composer запускаться от root при сборке образа (ENV образа). | `1` | не менять | Dockerfile; нет в `.env.example` |
| `COMPOSER_MEMORY_LIMIT` | Лимит памяти Composer при сборке (`-1` без лимита) (ENV образа). | `-1` | не менять | Dockerfile; нет в `.env.example` |
| `VIEW_COMPILED_PATH` | Где лежат скомпилированные виды Blade. `docker/entrypoint.sh` на проде ставит `bootstrap/cache/views` в самом контейнере, чтобы контейнеры не стирали файлы друг друга на общем томе (сбой Coolify-деплоя 28.11.2026). Попадает в кэш конфига. В `.env` не задавать. | `/var/www/html/bootstrap/cache/views` (на проде); `storage/framework/views` (иначе) | не задавать | docker/entrypoint.sh, config фреймворка; нет в `.env.example` |
| `DEPLOY_SHA` | SHA коммита для `deploy.sh` (CI передаёт тот, что прошёл тесты). Без него деплоится `origin/$DEPLOY_BRANCH` с предупреждением. | пусто | SHA коммита (VPS) | deploy.sh; нет в `.env.example` |
| `DEPLOY_BRANCH` | Ветка, откуда деплоит `deploy.sh` без SHA. | `master` | `master` | deploy.sh; нет в `.env.example` |
| `ROLLBACK` | `1` — разрешить откат на более старый коммит (то же, что `--rollback`). ⚠️ Откат PostgreSQL 18 → 16 имеет цену: см. DEVOPS_GUIDE «Откат и его цена». | `0` | `0` (`1` только при откате) | deploy.sh; нет в `.env.example` |
| `DEPLOY_LOCK_FILE` | Файл общей блокировки `deploy.sh` и `docker/postgres/upgrade.sh`. | `.deploy.lock` | не задавать | deploy.sh, docker/postgres/upgrade.sh; нет в `.env.example` |
| `DEPLOY_LOCK_WAIT` | Сколько секунд ждать блокировки другого деплоя/переезда. | `300` | не задавать | deploy.sh, docker/postgres/upgrade.sh; нет в `.env.example` |
| `COMPOSE_PROJECT_NAME` | Имя проекта docker compose; `upgrade.sh` берёт его для имён томов (по умолчанию имя папки проекта). | имя папки проекта | не задавать | docker/postgres/upgrade.sh; нет в `.env.example` |

## 18. Только для разработки и тестов

На проде не нужны. Dev-compose (`docker-compose.yml` + `docker-compose.override.yml`) и `Makefile` читают их из `.env` или окружения.

| Переменная | Что делает | Умолчание | Прод | Где читается |
|---|---|---|---|---|
| `APP_PORT` | Порт, на который dev-compose публикует nginx. На проде порты задаёт compose/Coolify. | `80` | не нужен | docker-compose.yml |
| `VITE_APP_NAME` | Нигде не читается: ни сборкой фронтенда, ни compose (остаток шаблона). Ничего не меняет. | `"${APP_NAME}"` | не нужен | только .env.example |
| `VITE_BRAND` | Название в Mini App (`<title>`, экран вне Telegram). Сборка Mini App берёт его из окружения процесса сборки; сама сборка Docker-образа `.env` не читает. Без него `Muhrla`. | `"${APP_BRAND}"` (.env.example); `Muhrla` (vite.config.ts) | задавать при сборке Mini App под другой бренд | resources/twa/vite.config.ts |
| `VITE_PORT_HOST` | Порт Vite dev-сервера на хосте. | `5173` | не нужен | docker-compose.override.yml |
| `XDEBUG_MODE` | Режим Xdebug: `off`, `debug`, `develop`, `coverage`, `profile`. ⚠️ На проде только `off`. | `off` | не нужен | docker-compose.override.yml, Dockerfile.dev |
| `XDEBUG_VERSION` | Версия Xdebug при сборке dev-образа (ARG). | `3.5.3` | не нужен | Dockerfile.dev; нет в `.env.example` |
| `NGROK_AUTHTOKEN` | ⚠️ Секрет. Токен ngrok для локальной проверки вебхука Telegram. | пусто | не нужен | docker-compose.override.yml |
| `NGROK_WEB_PORT` | Порт веб-интерфейса ngrok на хосте. | `4040` | не нужен | docker-compose.override.yml |
| `PHP_IDE_CONFIG` | Имя сервера для PhpStorm (dev-compose: `serverName=lexiflow`). | `serverName=lexiflow` | не нужен | docker-compose.yml; нет в `.env.example` |
| `LOAD_SCENARIO_COURSE` | Нагрузочные тесты (`make load-seed`): slug курса сида. Читает `LoadScenarioSeeder` из окружения процесса, не из конфига. | пусто (первый курс) | не нужен | database/seeders/LoadScenarioSeeder.php, Makefile; нет в `.env.example` |
| `LOAD_SCENARIO_WORDS` | Нагрузочный сид: сколько слов брать. | `300` | не нужен | database/seeders/LoadScenarioSeeder.php, Makefile; нет в `.env.example` |
| `LOAD_SCENARIO_CLASS_SHARE` | Нагрузочный сид: доля учеников в классах (0 убирает классы). | `0.2` | не нужен | database/seeders/LoadScenarioSeeder.php, Makefile; нет в `.env.example` |
| `LOAD_SCENARIO_CLASS_SIZE` | Нагрузочный сид: размер класса. | `25` | не нужен | database/seeders/LoadScenarioSeeder.php, Makefile; нет в `.env.example` |
| `DC` | Команда docker compose для Makefile. | `docker compose` | не нужен | Makefile; нет в `.env.example` |
| `APP` | Команда запуска в контейнере `app` для Makefile. | `$(DC) exec app` | не нужен | Makefile; нет в `.env.example` |
| `ARTISAN` | Команда artisan для Makefile. | `$(APP) php artisan` | не нужен | Makefile; нет в `.env.example` |
| `PROD_DC` | Команда docker compose для прод-целей Makefile. | `docker compose -f docker-compose.prod.yml --env-file .env` | не нужен | Makefile; нет в `.env.example` |
| `LOAD_ARTISAN` | Как запускать artisan для нагрузочных целей Makefile. | `$(PROD_DC) exec -T … app php artisan` | не нужен | Makefile; нет в `.env.example` |
| `K6_IMAGE` | Образ k6 для нагрузочных тестов. | `grafana/k6:1.0.0` | не нужен | Makefile; нет в `.env.example` |
| `K6_DIR` | Папка сценариев k6. | `tests/load/k6` | не нужен | Makefile; нет в `.env.example` |
| `K6_OUT` | Папка результатов k6. | `$(K6_DIR)/results` | не нужен | Makefile; нет в `.env.example` |
| `K6_NET` | Сеть docker для k6 (`host` — для стенда на этой же машине). | умолчание в сценарии k6 | не нужен | Makefile; нет в `.env.example` |
| `K6_INSECURE_SKIP_TLS_VERIFY` | `true` — k6 не проверяет сертификат стенда. ⚠️ Только для тестового стенда. | умолчание в сценарии k6 | не нужен | Makefile; нет в `.env.example` |
| `TOKENS_FILE` | Файл токенов нагрузочного теста. | `$(K6_DIR)/tokens.json` | не нужен | Makefile; нет в `.env.example` |
| `TOKENS_TTL` | Срок жизни токенов нагрузочного теста, секунд. | `7200` | не нужен | Makefile; нет в `.env.example` |
| `BASE_URL` | Адрес стенда для нагрузочных и защитных проверок. | пусто | не нужен | Makefile; нет в `.env.example` |
| `TARGET_VUS` | Число виртуальных пользователей k6. | `1250` (`300` для игры и практики) | не нужен | Makefile; нет в `.env.example` |
| `TARGET_PAIRS` | Число пар для баттла в k6. | умолчание в сценарии k6 | не нужен | Makefile; нет в `.env.example` |
| `PRACTICE_MODE` | Режим практики для `make load-test-practice` (`pairs`, `collocation`, `sentence` или `dictation`). | `collocation` | не нужен | Makefile; нет в `.env.example` |
| `BATTLE_MODE` | Режим баттла в k6. | умолчание в сценарии k6 | не нужен | Makefile; нет в `.env.example` |
| `MIX_TRAINING` | Доля тренировки в смешанном профиле k6. | умолчание в сценарии k6 | не нужен | Makefile; нет в `.env.example` |
| `MIX_GAME` | Доля игры в смешанном профиле k6. | умолчание в сценарии k6 | не нужен | Makefile; нет в `.env.example` |
| `MIX_PRACTICE` | Доля практики в смешанном профиле k6. | умолчание в сценарии k6 | не нужен | Makefile; нет в `.env.example` |
| `MIX_BATTLE` | Доля баттла в смешанном профиле k6. | умолчание в сценарии k6 | не нужен | Makefile; нет в `.env.example` |
| `MIX_BROWSE` | Доля просмотра в смешанном профиле k6. | умолчание в сценарии k6 | не нужен | Makefile; нет в `.env.example` |
| `BURST_RATE` | Скорость всплеска открытий Mini App в k6 (открытий в секунду). | `20` | не нужен | tests/load/k6/arrival-burst.js, Makefile; нет в `.env.example` |
| `BURST_RAMP` | Время разгона всплеска k6 (от 0 до BURST_RATE). | `30s` | не нужен | tests/load/k6/arrival-burst.js, Makefile; нет в `.env.example` |
| `BURST_PREALLOCATED_VUS` | Заранее выделенные VU для всплеска k6. | умолчание в сценарии k6 | не нужен | Makefile; нет в `.env.example` |
| `BURST_MAX_VUS` | Максимум VU для всплеска k6. | умолчание в сценарии k6 | не нужен | Makefile; нет в `.env.example` |
| `BURST_MAX_DROPPED` | Допустимое число пропущенных итераций всплеска k6. | умолчание в сценарии k6 | не нужен | Makefile; нет в `.env.example` |
| `CLASS_SHARE` | Доля «классных» открытий в сценарии всплеска k6. | умолчание в сценарии k6 | не нужен | Makefile; нет в `.env.example` |
| `TARGETS` | Список целей для проверки безопасности (`tests/security`). | умолчание в сценарии k6 | не нужен | Makefile; нет в `.env.example` |
| `ZAP_IMAGE` | Образ OWASP ZAP для проверки безопасности. | умолчание в сценарии k6 | не нужен | Makefile; нет в `.env.example` |
| `ZAP_NET` | Сеть docker для OWASP ZAP. | умолчание в сценарии k6 | не нужен | Makefile; нет в `.env.example` |
| `HOLD` | Сколько k6 держит пиковую нагрузку (`2m` у всплеска, `10m` у смешанного профиля). | `2m` / `10m` (по сценарию) | не нужен | tests/load/k6, Makefile; нет в `.env.example` |
| `THINK_SCALE` | Множитель пауз «на подумать» между запросами в k6. | `1` | не нужен | tests/load/k6/lib, Makefile; нет в `.env.example` |
| `CARDS_PER_SESSION` | Сколько карточек отвечает виртуальный ученик k6 за сессию. | `8` | не нужен | tests/load/k6, Makefile; нет в `.env.example` |
| `WEBHOOK_RPS` | Запросов в секунду на вебхук Telegram в нагрузочном сценарии k6. | `50` | не нужен | tests/load/k6/telegram-webhook.js, Makefile; нет в `.env.example` |

## 19. Стандартные настройки фреймворка (без своего файла в config/)

Для этих файлов в проекте нет своего `config/*.php`, поэтому действуют умолчания Laravel (`vendor/laravel/framework/config`). Переменные рассыпаны тут, чтобы они не терялись; на проде ничего из этого не нужно (`BCRYPT_ROUNDS` описан в разделе 1, он тоже из этого набора).

| Переменная | Что делает | Умолчание | Прод | Где читается |
|---|---|---|---|---|
| `BROADCAST_CONNECTION` | Драйвер трансляций событий (WebSocket). Приложение их не использует. | `log` (.env.example); `null` (код) | `log` (как в .env.example) или `null` | config фреймворка (broadcasting.php) |
| `ABLY_KEY` | Ключ Ably (трансляции). Не используется. | не задано | не задавать | config фреймворка; нет в `.env.example` |
| `PUSHER_APP_ID` | Идентификатор Pusher (трансляции). Не используется. | не задано | не задавать | config фреймворка; нет в `.env.example` |
| `PUSHER_APP_KEY` | Ключ Pusher. Не используется. | не задано | не задавать | config фреймворка; нет в `.env.example` |
| `PUSHER_APP_SECRET` | Секрет Pusher. Не используется. | не задано | не задавать | config фреймворка; нет в `.env.example` |
| `PUSHER_APP_CLUSTER` | Кластер Pusher. Не используется. | `mt1` (код) | не задавать | config фреймворка; нет в `.env.example` |
| `PUSHER_HOST` | Хост Pusher. Не используется. | не задано | не задавать | config фреймворка; нет в `.env.example` |
| `PUSHER_PORT` | Порт Pusher. Не используется. | `443` (код) | не задавать | config фреймворка; нет в `.env.example` |
| `PUSHER_SCHEME` | Схема Pusher. Не используется. | `https` (код) | не задавать | config фреймворка; нет в `.env.example` |
| `REVERB_APP_ID` | Идентификатор Laravel Reverb. Не используется. | не задано | не задавать | config фреймворка; нет в `.env.example` |
| `REVERB_APP_KEY` | Ключ Reverb. Не используется. | не задано | не задавать | config фреймворка; нет в `.env.example` |
| `REVERB_APP_SECRET` | Секрет Reverb. Не используется. | не задано | не задавать | config фреймворка; нет в `.env.example` |
| `REVERB_HOST` | Хост Reverb. Не используется. | не задано | не задавать | config фреймворка; нет в `.env.example` |
| `REVERB_PORT` | Порт Reverb. Не используется. | `443` (код) | не задавать | config фреймворка; нет в `.env.example` |
| `REVERB_SCHEME` | Схема Reverb. Не используется. | `https` (код) | не задавать | config фреймворка; нет в `.env.example` |
| `MERCURE_URL` | Адрес Mercure. Не используется. | не задано | не задавать | config фреймворка; нет в `.env.example` |
| `MERCURE_PUBLIC_URL` | Публичный адрес Mercure. Не используется. | не задано | не задавать | config фреймворка; нет в `.env.example` |
| `MERCURE_JWT_SECRET` | Секрет JWT Mercure. Не используется. | не задано | не задавать | config фреймворка; нет в `.env.example` |
| `MERCURE_JWT_ISSUER` | Издатель JWT Mercure. Не используется. | не задано | не задавать | config фреймворка; нет в `.env.example` |
| `MERCURE_ENCRYPTION_KEY` | Ключ шифрования Mercure. Не используется. | не задано | не задавать | config фреймворка; нет в `.env.example` |
| `MERCURE_COOKIE_NAME` | Имя cookie Mercure. Не используется. | не задано | не задавать | config фреймворка; нет в `.env.example` |
| `MERCURE_SUBSCRIBE_EXPIRATION` | Срок подписки Mercure. Не используется. | `5` (код) | не задавать | config фреймворка; нет в `.env.example` |
| `MERCURE_ASYNC` | Асинхронная отправка Mercure. Не используется. | `false` (код) | не задавать | config фреймворка; нет в `.env.example` |
| `HASH_DRIVER` | Драйвер хеширования паролей (по умолчанию `bcrypt`). | `bcrypt` (код) | не задавать | config фреймворка; нет в `.env.example` |
| `HASH_VERIFY` | Проверять ли формат хеша при проверке пароля (по умолчанию `true`). | `true` (код) | не задавать | config фреймворка; нет в `.env.example` |
| `BCRYPT_LIMIT` | Ограничение длины пароля для bcrypt (пусто = без ограничения). | `null` (код) | не задавать | config фреймворка; нет в `.env.example` |
| `ARGON_MEMORY` | Память Argon2, КиБ (используется только при HASH_DRIVER=argon). | `65536` (код) | не задавать | config фреймворка; нет в `.env.example` |
| `ARGON_THREADS` | Потоки Argon2. | `1` (код) | не задавать | config фреймворка; нет в `.env.example` |
| `ARGON_TIME` | Время (проходы) Argon2. | `4` (код) | не задавать | config фреймворка; нет в `.env.example` |
| `IMAGE_DRIVER` | Драйвер обработки изображений Laravel (по умолчанию `gd`). | `gd` (код) | не задавать | config фреймворка; нет в `.env.example` |
| `CONCURRENCY_DRIVER` | Драйвер параллельных вызовов `Concurrency` (по умолчанию `process`). | `process` (код) | не задавать | config фреймворка; нет в `.env.example` |
## 20. Расхождения между `.env.example`, кодом и инфраструктурой

Каждая переменная описана в таблице одного из разделов выше; здесь — только списки, чтобы видеть расхождения. Номер раздела указан в скобках.

### 20.1. Есть в коде, но нет в `.env.example`

Читаются через `env()` в `config/*.php`; задать можно, но в шаблоне строки нет. Рабочие (имеют смысл на проде, имеет смысл добавить в `.env.example`):

- Объявления из /admin, 12 переменных (раздел 11): `BROADCASTS_BATCH_SECONDS`, `BROADCASTS_BATCH_SIZE`, `BROADCASTS_IMAGE_MAX_KB`, `BROADCASTS_INSERT_CHUNK`, `BROADCASTS_LEASE_SECONDS`, `BROADCASTS_PRUNE_CHUNK`, `BROADCASTS_QUEUE`, `BROADCASTS_RETENTION_DAYS`, `BROADCASTS_SEND_PER_SECOND`, `BROADCASTS_STUCK_MINUTES`, `BROADCASTS_TTL_HOURS`, `BROADCASTS_WORKERS`.
- Кулдаун приглашений центра (раздел 15): `ORGANIZATIONS_MEMBER_INVITE_DM_COOLDOWN_DAYS`.
- Подключение к БД и Redis единой строкой (разделы 3, 4): `DB_URL`, `REDIS_URL`, `REDIS_PREFIX` (в Coolify с общим Redis префикс должен начинаться с `lexiflow-`), `REDIS_CLUSTER`.
- Sentry, тонкая настройка и запасные имена, 43 переменных (раздел 2): `SENTRY_BREADCRUMBS_COMMAND_JOBS_ENABLED`, `SENTRY_BREADCRUMBS_HTTP_CLIENT_REQUESTS_ENABLED`, `SENTRY_BREADCRUMBS_LIVEWIRE_ENABLED`, `SENTRY_BREADCRUMBS_LOGS_ENABLED`, `SENTRY_BREADCRUMBS_NOTIFICATIONS_ENABLED`, `SENTRY_BREADCRUMBS_QUEUE_INFO_ENABLED`, `SENTRY_BREADCRUMBS_SQL_BINDINGS_ENABLED`, `SENTRY_DSN`, `SENTRY_ENABLE_LOGS`, `SENTRY_ENABLE_METRICS`, `SENTRY_LOGS_LEVEL`, `SENTRY_LOG_FLUSH_THRESHOLD`, `SENTRY_LOG_LEVEL`, `SENTRY_ORG_ID`, `SENTRY_PROFILES_SAMPLE_RATE`, `SENTRY_RELEASE`, `SENTRY_SAMPLE_RATE`, `SENTRY_SPOTLIGHT`, `SENTRY_STRICT_TRACE_CONTINUATION`, `SENTRY_TRACE_CACHE_ENABLED`, `SENTRY_TRACE_CONTINUE_AFTER_RESPONSE`, `SENTRY_TRACE_DEFAULT_INTEGRATIONS_ENABLED`, `SENTRY_TRACE_GEN_AI_CHAT_ENABLED`, `SENTRY_TRACE_GEN_AI_EMBEDDINGS_ENABLED`, `SENTRY_TRACE_GEN_AI_ENABLED`, `SENTRY_TRACE_GEN_AI_EVALUATE_ENABLED`, `SENTRY_TRACE_GEN_AI_EXECUTE_TOOL_ENABLED`, `SENTRY_TRACE_GEN_AI_INVOKE_AGENT_ENABLED`, `SENTRY_TRACE_HTTP_CLIENT_REQUESTS_ENABLED`, `SENTRY_TRACE_HTTP_CLIENT_REQUESTS_ORIGIN_ENABLED`, `SENTRY_TRACE_HTTP_CLIENT_REQUESTS_ORIGIN_THRESHOLD_MS`, `SENTRY_TRACE_LIVEWIRE_ENABLED`, `SENTRY_TRACE_MISSING_ROUTES_ENABLED`, `SENTRY_TRACE_NOTIFICATIONS_ENABLED`, `SENTRY_TRACE_QUEUE_ENABLED`, `SENTRY_TRACE_QUEUE_JOBS_ENABLED`, `SENTRY_TRACE_REDIS_COMMANDS`, `SENTRY_TRACE_REDIS_ORIGIN_ENABLED`, `SENTRY_TRACE_SQL_BINDINGS_ENABLED`, `SENTRY_TRACE_SQL_ORIGIN_ENABLED`, `SENTRY_TRACE_SQL_ORIGIN_THRESHOLD_MS`, `SENTRY_TRACE_SQL_QUERIES_ENABLED`, `SENTRY_TRACE_VIEWS_ENABLED`. Две из них, `SENTRY_BREADCRUMBS_LIVEWIRE_ENABLED` и `SENTRY_TRACE_LIVEWIRE_ENABLED`, задаёт compose для контейнера API.

Заготовки Laravel, которые приложение не использует (стоят умолчаниями; задавать не нужно):

- `AUTH_GUARD`, `AUTH_MODEL`, `AUTH_PASSWORD_BROKER`, `AUTH_PASSWORD_RESET_TOKEN_TABLE`, `AUTH_PASSWORD_TIMEOUT`, `BEANSTALKD_QUEUE`, `BEANSTALKD_QUEUE_HOST`, `BEANSTALKD_QUEUE_RETRY_AFTER`, `DB_CACHE_CONNECTION`, `DB_CACHE_LOCK_CONNECTION`, `DB_CACHE_LOCK_TABLE`, `DB_CACHE_TABLE`, `DB_CHARSET`, `DB_COLLATION`, `DB_ENCRYPT`, `DB_FOREIGN_KEYS`, `DB_QUEUE`, `DB_QUEUE_CONNECTION`, `DB_QUEUE_RETRY_AFTER`, `DB_QUEUE_TABLE`, `DB_SOCKET`, `DB_TRUST_SERVER_CERTIFICATE`, `DYNAMODB_CACHE_TABLE`, `DYNAMODB_ENDPOINT`, `LOG_PAPERTRAIL_HANDLER`, `LOG_SLACK_EMOJI`, `LOG_SLACK_USERNAME`, `LOG_SLACK_WEBHOOK_URL`, `LOG_STDERR_FORMATTER`, `LOG_SYSLOG_FACILITY`, `MAIL_EHLO_DOMAIN`, `MAIL_LOG_CHANNEL`, `MAIL_SCHEME`, `MAIL_SENDMAIL_PATH`, `MAIL_URL`, `MEMCACHED_HOST`, `MEMCACHED_PASSWORD`, `MEMCACHED_PERSISTENT_ID`, `MEMCACHED_PORT`, `MEMCACHED_USERNAME`, `MYSQL_ATTR_SSL_CA`, `ORGANIZATIONS_MEMBER_INVITE_DM_COOLDOWN_DAYS`, `PAPERTRAIL_PORT`, `PAPERTRAIL_URL`, `POSTMARK_API_KEY`, `POSTMARK_MESSAGE_STREAM_ID`, `RESEND_API_KEY`, `SESSION_TABLE`, `SLACK_BOT_USER_DEFAULT_CHANNEL`, `SLACK_BOT_USER_OAUTH_TOKEN`, `SQS_PREFIX`, `SQS_QUEUE`, `SQS_SUFFIX`, `VITE_PUSHER_APP_CLUSTER`, `VITE_PUSHER_APP_KEY`, `VITE_PUSHER_HOST`, `VITE_PUSHER_PORT`.

Читает инфраструктура (compose, Dockerfile, скрипты, Makefile), но в `.env.example` их нет:

- `API_MEM_LIMIT`, `APP`, `APP_MEM_LIMIT`, `ARTISAN`, `AUDIO_ORIGIN_CONF`, `BASE_URL`, `BATTLE_MODE`, `BURST_MAX_DROPPED`, `BURST_MAX_VUS`, `BURST_PREALLOCATED_VUS`, `BURST_RAMP`, `CARDS_PER_SESSION`, `CF_IPS_FALLBACK`, `CF_ONLY_SNIPPET`, `CF_REAL_IP_CONF`, `CF_URL_V4`, `CF_URL_V6`, `CLASS_SHARE`, `COMPOSER_ALLOW_SUPERUSER`, `COMPOSER_MEMORY_LIMIT`, `COMPOSE_PROJECT_NAME`, `DC`, `DEPLOY_BRANCH`, `DEPLOY_LOCK_FILE`, `DEPLOY_LOCK_WAIT`, `DEPLOY_SHA`, `HOLD`, `IMAGE_TAG`, `K6_DIR`, `K6_IMAGE`, `K6_INSECURE_SKIP_TLS_VERIFY`, `K6_NET`, `K6_OUT`, `LEXIFLOW_UPGRADE_CMD`, `LEXIFLOW_UP_CMD`, `LF_INFRA_NETWORK`, `LF_INTERNAL_SUBNET`, `LF_PROXY_CIDRS`, `LF_PROXY_NETWORK`, `LF_TRUSTED_PROXIES`, `LOAD_ARTISAN`, `LOAD_SCENARIO_CLASS_SHARE`, `LOAD_SCENARIO_CLASS_SIZE`, `LOAD_SCENARIO_COURSE`, `LOAD_SCENARIO_WORDS`, `MIX_BATTLE`, `MIX_BROWSE`, `MIX_GAME`, `MIX_PRACTICE`, `MIX_TRAINING`, `NGINX_ENTRYPOINT_GENERATE_ONLY`, `NGINX_MEM_LIMIT`, `OCTANE_LOG_LEVEL`, `PGBOUNCER_CONFIG_DIR`, `PGBOUNCER_DB_HOST`, `PGBOUNCER_DB_PORT`, `PGBOUNCER_LISTEN_PORT`, `PGPASSWORD`, `PG_MAJOR`, `PG_UPGRADE_FAIL_AT`, `PG_UPGRADE_SKIP_SPACE_CHECK`, `PG_UPGRADE_SOURCE_IMAGE`, `PG_UPGRADE_TIMEOUT`, `PHPREDIS_VERSION`, `PHP_FPM_PM`, `PHP_IDE_CONFIG`, `POSTGRES_DB`, `POSTGRES_PASSWORD`, `POSTGRES_USER`, `PRACTICE_MODE`, `PROD_DC`, `PROXY_REAL_IP_SNIPPET`, `QUEUE_MEM_LIMIT`, `ROLLBACK`, `SCHEDULER_MEM_LIMIT`, `TARGETS`, `TARGET_VUS`, `THINK_SCALE`, `TOKENS_FILE`, `TOKENS_TTL`, `TRUSTED_PROXY_CIDRS`, `VIEW_COMPILED_PATH`, `WEBHOOK_RPS`, `XDEBUG_VERSION`, `ZAP_IMAGE`, `ZAP_NET`.

Из них нужные на проде: Coolify — `API_MEM_LIMIT`, `APP_MEM_LIMIT`, `QUEUE_MEM_LIMIT`, `SCHEDULER_MEM_LIMIT`, `NGINX_MEM_LIMIT`, `LF_*` (раздел 16); VPS — `IMAGE_TAG`, `DEPLOY_SHA`, `DEPLOY_BRANCH`, `ROLLBACK` (раздел 17); обоим — `OCTANE_LOG_LEVEL` (раздел 5).

### 20.2. Есть в `.env.example`, но нигде не читается

- `VITE_APP_NAME` — ни PHP, ни фронтенд, ни compose его не читают (остаток шаблона). Раздел 18.
- `MAIL_ENCRYPTION` — Laravel 13 его не читает, схему SMTP задаёт `MAIL_SCHEME`. Раздел 14.

Читаются нестандартным способом (поэтому простой поиск `env('…')` их не находит): `CUP_COURSE_A1`…`C1` (через функцию в `config/cup.php`), `BILLING_PRICE_TUTOR_YEAR_UZS`, `BILLING_PRICE_CENTER_S_YEAR_UZS`, `BILLING_PRICE_CENTER_M_YEAR_UZS` (через функцию в `config/billing.php`), `BCRYPT_ROUNDS`, `BROADCAST_CONNECTION` (стандартные настройки фреймворка), `VITE_BRAND` (сборка Mini App, `resources/twa/vite.config.ts`), `APP_SURFACE` (`$_SERVER`/`getenv` в `App\Support\Surface`), `LOAD_SCENARIO_*` (`getenv` в `LoadScenarioSeeder`).

### 20.3. Умолчания в `.env.example` и в коде расходятся

`.env.example` — шаблон для разработки и прода сразу; код при отсутствии переменной берёт безопасное или «стандартное» значение. Значимые расхождения (оба значения указаны в таблицах):

| Переменная | `.env.example` | Код (если строки нет) | Что делать на проде |
|---|---|---|---|
| APP_ENV | local | production | явно `production` |
| APP_DEBUG | true | false | явно `false` |
| APP_LOCALE / APP_FAKER_LOCALE | ru / ru_RU | en / en_US | как в `.env.example` (`ru`) |
| APP_MAINTENANCE_STORE | redis | database | как в `.env.example` |
| DB_CONNECTION / DB_HOST / DB_DATABASE / DB_USERNAME / DB_PASSWORD | pgsql / postgres / lexiflow / lexiflow / secret | mysql или sqlite / 127.0.0.1 / laravel / root / пусто | задать все явно; пароль не `secret` |
| SESSION_DRIVER / SESSION_ENCRYPT | redis / true | database / false | как в `.env.example` |
| SESSION_SECURE_COOKIE, SESSION_DOMAIN, SESSION_CONNECTION, SESSION_STORE | `true` / `null` / `session` / `redis` | умолчания нет (пусто) | оставить `.env.example`, особенно `SESSION_SECURE_COOKIE=true` |
| CACHE_STORE / QUEUE_CONNECTION | redis / redis | database / database | как в `.env.example` |
| CACHE_PREFIX / SESSION_COOKIE | `lexiflow_cache` / `lexiflow-session` | строятся из `APP_NAME` | как в `.env.example`; при смене APP_NAME имена меняются |
| REDIS_HOST / REDIS_LRU_HOST / REDIS_LRU_PORT | redis / redis-cache / 6379 | 127.0.0.1 / 127.0.0.1 / 6380 | задать явно (в Coolify), на VPS подставляет compose |
| MAIL_MAILER / MAIL_HOST / MAIL_PORT / MAIL_FROM_ADDRESS | log / mailpit / 1025 / hello@lexiflow.local | log / 127.0.0.1 / 2525 / hello@example.com | задать реальный SMTP и адрес отправителя |
| TTS_DRIVER / TTS_SERVICE_URL | deepgram / http://tts:8000 | не задан (http, если задан URL, иначе null) / пусто | `deepgram` + `DEEPGRAM_API_KEY` |
| SENTRY_BREADCRUMBS_SQL_QUERIES_ENABLED, SENTRY_BREADCRUMBS_CACHE_ENABLED | false | true | оставить `false` (горячий путь API) |
| OCTANE_WORKERS | 6 | 6 (`octane-start.sh`, prod-compose); 7 (`docker-compose.coolify.yml`) | Coolify: 7 на 4 vCPU |
| PHP_FPM_MAX_CHILDREN / START_SERVERS / MIN_SPARE / MAX_SPARE | 6 / 2 / 1 / 3 | 16 / 4 / 2 / 6 (Dockerfile); 6 / 2 / 1 / 3 (compose) | контейнеры задаёт compose; значение образа действует без compose |
| TWA_BASE_URL | пусто | APP_URL | пусто |
| TTS_PUBLIC_DISK_AUDIO_URL | закомментировано | APP_URL | не задавать |
| FSRS_WEIGHTS | закомментировано | 19 официальных значений | не задавать |
| DB_DIRECT_HOST / DB_DIRECT_PORT | закомментировано (`postgres` / `5432`) | значения DB_HOST / DB_PORT | VPS: подставляет compose; Coolify: задать явно |
| OCTANE_HTTPS | false | false | compose ставит `true` для контейнера API |
| APP_NAME | LexiFlow | Laravel | не менять после запуска |

### 20.4. Исключено из справочника

- Служебные переменные оболочки и контейнера: `PATH`, `HOME`, `XDG_CONFIG_HOME`, `XDG_DATA_HOME` (Dockerfile app-octane: каталоги Caddy/FrankenPHP), а также локальные переменные скриптов `deploy.sh`, `docker/postgres/upgrade.sh` и других (`API_CODE`, `AUTH_CODE`, `NGINX_IP`, `OLD_MAJOR`, `NEW_MAJOR`, `OLD_MD5`, `DONE_MD5`, `SURFACE`, `TRACES_RATE`, `WANT_SUBNET`, `COMPOSE` и подобные): это не настройки.
- Обрывки комментариев `.env.example`, которые похожи на переменные: `EARLY_ENABLED`, `DEBT_HOLDS_NEW`, `ENABLED` (из пояснений к `LEARNING_LADDER_EARLY_ENABLED`, `LEARNING_SPRINT_DEBT_HOLDS_NEW`, `LEARNING_HARD_ROUND_ENABLED`).
- Переменные из стандартных конфигов фреймворка, которые перекрыты собственными `config/*.php` проекта и поэтому не читаются: `ASSET_URL`, `FRONTEND_URL`, `CACHE_STORAGE_DISK`, `CACHE_STORAGE_PATH`, `DB_DIRECT_USERNAME`, `DB_DIRECT_PASSWORD`, `DB_DIRECT_SSLMODE`, `DB_POOLED`, `DB_MASK_BINDINGS`, `MAIL_MARKDOWN_THEME`, `POSTMARK_TOKEN`, `RESEND_KEY`, `REDIS_COMMAND_RETRIES`, `SESSION_CACHE_KEY`, `SQS_OVERFLOW_ENABLED`, `SQS_OVERFLOW_FLUSH_ON_CLEAR`, `SQS_OVERFLOW_STORE`.
