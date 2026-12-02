# Узбекские строки интерфейса — на проверку носителю

## «Область / Viloyat» и сегмент «Неделя / Hafta» (26 ноября 2026 года) — не проверено носителем

Решение владельца: место ученика для рейтинга называется **областью** (uz «viloyat»), а не регионом («hudud»); первый сегмент вкладки рейтинга (таблица недели) — «Неделя» / «Hafta» вместо «Лига» / «Liga» (новый ключ `league.tab`; `league.title` «Liga» остаётся там, где речь о самой лиге). Ключи, `region_code` и `scope=region` не менялись. В списке есть «Toshkent shahri», «Qoraqalpog'iston Respublikasi» и «Boshqa davlat», поэтому фразы с названием не ставят перед ним слово «viloyat»: ««{name}» jadvali», «Saqlandi: :region.». «Xavfli hudud» (`settings.group.danger`, «опасная зона») — не про область, не менялось. Носителю проверить: аффиксы «viloyatingiz», «viloyatingizni», «viloyatim»; ««{name}» reytingida — {rank}-o'rin»; «Hafta» как подпись сегмента.

| Ключ | uz | ru |
|---|---|---|
| `onboarding.steps.region` | Qayerda yashaysiz? Bu viloyatingiz reytingi uchun kerak. | Где вы живёте? Это нужно для рейтинга вашей области. |
| `onboarding.steps.region_list` | Viloyatingizni tanlang | Выберите вашу область |
| `onboarding.settings.region_saved` | Saqlandi: :region. | Сохранено: :region. |
| `onboarding.settings.region_none` | viloyat ko'rsatilmagan | область не указана |
| `onboarding.settings.region_too_soon` | Viloyatni 30 kunda bir marta o'zgartirish mumkin. Viloyatni :date dan boshlab o'zgartirishingiz mumkin. | Область можно менять раз в 30 дней. Сменить область можно с :date. |
| `onboarding.settings.region_reverted` | Avvalgi viloyat tiklandi. | Прежняя область возвращена. |
| `onboarding.settings.region_revert_unavailable` | Viloyat o'zgarishini endi bekor qilib bo'lmaydi: … | Отменить смену области уже нельзя: … |
| `onboarding.settings.buttons.region` | Viloyat | Область |
| `league.tab` | Hafta | Неделя (первый сегмент вкладки рейтинга) |
| `board.area.mine` | Mening viloyatim | Моя область |
| `board.area.other` | Boshqa viloyat… | Другая область… |
| `board.region_rank` | «{name}» reytingida — {rank}-o'rin | В рейтинге «{name}» — {rank} место |
| `board.read_only_region` | Bu «{name}» jadvali. Siz «{mine}» jadvalida bellashyapsiz. | Это таблица «{name}». Вы соревнуетесь в таблице «{mine}». |
| `board.read_only_region_none` | Bu «{name}» jadvali. Siz viloyatingizni ko'rsatmagansiz. | Это таблица «{name}». Вы не указали свою область. |
| `board.region_card.title` | Qatnashish uchun viloyatingizni ko'rsating | Укажите область, чтобы участвовать |
| `board.below.title.one/other` | «{name}» jadvalida hozircha {count} tadan {participants} ishtirokchi bor | В таблице «{name}» пока {participants} из {count} участников |
| `region.sheet.view_title` | Qaysi viloyat jadvali? | Таблица какой области? |
| `region.sheet.view_pick` | Viloyatni tanlang | Выберите область |
| `settings.region` | Viloyat | Область |
| `settings.region.hint` | Viloyatingiz reytingi uchun kerak. Viloyatni 30 kunda bir marta o'zgartirish mumkin. | Нужна для рейтинга вашей области. Сменить область можно раз в 30 дней. |
| `settings.region.next_change` | Viloyatni {date} dan boshlab o'zgartirish mumkin. | Сменить область можно с {date}. |
| `region.sheet.lead` | Bu viloyatingiz reytingi uchun kerak. | Это нужно для рейтинга вашей области. |
| `region.sheet.pick` | Viloyatingizni tanlang | Выберите вашу область |
| `region.prompt.title` | Viloyatingizni ko'rsating | Укажите область |
| `region.prompt.text` | Viloyatingiz reytingi paydo bo'ladi. | Появится рейтинг вашей области. |
| `region.prompt.choose` | Viloyatni tanlash | Выбрать область |
| `error.code.region_change_too_soon` | Viloyatni 30 kunda bir marta o'zgartirish mumkin. | Область можно менять раз в 30 дней. |
| `error.code.region_revert_unavailable` | Viloyat o'zgarishini endi bekor qilib bo'lmaydi: … | Отменить смену области уже нельзя: … |

## Переименование LexiFlow → Muhrla (25 ноября 2026 года)

Решение владельца (docs/31 §5г, docs/36 §5): продукт и тариф называются «Muhrla» и «Muhrla Pro». Слово заменено прямой заменой во всех строках `lang/uz/*.php` и `resources/twa/src/i18n/uz.ts` (и в таблицах ниже). Тест-страж (`tests/Feature/BrandTest.php`, `resources/twa/src/__tests__/brand.spec.ts`) не пускает старое название обратно.

Формы с аффиксом вычитаны по одной. «Muhrla» оканчивается на гласную, а узбекские аффиксы `-da`, `-dagi`, `-ni`, `-ga`, `-ning` после гласной не меняются (`-ga` → `-ka`/`-qa` только после `k`/`q`), поэтому окончания остались прежними; апостроф перед аффиксом сохранён, как у прочих иностранных имён собственных (`Pro'ni`). Носителю проверить: читается ли «Muhrla» как имя, а не как глагол «muhrla» (повелительное «запечатай»), и не лучше ли писать аффикс слитно (`Muhrlada`).

| Ключ | Форма | Фрагмент |
|---|---|---|
| `achievements.items.first_friend.description` | Muhrla'da | Muhrla'da birinchi do'st paydo bo'ldi |
| `achievements.share_text` | Muhrla'da | Men Muhrla'da «:title» yutug'ini oldim! Telegramda ingliz tilini… |
| `billing.return.open_bot` | Muhrla'ga | Muhrla'ga qaytish |
| `friends.incoming.text` | Muhrla'da | :name sizni Muhrla'da do'st sifatida qo'shmoqchi. |
| `friends.dm.button` | Muhrla'ni | Muhrla'ni ochish |
| `game.card.share_text` | Muhrla'ning | Men Muhrla'ning «Karvon» o'yinida yetib keldim: :city! Telegramd… |
| `onboarding.course_link.text` | Muhrla'da | «:course» kursi Muhrla'da mavjud. Uni quyidagi tugma bilan oching — o'zingiz… |
| `onboarding.today.empty` | Muhrla'ni | …ngi so'zlarni o'rganish uchun Muhrla'ni oching. |
| `onboarding.today.button` | Muhrla'ni | Muhrla'ni ochish |
| `org.members.invitations.description` | Muhrla'da | …ladi. Kabinet bunday o'quvchi Muhrla'da bor-yo'qligini va u nima deb javob berganini ko'rs… |
| `org.members.notifications.invited` | Muhrla'da | Agar bunday o'quvchi Muhrla'da bo'lsa, taklif yuborildi. U quyidagi takliflar ro'… |
| `organizations.offer.text` | Muhrla'ga | …nization» o'quv markazi sizni Muhrla'ga taklif qilmoqda. Markaz beradigan Pro imkoniyatini… |
| `organizations.invite.text` | Muhrla'dagi | …lifni qabul qilsangiz, markaz Muhrla'dagi faolligingizni ko'ra oladi. Bo'sh o'rin bo'lsa, … |
| `organizations.joined.button` | Muhrla'ni | Muhrla'ni ochish |
| `organizations.seated.button` | Muhrla'ni | Muhrla'ni ochish |
| `referrals.invite.text` | Muhrla'ga | Do'stlaringizni Muhrla'ga taklif qiling — Pro'ni bepul oling.  :rule  :progr… |
| `referrals.invite.text_plain` | Muhrla'ga | Do'stlaringizni Muhrla'ga taklif qiling.  Hozircha takliflar uchun mukofot b… |
| `referrals.invite.share_text` | Muhrla'da | Muhrla'da ingliz tilini o'rganyapman — qo'shiling, birinchi … |
| `referrals.invite.share_text_plain` | Muhrla'da | Muhrla'da ingliz tilini o'rganyapman — qo'shiling! |
| `reminders.review` | Muhrla'da | Muhrla'da :count ta so'zni takrorlash vaqti keldi.  Eslatma … |
| `reminders.never_started` | Muhrla'da | Siz Muhrla'da hali shug'ullanishni boshlamadingiz. Birinchi mash… |
| `reminders.new_words` | Muhrla'da | Bugun Muhrla'da sizni yangi so'zlar kutmoqda. 5 daqiqa yetarli.  E… |
| `reminders.choose_course` | Muhrla'da | …hug'ullanishni boshlash uchun Muhrla'da kursni tanlang.  Eslatma vaqtini o'zgartirish yoki… |
| `reminders.open_button` | Muhrla'ni | Muhrla'ni ochish |
| `reminders.quiz.lead.review` | Muhrla'da | Muhrla'da :count ta so'zni takrorlash vaqti keldi. Birinchis… |
| `reminders.quiz.open_more` | Muhrla'ni | Muhrla'ni ochish |
| `referrals.share_text` | Muhrla'da | Muhrla'da ingliz tilini o'rganyapman. Havola orqali kiring —… |
| `friends.invite.share_text` | Muhrla'da | Muhrla'da do'st bo'laylik! Kim ko'proq so'z o'rganarkin? |

Без аффикса (только замена слова, 58 строк): `billing.offer_dm.text`, `billing.offer_dm.text_generic`, `billing.pro.status_pro_until`, `billing.pro.status_pro_forever`, `billing.pro.soon`, `billing.pro.contact`, `billing.pro.errors.already_perpetual`, `billing.paysupport.with_contact`, `billing.paysupport.without_contact`, `billing.stars.invoice.title`, `billing.stars.invoice.label`, `billing.stars.invoice.description_month`, `billing.stars.invoice.description_year`, `billing.stars.invoice.description_month_practice`, `billing.stars.invoice.description_year_practice`, `billing.stars.invoice.description_month_practice_solo`, `billing.stars.invoice.description_year_practice_solo`, `billing.stars.invoice.description_quarter`, `billing.stars.invoice.description_quarter_practice`, `billing.stars.invoice.description_quarter_practice_solo`, `billing.stars.paid`, `billing.stars.renewed`, `billing.stars.paid_forever`, `billing.renewal.dm`, `billing.renewal.trial_dm`, `billing.renewal.mail.body`, `billing.payme.receipt_item`, `billing.return.paid.text`, `bot.help.private`, `bot.help.private_teacher`, `bot.help.group`, `bot.group.welcome`, `bot.group.bot_not_admin`, `bot.link.account_prompt_no_center`, `bot.link.group_next_pending`, `bot.delete_account.confirm`, `bot.promo.success_until`, `bot.promo.success_forever`, `friends.accepted`, `landing.meta.title`, `landing.meta.description`, `landing.how.lead`, `landing.features.title`, `landing.footer.tagline`, `legal.contact_fallback`, `legal.offer.sections.0.text`, `legal.privacy.sections.0.text`, `onboarding.welcome`, `org.invoice.service`, `org.mail.invitation.intro`, `reminders.inactive`, `reminders.inactive_due`, `reminders.quiz.lead.inactive`, `stats.title`, `landing.outside_telegram`, `paywall.contact`, `billing.plan.pro`, `gameRun.summary.card_caption`.

## Редактура от 20 ноября 2026 года

| Сценарий | Что изменилось |
|---|---|
| Вход в мини-приложение | Ученику, открывшему страницу вне Telegram, объясняется, где начать самостоятельное занятие и как присоединиться к занятию группы. |
| Кабинет преподавателя | Сообщение бота ведёт в «Профиль» → «Telegramni ulash» и просит подтвердить привязку в боте. Для учителя без кабинета сохранён вариант с передачей Telegram ID администратору. |
| Карточки и повторение | Для нового слова используются «Hali eslab qolmadim» и «Eslab qoldim». Для знакомого слова «Esladim» означает, что ученик вспомнил ответ. В упражнении на трудные слова результат сообщает, на сколько слов ученик ответил правильно. |
| Напоминания и подписка | Напоминание объясняет, что через `/settings` можно изменить время или отключить сообщения. В боте и мини-приложении продление подписки называется «avtomatik uzaytirish», пробный период — «Pro sinov muddati». |
| Курсы и практика | Названия отдельных уроков сверены с их словарным составом. В пояснениях к упражнениям разобраны порядок слов с *every Saturday*, формула прощания *See you* и выбор существительного после *each*. |

Техническая сверка охватила 1 387 строк узбекских словарей Laravel, 1 440 ключей мини-приложения и 605 JSON-файлов учебных пакетов. В парных словарях совпали ключи и наборы подстановок. В 24 759 полях `uz` учебных пакетов проверены заполненность, отсутствие кириллицы и буквальных копий русского перевода. Смысл учебных примеров проверялся выборочно. Эти числа показывают охват автоматической проверки.

> Таблицы ниже содержат исторический снимок. Актуальные тексты интерфейса находятся в `lang/uz/` и `resources/twa/src/i18n/uz.ts`. Переводы карточек, подсказок и объяснений находятся в пакетах курса и практики в `database/data/`. Порядок обновления загруженного курса описан в [CONTENT_A1_A2.md](CONTENT_A1_A2.md#импорт-на-проде).

> **Решение владельца (03.11.2026):** к релизу выпускаем узбекские тексты как есть, без проверки носителем; правки — по обратной связи учеников. Документ остаётся списком строк для будущей проверки.

> Сгенерировано из `lang/{ru,uz}/*.php` (бот, напоминания, 2FA) и `resources/twa/src/i18n/{ru,uz}.ts` (TWA) — Фаза 0, задача 0.5.
> Узбекский — латиница, апостроф ASCII `'` (o'qish, so'z). Обращение на «Siz».
> Плейсхолдеры: `:x` — Laravel, `{x}` — TWA; их не переводить и не удалять.
> Формы чисел разделены `|` (ru: 1 / 2–4 / 5+; uz: одна форма «N ta so'z»).
>
> Что проверить в первую очередь: термины «o'quvchi» (студент), «mashg'ulot» (тренировка), «imtihon» (экзамен),
> «tiklash kodlari» (recovery-коды), порядок слов в `result.rank`.
> Правки вносите в исходные файлы `lang/uz/*.php` и `resources/twa/src/i18n/uz.ts`.

## Бот, напоминания, 2FA (`lang/uz/*.php`)

| Ключ | uz | ru |
|---|---|---|
| `bot.start.greeting` | Salom, :name! Siz Muhrla o'qituvchisi sifatida tizimga kirdingiz. Guruhdagi buyruqlar: /help | Привет, :name! Вы авторизованы как учитель Muhrla. Команды в группе: /help |
| `bot.help.private` | Muhrla — Telegramda inglizcha so'zlar: ovozli kartochkalar va aqlli takrorlash.<br><br>Qanday shug'ullanish kerak:<br>• Xabar yozish maydonining chap tomonidagi «Muhrla» tugmasi yoki /today — bugungi mashg'ulot<br>• /settings — til, maqsad, daraja, vaqt mintaqasi, eslatmalar<br>• /invite — do'stingizni taklif qiling va birgalikda Pro oling<br>• /pro — Pro obuna, /promo KOD — promokod<br>• /paysupport — to'lov bo'yicha savollar<br>• /delete_account — akkauntni o'chirish<br><br>O'qituvchilar uchun:<br>• Botni guruhga qo'shing va administrator qiling, so'ng Muhrla administratoridan guruhni faollashtirishni so'rang.<br>• Guruhda: /start_training — trening, /start_exam — imtihon, /close_exam — imtihonni yakunlash.<br>• /stats — 7 kunlik hisobotingiz (shu yerda, shaxsiy chatda). | Muhrla — английские слова в Telegram: карточки с озвучкой и умные повторения.<br><br>Как заниматься:<br>• Кнопка «Muhrla» слева от поля ввода или /today — занятие на сегодня<br>• /settings — язык, цель, уровень, часовой пояс, напоминания<br>• /invite — пригласить друга и вместе получить Pro<br>• /pro — подписка Pro, /promo КОД — промокод<br>• /paysupport — вопросы по оплате<br>• /delete_account — удалить аккаунт<br><br>Для учителей:<br>• Добавьте бота в группу и сделайте его администратором, затем попросите администратора Muhrla активировать группу.<br>• В группе: /start_training — тренировка, /start_exam — экзамен, /close_exam — завершить экзамен.<br>• /stats — ваш отчёт за 7 дней (здесь, в личном чате). |
| `bot.help.group` | Muhrla guruhda.<br><br>O'qituvchi buyruqlari:<br>/start_training — treningni boshlash<br>/start_exam — imtihonni boshlash<br>/close_exam — imtihonni yakunlash<br>/stats — bot bilan shaxsiy chatda hisobot<br>/help — ushbu yordam | Muhrla в группе.<br><br>Команды учителя:<br>/start_training — запустить тренировку<br>/start_exam — запустить экзамен<br>/close_exam — завершить экзамен<br>/stats — личный отчёт в чате с ботом<br>/help — эта справка |
| `bot.group.bot_not_admin` | ⚠️ Botni guruh administratori qiling. Aks holda bot xabarlarni va a'zolarning chiqib ketishini ko'rmaydi, Muhrla to'liq ishlamaydi. Guruh → Boshqarish → Administratorlar → Administrator qo'shish. | ⚠️ Сделайте бота администратором группы. Без этого он не видит сообщения и выход участников, и Muhrla работает не полностью. Группа → Управление → Администраторы → Добавить администратора. |
| `bot.stats.not_linked` | Bu Telegram akkaunt Muhrla o'qituvchisiga biriktirilmagan.<br>Sizning Telegram ID'ngiz: :id | Этот Telegram-аккаунт не привязан к учителю Muhrla.<br>Ваш Telegram ID: :id |
| `errors.teacher_not_linked` | Sizning Telegram akkauntingiz o'qituvchiga biriktirilmagan. | Ваш Telegram-аккаунт не привязан к учителю. |
| `errors.teacher_not_linked_ask_admin` | Sizning Telegram akkauntingiz o'qituvchiga biriktirilmagan. Administratordan sizni qo'shishini so'rang. | Ваш Telegram-аккаунт не привязан к учителю. Попросите админа добавить вас. |
| `errors.group_inactive` | Guruh faollashtirilmagan. Administratordan uni /admin orqali faollashtirishini so'rang. | Группа не активирована. Попросите админа активировать её в /admin. |
| `errors.stage_not_found` | Ko'rsatilgan modul topilmadi. | Указанный модуль не найден. |
| `errors.lesson_not_found` | Dars topilmadi. | Урок не найден. |
| `errors.training.not_teacher` | Treningni faqat shu guruhning o'qituvchisi boshlay oladi. | Только учитель этой группы может запускать тренировку. |
| `errors.training.failed` | Treningni boshlab bo'lmadi. | Не удалось запустить тренировку. |
| `errors.training.not_delivered` | Tugmani guruhga yuborib bo'lmadi: trening bekor qilindi. Bot guruhda ekanini va yoza olishini tekshiring, so'ng buyruqni takrorlang. | Не удалось отправить кнопку в группу: тренировка отменена. Проверьте, что бот в группе и может писать, и повторите команду. |
| `errors.exam.not_teacher` | Imtihonni faqat shu guruhning o'qituvchisi boshlay oladi. | Только учитель этой группы может запускать экзамен. |
| `errors.exam.not_enough_words` | Darsda imtihon uchun so'zlar yetarli emas. | В уроке недостаточно слов для экзамена. |
| `errors.exam.not_enough_distractors` | Javob variantlari uchun so'zlar yetarli emas: darsga yoki shu modulning boshqa darslariga ko'proq so'z qo'shing. | Не хватает слов для вариантов ответа: добавьте больше слов в урок или в другие уроки этого модуля. |
| `errors.exam.already_open` | Guruhda imtihon allaqachon davom etmoqda. Uni /close_exam orqali yakunlang. | В группе уже идёт экзамен. Завершите его через /close_exam. |
| `errors.exam.invalid_duration` | Imtihon davomiyligi 1 daqiqadan 30 daqiqagacha bo'lishi kerak. | Длительность экзамена должна быть от 1 до 30 минут. |
| `errors.exam.failed` | Imtihonni boshlab bo'lmadi. | Не удалось запустить экзамен. |
| `errors.exam.not_delivered` | Tugmani guruhga yuborib bo'lmadi: imtihon bekor qilindi. Bot guruhda ekanini va yoza olishini tekshiring, so'ng buyruqni takrorlang. | Не удалось отправить кнопку в группу: экзамен отменён. Проверьте, что бот в группе и может писать, и повторите команду. |
| `errors.exam.close_not_teacher` | Imtihonni faqat shu guruhning o'qituvchisi yakunlashi mumkin. | Только учитель этой группы может завершить экзамен. |
| `errors.exam.no_open_exam` | Hozir guruhda ochiq imtihon yo'q. | Сейчас в группе нет открытого экзамена. |
| `errors.exam.close_failed` | Imtihonni yakunlab bo'lmadi. | Не удалось завершить экзамен. |
| `exam.started` | 🏁 <b>Imtihon boshlandi!</b><br>:stage-modul · :lesson-dars · <b>:minutes daq</b><br>Qo'shilish uchun tugmani bosing. | 🏁 <b>Экзамен запущен!</b><br>Модуль :stage · Урок :lesson · <b>:minutes мин</b><br>Нажмите кнопку, чтобы присоединиться. |
| `exam.open_button` | 🏁 Imtihonni ochish | 🏁 Открыть экзамен |
| `exam.leaderboard.title` | 🏁 <b>Imtihon natijalari</b><br>Dars :lesson | 🏁 <b>Итоги экзамена</b><br>Урок :lesson |
| `exam.leaderboard.nobody` | Hech kim javob bermadi 😅 | Никто не ответил 😅 |
| `reminders.review` | Muhrla'da :count ta so'zni takrorlash vaqti keldi. | Пора повторить :count слово в Muhrla.\|Пора повторить :count слова в Muhrla.\|Пора повторить :count слов в Muhrla. |
| `reminders.open_button` | Muhrla'ni ochish | Открыть Muhrla |
| `stats.no_groups` | Sizda hozircha biriktirilgan guruhlar yo'q.<br>Administratordan guruhni /admin orqali biriktirishini so'rang. | У вас пока нет привязанных групп.<br>Попросите администратора привязать группу в /admin. |
| `stats.title` | 📊 Muhrla statistikasi (so'nggi 7 kun) | 📊 Статистика Muhrla за 7 дней |
| `stats.groups` | Guruhlar: :count | Групп: :count |
| `stats.learners` | Faol o'quvchilar: :count | Активных студентов: :count |
| `stats.reviews` | Kartochkalarni takrorlashlar: :count | Повторений карточек: :count |
| `stats.exams` | Boshlangan imtihonlar: :count | Экзаменов запущено: :count |
| `stats.accuracy` | Imtihonlardagi aniqlik: :percent% | Точность экзаменов: :percent% |
| `training.picker.prompt` | Trening uchun darsni tanlang: | Выберите урок для тренировки: |
| `training.picker.empty` | Tizimda hozircha darslar yo'q. Administratordan kontent yuklashini so'rang. | В системе пока нет уроков. Попросите администратора загрузить контент. |
| `training.picker.button` | :stage-modul · :lesson-dars | Модуль :stage · Урок :lesson |
| `training.started` | 📚 Trening boshlandi: :stage-modul, :lesson-dars. Boshlash uchun tugmani bosing. | 📚 Тренировка запущена: модуль :stage, урок :lesson. Нажмите кнопку, чтобы начать. |
| `training.open_button` | 🎯 Treningni ochish | 🎯 Открыть тренировку |
| `twofactor.confirm_button` | Tasdiqlash | Подтвердить |
| `twofactor.setup.title` | 2FA sozlash | Настройка 2FA |
| `twofactor.setup.heading` | Ikki bosqichli autentifikatsiyani yoqing | Включите двухфакторную аутентификацию |
| `twofactor.setup.intro` | QR-kodni Google Authenticator, 1Password yoki Authy ilovasida skanerlang, so'ng tasdiqlash uchun 6 xonali kodni kiriting. | Отсканируйте QR-код в Google Authenticator, 1Password или Authy, затем введите 6-значный код для подтверждения. |
| `twofactor.setup.manual_key` | Yoki kalitni qo'lda kiriting: | Или введите ключ вручную: |
| `twofactor.setup.code_label` | Ilovadagi kod | Код из приложения |
| `twofactor.challenge.title` | Ikki bosqichli tekshiruv | Двухфакторная проверка |
| `twofactor.challenge.heading` | Kodni kiriting | Введите код |
| `twofactor.challenge.intro` | Autentifikator ilovasini oching va 6 xonali kodni kiriting. Yoki tiklash kodidan foydalaning. | Откройте приложение-аутентификатор и введите 6-значный код. Либо используйте recovery-код. |
| `twofactor.challenge.code_label` | Kod | Код |
| `twofactor.recovery.title` | Tiklash kodlari | Recovery-коды |
| `twofactor.recovery.heading` | Tiklash kodlarini saqlab qo'ying | Сохраните recovery-коды |
| `twofactor.recovery.intro` | Har bir kod <strong>faqat bir marta</strong> amal qiladi. Telefoningizni yo'qotsangiz, ulardan foydalaning. Kodlarni parollar menejerida saqlang. | Каждый код действителен <strong>один раз</strong>. Используйте их, если потеряете телефон. Храните в менеджере паролей. |
| `twofactor.recovery.to_admin` | → Admin panelga o'tish | → Перейти в админку |
| `twofactor.errors.invalid_code` | Kod noto'g'ri. Qayta urinib ko'ring. | Неверный код. Попробуйте ещё раз. |
| `twofactor.errors.invalid_code_or_recovery` | Kod yoki tiklash kodi noto'g'ri. | Неверный код или recovery-код. |
| `twofactor.errors.too_many_attempts` | Juda ko'p urinish. :seconds soniyadan keyin qayta urinib ko'ring. | Слишком много попыток. Повторите через :seconds с. |

## Публичный сайт: лендинг, оферта, политика (`lang/uz/landing.php`, `lang/uz/legal.php`)

> Задача 1.7. Тексты оферты и политики — заглушки (структура разделов); юридический текст предоставит владелец и затем потребует отдельной проверки носителем.

| Ключ | uz | ru |
|---|---|---|
| `landing.meta.title` | Muhrla - Telegram orqali inglizcha so'zlarni o'rganing | Muhrla — английский слово за словом в Telegram |
| `landing.meta.description` | Muhrla - Telegramdagi bot va mini-ilova: kartochkalar, ovozli talaffuz va aqlli takrorlash orqali inglizcha so'zlarni o'rganing. Bepul: :free. | Muhrla — бот и мини-приложение в Telegram для изучения английских слов: карточки, озвучка и умные повторения. Бесплатно: :free. |
| `landing.nav.how` | Qanday ishlaydi | Как это работает |
| `landing.nav.pricing` | Tariflar | Тарифы |
| `landing.nav.teachers` | O'quv markazlari uchun | Для центров |
| `landing.nav.label` | Asosiy navigatsiya | Основная навигация |
| `landing.hero.title` | Esda qoladigan inglizcha so'zlar | Английские слова, которые остаются в памяти |
| `landing.hero.subtitle` | Ingliz tilini bevosita Telegramda o'rganing: ovozli va misolli kartochkalar, bot esa so'zlarni unuta boshlagan paytingizda takrorlashni eslatadi. | Учите английский прямо в Telegram: карточки с озвучкой и примерами, а бот напоминает повторить слова ровно тогда, когда вы начинаете их забывать. |
| `landing.hero.cta_bot` | Botni ochish | Открыть бота |
| `landing.hero.cta_unavailable` | Bot tez orada ochiladi | Бот скоро откроется |
| `landing.hero.note` | Bepul: :free, takrorlash esa cheklovsiz. | Бесплатно: :free, повторения — без ограничений. |
| `landing.how.title` | Qanday ishlaydi | Как это работает |
| `landing.how.steps.0.title` | Botni oching | Откройте бота |
| `landing.how.steps.0.text` | Telegramda «Start» tugmasini bosing va interfeys tilini tanlang. Hech narsa o'rnatish shart emas. | Нажмите «Старт» в Telegram и выберите язык интерфейса. Ничего устанавливать не нужно. |
| `landing.how.steps.1.title` | Kartochkalar bilan o'rganing | Учите по карточкам |
| `landing.how.steps.1.text` | Mini-ilova Telegramning o'zida ochiladi: so'z, tarjima, misol va ovozli talaffuz. | Мини-приложение открывается прямо в Telegram: слово, перевод, пример и озвучка. |
| `landing.how.steps.2.title` | O'z vaqtida takrorlang | Повторяйте вовремя |
| `landing.how.steps.2.text` | Intervalli takrorlash so'zni yangilash vaqtini tanlaydi, bot esa eslatma yuboradi. | Интервальные повторения подбирают момент, когда слово пора освежить, а бот присылает напоминание. |
| `landing.features.title` | Ichida nimalar bor | Что внутри |
| `landing.features.items.0.title` | Bot va mini-ilova | Бот и мини-приложение |
| `landing.features.items.0.text` | Bot - boshlash va eslatmalar uchun, mini-ilova - mashg'ulotlar uchun. Hammasi bitta messenjerda. | Бот — для старта и напоминаний, мини-приложение — для самих занятий. Всё в одном мессенджере. |
| `landing.features.items.1.title` | Aqlli takrorlash | Умные повторения |
| `landing.features.items.1.text` | Har bir so'z tobora uzayib boruvchi oraliqlarda qaytadi - shu tarzda u uzoq muddatli xotiraga o'tadi. | Каждое слово возвращается через растущие промежутки времени — так оно переходит в долговременную память. |
| `landing.features.items.2.title` | Ovoz va misollar | Озвучка и примеры |
| `landing.features.items.2.text` | Talaffuzni tinglang va so'z gapda qanday ishlatilishini ko'ring. | Слушайте произношение и смотрите, как слово употребляется в предложении. |
| `landing.features.items.3.title` | O'zbek va rus tillari | Узбекский и русский |
| `landing.features.items.3.text` | Bot va mini-ilova interfeysi o'zbek va rus tillarida mavjud. | Интерфейс бота и мини-приложения доступен на русском и узбекском языках. |
| `landing.pricing.title` | Tariflar | Тарифы |
| `landing.pricing.subtitle` | Bepul boshlang. Pullik imkoniyatlar keyinroq paydo bo'ladi - bunda yutuqlaringiz saqlanib qoladi. | Начните бесплатно. Платные возможности появятся позже — прогресс при этом сохранится. |
| `landing.pricing.soon` | Tez orada | Скоро |
| `landing.pricing.free.name` | Free | Free |
| `landing.pricing.free.tagline` | Kundalik mashq uchun | Для ежедневной практики |
| `landing.pricing.free.features.0` | Ommaviy kurslar | Публичные курсы |
| `landing.pricing.free.features.1` | :new_words | :new_words |
| `landing.pricing.free.features.2` | Cheklovsiz takrorlash | Повторения без ограничений |
| `landing.pricing.free.features.3` | :decks | :decks |
| `landing.pricing.free.features.4` | Bot va mini-ilova | Бот и мини-приложение |
| `landing.pricing.pro.name` | Pro | Pro |
| `landing.pricing.pro.tagline` | Ko'proq istaganlar uchun | Для тех, кто хочет больше |
| `landing.pricing.pro.features.0` | :new_words | :new_words |
| `landing.pricing.pro.features.1` | :practice | :practice |
| `landing.pricing.pro.features.2` | Mashqlar: «So'zni yozish» va «Misoldagi bo'sh joy» | Упражнения «Написание слова» и «Пропуск в примере» |
| `landing.pricing.pro.features.3` | :decks | :decks |
| `landing.pricing.pro.features.4` | Seriyani muzlatish: o'tkazib yuborilgan kun seriyani uzmaydi | Заморозки серии: пропущенный день не обрывает серию |
| `landing.pricing.pro.note` | Pro tarkibi va narxlari hozircha aniqlanmoqda. | Состав и цены Pro пока уточняются. |
| `landing.pricing.centers.name` | O'quv markazlari uchun | Для учебных центров |
| `landing.pricing.centers.tagline` | Oyiga bir marta qat'iy to'lov | Фиксированная оплата раз в месяц |
| `landing.pricing.centers.features.0` | Markaz oyiga bir marta qat'iy summa to'laydi | Центр платит фиксированную сумму раз в месяц |
| `landing.pricing.centers.features.1` | Markaz o'quvchilari markazda ekan, tarifdagi o'rinlar doirasida Pro oladi | Студенты центра получают Pro в пределах мест тарифа, пока состоят в центре |
| `landing.pricing.centers.features.2` | Telegramdagi guruhlar, o'qituvchilar uchun trening va imtihonlar | Группы в Telegram, тренировки и экзамены для учителей |
| `landing.pricing.centers.contact` | Markazni ulash: | Подключить центр: |
| `landing.footer.tagline` | Muhrla - Telegramda ingliz tili. | Muhrla — английский в Telegram. |
| `landing.footer.contact` | Qo'llab-quvvatlash: | Поддержка: |
| `landing.footer.language` | Til | Язык |
| `landing.footer.legal_label` | Hujjatlar | Документы |

## TWA (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `common.close` | Yopish | Закрыть |
| `common.loading` | Yuklanmoqda… | Загрузка… |
| `common.retry` | Qayta urinish | Повторить |
| `common.error_title` | Xatolik | Ошибка |
| `landing.outside_telegram` | Bu sahifa faqat Telegram Web App ichida ishlaydi. O'qituvchidan trening havolasini guruhga yuborishini so'rang. | Эта страница работает только внутри Telegram Web App. Попросите учителя прислать ссылку-тренировку в группу. |
| `card.kind.new` | Yangi so'z | Новое слово |
| `card.kind.learning` | Mustahkamlash | Закрепление |
| `card.kind.due` | Takrorlash | Повторение |
| `card.speak` | Talaffuz qilish | Произнести |
| `card.speak_example` | Misolni tinglash | Прослушать пример (кнопка озвучки примера на карточке, docs/26 §9.11) |
| `card.reveal` | Tarjimani ko'rsatish | Показать перевод |
| `card.translation_fallback` | Mashg'ulot tilida tarjima hali yo'q | Перевода на язык занятия пока нет |
| `card.grade_group` | Baho | Оценка |
| `card.grade.hard` | Eslay olmadim | Не помню |
| `card.grade.medium` | Esladim | Помню |
| `card.grade.easy` | Oson | Легко |
| `training.lesson_header` | {stage}-modul · {lesson}-dars | Модуль {stage} · Урок {lesson} |
| `training.closed_title` | Mashg'ulot yakunlandi | Тренировка завершена |
| `exam.closed_title` | Imtihon o'qituvchi tomonidan yakunlandi | Экзамен завершён учителем |
| `result.title` | Imtihon natijalari | Итоги экзамена |
| `result.your_score` | Sizning natijangiz | Ваш результат |
| `result.rank` | {total} ishtirokchi ichida {rank}-o'rin | Место {rank} из {total} |
| `result.pending` | Natijalar hali hisoblanmoqda… | Результаты ещё считаются… |
| `result.top` | Eng yaxshi ishtirokchilar | Топ участников |
| `finished.title` | Ajoyib! | Отлично! |
| `finished.reviewed.one` | Siz {count} ta so'zni takrorladingiz. | Вы повторили {count} слово. |
| `finished.reviewed.few` | _(в uz этой формы нет — используется `other`)_ | Вы повторили {count} слова. |
| `finished.reviewed.many` | _(в uz этой формы нет — используется `other`)_ | Вы повторили {count} слов. |
| `finished.reviewed.other` | Siz {count} ta so'zni takrorladingiz. | Вы повторили {count} слова. |
| `finished.next_label` | Keyingi takrorlash | Следующее повторение |
| `finished.next_today` | Bugun | Сегодня |
| `finished.next_in_days.one` | {count} kundan keyin | Через {count} день |
| `finished.next_in_days.few` | _(в uz этой формы нет — используется `other`)_ | Через {count} дня |
| `finished.next_in_days.many` | _(в uz этой формы нет — используется `other`)_ | Через {count} дней |
| `finished.next_in_days.other` | {count} kundan keyin | Через {count} дня |
| `catalog.title` | Kurslar | Курсы |
| `catalog.empty` | Hozircha kurslar yo'q. Keyinroq qaytib ko'ring. | Курсов пока нет. Загляните позже. |
| `catalog.choose` | Asosiy qilish | Сделать основным |
| `catalog.active` | Asosiy kurs | Основной курс |
| `catalog.words.one` | {count} ta so'z | {count} слово |
| `catalog.words.few` | _(в uz этой формы нет — используется `other`)_ | {count} слова |
| `catalog.words.many` | _(в uz этой формы нет — используется `other`)_ | {count} слов |
| `catalog.words.other` | {count} ta so'z | {count} слова |
| `catalog.progress` | {total} tadan {done} tasi o'rganildi | Изучено {done} из {total} |
| `catalog.goal.general` | Umumiy ingliz tili | Общий английский |
| `catalog.goal.school` | Maktab | Школа |
| `catalog.goal.ielts` | IELTS | IELTS |
| `catalog.goal.sat` | SAT | SAT |
| `course.module` | {number}-modul | Модуль {number} |
| `course.lesson` | {number}-dars | Урок {number} |
| `course.no_lessons` | Kursda hali darslar yo'q. | В курсе пока нет уроков. |
| `error.closed.catalog` | Kurs endi mavjud emas. | Курс больше недоступен. |
| `error.forbidden.catalog` | Sizda kurslar katalogiga kirish huquqi yo'q. | У вас нет доступа к каталогу курсов. |
| `error.code.course_not_found` | Kurs topilmadi yoki mavjud emas. | Курс не найден или недоступен. |
| `error.code.timezone_change_too_soon` | Vaqt mintaqasini kuniga bir martadan ko'p o'zgartirib bo'lmaydi. | Часовой пояс можно менять не чаще раза в сутки. |
| `error.code.timezone_revert_unavailable` | Vaqt mintaqasi o'zgarishini endi bekor qilib bo'lmaydi: 10 daqiqadan ko'proq o'tdi yoki u allaqachon bekor qilingan. | Отменить смену часового пояса уже нельзя: прошло больше 10 минут или она уже отменена. |
| `error.closed.training` | Bu mashg'ulot allaqachon yopilgan: u yakunlangan yoki sessiya vaqti tugagan. | Эта тренировка уже закрыта: она завершена или время сессии истекло. |
| `error.closed.exam` | Imtihon o'qituvchi tomonidan yakunlandi. | Экзамен был завершён учителем. |
| `error.forbidden.training` | Sizda bu mashg'ulotga kirish huquqi yo'q. | У вас нет доступа к этой тренировке. |
| `error.forbidden.exam` | Sizda bu imtihonga kirish huquqi yo'q. | У вас нет доступа к этому экзамену. |
| `error.network` | Server bilan aloqa yo'q. Qayta urinib ko'ring. | Нет связи с сервером. Попробуйте ещё раз. |
| `error.rate_limited` | Juda ko'p so'rov yuborildi. Biroz kutib, qayta urinib ko'ring. | Слишком много запросов. Подождите немного и повторите. |
| `error.server` | Server vaqtincha mavjud emas. Keyinroq urinib ko'ring. | Сервер временно недоступен. Попробуйте позже. |
| `error.generic` | Nimadir xato ketdi. | Что-то пошло не так. |
| `error.unexpected` | Kutilmagan xatolik. | Непредвиденная ошибка. |
| `error.outside_telegram` | Ilovani Telegram orqali oching. | Откройте приложение через Telegram. |
| `error.code.session_closed` | Sessiya allaqachon yopilgan. | Сессия уже закрыта. |
| `error.code.session_not_found` | Sessiya topilmadi. O'qituvchidan uni qaytadan boshlashini so'rang. | Сессия не найдена. Попросите учителя запустить её заново. |
| `error.code.group_inactive` | Guruh faollashtirilmagan. O'qituvchiga murojaat qiling. | Группа не активирована. Обратитесь к учителю. |
| `error.code.invalid_init_data` | Telegram sessiyasini tasdiqlab bo'lmadi. Ilovani qaytadan oching. | Не удалось подтвердить Telegram-сессию. Откройте приложение заново. |
| `error.code.invalid_token` | Sessiya eskirgan. Ilovani qaytadan oching. | Сессия устарела. Откройте приложение заново. |
| `error.code.lesson_not_found` | Dars topilmadi. | Урок не найден. |
| `error.code.question_not_found` | Savol topilmadi. | Вопрос не найден. |
| `error.code.question_not_served` | Savol hali ko'rsatilmagan. Ekranni yangilang. | Вопрос ещё не показан. Обновите экран. |
| `error.code.already_answered` | Siz bu savolga allaqachon javob berdingiz. | Вы уже ответили на этот вопрос. |
| `error.code.word_mismatch` | Javob savolga mos kelmaydi. Ekranni yangilang. | Ответ не соответствует вопросу. Обновите экран. |
| `error.code.card_not_started` | Bu kartochka hali ko'rsatilmagan. Ekranni yangilang. | Эта карточка ещё не показывалась. Обновите экран. |
| `error.code.card_not_due` | Bu kartochka allaqachon takrorlangan, vaqti hali kelmadi. | Эта карточка уже повторена, её время ещё не пришло. |
| `error.code.exam_still_open` | Imtihon hali davom etmoqda, natijalar tugagandan keyin chiqadi. | Экзамен ещё идёт, результаты появятся после его завершения. |
| `error.code.tts_unavailable` | Ovozli talaffuz hozircha mavjud emas. | Озвучка сейчас недоступна. |

## Фаза 1 · задача 1.4a (промокоды) — на проверку носителю

### Бот (`lang/uz/bot.php`)

| Ключ | uz | ru |
|---|---|---|
| `bot.help.private` (добавлена строка) | Pro uchun promokod: /promo KOD | Промокод на Pro: /promo КОД |
| `bot.help.private` (добавлены строки, 1.5a) | Bugungi takrorlashlar: /today<br>Sozlamalar (til, maqsad, daraja, vaqt mintaqasi, eslatmalar): /settings | Повторения на сегодня: /today<br>Настройки (язык, цель, уровень, часовой пояс, напоминания): /settings |
| `bot.promo.usage` | Promokodni quyidagicha yuboring: /promo KOD | Отправьте промокод так: /promo КОД |
| `bot.promo.use_private` | Promokodni guruhda ko'rsatmaslik yaxshi. Bot bilan shaxsiy chatni oching va /promo KOD yuboring. | Промокод лучше не показывать в группе. Откройте личный чат с ботом и отправьте /promo КОД. |
| `bot.promo.blocked` | Akkauntga kirish cheklangan. Qo'llab-quvvatlash xizmatiga murojaat qiling. | Доступ к аккаунту ограничен. Обратитесь в поддержку. |
| `bot.promo.rate_limited` | Juda ko'p urinish. Bir daqiqa kutib, qayta urinib ko'ring. | Слишком много попыток. Подождите минуту и повторите. |
| `bot.promo.success_until` | Tayyor! Muhrla Pro :date gacha faol. | Готово! Muhrla Pro активен до :date. |
| `bot.promo.success_forever` | Tayyor! Muhrla Pro muddatsiz faol. | Готово! Muhrla Pro активен без ограничения по сроку. |
| `bot.promo.errors.promo_not_found` | Promokod topilmadi. Xato yozilmaganini tekshiring. | Промокод не найден. Проверьте, нет ли опечатки. |
| `bot.promo.errors.promo_expired` | Promokodning amal qilish muddati tugagan. | Срок действия промокода истёк. |
| `bot.promo.errors.promo_exhausted` | Bu promokoddan foydalanish limiti tugagan. | Этим промокодом уже воспользовалось максимальное число людей. |
| `bot.promo.errors.promo_already_redeemed` | Siz bu promokodni allaqachon faollashtirgansiz. | Вы уже активировали этот промокод. |
| `bot.promo.errors.promo_not_applicable` | Sizda allaqachon muddatsiz Pro bor — promokod kerak emas. | У вас уже есть Pro без ограничения по сроку — промокод не нужен. |
| `bot.promo.errors.plan_unknown` | Bu promokod hozircha mavjud emas. Qo'llab-quvvatlash xizmatiga yozing. | Этот промокод сейчас недоступен. Напишите в поддержку. |

### TWA (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `promo.toggle` | Promokodingiz bormi? | Есть промокод? |
| `promo.placeholder` | Promokod | Промокод |
| `promo.submit` | Faollashtirish | Активировать |
| `promo.success_until` | Pro {date} gacha faol. | Pro активен до {date} |
| `promo.success_forever` | Pro muddatsiz faol. | Pro активен без ограничения по сроку. |
| `paywall.title` | Pro tez orada | Pro скоро |
| `paywall.lead_quota` | Bugungi yangi so'zlar limiti tugadi — takrorlash cheklovsiz. | Лимит новых слов на сегодня исчерпан — повторения доступны без ограничений. |
| `paywall.soon` | Pro tez orada ochiladi. | Pro скоро откроется. |
| `paywall.free.one` | Hozir sizda Free tarif: kuniga {count} ta yangi so'z, takrorlash cheklovsiz. | Сейчас у вас тариф Free: {count} новое слово в день, повторения — без лимита. |
| `paywall.free.few` | _(в uz этой формы нет — используется `other`)_ | Сейчас у вас тариф Free: {count} новых слова в день, повторения — без лимита. |
| `paywall.free.many` | _(в uz этой формы нет — используется `other`)_ | Сейчас у вас тариф Free: {count} новых слов в день, повторения — без лимита. |
| `paywall.free.other` | Hozir sizda Free tarif: kuniga {count} ta yangi so'z, takrorlash cheklovsiz. | Сейчас у вас тариф Free: {count} новых слова в день, повторения — без лимита. |
| `paywall.free_generic` | Hozir sizda Free tarif: yangi so'zlar kunlik limit bilan cheklangan, takrorlash cheklovsiz. | Сейчас у вас тариф Free: новые слова ограничены дневным лимитом, повторения — без лимита. |
| `paywall.contact` | Markazda o'qiysizmi? Markaz administratoridan Muhrla Pro'ni ulashni so'rang: | Учитесь в центре? Попросите администратора центра подключить Muhrla Pro: |
| `paywall.dismiss` | Tushunarli | Понятно |
| `paywall.open` | Pro haqida bilib oling | Узнать о Pro |
| `error.code.promo_not_found` | Promokod topilmadi. Xato yozilmaganini tekshiring. | Промокод не найден. Проверьте, нет ли опечатки. |
| `error.code.promo_expired` | Promokodning amal qilish muddati tugagan. | Срок действия промокода истёк. |
| `error.code.promo_exhausted` | Bu promokoddan foydalanish limiti tugagan. | Этим промокодом уже воспользовалось максимальное число людей. |
| `error.code.promo_already_redeemed` | Siz bu promokodni allaqachon faollashtirgansiz. | Вы уже активировали этот промокод. |
| `error.code.promo_not_applicable` | Sizda allaqachon muddatsiz Pro bor — promokod kerak emas. | У вас уже есть Pro без ограничения по сроку — промокод не нужен. |
| `error.code.plan_unknown` | Bu promokod hozircha mavjud emas. Qo'llab-quvvatlash xizmatiga yozing. | Этот промокод сейчас недоступен. Напишите в поддержку. |

Проверить: термин «promokod», «faollashtirish» (активировать), «limiti tugagan» (исчерпан лимит).

## Фаза 1 · задача 1.5a (онбординг в боте) — на проверку носителю

> `lang/uz/onboarding.php`: пять шагов `/start` (язык, цель, уровень, часовой пояс, время напоминаний), экран «Сегодня» (`/today`), краткое меню, `/settings`.
> Из `bot.start.not_linked` убрана строка «аккаунт не привязан к учителю»: неизвестный человек в ЛС теперь проходит онбординг (в списке выше она больше не показана).
> Названия языков в выборе языка (`config/localization.php` → `names`) не переводятся: «🇷🇺 Русский» и «🇺🇿 O'zbekcha» одинаковы в обоих языках.
> В подписях часовых поясов `:offset` — смещение вида `UTC+5`; в `options.reminder.time` `:time` — `08:00`, `13:00`, `19:00`, `21:00`.
> Проверить в первую очередь: «Maqsad» (цель), «Daraja» (уровень), «Vaqt mintaqasi» (часовой пояс), «Eslatmalar» (напоминания), уровни `A1 — boshlayapman` / `B2 — o'rtadan yuqori` / `C1 — ilg'or` / `C2 — erkin`, названия городов (Almati, Ashxobod, Moskva).

### Бот (`lang/uz/onboarding.php`)

| Ключ | uz | ru |
|---|---|---|
| `onboarding.blocked` | Akkauntingizga kirish cheklangan. Qo'llab-quvvatlash xizmatiga murojaat qiling. | Доступ к аккаунту ограничен. Обратитесь в поддержку. |
| `onboarding.steps.locale` | Interfeys tilini tanlang | Выберите язык интерфейса |
| `onboarding.steps.goal` | Ingliz tilini nima uchun o'rganmoqchisiz? | Для чего вам английский? |
| `onboarding.steps.level` | Darajangiz qanday? O'zingizni baholang — keyinroq o'zgartirish mumkin. | Какой у вас уровень? Оцените себя как получится — позже его можно изменить. |
| `onboarding.steps.timezone` | Qaysi vaqt mintaqasida yashaysiz? Eslatmalar o'z vaqtida kelishi uchun. | В каком часовом поясе вы живёте? Так напоминания придут вовремя. |
| `onboarding.steps.reminder` | So'zlarni takrorlashni qachon eslatib turay? | Когда напоминать о повторении слов? |
| `onboarding.options.goal.general` | Umumiy ingliz tili | Общий английский |
| `onboarding.options.goal.ielts` | IELTS | IELTS |
| `onboarding.options.goal.sat` | SAT | SAT |
| `onboarding.options.goal.school` | Maktab | Школа |
| `onboarding.options.level.A1` | A1 — boshlayapman | A1 — начинаю |
| `onboarding.options.level.A2` | A2 — elementar | A2 — базовый |
| `onboarding.options.level.B1` | B1 — o'rta | B1 — средний |
| `onboarding.options.level.B2` | B2 — o'rtadan yuqori | B2 — выше среднего |
| `onboarding.options.level.C1` | C1 — ilg'or | C1 — продвинутый |
| `onboarding.options.level.C2` | C2 — erkin | C2 — свободно |
| `onboarding.options.level.unknown` | Bilmayman | Не знаю |
| `onboarding.options.timezone.tashkent` | Toshkent (:offset) | Ташкент (:offset) |
| `onboarding.options.timezone.almaty` | Almati (:offset) | Алматы (:offset) |
| `onboarding.options.timezone.bishkek` | Bishkek (:offset) | Бишкек (:offset) |
| `onboarding.options.timezone.dushanbe` | Dushanbe (:offset) | Душанбе (:offset) |
| `onboarding.options.timezone.ashgabat` | Ashxobod (:offset) | Ашхабад (:offset) |
| `onboarding.options.timezone.moscow` | Moskva (:offset) | Москва (:offset) |
| `onboarding.options.timezone.istanbul` | Istanbul (:offset) | Стамбул (:offset) |
| `onboarding.options.reminder.time` | :time | :time |
| `onboarding.options.reminder.off` | Eslatmasiz | Без напоминаний |
| `onboarding.done.text` | Tayyor! Kursingiz: :course. Tugmani bosing — birinchi mashg'ulot bir necha daqiqa oladi. | Готово! Ваш курс: :course. Нажмите кнопку — первая тренировка займёт пару минут. |
| `onboarding.done.text_plain` | Tayyor! Tugmani bosing — birinchi mashg'ulot bir necha daqiqa oladi. | Готово! Нажмите кнопку — первая тренировка займёт пару минут. |
| `onboarding.done.button` | 🎯 Birinchi mashg'ulotni boshlash | 🎯 Начать первую тренировку |
| `onboarding.course_link.text` | «:course» kursi Muhrla'da mavjud. Uni quyidagi tugma bilan oching — o'zingiz tanlamaguningizcha joriy kurs o'zgarmaydi. | Курс «:course» доступен в Muhrla. Откройте его кнопкой ниже — текущий курс не изменится, пока вы сами его не выберете. |
| `onboarding.course_link.button` | Kursni ochish | Открыть курс |
| `onboarding.today.due` | Bugun takrorlash uchun: :count ta so'z. | Сегодня к повторению: :count слово.\|Сегодня к повторению: :count слова.\|Сегодня к повторению: :count слов. |
| `onboarding.today.empty` | Bugun takrorlanadigan so'z yo'q. Yangi so'zlarni o'rganish uchun Muhrla'ni oching. | На сегодня повторений нет. Откройте Muhrla, чтобы выучить новые слова. |
| `onboarding.today.button` | Muhrla'ni ochish | Открыть Muhrla |
| `onboarding.menu.text` | Keyingi qadam?<br>/today — bugungi mashg'ulot<br>/settings — sozlamalar<br>/promo KOD — Pro uchun promokod<br>/help — yordam | Что дальше?<br>/today — занятие на сегодня<br>/settings — настройки<br>/promo КОД — промокод на Pro<br>/help — справка |
| `onboarding.settings.menu` | Nimani o'zgartirmoqchisiz? | Что хотите изменить? |
| `onboarding.settings.saved` | Saqlandi. | Сохранено. |
| `onboarding.settings.timezone_too_soon` | Vaqt mintaqasini kuniga bir martadan ko'p o'zgartirib bo'lmaydi. Keyingi o'zgartirish — :when dan keyin (joriy vaqtingiz bo'yicha). | Часовой пояс можно менять не чаще одного раза в сутки. Следующая смена — после :when (по вашему текущему времени). |
| `onboarding.settings.timezone_undo` | Bekor qilish | Отменить |
| `onboarding.settings.timezone_reverted` | Vaqt mintaqasi qaytarildi. | Часовой пояс возвращён. |
| `onboarding.settings.timezone_revert_unavailable` | Vaqt mintaqasi o'zgarishini endi bekor qilib bo'lmaydi: 10 daqiqadan ko'proq o'tdi yoki u allaqachon bekor qilingan. | Отменить смену часового пояса уже нельзя: прошло больше 10 минут или она уже отменена. |
| `onboarding.settings.buttons.locale` | Til | Язык |
| `onboarding.settings.buttons.goal` | Maqsad | Цель |
| `onboarding.settings.buttons.level` | Daraja | Уровень |
| `onboarding.settings.buttons.timezone` | Vaqt mintaqasi | Часовой пояс |
| `onboarding.settings.buttons.reminder` | Eslatmalar | Напоминания |

## Фаза 1 · задача 1.3a C (личные сессии) — на проверку носителю

### TWA (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `course.learn` (кнопка у урока) | O'rganish | Учить |
| `training.daily_header` | Takrorlash | Повторение |
| `finished.reason.lesson_complete` | Darsdagi barcha so'zlar o'tildi. | Все слова урока пройдены. |
| `finished.reason.nothing_due` | Bugun takrorlaydigan narsa yo'q. | На сегодня повторять нечего. |
| `finished.reason.new_quota_exhausted` | Bugungi yangi so'zlar limiti tugadi. Yangi so'zlar ertaga ochiladi. | Лимит новых слов на сегодня исчерпан. Новые слова откроются завтра. |
| `finished.reason.session_cap` | Bu uzun mashg'ulot bo'ldi — biroz dam oling. | Это была длинная сессия — сделайте перерыв. |
| `error.code.out_of_scope` (было `wrong_lesson`) | Bu so'z ushbu mashg'ulotga tegishli emas. | Это слово не относится к этой тренировке. |
| `error.code.lesson_mismatch` | Bu rejim tanlangan darsga mos kelmaydi. | Этот режим не подходит к выбранному уроку. |
| `error.code.invalid_mode` | Noma'lum mashg'ulot rejimi. | Неизвестный режим тренировки. |

Ключ `error.code.wrong_lesson` удалён (код ошибки переименован в `out_of_scope`).

Проверить: «O'rganish» (учить) на кнопке рядом с «Takrorlash» (повторять); «mashg'ulot» (тренировка/сессия) — как в остальных текстах.

## Фаза 1 · задача 1.3b C (экран «Сегодня») — на проверку носителю

### TWA (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `today.title` | Bugun | Сегодня |
| `today.plan.free` | Free | Free |
| `today.plan.pro` | Pro | Pro |
| `today.goal.title` | Kunlik maqsad | Цель дня |
| `today.goal.progress` | {target} tadan {done} tasi | {done} из {target} |
| `today.goal.met` | Maqsad bajarildi | Цель выполнена |
| `today.goal.left.one` | {count} ta kartochka qoldi | Осталась {count} карточка |
| `today.goal.left.few` | _(в uz этой формы нет — используется `other`)_ | Осталось {count} карточки |
| `today.goal.left.many` | _(в uz этой формы нет — используется `other`)_ | Осталось {count} карточек |
| `today.goal.left.other` | {count} ta kartochka qoldi | Осталось {count} карточки |
| `today.streak.title` | Seriya | Серия |
| `today.streak.none` | Seriyani boshlash uchun kunlik maqsadni bajaring | Выполните цель дня, чтобы начать серию |
| `today.streak.at_risk` | Seriyani yo'qotmaslik uchun maqsadni yarim tungacha bajaring | Выполните цель до полуночи, чтобы не потерять серию |
| `today.streak.safe` | Bugungi kun uchun seriya uzaytirildi | На сегодня серия продлена |
| `today.streak.held_by_game` | Seriya reys bilan saqlandi | Серия удержана забегом |
| `today.game.title` | Karvon | Караван |
| `today.game.daily` | Kunlik karvon kutmoqda | Караван дня ждёт |
| `today.game.continue` | Reysni davom ettirish | Продолжить забег |
| `today.streak.best` | Rekord: {best} | Рекорд: {best} |
| `today.review.due.one` | Takrorlash uchun {count} ta so'z | {count} слово к повторению |
| `today.review.due.few` | _(в uz этой формы нет — используется `other`)_ | {count} слова к повторению |
| `today.review.due.many` | _(в uz этой формы нет — используется `other`)_ | {count} слов к повторению |
| `today.review.due.other` | Takrorlash uchun {count} ta so'z | {count} слова к повторению |
| `today.review.none` | Hozircha takrorlaydigan narsa yo'q | Повторять пока нечего |
| `today.review.start` | Mashg'ulotni boshlash | Начать занятие |
| `today.review.continue` | Mashg'ulotni davom ettirish | Продолжить занятие |
| `today.new.remaining` | Bugun uchun yangi so'zlar: {count} ta | Новых слов на сегодня: {count} |
| `today.new.exhausted` | Bugungi yangi so'zlar tugadi | Новые слова на сегодня закончились |
| `today.course.title` | Mening kursim | Мой курс |
| `today.course.next` | Keyingi dars | Следующий урок |
| `today.course.completed` | Kursdagi barcha so'zlar ko'rsatildi | Все слова курса уже показаны |
| `today.course.none` | Asosiy kurs tanlanmagan | Основной курс не выбран |
| `finished.home` | Asosiy sahifaga | На главную |
| `finished.goal` | Kunlik maqsad: {target} tadan {done} tasi | Цель дня: {done} из {target} |
| `finished.goal_met` | Kunlik maqsad bajarildi! | Цель дня выполнена! |
| `error.closed.today` | Asosiy ekran endi mavjud emas. | Экран «Главная» больше недоступен. |
| `error.forbidden.today` | Sizda asosiy ekranga kirish huquqi yo'q. | У вас нет доступа к экрану «Главная». |

Удалены ключи `landing.in_telegram` и `landing.review_all`: стартовый экран в Telegram теперь сразу ведёт на «Сегодня».

Проверить: «Bugun» как название экрана (вместе с «Bugun» = «Сегодня» в `finished.next_today`); «Seriya» (серия дней подряд с выполненной целью) и «Rekord»; «Kunlik maqsad» (цель дня) и форму «{target} tadan {done} tasi» ("X из Y"); «yo'qotmaslik» (не потерять) в `today.streak.at_risk`; `today.goal.left` — «N ta kartochka qoldi» (осталось N карточек); `today.course.completed` («barcha so'zlar ko'rsatildi» — все слова показаны, не «выучены»).

## Фаза 1 · задача 1.5b (напоминания по локальному времени) — на проверку носителю

### Бот (`lang/uz/reminders.php`)

| Ключ | uz | ru |
|---|---|---|
| `reminders.streak_at_risk` | Seriyangiz — :count kun. Uni uzmaslik uchun bugungi maqsadni bajaring. | Ваша серия — :count день. Выполните цель дня, чтобы не прервать её.\|Ваша серия — :count дня. …\|Ваша серия — :count дней. … |

`:count` — длина серии в днях; в ru три формы числа, в uz одна. Ключи `reminders.review` и `reminders.open_button` без изменений. Проверить: «Seriyangiz» (ваша серия — согласовано с «Seriya» на экране «Сегодня»), «uzmaslik» (не прервать), «bugungi maqsad» (цель дня — тот же термин, что `today.goal.title` «Kunlik maqsad»; если носителю ближе «kunlik maqsadni», заменить).

## Фаза 1 · задача 1.6 (настройки) — на проверку носителю

### TWA (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `settings.title` | Sozlamalar | Настройки |
| `settings.language` | Interfeys tili | Язык интерфейса |
| `settings.timezone` | Vaqt mintaqasi | Часовой пояс |
| `settings.timezone.locked` | Vaqt mintaqasini kuniga bir martadan ko'p o'zgartirib bo'lmaydi. Keyingi o'zgartirish — {when}. | Часовой пояс можно менять не чаще раза в сутки. Следующая смена — {when}. |
| `settings.timezone.undo` | Mintaqa o'zgarishini bekor qilish ({time}) | Отменить смену пояса ({time}) |
| `settings.reminder.off` | O'chirilgan | Выключены |
| `settings.reminder.hint` | Vaqt sizning vaqt mintaqangiz bo'yicha. | Время — по вашему часовому поясу. |
| `settings.daily_goal` | Kunlik maqsad | Цель на день |
| `settings.course` | Asosiy kurs | Основной курс |
| `settings.course.none` | Tanlanmagan | Не выбран |
| `error.closed.settings` | Sozlamalar endi mavjud emas. | Настройки больше недоступны. |
| `error.forbidden.settings` | Sizda sozlamalarga kirish huquqi yo'q. | У вас нет доступа к настройкам. |

Проверить: «Sozlamalar» (настройки), «Interfeys tili» (язык интерфейса), «Vaqt mintaqasi» (часовой пояс), «Eslatmalar»/«Eslatmalarsiz» (напоминания / без напоминаний), «Faol kurs» (активный курс). Названия городов в списке часовых поясов приходят с сервера из `lang/uz/onboarding.php` (проверены в 1.5a).



## Финальные правки Фазы 1 — на проверку носителю

### Пропущенные ранее ключи

#### TWA (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `paywall.review` | So'zlarni takrorlash | Повторить слова |
| `training.restart` | Qaytadan boshlash | Начать заново |
| `error.code.learner_not_found` | Profilingiz topilmadi. Ilovani Telegram orqali qaytadan oching. | Ваш профиль не найден. Откройте приложение заново из Telegram. |
| `error.code.learner_blocked` | Akkauntga kirish cheklangan. Qo'llab-quvvatlash xizmatiga murojaat qiling. | Доступ к аккаунту ограничен. Обратитесь в поддержку. |
| `error.code.not_a_member` | Siz bu guruh a'zosi emassiz. Guruhga qo'shiling va havolani qaytadan oching. | Вы не состоите в этой группе. Вступите в группу и откройте ссылку снова. |
| `error.code.missing_token` | Siz tizimga kirmagansiz. Ilovani Telegram orqali qaytadan oching. | Вы не авторизованы. Откройте приложение заново из Telegram. |

#### 2FA (`lang/uz/twofactor.php`)

| Ключ | uz | ru |
|---|---|---|
| `twofactor.recovery.intro_emphasis` | faqat bir marta | один раз |

В `recovery.intro` слово подставляется вместо `:emphasis` и выделяется жирным: «Har bir kod **faqat bir marta** amal qiladi». Проверить, что фраза читается целиком.

### validation — на проверку носителю (`lang/uz/validation.php`)

Стандартные сообщения валидации Laravel 13 (ответы 422 API). `:attribute` — название поля (подставляется из `validation.attributes.*` ниже либо имя поля как есть); остальные `:x` — значения. Узбекский — латиница, апостроф ASCII, «maydoni» = «поле». Ключи с плюралами (`min.string` и т.д.) — разные типы значения, не формы числа.

| Ключ | uz | ru |
|---|---|---|
| `validation.accepted` | :attribute maydoni qabul qilinishi kerak. | Поле :attribute должно быть принято. |
| `validation.accepted_if` | :other :value bo'lganda :attribute maydoni qabul qilinishi kerak. | Поле :attribute должно быть принято, когда :other равно :value. |
| `validation.active_url` | :attribute maydoni to'g'ri URL manzil bo'lishi kerak. | Поле :attribute должно быть корректным URL-адресом. |
| `validation.after` | :attribute maydoni :date dan keyingi sana bo'lishi kerak. | Поле :attribute должно быть датой после :date. |
| `validation.after_or_equal` | :attribute maydoni :date yoki undan keyingi sana bo'lishi kerak. | Поле :attribute должно быть датой не раньше :date. |
| `validation.alpha` | :attribute maydoni faqat harflardan iborat bo'lishi kerak. | Поле :attribute может содержать только буквы. |
| `validation.alpha_dash` | :attribute maydoni faqat harflar, raqamlar, defis va pastki chiziqdan iborat bo'lishi kerak. | Поле :attribute может содержать только буквы, цифры, дефисы и подчёркивания. |
| `validation.alpha_num` | :attribute maydoni faqat harflar va raqamlardan iborat bo'lishi kerak. | Поле :attribute может содержать только буквы и цифры. |
| `validation.any_of` | :attribute maydoni noto'g'ri to'ldirilgan. | Поле :attribute заполнено неверно. |
| `validation.array` | :attribute maydoni massiv bo'lishi kerak. | Поле :attribute должно быть массивом. |
| `validation.array_keys` | :attribute maydonida faqat quyidagi kalitlar bo'lishi mumkin: :values. | Поле :attribute может содержать только следующие ключи: :values. |
| `validation.ascii` | :attribute maydoni faqat bir baytli harflar, raqamlar va belgilardan iborat bo'lishi kerak. | Поле :attribute может содержать только однобайтовые буквы, цифры и символы. |
| `validation.base64` | :attribute maydoni to'g'ri Base64 qatori bo'lishi kerak. | Поле :attribute должно быть корректной строкой в формате Base64. |
| `validation.before` | :attribute maydoni :date dan oldingi sana bo'lishi kerak. | Поле :attribute должно быть датой до :date. |
| `validation.before_or_equal` | :attribute maydoni :date yoki undan oldingi sana bo'lishi kerak. | Поле :attribute должно быть датой не позже :date. |
| `validation.between.array` | :attribute maydonida :min dan :max gacha element bo'lishi kerak. | Поле :attribute должно содержать от :min до :max элементов. |
| `validation.between.file` | :attribute maydonidagi fayl hajmi :min dan :max kilobaytgacha bo'lishi kerak. | Размер файла в поле :attribute должен быть от :min до :max килобайт. |
| `validation.between.numeric` | :attribute maydoni :min va :max oralig'ida bo'lishi kerak. | Поле :attribute должно быть между :min и :max. |
| `validation.between.string` | :attribute maydoni uzunligi :min dan :max belgigacha bo'lishi kerak. | Длина поля :attribute должна быть от :min до :max символов. |
| `validation.boolean` | :attribute maydoni true yoki false bo'lishi kerak. | Поле :attribute должно быть true или false. |
| `validation.can` | :attribute maydonida ruxsat etilmagan qiymat bor. | Поле :attribute содержит недопустимое значение. |
| `validation.confirmed` | :attribute maydoni tasdig'i mos kelmadi. | Подтверждение поля :attribute не совпадает. |
| `validation.contains` | :attribute maydonida majburiy qiymat yo'q. | В поле :attribute отсутствует обязательное значение. |
| `validation.current_password` | Parol noto'g'ri. | Неверный пароль. |
| `validation.date` | :attribute maydoni to'g'ri sana bo'lishi kerak. | Поле :attribute должно быть корректной датой. |
| `validation.date_equals` | :attribute maydoni :date ga teng sana bo'lishi kerak. | Поле :attribute должно быть датой, равной :date. |
| `validation.date_format` | :attribute maydoni :format formatiga mos bo'lishi kerak. | Поле :attribute должно соответствовать формату :format. |
| `validation.decimal` | :attribute maydonida verguldan keyin :decimal ta raqam bo'lishi kerak. | Поле :attribute должно содержать :decimal знаков после запятой. |
| `validation.declined` | :attribute maydoni rad etilishi kerak. | Поле :attribute должно быть отклонено. |
| `validation.declined_if` | :other :value bo'lganda :attribute maydoni rad etilishi kerak. | Поле :attribute должно быть отклонено, когда :other равно :value. |
| `validation.different` | :attribute va :other maydonlari bir-biridan farq qilishi kerak. | Поля :attribute и :other должны различаться. |
| `validation.digits` | :attribute maydoni :digits ta raqamdan iborat bo'lishi kerak. | Поле :attribute должно состоять из :digits цифр. |
| `validation.digits_between` | :attribute maydoni :min dan :max tagacha raqamdan iborat bo'lishi kerak. | Поле :attribute должно состоять из :min–:max цифр. |
| `validation.dimensions` | :attribute maydonidagi rasm o'lchamlari noto'g'ri. | Изображение в поле :attribute имеет недопустимые размеры. |
| `validation.distinct` | :attribute maydonida takrorlanuvchi qiymat bor. | Поле :attribute содержит повторяющееся значение. |
| `validation.doesnt_contain` | :attribute maydoni quyidagilardan birortasini o'z ichiga olmasligi kerak: :values. | Поле :attribute не должно содержать ничего из: :values. |
| `validation.doesnt_end_with` | :attribute maydoni quyidagilardan biri bilan tugamasligi kerak: :values. | Поле :attribute не должно заканчиваться одним из: :values. |
| `validation.doesnt_start_with` | :attribute maydoni quyidagilardan biri bilan boshlanmasligi kerak: :values. | Поле :attribute не должно начинаться с одного из: :values. |
| `validation.email` | :attribute maydoni to'g'ri elektron pochta manzili bo'lishi kerak. | Поле :attribute должно быть корректным адресом электронной почты. |
| `validation.encoding` | :attribute maydoni :encoding kodlashida bo'lishi kerak. | Поле :attribute должно быть в кодировке :encoding. |
| `validation.ends_with` | :attribute maydoni quyidagilardan biri bilan tugashi kerak: :values. | Поле :attribute должно заканчиваться одним из: :values. |
| `validation.enum` | Tanlangan :attribute qiymati yaroqsiz. | Выбрано недопустимое значение :attribute. |
| `validation.exists` | Tanlangan :attribute qiymati yaroqsiz. | Выбрано недопустимое значение :attribute. |
| `validation.extensions` | :attribute maydoni quyidagi kengaytmalardan biriga ega bo'lishi kerak: :values. | Поле :attribute должно иметь одно из расширений: :values. |
| `validation.file` | :attribute maydoni fayl bo'lishi kerak. | Поле :attribute должно быть файлом. |
| `validation.filled` | :attribute maydoni to'ldirilgan bo'lishi kerak. | Поле :attribute должно быть заполнено. |
| `validation.gt.array` | :attribute maydonida :value tadan ko'p element bo'lishi kerak. | Поле :attribute должно содержать больше :value элементов. |
| `validation.gt.file` | :attribute maydonidagi fayl hajmi :value kilobaytdan katta bo'lishi kerak. | Размер файла в поле :attribute должен быть больше :value килобайт. |
| `validation.gt.numeric` | :attribute maydoni :value dan katta bo'lishi kerak. | Поле :attribute должно быть больше :value. |
| `validation.gt.string` | :attribute maydoni uzunligi :value belgidan ko'p bo'lishi kerak. | Длина поля :attribute должна быть больше :value символов. |
| `validation.gte.array` | :attribute maydonida kamida :value ta element bo'lishi kerak. | Поле :attribute должно содержать не меньше :value элементов. |
| `validation.gte.file` | :attribute maydonidagi fayl hajmi kamida :value kilobayt bo'lishi kerak. | Размер файла в поле :attribute должен быть не меньше :value килобайт. |
| `validation.gte.numeric` | :attribute maydoni kamida :value bo'lishi kerak. | Поле :attribute должно быть не меньше :value. |
| `validation.gte.string` | :attribute maydoni uzunligi kamida :value belgi bo'lishi kerak. | Длина поля :attribute должна быть не меньше :value символов. |
| `validation.hex_color` | :attribute maydoni to'g'ri o'n oltilik rang kodi bo'lishi kerak. | Поле :attribute должно быть корректным цветом в шестнадцатеричном формате. |
| `validation.image` | :attribute maydoni rasm bo'lishi kerak. | Поле :attribute должно быть изображением. |
| `validation.in` | Tanlangan :attribute qiymati yaroqsiz. | Выбрано недопустимое значение :attribute. |
| `validation.in_array` | :attribute maydoni :other ichida mavjud bo'lishi kerak. | Значение поля :attribute должно присутствовать в :other. |
| `validation.in_array_keys` | :attribute maydonida quyidagi kalitlardan kamida bittasi bo'lishi kerak: :values. | Поле :attribute должно содержать хотя бы один из ключей: :values. |
| `validation.integer` | :attribute maydoni butun son bo'lishi kerak. | Поле :attribute должно быть целым числом. |
| `validation.ip` | :attribute maydoni to'g'ri IP manzil bo'lishi kerak. | Поле :attribute должно быть корректным IP-адресом. |
| `validation.ipv4` | :attribute maydoni to'g'ri IPv4 manzil bo'lishi kerak. | Поле :attribute должно быть корректным IPv4-адресом. |
| `validation.ipv6` | :attribute maydoni to'g'ri IPv6 manzil bo'lishi kerak. | Поле :attribute должно быть корректным IPv6-адресом. |
| `validation.json` | :attribute maydoni to'g'ri JSON satr bo'lishi kerak. | Поле :attribute должно быть корректной JSON-строкой. |
| `validation.list` | :attribute maydoni ro'yxat bo'lishi kerak. | Поле :attribute должно быть списком. |
| `validation.lowercase` | :attribute maydoni kichik harflarda bo'lishi kerak. | Поле :attribute должно быть в нижнем регистре. |
| `validation.lt.array` | :attribute maydonida :value tadan kam element bo'lishi kerak. | Поле :attribute должно содержать меньше :value элементов. |
| `validation.lt.file` | :attribute maydonidagi fayl hajmi :value kilobaytdan kichik bo'lishi kerak. | Размер файла в поле :attribute должен быть меньше :value килобайт. |
| `validation.lt.numeric` | :attribute maydoni :value dan kichik bo'lishi kerak. | Поле :attribute должно быть меньше :value. |
| `validation.lt.string` | :attribute maydoni uzunligi :value belgidan kam bo'lishi kerak. | Длина поля :attribute должна быть меньше :value символов. |
| `validation.lte.array` | :attribute maydonida :value tadan ko'p element bo'lmasligi kerak. | Поле :attribute должно содержать не больше :value элементов. |
| `validation.lte.file` | :attribute maydonidagi fayl hajmi :value kilobaytdan oshmasligi kerak. | Размер файла в поле :attribute должен быть не больше :value килобайт. |
| `validation.lte.numeric` | :attribute maydoni :value dan oshmasligi kerak. | Поле :attribute должно быть не больше :value. |
| `validation.lte.string` | :attribute maydoni uzunligi :value belgidan oshmasligi kerak. | Длина поля :attribute должна быть не больше :value символов. |
| `validation.mac_address` | :attribute maydoni to'g'ri MAC manzil bo'lishi kerak. | Поле :attribute должно быть корректным MAC-адресом. |
| `validation.max.array` | :attribute maydonida :max tadan ko'p element bo'lmasligi kerak. | Поле :attribute должно содержать не больше :max элементов. |
| `validation.max.file` | :attribute maydonidagi fayl hajmi :max kilobaytdan oshmasligi kerak. | Размер файла в поле :attribute должен быть не больше :max килобайт. |
| `validation.max.numeric` | :attribute maydoni :max dan oshmasligi kerak. | Поле :attribute должно быть не больше :max. |
| `validation.max.string` | :attribute maydoni uzunligi :max belgidan oshmasligi kerak. | Длина поля :attribute должна быть не больше :max символов. |
| `validation.max_digits` | :attribute maydonida :max tadan ko'p raqam bo'lmasligi kerak. | Поле :attribute должно содержать не больше :max цифр. |
| `validation.mimes` | :attribute maydoni quyidagi turdagi fayl bo'lishi kerak: :values. | Поле :attribute должно быть файлом одного из типов: :values. |
| `validation.mimetypes` | :attribute maydoni quyidagi turdagi fayl bo'lishi kerak: :values. | Поле :attribute должно быть файлом одного из типов: :values. |
| `validation.min.array` | :attribute maydonida kamida :min ta element bo'lishi kerak. | Поле :attribute должно содержать не меньше :min элементов. |
| `validation.min.file` | :attribute maydonidagi fayl hajmi kamida :min kilobayt bo'lishi kerak. | Размер файла в поле :attribute должен быть не меньше :min килобайт. |
| `validation.min.numeric` | :attribute maydoni kamida :min bo'lishi kerak. | Поле :attribute должно быть не меньше :min. |
| `validation.min.string` | :attribute maydoni uzunligi kamida :min belgi bo'lishi kerak. | Длина поля :attribute должна быть не меньше :min символов. |
| `validation.min_digits` | :attribute maydonida kamida :min ta raqam bo'lishi kerak. | Поле :attribute должно содержать не меньше :min цифр. |
| `validation.missing` | :attribute maydoni bo'lmasligi kerak. | Поле :attribute должно отсутствовать. |
| `validation.missing_if` | :other :value bo'lganda :attribute maydoni bo'lmasligi kerak. | Поле :attribute должно отсутствовать, когда :other равно :value. |
| `validation.missing_unless` | :other :value bo'lmasa, :attribute maydoni bo'lmasligi kerak. | Поле :attribute должно отсутствовать, если :other не равно :value. |
| `validation.missing_with` | :values ko'rsatilganda :attribute maydoni bo'lmasligi kerak. | Поле :attribute должно отсутствовать, когда указано :values. |
| `validation.missing_with_all` | :values ko'rsatilganda :attribute maydoni bo'lmasligi kerak. | Поле :attribute должно отсутствовать, когда указаны :values. |
| `validation.multiple_of` | :attribute maydoni :value ga karrali bo'lishi kerak. | Значение поля :attribute должно быть кратно :value. |
| `validation.not_in` | Tanlangan :attribute qiymati yaroqsiz. | Выбрано недопустимое значение :attribute. |
| `validation.not_regex` | :attribute maydoni formati noto'g'ri. | Поле :attribute имеет неверный формат. |
| `validation.numeric` | :attribute maydoni son bo'lishi kerak. | Поле :attribute должно быть числом. |
| `validation.password.letters` | :attribute maydonida kamida bitta harf bo'lishi kerak. | Поле :attribute должно содержать хотя бы одну букву. |
| `validation.password.mixed` | :attribute maydonida kamida bitta bosh va bitta kichik harf bo'lishi kerak. | Поле :attribute должно содержать хотя бы одну заглавную и одну строчную букву. |
| `validation.password.numbers` | :attribute maydonida kamida bitta raqam bo'lishi kerak. | Поле :attribute должно содержать хотя бы одну цифру. |
| `validation.password.symbols` | :attribute maydonida kamida bitta belgi bo'lishi kerak. | Поле :attribute должно содержать хотя бы один символ. |
| `validation.password.uncompromised` | Kiritilgan :attribute ma'lumotlar sizib chiqishida topilgan. Boshqasini tanlang. | Указанное значение :attribute обнаружено в утечке данных. Выберите другое. |
| `validation.present` | :attribute maydoni mavjud bo'lishi kerak. | Поле :attribute должно присутствовать. |
| `validation.present_if` | :other :value bo'lganda :attribute maydoni mavjud bo'lishi kerak. | Поле :attribute должно присутствовать, когда :other равно :value. |
| `validation.present_unless` | :other :value bo'lmasa, :attribute maydoni mavjud bo'lishi kerak. | Поле :attribute должно присутствовать, если :other не равно :value. |
| `validation.present_with` | :values ko'rsatilganda :attribute maydoni mavjud bo'lishi kerak. | Поле :attribute должно присутствовать, когда указано :values. |
| `validation.present_with_all` | :values ko'rsatilganda :attribute maydoni mavjud bo'lishi kerak. | Поле :attribute должно присутствовать, когда указаны :values. |
| `validation.prohibited` | :attribute maydoniga ruxsat berilmagan. | Поле :attribute запрещено. |
| `validation.prohibited_if` | :other :value bo'lganda :attribute maydoniga ruxsat berilmagan. | Поле :attribute запрещено, когда :other равно :value. |
| `validation.prohibited_if_accepted` | :other qabul qilinganda :attribute maydoniga ruxsat berilmagan. | Поле :attribute запрещено, когда :other принято. |
| `validation.prohibited_if_declined` | :other rad etilganda :attribute maydoniga ruxsat berilmagan. | Поле :attribute запрещено, когда :other отклонено. |
| `validation.prohibited_unless` | :other :values ichida bo'lmasa, :attribute maydoniga ruxsat berilmagan. | Поле :attribute запрещено, если :other не входит в :values. |
| `validation.prohibits` | :attribute maydoni :other ning mavjud bo'lishiga yo'l qo'ymaydi. | Поле :attribute не допускает одновременного указания :other. |
| `validation.regex` | :attribute maydoni formati noto'g'ri. | Поле :attribute имеет неверный формат. |
| `validation.required` | :attribute maydoni to'ldirilishi shart. | Поле :attribute обязательно для заполнения. |
| `validation.required_array_keys` | :attribute maydonida quyidagilar uchun yozuvlar bo'lishi kerak: :values. | Поле :attribute должно содержать записи для: :values. |
| `validation.required_if` | :other :value bo'lganda :attribute maydoni to'ldirilishi shart. | Поле :attribute обязательно, когда :other равно :value. |
| `validation.required_if_accepted` | :other qabul qilinganda :attribute maydoni to'ldirilishi shart. | Поле :attribute обязательно, когда :other принято. |
| `validation.required_if_declined` | :other rad etilganda :attribute maydoni to'ldirilishi shart. | Поле :attribute обязательно, когда :other отклонено. |
| `validation.required_unless` | :other :values ichida bo'lmasa, :attribute maydoni to'ldirilishi shart. | Поле :attribute обязательно, если :other не входит в :values. |
| `validation.required_with` | :values ko'rsatilganda :attribute maydoni to'ldirilishi shart. | Поле :attribute обязательно, когда указано :values. |
| `validation.required_with_all` | :values ko'rsatilganda :attribute maydoni to'ldirilishi shart. | Поле :attribute обязательно, когда указаны :values. |
| `validation.required_without` | :values ko'rsatilmaganda :attribute maydoni to'ldirilishi shart. | Поле :attribute обязательно, когда не указано :values. |
| `validation.required_without_all` | :values dan birortasi ham ko'rsatilmaganda :attribute maydoni to'ldirilishi shart. | Поле :attribute обязательно, когда не указано ни одно из :values. |
| `validation.same` | :attribute maydoni :other bilan bir xil bo'lishi kerak. | Значение поля :attribute должно совпадать с :other. |
| `validation.size.array` | :attribute maydonida :size ta element bo'lishi kerak. | Поле :attribute должно содержать :size элементов. |
| `validation.size.file` | :attribute maydonidagi fayl hajmi :size kilobayt bo'lishi kerak. | Размер файла в поле :attribute должен быть равен :size килобайт. |
| `validation.size.numeric` | :attribute maydoni :size ga teng bo'lishi kerak. | Поле :attribute должно быть равно :size. |
| `validation.size.string` | :attribute maydoni uzunligi :size belgi bo'lishi kerak. | Длина поля :attribute должна быть равна :size символам. |
| `validation.starts_with` | :attribute maydoni quyidagilardan biri bilan boshlanishi kerak: :values. | Поле :attribute должно начинаться с одного из: :values. |
| `validation.string` | :attribute maydoni matn bo'lishi kerak. | Поле :attribute должно быть строкой. |
| `validation.timezone` | :attribute maydoni to'g'ri vaqt mintaqasi bo'lishi kerak. | Поле :attribute должно быть корректным часовым поясом. |
| `validation.unique` | Bunday :attribute allaqachon band. | Такое значение поля :attribute уже занято. |
| `validation.uploaded` | :attribute yuklanmadi. | Не удалось загрузить поле :attribute. |
| `validation.uppercase` | :attribute maydoni bosh harflarda bo'lishi kerak. | Поле :attribute должно быть в верхнем регистре. |
| `validation.url` | :attribute maydoni to'g'ri URL manzil bo'lishi kerak. | Поле :attribute должно быть корректным URL-адресом. |
| `validation.ulid` | :attribute maydoni to'g'ri ULID bo'lishi kerak. | Поле :attribute должно быть корректным ULID. |
| `validation.uuid` | :attribute maydoni to'g'ri UUID bo'lishi kerak. | Поле :attribute должно быть корректным UUID. |
| `validation.attributes.init_data` | initData | initData |
| `validation.attributes.interface_locale` | interfeys tili | язык интерфейса |
| `validation.attributes.timezone` | vaqt mintaqasi | часовой пояс |
| `validation.attributes.reminder_time` | eslatma vaqti | время напоминания |
| `validation.attributes.daily_goal` | kunlik maqsad | дневная цель |
| `validation.attributes.goal` | o'qish maqsadi | цель обучения |
| `validation.attributes.level` | daraja | уровень |
| `validation.attributes.code` | kod | код |
| `validation.attributes.mode` | rejim | режим |
| `validation.attributes.word_id` | so'z | слово |
| `validation.attributes.quality` | baho | оценка |
| `validation.attributes.time_spent_ms` | sarflangan vaqt | затраченное время |
| `validation.attributes.title` | nomi | название |
| `validation.attributes.text` | matn | текст |
| `validation.attributes.format` | format | формат |

Проверить в первую очередь: «maydoni» как «поле»; «:attribute ... bo'lishi kerak» (должно быть); «to'ldirilishi shart» (обязательно для заполнения); «kamida / oshmasligi kerak» (не меньше / не больше); названия полей API в `validation.attributes.*` (interfeys tili, vaqt mintaqasi, eslatma vaqti, kunlik maqsad, o'qish maqsadi, daraja, kod, rejim, so'z, baho, sarflangan vaqt).

## Фаза 2 · задача 2D.1 (свои колоды) — на проверку носителю

> Экраны «Мои колоды» / редактор колоды в TWA. Термин: колода = «to'plam» (по смыслу «набор слов»); если у носителя есть
> более привычное слово для набора карточек — заменить во всех строках `decks.*`. Проверить порядок слов в `decks.report`
> и `decks.rejected` («{line}-qator»), а также тексты отказов по лимитам тарифа (`error.code.deck_*`, `paywall.lead_decks`).

| Ключ | uz | ru |
|---|---|---|
| `decks.title` | Mening to'plamlarim | Мои колоды |
| `decks.intro` | O'z to'plamingizni yarating va so'zlarni ro'yxat yoki CSV orqali qo'shing. To'plamni faqat siz ko'rasiz. | Создайте свою колоду и добавьте слова списком или из CSV. Колоду видите только вы. |
| `decks.empty` | Sizda hali to'plamlar yo'q. | У вас пока нет колод. |
| `decks.limit` | To'plamlar: {max} tadan {used} tasi · to'plamda {words} tagacha so'z | Колод: {used} из {max} · до {words} слов в колоде |
| `decks.new.placeholder` | To'plam nomi | Название колоды |
| `decks.new.submit` | Yaratish | Создать |
| `decks.edit.back` | To'plamlarga | К колодам |
| `decks.edit.rename` | Nomi | Название |
| `decks.edit.save` | Saqlash | Сохранить |
| `decks.edit.no_words` | To'plamda hali so'zlar yo'q. | В колоде пока нет слов. |
| `decks.edit.remove_word` | So'zni olib tashlash: {word} | Убрать слово: {word} |
| `decks.edit.import` | So'zlar qo'shish | Добавить слова |
| `decks.edit.format.list` | Ro'yxat | Списком |
| `decks.edit.format.csv` | CSV | CSV |
| `decks.edit.hint.list` | Har qatorda bitta so'z: so'z — tarjima (yoki so'z;tarjima). | По слову в строке: слово — перевод (или слово;перевод). |
| `decks.edit.hint.csv` | Ustunlar: word,translation_ru,translation_uz,example. | Колонки: word,translation_ru,translation_uz,example. |
| `decks.edit.text.placeholder` | apple — olma | apple — яблоко |
| `decks.edit.add` | Qo'shish | Добавить |
| `decks.edit.delete` | To'plamni o'chirish | Удалить колоду |
| `decks.edit.delete.confirm` | {title} to'plami o'chirilsinmi? So'zlar arxivga o'tadi, natijangiz saqlanadi. | Удалить колоду «{title}»? Слова уйдут в архив, ваш прогресс сохранится. |
| `decks.edit.delete.yes` | Ha, o'chirish | Да, удалить |
| `decks.edit.delete.no` | Bekor qilish | Отмена |
| `decks.report` | Qo'shildi: {added} · qaytdi: {reactivated} · allaqachon bor: {duplicates} · o'tkazib yuborilgan qatorlar: {rejected} | Добавлено: {added} · вернулось: {reactivated} · уже были: {duplicates} · пропущено строк: {rejected} |
| `decks.rejected` | {line}-qator: {reason} | Строка {line}: {reason} |
| `decks.reason.empty_translation` | tarjima yo'q | нет перевода |
| `decks.reason.junk` | so'zga o'xshamaydi | не похоже на слово |
| `decks.reason.too_long` | juda uzun | слишком длинно |
| `decks.reason.duplicate` | takror | повтор |
| `decks.reason.over_limit` | qatorlar limitidan ortiq | сверх лимита строк |
| `decks.error.too_large` | Matn juda katta: 256 KB dan oshmasligi kerak. | Текст слишком большой: не больше 256 КБ. |
| `paywall.lead_decks` | Free tarifida to'plamlar limiti: {words}li {decks}. Pro'da 2000 tadan so'zli 20 tagacha to'plam. | Лимит колод тарифа Free: {decks} {words}. В Pro — до 20 колод по 2000 слов. |
| `error.closed.decks` | To'plam endi mavjud emas. | Колода больше недоступна. |
| `error.forbidden.decks` | Sizda to'plamlarga kirish huquqi yo'q. | У вас нет доступа к колодам. |
| `error.code.deck_not_found` | To'plam topilmadi. | Колода не найдена. |
| `error.code.deck_word_not_found` | To'plamda bunday so'z yo'q. | Такого слова в колоде нет. |
| `error.code.deck_limit_reached` | Tarifingizdagi to'plamlar limitiga yetdingiz. | Достигнут лимит колод вашего тарифа. |
| `error.code.deck_words_limit_reached` | Tarifingizdagi to'plamdagi so'zlar limitiga yetdingiz. Hech narsa qo'shilmadi. | Достигнут лимит слов в колоде вашего тарифа. Ничего не добавлено. |
| `error.code.deck_import_empty` | Matnda mos keladigan birorta qator topilmadi. | В тексте не нашлось ни одной подходящей строки. |
| `error.code.deck_title_invalid` | To'plam nomida harflar bo'lishi kerak. | Название колоды должно содержать буквы. |

## Фаза 2 · задача 2A.3 (оплата Telegram Stars: инвойс, отказ при оплате, подтверждение, возврат) — на проверку носителю

> Проверить: «hisob» (счёт/инвойс), «obuna» (подписка), «avtoyangilash», «qaytarish» (возврат); Telegram ограничивает `invoice.title`/`invoice.label` 32 символами, `invoice.description_*` — 255; `:period` подставляется как «1 oy» / «1 yil», `:date` — «дд.мм.гггг», `:amount` — «150 ⭐».

### Бот (`lang/uz/billing.php`, ключи `billing.stars.*`)

| Ключ | uz | ru |
|---|---|---|
| `billing.stars.invoice.title` | Muhrla Pro — :period | Muhrla Pro — :period |
| `billing.stars.invoice.label` | Muhrla Pro, :period | Muhrla Pro, :period |
| `billing.stars.invoice.description_month` | Muhrla Pro obunasi: yangi so'zlar cheklovsiz, so'zni yozish va misoldagi bo'sh joy mashqlari, 20 tagacha to'plam (2000 tadan so'z), seriyani muzlatish, IELTS va SAT testlari. Har 30 kunda avtomatik yangilanadi; /pro buyrug'i orqali o'chirish mumkin. | Подписка Muhrla Pro: новые слова без лимита, упражнения «Написание слова» и «Пропуск в примере», свои колоды до 20 по 2000 слов, заморозки серии, пробные тесты IELTS и SAT. Продлевается автоматически каждые 30 дней; отключить можно командой /pro. |
| `billing.stars.invoice.description_year` | Muhrla Pro 1 yilga (365 kun): yangi so'zlar cheklovsiz, so'zni yozish va misoldagi bo'sh joy mashqlari, 20 tagacha to'plam (2000 tadan so'z), seriyani muzlatish, IELTS va SAT testlari. Bir martalik to'lov, avtoyangilashsiz. | Muhrla Pro на 1 год (365 дней): новые слова без лимита, упражнения «Написание слова» и «Пропуск в примере», свои колоды до 20 по 2000 слов, заморозки серии, пробные тесты IELTS и SAT. Разовая оплата без автопродления. |
| `billing.stars.invoice.description_quarter` | Muhrla Pro 3 oyga (90 kun): yangi so'zlar cheklovsiz. Yozish, gap to'ldirish, 20 tagacha to'plam (har biriga 2000 so'zgacha), zaxira kunlar, IELTS va SAT sinov imtihonlari. Bir martalik to'lov. Obuna avtomatik uzaymaydi. | Muhrla Pro на 3 месяца (90 дней): новые слова без лимита, упражнения «Написание слова» и «Пропуск в примере», свои колоды до 20 по 2000 слов, заморозки серии, пробные тесты IELTS и SAT. Разовая оплата без автопродления. |
| `billing.stars.precheckout.order_not_found` | Hisob topilmadi. /pro ni oching va yangisini yarating. | Счёт не найден. Откройте /pro и создайте новый. |
| `billing.stars.precheckout.foreign` | Bu hisob boshqa foydalanuvchiga yozilgan. /pro ni oching va o'zingiznikini yarating. | Этот счёт выставлен другому пользователю. Откройте /pro и создайте свой. |
| `billing.stars.precheckout.blocked` | Akkauntga kirish cheklangan. Qo'llab-quvvatlash xizmatiga murojaat qiling: /paysupport. | Доступ к аккаунту ограничен. Обратитесь в поддержку: /paysupport. |
| `billing.stars.precheckout.order_closed` | Bu hisob allaqachon to'langan yoki yopilgan. /pro ni oching. | Этот счёт уже оплачен или закрыт. Откройте /pro. |
| `billing.stars.precheckout.order_expired` | Hisob muddati tugagan. /pro ni oching va yangisini yarating. | Срок счёта истёк. Откройте /pro и создайте новый. |
| `billing.stars.precheckout.amount_mismatch` | Hisob summasi buyurtma bilan mos kelmaydi. /pro ni oching va yangisini yarating. | Сумма счёта не совпадает с заказом. Откройте /pro и создайте новый. |
| `billing.stars.precheckout.provider_disabled` | Telegram Stars orqali to'lov hozir mavjud emas. /pro da boshqa usulni tanlang. | Оплата Telegram Stars сейчас недоступна. Выберите другой способ в /pro. |
| `billing.stars.precheckout.already_subscribed` | Sizda Telegram Stars avtoyangilash allaqachon yoqilgan — ikkinchi hisob kerak emas. /pro ni oching: u yerda uni o'chirish mumkin. | У вас уже включено автопродление Telegram Stars — второй счёт не нужен. Откройте /pro: там его можно отключить. |
| `billing.stars.precheckout.unavailable` | Xizmat vaqtincha ishlamayapti. Bir daqiqadan keyin urinib ko'ring. | Сервис временно недоступен. Попробуйте через минуту. |
| `billing.stars.paid` | To'lov qabul qilindi! Muhrla Pro :date gacha faol. | Оплата получена! Muhrla Pro активен до :date. |
| `billing.stars.renewed` | Obuna yangilandi: Muhrla Pro :date gacha faol. | Подписка продлена: Muhrla Pro активен до :date. |
| `billing.stars.paid_forever` | To'lov qabul qilindi! Sizda Muhrla Pro muddatsiz. | Оплата получена! У вас Muhrla Pro без ограничения по сроку. |
| `billing.stars.paid_unresolved` | To'lov qabul qilindi, lekin uni avtomatik hisobga olib bo'lmadi. Biz aniqlab, Pro ni yoqamiz yoki Stars ni qaytaramiz. Tezlashtirish uchun qo'llab-quvvatlash xizmatiga yozing: /paysupport. | Оплата получена, но автоматически зачесть её не удалось. Мы разберёмся и включим Pro или вернём Stars. Чтобы ускорить — напишите в поддержку: /paysupport. |
| `billing.stars.refunded` | :amount qaytarildi. Agar bu to'lov bilan joriy Pro davri to'langan bo'lsa, u yakunlandi. | Возврат :amount выполнен. Если этим платежом был оплачен текущий период Pro, он завершён. |
| `billing.renewal.dm` | {1} Muhrla Pro ertaga tugaydi (:date).\|[2,*] Muhrla Pro :count kundan keyin tugaydi (:date). | {1} Muhrla Pro заканчивается завтра (:date).\|[2,*] Muhrla Pro заканчивается через :count дн. (:date). |
| `billing.renewal.org_dm` | {1} «:organization» markazining obunasi ertaga tugaydi (:date).\|[2,*] «:organization» markazining obunasi :count kundan keyin tugaydi (:date). | {1} Подписка центра «:organization» заканчивается завтра (:date).\|[2,*] Подписка центра «:organization» заканчивается через :count дн. (:date). |
| `billing.renewal.hint` | Yangi so'zlar kunlik limit bilan cheklanib qolmasligi uchun oldindan yangilang. | Продлите заранее, чтобы новые слова не ограничивались дневным лимитом. |
| `billing.renewal.hint_canceled` | Avtoyangilash o'chirilgan, shuning uchun Pro o'zi yangilanmaydi. Cheklovsiz imkoniyatni yo'qotmaslik uchun oldindan yangilang. | Автопродление отключено, поэтому Pro не продлится само. Продлите заранее, чтобы не потерять безлимит. |
| `billing.renewal.trial_dm` (2C.9, черновик) | {1} Sinov Muhrla Pro ertaga tugaydi (:date).\|[2,*] Sinov Muhrla Pro :count kundan keyin tugaydi (:date). | {1} Пробный Muhrla Pro заканчивается завтра (:date).\|[2,*] Пробный Muhrla Pro заканчивается через :count дн. (:date). |
| `billing.renewal.hint_trial` (2C.9, черновик) | Yangi so'zlar kunlik limit bilan cheklanib qolmasligi uchun Pro'ni rasmiylashtiring. | Оформите Pro, чтобы новые слова не ограничивались дневным лимитом. |
| `billing.renewal.org_hint` | Obuna tugagach, markaz ishtirokchilarida yana Free tarifi bo'ladi. | После окончания у участников центра снова будет тариф Free. |
| `billing.renewal.button` | Pro'ni uzaytirish | Продлить Pro |
| `billing.renewal.mail.subject` | {1} «:organization» markazining obunasi ertaga tugaydi\|[2,*] «:organization» markazining obunasi :count kundan keyin tugaydi | {1} Подписка центра «:organization» заканчивается завтра\|[2,*] Подписка центра «:organization» заканчивается через :count дн. |
| `billing.renewal.mail.greeting` | Assalomu alaykum! | Здравствуйте! |
| `billing.renewal.mail.body` | {1} «:organization» markazining Muhrla Pro obunasi ertaga tugaydi (:date).\|[2,*] «:organization» markazining Muhrla Pro obunasi :count kundan keyin tugaydi (:date). | {1} Подписка Muhrla Pro центра «:organization» заканчивается завтра (:date).\|[2,*] Подписка Muhrla Pro центра «:organization» заканчивается через :count дн. (:date). |
| `billing.renewal.mail.keep` | Markaz o'quvchilari Pro ni yo'qotmasligi uchun obunani oldindan yangilang. Tugagach, ularda yana Free tarifi bo'ladi. | Чтобы ученики центра не потеряли Pro, продлите подписку заранее. После окончания у них снова будет тариф Free. |
| `billing.renewal.mail.action` | Markaz kabinetini ochish | Открыть кабинет центра |
| `billing.renewal.mail.contact` | To'lov bo'yicha savollar: :contact | Вопросы по оплате: :contact |

`billing.renewal.*` (2A.6): напоминания о продлении — ЛС ученику, ЛС и письмо владельцам центра. Строки с `{1} …\|[2,*] …` — две формы: «завтра» (1 день) и «через :count дней» (в ru «дн.» без склонения). Проверить: «obunasi … tugaydi» (подписка … заканчивается), «Pro'ni uzaytirish» (продлить Pro — как на кнопке в TWA), «Markaz kabinetini ochish» (открыть кабинет центра), «Assalomu alaykum!» в письме.

### Payme и страница возврата `/billing/return` (`lang/uz/billing.php`, ключи `billing.payme.*`, `billing.return.*`, задача 2A.4)

| Ключ | uz | ru |
|---|---|---|
| `billing.payme.receipt_item` | Muhrla Pro — :period | Muhrla Pro — :period |
| `billing.return.title` | To'lov holati | Статус оплаты |
| `billing.return.open_bot` | Muhrla'ga qaytish | Вернуться в Muhrla |
| `billing.return.note` | Bu sahifani yopish mumkin: to'lov holati botda va ilovada ko'rinadi. | Эту страницу можно закрыть: статус оплаты виден в боте и в приложении. |
| `billing.return.support` | To'lov bo'yicha savollar: | Вопросы по оплате: |

### Отчёт по выручке в админ-панели (`lang/uz/billing.php`, ключи `billing.report.*`)

| Ключ | uz | ru |
|---|---|---|
| `billing.report.heading` | So'nggi 30 kun tushumi | Выручка за 30 дней |
| `billing.report.net_cash` | Pul harakatining sof natijasi :currency | Чистое движение денег :currency |
| `billing.report.description` | To'lovlar: :charges, brutto :gross · qaytarishlar (qaytarilgan sana bo'yicha): :refund_count, :refunds · kogorta netto (davr to'lovlari ulardan qaytarilganini ayirib): :cohort | Платежи: :charges, брутто :gross · возвраты (по дате возврата): :refund_count, :refunds · когортный нетто (платежи периода за вычетом их возвратов): :cohort |
| `billing.return.paid.heading` | To'lov qabul qilindi | Оплата получена |
| `billing.return.paid.text` | Muhrla Pro yoqildi. Botga qayting yoki ilovani oching — kirish allaqachon ishlaydi. | Muhrla Pro активирован. Вернитесь в бот или откройте приложение — доступ уже работает. |
| `billing.return.pending.heading` | To'lov tasdiqlanishini kutmoqdamiz | Ждём подтверждение оплаты |
| `billing.return.pending.text` | To'lov qayta ishlanmoqda. Odatda bu bir daqiqadan kam vaqt oladi; Payme to'lovni tasdiqlashi bilan Pro avtomatik yoqiladi. | Платёж обрабатывается. Обычно это занимает меньше минуты; Pro включится автоматически, как только Payme подтвердит оплату. |
| `billing.return.expired.heading` | Hisob muddati o'tdi | Срок счёта истёк |
| `billing.return.expired.text` | Bu hisob endi amal qilmaydi. Botda /pro buyrug'ini oching va yangisini yarating — muddati o'tgan hisob bo'yicha pul yechilmaydi. | Этот счёт больше не действует. Откройте /pro в боте и создайте новый — деньги по истёкшему счёту не списываются. |
| `billing.return.canceled.heading` | Hisob bekor qilindi | Счёт отменён |
| `billing.return.canceled.text` | Bu hisob bekor qilingan. Kerak bo'lsa, botda /pro buyrug'i bilan yangisini yarating. | Этот счёт отменён. Если нужно, создайте новый командой /pro в боте. |
| `billing.return.unknown.heading` | To'lov holati noma'lum | Статус оплаты неизвестен |
| `billing.return.unknown.text` | Bunday hisobni topa olmadik. Holatni botda /pro buyrug'i bilan tekshiring yoki qo'llab-quvvatlash xizmatiga yozing. | Мы не нашли такой счёт. Проверьте статус в боте командой /pro или напишите в поддержку. |

## Фаза 2 · задача 2A.2 (оплата: бот `/pro`, `/paysupport`, TWA paywall и «Подписка») — на проверку носителю

> Проверить: «obuna» / «avtoyangilash» (автопродление), «to'lash» (оплата), «hisob» (счёт), «chegirma» (скидка), «oferta», «pulni qaytarish» (возврат); суммы подставляются как «150 ⭐» и «29 000 so'm».

### Бот (`lang/uz/billing.php`, `lang/uz/bot.php`)

| Ключ | uz | ru |
|---|---|---|
| `bot.help.private` (добавлены строки `/pro`, `/paysupport`) | Pro uchun promokod: /promo KOD<br>Pro'ni rasmiylashtirish va avtoyangilash: /pro<br>To'lov bo'yicha savollar: /paysupport | Промокод на Pro: /promo КОД<br>Оформить Pro и автопродление: /pro<br>Вопросы по оплате: /paysupport |
| `billing.pro.blocked` | Akkauntga kirish cheklangan. Qo'llab-quvvatlash xizmatiga murojaat qiling. | Доступ к аккаунту ограничен. Обратитесь в поддержку. |
| `billing.pro.rate_limited` | Juda ko'p urinish. Bir daqiqa kutib, qayta urinib ko'ring. | Слишком много попыток. Подождите минуту и повторите. |
| `billing.pro.status_free` | Hozir sizda Free tarif: kuniga :count ta yangi so'z, takrorlash cheklovsiz. | Сейчас у вас тариф Free: :count новых слов в день, повторения без лимита. |
| `billing.pro.status_free_generic` | Hozir sizda Free tarif: yangi so'zlar kunlik limit bilan cheklangan, takrorlash cheklovsiz. | Сейчас у вас тариф Free: новые слова ограничены дневным лимитом, повторения без лимита. |
| `billing.pro.status_pro_until` | Sizda Muhrla Pro :date gacha. | У вас Muhrla Pro до :date. |
| `billing.pro.status_pro_forever` | Sizda Muhrla Pro muddatsiz. | У вас Muhrla Pro без ограничения по сроку. |
| `billing.pro.renewal_auto` | Avtoyangilash yoqilgan: keyingi davr uchun to'lovni Telegram o'zi yechib oladi. | Автопродление включено: следующий период Telegram спишет сам. |
| `billing.pro.renewal_canceled` | Avtoyangilash o'chirilgan — Pro to'langan davr oxirigacha amal qiladi. | Автопродление отключено — Pro действует до конца оплаченного периода. |
| `billing.pro.soon` | Muhrla Pro tez orada ochiladi. Promokodingiz bormi? /promo KOD yuboring. | Muhrla Pro скоро откроется. Есть промокод? Отправьте /promo КОД. |
| `billing.pro.contact` | Markazda o'qiysizmi? Markaz administratoridan Muhrla Pro'ni ulashni so'rang: :contact | Учитесь в центре? Попросите администратора центра подключить Muhrla Pro: :contact |
| `billing.pro.choose` | Muddat va to'lov usulini tanlang: | Выберите срок и способ оплаты: |
| `billing.pro.price_line` | :period — :prices | :period — :prices |
| `billing.pro.offer` | Birinchi to'lovga :pct% chegirma :date gacha amal qiladi. | Скидка :pct% на первый платёж действует до :date. |
| `billing.pro.buy_button` | :provider · :period · :price | :provider · :period · :price |
| `billing.pro.cancel_button` | Avtoyangilashni o'chirish | Отключить автопродление |
| `billing.pro.resume_button` | Avtoyangilashni yoqish | Включить автопродление |
| `billing.pro.checkout_ready` | Hisob yaratildi: :period, :price.<br>Quyidagi tugma orqali to'lang — tasdiq kelishi bilan Pro o'zi yoqiladi. | Счёт создан: :period, :price.<br>Оплатите по кнопке ниже — Pro включится сам, как только придёт подтверждение. |
| `billing.pro.pay_button` | To'lash | Оплатить |
| `billing.pro.canceled` | Avtoyangilash o'chirildi. Pro :date gacha amal qiladi. | Автопродление отключено. Pro действует до :date. |
| `billing.pro.resumed` | Avtoyangilash qayta yoqildi. | Автопродление снова включено. |
| `billing.pro.errors.price_not_configured` | Bu to'lov varianti hozircha mavjud emas. | Этот вариант оплаты пока недоступен. |
| `billing.pro.errors.provider_disabled` | Bu to'lov usuli hozir mavjud emas. Boshqasini tanlang. | Этот способ оплаты сейчас недоступен. Выберите другой. |
| `billing.pro.errors.provider_not_supported` | Bu to'lov usuli siz uchun mavjud emas. | Этот способ оплаты вам недоступен. |
| `billing.pro.errors.checkout_conflict` | Sizda Telegram Stars avtoyangilash yoqilgan. Yangi to'lovdan oldin uni /pro orqali o'chiring. | У вас включено автопродление Telegram Stars. Отключите его в /pro, прежде чем оформлять новую оплату. |
| `billing.pro.errors.already_perpetual` | Sizda Muhrla Pro muddatsiz faol — hech narsa to'lash shart emas. | У вас уже есть Muhrla Pro без ограничения по сроку — оплачивать ничего не нужно. |
| `billing.pro.errors.subscribe_too_early` | Pro allaqachon uzoq muddatga to'langan. Stars obunasini oxirgi kunlarda rasmiylashtirish mumkin; hozircha bir yillik bir martalik to'lovni tanlang. | Pro уже оплачен на длительный срок. Подписку Stars можно оформить ближе к окончанию — в последние дни; пока выберите разовую оплату на год. |
| `billing.pro.errors.too_many_pending` | Sizda to'lanmagan hisoblar bor. Ulardan birini to'lang yoki kuting — ular o'zi yopiladi. | У вас уже есть неоплаченные счета. Оплатите один из них или подождите — они закроются сами. |
| `billing.pro.errors.offer_not_applicable` | Chegirma bu xaridga qo'llanilmaydi. | Скидка к этой покупке не применяется. |
| `billing.pro.errors.offer_busy` | Chegirmali oldingi to'lov hali qayta ishlanmoqda — bir daqiqadan so'ng urinib ko'ring. | Предыдущая оплата со скидкой ещё обрабатывается — попробуйте через минуту. |
| `billing.pro.errors.invalid_period` | Bunday to'lov varianti yo'q. | Такого варианта оплаты нет. |
| `billing.pro.errors.invalid_tier` | Bunday to'lov varianti yo'q. | Такого варианта оплаты нет. |
| `billing.pro.errors.not_cancelable` | Hozir o'chiriladigan avtoyangilash yo'q. | Автопродление сейчас нечего отключать. |
| `billing.pro.errors.not_resumable` | Avtoyangilashni hozir yoqib bo'lmaydi: u allaqachon yoqilgan yoki to'langan davr tugagan. | Автопродление сейчас нельзя включить: оно уже включено или оплаченный период закончился. |
| `billing.pro.errors.provider_capability` | Bu amal sizning to'lov usulingiz uchun mavjud emas. | Это действие недоступно для вашего способа оплаты. |
| `billing.pro.errors.provider_not_registered` | Bu amal sizning to'lov usulingiz uchun mavjud emas. | Это действие недоступно для вашего способа оплаты. |
| `billing.pro.errors.provider_unavailable` | To'lov xizmati javob bermayapti. Bir necha daqiqadan keyin urinib ko'ring. | Платёжный сервис не отвечает. Попробуйте через несколько минут. |
| `billing.pro.errors.generic` | Amalni bajarib bo'lmadi. Keyinroq urinib ko'ring yoki qo'llab-quvvatlash xizmatiga yozing: /paysupport. | Не получилось выполнить действие. Попробуйте позже или напишите в поддержку: /paysupport. |
| `billing.paysupport.with_contact` | Muhrla to'lovlar bo'yicha yordam.<br><br>To'lov, pulni qaytarish va obunani bekor qilish masalalari: :contact<br>Muammoni yozing va chek yoki to'lov raqamini ilova qiling. Pulni qaytarish qoidalari ofertada: :offer<br>Stars avtoyangilashini /pro buyrug'i orqali o'chirish mumkin. | Платёжная поддержка Muhrla.<br><br>Вопросы по оплате, возвраты и отмена подписки: :contact<br>Опишите проблему и приложите чек или номер платежа. Правила возврата — в оферте: :offer<br>Автопродление Stars можно отключить командой /pro. |
| `billing.paysupport.without_contact` | Muhrla to'lovlar bo'yicha yordam.<br><br>Yordam kontakti hozircha ko'rsatilmagan. Pulni qaytarish qoidalari ofertada: :offer<br>Stars avtoyangilashini /pro buyrug'i orqali o'chirish mumkin. | Платёжная поддержка Muhrla.<br><br>Контакт поддержки пока не указан. Правила возврата — в оферте: :offer<br>Автопродление Stars можно отключить командой /pro. |
| `billing.period.month` | 1 oy | 1 месяц |
| `billing.period.quarter` | 3 oy | 3 месяца |
| `billing.period.year` | 1 yil | 1 год |
| `billing.provider.telegram_stars` | ⭐ Stars | ⭐ Stars |
| `billing.provider.payme` | Payme | Payme |
| `billing.provider.click` | Click | Click |
| `billing.currency.XTR` | :amount ⭐ | :amount ⭐ |
| `billing.currency.UZS` | :amount so'm | :amount сум |

### TWA (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `paywall.title_purchase` | Muhrla Pro | Muhrla Pro |
| `paywall.lead_purchase` | Yangi so'zlar kunlik limitsiz, so'zni yozish mashqlari, o'z to'plamlaringiz, seriyani muzlatish va sinov testlari. | Новые слова без дневного лимита, упражнения на написание, свои колоды, заморозки серии и пробные тесты. |
| `billing.title` | Obuna | Подписка |
| `billing.period.month` | Oy | Месяц |
| `billing.period.year` | Yil | Год |
| `billing.pay_with` | To'lash: {provider} · {price} | Оплатить: {provider} · {price} |
| `billing.provider.telegram_stars` | Telegram Stars | Telegram Stars |
| `billing.provider.payme` | Payme | Payme |
| `billing.provider.click` | Click | Click |
| `billing.provider.manual` | qo'lda berilgan | выдан вручную |
| `billing.provider.promo` | promokod | промокод |
| `billing.provider.reward` | mukofot | награда |
| `billing.offer` | Birinchi to'lovga {pct}% chegirma — {date} gacha. | Скидка {pct}% на первый платёж — до {date} |
| `billing.starting` | Hisob yaratilmoqda… | Создаём счёт… |
| `billing.awaiting` | To'lov tasdig'i kutilmoqda… | Ждём подтверждение оплаты… |
| `billing.timeout` | Tasdiq hali kelmadi. Agar to'lagan bo'lsangiz, Pro bir necha daqiqada yoqiladi. | Подтверждение ещё не пришло. Если вы уже оплатили, Pro включится в течение нескольких минут. |
| `billing.check_again` | Yana tekshirish | Проверить ещё раз |
| `billing.order_replaced` | Buyurtma yangi buyurtma bilan almashtirildi. | Заказ заменён новым заказом. |
| `billing.order_replaced_follow` | Buyurtma yangisi bilan almashtirildi — u bo'yicha to'lovni kutamiz. | Заказ заменён новым — ждём оплату по нему. |
| `billing.payment_failed` | To'lov o'tmadi yoki hisob yopilgan. Qayta urinib ko'ring. | Платёж не прошёл или счёт закрыт. Попробуйте ещё раз. |
| `billing.paid_until` | Rahmat! Pro {date} gacha faol. | Спасибо! Pro активен до {date} |
| `billing.paid_forever` | Rahmat! Pro faol. | Спасибо! Pro активен. |
| `billing.auto_renew_running` | Stars avtoyangilash yoqilgan — hech narsa to'lash shart emas. Obunani «Profil → Obuna» bo'limida boshqarish mumkin. | Автопродление Stars включено — оплачивать ничего не нужно. Управлять подпиской можно в разделе «Профиль → Подписка». |
| `billing.perpetual` | Sizda Pro muddatsiz faol — hech narsa to'lash shart emas. | У вас Pro без ограничения по сроку — оплачивать ничего не нужно. |
| `billing.plan.free` | Bepul tarif | Бесплатный тариф |
| `billing.plan.pro` | Muhrla Pro | Muhrla Pro |
| `billing.sponsored` | Pro'ni markazingiz ulagan. | Pro подключён вашим центром. |
| `billing.until` | {date} gacha amal qiladi. | Действует до {date} |
| `billing.forever` | Muddatsiz. | Без ограничения по сроку. |
| `billing.provider_line` | To'lov: {provider}. | Оплата: {provider}. |
| `billing.auto_on` | Avtoyangilash yoqilgan: keyingi davr uchun to'lovni Telegram o'zi yechib oladi. | Автопродление включено: следующий период Telegram спишет сам. |
| `billing.auto_off` | Avtoyangilash o'chirilgan — Pro to'langan davr oxirigacha amal qiladi. | Автопродление отключено — Pro действует до конца оплаченного периода. |
| `billing.cancel` | Avtoyangilashni o'chirish | Отключить автопродление |
| `billing.resume` | Avtoyangilashni yoqish | Включить автопродление |
| `billing.buy` | Pro'ni sotib olish | Купить Pro |
| `billing.renew` | Pro'ni uzaytirish | Продлить Pro |
| `billing.unavailable` | To'lov tez orada ochiladi. | Оплата скоро откроется. |
| `billing.sum` | so'm | сум |
| `lapsed.title` | Pro tugadi | Pro закончился |
| `lapsed.text` | Obuna {date} kuni tugadi. Yangi so'zlar yana kunlik limitsiz bo'lishi uchun uzaytiring. | Подписка закончилась {date}. Продлите, чтобы новые слова снова были без дневного лимита. |
| `lapsed.renew` | Pro'ni uzaytirish | Продлить Pro |
| `lapsed.dismiss` | Yopish | Скрыть |
| `error.code.price_not_configured` | Bu to'lov varianti hozircha mavjud emas. | Этот вариант оплаты пока недоступен. |
| `error.code.provider_disabled` | Bu to'lov usuli hozir mavjud emas. Boshqasini tanlang. | Этот способ оплаты сейчас недоступен. Выберите другой. |
| `error.code.provider_not_supported` | Bu to'lov usuli siz uchun mavjud emas. | Этот способ оплаты вам недоступен. |
| `error.code.checkout_conflict` | Sizda Stars avtoyangilash yoqilgan. Yangi to'lovdan oldin uni «Obuna» bo'limida o'chiring. | У вас включено автопродление Stars. Отключите его в «Подписке», прежде чем оформлять новую оплату. |
| `error.code.already_perpetual` | Sizda Pro muddatsiz faol — hech narsa to'lash shart emas. | У вас уже есть Pro без ограничения по сроку — оплачивать ничего не нужно. |
| `error.code.subscribe_too_early` | Pro allaqachon uzoq muddatga to'langan, shuning uchun Stars orqali bir oylik to'lovni hozircha rasmiylashtirib bo'lmaydi — buni muddat tugashiga yaqin qilish mumkin. «Yil» muddatini tanlang yoki Payme yoki Click orqali to'lang: yangi muddat joriy muddatga qo'shiladi. | Pro уже оплачен надолго, поэтому оплату Stars на месяц пока оформить нельзя — это можно сделать ближе к окончанию срока. Выберите «Год» или оплату через Payme или Click: срок добавится к текущему. |
| `error.code.too_many_pending` | Sizda to'lanmagan hisoblar bor. Ulardan birini to'lang yoki kuting — ular o'zi yopiladi. | У вас уже есть неоплаченные счета. Оплатите один из них или подождите — они закроются сами. |
| `error.code.offer_not_applicable` | Chegirma bu xaridga qo'llanilmaydi. | Скидка к этой покупке не применяется. |
| `error.code.offer_busy` | Chegirmali oldingi to'lov hali qayta ishlanmoqda — bir daqiqadan so'ng urinib ko'ring. | Предыдущая оплата со скидкой ещё обрабатывается — попробуйте через минуту. |
| `error.code.invalid_period` | Bunday to'lov varianti yo'q. | Такого варианта оплаты нет. |
| `error.code.invalid_tier` | Bunday to'lov varianti yo'q. | Такого варианта оплаты нет. |
| `error.code.not_cancelable` | Hozir o'chiriladigan avtoyangilash yo'q. | Автопродление сейчас нечего отключать. |
| `error.code.not_resumable` | Avtoyangilashni hozir yoqib bo'lmaydi: u allaqachon yoqilgan yoki to'langan davr tugagan. | Автопродление сейчас нельзя включить: оно уже включено или оплаченный период закончился. |
| `error.code.provider_capability` | Bu amal sizning to'lov usulingiz uchun mavjud emas. | Это действие недоступно для вашего способа оплаты. |
| `error.code.provider_not_registered` | Bu amal sizning to'lov usulingiz uchun mavjud emas. | Это действие недоступно для вашего способа оплаты. |
| `error.code.provider_unavailable` | To'lov xizmati javob bermayapti. Bir necha daqiqadan keyin urinib ko'ring. | Платёжный сервис не отвечает. Попробуйте через несколько минут. |
| `error.code.order_not_found` | Hisob topilmadi. | Счёт не найден. |

## Фаза 2 · задача 2B.2 (инвайт-ссылка центра и бот) — на проверку носителю

> Проверить: «markaz» (учебный центр; единый термин для центра во всех строках `organizations.*`), «Qo'shilish» / «tark etish» (вступить / покинуть), «joy» (место: «joy bo'shadi», «joy kutilmoqda»), «guruh orqali» (через группу).
> В строках `organizations.errors.*` — причины отказа по ссылке центра: недействительна, истёк срок, исчерпана, центр приостановлен.

### Бот (`lang/uz/organizations.php`)

| Ключ | uz | ru |
|---|---|---|
| `organizations.offer.text` | «:organization» o'quv markazi sizni Muhrla'ga taklif qilmoqda. Markaz beradigan Pro imkoniyatini olish uchun qo'shilasizmi? | Учебный центр «:organization» приглашает вас в Muhrla. Вступить, чтобы получить Pro от центра? |
| `organizations.offer.join` | Qo'shilish | Вступить |
| `organizations.offer.skip` | Hozir emas | Не сейчас |
| `organizations.already` | Siz allaqachon «:organization» markazidasiz. | Вы уже в центре «:organization». |
| `organizations.skipped` | Mayli. Markaz havolasi orqali istalgan vaqtda qo'shilishingiz mumkin. | Хорошо. Вступить можно в любой момент по ссылке центра. |
| `organizations.joined.seated` | Siz «:organization» markazidasiz. Pro faol — cheklovlarsiz shug'ullaning. | Вы в центре «:organization». Pro активен — занимайтесь без ограничений. |
| `organizations.joined.waitlisted` | Siz «:organization» markazidasiz, lekin hozircha bo'sh joy yo'q. Markaz administratoriga murojaat qiling — joy bo'shashi bilan Pro avtomatik yoqiladi. | Вы в центре «:organization», но свободных мест пока нет. Сообщите администратору центра — как только место освободится, Pro включится автоматически. |
| `organizations.joined.button` | Muhrla'ni ochish | Открыть Muhrla |
| `organizations.seated.text` | «:organization» markazida siz uchun joy bo'shadi. Pro faol! | В центре «:organization» освободилось место для вас. Pro активен! |
| `organizations.seated.button` | Muhrla'ni ochish | Открыть Muhrla |
| `organizations.errors.invite_invalid` | Markaz havolasi yaroqsiz yoki o'chirilgan. Administratordan yangisini so'rang. | Ссылка центра недействительна или отключена. Попросите у администратора новую. |
| `organizations.errors.invite_expired` | Markaz havolasining amal qilish muddati tugagan. Administratordan yangisini so'rang. | Срок действия ссылки центра истёк. Попросите у администратора новую. |
| `organizations.errors.invite_exhausted` | Markaz havolasi ruxsat etilgan maksimal marta ishlatilgan. Administratordan yangisini so'rang. | Эта ссылка центра уже использована максимальное число раз. Попросите у администратора новую. |
| `organizations.errors.organization_suspended` | Markaz hozircha o'quvchilarni qabul qilmaydi. Markaz administratoriga murojaat qiling. | Центр сейчас не принимает учеников. Обратитесь к администратору центра. |
| `organizations.errors.not_a_member` | Siz endi bu markazda emassiz. | Вы уже не состоите в этом центре. |
| `organizations.errors.membership_not_found` | Siz endi bu markazda emassiz. | Вы уже не состоите в этом центре. |
| `organizations.errors.membership_via_group` | Siz «:organization» markazidasiz — guruh orqali. Markazdan chiqish uchun Telegram'da markaz guruhini tark eting. | Вы в центре «:organization» через группу: покинуть его можно, выйдя из группы центра в Telegram. |
| `organizations.errors.generic` | Bajarilmadi. Keyinroq qayta urinib ko'ring. | Не получилось. Попробуйте ещё раз позже. |
| `organizations.settings_button` | Mening markazlarim | Мои центры |
| `organizations.list.title` | Sizning markazlaringiz: | Ваши центры: |
| `organizations.list.empty` | Siz hech qaysi markazda emassiz. | Вы не состоите ни в одном центре. |
| `organizations.list.line` | • «:organization» — :state | • «:organization» — :state |
| `organizations.list.state.seated` | Pro faol | Pro активен |
| `organizations.list.state.waitlisted` | joy kutilmoqda | в очереди на место |
| `organizations.list.group_note` | Guruh orqali qo'shilgan markazlarni bu yerdan tark etib bo'lmaydi: Telegram'da markaz guruhini tark eting. | Центры, в которых вы через группу, отсюда не покинуть: выйдите из группы центра в Telegram. |
| `organizations.list.leave` | «:organization» markazini tark etish | Покинуть «:organization» |
| `organizations.leave.confirm` | «:organization» markazini tark etasizmi? Markaz bergan Pro o'chadi, shaxsiy obunangiz (agar bo'lsa) saqlanadi. | Покинуть центр «:organization»? Pro от центра отключится, личная подписка (если есть) останется. |
| `organizations.leave.yes` | Ha, tark etaman | Да, покинуть |
| `organizations.leave.no` | Bekor qilish | Отмена |
| `organizations.leave.done` | Siz «:organization» markazini tark etdingiz. | Вы покинули центр «:organization». |
| `organizations.leave.cancelled` | Mayli, hech narsa o'zgarmadi. | Хорошо, ничего не изменилось. |

### TWA (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `orgs.title` | Mening markazlarim | Мои центры |
| `orgs.seated` | Markaz bergan Pro | Pro от центра |
| `orgs.waitlisted` | Pro uchun navbatda | В очереди на Pro |
| `orgs.via_group` | Siz markazdasiz — guruh orqali. Chiqish uchun Telegram'da markaz guruhini tark eting. | Вы в центре через группу. Чтобы выйти, покиньте группу центра в Telegram. |
| `orgs.leave` | Markazni tark etish | Покинуть центр |
| `orgs.leave.confirm` | «{name}» markazini tark etasizmi? Markaz bergan Pro o'chadi, shaxsiy obunangiz (agar bo'lsa) saqlanadi. | Покинуть центр «{name}»? Pro от центра отключится, личная подписка (если есть) останется. |
| `orgs.leave.yes` | Ha, tark etaman | Да, покинуть |
| `orgs.leave.no` | Bekor qilish | Отмена |
| `error.code.membership_not_found` | Siz endi bu markazda emassiz. | Вы уже не состоите в этом центре. |
| `error.code.membership_via_group` | Siz markazdasiz — guruh orqali: chiqish uchun Telegram'da markaz guruhini tark eting. | Вы в центре через группу: покинуть его можно, выйдя из группы центра в Telegram. |

## Фаза 2 · задача 2B.3 (кабинет центра `/org`) — на проверку носителю

> Проверить: «markaz» (центр), «kabinet», «o'rin» (место), «navbatda» (в ожидании), «egasi» (владелец), «taklif» (приглашение/инвайт-код), «bog'lash» (привязать группу). Подстановки: `:count`, `:name`, `:seat`, `:code`, `:title`, `:organization`, `:inviter`, `:hours`, `:date`, `:url`.

### 2FA (`lang/uz/twofactor.php`)

| Ключ | uz | ru |
|---|---|---|
| `twofactor.recovery.to_org` | → Markaz kabinetiga o'tish | → Перейти в кабинет центра |

### Кабинет, письмо приглашения, бот `/org` (`lang/uz/org.php`)

| Ключ | uz | ru |
|---|---|---|
| `org.nav.dashboard` | Umumiy ko'rinish | Обзор |
| `org.nav.members` | O'quvchilar | Ученики |
| `org.nav.groups` | Guruhlar | Группы |
| `org.nav.invites` | Takliflar | Приглашения |
| `org.nav.teachers` | O'qituvchilar | Учителя |
| `org.nav.assignments` | Vazifalar | Задания |
| `org.nav.reports` | Hisobotlar | Отчёты |
| `org.nav.billing` | To'lov | Оплата |
| `org.nav.settings` | Markaz sozlamalari | Настройки центра |
| `org.members.singular` | O'quvchi | Ученик |
| `org.members.plural` | O'quvchilar | Ученики |
| `org.members.columns.learner` | O'quvchi | Ученик |
| `org.members.columns.username` | Username | Username |
| `org.members.columns.seat` | O'rin | Место |
| `org.members.columns.status` | Holat | Статус |
| `org.members.columns.joined_via` | Qanday qo'shildi | Как вступил |
| `org.members.columns.joined_at` | Qo'shilgan | Вступил |
| `org.members.columns.last_seen` | Oxirgi faollik | Был в сети |
| `org.members.columns.seated_at` | O'rin olingan | Место получено |
| `org.members.columns.streak` | Kunlar seriyasi | Серия дней |
| `org.members.seat.seated` | O'rin egallagan | Занимает место |
| `org.members.seat.waitlisted` | Navbatda | В ожидании |
| `org.members.seat.none` | O'rinsiz | Без места |
| `org.members.status.active` | Faol | Активен |
| `org.members.status.left` | Chiqib ketgan | Вышел |
| `org.members.status.removed` | Chiqarilgan | Удалён |
| `org.members.via.invite` | Kod orqali | По коду |
| `org.members.via.group` | Guruh orqali | Через группу |
| `org.members.via.admin` | Qo'lda qo'shilgan | Добавлен вручную |
| `org.members.actions.add` | O'quvchi qo'shish | Добавить ученика |
| `org.members.actions.remove` | Markazdan chiqarish | Удалить из центра |
| `org.members.actions.remove_confirm` | O'quvchi o'rnini va markaz bergan Pro-ni yo'qotadi. Bo'shagan o'rin navbatdagi birinchi o'quvchiga o'tadi. | Ученик потеряет место и Pro от центра. Освободившееся место получит первый в очереди. |
| `org.members.fields.telegram` | O'quvchining Telegrami | Telegram ученика |
| `org.members.fields.telegram_help` | Botga allaqachon yozgan o'quvchining @username yoki raqamli Telegram ID si. Faqat aniq moslik bo'yicha qidiriladi. | @username или числовой Telegram ID ученика, который уже писал боту. Поиск только по точному совпадению. |
| `org.members.errors.learner_not_found` | Bunday Telegramli o'quvchi topilmadi. U avval botni ishga tushirishi kerak. | Ученик с таким Telegram не найден. Он должен сначала запустить бота. |
| `org.members.errors.organization_suspended` | Markaz to'xtatilgan — yangi o'quvchilar qo'shilmaydi. | Центр приостановлен — новые ученики не добавляются. |
| `org.members.errors.not_a_member` | O'quvchi markaz a'zosi emas. | Ученик уже не состоит в центре. |
| `org.members.errors.invite_invalid` | Taklif kodi yaroqsiz. | Код приглашения недействителен. |
| `org.members.errors.invite_expired` | Taklif kodi muddati tugagan. | Код приглашения истёк. |
| `org.members.errors.invite_exhausted` | Taklif kodining foydalanishlari tugagan. | У кода приглашения закончились использования. |
| `org.members.notifications.added` | O'quvchi qo'shildi: :seat. | Ученик добавлен: :seat. |
| `org.members.notifications.removed` | O'quvchi markazdan chiqarildi. | Ученик удалён из центра. |
| `org.groups.singular` | Guruh | Группа |
| `org.groups.plural` | Guruhlar | Группы |
| `org.groups.columns.title` | Nomi | Название |
| `org.groups.columns.status` | Holat | Статус |
| `org.groups.columns.learners` | O'quvchilar | Учеников |
| `org.groups.columns.teachers` | O'qituvchilar | Учителя |
| `org.groups.columns.since` | Qo'shilgan | Добавлена |
| `org.groups.status.active` | Faol | Активна |
| `org.groups.status.pending` | Faollashtirish kutilmoqda | Ожидает активации |
| `org.groups.status.disabled` | O'chirilgan | Отключена |
| `org.groups.actions.link` | Guruhni bog'lash | Привязать группу |
| `org.groups.actions.link_help` | Bot guruhga allaqachon qo'shilgan bo'lishi, siz esa uning yaratuvchisi yoki administratori bo'lishingiz kerak. Profilda Telegram ID ko'rsatilgan bo'lsin. | Бот уже должен быть добавлен в группу, а вы — быть её создателем или администратором. Ваш Telegram ID должен быть указан в профиле. |
| `org.groups.actions.unlink` | Ajratish | Отвязать |
| `org.groups.actions.unlink_confirm` | Markazga shu guruh orqali qo'shilgan o'quvchilar, boshqa guruhlarda bo'lmasa, o'rnini yo'qotadi. | Ученики этой группы, вступившие в центр через неё, потеряют место, если не состоят в других группах центра. |
| `org.groups.fields.chat_id` | Chat ID | ID чата |
| `org.groups.fields.chat_id_help` | Guruhning raqamli ID si, masalan -1001234567890. Bot uni guruhda /help buyrug'i bilan ko'rsatadi. | Числовой ID группы, например -1001234567890. Бот показывает его командой /help в группе. |
| `org.groups.errors.group_not_found` | Bot bunday guruhni bilmaydi. Avval botni guruhga qo'shing. | Бот не знает такую группу. Сначала добавьте бота в группу. |
| `org.groups.errors.group_taken` | Guruh boshqa markazga bog'langan. | Группа уже привязана к другому центру. |
| `org.groups.errors.owner_telegram_missing` | Profilda Telegram ID ni ko'rsating — usiz guruhdagi huquqlarni tekshirib bo'lmaydi. | Укажите свой Telegram ID в профиле — без него нельзя проверить права в группе. |
| `org.groups.errors.not_chat_admin` | Siz bu guruhning administratori emassiz. Faqat o'z guruhingizni bog'lash mumkin. | Вы не администратор этой группы. Привязать можно только свою группу. |
| `org.groups.errors.telegram_unavailable` | Telegram javob bermadi. Bir daqiqadan so'ng qayta urinib ko'ring. | Telegram не ответил. Попробуйте ещё раз через минуту. |
| `org.groups.errors.not_linked` | Bu guruh markazga bog'lanmagan. | Эта группа не привязана к центру. |
| `org.groups.notifications.linked` | «:title» guruhi markazga bog'landi. | Группа «:title» привязана к центру. |
| `org.groups.notifications.unlinked` | Guruh markazdan ajratildi. | Группа отвязана от центра. |
| `org.invites.singular` | Taklif | Приглашение |
| `org.invites.plural` | Takliflar | Приглашения |
| `org.invites.columns.code` | Kod | Код |
| `org.invites.columns.label` | Yorliq | Метка |
| `org.invites.columns.group` | Guruh | Группа |
| `org.invites.columns.uses` | Foydalanishlar | Использований |
| `org.invites.columns.expires_at` | Amal qilish muddati | Действует до |
| `org.invites.columns.active` | Faol | Активно |
| `org.invites.columns.link` | Havola | Ссылка |
| `org.invites.copied` | Havola nusxalandi | Ссылка скопирована |
| `org.invites.actions.create` | Taklif yaratish | Создать приглашение |
| `org.invites.actions.deactivate` | O'chirish | Отключить |
| `org.invites.fields.label` | Yorliq (masalan, «7B guruhi») | Метка (например, «группа 7Б») |
| `org.invites.fields.max_uses` | Maksimal foydalanishlar (bo'sh — cheklovsiz) | Максимум использований (пусто — без ограничения) |
| `org.invites.fields.expires_at` | Amal qilish muddati (bo'sh — muddatsiz) | Действует до (пусто — бессрочно) |
| `org.invites.fields.group` | Guruh | Группа |
| `org.invites.fields.group_help` | Faqat hisobotlar uchun yorliq: chatga o'quvchi o'zi qo'shiladi. | Только метка для отчётов: в чат ученик вступает сам. |
| `org.invites.errors.foreign_group` | Bu guruh markazga tegishli emas. | Эта группа не принадлежит центру. |
| `org.invites.notifications.created` | :code taklifi yaratildi. | Приглашение :code создано. |
| `org.invites.notifications.deactivated` | Taklif o'chirildi. | Приглашение отключено. |
| `org.teachers.singular` | Xodim | Сотрудник |
| `org.teachers.plural` | O'qituvchilar | Учителя |
| `org.teachers.columns.name` | Ism | Имя |
| `org.teachers.columns.email` | Email | Email |
| `org.teachers.columns.role` | Rol | Роль |
| `org.teachers.columns.telegram` | Telegram | Telegram |
| `org.teachers.columns.groups` | Guruhlar | Групп |
| `org.teachers.columns.last_login` | Oxirgi kirish | Последний вход |
| `org.teachers.never_logged_in` | kirmagan | не входил |
| `org.teachers.telegram.verified` | tasdiqlangan | подтверждён |
| `org.teachers.telegram.unverified` | tasdiqlanmagan | не подтверждён |
| `org.teachers.telegram.none` | ulanmagan | не подключён |
| `org.teachers.role.owner` | Egasi | Владелец |
| `org.teachers.role.teacher` | O'qituvchi | Учитель |
| `org.teachers.actions.invite` | O'qituvchini taklif qilish | Пригласить учителя |
| `org.teachers.actions.groups` | Guruhlar | Группы |
| `org.teachers.actions.role` | Rol | Роль |
| `org.teachers.actions.resend` | Taklifni qayta yuborish | Отправить приглашение ещё раз |
| `org.teachers.actions.remove` | Markazdan chiqarish | Удалить из центра |
| `org.teachers.fields.email` | Email | Email |
| `org.teachers.fields.name` | Ism (ixtiyoriy) | Имя (необязательно) |
| `org.teachers.errors.already_staff` | Bu email markaz xodimlari ro'yxatida allaqachon bor. | Этот email уже в списке сотрудников центра. |
| `org.teachers.errors.not_staff` | Xodim bu markazda topilmadi. | Сотрудник не найден в этом центре. |
| `org.teachers.errors.last_owner` | Markazda kamida bitta egasi qolishi kerak. | В центре должен остаться хотя бы один владелец. |
| `org.teachers.errors.foreign_group` | Tanlangan guruhlardan biri markazga tegishli emas. | Одна из выбранных групп не принадлежит центру. |
| `org.teachers.errors.invalid_email` | To'g'ri email kiriting. | Введите корректный email. |
| `org.teachers.notifications.invited` | Taklif emailga yuborildi. | Приглашение отправлено на email. |
| `org.teachers.notifications.groups_saved` | O'qituvchi guruhlari saqlandi. | Группы учителя сохранены. |
| `org.teachers.notifications.role_saved` | Rol o'zgartirildi. | Роль изменена. |
| `org.teachers.notifications.resent` | Taklif qayta yuborildi. | Приглашение отправлено повторно. |
| `org.teachers.notifications.removed` | Xodim markazdan chiqarildi. | Сотрудник удалён из центра. |
| `org.settings.fields.name` | Markaz nomi | Название центра |
| `org.settings.fields.contact_email` | Aloqa uchun email | Контактный email |
| `org.settings.fields.contact_phone` | Aloqa uchun telefon | Контактный телефон |
| `org.settings.fields.contact_telegram` | Telegramdagi aloqa | Контакт в Telegram |
| `org.settings.fields.timezone` | Vaqt mintaqasi | Часовой пояс |
| `org.settings.fields.locale` | Kabinet tili | Язык кабинета |
| `org.profile.fields.telegram_user_id` | Mening Telegram ID m | Мой Telegram ID |
| `org.profile.fields.telegram_user_id_help` | Telegram akkauntingizning raqamli ID si (bot uni /stats bo'yicha ko'rsatadi). Guruhlardagi o'qituvchi buyruqlari va guruhlarni bog'lash uchun kerak. | Числовой ID вашего аккаунта Telegram (бот показывает его по /stats). Нужен для команд учителя в группах и привязки групп. |
| `org.billing.current.heading` | Joriy obuna | Текущая подписка |
| `org.billing.rows.tier` | Tarif | Тариф |
| `org.billing.rows.status` | Obuna holati | Статус подписки |
| `org.billing.rows.ends_at` | To'langan muddat | Оплачено до |
| `org.billing.rows.seats` | O'rinlar (band / limit) | Места (занято / лимит) |
| `org.billing.rows.waitlisted` | O'rin kutayotganlar | В ожидании места |
| `org.billing.none` | yo'q | нет |
| `org.billing.perpetual` | muddatsiz | бессрочно |
| `org.billing.status.trialing` | Sinov davri | Пробный период |
| `org.billing.status.active` | Faol | Активна |
| `org.billing.status.past_due` | To'lov kutilmoqda | Ожидает оплаты |
| `org.billing.status.canceled` | Bekor qilingan (davr oxirigacha) | Отменена (до конца периода) |
| `org.billing.tiers.tutor.name` | Repetitor | Репетитор |
| `org.billing.tiers.center_s.name` | Markaz S | Центр S |
| `org.billing.tiers.center_m.name` | Markaz M | Центр M |
| `org.billing.tiers.center_l.name` | Markaz L | Центр L |
| `org.billing.seats_count` | o'rinlar: :count | мест: :count |
| `org.billing.seats_unlimited` | o'rinlar cheklanmagan | без лимита мест |
| `org.billing.over_limit` | Limitdan oshib ketdi: :limit o'rindan :seated tasi band (:over taga ko'p). Hech kim chiqarilmadi — tarifni oshirguningizcha yoki joy bo'shaguncha yangi o'quvchilar navbatda turadi. | Превышение лимита: занято :seated из :limit мест (на :over больше). Никто не снят — новые ученики будут в очереди, пока вы не повысите тариф или места не освободятся. |
| `org.billing.not_sponsoring` | Faol obuna yo'q — markaz o'quvchilarida Pro yo'q. Quyida tarifni tanlang. | Нет активной подписки — ученики центра без Pro. Выберите тариф ниже. |
| `org.billing.waitlist_hint` | O'rin navbatida: :count. Tarifni oshiring — ularga Pro avtomatik yoqiladi. | В очереди на место: :count. Повысьте тариф — они получат Pro автоматически. |
| `org.billing.choose.heading` | Tarif va to'lov | Тариф и оплата |
| `org.billing.choose.description` | To'lov obunani tanlangan muddatga uzaytiradi. Tarif almashishi to'lovdan so'ng darhol kuchga kiradi. | Оплата продлевает подписку на выбранный срок. Смена тарифа вступает в силу сразу после оплаты. |
| `org.billing.choose.tier` | Tarif | Тариф |
| `org.billing.choose.period` | Muddat | Срок |
| `org.billing.by_request` | kelishuv asosida (platforma administratori ulaydi) | по договорённости (подключает администратор платформы) |
| `org.billing.below_seated` | hozir bandidan (:seated) kam | меньше, чем занято сейчас (:seated) |
| `org.billing.not_purchasable` | Bu tarif yoki muddatni onlayn to'lab bo'lmaydi. Hisob so'rang — biz siz bilan bog'lanamiz. | Этот тариф или срок нельзя оплатить онлайн. Запросите счёт — мы свяжемся с вами. |
| `org.billing.to_pay` | To'lov summasi: :amount | К оплате: :amount |
| `org.billing.year_savings` | 12 oylik to'lovga nisbatan tejash: :amount | Экономия по сравнению с 12 месяцами: :amount |
| `org.billing.downgrade_warning` | Hozir :seated ta o'rin band, tarifda esa :limit ta. Hech kim chiqarilmaydi, lekin joy bo'shaguncha yangi o'quvchilar kutib turadi. | Сейчас занято :seated мест, а в тарифе их :limit. Никто не будет снят, но новые ученики будут ждать, пока места не освободятся. |
| `org.billing.no_providers` | Onlayn to'lov hozir mavjud emas. Quyida hisob so'rang. | Онлайн-оплата сейчас недоступна. Запросите счёт ниже. |
| `org.billing.pay_with` | :provider orqali to'lash | Оплатить через :provider |
| `org.billing.invoice.heading` | Hisob so'rash | Запросить счёт |
| `org.billing.invoice.description` | Naqd pulsiz to'lov uchun: so'rovni platforma administratoriga yuboramiz, u hisob yuboradi va to'lovdan so'ng tarifni ulaydi. | Для безналичной оплаты: отправим запрос администратору платформы, он вышлет счёт и подключит тариф после оплаты. |
| `org.billing.invoice.comment` | Izoh (ixtiyoriy) | Комментарий (необязательно) |
| `org.billing.invoice.button` | Hisob so'rash | Запросить счёт |
| `org.billing.notifications.invoice_requested` | So'rov yuborildi. Biz siz bilan email orqali bog'lanamiz. | Запрос отправлен. Мы свяжемся с вами по email. |
| `org.billing.history.orders` | Buyurtmalar | Заказы |
| `org.billing.history.payments` | To'lovlar | Платежи |
| `org.billing.history.empty` | Hozircha bo'sh. | Пока пусто. |
| `org.billing.history.number` | Raqam | Номер |
| `org.billing.history.date` | Sana | Дата |
| `org.billing.history.amount` | Summa | Сумма |
| `org.billing.history.provider` | Usul | Способ |
| `org.billing.history.status` | Holat | Статус |
| `org.billing.history.invoice` | Hisob | Счёт |
| `org.billing.history.kind` | Turi | Тип |
| `org.billing.history.period_end` | To'langan muddat | Оплачено до |
| `org.billing.order_status.pending` | To'lov kutilmoqda | Ожидает оплаты |
| `org.billing.order_status.paid` | To'langan | Оплачен |
| `org.billing.order_status.canceled` | Bekor qilingan | Отменён |
| `org.billing.order_status.expired` | Muddati o'tgan | Истёк |
| `org.billing.order_status.failed` | Xatolik | Ошибка |
| `org.billing.payment_kind.charge` | To'lov | Оплата |
| `org.billing.payment_kind.renewal` | Uzaytirish | Продление |
| `org.billing.payment_kind.refund` | Qaytarish | Возврат |
| `org.billing.payment_status.succeeded` | O'tkazilgan | Проведён |
| `org.billing.payment_status.refunded` | Qaytarilgan | Возвращён |
| `org.billing.payment_status.failed` | O'tkazilmagan | Не проведён |
| `org.billing.errors.price_not_configured` | Bu to'lov varianti hozircha mavjud emas. | Этот вариант оплаты пока недоступен. |
| `org.billing.errors.provider_disabled` | Bu to'lov usuli hozir mavjud emas. | Этот способ оплаты сейчас недоступен. |
| `org.billing.errors.provider_not_supported` | Bu to'lov usuli markazlar uchun mavjud emas. Payme yoki Click'ni tanlang. | Этот способ оплаты недоступен для центров. Выберите Payme или Click. |
| `org.billing.errors.checkout_conflict` | Hozir to'lov qilib bo'lmaydi: markazda avtoyangilanadigan obuna bor. Qo'llab-quvvatlashga murojaat qiling. | Оплата сейчас невозможна: у центра есть подписка с автопродлением. Обратитесь в поддержку. |
| `org.billing.errors.too_many_pending` | Markazda to'lanmagan buyurtmalar bor. Birini to'lang yoki kuting — ular o'zi yopiladi. | У центра уже есть неоплаченные заказы. Оплатите один из них или подождите — они закроются сами. |
| `org.billing.errors.tier_change_requires_support` | Tarifni o'zgartirish uchun biz bilan bog'laning: onlayn faqat joriy tarifni uzaytirish mumkin. | Чтобы сменить тариф, свяжитесь с нами: онлайн можно только продлить текущий тариф. |
| `org.billing.errors.offer_not_applicable` | Chegirma bu xaridga qo'llanilmaydi. | Скидка к этой покупке не применяется. |
| `org.billing.errors.invalid_period` | Bunday to'lov muddati yo'q. | Такого срока оплаты нет. |
| `org.billing.errors.invalid_tier` | Bunday tarif yo'q. | Такого тарифа нет. |
| `org.billing.errors.provider_unavailable` | To'lov xizmati javob bermayapti. Bir necha daqiqadan keyin urinib ko'ring. | Платёжный сервис не отвечает. Попробуйте через несколько минут. |
| `org.billing.errors.not_owner` | To'lov faqat markaz egasiga ochiq. | Оплата доступна только владельцу центра. |
| `org.billing.errors.tier_not_purchasable` | Bu tarifni onlayn to'lab bo'lmaydi. Hisob so'rang. | Этот тариф нельзя оплатить онлайн. Запросите счёт. |
| `org.billing.errors.invoice_not_found` | Buyurtma topilmadi. | Заказ не найден. |
| `org.billing.errors.invoice_not_configured` | Hisob so'rash hozir mavjud emas. Qo'llab-quvvatlashga yozing. | Запрос счёта сейчас недоступен. Напишите в поддержку. |
| `org.billing.errors.invoice_request_throttled` | Hisob so'rovi yaqinda yuborilgan. Bir necha daqiqa kuting yoki qo'llab-quvvatlashga yozing. | Запрос счёта уже отправлен недавно. Подождите несколько минут или напишите в поддержку. |
| `org.billing.errors.organization_suspended` | Markaz to'xtatilgan — buyurtma berib bo'lmaydi. Qo'llab-quvvatlashga murojaat qiling. | Центр приостановлен — оформить заказ нельзя. Обратитесь в поддержку. |
| `org.billing.errors.unknown` | Amalni bajarib bo'lmadi. Keyinroq urinib ko'ring. | Не удалось выполнить действие. Попробуйте позже. |
| `org.invoice.title` | Hisob :number | Счёт :number |
| `org.invoice.heading` | To'lov uchun hisob № :number | Счёт на оплату № :number |
| `org.invoice.date` | Sana | Дата |
| `org.invoice.status.pending` | to'lov kutilmoqda | ожидает оплаты |
| `org.invoice.status.paid` | to'langan | оплачен |
| `org.invoice.status.canceled` | bekor qilingan | отменён |
| `org.invoice.status.expired` | muddati o'tgan | истёк |
| `org.invoice.status.failed` | xatolik | ошибка |
| `org.invoice.seller` | Ijrochi | Исполнитель |
| `org.invoice.seller_empty` | Ijrochi rekvizitlari platforma administratori tomonidan ko'rsatiladi. | Реквизиты исполнителя будут указаны администратором платформы. |
| `org.invoice.seller_fields.name` | Nomi | Наименование |
| `org.invoice.seller_fields.inn` | STIR | ИНН |
| `org.invoice.seller_fields.address` | Manzil | Адрес |
| `org.invoice.seller_fields.bank` | Bank | Банк |
| `org.invoice.seller_fields.bank_account` | Hisob raqami | Расчётный счёт |
| `org.invoice.seller_fields.mfo` | MFO | МФО |
| `org.invoice.seller_fields.phone` | Telefon | Телефон |
| `org.invoice.seller_fields.email` | Email | Email |
| `org.invoice.payer` | To'lovchi | Плательщик |
| `org.invoice.payer_fields.name` | Nomi | Наименование |
| `org.invoice.payer_fields.email` | Email | Email |
| `org.invoice.payer_fields.phone` | Telefon | Телефон |
| `org.invoice.payer_fields.telegram` | Telegram | Telegram |
| `org.invoice.item` | Xizmat nomi | Наименование услуги |
| `org.invoice.sum` | Summa | Сумма |
| `org.invoice.service` | Markaz uchun Muhrla Pro'ga kirish — «:tier» tarifi | Доступ к Muhrla Pro для центра — тариф «:tier» |
| `org.invoice.period` | muddat: :period (:days kun) | срок: :period (:days дн.) |
| `org.invoice.total` | Jami to'lov | Итого к оплате |
| `org.invoice.note` | To'lov markaz obunasini ko'rsatilgan muddatga uzaytiradi. Summa so'mda ko'rsatilgan. | Оплата продлевает подписку центра на указанный срок. Сумма указана в сумах. |
| `org.invoice.print_hint` | Chop etish yoki PDF saqlash uchun Ctrl+P (⌘P) bosing. | Чтобы распечатать или сохранить в PDF, нажмите Ctrl+P (⌘P). |
| `org.dashboard.seats` | O'rinlar | Места |
| `org.dashboard.seats_over_limit` | Limit oshib ketgan: tarifni oshiring | Превышение лимита: повысьте тариф |
| `org.dashboard.seats_free` | Bo'sh: :count | Свободно: :count |
| `org.dashboard.not_sponsoring` | Faol obuna yo'q — o'quvchilar Pro-siz | Нет активной подписки — ученики без Pro |
| `org.dashboard.waitlisted` | O'rin kutayotganlar | В ожидании места |
| `org.dashboard.waitlisted_help` | O'rin bo'shaganda oladilar | Получат место, когда оно освободится |
| `org.dashboard.subscription` | Obuna | Подписка |
| `org.dashboard.subscription_none` | Faol obuna yo'q | Нет активной подписки |
| `org.dashboard.subscription_perpetual` | Muddatsiz | Бессрочная |
| `org.dashboard.subscription_until` | :date gacha | до :date |
| `org.dashboard.members` | Markazdagi o'quvchilar | Учеников в центре |
| `org.dashboard.groups_count` | Guruhlar: :count | Групп: :count |
| `org.dashboard.active_7d` | 7 kunda faollar | Активных за 7 дней |
| `org.dashboard.active_7d_help` | Takrorlash yoki yangi so'zlari bo'lgan o'quvchilar | Учеников с повторениями или новыми словами |
| `org.dashboard.reviews_7d` | 7 kundagi takrorlashlar | Повторений за 7 дней |
| `org.dashboard.new_words_7d` | Yangi so'zlar: :count | Новых слов: :count |
| `org.mail.invitation.subject` | «:organization» markazi kabinetiga taklif | Приглашение в кабинет центра «:organization» |
| `org.mail.invitation.heading` | Sizni «:organization» markaziga taklif qilishdi | Вас пригласили в «:organization» |
| `org.mail.invitation.intro` | :inviter sizni Muhrla Pro platformasidagi «:organization» markazi kabinetiga qo'shdi. | :inviter добавил вас в кабинет центра «:organization» на платформе Muhrla Pro. |
| `org.mail.invitation.set_password` | Quyidagi havola orqali parol o'rnating — u :hours soat amal qiladi va bir marta ishlaydi. | Задайте пароль по ссылке ниже — она действует :hours ч. и работает один раз. |
| `org.mail.invitation.button_set_password` | Parol o'rnatish | Задать пароль |
| `org.mail.invitation.existing_account` | Odatdagi parolingiz bilan kiring — markaz kabinetda allaqachon mavjud. | Войдите с вашим обычным паролем — центр уже доступен в кабинете. |
| `org.mail.invitation.button_open` | Kabinetni ochish | Открыть кабинет |
| `org.mail.invitation.ignore` | Agar bu xatni kutmagan bo'lsangiz, shunchaki e'tiborsiz qoldiring. | Если вы не ждали этого письма, просто проигнорируйте его. |
| `org.mail.invoice_request.subject` | «:organization» markazidan hisob so'rovi | Запрос счёта от центра «:organization» |
| `org.mail.invoice_request.heading` | Hisob so'rovi: «:organization» | Запрос счёта: «:organization» |
| `org.mail.invoice_request.intro` | :user «:organization» markazi uchun hisob yozishni so'ramoqda (kabinet: /org/:slug). | :user просит выставить счёт для центра «:organization» (кабинет: /org/:slug). |
| `org.mail.invoice_request.tier` | Tarif | Тариф |
| `org.mail.invoice_request.period` | Muddat | Срок |
| `org.mail.invoice_request.amount` | Summa | Сумма |
| `org.mail.invoice_request.amount_none` | kelishuv asosida | по договорённости |
| `org.mail.invoice_request.comment` | Izoh | Комментарий |
| `org.mail.invoice_request.next` | Ushbu xatga javob bering (Reply-To — markaz egasining manzili), hisob yuboring va to'lovdan so'ng tarifni adminkada ulang: «Obunalar» → «Berish», tarifni tanlang. | Ответьте на это письмо (Reply-To — адрес владельца центра), выставьте счёт и после оплаты подключите тариф в админке: «Подписки» → «Выдать» с тарифом. |
| `org.bot.not_staff` | /org buyrug'i o'quv markazlari xodimlari uchun. Telegramingiz hech bir kabinetga bog'lanmagan: kabinet profilida Telegram ID ni ko'rsating. | Команда /org — для сотрудников учебных центров. Ваш Telegram не привязан ни к одному кабинету: укажите свой Telegram ID в профиле кабинета. |
| `org.bot.header` | Sizning markazlaringiz: | Ваши центры: |
| `org.bot.line` | :name — :role<br>O'rinlar: :seats · 7 kunda faollar: :active<br>:url | :name — :role<br>Места: :seats · активных за 7 дней: :active<br>:url |
| `org.bot.line_teacher` | :name — :role<br>7 kunda faollar: :active<br>:url | :name — :role<br>Активных за 7 дней: :active<br>:url |
| `org.bot.seats_unlimited` | cheklovsiz | без лимита |
| `org.bot.seats_none` | obuna yo'q | нет подписки |

## Фаза 2 · задача 2B.4 (задания центра) — на проверку носителю

> Проверить: «vazifa» (задание), «muddat» (срок), «modul» (модуль), «dars» (урок), «bajarilgan» (выполнено), «kechikib bajarilgan» (с опозданием), «e'lon» (объявление в группе). Подстановки: `:title`, `:stage`, `:lesson`, `:due`, `:number`, `:done`, `:total`; в TWA — `{stage}`, `{lesson}`, `{date}`, `{pct}`.

### Сообщения бота в группу и кабинет (`lang/uz/assignments.php`, `lang/uz/org.php`)

| Ключ | uz | ru |
|---|---|---|
| `assignments.announce` | 📚 Yangi vazifa: :title<br>:stage-modul, :lesson-dars · muddat: :due<br><br>Uni ilovada bajaring: quyidagi tugmani bosing. | 📚 Новое задание: :title<br>Модуль :stage, урок :lesson · срок до :due<br><br>Выполните его в приложении: нажмите кнопку ниже. |
| `assignments.remind` | ⏰ Eslatma: «:title» vazifasini :due gacha bajaring.<br>:stage-modul, :lesson-dars | ⏰ Напоминание: задание «:title» нужно выполнить до :due.<br>Модуль :stage, урок :lesson |
| `assignments.open_button` | Darsni ochish | Открыть урок |
| `assignments.lesson_fallback` | :number-dars | Урок :number |
| `org.assignments.singular` | Vazifa | Задание |
| `org.assignments.plural` | Vazifalar | Задания |
| `org.assignments.columns.group` | Guruh | Группа |
| `org.assignments.columns.lesson` | Dars | Урок |
| `org.assignments.columns.title` | Nomi | Название |
| `org.assignments.columns.due_at` | Muddat | Срок |
| `org.assignments.columns.status` | Holati | Статус |
| `org.assignments.columns.progress` | O'quvchilar | Ученики |
| `org.assignments.columns.threshold` | Chegara | Порог |
| `org.assignments.columns.created_at` | Yaratilgan | Создано |
| `org.assignments.columns.learner` | O'quvchi | Ученик |
| `org.assignments.columns.progress_pct` | Jarayon | Прогресс |
| `org.assignments.columns.completed_at` | Bajarilgan | Выполнено |
| `org.assignments.columns.result` | Natija | Результат |
| `org.assignments.status.active` | Faol | Активно |
| `org.assignments.status.overdue` | Muddat o'tgan | Срок прошёл |
| `org.assignments.status.closed` | Yopilgan | Закрыто |
| `org.assignments.result.done` | Bajarilgan | Выполнено |
| `org.assignments.result.late` | Kechikib bajarilgan | Выполнено с опозданием |
| `org.assignments.result.in_progress` | Jarayonda | В процессе |
| `org.assignments.result.not_started` | Boshlanmagan | Не начато |
| `org.assignments.lesson_option` | :stage-modul, :lesson-dars: :title | Модуль :stage, урок :lesson: :title |
| `org.assignments.actions.create` | Vazifa yaratish | Создать задание |
| `org.assignments.actions.close` | Yopish | Закрыть |
| `org.assignments.actions.close_confirm` | Yopilgan vazifani qayta ochib bo'lmaydi. Yakuniy natija hisobotda saqlanadi. | Закрытое задание нельзя открыть снова. Итоговый прогресс сохранится в отчёте. |
| `org.assignments.fields.group` | Guruh | Группа |
| `org.assignments.fields.group_help` | Faqat kursi tanlangan markaz guruhlari. | Только группы центра с выбранным курсом. |
| `org.assignments.fields.lesson` | Dars | Урок |
| `org.assignments.fields.lesson_help` | Tanlangan guruh kursining darslari. | Уроки курса выбранной группы. |
| `org.assignments.fields.title` | Nomi | Название |
| `org.assignments.fields.title_help` | Bo'sh qoldirilsa — dars nomi. O'quvchilarga va guruhda ko'rsatiladi. | Пусто — название урока. Показывается ученикам и в группе. |
| `org.assignments.fields.due_at` | Bajarish muddati | Срок выполнения |
| `org.assignments.fields.threshold` | Bajarilish chegarasi, % | Порог выполнения, % |
| `org.assignments.fields.threshold_help` | Vazifa bajarilgan hisoblanishi uchun dars so'zlarining qancha qismi kamida bir marta o'tilgan bo'lishi kerak. | Какая доля слов урока должна быть пройдена хотя бы раз, чтобы задание считалось выполненным. |
| `org.assignments.results.heading` | O'quvchilar natijalari | Результаты учеников |
| `org.assignments.results.privacy` | Faqat shu dars so'zlari bo'yicha jarayon ko'rsatiladi; o'quvchilarning shaxsiy mashg'ulotlari ochilmaydi. | Показан только прогресс по словам этого урока; личные сессии учеников не раскрываются. |
| `org.assignments.errors.foreign_group` | Bu guruh markazga tegishli emas. | Эта группа не принадлежит центру. |
| `org.assignments.errors.group_without_course` | Guruhga kurs tanlanmagan — dars berish uchun guruh kursini tanlang. | У группы не выбран курс — выберите курс группы, чтобы задавать уроки. |
| `org.assignments.errors.lesson_not_in_course` | Bu dars guruh kursiga kirmaydi. | Этот урок не входит в курс группы. |
| `org.assignments.errors.group_inactive` | Guruh faol emas — bot chatdan olib tashlangan. | Группа неактивна — бот удалён из чата. |
| `org.assignments.errors.lesson_not_available` | Bu darsning kursi e'lon qilinmagan — o'quvchilar uni o'ta olmaydi. | Курс этого урока не опубликован — ученики не смогут его пройти. |
| `org.assignments.errors.invalid_due` | Muddat kelajakda bo'lishi kerak. | Срок должен быть в будущем. |
| `org.assignments.errors.invalid_threshold` | Chegara 1 dan 100 gacha bo'lishi kerak. | Порог должен быть от 1 до 100. |
| `org.assignments.errors.organization_suspended` | Markaz to'xtatilgan — topshiriq berib bo'lmaydi. | Центр приостановлен — задания не создаются. |
| `org.assignments.notifications.created` | Vazifa yaratildi. E'lon guruhga yuboriladi. | Задание создано. Объявление уйдёт в группу. |
| `org.assignments.notifications.closed` | Vazifa yopildi. | Задание закрыто. |

### TWA, блок «Задания центра» на экране «Сегодня» (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `assignments.title` | Markaz vazifalari | Задания центра |
| `assignments.lesson` | {stage}-modul, {lesson}-dars | Модуль {stage}, урок {lesson} |
| `assignments.due` | {date} gacha | до {date} |
| `assignments.overdue` | Muddat o'tgan: {date} | Срок прошёл: {date} |
| `assignments.progress` | Dars so'zlarining {pct}% i o'tildi | Пройдено {pct}% слов урока |
| `assignments.start` | Boshlash | Начать |
| `assignments.continue` | Davom etish | Продолжить |
| `assignments.done` | Bajarilgan | Выполнено |
| `assignments.done_late` | Kechikib bajarilgan | Выполнено с опозданием |

## Фаза 2 · задача 2B.5 (отчёт об активности центра) — на проверку носителю

> Проверить: «hisobot» (отчёт), «davr» (период), «faol kunlar» (дни активности), «takrorlashlar» (повторения), «ketma-ket kunlar» (серия дней), «vazifa» (задание — как в 2B.4). Строка `org.stubs.reports` удалена (заглушка заменена экраном). `org.reports.csv.*` — заголовки CSV-файла (открывается в Excel, разделитель `;`); `:from`, `:to`, `:days` — подстановки.

### Отчёт (`lang/uz/org.php`, блок `reports`)

| Ключ | uz | ru |
|---|---|---|
| `org.reports.filters.group` | Guruh | Группа |
| `org.reports.filters.all_groups` | Barcha guruhlar | Все группы |
| `org.reports.filters.period` | Davr | Период |
| `org.reports.filters.period_7` | 7 kun | 7 дней |
| `org.reports.filters.period_30` | 30 kun | 30 дней |
| `org.reports.filters.period_custom` | O'z davrim | Свой период |
| `org.reports.filters.from` | Dan | С |
| `org.reports.filters.to` | Gacha | По |
| `org.reports.period_label` | Davr: :from — :to (shu kunlar ham kiradi) | Период: :from — :to (включительно) |
| `org.reports.errors.invalid_range` | To'g'ri davrni kiriting: "Dan" sanasi "Gacha" sanasidan keyin bo'lmasligi kerak. | Укажите корректный период: дата «С» не позже даты «По». |
| `org.reports.errors.range_too_long` | Davr :days kundan uzun bo'lishi mumkin emas. | Период не может быть длиннее :days дней. |
| `org.reports.learners.heading` | O'quvchilar | Ученики |
| `org.reports.learners.empty` | Hisobot uchun o'quvchilar yo'q. | Нет учеников для отчёта. |
| `org.reports.groups.heading` | Guruhlar | Группы |
| `org.reports.groups.empty` | Hisobot uchun guruhlar yo'q. | Нет групп для отчёта. |
| `org.reports.columns.learner` | O'quvchi | Ученик |
| `org.reports.columns.reviews` | Takrorlashlar | Повторений |
| `org.reports.columns.new_words` | Yangi so'zlar | Новых слов |
| `org.reports.columns.days_active` | Faol kunlar | Дней активности |
| `org.reports.columns.goal_met_days` | Maqsad bajarilgan kunlar | Дней с выполненной целью |
| `org.reports.columns.streak` | Ketma-ket kunlar | Серия дней |
| `org.reports.columns.assignments` | Vazifalar (bajarilgan / jami) | Задания (выполнено / всего) |
| `org.reports.columns.last_seen` | Oxirgi faollik | Был в сети |
| `org.reports.columns.group` | Guruh | Группа |
| `org.reports.columns.learners` | O'quvchilar soni | Учеников |
| `org.reports.columns.active_learners` | Faollar | Активных |
| `org.reports.actions.csv_learners` | CSV yuklab olish (o'quvchilar) | Скачать CSV (ученики) |
| `org.reports.actions.csv_groups` | CSV yuklab olish (guruhlar) | Скачать CSV (группы) |
| `org.reports.csv.learner` | O'quvchi | Ученик |
| `org.reports.csv.username` | Username | Username |
| `org.reports.csv.reviews` | Takrorlashlar | Повторений |
| `org.reports.csv.new_words` | Yangi so'zlar | Новых слов |
| `org.reports.csv.days_active` | Faol kunlar | Дней активности |
| `org.reports.csv.goal_met_days` | Maqsad bajarilgan kunlar | Дней с выполненной целью |
| `org.reports.csv.streak` | Ketma-ket kunlar | Серия дней |
| `org.reports.csv.assignments_done` | Bajarilgan vazifalar | Заданий выполнено |
| `org.reports.csv.assignments_total` | Jami vazifalar | Заданий всего |
| `org.reports.csv.last_seen` | Oxirgi faollik | Был в сети |
| `org.reports.csv.group` | Guruh | Группа |
| `org.reports.csv.learners` | O'quvchilar soni | Учеников |
| `org.reports.csv.active_learners` | Faol o'quvchilar | Активных учеников |
| `org.reports.privacy` | Hisobotda faqat kunlik yakunlar (takrorlashlar, yangi so'zlar, faol kunlar) va vazifa natijalari bor; o'quvchilarning shaxsiy mashg'ulotlari ko'rsatilmaydi. | В отчёте только суточные итоги (повторения, новые слова, дни активности) и результаты заданий; личные сессии учеников не раскрываются. |
| `org.reports.never` | hech qachon | никогда |

## Фаза 2 · задача 2B.7 (мост B2B → B2C: скидка после выхода из центра) — на проверку носителю

> Проверить: «shaxsiy» (личный), «chegirma» (скидка), «markazidan chiqdingiz» (вы вышли из центра), «joyingiz tugadi» (место закончилось). Тексты `billing.offer` (TWA и бот) уже проверялись в 2A.2.

### Бот (`lang/uz/billing.php`, блок `offer_dm`)

| Ключ | uz | ru |
|---|---|---|
| `billing.offer_dm.text` | Siz «:organization» markazidan chiqdingiz. Shaxsiy Muhrla Pro birinchi oyga :pct% chegirma bilan — :date gacha.\nTo'lov usulini tanlang: | Вы покинули центр «:organization». Личный Muhrla Pro со скидкой :pct% на первый месяц — до :date.\nВыберите способ оплаты: |
| `billing.offer_dm.text_generic` (центр удалён) | Markazdagi joyingiz tugadi. Shaxsiy Muhrla Pro birinchi oyga :pct% chegirma bilan — :date gacha.\nTo'lov usulini tanlang: | Ваше место в центре закончилось. Личный Muhrla Pro со скидкой :pct% на первый месяц — до :date.\nВыберите способ оплаты: |

## Фаза 2 · задача 2C.1 (рефералка: «Пригласить друга») — на проверку носителю

> Проверить: «taklif qilish» (пригласить), «havola» (ссылка), «ulashish» (поделиться), «mukofotlanganlar» (награждены), «shug'ullanayotganlar» (занимаются). Числа подставляются из конфига.

### Бот (`lang/uz/referrals.php`, `lang/uz/bot.php`)

| Ключ | uz | ru |
|---|---|---|
| `referrals.blocked` | Akkauntga kirish cheklangan. Qo'llab-quvvatlash xizmatiga murojaat qiling. | Доступ к аккаунту ограничен. Обратитесь в поддержку. |
| `referrals.invite.text` | Do'stingizni Muhrla'ga taklif qiling — :rule\n\nSizning havolangiz:\n:link | Пригласите друга в Muhrla — :rule\n\nВаша ссылка:\n:link |
| `referrals.invite.rule` (2C.9, черновик) | do'stingiz tanishuvdan o'tib bir kunda :reviews ta kartochkani baholagach hisobga olinadi; :milestones do'st uchun har safar :reward kunlik Pro olasiz. | друг засчитывается, когда пройдёт знакомство и оценит :reviews карточек за день; за :milestones друзей вы получите по :reward дней Pro. |
| `referrals.invite.no_link` | kod :code (havola administrator bot nomini ko'rsatgach paydo bo'ladi) | код :code (ссылка появится, когда администратор укажет имя бота) |
| `referrals.invite.stats` (2C.9, черновик) | Havolangiz orqali kelganlar: :invited · hisobga olinganlar: :counted | Пришли по вашей ссылке: :invited · засчитаны: :counted |
| `referrals.invite.next` (2C.9, черновик) | mukofotga yana :remaining ta do'st kerak (:friends tadan) | до награды ещё :remaining (из :friends) |
| `referrals.invite.share_button` | Havolani ulashish | Поделиться ссылкой |
| `referrals.invite.share_text` | Muhrla'da ingliz tilini o'rganyapman — qo'shiling, Pro'ni birga olamiz! | Учу английский в Muhrla — присоединяйся, получим Pro вместе! |
| `bot.help.private` (новая строка) | Do'stni taklif qilib Pro olish: /invite | Пригласить друга и получить Pro: /invite |

### TWA (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `referrals.title` | Do'stni taklif qilish | Пригласить друга |
| `referrals.link_label` | Sizning havolangiz | Ваша ссылка |
| `referrals.code_label` | Sizning kodingiz | Ваш код |
| `referrals.no_link` | Havola administrator bot nomini ko'rsatgach paydo bo'ladi. Hozircha do'stingizga kodni yuboring: u botda /start ref_{code} deb yozadi. | Ссылка появится, когда администратор укажет имя бота. Пока отправьте другу код: он вводит /start ref_{code} в боте. |
| `referrals.share` | Ulashish | Поделиться |
| `referrals.copy` | Havolani nusxalash | Скопировать ссылку |
| `referrals.share_text` | Muhrla'da ingliz tilini o'rganyapman — qo'shiling, Pro'ni birga olamiz! | Учу английский в Muhrla — присоединяйся, получим Pro вместе! |
| `referrals.counts.invited` | Kelganlar | Пришли |
| `referrals.counts.activated` | Shug'ullanayotganlar | Занимаются |
| `referrals.counts.rewarded` | Mukofotlanganlar | Награждены |
| `referrals.counts.capped` | Mukofot limiti tugadi: yana {count} ta taklif uchun sizga Pro berilmadi, do'stlaringiz o'z mukofotini oldi. | Лимит наград достигнут: за ещё {count} приглашённых вам Pro не начислено, друзья свою награду получили. |
| `referrals.list.title` | Taklif qilinganlar | Приглашённые |
| `referrals.list.empty` | Havolangiz orqali hali hech kim kelmadi. | Пока никто не пришёл по вашей ссылке. |
| `referrals.list.anonymous` | Do'st | Друг |
| `referrals.status.pending` | hali faol emas | ещё не активен |
| `referrals.status.activated` | shug'ullanmoqda | занимается |
| `referrals.status.rewarded` | Pro olindi | Pro получен |

## Фаза 2 · задача 2C.2 (заморозка серии, Pro) — на проверку носителю

> Проверить: «muzlatish» (заморозка серии — термин новый, альтернатива «seriyani saqlash»), «dushanba kuni» (в понедельник), форма «{count} ta muzlatish».

### TWA, карточка серии на экране «Сегодня» и paywall (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `today.streak.freezes` | ❄️ {count} ta muzlatish | ❄️ {count} заморозка / заморозки / заморозок |
| `today.streak.freezes_none` | ❄️ Muzlatish yo'q — yangisi dushanba kuni | ❄️ Заморозок нет — новая в понедельник |
| `today.streak.frozen_yesterday` | Kechagi kun muzlatildi — seriya saqlandi | Вчерашний день заморожен — серия сохранена |
| `today.streak.freeze_teaser` | ❄️ Seriyani muzlatish — Pro'da | ❄️ Заморозки серии — в Pro |
| `paywall.lead_streak_freeze` | Seriyani muzlatish — Pro'da: o'tkazib yuborilgan kun seriyani uzmaydi, 2 tagacha muzlatish, har hafta +1. | Заморозка серии — в Pro: пропущенный день не обрывает серию, до 2 заморозок, +1 каждую неделю. |

## Фаза 2 · задача 2D.4 (пробный тест IELTS / SAT, Pro) — на проверку носителю

> Проверить: «Sinov testi» (пробный тест; альтернатива «Mashq imtihoni»), формулировку процентиля «… natijalarining {percentile}% idan yaxshi yoki teng» и «Javobsiz» (без ответа).

### TWA, страница курса, экран экзамена/результата, paywall (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `exam.mock_header` | Sinov testi | Пробный тест |
| `exam.mock_closed_title` | Vaqt tugadi | Время вышло |
| `result.mock_title` | Sinov testi natijalari | Итоги пробного теста |
| `result.mock_score` | {total} tadan {correct} ta · {percent}% | {correct} из {total} · {percent}% |
| `result.mock_unanswered` | Javobsiz: {count} | Без ответа: {count} |
| `result.mock_percentile` | So'nggi 90 kundagi ushbu kurs natijalarining {percentile}% idan yaxshi yoki teng | Лучше или наравне с {percentile}% результатов по этому курсу за 90 дней |
| `result.mock_first` | So'nggi 90 kunda ushbu kurs bo'yicha birinchi natija — hozircha solishtirish uchun natija yo'q | Первый результат по этому курсу за 90 дней — сравнить пока не с чем |
| `result.mock_attempts` | Solishtirilgan urinishlar: {count} | Попыток в сравнении: {count} |
| `result.mock_again` | Kurslarga | К курсам |
| `course.mock_exam` | Sinov testi | Пробный тест |
| `course.mock_exam_hint.one` | Kursdan {count} ta so'z · {minutes} daqiqa · natija foizda va boshqalar bilan taqqoslash | {count} слово курса · {minutes} мин · результат в процентах и сравнение с другими |
| `course.mock_exam_hint.few` | _(в uz этой формы нет — используется `other`)_ | {count} слова курса · {minutes} мин · результат в процентах и сравнение с другими |
| `course.mock_exam_hint.many` | _(в uz этой формы нет — используется `other`)_ | {count} слов курса · {minutes} мин · результат в процентах и сравнение с другими |
| `course.mock_exam_hint.other` | Kursdan {count} ta so'z · {minutes} daqiqa · natija foizda va boshqalar bilan taqqoslash | {count} слова курса · {minutes} мин · результат в процентах и сравнение с другими |
| `paywall.lead_exam_simulator` | IELTS va SAT sinov testlari — Pro'da: 20 daqiqada kursdan 40 ta so'z, natija foizda va boshqalar bilan taqqoslash. | Пробные тесты IELTS и SAT — в Pro: 40 слов курса за 20 минут, результат в процентах и сравнение с другими. |
| `error.code.exam_simulator_pro_required` | Sinov testlari Pro'da mavjud. | Пробные тесты доступны в Pro. |
| `error.code.course_not_exam` | Bu kursda sinov testi yo'q. | У этого курса нет пробного теста. |
| `error.code.not_enough_words` | Kursda test uchun hozircha so'zlar juda kam. | В курсе пока слишком мало слов для теста. |
| `error.code.not_enough_distractors` | Kursda javob variantlari uchun so'zlar yetarli emas. | В курсе не хватает слов для вариантов ответа. |

## Фаза 2 · задача 2C.3 (лиги) — на проверку носителю

> Проверить: названия лиг (Bronza / Kumush / Oltin / Platina / Olmos), «ko'tarilish zonasi» (зона повышения), «tushish zonasi» (зона понижения), «xavfsiz zona», форму «{members} tadan {rank}-o'rin» (N-е место из M) и «{count} ochko».

### Бот, ЛС с итогами недели (`lang/uz/leagues.php`)

| Ключ | uz | ru |
|---|---|---|
| `leagues.tiers.bronze` | Bronza | Бронза |
| `leagues.tiers.silver` | Kumush | Серебро |
| `leagues.tiers.gold` | Oltin | Золото |
| `leagues.tiers.platinum` | Platina | Платина |
| `leagues.tiers.diamond` | Olmos | Алмаз |
| `leagues.result.promoted` | 🏆 «:tier» ligasida hafta yakuni: siz :points ochko bilan :rank-o'rinni egalladingiz va «:next_tier» ligasiga o'tdingiz! Tabriklaymiz! | 🏆 Итоги недели в лиге «:tier»: вы заняли :rank-е место с :points очками и переходите в лигу «:next_tier»! Поздравляем! |
| `leagues.result.stayed` | 🏅 «:tier» ligasida hafta yakuni: siz :points ochko bilan :rank-o'rinni egalladingiz va «:tier» ligasida qolasiz. Bu hafta — yuqoriroq! | 🏅 Итоги недели в лиге «:tier»: вы заняли :rank-е место с :points очками и остаётесь в лиге «:tier». На этой неделе — выше! |
| `leagues.result.demoted` | 📉 «:tier» ligasida hafta yakuni: :rank-o'rin, :points ochko — bu hafta siz «:next_tier» ligasidasiz. Kuniga bir-ikki mashg'ulot sizni yana yuqoriga qaytaradi. | 📉 Итоги недели в лиге «:tier»: :rank-е место, :points очков — на этой неделе вы в лиге «:next_tier». Пара тренировок в день вернут вас наверх. |
| `leagues.open_button` | Ligani ochish | Открыть лигу |

### TWA, экран «Лига», строка на «Сегодня», настройки (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `league.title` | Liga | Лига |
| `league.tier.bronze` | Bronza | Бронза |
| `league.tier.silver` | Kumush | Серебро |
| `league.tier.gold` | Oltin | Золото |
| `league.tier.platinum` | Platina | Платина |
| `league.tier.diamond` | Olmos | Алмаз |
| `league.week` | Hafta {from} – {to} | Неделя {from} – {to} |
| `league.closes` | Hafta yakuni — {when} | Итоги недели — {when} |
| `league.rules` | Guruhlar {capacity} kishigacha. Top-{promote} yuqoriga ko'tariladi, oxirgi {demote} tasi pastga tushadi. Ballar: takrorlashlar, to'g'ri javoblar, yangi so'zlar (×2), bajarilgan kunlik maqsad (+10). | Группы до {capacity} человек. Топ-{promote} переходят выше, последние {demote} — ниже. Баллы: повторения, верные ответы, новые слова (×2), выполненная цель дня (+10). |
| `league.disabled` | Ligalar hozir o'chirilgan. | Лиги сейчас выключены. |
| `league.opted_out` | Siz ligalardan chiqdingiz. Ularni sozlamalarda qayta yoqish mumkin. | Вы вышли из лиг. Включить их снова можно в настройках. |
| `league.not_placed` | Bu hafta siz hali guruhda emassiz: bir nechta kartochkani takrorlang — va siz ligadasiz. | На этой неделе вы ещё не в группе: повторите несколько карточек — и вы в лиге. |
| `league.my_place` | {members} tadan {rank}-o'rin | {rank}-е место из {members} |
| `league.zone.promotion` | Ko'tarilish zonasi | Зона повышения |
| `league.zone.safe` | Xavfsiz zona | Безопасная зона |
| `league.zone.demotion` | Tushish zonasi | Зона понижения |
| `league.to_promote` | Ko'tarilish zonasigacha: {points} | До зоны повышения: {points} |
| `league.to_safety` | Xavfsiz zonagacha: {points} | До безопасной зоны: {points} |
| `league.top_tier` | Bu eng yuqori liga — shunday davom eting! | Это высшая лига — так держать! |
| `league.standings` | Guruh jadvali | Таблица группы |
| `league.anonymous` | O'quvchi | Ученик |
| `league.you` | siz | вы |
| `league.last_week` | O'tgan hafta | Прошлая неделя |
| `league.last.promoted` | {tier}: {rank}-o'rin, {points} — ko'tarilish! | {tier}: {rank}-е место, {points} — повышение! |
| `league.last.stayed` | {tier}: {rank}-o'rin, {points} — ligada qoldingiz | {tier}: {rank}-е место, {points} — остались в лиге |
| `league.last.demoted` | {tier}: {rank}-o'rin, {points} — tushish | {tier}: {rank}-е место, {points} — понижение |
| `league.settings.open` | Liga sozlamalari | Настройки лиг |
| `settings.leagues.hint` | Ligalardan chiqish keyingi haftadan boshlab amal qiladi: joriy hafta o'zgarishsiz qoladi. Ligalarni istalgan vaqtda qayta yoqish mumkin. | Выход из лиг действует со следующей недели: текущая неделя остаётся как есть. Включить лиги обратно можно в любой момент. |

## Фаза 2 · задача 2C.5 (друзья и вызовы) — на проверку носителю

> Проверить: «do'st» (друг), «musobaqa» (вызов/соревнование), «taklif» (приглашение), «qabul qilish / rad etish» (принять / отклонить), «seriya» (серия), «durang» (ничья), «g'alaba / mag'lubiyat» (победа / поражение).

### Бот (`lang/uz/friends.php`)

| Ключ | uz | ru |
|---|---|---|
| `friends.anonymous` | Tanishingiz | Ваш знакомый |
| `friends.offer.text` | :name'ning taklif havolasini ochdingiz. :name'ga do'stlik so'rovini yuboraylikmi?\n\nDo'stlar bir-birining seriyasini va o'rganilgan so'zlar sonini ko'radi va musobaqa tashlashi mumkin: hafta davomida kim ko'proq takrorlaydi. | Вы открыли ссылку-приглашение от :name. Отправить :name запрос в друзья?\n\nДрузья видят серию и число выученных слов друг друга и могут бросать вызовы: кто больше повторит за неделю. |
| `friends.offer.send` | So'rov yuborish | Отправить запрос |
| `friends.offer.add` | Do'stlarga qo'shish | Добавить в друзья |
| `friends.offer.skip` | Hozir emas | Не сейчас |
| `friends.incoming.text` | :name sizni Muhrla'da do'st sifatida qo'shmoqchi. | :name хочет добавить вас в друзья в Muhrla. |
| `friends.incoming.accept` | Qabul qilish | Принять |
| `friends.incoming.decline` | Rad etish | Отклонить |
| `friends.request_sent` | So'rov yuborildi: :name. Qabul qilishsa, xabar beramiz. | Запрос отправлен: :name. Мы сообщим, когда его примут. |
| `friends.already_sent` | Siz :name'ga allaqachon so'rov yuborgansiz — javob kutilmoqda. | Вы уже отправили запрос :name — ждём ответа. |
| `friends.skipped` | Xo'p, so'rov yuborilmadi. | Хорошо, запрос не отправлен. |
| `friends.accepted` | Tayyor: endi siz va :name do'stsiz. Do'stlar ro'yxati Muhrla ilovasida. | Готово: вы с :name теперь друзья. Список друзей — в приложении Muhrla. |
| `friends.declined` | Xo'p, taklif rad etildi. | Хорошо, приглашение отклонено. |
| `friends.already` | Siz va :name allaqachon do'stsiz. | Вы с :name уже друзья. |
| `friends.errors.invalid_link` | Havola yaroqsiz yoki eskirgan. | Ссылка недействительна или устарела. |
| `friends.errors.friendship_self` | Bu sizning o'z havolangiz. Uni do'stingizga yuboring. | Это ваша собственная ссылка. Отправьте её другу. |
| `friends.errors.friend_unavailable` | Bu havola mavjud emas. | Эта ссылка недоступна. |
| `friends.errors.friend_blocked` | Bu havola mavjud emas. | Эта ссылка недоступна. |
| `friends.errors.friendship_not_found` | Bu taklif endi amal qilmaydi. | Это приглашение больше не действует. |
| `friends.errors.not_recipient` | Taklifga faqat taklif qilingan kishi javob bera oladi. | Ответить на приглашение может только тот, кого пригласили. |
| `friends.errors.friend_limit` | Sizda do'stlar soni allaqachon maksimal. | У вас уже максимальное число друзей. |
| `friends.errors.friend_limit_other` | Do'stingizda do'stlar soni allaqachon maksimal. | У вашего друга уже максимальное число друзей. |
| `friends.errors.generic` | Bajarib bo'lmadi. Keyinroq urinib ko'ring. | Не получилось. Попробуйте позже. |
| `friends.metric.reviews` | ko'proq kartochka takrorlaydi | больше повторит карточек |
| `friends.metric.new_words` | ko'proq yangi so'z o'rganadi | выучит больше новых слов |
| `friends.dm.friend_accepted` | :name taklifingizni qabul qildi: endi siz do'stsiz! | :name принял(а) ваше приглашение: теперь вы друзья! |
| `friends.dm.challenge_proposed` | :name sizga musobaqa tashlamoqda: :days kun ichida kim :metric? Qabul qilsangiz, musobaqa ertaga boshlanadi. | :name бросает вам вызов: кто :metric за :days дн.? Если примете, вызов начнётся завтра. |
| `friends.dm.challenge_accepted` | :name musobaqangizni qabul qildi! Boshlanishi — :starts, tugashi — :ends. | :name принял(а) ваш вызов! Старт — :starts, финиш — :ends. |
| `friends.dm.challenge_won` | :name bilan musobaqa yakunlandi: siz g'olibsiz! Hisob :mine : :theirs. | Вызов с :name завершён: вы победили! Счёт :mine : :theirs. |
| `friends.dm.challenge_lost` | :name bilan musobaqa yakunlandi: :name g'alaba qozondi. Hisob :mine : :theirs. Qayta bellashuv — ilovada! | Вызов с :name завершён: победил(а) :name. Счёт :mine : :theirs. Реванш — в приложении! |
| `friends.dm.challenge_draw` | :name bilan musobaqa durang bilan tugadi: :mine : :theirs. | Вызов с :name завершён вничью: :mine : :theirs. |
| `friends.dm.button` | Muhrla ilovasini ochish | Открыть Muhrla |
| `friends.challenge.accept` | Musobaqani qabul qilish | Принять вызов |
| `friends.challenge.decline` | Rad etish | Отклонить |
| `friends.challenge.accepted` | Musobaqa qabul qilindi! Boshlanishi — :starts, tugashi — :ends. | Вызов принят! Старт — :starts, финиш — :ends. |
| `friends.challenge.declined` | Xo'p, musobaqa rad etildi. | Хорошо, вызов отклонён. |
| `friends.challenge.errors.challenge_not_found` | Bu musobaqa endi amal qilmaydi. | Этот вызов больше не действует. |
| `friends.challenge.errors.challenge_closed` | Bu musobaqa endi amal qilmaydi. | Этот вызов больше не действует. |
| `friends.challenge.errors.not_opponent` | Musobaqaga faqat unga yo'llangan kishi javob bera oladi. | Ответить на вызов может только тот, кому он адресован. |
| `friends.challenge.errors.not_friends` | Musobaqani faqat do'stga tashlash mumkin. | Вызов можно бросить только другу. |
| `friends.challenge.errors.generic` | Bajarib bo'lmadi. Keyinroq urinib ko'ring. | Не получилось. Попробуйте позже. |

## Фаза 2 · задача 2D.2 (типы упражнений) — на проверку носителю

### TWA (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `friends.open` | Do'stlar va musobaqalar | Друзья и вызовы |
| `friends.title` | Do'stlar | Друзья |
| `friends.invite.title` | Do'stlikka taklif qilish | Пригласить в друзья |
| `friends.invite.hint` | Do'stingiz havolani botda ochib, do'stlikni tasdiqlaydi. Do'stlar bir-birining seriyasini va o'rganilgan so'zlar sonini ko'radi va musobaqa tashlashi mumkin. | Друг откроет ссылку в боте и подтвердит дружбу. Друзья видят серию и число выученных слов друг друга и могут бросать вызовы. |
| `friends.invite.share` | Havolani ulashish | Поделиться ссылкой |
| `friends.invite.share_text` | Muhrla'da do'st bo'laylik: seriyalarni solishtirib, musobaqa o'tkazamiz! | Давай дружить в Muhrla: сравним серии и устроим вызов! |
| `friends.invite.no_link` | Administrator bot nomini ko'rsatgach, havola paydo bo'ladi. | Ссылка появится, когда администратор укажет имя бота. |
| `friends.incoming.title` | Kiruvchi takliflar | Входящие приглашения |
| `friends.outgoing.title` | Javob kutilmoqda | Ждут ответа |
| `friends.outgoing.cancel` | Bekor qilish | Отменить |
| `friends.list.title` | Mening do'stlarim | Мои друзья |
| `friends.list.empty` | Hozircha do'stlar yo'q. Havolani tanishingizga yuboring. | Пока нет друзей. Отправьте ссылку знакомому. |
| `friends.list.count` | {count} / {limit} | {count} из {limit} |
| `friends.list.anonymous` | Do'st | Друг |
| `friends.list.words` | {count} ta so'z | {count} слово / слова / слов |
| `friends.list.remove` | Do'stlikdan chiqarish: {name} | Удалить из друзей: {name} |
| `friends.list.remove_confirm` | {name} do'stlikdan chiqarilsinmi? Shu do'st bilan tugallanmagan musobaqa bekor qilinadi. | Удалить {name} из друзей? Незавершённый вызов с этим другом отменится. |
| `friends.list.remove_yes` | Ha, chiqarish | Да, удалить |
| `friends.list.remove_no` | Bekor qilish | Отмена |
| `friends.challenge.title` | Musobaqalar | Вызовы |
| `friends.challenge.new` | Musobaqa tashlash: {name} | Бросить вызов: {name} |
| `friends.challenge.pick` | {days} kunda kim ko'proq? | Кто больше за {days} дн.? |
| `friends.challenge.metric.reviews` | Ko'proq kartochka takrorlaydi | Повторит карточек |
| `friends.challenge.metric.new_words` | Ko'proq yangi so'z o'rganadi | Выучит новых слов |
| `friends.challenge.cancel` | Bekor qilish | Отмена |
| `friends.challenge.empty` | Hozircha musobaqalar yo'q. | Вызовов пока нет. |
| `friends.challenge.finished_title` | Yakunlanganlar | Завершённые |
| `friends.challenge.with` | {name} bilan | с {name} |
| `friends.challenge.score` | {mine} : {theirs} | {mine} : {theirs} |
| `friends.challenge.period` | {from} — {to} | {from} — {to} |
| `friends.challenge.status.pending_sent` | do'st javobini kutyapmiz | ждём ответа друга |
| `friends.challenge.status.pending_received` | sizga musobaqa tashlandi | вам бросили вызов |
| `friends.challenge.status.active` | davom etmoqda | идёт |
| `friends.challenge.status.finished` | yakunlandi | завершён |
| `friends.challenge.status.declined` | rad etildi | отклонён |
| `friends.challenge.status.expired` | vaqtida qabul qilinmadi | не принят вовремя |
| `friends.challenge.status.canceled` | bekor qilindi | отменён |
| `friends.challenge.result.won` | g'alaba | победа |
| `friends.challenge.result.lost` | mag'lubiyat | поражение |
| `friends.challenge.result.draw` | durang | ничья |
| `error.code.friendship_self` | O'zingiz bilan do'st bo'lib bo'lmaydi. | Нельзя дружить с самим собой. |
| `error.code.friend_unavailable` | Bu foydalanuvchi mavjud emas. | Этот пользователь недоступен. |
| `error.code.friendship_not_found` | Bu taklif yoki do'stlik endi amal qilmaydi. | Это приглашение или дружба больше не действует. |
| `error.code.not_recipient` | Taklifga faqat taklif qilingan kishi javob bera oladi. | Ответить на приглашение может только тот, кого пригласили. |
| `error.code.friend_limit` | Sizda do'stlar soni allaqachon maksimal. | У вас уже максимальное число друзей. |
| `error.code.friend_limit_other` | Do'stingizda do'stlar soni allaqachon maksimal. | У вашего друга уже максимальное число друзей. |
| `error.code.friend_blocked` | Bu foydalanuvchi mavjud emas. | Этот пользователь недоступен. |
| `error.code.challenge_not_found` | Bu musobaqa endi amal qilmaydi. | Этот вызов больше не действует. |
| `error.code.not_friends` | Musobaqani faqat do'stga tashlash mumkin. | Вызов можно бросить только другу. |
| `error.code.challenge_exists` | Bu do'st bilan tugallanmagan musobaqa bor. | С этим другом уже есть незавершённый вызов. |
| `error.code.challenge_invalid` | Bunday musobaqani yaratib bo'lmaydi. | Такой вызов создать нельзя. |
| `error.code.not_opponent` | Musobaqaga faqat unga yo'llangan kishi javob bera oladi. | Ответить на вызов может только тот, кому он адресован. |
| `error.code.challenge_closed` | Bu musobaqa endi amal qilmaydi. | Этот вызов больше не действует. |

| `exercise.reverse.title` | Inglizcha so'zni tanlang | Выберите английское слово |
| `exercise.audio.title` | Nimani eshitdingiz? | Что вы услышали? |
| `exercise.audio.play` | Yana eshitish | Прослушать ещё раз |
| `exercise.spelling.title` | So'zni inglizcha yozing | Напишите слово по-английски |
| `exercise.gap_fill.title` | Bo'sh joyni to'ldiring | Заполните пропуск |
| `exercise.input.placeholder` | Javobingiz | Ваш ответ |
| `exercise.answer_length` | Harflar: {count} | Букв: {count} |
| `exercise.check` | Tekshirish | Проверить |
| `exercise.skip` | Bilmayman | Не знаю |
| `exercise.verdict.correct` | To'g'ri! | Верно! |
| `exercise.verdict.close` | Deyarli! | Почти! |
| `exercise.verdict.wrong` | Noto'g'ri | Неверно |
| `exercise.continue` | Keyingisi | Дальше |
| `settings.exercises` | Mashqlar | Упражнения |
| `settings.exercises.reverse` | Tarjima → so'z | Перевод → слово |
| `settings.exercises.audio` | Eshitib | На слух |
| `settings.exercises.spelling` | So'zni yozish | Написание слова |
| `settings.exercises.gap_fill` | Misoldagi bo'sh joy | Пропуск в примере |
| `error.code.exercise_mismatch` | Topshiriq yangilandi. Qayta urinib ko'ring. | Задание обновилось. Попробуйте ещё раз. |
| `error.code.answer_not_accepted` | Bu kartochka ekranda baholanadi. Ekranni yangilang. | Эта карточка оценивается на экране. Обновите экран. |
| `error.code.quality_not_accepted` | Bu kartochkani server tekshiradi. Ekranni yangilang. | Эту карточку проверяет сервер. Обновите экран. |
| `error.code.exercise_pro_required` | Yozma mashqlar Pro'da mavjud. | Письменные упражнения доступны в Pro. |

## Фаза 2 · задача 2C.4 (достижения и шеринг) — на проверку носителю

> Проверить: «yutuq» (достижение), «seriya» (серия), «liga g'olibi» (победитель лиги), «ulashish» (поделиться); тексты попадают и на PNG-карточку (шрифт Noto Sans), поэтому лучше короче: заголовок — одна-две строки, описание — до ~45 знаков.

### Бот и карточка (`lang/uz/achievements.php`)

| Ключ | uz | ru |
|---|---|---|
| `achievements.items.first_session.title` | Birinchi qadam | Первый шаг |
| `achievements.items.first_session.description` | Birinchi baholangan kartochka | Первая оценённая карточка |
| `achievements.items.streak_7.title` | 7 kunlik seriya | Серия 7 дней |
| `achievements.items.streak_7.description` | Bir hafta tanaffussiz mashq | Неделя занятий без пропусков |
| `achievements.items.streak_30.title` | 30 kunlik seriya | Серия 30 дней |
| `achievements.items.streak_30.description` | Bir oy tanaffussiz mashq | Месяц занятий без пропусков |
| `achievements.items.streak_100.title` | 100 kunlik seriya | Серия 100 дней |
| `achievements.items.streak_100.description` | Ketma-ket yuz kun — mustahkam odat | Сто дней подряд — железная привычка |
| `achievements.items.words_100.title` | 100 ta so'z | 100 слов |
| `achievements.items.words_100.description` | 100 ta so'z o'rganildi | Выучено 100 слов |
| `achievements.items.words_500.title` | 500 ta so'z | 500 слов |
| `achievements.items.words_500.description` | 500 ta so'z o'rganildi | Выучено 500 слов |
| `achievements.items.words_1000.title` | 1000 ta so'z | 1000 слов |
| `achievements.items.words_1000.description` | 1000 ta so'z o'rganildi | Выучено 1000 слов |
| `achievements.items.league_top1.title` | Liga g'olibi | Победитель лиги |
| `achievements.items.league_top1.description` | Haftada liga guruhida birinchi o'rin | Первое место в группе лиги за неделю |
| `achievements.items.first_friend.title` | Birinchi do'st | Первый друг |
| `achievements.items.first_friend.description` | Muhrla'da birinchi do'st paydo bo'ldi | Появился первый друг в Muhrla |
| `achievements.card.label` | Yutuq | Достижение |
| `achievements.card.tagline` | Telegramda ingliz tilini o'rganamiz | Учим английский в Telegram |
| `achievements.card.invite.label` | Taklif | Приглашение |
| `achievements.card.invite.title` | Telegramda ingliz tilini o'rganamiz | Учим английский в Telegram |
| `achievements.card.invite.description` | Birinchi :trial Pro bepul | Первые :trial Pro бесплатно |
| `achievements.card.invite.description_plain` | Har kuni so'zlar, darslar va o'yin | Слова, уроки и игра каждый день |
| `achievements.caption` | 🏆 Yangi yutuq: :title<br>:description<br><br>Do'stlaringiz bilan ulashing — bu xabarni uzating yoki pastdagi tugmani bosing. | 🏆 Новое достижение: :title<br>:description<br><br>Поделитесь им с друзьями — перешлите это сообщение или нажмите кнопку ниже. |
| `achievements.caption_no_link` | 🏆 Yangi yutuq: :title<br>:description<br><br>Maqtanish uchun bu xabarni do'stlaringizga uzating. | 🏆 Новое достижение: :title<br>:description<br><br>Перешлите это сообщение друзьям, чтобы похвастаться. |
| `achievements.share_button` | Ulashish | Поделиться |
| `achievements.share_text` | Men Muhrla'da «:title» yutug'ini oldim! Telegramda ingliz tilini o'rganamiz. | Я получил(а) достижение «:title» в Muhrla! Учим английский в Telegram. |

### TWA, экран «Достижения» (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `achievements.title` | Yutuqlar | Достижения |
| `achievements.summary` | {total} tadan {unlocked} tasi olindi | Получено {unlocked} из {total} |
| `achievements.locked` | Hali olinmagan | Ещё не получено |
| `achievements.unlocked_on` | {date} da olindi | Получено {date} |
| `achievements.progress` | {target} tadan {current} tasi | {current} из {target} |
| `achievements.share` | Ulashish | Поделиться |
| `achievements.shared` | Siz allaqachon ulashgansiz | Вы уже поделились |
| `achievements.empty_hint` | Har kuni mashq qiling — yutuqlar o'zi paydo bo'ladi. | Занимайтесь каждый день — достижения появятся сами. |

## Фаза 2 · задача 2R.10 (заголовки своей колоды) — на проверку носителю

> Проверить: «Mening lug'atim» (Моя колода; альтернативы «Mening to'plamim», «Mening kartochkalarim»), «:n-qism» (Часть :n).

### TWA, страница своей колоды (`lang/uz/decks.php`)

| Ключ | uz | ru |
|---|---|---|
| `decks.stage` | Mening lug'atim | Моя колода |
| `decks.part` | :n-qism | Часть :n |

## Редизайн 2026-10-28 · 17.1 основа TWA (навигация, профиль) — на проверку носителю

> Проверить: названия вкладок «Asosiy» (Главная), «Reyting» (Рейтинг); «Bepul tarif» (бесплатный тариф; в старых строках — «Free tarif»); порядок слов в «Pro {date} gacha» / «Pro muddatsiz» / «Markaz bergan Pro»; «musobaqa» (вызов); тексты списка возможностей Pro (`benefits.*`).

### TWA, общие подписи, нижняя навигация, экран «Профиль», возможности Pro (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `common.copied` | Nusxalandi | Скопировано |
| `common.saved` | Saqlandi | Сохранено |
| `nav.today` | Asosiy | Главная |
| `nav.courses` | Kurslar | Курсы |
| `nav.rating` | Reyting | Рейтинг |
| `nav.profile` | Profil | Профиль |
| `profile.anonymous` | O'quvchi | Ученик |
| `profile.chip.free` | Free | Free |
| `profile.chip.pro` | Pro | Pro |
| `profile.plan.pro_until` | Pro {date} gacha | Pro до {date} |
| `profile.plan.pro_forever` | Pro muddatsiz | Pro без срока |
| `profile.plan.pro_center` | Markaz bergan Pro | Pro от центра |
| `profile.plan.free_short.one` | kuniga {count} ta yangi so'z | {count} новое слово в день |
| `profile.plan.free_short.few` | _(в uz этой формы нет — используется `other`)_ | {count} новых слова в день |
| `profile.plan.free_short.many` | _(в uz этой формы нет — используется `other`)_ | {count} новых слов в день |
| `profile.plan.free_short.other` | kuniga {count} ta yangi so'z | {count} новых слова в день |
| `profile.plan.free_plain` | Bepul tarif | Бесплатный тариф |
| `profile.pro.title` | Kunlik limitsiz o'rganing | Учитесь без дневного лимита |
| `profile.pro.text` | Cheklovsiz yangi so'zlar, o'z to'plamlaringiz, IELTS va SAT sinov testlari, seriyani muzlatish. | Новые слова без ограничений, свои колоды, пробные тесты IELTS и SAT, заморозки серии. |
| `profile.pro.more` | Pro haqida batafsil | Подробнее о Pro |
| `profile.friends` | Do'stlar va musobaqalar | Друзья и соревнования |
| `profile.referrals.hint` | Sizga va do'stingizga — bepul Pro | Вам и другу — Pro бесплатно |
| `profile.support` | Yordam kerakmi? Yozing: | Нужна помощь? Напишите: |
| `benefits.new_words` | Yangi so'zlar kunlik limitsiz | Новые слова без дневного лимита |
| `benefits.exercises` | So'zni yozish va misollardagi bo'sh joylar | Написание слова и пропуски в примерах |
| `benefits.decks` | 2000 tadan so'zli 20 tagacha o'z to'plamlaringiz | До 20 своих колод по 2000 слов |
| `benefits.freezes` | Seriyani muzlatish: o'tkazib yuborilgan kun seriyani uzmaydi | Заморозки серии: пропуск дня не обрывает серию |
| `benefits.mock_exams` | IELTS va SAT sinov testlari | Пробные тесты IELTS и SAT |

## Редизайн 2026-10-28 · лендинг и описание Pro — на проверку носителю

> Публичный лендинг `/uz` и описание счёта Telegram Stars. Из Pro убрана «подробная статистика» (такой функции в коде нет);
> перечислено то, что Pro реально открывает: новые слова без дневного лимита, упражнения «So'zni yozish» и «Misoldagi bo'sh joy»,
> свои колоды (Free — 1 колода до 50 слов, Pro — до 20 по 2000), заморозки серии, пробные тесты IELTS и SAT.
> Названия функций те же, что в мини-приложении (`settings.exercises.*`, `paywall.lead_*`). Изменённые значения прежних ключей
> (`landing.pricing.pro.features.1-3`, `billing.stars.invoice.description_*`) обновлены в таблицах выше; здесь — только новые ключи.
> Telegram ограничивает `description` счёта 255 символами — длину строк проверяет тест `tests/Feature/ProCopyTest.php`.

### Лендинг (`lang/uz/landing.php`)

| Ключ | uz | ru |
|---|---|---|
| `landing.pricing.pro.features.5` | IELTS va SAT sinov testlari | Пробные тесты IELTS и SAT |
| `landing.pricing.subtitle_open` | Bepul boshlang. Pro - ko'proq istaganingizda. | Начните бесплатно. Pro — когда захочется больше. |
| `landing.pricing.pro.price` | Boshlang'ich narx - oyiga :price | от :price в месяц |
| `landing.pricing.pro.price_stars` | yoki Telegram Stars orqali :price | или :price через Telegram Stars |
| `landing.pricing.pro.note_open` | Pro'ni botda /pro buyrug'i orqali yoki mini-ilovada rasmiylashtirishingiz mumkin. | Оформить Pro можно в боте командой /pro или в мини-приложении. |

`landing.pricing.subtitle_open`, `pro.price*`, `pro.note_open` показываются, когда Pro уже продаётся (`BILLING_PAYWALL_MODE=purchase`, включён хотя бы один способ оплаты и задана цена); пока не продаётся — прежние `subtitle`, бейдж `soon` и `pro.note`. `:price` — готовая цена: «29 000 so'm» (так же, как `billing.currency.UZS`) или «150 ⭐». Проверить: «Boshlang'ich narx - oyiga …» (в ru «от … в месяц»; естественнее было бы «oyiga … dan», но падежное окончание нельзя приклеить к подставляемой цене, особенно к «⭐»), «rasmiylashtirishingiz mumkin» (можно оформить).

### Лендинг, первый экран: макет приложения (`lang/uz/landing.php`, блок `hero.mockup`)

> Декоративная «картинка» (телефон, нарисованный HTML и CSS) рядом с заголовком: карточка слова мини-приложения и три кнопки оценки.
> Оценки — по словарю docs/14 §8 («Не помню · Помню · Легко» / «Eslay olmadim · Esladim · Oson»), как в мини-приложении после редизайна.
> `word`, `ipa`, `example`, `progress` одинаковы в обоих языках (английское слово, транскрипция, пример, счётчик «7 / 20»).

| Ключ | uz | ru |
|---|---|---|
| `landing.hero.mockup.progress` | 7 / 20 | 7 / 20 |
| `landing.hero.mockup.chip` | Yangi so'z | Новое слово |
| `landing.hero.mockup.word` | breakfast | breakfast |
| `landing.hero.mockup.ipa` | /ˈbrekfəst/ | /ˈbrekfəst/ |
| `landing.hero.mockup.translation` | nonushta | завтрак |
| `landing.hero.mockup.example` | I have breakfast at eight. | I have breakfast at eight. |
| `landing.hero.mockup.question` | So'zni qanchalik yaxshi eslaysiz? | Насколько хорошо вы помните слово? |
| `landing.hero.mockup.grade.forgot` | Eslay olmadim | Не помню |
| `landing.hero.mockup.grade.remembered` | Esladim | Помню |
| `landing.hero.mockup.grade.easy` | Oson | Легко |

Проверить: «Eslay olmadim» (не помню; кнопка узкая — в две строки допустимо), «Esladim» (помню), «Oson» (легко), «So'zni qanchalik yaxshi eslaysiz?» (обращение на «Siz»).

## Редизайн 2026-10-28 · 17.4 курсы и колоды — на проверку носителю

> Проверить: «Asosiy qilish» / «Asosiy kurs» / «Asosiy to'plam» (сделать основным / основной курс / основная колода — термины docs/14 §8, вместо «Tanlash» / «Faol»); «Davom etish: {number}-dars» (Продолжить: урок N); форму «{total} ta so'zdan {done} tasi» («{done} из {total} слов»); «Testni boshlash» (Начать тест).
> Значения изменены в строках таблицы «TWA» выше: `catalog.choose`, `catalog.active`, `decks.limit`, `decks.new.submit`. Ключи `course.back` («← К курсам» убрана, «Назад» — системная кнопка Telegram) и `decks.edit.words` (заменён на `decks.words_title`) удалены.

### TWA, каталог, экран курса, «Мои колоды», экран колоды (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `catalog.hint` | Kunlik mashg'ulot uchun yangi so'zlar asosiy kursdan olinadi | Новые слова для ежедневного занятия берутся из основного курса |
| `catalog.open_lessons` | Darslarni ochish | Открыть уроки |
| `course.continue` | Davom etish: {stage}-modul, {number}-dars | Продолжить: модуль {stage}, урок {number} |
| `course.all_done` | Kursning barcha darslari tugallandi | Все уроки курса пройдены |
| `course.choose_hint` | Kunlik mashg'ulotdagi yangi so'zlar shu kursdan bo'ladi | Новые слова в ежедневном занятии будут из этого курса |
| `course.lesson_words.one` | {total} ta so'zdan {done} tasi | {done} из {total} слова |
| `course.lesson_words.few` | _(в uz этой формы нет — используется `other`)_ | {done} из {total} слов |
| `course.lesson_words.many` | _(в uz этой формы нет — используется `other`)_ | {done} из {total} слов |
| `course.lesson_words.other` | {total} ta so'zdan {done} tasi | {done} из {total} слова |
| `course.mock_exam_start` | Testni boshlash | Начать тест |
| `decks.choose` | Asosiy qilish | Сделать основной |
| `decks.active` | Asosiy to'plam | Основная колода |
| `decks.words_title` | So'zlar ({count}) | Слова ({count}) |
| `decks.edit.format.label` | Format | Формат |

## Редизайн 2026-10-28 · 17.2 Главная и итог — на проверку носителю

> Проверить: «Salom, {name}!» (приветствие на «Главной»); «Mashg'ulotni boshlash» / «Mashg'ulotni davom ettirish» (начать / продолжить занятие, «mashg'ulot» — по словарю docs/14 §8); «kun ketma-ket» (дней подряд); «Haftalik liga» (лига недели); «Asosiy kurs tanlanmagan» (основной курс не выбран); порядок слов в «{members} tadan {rank}-o'rin».
> Подписи плиток итога занятия («Kartochka / To'g'ri / Yangi so'z») стоят под числом, поэтому в единственном числе: «20 kartochka», «6 yangi so'z».
> Изменённые ключи («Главная», задания центра: `today.streak.at_risk`, `today.review.start`, `today.review.continue`, `today.new.remaining`, `today.new.exhausted`, `today.course.title`, `today.course.none`, `today.onboarding_hint`, `assignments.lesson`, `assignments.due`) обновлены в своих старых таблицах выше; удалены `today.streak.days` (его место заняло `today.streak.in_row`), `today.review.title`, `league.today.line`, `league.today.join`, `decks.open`, `referrals.open`, `achievements.open`.

### TWA, экран «Главная» (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `today.greeting` | Salom, {name}! | Привет, {name}! |
| `today.session.hint` | Avval takrorlash, keyin kursingizdagi yangi so'zlar | Сначала повторение, потом новые слова из вашего курса |
| `today.new.unlimited` | Yangi so'zlar — cheklovsiz | Новые слова — без ограничений |
| `today.new.no_course` | Yangi so'zlarni o'rganish uchun kursni tanlang | Выберите курс, чтобы учить новые слова |
| `today.streak.in_row.one` | {count} kun ketma-ket | {count} день подряд |
| `today.streak.in_row.few` | _(в uz этой формы нет — используется `other`)_ | {count} дня подряд |
| `today.streak.in_row.many` | _(в uz этой формы нет — используется `other`)_ | {count} дней подряд |
| `today.streak.in_row.other` | {count} kun ketma-ket | {count} дня подряд |
| `today.course.learn` | Darsni o'rganish | Учить урок |
| `today.course.choose` | Kursni tanlash | Выбрать курс |
| `today.league.title` | Liga · {tier} | Лига · {tier} |
| `today.league.subtitle` | {members} tadan {rank}-o'rin · {points} | {rank}-е место из {members} · {points} |
| `today.league.join_title` | Haftalik liga | Лига недели |
| `today.league.join_subtitle` | Guruhga kirish uchun kartochkalarni takrorlang | Повторите карточки, чтобы попасть в группу |

### TWA, экран «Итог занятия» (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `finished.stats.cards` | Kartochka | Карточек |
| `finished.stats.correct` | To'g'ri | Верно |
| `finished.stats.new` | Yangi so'z | Новых слов |

## Редизайн 2026-10-28 · 17.5 настройки и подписка — на проверку носителю

> Проверить: «Telegram Stars» (способ оплаты; звезда ⭐ стоит только в цене); «Bepul tarif» (бесплатный тариф); «Yil · −{pct}%» (годовой период с выгодой); «To'lov usuli» и «To'lov muddati» (способ и срок оплаты); «Pro nima beradi» и «Sizning imkoniyatlaringiz» (заголовки списка возможностей Pro); «so'zni yozish mashqlari» в тексте о Pro; в настройках — «O'rganish» (группа «Обучение»), «Til va hudud» (язык и регион), «kuniga nechta kartochka» (подпись под выбором цели дня), «Eslatma vaqti», «O'chirilgan» (напоминания выключены), «Navbatda» (в очереди центра), «Asosiy kurs».
> Изменённые значения старых ключей (`paywall.lead_purchase`, `billing.provider.telegram_stars`, `billing.auto_renew_running`, `billing.plan.free`, `promo.success_until`, `billing.offer`, `billing.paid_until`, `billing.until`, `settings.course`, `settings.course.none`, `settings.reminder.off`, `settings.exercises.reverse`, `settings.exercises.audio`, `orgs.seated`, `orgs.waitlisted`) исправлены в исходных строках выше, удалённые ключи (`billing.open`, `settings.reminder`, `settings.daily_goal.option`, `settings.saved`, `settings.exercises.hint`, `settings.leagues`, `settings.leagues.on`, `settings.leagues.off`) убраны из таблиц; здесь — только новые ключи.

### TWA, подписка, пейвол и настройки (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `billing.promo_title` | Promokod | Промокод |
| `billing.benefits_title` | Pro nima beradi | Что даёт Pro |
| `billing.benefits_title_pro` | Sizning imkoniyatlaringiz | Ваши возможности |
| `billing.period.year_save` | Yil · −{pct}% | Год · −{pct}% |
| `billing.period.label` | To'lov muddati | Срок оплаты |
| `billing.pay_method` | To'lov usuli | Способ оплаты |
| `billing.offer_chip` | −{pct}% | −{pct}% |
| `settings.group.learning` | O'rganish | Обучение |
| `settings.group.reminders` | Eslatmalar | Напоминания |
| `settings.group.region` | Til va hudud | Язык и регион |
| `settings.group.leagues` | Ligalar | Лиги |
| `settings.daily_goal.unit` | kuniga nechta kartochka | карточек в день |
| `settings.reminder.time` | Eslatma vaqti | Время напоминания |
| `settings.exercises.always` | «So'z → tarjima» kartochkalari doim yoqilgan | Карточки «слово → перевод» включены всегда |
| `settings.leagues.toggle` | Haftalik ligalarda qatnashish | Участвовать в недельных лигах |

## Редизайн 2026-10-28 · 17.6 рейтинг и профиль — на проверку носителю

> Проверить: «Hafta yakuni — {when}» (Итоги недели — пн 00:00; день недели и время подставляются с устройства по правилам языка, например «Dush, 00:00»); «Ko'tarilish zonasi» / «Xavfsiz zona» / «Tushish zonasi» (чипы зоны); «Reyting» (заголовок вкладки; как `nav.rating`); «Ligalar qanday ishlaydi» (заголовок раскрывающихся правил).

### TWA, вкладка «Рейтинг»: лига (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `league.rating_title` | Reyting | Рейтинг |
| `league.rules_title` | Ligalar qanday ishlaydi | Как работают лиги |

### TWA, вкладка «Рейтинг»: друзья (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `friends.copy` | Nusxalash | Скопировать |
| `friends.list.subtitle` | 🔥 {streak} · {words} | 🔥 {streak} · {words} |

### TWA, «Пригласить друга»: герой и три шага (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `referrals.hero` | Sizga va do'stingizga — {reward} kunlik Pro | Вам и другу — {reward} дн. Pro |
| `referrals.step1` | Do'stingizga havolani yuboring | Отправьте другу ссылку |
| `referrals.step2` | Do'stingiz {window} kun ichida {days} kun shug'ullanadi (kuniga {reviews} ta kartochkadan) | Друг занимается {days} дн. (от {reviews} карточек в день) в течение {window} дней |
| `referrals.step3` | Ikkalangiz ham {reward} kunlik Pro olasiz | Вы оба получаете {reward} дн. Pro |

## Редизайн 2026-10-28 · 17.3 тренировка и экзамен — на проверку носителю

> Проверить: оценки карточки «Eslay olmadim» / «Esladim» / «Oson» (термины по docs/14 §8: Не помню · Помню · Легко) и подписи под ними — что произойдёт с карточкой дальше; «{stage}-modul · {lesson}-dars» в шапке занятия; заголовки вердикта «To'g'ri!» / «Deyarli!» / «Noto'g'ri» и подпись «To'g'ri javob» (теперь правильный ответ показывается отдельной строкой, а не внутри заголовка); подсказка к кнопке прослушивания.
> Изменённые в этом разделе экранов ключи (`card.grade.hard`, `card.grade.medium`, `training.lesson_header`, `training.closed_title`, `exam.closed_title`, `exam.mock_closed_title`, `result.your_score`, `exercise.reverse.title`, `exercise.verdict.close`, `exercise.verdict.wrong`) обновлены в своих прежних строках выше; без эмодзи в заголовках «закрыто» — замок и часы теперь иконки.

### TWA, тренировка: оценки карточки, упражнения, вердикт (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `card.grade.hard_hint` | bugun takrorlaymiz | повторим сегодня |
| `card.grade.medium_hint` | jadval bo'yicha | по расписанию |
| `card.grade.easy_hint` | kamroq ko'rsatamiz | покажем реже |
| `card.grade_prompt` | So'zni qanchalik yaxshi eslaysiz? | Насколько хорошо вы помните слово? |
| `training.lesson_header_no_stage` | {lesson}-dars | Урок {lesson} |
| `exercise.audio.replay_hint` | Yana tinglash uchun bosing | Нажмите, чтобы послушать ещё раз |
| `exercise.verdict.expected` | To'g'ri javob | Правильный ответ |

## Редизайн 2026-10-28 · бот (меню команд, справка, термин «модуль») — на проверку носителю

> Проверить: единый термин для этапа курса — «modul» (в строках «1-modul · 2-dars»: «:stage-modul, :lesson-dars»; раньше было «Stage» и «bosqich») и «dars» (урок). В справке `/help`: «Qanday shug'ullanish kerak» (как заниматься), «Xabar yozish maydonining chap tomonidagi «Muhrla» tugmasi» (кнопка «Muhrla» слева от поля ввода), «birgalikda Pro oling» (вместе получите Pro), «Pro obuna» (подписка Pro), «O'qituvchilar uchun» (для учителей). Описания команд в меню «/» — короткие подписи до 256 знаков: «Bugungi mashg'ulot» (занятие на сегодня), «Do'stni taklif qilish», «Promokodni faollashtirish», «Imtihonni yakunlash» (завершить экзамен).
> Изменённые значения старых ключей (`bot.help.private`, `bot.help.group`, `training.picker.button`, `training.started`, `exam.started`, `errors.stage_not_found`, `errors.exam.not_enough_distractors`, `assignments.announce`, `assignments.remind`, `org.assignments.lesson_option`) исправлены в исходных строках выше; здесь — только новые ключи.

### Меню команд бота — список по «/» в Telegram (`lang/uz/commands.php`)

| Ключ | uz | ru |
|---|---|---|
| `commands.private.today` | Bugungi mashg'ulot | Занятие на сегодня |
| `commands.private.settings` | Sozlamalar | Настройки |
| `commands.private.invite` | Do'stni taklif qilish | Пригласить друга |
| `commands.private.pro` | Pro obuna | Подписка Pro |
| `commands.private.promo` | Promokodni faollashtirish | Активировать промокод |
| `commands.private.help` | Yordam | Справка |
| `commands.group.start_training` | Treningni boshlash | Запустить тренировку |
| `commands.group.start_exam` | Imtihonni boshlash | Запустить экзамен |
| `commands.group.close_exam` | Imtihonni yakunlash | Завершить экзамен |
| `commands.group.help` | Yordam | Справка |

## Редизайн 2026-10-28 · 17.10 — на проверку носителю

> Лендинг `/uz`: числа лимитов больше не вписаны в тексты, а берутся из конфига (`LandingPricing::limits()`): дневной лимит новых слов Free
> (`billing.plans.free.limits.new_words_per_day`; пусто = без лимита) и лимиты колод Free и Pro (`decks.limits.*`). Поэтому в `meta.description`
> и `hero.note` (обе строки выше) стоит `:free` — готовая фраза «kuniga 20 ta yangi so'z» (или «yangi so'zlar uchun kunlik limitsiz»), а пункты
> тарифных карточек `landing.pricing.{free,pro}.features.*` со значением `:new_words` / `:decks` заменяются строками ниже; если пункту нечего
> сказать (у Free нет дневного лимита — у Pro нет и «Yangi so'zlar uchun kunlik limitsiz»; тариф без своих колод), он не показывается.
> Изменённые значения прежних ключей (`landing.meta.description`, `landing.hero.note`, `landing.pricing.free.features.1-4`,
> `landing.pricing.pro.features.0` и `.2`) обновлены в таблицах выше; здесь — только новые ключи.
> Проверить: «Shaxsiy to'plam: 50 tagacha so'z» (одна своя колода, до 50 слов — для Free) рядом с прежним «Shaxsiy to'plamlar: 2000 tadan so'zli 20 tagacha to'plam»
> (много колод — для Pro); «kuniga … ta yangi so'z» читается и в середине фразы («Bepul: kuniga 20 ta yangi so'z, takrorlash esa cheklovsiz»), и с заглавной буквы в списке.
> В `landing.limits.decks` две формы разделены `|`: `{1}` — ровно одна колода, `[2,*]` — две и больше.

### Лендинг: лимиты из конфига (`lang/uz/landing.php`, блок `limits`)

| Ключ | uz | ru |
|---|---|---|
| `landing.limits.free_new_words` | kuniga :count ta yangi so'z | :count новое слово в день\|:count новых слова в день\|:count новых слов в день |
| `landing.limits.free_new_words_unlimited` | yangi so'zlar uchun kunlik limitsiz | новые слова без дневного лимита |
| `landing.limits.pro_new_words` | Yangi so'zlar uchun kunlik limitsiz | Без дневного лимита новых слов |
| `landing.limits.decks` | {1} Shaxsiy to'plam: :deck_words tagacha so'z\|[2,*] Shaxsiy to'plamlar: :deck_words tadan so'zli :decks tagacha to'plam | {1} Своя колода до :deck_words слов\|[2,*] Свои колоды: до :decks колод по :deck_words слов |

## Редизайн 2026-10-28 · 17.11-A — на проверку носителю

> Проверить: название панели нижней навигации для экранных дикторов — «Bo'limlar» (разделы; читается как «Bo'limlar, navigatsiya»).
> Экран «Главная» (вкладка «Asosiy») теперь так и называется везде: кнопка «На главную» — «Asosiy sahifaga» (было «Bosh sahifaga»), тексты «экран больше недоступен» / «нет доступа к экрану» — «Asosiy ekran endi mavjud emas.» и «Sizda asosiy ekranga kirish huquqi yo'q.» (было «Bugun ekrani…» — «Сегодня»). Проверить, что «asosiy ekran» / «asosiy sahifa» естественно читаются рядом с названием вкладки «Asosiy».
> Изменённые значения старых ключей (`finished.home`, `error.closed.today`, `error.forbidden.today`) исправлены в своих прежних строках выше; здесь — только новые ключи.

### TWA, нижняя навигация (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `nav.label` | Bo'limlar | Разделы |

## Редизайн 2026-10-28 · 17-11b — на проверку носителю

> Проверить: пейвол без слов про «Free» у платящего ученика; склонение в лимитах колод (`paywall.lead_decks`: «{words}li {decks}» даёт «50 tagacha so'zli 1 ta to'plam» — `decks.words_up_to`, `decks.count`); «это предел вашего тарифа Pro» и что делать (`decks.limit_pro.*`); предупреждение о неудавшемся списании Stars (`billing.grace`, `billing.grace_until`); подписи кнопок-значков с названием объекта («So'zni olib tashlash: {word}», «Musobaqa tashlash: {name}», «Do'stlikdan chiqarish: {name}»); «Pro uchun navbatda» и пояснение к нему; сообщение, когда не удалось скопировать (`common.copy_failed`).
> Изменённые значения старых ключей (`paywall.free` — теперь с формами числа, `paywall.lead_decks` — числа берутся из лимитов тарифа, `course.mock_exam_hint` и `course.lesson_words` — с формами числа, `decks.edit.remove_word`, `friends.list.remove`, `friends.challenge.new` — с названием объекта, `orgs.waitlisted`, `settings.leagues.hint` — простыми словами) исправлены в исходных строках выше; здесь — только новые ключи.

### TWA: пейвол, колоды, подписка, настройки, друзья (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `paywall.lead_decks_generic` | Siz Free tarifidagi to'plamlar limitiga yetdingiz. Pro'da 2000 tadan so'zli 20 tagacha to'plam. | Вы достигли лимита колод тарифа Free. В Pro — до 20 колод по 2000 слов. |
| `decks.count.one` | {count} ta to'plam | {count} колода |
| `decks.count.few` | _(в uz этой формы нет — используется `other`)_ | {count} колоды |
| `decks.count.many` | _(в uz этой формы нет — используется `other`)_ | {count} колод |
| `decks.count.other` | {count} ta to'plam | {count} колоды |
| `decks.words_up_to.one` | {count} tagacha so'z | до {count} слова |
| `decks.words_up_to.few` | _(в uz этой формы нет — используется `other`)_ | до {count} слов |
| `decks.words_up_to.many` | _(в uz этой формы нет — используется `other`)_ | до {count} слов |
| `decks.words_up_to.other` | {count} tagacha so'z | до {count} слова |
| `decks.limit_pro.decks` | Bu Pro tarifingizdagi chegara: {decks}. Yangi to'plam yaratish uchun keraksizini o'chiring — so'zlar arxivga o'tadi, natijangiz saqlanadi. | Это предел вашего тарифа Pro: {decks}. Чтобы создать новую колоду, удалите ненужную — слова уйдут в архив, а прогресс сохранится. |
| `decks.limit_pro.words` | Bu Pro tarifingizdagi chegara: to'plamda {words}. Hech narsa qo'shilmadi — keraksiz so'zlarni olib tashlang yoki ro'yxatning bir qismini boshqa to'plamga qo'shing. | Это предел вашего тарифа Pro: {words} в колоде. Ничего не добавлено — уберите ненужные слова или добавьте часть списка в другую колоду. |
| `billing.grace` | Telegram yangilash uchun Stars'ni yecha olmadi. Stars balansini to'ldiring — Telegram yechishni qayta urinib ko'radi. | Telegram не смог списать Stars за продление. Пополните баланс Stars — Telegram повторит списание. |
| `billing.grace_until` | Pro {date} gacha amal qiladi. | Pro действует до {date} |
| `decks.choose_empty_hint` | Asosiy qilish uchun to'plamga kamida bitta so'z qo'shing. | Добавьте в колоду хотя бы одно слово, чтобы сделать её основной. |
| `orgs.waitlisted_hint` | Markazda hozircha bo'sh joy yo'q. Joy bo'shaganda markaz bergan Pro yoqiladi. | В центре пока нет свободных мест. Pro от центра включится, когда место освободится. |
| `common.copy_failed` | Nusxalab bo'lmadi. Havolani belgilab, qo'lda nusxalang. | Не удалось скопировать. Выделите ссылку и скопируйте вручную. |

## Редизайн 2026-10-28 · 17.13 — на проверку носителю

> Исправления по ревью админки, бота и лендинга. Изменённые значения прежних ключей уже обновлены в таблицах выше; здесь они собраны ещё раз,
> чтобы носителю не искать их по документу. Новых ключей в 17.13 нет. Проверить три вещи: карточку центра на лендинге, слово «yakunlash» для
> `/close_exam` и слово «trening» для групповой тренировки.

### Лендинг, карточка «Для учебных центров» (`lang/uz/landing.php`)

> Раньше карточка обещала «Все студенты центра получают полный Pro» — это неверно: Pro получают ученики в пределах мест тарифа, сверх лимита они
> ждут в очереди и остаются на Free. Проверить: «tarifdagi o'rinlar doirasida» (в пределах мест тарифа) — «o'rin» так же называется место в кабинете
> центра (`org.seats_count`: «o'rinlar: :count»); «Markaz o'quvchilari markazda ekan» (пока состоят в центре) оставлено из прежней строки.

| Ключ | uz | ru |
|---|---|---|
| `landing.pricing.centers.features.1` | Markaz o'quvchilari markazda ekan, tarifdagi o'rinlar doirasida Pro oladi | Студенты центра получают Pro в пределах мест тарифа, пока состоят в центре |

### Справка бота в группе: «завершить экзамен» (`lang/uz/bot.php`)

> Меню «/» и справка в личном чате называли `/close_exam` «Imtihonni yakunlash» (завершить экзамен), справка в группе — «imtihonni yopish»
> (закрыть экзамен): одна команда выглядела как две. Теперь везде «yakunlash». Сообщения об отказе (`errors.exam.close_not_teacher`,
> `errors.exam.close_failed`) тоже говорили «yopishi» / «yopib bo'lmadi» (закрыть) — в 17.14-S они приведены к тому же глаголу
> («yakunlashi mumkin», «yakunlab bo'lmadi»; ru «завершить»), строки в таблице `errors.exam.*` выше изменены на месте. Проверить: «yakunlab bo'lmadi».

| Ключ | uz | ru |
|---|---|---|
| `bot.help.group` | Muhrla guruhda.<br><br>O'qituvchi buyruqlari:<br>/start_training — treningni boshlash<br>/start_exam — imtihonni boshlash<br>/close_exam — imtihonni yakunlash<br>/stats — bot bilan shaxsiy chatda hisobot<br>/help — ushbu yordam | Muhrla в группе.<br><br>Команды учителя:<br>/start_training — запустить тренировку<br>/start_exam — запустить экзамен<br>/close_exam — завершить экзамен<br>/stats — личный отчёт в чате с ботом<br>/help — эта справка |

### Групповая тренировка — «trening», а «mashg'ulot» — занятие из `/today` (`lang/uz/bot.php`, `commands.php`, `training.php`, `errors.php`, `landing.php`)

> В одной справке `/help` слово «mashg'ulot» означало и занятие на сегодня (`/today — bugungi mashg'ulot`, docs/14 §8), и тренировку группы
> (`/start_training — mashg'ulot`). Теперь тренировка, которую учитель запускает командой `/start_training`, — «trening» во всех строках её пути:
> подсказка в меню «/», справка, выбор урока, сообщение в группе, кнопка, отказы и карточка центра на лендинге. «Mashg'ulot» остаётся за занятием
> ученика (`/today`, «Mashg'ulotni boshlash» в приложении). Проверить: естественно ли «trening» (заимствованное слово) в этом значении; если нет —
> вариант «guruh mashg'uloti» (групповое занятие), тогда заменить его во всех строках ниже одним проходом.
> Приложение (`resources/twa/src/i18n/uz.ts`) в этой задаче не менялось: там «mashg'ulot» стоит и для занятия, и для групповой тренировки
> (`landing.outside_telegram`, `training.closed_title`, `error.closed.training`, `error.forbidden.training`) — решить после проверки носителем.

| Ключ | uz | ru |
|---|---|---|
| `bot.help.private` (строка «Для учителей») | • Guruhda: /start_training — trening, /start_exam — imtihon, /close_exam — imtihonni yakunlash. | • В группе: /start_training — тренировка, /start_exam — экзамен, /close_exam — завершить экзамен. |
| `bot.help.group` (строка `/start_training`) | /start_training — treningni boshlash | /start_training — запустить тренировку |
| `commands.group.start_training` | Treningni boshlash | Запустить тренировку |
| `training.picker.prompt` | Trening uchun darsni tanlang: | Выберите урок для тренировки: |
| `training.started` | 📚 Trening boshlandi: :stage-modul, :lesson-dars. Boshlash uchun tugmani bosing. | 📚 Тренировка запущена: модуль :stage, урок :lesson. Нажмите кнопку, чтобы начать. |
| `training.open_button` | 🎯 Treningni ochish | 🎯 Открыть тренировку |
| `errors.training.not_teacher` | Treningni faqat shu guruhning o'qituvchisi boshlay oladi. | Только учитель этой группы может запускать тренировку. |
| `errors.training.failed` | Treningni boshlab bo'lmadi. | Не удалось запустить тренировку. |
| `errors.training.not_delivered` | Tugmani guruhga yuborib bo'lmadi: trening bekor qilindi. Bot guruhda ekanini va yoza olishini tekshiring, so'ng buyruqni takrorlang. | Не удалось отправить кнопку в группу: тренировка отменена. Проверьте, что бот в группе и может писать, и повторите команду. |
| `landing.pricing.centers.features.2` | Telegramdagi guruhlar, o'qituvchilar uchun trening va imtihonlar | Группы в Telegram, тренировки и экзамены для учителей |

## Редизайн 2026-10-28 · 17.14-T — на проверку носителю

> Финальная полировка приложения: экран «Подписка» у Free, пейвол у Pro и согласование слова «trening» с ботом (ниже — по подразделам).

### TWA: «Подписка» у Free — строка под заголовком (`resources/twa/src/i18n/uz.ts`)

> Заголовок карточки уже говорит «Bepul tarif» (бесплатный тариф), поэтому строка под ним больше не повторяет название тарифа, а говорит, что он
> даёт. Раньше она читалась «Bepul tarif: kuniga 20 ta yangi so'z» (`profile.plan.free`; с 25.11.2026 в «Профиле» вместо неё `profile.plan.free_short` «kuniga 20 ta yangi so'z» — рядом стоит чип Free).

| Ключ | uz | ru |
|---|---|---|
| `billing.plan.free_limit.one` | Kuniga {count} ta yangi so'z, takrorlash cheklovsiz | {count} новое слово в день, повторения без ограничений |
| `billing.plan.free_limit.few` | _(в uz этой формы нет — используется `other`)_ | {count} новых слова в день, повторения без ограничений |
| `billing.plan.free_limit.many` | _(в uz этой формы нет — используется `other`)_ | {count} новых слов в день, повторения без ограничений |
| `billing.plan.free_limit.other` | Kuniga {count} ta yangi so'z, takrorlash cheklovsiz | {count} новых слова в день, повторения без ограничений |

### TWA: пейвол для Pro-ученика (`resources/twa/src/i18n/uz.ts`)

> Кнопка «Продлить Pro» в «Подписке» открывает тот же лист, что и «Узнать о Pro» у Free; Pro-ученику он больше не продаёт Pro: свой заголовок («Pro'ni
> uzaytirish» — как кнопка `billing.renew`) и лид о том, что делает оплата: срок добавляется к концу уже оплаченного (Payme, Click и Stars на год так и
> работают). Строка «Markazda o'qiysizmi?» (`paywall.contact`) у Pro не показывается. Проверить: «To'lov joriy Pro muddatiga qo'shiladi ({date} gacha)» и
> новый текст отказа `error.code.subscribe_too_early` (его значение исправлено в строке выше, в таблице ошибок TWA): он говорит, что Stars на месяц пока
> нельзя, когда это можно и что выбрать сейчас («Yil» — подпись периода «Год»; Payme или Click). Бот (`billing.pro.errors.subscribe_too_early`) не менялся.

| Ключ | uz | ru |
|---|---|---|
| `paywall.title_renew` | Pro'ni uzaytirish | Продлить Pro |
| `paywall.lead_renew` | To'lov joriy Pro muddatiga qo'shiladi ({date} gacha). | Оплата добавит срок к текущему Pro (до {date}). |

### TWA: групповая тренировка — «trening», как в боте (`resources/twa/src/i18n/uz.ts`)

> Бот (17.13) называет «trening» тренировку, которую учитель запускает в группе, а «mashg'ulot» — только занятие ученика из `/today`. В приложении проверены
> четыре строки со словом «mashg'ulot» (в ru там «тренировка»). Изменена одна: `landing.outside_telegram` — просьба прислать **учителя** ссылку на групповую
> тренировку («ссылка-тренировка»), значение исправлено в строке выше. Остальные три не менялись, потому что экран тренировки один и для групповой, и для
> личной сессии ученика (урок, ежедневное занятие), и слово в них относится к обеим: `training.closed_title` и `error.closed.training` показываются при 410 для
> любой сессии (групповая, которую закрыли или она истекла, и личная, закончившаяся в другой вкладке); `error.forbidden.training` сервер отдаёт только для
> чужой личной сессии и заблокированного ученика (для группы у отказов свои тексты — `error.code.not_a_member`, `error.code.group_inactive`). Если носитель
> решит, что общие строки о закрытой сессии должны говорить «trening», это два значения в одном проходе (`training.closed_title`, `error.closed.training`);
> `error.forbidden.training` останется «mashg'ulot»: оно о личной сессии. Строка `error.closed.training` в таблице выше приведена к тексту приложения (в документе
> стояла старая формулировка «O'qituvchi mashg'ulotni yakunladi»).

| Ключ | uz | ru |
|---|---|---|
| `landing.outside_telegram` | Bu sahifa faqat Telegram Web App ichida ishlaydi. O'qituvchidan trening havolasini guruhga yuborishini so'rang. | Эта страница работает только внутри Telegram Web App. Попросите учителя прислать ссылку-тренировку в группу. |

## Практика и баттл 2026-10 · 18-1t — на проверку носителю

> Оболочка практики и баттла в приложении (`resources/twa/src/i18n/uz.ts`, задача 18.1-T): хаб практики, сессия, итоги, звук, названия четырёх режимов,
> тексты ошибок сервера для практики и баттла (коды `docs/16` §7.6), причина пейвола «practice». Тексты режимов (пары, сочетание, предложение, диктант) и
> самого баттла добавят свои задачи — отдельными разделами ниже.
>
> Что решить носителю:
> - **«Практика»** — `Amaliyot` (не `mashg'ulot`: так названо ежедневное занятие, `docs/14` §8).
> - **«Баттл»** — `bellashuv`; существующие «вызовы» в разделе «Друзья» — `musobaqa` (недельное соревнование по числу карточек), смешивать не хотелось.
> - **Режимы:** «Найди пары» — `Juftlarni toping`; «Подбери сочетание» — `So'z birikmasini tanlang` (collocation); «Собери предложение» — `Gap tuzing`;
>   «Слушай и пиши» — `Eshiting va yozing`.
> - **Подсказка** («Не знаю» → показан ответ) — `Yordam`; **опечатка** — `imlo xatosi` («Imloda xato bor» в вердикте).
> - Примеры на карточках режимов (`practice.mode.*.example`) — английский текст остаётся как есть, переведены только пояснения.
> - Длительность: «≈ 2 мин» → `≈ 2 daq.`

| Ключ | uz | ru |
|---|---|---|
| `paywall.lead_practice` | Amaliyot — so'zlarni mustahkamlash o'yinlari va do'stlar bilan bellashuvlar — Pro'da mavjud. | Практика — игры на закрепление слов и баттлы с друзьями — доступна в Pro. |
| `practice.hub.title` | Amaliyot | Практика |
| `practice.hub.choose` | Rejimni tanlang | Выберите режим |
| `practice.hub.continue` | Davom etish | Продолжить |
| `practice.hub.estimate` | ≈ {minutes} daq. | ≈ {minutes} мин |
| `practice.hub.state.disabled` | O'chirilgan | Выключено |
| `practice.hub.state.not_enough` | Material kam | Мало материала |
| `practice.hub.state.pro` | Pro | Pro |
| `practice.hub.card.aria` | {title}. {example}. {estimate} | {title}. {example}. {estimate} |
| `practice.hub.card.aria_pro` | {title}. Pro'da mavjud | {title}. Доступно в Pro |
| `practice.hub.card.aria_resume` | Davom etish: {title}, {total} tadan {done} tasi bajarildi | Продолжить: {title}, выполнено {done} из {total} |
| `practice.hub.reason.no_words` | O'rganilgan so'zlar: {available}/{required}. Darsni o'ting — rejim ochiladi. | Изучено слов: {available} из {required}. Пройдите урок, и режим откроется. |
| `practice.hub.reason.ambiguous` | Mos so'zlar: {available}/{required}. Yangi so'zlarni o'rganing — rejim ochiladi. | Подходящих слов: {available} из {required}. Выучите новые слова, и режим откроется. |
| `practice.hub.reason.no_items` | Bu mavzu bo'yicha topshiriqlar hozircha yo'q. | Для этой темы заданий пока нет. |
| `practice.hub.reason.audio_pending` | Topshiriqlar uchun yozuvlar hali tayyorlanmoqda. Keyinroq qaytib keling. | Записи для заданий ещё готовятся. Загляните позже. |
| `practice.hub.reason.no_audio_words` | So'zlaringiz uchun hozircha yozuvlar yo'q. Keyinroq qaytib keling. | Для ваших слов пока нет записей. Загляните позже. |
| `practice.hub.reason.unknown` | Material hozircha yetarli emas. | Пока не хватает материала. |
| `practice.hub.learn_lesson` | Darsni o'rganish | Учить урок |
| `practice.hub.to_lessons` | Darslarga | К урокам |
| `practice.hub.unavailable_title` | Amaliyot hozircha mavjud emas | Практика пока недоступна |
| `practice.hub.unavailable_text` | U keyinroq ochiladi. Kurs bo'yicha odatdagidek o'qishni davom ettirishingiz mumkin. | Она откроется позже. А заниматься по курсу можно как обычно. |
| `practice.hub.to_course` | Kursga | К курсу |
| `practice.hub.battle.title` | 1 ga 1 bellashuv | Баттл 1 на 1 |
| `practice.hub.battle.text` | Bir xil topshiriqlarda besh raund. Ko'proq ochko to'plagan g'olib bo'ladi. | Пять раундов на одинаковых заданиях. Побеждает тот, кто наберёт больше очков. |
| `practice.hub.battle.play` | Do'st bilan o'ynash | Играть с другом |
| `practice.hub.battle.invites` | Bellashuvga takliflar | Приглашения на баттл |
| `practice.hub.battle.invited_by` | {name} sizni bellashuvga chaqiryapti | {name} зовёт вас на баттл |
| `practice.hub.battle.resume` | Bellashuvga qaytish | Вернуться в баттл |
| `practice.hub.friends.title` | Kim bilan o'ynaymiz? | С кем играем? |
| `practice.hub.friends.play_with` | {name} bilan o'ynash | Играть с {name} |
| `practice.hub.friends.empty` | Hozircha do'stlaringiz yo'q. «Reyting» bo'limida tanishingizni taklif qiling — birga o'ynaysiz. | Пока нет друзей. Позовите знакомого во вкладке «Рейтинг», и играйте вместе. |
| `practice.hub.friends.invite` | Do'stni taklif qilish | Позвать друга |
| `practice.hub.active.title` | Tugallanmagan amaliyot | Незавершённая практика |
| `practice.hub.active.text` | {mode}: {total} tadan {done} tasi bajarildi. Uni davom ettiring yoki yangisini boshlang — eskisi yopiladi. | {mode}: выполнено {done} из {total}. Продолжите её или начните новую — прежняя закроется. |
| `practice.hub.active.new` | Yangisini boshlash | Начать новую |
| `practice.hub.active.cancel` | Bekor qilish | Отмена |
| `practice.mode.pairs.title` | Juftlarni toping | Найди пары |
| `practice.mode.pairs.example` | mother ↔ ona | mother ↔ мама |
| `practice.mode.collocation.title` | So'z birikmasini tanlang | Подбери сочетание |
| `practice.mode.collocation.example` | ___ a decision → make | ___ a decision → make |
| `practice.mode.sentence.title` | Gap tuzing | Собери предложение |
| `practice.mode.sentence.example` | I · usually · drink · tea | I · usually · drink · tea |
| `practice.mode.dictation.title` | Eshiting va yozing | Слушай и пиши |
| `practice.mode.dictation.example` | tinglaysiz — yozasiz | слышите — пишете |
| `practice.session.progress` | {total} tadan {done} tasi bajarildi | Выполнено {done} из {total} |
| `practice.session.retry_chip` | Xatolarni takrorlash | Повтор ошибок |
| `practice.session.to_summary` | Natijalarga | К итогам |
| `practice.session.closed_title` | Amaliyot yakunlandi | Практика завершена |
| `practice.session.to_hub` | Amaliyotga qaytish | К практике |
| `practice.session.round_done` | {rounds} raunddan {round}-raund tugadi | Раунд {round} из {rounds} пройден |
| `practice.session.round_clean` | Xatosiz | Без ошибок |
| `practice.session.round_mistakes` | Raunddagi xatolar: {count} | Ошибок в раунде: {count} |
| `practice.verdict.correct` | To'g'ri! | Верно! |
| `practice.verdict.typo` | Imloda xato bor | Есть опечатка |
| `practice.verdict.wrong` | Tuzatish kerak | Нужно исправить |
| `practice.verdict.skipped` | Yordam | Подсказка |
| `practice.reveal.typo_note` | Deyarli to'g'ri, lekin so'zda imlo xatosi bor. Bu birinchi urinishda to'g'ri deb hisoblanmaydi. | Почти верно, но в слове опечатка. С первой попытки это не засчитывается. |
| `practice.reveal.skipped_note` | Mana to'g'ri javob. Bu yordam sifatida hisoblanadi. | Вот правильный ответ. Это считается подсказкой. |
| `practice.reveal.your_answer` | Sizning javobingiz | Ваш ответ |
| `practice.reveal.translation` | Tarjima | Перевод |
| `practice.reveal.explanation` | Izoh | Пояснение |
| `practice.reveal.your_option` | sizning javobingiz | ваш ответ |
| `practice.reveal.right_option` | to'g'ri javob | верный ответ |
| `practice.summary.title` | Tayyor! | Готово! |
| `practice.summary.reason.completed` | Amaliyot yakunlandi. | Практика пройдена. |
| `practice.summary.reason.expired` | Amaliyot vaqti tugadi. Ulgurganingiz mana bular. | Время практики вышло. Вот что успели. |
| `practice.summary.reason.replaced` | Bu amaliyot yopildi: siz yangisini boshladingiz. | Эта практика закрыта: вы начали новую. |
| `practice.summary.stat.done` | Bajarildi | Выполнено |
| `practice.summary.stat.rounds` | Raundlar | Раундов |
| `practice.summary.stat.first` | Birinchi urinishda to'g'ri | Верно с первой попытки |
| `practice.summary.stat.hints` | Yordamlar | Подсказки |
| `practice.summary.stat.mismatches` | Xatolar | Ошибок |
| `practice.summary.typos` | Imlo xatolari: {count} | Опечаток: {count} |
| `practice.summary.duration` | Vaqt: {time} | Время: {time} |
| `practice.summary.mistakes` | Nimani mashq qilish kerak | Над чем поработать |
| `practice.summary.perfect` | Birorta ham xato yo'q. Ajoyib natija! | Ни одной ошибки. Отличная работа! |
| `practice.summary.chip.typo` | Imlo xatosi | Опечатка |
| `practice.summary.chip.wrong` | Xato | Ошибка |
| `practice.summary.chip.skipped` | Yordam | Подсказка |
| `practice.summary.retry` | Xatolarni takrorlash | Повторить ошибки |
| `practice.summary.again` | Yana bir bor | Ещё раз |
| `practice.summary.to_course` | Kursga | В курс |
| `practice.audio.play` | Tinglash | Прослушать |
| `practice.audio.loading` | Ovoz yuklanmoqda… | Загружаем звук… |
| `practice.audio.trouble.title` | Ovoz mavjud emas | Звук недоступен |
| `practice.audio.trouble.text` | Yozuvni yuklab bo'lmadi. Qayta yuklang yoki topshiriqni almashtiring — jarima yo'q. | Не удалось загрузить запись. Повторите загрузку или замените задание — штрафа не будет. |
| `practice.audio.trouble.text_no_replace` | Yozuvni yuklab bo'lmadi, almashtirishlar esa tugagan. Qayta yuklang yoki ovozsiz davom eting. | Не удалось загрузить запись, а замен больше нет. Повторите загрузку или продолжите без звука. |
| `practice.audio.retry` | Qayta yuklash | Повторить загрузку |
| `practice.audio.replace` | Topshiriqni almashtirish | Заменить задание |
| `practice.audio.silent` | Hozircha ovozsiz | Сейчас без звука |
| `practice.audio.replacements_left` | Qolgan almashtirishlar: {count} | Замен осталось: {count} |
| `error.closed.practice` | Bu amaliyot allaqachon yakunlangan yoki vaqti o'tib ketgan. | Эта практика уже завершена или её время вышло. |
| `error.closed.battle` | Bu bellashuv allaqachon yopilgan. | Этот баттл уже закрыт. |
| `error.forbidden.practice` | Sizda amaliyotga kirish huquqi yo'q. | У вас нет доступа к практике. |
| `error.forbidden.battle` | Sizda bu bellashuvga kirish huquqi yo'q. | У вас нет доступа к этому баттлу. |
| `error.code.practice_unavailable` | Amaliyot hozircha mavjud emas. | Практика сейчас недоступна. |
| `error.code.practice_pro_required` | Amaliyot Pro'da mavjud. | Практика доступна в Pro. |
| `error.code.practice_mode_disabled` | Bu rejim hozir o'chirilgan. Boshqasini tanlang. | Этот режим сейчас выключен. Выберите другой. |
| `error.code.practice_not_enough_material` | Bu rejim uchun material hali kam. Yana bir nechta so'z o'rganing. | Для этого режима пока мало материала. Выучите ещё несколько слов. |
| `error.code.practice_session_active` | Sizda tugallanmagan amaliyot bor. | У вас уже есть незавершённая практика. |
| `error.code.practice_session_not_found` | Bu amaliyot topilmadi. | Эта практика не найдена. |
| `error.code.practice_session_closed` | Bu amaliyot allaqachon yakunlangan. | Эта практика уже завершена. |
| `error.code.element_not_current` | Topshiriq almashgan. Ekran yangilandi. | Задание уже сменилось. Экран обновлён. |
| `error.code.answer_already_accepted` | Bu topshiriqqa javob allaqachon qabul qilingan. | Ответ на это задание уже принят. |
| `error.code.pair_already_matched` | Bu juftlik allaqachon topilgan. | Эта пара уже собрана. |
| `error.code.invalid_answer_shape` | Javobni yuborib bo'lmadi. Ekranni yangilab, qayta urinib ko'ring. | Не получилось отправить ответ. Обновите экран и попробуйте ещё раз. |
| `error.code.unknown_element_id` | Javob bu topshiriqqa tegishli emas. Ekranni yangilang. | Ответ не относится к этому заданию. Обновите экран. |
| `error.code.replace_not_allowed` | Topshiriqni endi almashtirib bo'lmaydi. | Заменить задание больше нельзя. |
| `error.code.retry_not_available` | Xatolarni takrorlab bo'lmaydi: ular juda kam yoki umuman yo'q. | Повторить ошибки не получится: их слишком мало или нет совсем. |
| `error.code.practice_audio_unavailable` | Bu topshiriq uchun ovoz hozir mavjud emas. | Запись для этого задания сейчас недоступна. |
| `error.code.lesson_not_in_course` | Bu dars tanlangan kursga tegishli emas. | Этот урок не относится к выбранному курсу. |
| `error.code.battle_disabled` | Bellashuvlar hozir o'chirilgan. | Баттлы сейчас выключены. |
| `error.code.battle_busy` | Sizda faol bellashuv bor. Yangisini boshlash uchun uni tugating. | У вас уже есть активный баттл. Завершите его, чтобы начать новый. |
| `error.code.battle_friend_no_access` | Do'stingizda amaliyotga hali ruxsat yo'q. | У вашего друга пока нет доступа к практике. |
| `error.code.battle_material_unavailable` | Bu formatdagi bellashuv uchun material yetarli emas. Boshqa dars yoki formatni tanlang. | Для баттла в этом формате не хватает материала. Выберите другой урок или формат. |
| `error.code.battle_not_found` | Bellashuv topilmadi. | Баттл не найден. |
| `error.code.battle_not_recipient` | Bu taklifga faqat taklif qilingan kishi javob bera oladi. | Ответить на это приглашение может только тот, кого пригласили. |
| `error.code.battle_not_challenger` | Taklifni faqat uni yuborgan kishi qaytarib olishi mumkin. | Отозвать приглашение может только тот, кто его отправил. |
| `error.code.battle_closed` | Bu bellashuv allaqachon yopilgan. | Этот баттл уже закрыт. |
| `error.code.battle_wrong_state` | Bu amal hozir mavjud emas. Ekran yangilanadi. | Сейчас это действие недоступно. Экран обновится. |
| `error.code.round_not_open` | Bu raund hali boshlanmagan. | Этот раунд ещё не начался. |
| `error.code.round_closed` | Raund vaqti tugadi: javob qabul qilinmadi. | Время раунда вышло: ответ не принят. |

## Практика и баттл 2026-10 · 18-3 — на проверку носителю

> Режим «Подбери сочетание» (`resources/twa/src/i18n/uz.ts`, блок `practice: collocation`, задача 18.3): фраза на английском с пропуском и три варианта; нажатие на
> вариант сразу и есть ответ — кнопки «Проверить» нет. Подписи «Ваш ответ» / «Верный ответ» на вариантах и вердикты берутся из блоков «session» и «reveal» задачи 18.1-T
> (там же их uz-строки), здесь только новые.
>
> Что решить носителю:
> - **Пропуск** в фразе (`___`) — `bo'sh joy` (для чтения экраном: «пропуск»).
> - **Окончательность ответа**: в соло — «проверяется сразу», в баттле — «Javob yakuniy» (изменить нельзя).

| Ключ | uz | ru |
|---|---|---|
| `practice.collocation.instruction` | Bo'sh joyga mos so'zni tanlang | Выберите подходящее слово |
| `practice.collocation.blank` | bo'sh joy | пропуск |
| `practice.collocation.footnote.solo` | Javob bosilganda darhol tekshiriladi. | Ответ проверяется сразу после нажатия. |
| `practice.collocation.footnote.battle` | Javob yakuniy: o'zgartirib bo'lmaydi. | Ответ окончательный: изменить нельзя. |

## Практика и баттл 2026-10 · 18-4 — на проверку носителю

> Режим «Собери предложение» (`resources/twa/src/i18n/uz.ts`, блок `practice: sentence`, задача 18.4): строка ответа, банк слов, подписи кнопок для экранного
> чтения («Добавить: tea» / «Убрать: tea» — после двоеточия идёт само английское слово), «Начать заново», пометка «Можно и так» в разборе.
> Название режима («Gap tuzing») и общие кнопки («Tekshirish», «Bilmayman») — из раздела 18-1t и «упражнений», здесь не повторяются.
>
> Что решить носителю:
> - **«Можно и так»** (другой допустимый порядок слов в разборе) — `Bunday ham bo'ladi`; можно короче: `Yana to'g'ri`.
> - **«Начать заново»** — `Qaytadan boshlash`.
> - **Подписи кнопок со словом** читает экранный диктор: `Qo'shish: {word}` (слово из банка идёт в строку), `Olib tashlash: {word}` (слово из строки возвращается в банк).

| Ключ | uz | ru |
|---|---|---|
| `practice.sentence.line` | Sizning gapingiz | Ваше предложение |
| `practice.sentence.empty` | Quyidagi so'zlarni tartib bilan bosing | Нажимайте на слова ниже по порядку |
| `practice.sentence.progress` | {total} tadan {done} tasi yig'ildi | Собрано {done} из {total} |
| `practice.sentence.bank` | Gap uchun so'zlar | Слова для предложения |
| `practice.sentence.add` | Qo'shish: {word} | Добавить: {word} |
| `practice.sentence.remove` | Olib tashlash: {word} | Убрать: {word} |
| `practice.sentence.reset` | Qaytadan boshlash | Начать заново |
| `practice.sentence.also_correct` | Bunday ham bo'ladi | Можно и так |

## Практика и баттл 2026-10 · 18-2 — на проверку носителю

> Режим «Найди пары» (`resources/twa/src/i18n/uz.ts`, блок `practice: pairs`, задача 18.2): подписи доски, подсказки в строке состояния, слова для
> экранного чтения и итог раунда. Названия режима и сообщения об ошибках сервера уже в разделе 18-1t.
>
> Что решить носителю:
> - **«Пара»** — `juft` (как в названии режима «Juftlarni toping»); «соединить» — `juftlamoq` («{total} tadan {done} tasi juftlandi»).
> - **«Не подходит»** (слово и перевод не сочетаются) — `Mos kelmadi`; сообщение звучит как совет: «Qayta urinib ko'ring».
> - **«Раунд»** — `raund`, порядок «{rounds} raunddan {round}-raund» тот же, что в `practice.session.round_done`.
> - Слова для экранного чтения произносятся внутри карточки после слова: «mother, tanlandi» / «mother, 2-juft».
> - Английские слова на карточках остаются как есть, переводятся только подписи.

| Ключ | uz | ru |
|---|---|---|
| `practice.pairs.round` | {rounds} raunddan {round}-raund | Раунд {round} из {rounds} |
| `practice.pairs.left` | {count} ta juft qoldi | Осталась {count} пара / Осталось {count} пары / Осталось {count} пар |
| `practice.pairs.joined` | {total} tadan {done} tasi juftlandi | Соединено {done} из {total} |
| `practice.pairs.words` | So'zlar | Слова |
| `practice.pairs.translations` | Tarjimalar | Переводы |
| `practice.pairs.hint_solo` | So'zni, keyin uning tarjimasini bosing — yoki teskarisi. | Нажмите слово, затем его перевод — или наоборот. |
| `practice.pairs.hint_battle` | So'zlarni tarjimalari bilan juftlang va «Tekshirish» tugmasini bosing. Juftni almashtirish mumkin. | Соедините слова с переводами и нажмите «Проверить». Пару можно поменять. |
| `practice.pairs.pick_translation` | Endi «{text}» so'zining tarjimasini tanlang | Теперь выберите перевод слова «{text}» |
| `practice.pairs.pick_word` | Endi «{text}» tarjimasiga mos so'zni tanlang | Теперь выберите слово с переводом «{text}» |
| `practice.pairs.checking` | Tekshirilmoqda… | Проверяем… |
| `practice.pairs.correct` | To'g'ri: {word} — {translation} | Верно: {word} — {translation} |
| `practice.pairs.wrong` | Mos kelmadi. Qayta urinib ko'ring. | Не подходит. Попробуйте ещё раз. |
| `practice.pairs.ready` | Barcha juftlar tayyor. «Tekshirish» tugmasini bosing. | Все пары собраны. Нажмите «Проверить». |
| `practice.pairs.sent` | Javob yuborildi. | Ответ отправлен. |
| `practice.pairs.state.selected` | tanlandi | выбрано |
| `practice.pairs.state.correct` | to'g'ri | верно |
| `practice.pairs.state.wrong` | mos kelmadi | не подходит |
| `practice.pairs.state.paired` | {number}-juft | пара {number} |
| `practice.pairs.recap` | Raund juftlari | Пары раунда |

## Практика и баттл 2026-10 · 18-5 — на проверку носителю

> Режим «Слушай и пиши» в приложении (`resources/twa/src/i18n/uz.ts`, задача 18.5): экран диктанта (кнопка «Прослушать», плашки по числу слов, поле ввода) и разбор ответа
> (сравнение по словам, «Прослушать ещё раз»). Остальные тексты режима — названия, вердикты, причины, звук, замена задания — уже в разделе `18-1t`.
>
> Что решить носителю:
> - **Плашки «N слов»** показывают, сколько слов в записи, без букв: `{count} ta so'z` (как в списке друзей `friends.list.words`).
> - **«Прослушать ещё раз»** в разборе — `Yana eshitish` (то же, что в упражнении «Что вы услышали?», `exercise.audio.play`).
> - **Слова в сравнении** помечены значком и подписью для экранного чтения: `to'g'ri` / `xato`.

| Ключ | uz | ru |
|---|---|---|
| `practice.dictation.hint` | Istagancha tinglang va inglizcha yozing | Слушайте сколько нужно и пишите по-английски |
| `practice.dictation.playing` | Yozuv eshittirilmoqda… | Играет запись… |
| `practice.dictation.blocked` | Yozuvsiz javob bo'lmaydi. Qayta yuklang yoki topshiriqni almashtiring. | Без записи отвечать нельзя. Повторите загрузку или замените задание. |
| `practice.dictation.input` | Eshitganingizni yozing | Напишите, что услышали |
| `practice.dictation.words` | {count} ta so'z | {count} слово / слова / слов |
| `practice.dictation.typed` | Yozilgan so'zlar: {count} tadan {typed} tasi | Написано слов: {typed} из {count} |
| `practice.dictation.listen_again` | Yana eshitish | Прослушать ещё раз |
| `practice.dictation.diff.right` | to'g'ri | верно |
| `practice.dictation.diff.wrong` | xato | ошибка |
| `practice.dictation.diff_hint` | Xato bor so'zlar belgilangan. | Отмечены слова, в которых ошибка. |

## Практика и баттл 2026-10 · 18-6t — на проверку носителю

> Экраны баттла 1 на 1 в приложении (`resources/twa/src/i18n/uz.ts`, блок `// ---- battle ----`, задача 18.6-T): настройка (кого зовём, тема, формат),
> приглашение, комната, обратный отсчёт, раунды с таймером, разбор раунда, итог с реваншем, выход и сдача, а также кнопка «Баттл» и приглашения в разделе «Друзья».
> Тексты ошибок сервера для баттла (коды `docs/16` §7.6) уже в разделе `18-1t` выше. Строки `practice.hub.battle.soon_title` / `soon_text` («Баттлы скоро»)
> удалены из приложения и из раздела `18-1t`.
>
> Что решить носителю:
> - **«Баттл»** — `bellashuv` (как в `18-1t`); «Реванш» — `Revansh`; «Ничья» — `Durang`; «Сдаться» — `Taslim bo'lish`; «Соперник» — `raqib`; «Комната» — `xona`.
> - **«Раунд»** — `raund`: заголовок «Раунд 2 из 5» — `5 raunddan 2-raund`; в списке итога — `2-raund`. Порядок слов и дефис проверить.
> - **«Очки»** — `ochko`: после числа слово не меняется (`1 ochko`, `100 ochko`), поэтому у `battle.points` формы `one` и `other` совпадают.
> - **«Готов»** — `Tayyorman` («я готов»); «Готов — ждём соперника» — `Tayyorman — raqib kutilmoqda` (галочку рисует иконка, в тексте её нет).
> - **Состояния соперника** под именем: `javob bermoqda…` («отвечает…»), `javob berdi` («ответил»), `tayyor` / `tayyor emas`, `aloqa yo'q` («нет связи»),
>   `hali javob bermadi` («ещё не ответил» — про приглашение).
> - **Вердикты** разбора раунда: `To'g'ri`, `Imlo xatosi` (опечатка, как в `18-1t`), `Xato`, `O'tkazib yuborildi` («пропущено»), `Vaqt tugadi`.
> - **Причины окончания** (`battle.reason.*`): тон спокойный, без упрёков. Просьба прочитать «Siz taslim bo'ldingiz: g'alaba raqibga yozildi»
>   и «Siz o'yindan yo'qolib qoldingiz: mag'lubiyat yozildi» — не звучат ли слишком канцелярски; «yo'qolib qoldingiz» = «пропали из матча» (нет связи долго).
> - **Правила** (`battle.rules.*`) показываются перед игрой, формулировки короткие; «Tezlik ochko qo'shmaydi» = «скорость очков не добавляет».
> - **Секунды:** «{seconds} с на раунд» на карточке формата записано как `Har bir raundga {seconds} soniya` («на каждый раунд {seconds} секунд») — на узкой карточке
>   можно короче, если носитель подскажет привычную форму.
> - Обращение везде на «Вы» (`Siz`), как в остальном приложении.

| Ключ | uz | ru |
|---|---|---|
| `battle.title` | Bellashuv | Баттл |
| `battle.you` | Siz | Вы |
| `battle.opponent` | Raqib | Соперник |
| `battle.gone_title` | Bellashuv mavjud emas | Баттл недоступен |
| `battle.to_friends` | Do'stlarga | К друзьям |
| `battle.to_course` | Kursga | В курс |
| `battle.open_current` | Joriy bellashuvni ochish | Открыть текущий баттл |
| `battle.points.one` | {count} ochko | {count} очко |
| `battle.points.few` | _(в uz этой формы нет — используется `other`)_ | {count} очка |
| `battle.points.many` | _(в uz этой формы нет — используется `other`)_ | {count} очков |
| `battle.points.other` | {count} ochko | {count} очка |
| `battle.score.aria` | Hisob: siz {me}, {name} {opponent} | Счёт: вы {me}, {name} {opponent} |
| `battle.setup.title` | Yangi bellashuv | Новый баттл |
| `battle.setup.subtitle` | Mavzu va formatni tanlang | Выберите тему и формат |
| `battle.setup.friend` | Raqib | Соперник |
| `battle.setup.course` | Kurs | Курс |
| `battle.setup.lesson` | Dars | Урок |
| `battle.setup.lesson_all` | Butun kurs | Весь курс |
| `battle.setup.format` | Format | Формат |
| `battle.setup.round_seconds` | Har bir raundga {seconds} soniya | {seconds} с на раунд |
| `battle.setup.invite` | Taklif qilish | Пригласить |
| `battle.setup.inviting` | Taklif qilinmoqda… | Приглашаем… |
| `battle.setup.invite_hint` | Do'stingiz taklifni Telegram va ilovada oladi. | Друг получит приглашение в Telegram и в приложении. |
| `battle.setup.no_friend_title` | Do'stni tanlang | Выберите друга |
| `battle.setup.no_friend_text` | Bellashuv ikki kishi bilan o'ynaladi. Do'stlar ro'yxatini ochib, kerakli do'stning yonidagi «Bellashuv» tugmasini bosing. | Баттл играют вдвоём. Откройте список друзей и нажмите «Баттл» рядом с нужным. |
| `battle.setup.no_courses` | Bellashuv uchun hozircha mos kurslar yo'q. | Для баттла пока нет подходящих курсов. |
| `battle.setup.lessons_error` | Kurs darslarini yuklab bo'lmadi. | Не удалось загрузить уроки курса. |
| `battle.setup.friend_no_access` | {name} hozircha o'ynay olmaydi: do'stingizda amaliyotga ruxsat yo'q. U ochilgach, taklif qilishingiz mumkin. | {name} пока не может играть: у друга нет доступа к практике. Позвать получится, когда он откроется. |
| `battle.setup.blocked.friend.title` | Bu do'st ro'yxatda yo'q | Этого друга нет в списке |
| `battle.setup.blocked.friend.text` | Bellashuvga faqat do'stni taklif qilish mumkin. Do'stlar ro'yxatini tekshiring. | Позвать в баттл можно только друга. Проверьте список друзей. |
| `battle.setup.blocked.off.title` | Bellashuvlar hozir o'chirilgan | Баттлы сейчас выключены |
| `battle.setup.blocked.off.text` | Keyinroq qaytib keling. Yakka o'zingiz esa mashq qilishingiz mumkin: kurs amaliyotini oching. | Загляните позже. А потренироваться можно и в одиночку: откройте практику курса. |
| `battle.setup.blocked.unavailable.title` | Amaliyot hozircha mavjud emas | Практика пока недоступна |
| `battle.setup.blocked.unavailable.text` | U keyinroq ochiladi. Kurs bo'yicha odatdagidek o'qishni davom ettirishingiz mumkin. | Она откроется позже. А заниматься по курсу можно как обычно. |
| `battle.setup.reason.no_words` | Bu mavzuda bellashuv uchun so'zlar yetarli emas: {required} tadan {available} tasi. Boshqa dars yoki butun kursni tanlang. | В этой теме слов меньше, чем нужно для баттла: {available} из {required}. Выберите другой урок или весь курс. |
| `battle.setup.reason.ambiguous` | Mos so'zlar: {required} tadan {available} tasi — ko'plarining tarjimasi bir xil. Boshqa darsni tanlang. | Подходящих слов: {available} из {required} — у многих совпадают переводы. Выберите другой урок. |
| `battle.setup.reason.no_items` | Bu mavzuda shu formatdagi topshiriqlar yetarli emas: {required} tadan {available} tasi. | Заданий этого формата в теме меньше, чем нужно: {available} из {required}. |
| `battle.setup.reason.audio_pending` | Topshiriqlar uchun yozuvlar hali tayyorlanmoqda. Keyinroq qaytib keling. | Записи для заданий ещё готовятся. Загляните позже. |
| `battle.setup.reason.no_audio_words` | Bu mavzudagi so'zlar uchun hozircha yozuvlar yo'q. | Для слов этой темы пока нет записей. |
| `battle.setup.reason.unknown` | Bu format uchun material hozircha yetarli emas. | Для этого формата пока не хватает материала. |
| `battle.invite.waiting` | {name} kutilmoqda… | Ждём ответа: {name} |
| `battle.invite.waiting_anon` | Do'stingizning javobi kutilmoqda… | Ждём ответа друга… |
| `battle.invite.lead_sent` | Do'stingiz taklifni oldi. U qabul qilishi bilan xona ochiladi. | Друг получил приглашение. Как только он примет его, откроется комната. |
| `battle.invite.lead` | Qoidalar bilan tanishing va taklifni qabul qiling — xona ochiladi. | Посмотрите правила и примите приглашение — откроется комната. |
| `battle.invite.expires` | Taklif muddati tugashiga {time} qoldi | Приглашение действует ещё {time} |
| `battle.invite.accept` | Qabul qilish | Принять |
| `battle.invite.decline` | Rad etish | Отклонить |
| `battle.invite.cancel` | Bekor qilish | Отменить |
| `battle.room.title` | Xona tayyor | Комната готова |
| `battle.room.lead` | Tayyor bo'lganingizda «Tayyorman» tugmasini bosing. Ikkalangiz bossangiz, o'yin boshlanadi. | Нажмите «Готов», когда будете готовы. Матч начнётся, когда нажмут оба. |
| `battle.room.expires` | Xona yopilishiga {time} qoldi | Комната закроется через {time} |
| `battle.room.ready` | Tayyorman | Готов |
| `battle.room.ready_done` | Tayyorman — raqib kutilmoqda | Готов — ждём соперника |
| `battle.room.leave` | Chiqish | Выйти |
| `battle.player.invited` | hali javob bermadi | ещё не ответил |
| `battle.player.not_ready` | tayyor emas | не готов |
| `battle.player.ready` | tayyor | готов |
| `battle.player.answering` | javob bermoqda… | отвечает… |
| `battle.player.answered` | javob berdi | ответил |
| `battle.player.absent` | aloqa yo'q | нет связи |
| `battle.rules.title` | Qoidalar | Правила |
| `battle.rules.rounds` | Raundlar soni: {count}. Topshiriqlar ikkalangizda bir xil. | Раундов: {count}. Задания у обоих одинаковые. |
| `battle.rules.time` | Har bir raundga {seconds} soniya beriladi. Vaqtni server hisoblaydi. | На каждый раунд — {seconds} с. Время считает сервер. |
| `battle.rules.points` | Raund uchun 100 ochkogacha beriladi. Tezlik ochko qo'shmaydi. | За раунд — до 100 очков. Скорость очков не добавляет. |
| `battle.rules.points_pairs` | Har bir to'g'ri juftlik uchun 25 ochko, raundga 100 ochkogacha. Tezlik ochko qo'shmaydi. | За каждую верную пару — 25 очков, за раунд до 100. Скорость очков не добавляет. |
| `battle.rules.winner` | Ochkosi ko'p bo'lgan g'olib bo'ladi. Hisob teng bo'lsa — durang. | Побеждает тот, у кого больше очков. При равном счёте — ничья. |
| `battle.rules.final` | Raundda javob bitta va oxirgi. | Ответ в раунде один и окончательный. |
| `battle.rules.leave` | O'yindan chiqish — taslim bo'lish: g'alaba raqibga o'tadi. Uzoq vaqt yo'qolib qolish ham mag'lubiyatga olib keladi. | Выход из матча — это сдача: победа достанется сопернику. Надолго пропасть тоже значит проиграть. |
| `battle.rules.dictation` | Agar o'yin paytida ovoz yuklanmasa, raund 0 ochko beradi. Yozuv umuman bo'lmasa, o'yin bekor qilinadi. | Если звук не загрузится во время матча, раунд даст 0 очков. Если записи нет совсем, матч аннулируется. |
| `battle.audio.loading` | Ovoz yuklanmoqda: {total} tadan {loaded} tasi | Загружаем звук: {loaded} из {total} |
| `battle.audio.ready` | Ovoz yuklandi | Звук загружен |
| `battle.audio.failed` | Ovozni yuklab bo'lmadi. Usiz boshlab bo'lmaydi — qayta yuklang. | Не удалось загрузить звук. Без него начать нельзя — повторите загрузку. |
| `battle.audio.round_failed` | Ovoz yuklanmadi. Qayta yuklang: bo'lmasa, raund 0 ochko beradi. | Звук не загрузился. Повторите загрузку: если не получится, раунд даст 0 очков. |
| `battle.countdown.title` | O'yin boshlanmoqda | Матч начинается |
| `battle.countdown.go` | Start! | Старт! |
| `battle.round.title` | {rounds} raunddan {round}-raund | Раунд {round} из {rounds} |
| `battle.round.answered` | Javob qabul qilindi | Ответ принят |
| `battle.round.waiting` | Raqib kutilmoqda… | Ждём соперника… |
| `battle.round.sending` | Javob yuborilmoqda… | Отправляем ответ… |
| `battle.round.send_failed` | Javob yuborilmadi: aloqa yo'q. Raund vaqti tugamasidan qayta yuboring. | Ответ не отправился: нет связи. Повторите, пока идёт время раунда. |
| `battle.timer.label` | Raund vaqti | Время раунда |
| `battle.timer.left` | {seconds} soniya qoldi | Осталось {seconds} с |
| `battle.timer.over` | Vaqt tugadi | Время вышло |
| `battle.connection.offline` | Aloqa yo'q, qayta urinilmoqda… | Нет связи, пробуем… |
| `battle.connection.absent` | Raqibning aloqasi uzildi… {time} | Соперник потерял связь… {time} |
| `battle.connection.absent_playing` | Agar u qaytmasa, g'alaba sizga o'tadi. | Если он не вернётся, победа достанется вам. |
| `battle.connection.absent_room` | Agar u qaytmasa, xona yopiladi. | Если он не вернётся, комната закроется. |
| `battle.reveal.correct` | To'g'ri javob | Правильный ответ |
| `battle.reveal.no_answer` | Javob yo'q | Ответа нет |
| `battle.reveal.pairs_right` | To'g'ri juftliklar: {total} tadan {right} tasi | Верных пар: {right} из {total} |
| `battle.reveal.next` | Keyingi raund {seconds} soniyadan keyin… | Следующий раунд через {seconds}… |
| `battle.reveal.next_now` | Keyingi raund… | Следующий раунд… |
| `battle.reveal.last` | Natijalar {seconds} soniyadan keyin… | Итоги через {seconds}… |
| `battle.reveal.last_now` | Natijalar hisoblanmoqda… | Подводим итоги… |
| `battle.verdict.correct` | To'g'ri | Верно |
| `battle.verdict.typo` | Imlo xatosi | Опечатка |
| `battle.verdict.wrong` | Xato | Ошибка |
| `battle.verdict.skipped` | O'tkazib yuborildi | Пропуск |
| `battle.verdict.timeout` | Vaqt tugadi | Время вышло |
| `battle.result.title.won` | G'alaba | Победа |
| `battle.result.title.lost` | Mag'lubiyat | Поражение |
| `battle.result.title.draw` | Durang | Ничья |
| `battle.result.title.none` | Bellashuv bo'lib o'tmadi | Матч не состоялся |
| `battle.result.rounds` | Raundlar | Раунды |
| `battle.result.round` | {round}-raund | Раунд {round} |
| `battle.result.rematch` | Revansh | Реванш |
| `battle.result.again` | Yana taklif qilish | Пригласить снова |
| `battle.result.rematch_from` | {name} revansh taklif qilyapti | {name} предлагает реванш |
| `battle.result.rematch_text` | Format ham, mavzu ham o'sha-o'sha. Qabul qiling — xona ochiladi. | Тот же формат и та же тема. Примите, и откроется комната. |
| `battle.result.rematch_mine` | Siz revansh taklif qildingiz | Вы предложили реванш |
| `battle.result.rematch_mine_text` | Do'stingizning javobi kutilmoqda. Taklifni pastdagi tugma bilan ochishingiz mumkin. | Ждём ответа друга. Открыть приглашение можно кнопкой ниже. |
| `battle.result.open_rematch` | Revanshni ochish | Открыть реванш |
| `battle.reason.completed` | Barcha raundlar o'ynaldi. | Сыграны все раунды. |
| `battle.reason.completed_draw` | Barcha raundlar o'ynaldi, hisob teng. | Сыграны все раунды, счёт равный. |
| `battle.reason.surrender_won` | Raqib taslim bo'ldi — g'alaba sizniki. | Соперник сдался — победа ваша. |
| `battle.reason.surrender_lost` | Siz taslim bo'ldingiz: g'alaba raqibga yozildi. | Вы сдались: победа засчитана сопернику. |
| `battle.reason.absent_won` | Raqib o'yindan chiqib, qaytmadi — g'alaba sizniki. | Соперник вышел из матча и не вернулся — победа ваша. |
| `battle.reason.absent_lost` | Siz o'yindan yo'qolib qoldingiz: mag'lubiyat yozildi. | Вы пропали из матча: засчитано поражение. |
| `battle.reason.both_absent` | Ikkala o'yinchi ham yo'qoldi — bellashuv g'olibsiz yopildi. | Оба игрока пропали — матч закрыт без победителя. |
| `battle.reason.declined` | Taklif rad etildi. | Приглашение отклонено. |
| `battle.reason.invite_expired` | Taklif o'z vaqtida qabul qilinmadi. | Приглашение не приняли вовремя. |
| `battle.reason.room_expired` | Xona yopildi: o'yin o'z vaqtida boshlanmadi. | Комната закрыта: матч не начался вовремя. |
| `battle.reason.canceled` | O'yin boshlanishidan oldin bekor qilindi. | Матч отменили до начала. |
| `battle.reason.voided` | Bellashuv texnik muammo tufayli bekor qilindi. Ochkolar hisoblanmaydi. | Матч аннулирован из-за технической проблемы. Очки не засчитаны. |
| `battle.leave.room_title` | Xonadan chiqasizmi? | Выйти из комнаты? |
| `battle.leave.room_text` | O'yin bekor qilinadi, raqib bundan xabar topadi. | Матч отменится, соперник узнает об этом. |
| `battle.leave.invite_text` | Taklif qaytarib olinadi. | Приглашение будет отозвано. |
| `battle.leave.room_confirm` | Chiqish | Выйти |
| `battle.leave.match_title` | Taslim bo'lib chiqasizmi? | Сдаться и выйти? |
| `battle.leave.match_text` | Sizga mag'lubiyat yoziladi, g'alaba esa raqibga o'tadi. | Вам засчитают поражение, а победа достанется сопернику. |
| `battle.leave.match_confirm` | Taslim bo'lish | Сдаться |
| `battle.leave.stay` | Qolish | Остаться |
| `battle.live.countdown` | Startga {seconds} | Старт через {seconds} |
| `battle.live.round` | {rounds} raunddan {round}-raund. Vaqt ketmoqda. | Раунд {round} из {rounds}. Время пошло. |
| `battle.live.waiting` | Javob qabul qilindi. Raqib kutilmoqda. | Ответ принят. Ждём соперника. |
| `battle.live.reveal` | Raund tugadi. {verdict}. | Раунд завершён. {verdict}. |
| `battle.friends.button` | Bellashuv | Баттл |
| `battle.friends.button_aria` | {name} bilan bellashuv | Баттл с другом: {name} |
| `battle.friends.active` | Bellashuv davom etmoqda | Идёт баттл |
| `battle.friends.status.invited` | Javob kutilmoqda | Ждём ответа |
| `battle.friends.status.room` | Xona | Комната |
| `battle.friends.status.countdown` | Start | Старт |
| `battle.friends.status.playing` | O'yin | Игра |

## Практика и баттл 2026-10 · 18-7b — на проверку носителю

> Входы в практику (`resources/twa/src/i18n/uz.ts`, задача 18.7b): кнопка на экране «Итог занятия» и подпись кнопки-иконки в строке урока на экране курса.
> Название раздела («Amaliyot», «Практика») — из раздела 18-1t, здесь не повторяется.
>
> Что решить носителю:
> - **«Практика урока» / «Практика курса»** на итоговом экране (вторичная кнопка под «Asosiy sahifaga»): `Dars amaliyoti` / `Kurs amaliyoti` (изафет:
>   «практика урока», «практика курса»). Если естественнее глагольная форма — `Darsni mashq qilish` / `Kursni mashq qilish`.
> - **Подпись кнопки-иконки в строке урока** читает экранный диктор, у кнопки нет текста: `Amaliyot: {place}`, где `{place}` — «2-modul · 4-dars»
>   (то же сочетание, что в шапке тренировки).

| Ключ | uz | ru |
|---|---|---|
| `finished.practice_lesson` | Dars amaliyoti | Практика урока |
| `finished.practice_course` | Kurs amaliyoti | Практика курса |
| `course.practice_lesson` | Amaliyot: {place} | Практика: {place} |

## Практика и баттл 2026-10 · 18-9t — на проверку носителю

> Исправления сольной практики в приложении после ревью (`resources/twa/src/i18n/uz.ts`, задача 18.9t): вердикт «Неверно» у сочетания и предложения,
> «ответ уже засчитан раньше», подсказка после потерянного ответа сервера, две причины недоступности режима на карточке хаба.
> Кнопки взяты из уже проверенных строк: «Повторить» — `common.retry` (`Qayta urinish`), «Сейчас без звука» — `practice.audio.silent` (`Hozircha ovozsiz`).
> Строка `practice.hub.reason.no_items` **изменена** — исправлена на месте, в разделе `18-1t`; здесь она не повторяется.
>
> Что решить носителю:
> - **«Неверно»** — `Noto'g'ri`: то же слово, что в вердикте упражнения тренировки (`exercise.verdict.wrong`). «Tuzatish kerak» («нужно исправить»)
>   остаётся только у диктанта: там текст можно написать лучше, а у выбора варианта и сборки предложения ответ окончательный.
> - **«Засчитан ответ, отправленный раньше»** — `Avval yuborilgan javob hisobga olindi.`: показывается, когда сервер уже принял ответ на это задание
>   (другая вкладка или потерянный ответ), а что именно ответили и какой был верный, экран не знает.
> - **Подсказка после потерянного ответа** — `Serverdan javob kelmadi. Javobingizni endi o'zgartirib bo'lmaydi — uni yana yuboring.`: ответ мог дойти
>   до сервера, поэтому менять его нельзя, его отправляют ещё раз. Проверить тон («Javobingizni» — обращение «Siz») и длинное тире.
> - **Две причины на карточке режима.** `no_items` («заданий для темы нет вообще», кнопки «Darsni o'rganish» нет) и `items_locked` («задания есть, они
>   откроются, когда выучены слова урока», кнопка «Darsni o'rganish» есть). Тире в `items_locked` — как в подсказках раздела `18-1t`.

| Ключ | uz | ru |
|---|---|---|
| `practice.verdict.wrong_final` | Noto'g'ri | Неверно |
| `practice.reveal.earlier` | Avval yuborilgan javob hisobga olindi. | Засчитан ответ, отправленный раньше. |
| `practice.session.resend_note` | Serverdan javob kelmadi. Javobingizni endi o'zgartirib bo'lmaydi — uni yana yuboring. | Ответа от сервера нет. Свой ответ уже не изменить — отправьте его ещё раз. |
| `practice.hub.reason.items_locked` | Dars so'zlarini o'rganing — topshiriqlar ochiladi. | Выучите слова урока — задания откроются. |

## Практика и баттл 2026-10 · 18-6b — на проверку носителю

> Личное сообщение бота с приглашением на баттл (`lang/uz/battle.php`, задача 18.6b; `docs/16` §8.7). Приходит другу в личный чат, под текстом одна кнопка,
> которая открывает баттл в приложении. Пример целиком (ru): «Bek зовёт вас на баттл: Найди пары, Английский A1 · Модуль 1 · Урок 3. Приглашение действует 5 минут.»
>
> Что решить носителю:
> - **Порядок слов** в `battle.dm.invited`: `{name} sizni bellashuvga chaqiryapti: {format}, {place}. {validity}` — то же начало, что у карточки приглашения в приложении
>   (`practice.hub.battle.invited_by`). Двоеточие и запятая после формата — не слишком ли по-русски.
> - **Названия форматов** (`battle.mode.*`) — те же, что на карточках режимов в приложении (`practice.mode.*.title`), здесь повторены, потому что бот не читает файл приложения.
> - **Срок** (`battle.dm.validity`): `Taklif {count} daqiqa amal qiladi.` («Приглашение действует N минут»). Число — из настройки, форма слова не меняется.
> - **Урок** (`battle.dm.lesson`): `{stage}-modul · {number}-dars` — то же сочетание, что в шапке тренировки; `battle.dm.lesson_no_stage` — урок без модуля.
> - **Кнопка** (`battle.dm.open`): `Bellashuvni ochish` («Открыть баттл»). **Без имени** (`battle.anonymous`): `Do'stingiz` («ваш друг»).

| Ключ | uz | ru |
|---|---|---|
| `battle.anonymous` | Do'stingiz | Ваш друг |
| `battle.mode.pairs` | Juftlarni toping | Найди пары |
| `battle.mode.collocation` | So'z birikmasini tanlang | Подбери сочетание |
| `battle.mode.sentence` | Gap tuzing | Собери предложение |
| `battle.mode.dictation` | Eshiting va yozing | Слушай и пиши |
| `battle.dm.invited` | :name sizni bellashuvga chaqiryapti: :format, :place. :validity | :name зовёт вас на баттл: :format, :place. :validity |
| `battle.dm.validity` | Taklif :count daqiqa amal qiladi. | Приглашение действует :count минуту / минуты / минут. |
| `battle.dm.open` | Bellashuvni ochish | Открыть баттл |
| `battle.dm.lesson` | :stage-modul · :number-dars | Модуль :stage · Урок :number |
| `battle.dm.lesson_no_stage` | :number-dars | Урок :number |

## Практика и баттл 2026-10 · 18-10t — на проверку носителю

> Исправления экранов баттла 1 на 1 в приложении после ревью (`resources/twa/src/i18n/uz.ts`, задача 18.10t) и один код ошибки сервера, добавленный
> в 18.9b. Кнопки взяты из уже проверенных строк: «Повторить» — `common.retry`, «Принять» — `battle.invite.accept`, «Открыть реванш» — `battle.result.open_rematch`.
>
> **Группа «Заменённые строки» — это строки, которые уже есть в более ранних разделах (`18-6t`, `18-1t`, «Редизайн»): у них изменился текст.
> Прежний текст в тех разделах устарел, проверять нужно эти.**
>
> Что решить носителю:
> - **Полоса «Соперник потерял связь»** (`battle.connection.absent*`) теперь из двух строк: «Raqibning aloqasi uzildi.» и под ней, с числом секунд,
>   которые сервер ещё ждёт соперника (число идёт назад каждую секунду): «Agar u {seconds} soniya ichida qaytmasa, g'alaba sizga o'tadi.» В комнате и в отсчёте
>   победы нет, матч отменяется: «…o'yin bekor qilinadi.» Проверить «soniya ichida» («за N секунд») и «sizga o'tadi» («достанется вам»).
> - **«Сервер не отвечает»** (`battle.connection.offline_server`, `battle.round.send_failed_server`) — для случая, когда не отвечает сам сервер (ошибка 5xx, лимит запросов), в отличие
>   от «Aloqa yo'q» (`battle.connection.offline`, `battle.round.send_failed`), когда пропала сеть. Раньше при любом сбое писали «нет связи».
> - **«Матч прерван»** (`battle.result.title.aborted`): матч начался и оборвался (оба игрока пропали, сервер аннулировал матч после старта). Отличать от «Bellashuv bo'lib o'tmadi»
>   («матч не состоялся»: приглашение отклонили, не приняли вовремя, комната закрылась до старта).
> - **Причина для диктанта** (`battle.reason.voided_audio`): запись не загрузилась и на сервере её тоже нет, матч отменён. Для остальных форматов остаётся прежняя
>   строка `battle.reason.voided` («техническая проблема»).
> - **«Реванш уже идёт»** (`battle.result.rematch_on`, `battle.result.rematch_on_text`): реванш уже открыт (друг принял предложение или ученик принял его на другом устройстве);
>   под текстом кнопка «Revanshni ochish».
> - **Подсказка при приглашении** (`battle.setup.invite_hint`, `battle.invite.lead_sent`) больше не обещает сообщение в Telegram: друг видит приглашение в разделе «Do'stlar»
>   (название раздела — `friends.title`), а сообщение от бота получит, только если разрешил боту писать ему.
> - **Последняя пара** (`practice.pairs.auto_last`): в баттле, когда собраны все пары, кроме одной, последняя подбирается сама; строка под колонками говорит об этом, чтобы
>   ученик проверил и нажал «Tekshirish» (`exercise.check`).
> - **`error.code.not_friends`** теперь без слова «musobaqa» («вызов»): код общий для баттла и для соревнования с другом, текст подходит обоим.
> - **`error.code.request_id_reused`** — сервер отвечает так, когда один и тот же идентификатор запроса использован для запроса другого вида (редко, после обновления экрана всё в порядке).

| Ключ | uz | ru |
|---|---|---|
| `battle.connection.offline_server` | Server javob bermayapti, qayta urinilmoqda… | Сервер не отвечает, пробуем ещё раз… |
| `battle.round.send_failed_server` | Javob yuborilmadi: server javob bermayapti. Raund vaqti tugamasidan qayta yuboring. | Ответ не отправился: сервер не отвечает. Повторите, пока идёт время раунда. |
| `battle.result.title.aborted` | Bellashuv to'xtatildi | Матч прерван |
| `battle.reason.voided_audio` | Bellashuv bekor qilindi: yozuv mavjud emas. Ochkolar hisoblanmaydi. | Матч отменён: запись недоступна. Очки не засчитаны. |
| `battle.result.rematch_on` | Revansh boshlandi | Реванш уже идёт |
| `battle.result.rematch_on_text` | Revansh xonasi ochiq. Unga pastdagi tugma orqali qaytishingiz mumkin. | Комната реванша открыта. Вернуться в неё можно кнопкой ниже. |
| `practice.pairs.auto_last` | Oxirgi juft o'zi tanlandi. Hammasini tekshirib chiqing va «Tekshirish» tugmasini bosing. | Последняя пара подобрана сама. Проверьте всё и нажмите «Проверить». |
| `error.code.request_id_reused` | So'rov allaqachon ishlatilgan. Ekranni yangilang. | Запрос уже использован. Обновите экран. |

Заменённые строки (прежний текст в разделах `18-6t`, `18-1t`, «Редизайн» устарел):

| Ключ | uz | ru |
|---|---|---|
| `battle.connection.absent` | Raqibning aloqasi uzildi. | Соперник потерял связь. |
| `battle.connection.absent_playing` | Agar u {seconds} soniya ichida qaytmasa, g'alaba sizga o'tadi. | Если не вернётся за {seconds} с, победа ваша. |
| `battle.connection.absent_room` | Agar u {seconds} soniya ichida qaytmasa, o'yin bekor qilinadi. | Если не вернётся за {seconds} с, матч отменится. |
| `battle.setup.invite_hint` | Do'stingiz taklifni «Do'stlar» bo'limida ko'radi (ruxsat bergan bo'lsa, botdan xabar ham oladi). | Друг увидит приглашение в разделе «Друзья» (и получит сообщение от бота, если разрешил). |
| `battle.invite.lead_sent` | Do'stingiz taklifni «Do'stlar» bo'limida ko'radi (ruxsat bergan bo'lsa, botdan xabar ham oladi). U qabul qilishi bilan xona ochiladi. | Друг увидит приглашение в разделе «Друзья» (и получит сообщение от бота, если разрешил). Как только он примет его, откроется комната. |
| `error.code.not_friends` | Buni faqat do'st bilan qilish mumkin. | Это можно сделать только с другом. |

## Практика и баттл 2026-10 · 18-11b — на проверку носителю

> Две подсказки на карточке режима в хабе практики (`resources/twa/src/i18n/uz.ts`, задача 18.11b, доводка по повторному ревью). Остальные строки задачи
> (название места незавершённой практики, «Davom etish») берутся из уже проверенных: «2-modul · 4-dars» — `training.lesson_header`, «Davom etish» — `practice.hub.continue`.
>
> Что решить носителю:
> - **Хаб курса, причина `items_locked`** (`practice.hub.reason.items_locked_course`): рядом стоит кнопка «Darslarga» («К урокам»), поэтому речь о словах **уроков**,
>   а не одного урока. Прежняя строка для хаба одного урока (`practice.hub.reason.items_locked`, «Dars so'zlarini o'rganing — …», раздел `18-9t`) не изменилась.
>   Здесь `Darslardagi so'zlarni o'rganing` («выучите слова в уроках»); если естественнее `Darslar so'zlarini o'rganing` — заменить.
> - **«Заданий пока мало»** (`practice.hub.reason.no_items_few`): в теме уже есть одно-два задания, но для сессии нужно три (или пять). Не путать с `practice.hub.reason.no_items`
>   («заданий для темы нет вообще», раздел `18-1t`). Числа — как в строках «выполнено N из M» (`{required} tadan {available} tasi`, «из M — N штук»). Проверить `kam` («мало»)
>   и порядок слов; кнопки «Darsni o'rganish» у этой причины нет (выучить больше слов задания не добавит).

| Ключ | uz | ru |
|---|---|---|
| `practice.hub.reason.items_locked_course` | Darslardagi so'zlarni o'rganing — topshiriqlar ochiladi. | Выучите слова уроков — задания откроются. |
| `practice.hub.reason.no_items_few` | Topshiriqlar hozircha kam: {required} tadan {available} tasi. | Заданий пока мало: {available} из {required}. |

## Практика и баттл 2026-10 · 18-10f — на проверку носителю

> Правка экранов баттла в приложении после повторного ревью (`resources/twa/src/i18n/uz.ts`, задача 18.10f). Одна новая строка; остальные тексты правки (ссылка на свой
> баттл на экране итогов, полоса «Соперник потерял связь» в последнюю секунду) взяты из уже проверенных строк.
>
> Что решить носителю:
> - **Отказ при «Принять»** (`battle.invite.mode_disabled`): формат (режим) баттла выключили после того, как пришло приглашение. Тому, кто принимает, выбирать другой формат
>   не из чего — у него только «Qabul qilish» и «Rad etish», — поэтому текст сказан про приглашение. На экране настройки баттла остаётся прежний `error.code.practice_mode_disabled`
>   («Bu rejim hozir o'chirilgan. Boshqasini tanlang.»). Проверить «format» (в экранах баттла везде «format», см. `battle.setup.format`) и «qabul qila olmaysiz» («вы не можете принять»).

| Ключ | uz | ru |
|---|---|---|
| `battle.invite.mode_disabled` | Bu format hozir o'chirilgan — taklifni qabul qila olmaysiz. | Этот формат сейчас выключен — принять приглашение нельзя. |

## Лимиты практики 2026-11 · G1 (backend) — на проверку носителю

> Тексты сервера для 403 `practice_limit_reached` (`lang/uz/practice.php`, `lang/ru/practice.php`; английский в `lang/en/practice.php` — для консоли и тестов).
> Это `message` ответа API: приложение показывает окно Pro по коду, а текст — запасной вариант для любого другого клиента.
> `{0}` — лимит 0 (вид только для Pro), `[1,*]` — лимит исчерпан, `:limit` — число.
> Термины — как в приложении (раздел «G1 (TWA)» ниже): «amaliyot» — практика, «bellashuv» — баттл; «chaqirish» — позвать друга, «taklif» — приглашение друга.
>
> Что решить носителю:
> - **«kuniga :limit marta amaliyot»** — «практика :limit раз в день»: естественно ли, или лучше «kuniga :limit ta amaliyot».
> - **«do'stni bellashuvga chaqirish»** — как в уведомлении бота `battle.invited` («sizni bellashuvga chaqiryapti»).
> - Апостроф в «Pro'da», «Free'da» — как в остальных строках (`billing.*`).

| Ключ | uz | ru |
|---|---|---|
| `practice.limit_reached.sessions` `{0}` | Amaliyot Pro'da mavjud. | Практика доступна в Pro. |
| `practice.limit_reached.sessions` `[1,*]` | Bugungi bepul amaliyot tugadi: Free'da kuniga :limit marta amaliyot. Pro'da cheklov yo'q. | Бесплатная практика на сегодня закончилась: на Free — :limit сессия/сессии/сессий практики в день. В Pro — без ограничений. |
| `practice.limit_reached.battles` `{0}` | Do'stni bellashuvga chaqirish Pro'da mavjud. Do'stning taklifini qabul qilish har doim mumkin. | Звать друзей на баттл можно в Pro. Принять приглашение друга можно всегда. |
| `practice.limit_reached.battles` `[1,*]` | Bugungi bepul bellashuvlar tugadi: Free'da do'stni kuniga :limit marta bellashuvga chaqirish mumkin. Do'stning taklifini qabul qilish har doim mumkin. | Бесплатные баттлы на сегодня закончились: на Free звать друга на баттл можно :limit раз/раза/раз в день. Принять приглашение друга можно всегда. |

## Лимиты практики 2026-11 · G1 (TWA) — на проверку носителю

> Бесплатный тариф получает две сессии практики и один баттл в день (`docs/18` §3, `resources/twa/src/i18n/uz.ts`, задача G1-TWA). Приложение пишет, сколько осталось,
> а когда лимит кончился — открывает окно Pro. Названия «Pro», «Free», «amaliyot», «bellashuv» и кнопки взяты из уже проверенных строк.
>
> Что решить носителю:
> - **Остаток** (`practice.limit.sessions`, `battle.limit.left`): «Bugun bepul: 2 tadan 1 tasi qoldi» — «Сегодня бесплатно: осталось 1 из 2»; «Bugungi bellashuvlar: 1 tadan 1 tasi qoldi» —
>   «Баттлов сегодня: осталось 1 из 1». Порядок «{M} tadan {N} tasi» взят из `practice.hub.reason.no_items_few` («{required} tadan {available} tasi»). Когда осталось 0 из 2 (лимит есть, всё потрачено), строка та же
>   («2 tadan 0 tasi qoldi»); если для нуля естественнее другая фраза — сказать, отдельную строку для нуля заведём. Когда сам лимит равен 0 (вид «только Pro»), строки нет вовсе:
>   «0 tadan 0 tasi qoldi» ничего не говорит; вместо неё — окно Pro со своими словами (пункт «Вид «только Pro»» ниже).
> - **«Баттл»** (`battle.limit.left`, `paywall.lead_practice_limit_battles*`): `bellashuv`, как во всех строках баттла (разделы `18-1t`, `18-6t`, сообщения бота). Слово «battl» не берём:
>   его нет нигде в приложении. «Chaqiruv» и «musobaqa» не подходят: по-русски это «вызов», а «Вызовы» в разделе «Do'stlar» (`friends.challenge.*`) — недельные соревнования друзей, это другое.
> - **«Практика»** (`paywall.lead_practice_limit_sessions*`): `amaliyot`, как название раздела (`practice.hub.title` = «Amaliyot»). По-русски здесь «практика», не «тренировка»: тренировкой
>   в приложении названы занятия по карточкам. «Yangisi» — «новая» (единственное число, как «Новая» в ru), «Yangilari» — «новые» (баттлы).
> - **Окно Pro при исчерпанном лимите** — два варианта на каждый вид, по режиму окна:
>   - пока Pro только «скоро» (`..._soon`): «Bugungi bepul amaliyot tugadi (2 tadan 2 tasi). Yangisi — ertaga soat 00:00 da.» — «Бесплатная практика на сегодня закончилась (2 из 2). Новая — завтра в 00:00.»
>     Дальше окно говорит `paywall.soon` («Pro tez orada ochiladi»), поэтому обещания «сразу с Pro» здесь нет;
>   - когда Pro можно купить: то же и «yoki darhol Pro bilan» («или сразу с Pro»): «… Yangisi — ertaga soat 00:00 da yoki darhol Pro bilan.»
>
>   Проверить «tugadi» («закончилась»), «Yangisi / Yangilari», «darhol Pro bilan».
> - **Вид «только Pro»** (лимит 0: сервер так отключает бесплатную часть вида целиком; `paywall.lead_practice_limit_battles_pro`). Ничего не потрачено и завтра не вернётся, поэтому слов
>   «tugadi» («закончилось»), «ertaga» («завтра») и числа здесь нет, и «yoki darhol Pro bilan» тоже: окно просто говорит, что это есть в Pro.
>   - баттлы: «Do'stni bellashuvga chaqirish Pro'da mavjud. Do'stning taklifini qabul qilish har doim mumkin.» — «Звать друзей на баттл можно в Pro. Принять приглашение друга можно всегда.»
>     Вторая фраза нужна, потому что принять приглашение друга можно всегда, даже без Pro. «Chaqirish» — позвать друга (как в разделе «G1 (backend)»), «taklif» — приглашение друга,
>     «Pro'da mavjud» — «доступно в Pro» (как в `paywall.lead_practice`), «har doim mumkin» — «всегда можно»;
>   - практика: окно берёт слово о практике, и оно не называет баттлы там, где они не в Pro (бесплатный тариф их получает, или они выключены):
>     - баттлы тоже только в Pro — уже проверенная `paywall.lead_practice`: «Amaliyot — so'zlarni mustahkamlash o'yinlari va do'stlar bilan bellashuvlar — Pro'da mavjud.» — «Практика — игры на закрепление слов и баттлы с друзьями — доступна в Pro.»;
>     - иначе — новая `paywall.lead_practice_solo`: «Amaliyot — so'zlarni mustahkamlash o'yinlari — Pro'da mavjud.» — «Практика — игры на закрепление слов — доступна в Pro.» Это та же фраза без «va do'stlar bilan bellashuvlar».
>       Её же говорит окно, когда практика за Pro целиком (`PRACTICE_PLAN=pro`), а баттлы выключены.
>
>   Проверить естественность «Do'stni bellashuvga chaqirish» и «Do'stning taklifini qabul qilish», а в «Amaliyot — so'zlarni mustahkamlash o'yinlari — Pro'da mavjud» — что фраза читается без хвоста про баттлы.
> - **Когда лимит вернётся** (`paywall.reset_tomorrow`, `paywall.reset_at`): подставляется в окно вместо `{when}`. Обычно сброс — начало следующих суток ученика: «ertaga soat 00:00 da»
>   («завтра в 00:00»). Если часы телефона сбиты и приложение не может поручиться за день, остаётся одно время: «soat 19:00 da» («в 19:00»). Проверить «soat … da».
> - **Пункт списка «Что даёт Pro»** (`benefits.practice`): «Amaliyot va bellashuvlar kunlik limitsiz» — по образцу `benefits.new_words` («Yangi so'zlar kunlik limitsiz»). Список виден в окне Pro
>   и на экране «Obuna»; этот пункт — только там, где сервер его разрешает (слово `practice.pro_promise` из `/me`: при выключенной практике, вне пилота и когда Pro нечего снимать его нет). Когда баттлы выключены, вместо него
>   `benefits.practice_solo`: «Amaliyot kunlik limitsiz» («Практика без дневного лимита») — без «va bellashuvlar».
> - **`error.code.practice_limit_reached`** — запасной текст на случай, когда сервер отказал по лимиту, но не прислал цифры (обычно вместо него открывается окно Pro): «Bugungi bepul limit
>   tugadi. U ertaga yangilanadi.» — «Бесплатный лимит на сегодня закончился. Он обновится завтра.»

| Ключ | uz | ru |
|---|---|---|
| `practice.limit.sessions` | Bugun bepul: {limit} tadan {remaining} tasi qoldi | Сегодня бесплатно: осталось {remaining} из {limit} |
| `battle.limit.left` | Bugungi bellashuvlar: {limit} tadan {remaining} tasi qoldi | Баттлов сегодня: осталось {remaining} из {limit} |
| `paywall.lead_practice_limit_sessions` | Bugungi bepul amaliyot tugadi ({limit} tadan {limit} tasi). Yangisi — {when} yoki darhol Pro bilan. | Бесплатная практика на сегодня закончилась ({limit} из {limit}). Новая — {when} или сразу с Pro. |
| `paywall.lead_practice_limit_sessions_soon` | Bugungi bepul amaliyot tugadi ({limit} tadan {limit} tasi). Yangisi — {when}. | Бесплатная практика на сегодня закончилась ({limit} из {limit}). Новая — {when}. |
| `paywall.lead_practice_limit_battles` | Bugungi bepul bellashuvlar tugadi ({limit} tadan {limit} tasi). Yangilari — {when} yoki darhol Pro bilan. | Бесплатные баттлы на сегодня закончились ({limit} из {limit}). Новые — {when} или сразу с Pro. |
| `paywall.lead_practice_limit_battles_soon` | Bugungi bepul bellashuvlar tugadi ({limit} tadan {limit} tasi). Yangilari — {when}. | Бесплатные баттлы на сегодня закончились ({limit} из {limit}). Новые — {when}. |
| `paywall.lead_practice_limit_battles_pro` | Do'stni bellashuvga chaqirish Pro'da mavjud. Do'stning taklifini qabul qilish har doim mumkin. | Звать друзей на баттл можно в Pro. Принять приглашение друга можно всегда. |
| `paywall.lead_practice_solo` | Amaliyot — so'zlarni mustahkamlash o'yinlari — Pro'da mavjud. | Практика — игры на закрепление слов — доступна в Pro. |
| `paywall.reset_tomorrow` | ertaga soat {time} da | завтра в {time} |
| `paywall.reset_at` | soat {time} da | в {time} |
| `benefits.practice` | Amaliyot va bellashuvlar kunlik limitsiz | Практика и баттлы без дневного лимита |
| `benefits.practice_solo` | Amaliyot kunlik limitsiz | Практика без дневного лимита (баттлы выключены) |
| `error.code.practice_limit_reached` | Bugungi bepul limit tugadi. U ertaga yangilanadi. | Бесплатный лимит на сегодня закончился. Он обновится завтра. |

## Состав Pro после G1 2026-11 · лендинг и счёт Stars — на проверку носителю

> Практика и баттлы без дневного лимита теперь входят в Pro (G1). В публичных текстах эта строка показывается **только когда практика открыта всем**
> (`PRACTICE_ACCESS=all`) и Pro есть что снимать: у Free есть дневной лимит на практику или практика целиком в Pro (`PRACTICE_PLAN=pro`); при `pilot` и `off` её нет, чтобы не обещать то, чем нельзя пользоваться
> (`ProPromises::publicPractice()`; в TWA то же правило приходит словом `practice.pro_promise` из `/me`). Баттлы называются только пока они включены (`PRACTICE_BATTLE`) и у Free есть лимит на них
> (или практика целиком в Pro); если баттлы выключены — строка про одну практику,
> как в TWA (`benefits.practice_solo`). Поэтому у счёта три варианта текста на каждый срок: прежний, «с практикой и баттлами» и «с практикой»; выбирает код, не шаблон.
> Термины те же, что в TWA (`benefits.practice`, раздел «Лимиты практики 2026-11 · G1 (TWA)»): «Amaliyot» — практика, «bellashuvlar» — баттлы.
> Пункт тарифной карточки Pro `landing.pricing.pro.features.1` — это заготовка `:practice`, её заменяет строка `landing.limits.pro_practice` или
> `landing.limits.pro_practice_solo` (или пункт пропадает); в таблицах выше номера пунктов Pro сдвинулись на один (`.1` — практика, `.2-.5` — прежние пункты 1-4).
> Проверить: «yangi so'zlar, amaliyot va bellashuvlar kunlik limitsiz» — «kunlik limitsiz» относится ко всем трём подряд («новые слова, практика и баттлы без дневного лимита»).
> В описании счёта Telegram разрешает не больше 255 знаков: у месячного варианта «с практикой» короче хвост («Har 30 kunda avtomatik yangilanadi; o'chirish: /pro.»), у годового нет «(365 kun)» — «1 yilga» уже говорит о сроке.

### Лендинг, карточка Pro (`lang/uz/landing.php`, блок `limits`)

| Ключ | uz | ru |
|---|---|---|
| `landing.limits.pro_practice` | Amaliyot va bellashuvlar kunlik limitsiz | Практика и баттлы без дневного лимита |
| `landing.limits.pro_practice_solo` | Amaliyot kunlik limitsiz | Практика без дневного лимита |

### Описание счёта Telegram Stars «с практикой и баттлами» и «с практикой» (`lang/uz/billing.php`, блок `stars.invoice`)

| Ключ | uz | ru |
|---|---|---|
| `billing.stars.invoice.description_month_practice` | Muhrla Pro: yangi so'zlar, amaliyot va bellashuvlar kunlik limitsiz, so'zni yozish va misoldagi bo'sh joy mashqlari, 20 tagacha to'plam (2000 tadan so'z), seriyani muzlatish, IELTS va SAT testlari. Har 30 kunda avtomatik yangilanadi; o'chirish: /pro. | Подписка Muhrla Pro: новые слова, практика и баттлы без дневного лимита, упражнения «Написание слова» и «Пропуск в примере», свои колоды до 20 по 2000 слов, заморозки серии, пробные тесты IELTS и SAT. Автопродление каждые 30 дней; отключить: /pro. |
| `billing.stars.invoice.description_year_practice` | Muhrla Pro 1 yilga: yangi so'zlar, amaliyot va bellashuvlar kunlik limitsiz, so'zni yozish va misoldagi bo'sh joy mashqlari, 20 tagacha to'plam (2000 tadan so'z), seriyani muzlatish, IELTS va SAT testlari. Bir martalik to'lov, avtoyangilashsiz. | Muhrla Pro на 1 год (365 дней): новые слова, практика и баттлы без дневного лимита, упражнения «Написание слова» и «Пропуск в примере», свои колоды до 20 по 2000 слов, заморозки серии, пробные тесты IELTS и SAT. Разовая оплата без автопродления. |
| `billing.stars.invoice.description_quarter_practice` | Muhrla Pro 3 oyga: yangi so'zlar, mustahkamlash mashqlari va bellashuvlar cheklovsiz. Yozish, gap to'ldirish, 20 tagacha to'plam (har biriga 2000 so'zgacha), zaxira kunlar, IELTS va SAT sinov imtihonlari. Bir martalik to'lov. Obuna avtomatik uzaymaydi. | Muhrla Pro на 3 месяца (90 дней): новые слова, практика и баттлы без дневного лимита, упражнения «Написание слова» и «Пропуск в примере», свои колоды до 20 по 2000 слов, заморозки серии, пробные тесты IELTS и SAT. Разовая оплата без автопродления. |
| `billing.stars.invoice.description_month_practice_solo` | Muhrla Pro: yangi so'zlar va amaliyot kunlik limitsiz, so'zni yozish va misoldagi bo'sh joy mashqlari, 20 tagacha to'plam (2000 tadan so'z), seriyani muzlatish, IELTS va SAT testlari. Har 30 kunda avtomatik yangilanadi; o'chirish: /pro. | Подписка Muhrla Pro: новые слова и практика без дневного лимита, упражнения «Написание слова» и «Пропуск в примере», свои колоды до 20 по 2000 слов, заморозки серии, пробные тесты IELTS и SAT. Автопродление каждые 30 дней; отключить: /pro. |
| `billing.stars.invoice.description_year_practice_solo` | Muhrla Pro 1 yilga: yangi so'zlar va amaliyot kunlik limitsiz, so'zni yozish va misoldagi bo'sh joy mashqlari, 20 tagacha to'plam (2000 tadan so'z), seriyani muzlatish, IELTS va SAT testlari. Bir martalik to'lov, avtoyangilashsiz. | Muhrla Pro на 1 год (365 дней): новые слова и практика без дневного лимита, упражнения «Написание слова» и «Пропуск в примере», свои колоды до 20 по 2000 слов, заморозки серии, пробные тесты IELTS и SAT. Разовая оплата без автопродления. |
| `billing.stars.invoice.description_quarter_practice_solo` | Muhrla Pro 3 oyga: yangi so'zlar va mustahkamlash mashqlari cheklovsiz. Yozish, gap to'ldirish, 20 tagacha to'plam (har biriga 2000 so'zgacha), zaxira kunlar, IELTS va SAT sinov imtihonlari. Bir martalik to'lov. Obuna avtomatik uzaymaydi. | Muhrla Pro на 3 месяца (90 дней): новые слова и практика без дневного лимита, упражнения «Написание слова» и «Пропуск в примере», свои колоды до 20 по 2000 слов, заморозки серии, пробные тесты IELTS и SAT. Разовая оплата без автопродления. |

## Оферта и политика конфиденциальности 2026-11 · R2 — на проверку носителю и юристу

> Черновики оферты и политики (`lang/uz/legal.php`) заменили заглушки. Решение владельца 03.11.2026: узбекские тексты выходят без проверки
> носителем, а сами документы до запуска проверяет юрист; пока `SITE_LEGAL_DRAFT=true`, на страницах видна пометка «Qoralama» и стоит `noindex`.
> Места, которые заполняет владелец или юрист, помечены `[для юриста: …]` / `[yurist uchun: …]`. Токены `{contact}` и `{requisites}` подставляет страница.
> Прежние строки `legal.*` из раздела «Публичный сайт» перенесены сюда: разделы теперь `sections.N.title` и `sections.N.text`.

| Ключ | uz | ru |
|---|---|---|
| `legal.draft_notice` | Qoralama. Matn yurist tekshiruvida va hozircha amaldagi hujjat hisoblanmaydi. | Черновик. Текст находится на проверке у юриста и пока не является действующим документом. |
| `legal.placeholder` | Bo'lim matni xizmat egasi tomonidan taqdim etiladi. | Текст раздела будет предоставлен владельцем. |
| `legal.back` | Bosh sahifaga | На главную |
| `legal.contact_fallback` | Muhrla botidagi /paysupport buyrug'i | команда /paysupport в боте Muhrla |
| `legal.requisites_missing` | [Xizmat egasi: ijrochi rekvizitlarini kiriting - nomi, STIR, manzil, bank rekvizitlari, telefon, e-mail] | [Владелец сервиса: указать реквизиты исполнителя - наименование, ИНН, адрес, банковские реквизиты, телефон, e-mail] |
| `legal.requisite.name` | Nomi | Наименование |
| `legal.requisite.inn` | STIR | ИНН |
| `legal.requisite.address` | Manzil | Адрес |
| `legal.requisite.bank` | Bank | Банк |
| `legal.requisite.bank_account` | Hisob raqami | Расчётный счёт |
| `legal.requisite.mfo` | MFO | МФО |
| `legal.requisite.phone` | Telefon | Телефон |
| `legal.requisite.email` | E-mail | E-mail |
| `legal.offer.title` | Ommaviy oferta | Публичная оферта |
| `legal.offer.sections.0.title` | Umumiy qoidalar | Общие положения |
| `legal.offer.sections.0.text` | Ushbu hujjat Muhrla xizmatidan («Xizmat») foydalanish bo'yicha ommaviy oferta (shartnoma tuzish taklifi) hisoblanadi. Ijrochi — rekvizitlari oxirgi bo'limda ko'rsatilgan shaxs.<br><br>Xizmat ingliz tilidagi so'zlarni o'rganish uchun Telegram-bot va Telegram Mini App'dan, shuningdek o'quv markazlari va o'qituvchilar kabinetidan iborat. Foydalanuvchi («Siz») botdan yoki Mini App'dan foydalanishni boshlash yoki pullik tarif uchun to'lash bilan ofertani qabul qiladi.<br><br>Shartlarga rozi bo'lmasangiz, Xizmatdan foydalanmang. | Настоящий документ — публичная оферта (предложение заключить договор) на пользование сервисом Muhrla («Сервис»). Исполнитель — лицо, реквизиты которого указаны в последнем разделе.<br><br>Сервис состоит из Telegram-бота и Telegram Mini App для изучения английских слов, а также кабинета учебных центров и учителей. Пользователь («Вы») принимает оферту, начав пользоваться ботом или Mini App, либо оплатив платный тариф.<br><br>Если Вы не согласны с условиями, не пользуйтесь Сервисом. |
| `legal.offer.sections.1.title` | Shartnoma predmeti | Предмет договора |
| `legal.offer.sections.1.text` | Ijrochi Sizga Xizmatdan foydalanish imkonini beradi: oraliqli takrorlash bilan so'z kartochkalari, kundalik mashq, imtihonlar va sinov testlari, mashq va bahslar (battle), ligalar, do'stlar, yutuqlar va referal dasturi. Imkoniyatlar tarifga bog'liq.<br><br>Xizmat — o'quv vositasi. Ijrochi aniq o'qish natijasini (bilim darajasi, imtihon bali) kafolatlamaydi: natija Sizning mashg'ulotlaringizga bog'liq.<br><br>O'quv markazlari va o'qituvchilar alohida kabinetdan (/org) foydalanadi: ular o'z o'quvchilarining natijalarini ko'radi va topshiriq bera oladi. Markazlar uchun shartlar — markazga beriladigan tariflar va hisob-fakturalar — ushbu oferta bilan birga amal qiladi. | Исполнитель предоставляет Вам доступ к Сервису: карточкам слов с интервальным повторением, ежедневной тренировке, экзаменам и пробным тестам, практике и баттлам, лигам, друзьям, достижениям и реферальной программе. Состав возможностей зависит от тарифа.<br><br>Сервис — учебный инструмент. Исполнитель не гарантирует конкретного результата обучения (уровня знаний, балла на экзамене): результат зависит от Ваших занятий.<br><br>Учебные центры и учителя пользуются отдельным кабинетом (/org): они видят прогресс своих учеников и могут назначать задания. Условия для центров — тарифы и счета, выставляемые центру, — действуют наряду с этой офертой. |
| `legal.offer.sections.2.title` | Ro'yxatdan o'tish va hisob | Регистрация и учётная запись |
| `legal.offer.sections.2.text` | Alohida ro'yxatdan o'tish yo'q: hisob bot yoki Mini App birinchi marta ishga tushirilganda avtomatik yaratiladi va Telegram akkauntingizga bog'lanadi. Kirish Telegram vositalari orqali amalga oshadi. Telegram akkauntingiz xavfsizligi uchun Siz javobgarsiz.<br><br>O'quv markazlari xodimlari taklifnoma bo'yicha e-mail va parol bilan kabinetga kiradi; markaz egalari uchun ikki bosqichli autentifikatsiya majburiy.<br><br>Minimal yosh: [yurist uchun: foydalanuvchining minimal yoshini va voyaga yetmaganlar uchun ota-ona yoki qonuniy vakillar roziligi tartibini ko'rsating; o'quvchilar orasida maktab o'quvchilari bor].<br><br>Taqiqlanadi: kirishni boshqalarga berish, natijalarni (reyting, liga, bahslar) soxtalashtirish uchun Xizmatdan foydalanish, Xizmat ishiga xalaqit berish, boshqa foydalanuvchilar huquqlarini buzish. Qoidabuzarlik uchun kirish cheklanishi mumkin. | Отдельной регистрации нет: учётная запись создаётся автоматически при первом запуске бота или Mini App и привязана к Вашему аккаунту Telegram. Вход осуществляется средствами Telegram. Вы отвечаете за безопасность своего аккаунта Telegram.<br><br>Сотрудники учебных центров входят в кабинет по приглашению с адресом e-mail и паролем; для владельцев центров двухфакторная аутентификация обязательна.<br><br>Минимальный возраст: [для юриста: указать минимальный возраст пользователя и порядок согласия родителей или законных представителей для несовершеннолетних; среди учеников есть школьники].<br><br>Запрещено: передавать доступ другим лицам, использовать Сервис для накрутки результатов (рейтингов, лиг, баттлов), мешать работе Сервиса, нарушать права других пользователей. За нарушение доступ может быть ограничен. |
| `legal.offer.sections.3.title` | Tariflar, to'lov va qaytarish tartibi | Тарифы, порядок оплаты и возврата |
| `legal.offer.sections.3.text` | Tariflar. Free — bepul tarif: kuniga yangi so'zlar soni va imkoniyatlar to'plami cheklangan. Pro — pullik tarif: kunlik limitsiz yangi so'zlar, kengaytirilgan mashq va qo'shimcha topshiriqlar, seriyani muzlatish, sinov testlari va boshqa imkoniyatlar. Pro'ning joriy tarkibi va narxi to'lovdan oldin botda va saytda ko'rsatiladi.<br><br>To'lov. Boshlanishida Pro Telegram Stars orqali to'lanadi. Bir oylik obuna — 30 kunlik Telegram obunasi: Siz uni o'chirmaguningizcha avtomatik yangilanadi (botdagi /pro buyrug'i yoki Telegram'dagi Stars obunalari sozlamalari). Yillik Pro 365 kunga bir martalik to'lanadi va avtomatik yangilanmaydi. Payme va Click orqali karta bilan to'lov keyinroq ulanishi mumkin; bu haqda botda va saytda xabar beramiz. Ijrochi bank kartalari ma'lumotlarini olmaydi.<br><br>Promokodlar va markazdan Pro. Promokod unda ko'rsatilgan muddatga Pro'dan foydalanish imkonini beradi. O'quv markazi o'z o'quvchilari uchun Pro'ni to'lashi mumkin: markaz obunasi amal qilar ekan va Siz uning o'quvchilari qatorida ekansiz, Sizda Pro bor.<br><br>Muddat tugashi. To'langan davr tugagach (avtoyangilanishda — yangilanish muvaffaqiyatsiz bo'lib, imtiyozli davr o'tgach) kirish Free tarifiga qaytadi; yutuqlaringiz saqlanadi.<br><br>Pulni qaytarish. Pulni qaytarishga avtomatik huquq yo'q. Pul faqat qo'llab-quvvatlash xizmati orqali qaytariladi: bizga yozing ({contact}) yoki botdagi /paysupport buyrug'idan foydalaning, chek yoki to'lov raqamini ilova qiling. Har bir murojaat alohida ko'rib chiqiladi. Qaytarish ma'qullansa, Telegram Stars orqali to'langan to'lov Stars bilan Telegram'dagi hisobingizga qaytariladi; shu to'lov bilan to'langan Pro davri tugatiladi, avtoyangilanish to'xtatiladi. Boshqa usul bilan to'langan to'lovlarni qaytarish muddati va usuli murojaat natijasiga ko'ra belgilanadi.<br><br>Avtoyangilanishni bekor qilish allaqachon to'langan davr uchun pulni qaytarmaydi — Pro shu davr oxirigacha amal qiladi.<br><br>Telegram Stars shartlari (Stars sotib olish, saqlash va ishlatish) Telegram tomonidan belgilanadi. | Тарифы. Free — бесплатный: ограничены число новых слов в день и состав возможностей. Pro — платный тариф: новые слова без дневного лимита, расширенная практика и дополнительные упражнения, заморозки серии, пробные тесты и другие возможности. Актуальный состав и цена Pro показаны в боте и на сайте до оплаты.<br><br>Оплата. На старте Pro оплачивается через Telegram Stars. Подписка на месяц — это подписка Telegram на 30 дней: она продлевается автоматически, пока Вы её не отключите (команда /pro в боте или настройки подписок Stars в Telegram). Годовой Pro оплачивается разово на 365 дней и не продлевается автоматически. Оплата картами через Payme и Click может быть подключена позже; о подключении сообщим в боте и на сайте. Данные банковских карт Исполнитель не получает.<br><br>Промокоды и Pro от центра. Промокод даёт доступ к Pro на указанный в нём срок. Учебный центр может оплатить Pro для своих учеников: пока действует подписка центра и Вы в числе его учеников, у Вас есть Pro.<br><br>Окончание срока. По окончании оплаченного периода (при автопродлении — после неудачного продления и льготного периода) доступ возвращается к тарифу Free; Ваш прогресс сохраняется.<br><br>Возвраты. Автоматического права на возврат нет. Возврат осуществляется только через поддержку: напишите нам ({contact}) или используйте команду /paysupport в боте, приложите чек или номер платежа. Каждое обращение рассматривается индивидуально. Если возврат одобрен, платёж, оплаченный через Telegram Stars, возвращается в Stars на Ваш счёт в Telegram; период Pro, оплаченный этим платежом, при этом завершается, а автопродление останавливается. Срок и способ возврата платежей, оплаченных другим способом, определяются по итогам обращения.<br><br>Отмена автопродления не возвращает деньги за уже оплаченный период — Pro действует до его конца.<br><br>Условия Telegram Stars (покупка, хранение и использование Stars) определяются Telegram. |
| `legal.offer.sections.4.title` | Tomonlarning huquq va majburiyatlari | Права и обязанности сторон |
| `legal.offer.sections.4.text` | Ijrochi majburiyatlari: tarifingiz doirasida Xizmatdan foydalanishni ta'minlash; qo'llab-quvvatlashga murojaatlarni ko'rib chiqish; ma'lumotlaringizni Maxfiylik siyosatiga muvofiq himoya qilish.<br><br>Ijrochi huquqlari: Xizmat imkoniyatlari va dizaynini o'zgartirish; vaqtincha ishlamay qoladigan texnik ishlar o'tkazish; qoidabuzarlarning kirishini cheklash; kelgusi uchun tarif va narxlarni o'zgartirish — to'langan davr uchun narx o'zgarmaydi.<br><br>Sizning majburiyatlaringiz: ishonchli ma'lumot ko'rsatish, qonun va uchinchi shaxslar huquqlarini buzmaslik, Xizmat ishiga aralashmaslik va tarif cheklovlarini chetlab o'tmaslik. | Исполнитель обязуется: предоставлять доступ к Сервису в рамках Вашего тарифа; рассматривать обращения в поддержку; защищать Ваши данные в соответствии с Политикой конфиденциальности.<br><br>Исполнитель вправе: менять функциональность и дизайн Сервиса; проводить технические работы с временной недоступностью; ограничивать доступ нарушителям; менять тарифы и цены на будущее — для уже оплаченного периода цена не меняется.<br><br>Вы обязуетесь: указывать достоверные данные, не нарушать закон и права третьих лиц, не вмешиваться в работу Сервиса и не обходить ограничения тарифов. |
| `legal.offer.sections.5.title` | Tomonlarning javobgarligi | Ответственность сторон |
| `legal.offer.sections.5.text` | Xizmat «mavjud holicha» taqdim etiladi. Ijrochi uzluksiz ishlash uchun oqilona choralar ko'radi, lekin nosozliklar yo'qligini, shu jumladan Telegram, xosting-provayder yoki to'lov xizmatlari aybi bilan yuzaga keladiganlarini kafolatlamaydi.<br><br>Ijrochi Telegram'ning ishlamasligi, to'lov xizmatlari va banklar harakatlari, bilvosita zararlar uchun javobgar emas. Ijrochining javobgarligi qonun ruxsat etgan doirada Siz oxirgi pullik davr uchun to'lagan summa bilan cheklanadi.<br><br>Tomonlar yengib bo'lmas kuch holatlari tufayli majburiyatlarni bajarmaganlik uchun javobgarlikdan ozod etiladi. | Сервис предоставляется «как есть». Исполнитель принимает разумные меры для бесперебойной работы, но не гарантирует отсутствие сбоев, в том числе по вине Telegram, хостинг-провайдера или платёжных сервисов.<br><br>Исполнитель не отвечает за недоступность Telegram, за действия платёжных сервисов и банков, за косвенные убытки. Ответственность Исполнителя ограничена суммой, которую Вы заплатили за последний платный период, в пределах, допускаемых законом.<br><br>Стороны освобождаются от ответственности за неисполнение обязательств вследствие обстоятельств непреодолимой силы. |
| `legal.offer.sections.6.title` | Shaxsiy ma'lumotlar | Персональные данные |
| `legal.offer.sections.6.text` | Qanday ma'lumotlarni va nima uchun qayta ishlashimiz Maxfiylik siyosatida (/privacy sahifasi) tavsiflangan. Ofertani qabul qilib, Siz u bilan tanishganingizni tasdiqlaysiz. | Какие данные мы обрабатываем и зачем, описано в Политике конфиденциальности (страница /privacy). Принимая оферту, Вы подтверждаете, что ознакомились с ней. |
| `legal.offer.sections.7.title` | Nizolarni hal qilish | Разрешение споров |
| `legal.offer.sections.7.text` | Tomonlar nizolarni muzokaralar yo'li bilan hal qilishga harakat qiladi. Avval qo'llab-quvvatlash xizmatiga yozing ({contact}); murojaatga oqilona muddatda javob beramiz [yurist uchun: da'voga javob muddatini ko'rsating].<br><br>Kelishib bo'lmasa, nizo Ijrochining joylashgan joyidagi sudda O'zbekiston Respublikasi qonunchiligiga muvofiq ko'riladi [yurist uchun: qo'llaniladigan huquq va sudlovga taalluqlilikni tasdiqlang]. | Споры стороны стараются решить переговорами. Сначала напишите в поддержку ({contact}); мы ответим на обращение в разумный срок [для юриста: указать срок ответа на претензию].<br><br>Если договориться не удалось, спор рассматривается в суде по месту нахождения Исполнителя в соответствии с законодательством Республики Узбекистан [для юриста: подтвердить применимое право и подсудность]. |
| `legal.offer.sections.8.title` | Amal qilish muddati va shartlarni o'zgartirish | Срок действия и изменение условий |
| `legal.offer.sections.8.text` | Oferta saytda e'lon qilingan paytdan to chaqirib olingunga qadar amal qiladi. Ijrochi yangi tahrirni ushbu sahifada e'lon qilib, shartlarni o'zgartirishi mumkin; yangi tahrir e'lon qilingan paytdan, to'langan davr uchun esa keyingi davrdan qo'llaniladi. Xizmatdan foydalanishni davom ettirib, Siz yangi tahrirni qabul qilasiz. | Оферта действует с момента публикации на сайте до её отзыва. Исполнитель вправе изменить условия, опубликовав новую редакцию на этой странице; новая редакция применяется с момента публикации, а для оплаченного периода — со следующего периода. Продолжая пользоваться Сервисом, Вы принимаете новую редакцию. |
| `legal.offer.sections.9.title` | Ijrochining rekvizitlari | Реквизиты исполнителя |
| `legal.offer.sections.9.text` | {requisites}<br><br>Murojaatlar va savollar: {contact} | {requisites}<br><br>Обращения и вопросы: {contact} |
| `legal.privacy.title` | Maxfiylik siyosati | Политика конфиденциальности |
| `legal.privacy.sections.0.title` | Umumiy qoidalar | Общие положения |
| `legal.privacy.sections.0.text` | Ushbu siyosat Muhrla xizmati (Telegram-bot, Mini App va /org markazlar kabineti) qanday ma'lumotlarni to'plashi, nima uchun va ularni qanday himoya qilishimizni tavsiflaydi. Ma'lumotlar operatori — rekvizitlari ommaviy ofertada ko'rsatilgan Ijrochi.<br><br>Biz o'qish va to'lov uchun zarur bo'lgan minimal ma'lumotni to'playmiz. Reklama ko'rsatmaymiz va ma'lumotlarni reklama tarmoqlariga bermaymiz. | Эта политика описывает, какие данные собирает сервис Muhrla (Telegram-бот, Mini App и кабинет центров /org), зачем и как мы их защищаем. Оператор данных — Исполнитель, реквизиты которого указаны в публичной оферте.<br><br>Мы собираем минимум данных, необходимый для обучения и оплаты. Мы не показываем рекламу и не передаём данные рекламным сетям. |
| `legal.privacy.sections.1.title` | Qanday ma'lumotlarni qayta ishlaymiz | Какие данные мы обрабатываем |
| `legal.privacy.sections.1.text` | O'quvchilar (Telegram va Sizning harakatlaringizdan): Telegram identifikatori, ism va familiya, foydalanuvchi nomi (username), Telegram til kodi, interfeys tili, vaqt mintaqasi, maqsad va daraja, kunlik maqsad, eslatma vaqti, o'tish manbasi (masalan, referal havola), texnik belgilar (oxirgi faollik, botni bloklash).<br><br>O'quv faoliyati: o'rganilgan so'zlar va ularni takrorlash jadvali, mashqlar, imtihonlar, amaliyot va bahslardagi javoblar va natijalar, mashg'ulotlar seriyasi, ligalar va ochkolar, yutuqlar, kunlik statistika.<br><br>Ijtimoiy aloqalar: do'stlar va chaqiriqlar, referal takliflar, bot ulangan Telegram guruhlari va markazlarning o'quv guruhlaridagi a'zolik. Bahs raqibi va liga ishtirokchilari Sizning ismingizni ko'radi; username, identifikator va natijalaringiz boshqa foydalanuvchilarga ko'rsatilmaydi.<br><br>To'lovlar: tarif, provayder, summa, valyuta, holat va to'lov identifikatorlari, ishlatilgan promokodlar. Bank kartalari ma'lumotlarini olmaymiz va saqlamaymiz: Stars to'lovini Telegram qabul qiladi.<br><br>Markaz xodimlari: ism, e-mail, parol xeshi, ikki bosqichli autentifikatsiya ma'lumotlari, rol va markaz hamda guruhlarga bog'lanish, harakatlar jurnali (IP-manzil va brauzer ma'lumotlari bilan).<br><br>Jurnallar va analitika: yuborilgan eslatmalar jurnali, foydalanishning shaxsiz hodisalari (masalan, mashq boshlandi), server va xatolar texnik jurnallari. Telefon raqami va profil rasmini saqlamaymiz. | Ученики (из Telegram и Ваших действий): идентификатор Telegram, имя и фамилия, имя пользователя (username), код языка Telegram, язык интерфейса, часовой пояс, цель и уровень, дневная цель, время напоминаний, источник перехода (например, реферальная ссылка), технические отметки (последняя активность, блокировка бота).<br><br>Учебная активность: изученные слова и расписание их повторений, ответы и результаты тренировок, экзаменов, практики и баттлов, серия занятий, лиги и очки, достижения, дневная статистика.<br><br>Социальные связи: друзья и вызовы, реферальные приглашения, членство в группах Telegram, к которым подключён бот, и в учебных группах центров. Соперник по баттлу и участники лиги видят Ваше имя; username, идентификатор и прогресс другим пользователям не показываются.<br><br>Платежи: тариф, провайдер, сумма, валюта, статус и идентификаторы платежей, использованные промокоды. Данных банковских карт мы не получаем и не храним: оплату Stars принимает Telegram.<br><br>Сотрудники центров: имя, e-mail, хэш пароля, данные двухфакторной аутентификации, роль и привязка к центру и группам, журнал действий (с IP-адресом и данными браузера).<br><br>Журналы и аналитика: журнал отправленных напоминаний, обезличенные события использования (например, начата тренировка), технические журналы сервера и ошибок. Телефон и фотографию профиля мы не сохраняем. |
| `legal.privacy.sections.2.title` | Qayta ishlash maqsadlari va asoslari | Цели и основания обработки |
| `legal.privacy.sections.2.text` | Ma'lumotlarni quyidagilar uchun qayta ishlaymiz: Xizmatni taqdim etish va natijangizni hisoblash; takrorlash haqida eslatmalar yuborish (ularni sozlamalarda o'chirish mumkin); to'lovni qabul qilish va Pro'ni berish; o'qituvchi va markazga o'z o'quvchilarining natijalarini ko'rsatish; xavfsizlikni ta'minlash va suiiste'molliklarga qarshi kurashish; xatolarni topish va tuzatish; shaxsiz statistika asosida Xizmatni yaxshilash.<br><br>Asos — Xizmatdan foydalanishni boshlash bilan bildirilgan Sizning rozilingiz va shartnoma (oferta) ijrosi [yurist uchun: qayta ishlash asoslarini tasdiqlang]. | Мы обрабатываем данные, чтобы: предоставлять Сервис и считать Ваш прогресс; отправлять напоминания о повторении (их можно отключить в настройках); принимать оплату и выдавать Pro; показывать учителю и центру прогресс его учеников; обеспечивать безопасность и бороться со злоупотреблениями; находить и исправлять ошибки; улучшать Сервис на основе обезличенной статистики.<br><br>Основание — Ваше согласие, выраженное началом пользования Сервисом, и исполнение договора (оферты) [для юриста: подтвердить основания обработки]. |
| `legal.privacy.sections.3.title` | Ma'lumotlarni uchinchi shaxslarga berish | Передача данных третьим лицам |
| `legal.privacy.sections.3.text` | Ma'lumotlarni sotmaymiz. Ma'lumotlarni faqat Xizmat ishlashi uchun zarur ishlov beruvchilar oladi:<br><br>Telegram — bot va Mini App ishlaydigan platforma; Stars to'lovini ham u qabul qiladi.<br><br>Sentry xatolar monitoringi xizmati — xatolar haqidagi texnik ma'lumotni oladi; yuborishdan oldin shaxsiy ma'lumotlar va sirlar olib tashlanadi yoki yashiriladi.<br><br>Pochta xizmati — markaz xodimlariga xatlar (takliflar, bildirishnomalar, hisob-fakturalar) uchun [egasiga: pochta provayderini ko'rsating].<br><br>Ovoz berish xizmati — amaliyotdagi diktant uchun so'zlar nutq sintezatori (edge-tts) bilan ovozlantiriladi, unga faqat ibora matni beriladi, foydalanuvchi ma'lumotlari berilmaydi.<br><br>Xosting-provayder — ma'lumotlar uning serverlarida saqlanadi [egasiga: provayderni ko'rsating].<br><br>Payme va Click to'lov xizmatlari — ulanganda; ular to'lov uchun zarur ma'lumotni oladi.<br><br>Bundan tashqari, ma'lumotlar davlat organlarining qonuniy talabi bo'yicha berilishi mumkin. O'qituvchilar va markazlar o'z o'quvchilarining ma'lumotlarini /org kabineti doirasida ko'radi. | Мы не продаём данные. Данные получают только обработчики, без которых Сервис не работает:<br><br>Telegram — платформа, через которую работают бот и Mini App; он же принимает оплату Stars.<br><br>Сервис мониторинга ошибок Sentry — получает технические сведения об ошибках; персональные данные и секреты перед отправкой удаляются или маскируются.<br><br>Почтовый сервис — для писем сотрудникам центров (приглашения, уведомления, счета) [владельцу: указать почтового провайдера].<br><br>Сервис озвучки — для диктанта в практике слова озвучиваются синтезатором речи (edge-tts), которому передаётся только текст фразы, без данных пользователя.<br><br>Хостинг-провайдер — на его серверах хранятся данные [владельцу: указать провайдера].<br><br>Платёжные сервисы Payme и Click — когда будут подключены; они получают сведения, необходимые для платежа.<br><br>Кроме того, данные могут быть переданы по законному требованию государственных органов. Учителя и центры видят данные своих учеников в пределах кабинета /org. |
| `legal.privacy.sections.4.title` | Bolalar va o'smirlar | Дети и подростки |
| `legal.privacy.sections.4.text` | Xizmat foydalanuvchilari orasida maktab o'quvchilari bor. Biz faqat Telegram profili ma'lumotlarini saqlaymiz, telefon, manzil va rasmlarni yig'maymiz hamda reklama ko'rsatmaymiz.<br><br>Minimal yosh: [yurist uchun: minimal yoshni va ota-ona yoki qonuniy vakillar roziligi tartibini ko'rsating]. Ota-ona yoki qonuniy vakil bola ma'lumotlarini ko'rsatish yoki o'chirish iltimosi bilan qo'llab-quvvatlash xizmatiga murojaat qilishi mumkin. | Среди пользователей Сервиса есть школьники. Мы сохраняем только данные Telegram-профиля, не собираем телефон, адрес и фотографии и не показываем рекламу.<br><br>Минимальный возраст: [для юриста: указать минимальный возраст и порядок согласия родителей или законных представителей]. Родитель или законный представитель может обратиться в поддержку с просьбой показать или удалить данные ребёнка. |
| `legal.privacy.sections.5.title` | Ma'lumotlarni saqlash va himoya qilish | Хранение и защита данных |
| `legal.privacy.sections.5.text` | Ma'lumotlarni saqlash joyi: [egasiga: xosting mamlakati va provayderini ko'rsating; yurist uchun: O'zbekiston Respublikasining «Shaxsga doir ma'lumotlar to'g'risida»gi qonuni (O'RQ-547), 27-1-moddasi O'zbekiston fuqarolarining shaxsiy ma'lumotlarini O'zbekiston hududidagi bazalarda saqlashni talab qiladi].<br><br>Muddatlar. Hisob ma'lumotlari va natijalaringizni Xizmatdan foydalanayotganingizda va so'rovingiz bilan o'chirilgunga qadar saqlaymiz. Foydalanish hodisalari 400 kungacha, texnik jurnallar — 30 kun, xodimlar harakatlari jurnali — 2 yil saqlanadi. Ma'lumotlar bazasining zaxira nusxalari 14 kun saqlanadi, so'ng o'chiriladi; o'chirilgan ma'lumotlar shu muddatgacha nusxalarda qolishi mumkin. To'lov yozuvlari — kim, qachon va qancha to'lagani (to'lov paytidagi Telegram akkaunt identifikatori, ism va foydalanuvchi nomi, summa, sana, to'lov raqami) — buxgalteriya hisobi va qonun talablari bo'yicha uzoqroq saqlanadi: [yurist uchun: to'lov hujjatlarini saqlash muddatini ko'rsating, masalan, O'zbekiston Respublikasining buxgalteriya hisobi to'g'risidagi qonunchiligi bo'yicha 5 yil].<br><br>Himoya. Kabinetlarga kirish parol va ikki bosqichli autentifikatsiya bilan himoyalangan, ulanish shifrlangan (HTTPS), xodimlar kirishi rollar bilan cheklangan, sirlar va tokenlar jurnallarga tushmaydi. Hech bir tizim to'liq himoyalanmagan; jiddiy hodisalar haqida qonunda belgilangan tartibda xabar beramiz. | Место хранения данных: [владельцу: указать страну и провайдера хостинга; для юриста: закон Республики Узбекистан «О персональных данных» (ЗРУ-547), ст. 27-1, требует хранить персональные данные граждан Узбекистана в базах на территории Узбекистана].<br><br>Сроки. Данные учётной записи и прогресс храним, пока Вы пользуетесь Сервисом и до удаления по Вашему запросу. События использования храним до 400 дней, технические журналы — 30 дней, журнал действий сотрудников — 2 года. Резервные копии базы данных хранятся 14 дней, после чего удаляются; удалённые данные могут оставаться в копиях до этого срока. Платёжные записи — кто, когда и сколько заплатил (идентификатор аккаунта Telegram, имя и имя пользователя на момент платежа, сумма, дата, номер платежа) — храним дольше, по требованиям учёта и закона: [для юриста: указать срок хранения платёжных документов, например 5 лет по законодательству Республики Узбекистан о бухгалтерском учёте].<br><br>Защита. Доступ в кабинеты защищён паролем и двухфакторной аутентификацией, соединение шифруется (HTTPS), доступ сотрудников ограничен ролями, секреты и токены не попадают в журналы. Ни одна система не защищена полностью; о существенных инцидентах мы сообщим в порядке, установленном законом. |
| `legal.privacy.sections.6.title` | Foydalanuvchi huquqlari | Права пользователя |
| `legal.privacy.sections.6.text` | Siz so'rashingiz mumkin: Siz haqingizda qanday ma'lumotlar saqlanayotgani, ularni tuzatish, o'chirish, rozilikni qaytarib olish. Qo'llab-quvvatlash xizmatiga yozing: {contact}. Hisobni o'zingiz ham o'chirishingiz mumkin: Mini App'da — «Sozlamalar» → «Xavfli hudud» → «Akkauntni o'chirish», botda — /delete_account buyrug'i yoki /settings dagi «Akkauntni o'chirish» tugmasi; ikkala holatda ham o'chirishdan oldin Xizmat tasdiqlashni so'raydi.<br><br>O'chirish. Tasdiqlashdan (yoki qo'llab-quvvatlash xizmatiga so'rovdan) keyin hisobni o'chirilgan deb belgilaymiz va 30 kundan so'ng uni avtomatik tarzda butunlay o'chiramiz [yurist uchun: muddatni tasdiqlang]. Hisob bilan birga profilingiz, natijalaringiz, do'stlar, ligalar, bahslar va eslatmalar o'chiriladi. To'lov yozuvlari (kim, qachon va qancha to'lagani) o'chirilmaydi va «Ma'lumotlarni saqlash va himoya qilish» bo'limida ko'rsatilgan muddatlarda saqlanadi. Agar yakuniy o'chirishdan oldin botni yana ishga tushirsangiz, hisob tiklanadi; yakuniy o'chirishdan keyin botni qayta ishga tushirish yangi, bo'sh hisob yaratadi.<br><br>Eslatmalarni bot sozlamalarida (/settings) o'chirish mumkin. | Вы можете запросить: какие данные о Вас хранятся, их исправление, удаление, отзыв согласия. Напишите в поддержку: {contact}. Удалить учётную запись можно и самостоятельно: в Mini App — «Настройки» → «Опасная зона» → «Удалить аккаунт», в боте — команда /delete_account или кнопка «Удалить аккаунт» в /settings; в обоих случаях перед удалением Сервис просит подтверждение.<br><br>Удаление. После подтверждения (или запроса в поддержку) мы помечаем учётную запись удалённой и через 30 дней удаляем её окончательно и автоматически [для юриста: подтвердить срок]. Вместе с учётной записью удаляются Ваш профиль, прогресс и результаты, друзья, лиги, баттлы и напоминания. Платёжные записи (кто, когда и сколько заплатил) при этом не удаляются и хранятся в сроки, указанные в разделе «Хранение и защита данных». Если Вы снова запустите бота до окончательного удаления, учётная запись будет восстановлена; после окончательного удаления новый запуск создаёт новую учётную запись с чистого листа.<br><br>Отписаться от напоминаний можно в настройках бота (/settings). |
| `legal.privacy.sections.7.title` | Cookie fayllar va analitika | Файлы cookie и аналитика |
| `legal.privacy.sections.7.text` | Saytning ommaviy sahifalari (bosh sahifa, oferta, siyosat) cookie ishlatmaydi, uchinchi tomon hisoblagichlari va reklamasini ulamaydi.<br><br>/admin va /org kabinetlari faqat kirish va so'rovlarni soxtalashtirishdan himoya uchun zarur sessiya cookie'larini ishlatadi. Mini App Telegram ichida ishlaydi va kirishingizni Telegram imzolagan ma'lumotlar bilan tekshiradi.<br><br>Foydalanish statistikasini o'z serverlarimizda, uchinchi tomon analitika tizimlarisiz yig'amiz. | Публичные страницы сайта (главная, оферта, политика) не используют cookie и не подключают сторонние счётчики и рекламу.<br><br>Кабинеты /admin и /org используют только сессионные cookie, необходимые для входа и защиты от подделки запросов. Mini App работает внутри Telegram и проверяет Ваш вход данными, которые подписывает Telegram.<br><br>Статистику использования мы собираем на своих серверах, без сторонних систем аналитики. |
| `legal.privacy.sections.8.title` | Siyosatni o'zgartirish | Изменение политики |
| `legal.privacy.sections.8.text` | Siyosatni yangilashimiz mumkin. Yangi tahrir ushbu sahifada e'lon qilinadi va e'lon qilingan paytdan amal qiladi. Jiddiy o'zgarishlar haqida botda xabar berishga harakat qilamiz. | Мы можем обновлять политику. Новая редакция публикуется на этой странице и действует с момента публикации. О существенных изменениях мы постараемся сообщить в боте. |
| `legal.privacy.sections.9.title` | Ma'lumotlar operatorining aloqa ma'lumotlari | Контакты оператора данных |
| `legal.privacy.sections.9.text` | Shaxsiy ma'lumotlar bo'yicha savollar: {contact}<br><br>{requisites} | По вопросам о персональных данных: {contact}<br><br>{requisites} |

## Игра «Караван» 2026-11 · G2.1 — на проверку носителю

> Названия городов Шёлкового пути (`lang/uz/game.php`, `lang/ru/game.php`): город карты игры — модуль курса, имя берётся из списка по номеру модуля (`stages.number`, `CityNames`).
> Карта показывает «Samarqand · 3-modul: …»: имя города — отсюда, название модуля — из курса. После 24-го модуля — `game.city_fallback`.
> Названия — традиционные узбекские формы современных и исторических городов; апостроф ASCII.
>
> Что решить носителю:
> - **Историческая форма или современная:** «Marv» (Мерв), «Balx» (Балх), «Nishopur» (Нишапур), «Turfon» (Турфан), «Loyan» (Лоян), «Chang'an» (Чанъань) — достаточно ли привычны ученикам; при сомнении заменить на ближайший узнаваемый город.
> - **`game.city_fallback`** — «:number-shahar» («N-й город»): показывается у модулей после 24-го вместо имени города («3-shahar» вместо «Город 3»): естественна ли такая форма.

| Ключ | uz | ru |
|---|---|---|
| `game.cities.1` | Toshkent | Ташкент |
| `game.cities.2` | Qo'qon | Коканд |
| `game.cities.3` | Samarqand | Самарканд |
| `game.cities.4` | Buxoro | Бухара |
| `game.cities.5` | Xiva | Хива |
| `game.cities.6` | Shahrisabz | Шахрисабз |
| `game.cities.7` | Termiz | Термез |
| `game.cities.8` | Balx | Балх |
| `game.cities.9` | Marv | Мерв |
| `game.cities.10` | Nishopur | Нишапур |
| `game.cities.11` | Tus | Тус |
| `game.cities.12` | Ray | Рей |
| `game.cities.13` | Hamadon | Хамадан |
| `game.cities.14` | Bag'dod | Багдад |
| `game.cities.15` | Damashq | Дамаск |
| `game.cities.16` | Halab | Алеппо |
| `game.cities.17` | Antioxiya | Антиохия |
| `game.cities.18` | Konstantinopol | Константинополь |
| `game.cities.19` | Qashqar | Кашгар |
| `game.cities.20` | Xo'tan | Хотан |
| `game.cities.21` | Dunxuan | Дуньхуан |
| `game.cities.22` | Turfon | Турфан |
| `game.cities.23` | Loyan | Лоян |
| `game.cities.24` | Chang'an | Чанъань |
| `game.city_fallback` | :number-shahar | Город :number |

### Игра «Караван» · G2.5b — кошелёк и лавка

> `game.ledger.*` — названия проводок кошелька (`GET /game/wallet`, строка истории). Проверить: «Qo'llab-quvvatlash qo'shgan / yechgan» (начислено / списано поддержкой), «Kun karvoni» (караван дня). Названия и описания предметов лавки (верблюды, ковры, шатры, рамки, бустеры) лежат не в `lang/`, а в `GameItemSeeder` / таблице `game_items` (`title`, `description`: ru, uz) — их тоже проверить носителю по сидеру.

| Ключ | uz | ru |
|---|---|---|
| `game.ledger.run_reward` | To'xtash uchun mukofot | Награда за стоянку |
| `game.ledger.boss_reward` | Boss uchun mukofot | Награда за босса |
| `game.ledger.daily_reward` | Kun karvoni uchun mukofot | Награда за караван дня |
| `game.ledger.class_reward` | Sinf karvoni mukofoti | Награда каравана класса |
| `game.ledger.bazaar_hint` | Bozordagi maslahat | Подсказка на базаре |
| `game.ledger.item_purchase` | Do'kondan xarid | Покупка в лавке |
| `game.ledger.admin_grant` | Qo'llab-quvvatlash qo'shgan | Начисление от поддержки |
| `game.ledger.admin_revoke` | Qo'llab-quvvatlash yechgan | Списание поддержкой |
| `game.ledger.refund` | Qaytarish | Возврат |

## Игра «Караван» 2026-11 · G2.7c (мой караван, TWA) — на проверку носителю

### TWA: «Караван» - «Мой караван» и бустеры в забеге (G2.7c, `docs/05` §5b.5; `resources/twa/src/i18n/uz.ts`, ключи `gameCaravan.*`, `paywall.lead_game_boosters*` и коды лавки)

> Что решить носителю:
> - **Лавка** — «Do'kon»; **кошелёк** — «Hamyon»; **бустеры** — «kuchaytirgichlar» (усилители); **«Надеть / Надето»** — «Kiyish / Kiyilgan» (предметы: верблюд, ковёр, шатёр, рамка).
> - «Фляга» — «mesh», как в `gameRun.*`; «стоянка» — «bekat», «босс» — «qo'riqchi», как на карте.
> - «Pro bilan ochish» — кнопка у предмета только для Pro.

| Ключ | uz | ru |
|---|---|---|
| `gameCaravan.title` | Mening karvonim | Мой караван |
| `gameCaravan.open` | Mening karvonim | Мой караван |
| `gameCaravan.tabs_aria` | Karvon bo'limi | Раздел каравана |
| `gameCaravan.tab.wallet` | Hamyon | Кошелёк |
| `gameCaravan.tab.shop` | Do'kon | Лавка |
| `gameCaravan.cats_aria` | Do'kon bo'limi | Раздел лавки |
| `gameCaravan.cat.camel` | Tuyalar | Верблюды |
| `gameCaravan.cat.carpet` | Gilamlar | Ковры |
| `gameCaravan.cat.tent` | Chodirlar | Шатры |
| `gameCaravan.cat.frame` | Ramkalar | Рамки |
| `gameCaravan.cat.booster` | Kuchaytirgichlar | Бустеры |
| `gameCaravan.cat_empty` | Bu yerda hozircha hech narsa yo'q. | Здесь пока ничего нет. |
| `gameCaravan.profile.title` | Kiyilgan | Надето |
| `gameCaravan.profile.none` | kiyilmagan | не надето |
| `gameCaravan.profile.stops` | O'tilgan bekatlar: {count} | Пройдено стоянок: {count} |
| `gameCaravan.profile.cities` | O'tilgan shaharlar: {count} | Пройдено городов: {count} |
| `gameCaravan.slot.camel` | Tuya | Верблюд |
| `gameCaravan.slot.carpet` | Gilam | Ковёр |
| `gameCaravan.slot.tent` | Chodir | Шатёр |
| `gameCaravan.slot.frame` | Ramka | Рамка |
| `gameCaravan.wallet.balance` | Tangalar | Монеты |
| `gameCaravan.wallet.tickets` | Chiptalar | Билеты |
| `gameCaravan.wallet.tickets_value` | {balance} / {max} | {balance} из {max} |
| `gameCaravan.wallet.earned` | Topilgan | Заработано |
| `gameCaravan.wallet.spent` | Sarflangan | Потрачено |
| `gameCaravan.wallet.hint` | Tangalar yurishlar va qo'riqchilar uchun beriladi. | Монеты — за забеги и боссов. |
| `gameCaravan.wallet.ledger` | Oxirgi amallar | Последние операции |
| `gameCaravan.wallet.ledger_empty` | Hozircha amallar yo'q. | Операций пока нет. |
| `gameCaravan.wallet.plus` | +{count} | +{count} |
| `gameCaravan.wallet.minus` | −{count} | −{count} |
| `gameCaravan.item.buy` | Sotib olish | Купить |
| `gameCaravan.item.equip` | Kiyish | Надеть |
| `gameCaravan.item.equipped` | Kiyilgan | Надето |
| `gameCaravan.item.stock` | Zaxirada: {count} | В запасе: {count} |
| `gameCaravan.item.pro` | Pro | Pro |
| `gameCaravan.item.pro_open` | Pro bilan ochish | Открыть с Pro |
| `gameCaravan.item.achievement` | Yutuq uchun mukofot | Награда за достижение |
| `gameCaravan.buy.title` | {price} tangaga sotib olasizmi? | Купить за {price}? |
| `gameCaravan.buy.balance` | Sizda {balance} | У вас {balance} |
| `gameCaravan.buy.confirm` | Sotib olish | Купить |
| `gameCaravan.buy.cancel` | Bekor qilish | Отмена |
| `gameCaravan.buy.coins_insufficient` | Tangalar yetmaydi. Tangalar yurishlar va qo'riqchilar uchun beriladi. | Не хватает монет. Монеты — за забеги и боссов. |
| `gameCaravan.buy.done` | Sotib olindi: {title} | Куплено: {title} |
| `gameCaravan.buy.not_purchasable.achievement` | Bu buyum yutuq uchun mukofot. | Этот предмет — награда за достижение. |
| `gameCaravan.buy.not_purchasable.not_for_sale` | Bu buyum hozir sotilmaydi. | Этот предмет сейчас не продаётся. |
| `gameCaravan.unavailable_title` | Karvon hozircha mavjud emas | Караван пока недоступен |
| `gameCaravan.unavailable_text` | U keyinroq ochiladi. | Он откроется позже. |
| `gameCaravan.to_map` | Xaritaga | На карту |
| `gameCaravan.booster.row_aria` | Kuchaytirgichlar | Бустеры |
| `gameCaravan.booster.effect.hint` | Maslahat | Подсказка |
| `gameCaravan.booster.effect.extra_flask` | Zaxira mesh | Запасная фляга |
| `gameCaravan.booster.effect.second_chance` | Ikkinchi imkon | Второй шанс |
| `gameCaravan.booster.effect.unknown` | Kuchaytirgich | Бустер |
| `gameCaravan.booster.aria_useless` | {name}: bu yerda ishlamaydi | {name}: здесь не сработает |
| `gameCaravan.booster.aria` | {name}, {qty} ta qoldi | {name}, осталось {qty} |
| `gameCaravan.booster.aria_used` | {name}, allaqachon ishlatilgan | {name}, уже использовано |
| `gameCaravan.booster.qty` | ×{qty} | ×{qty} |
| `paywall.lead_game_boosters` | Bu haftaga bepul kuchaytirgichlar tugadi ({limit} / {limit}). Yangilari — {when} yoki darhol Pro bilan. | Бесплатные бустеры на эту неделю закончились ({limit} из {limit}). Новые — {when} или сразу с Pro. |
| `paywall.lead_game_boosters_soon` | Bu haftaga bepul kuchaytirgichlar tugadi ({limit} / {limit}). Yangilari — {when}. | Бесплатные бустеры на эту неделю закончились ({limit} из {limit}). Новые — {when}. |
| `error.code.item_not_found` | Bunday buyum yo'q. | Такого предмета нет. |
| `error.code.item_already_owned` | Bu buyum sizda allaqachon bor. | Этот предмет у вас уже есть. |
| `error.code.item_not_purchasable` | Bu buyumni sotib olib bo'lmaydi. | Этот предмет нельзя купить. |
| `error.code.booster_not_owned` | Bu kuchaytirgich zaxirada yo'q. | Этого бустера нет в запасе. |
| `error.code.booster_limit_reached` | Haftalik bepul kuchaytirgichlar tugadi. | Бесплатные бустеры на неделю закончились. |
| `error.code.booster_already_used` | Bu kuchaytirgich allaqachon ishlatilgan. | Этот бустер уже использован. |
| `error.code.booster_not_applicable` | Bu yerda bu kuchaytirgich ishlamaydi. | Здесь этот бустер не работает. |

## Удаление аккаунта (кнопка у ученика, команда `/delete_account`) — на проверку носителю

> Проверить: «Akkauntni o'chirish» (Удалить аккаунт), «Xavfli hudud» (Опасная зона), «qonunga ko'ra saqlanadi» (хранятся по закону), «Pro obuna to'xtatiladi» (подписка Pro прекращается). В двух старых строках исправлены значения: `bot.help.private` (добавлена строка `/delete_account`) и `legal.privacy.sections.6.text` (кнопка вместо «пока нет»; исходные строки выше обновлены).

### Бот (`lang/uz/bot.php`, `lang/uz/commands.php`)

| Ключ | uz | ru |
|---|---|---|
| `bot.delete_account.settings_button` | Akkauntni o'chirish | Удалить аккаунт |
| `bot.delete_account.confirm` | Muhrla akkauntini o'chirasizmi?<br><br>Ma'lumotlaringiz :days kundan keyin butunlay o'chiriladi. Bu muddat tugamaguncha qaytishingiz mumkin — botga /start yuborishning o'zi kifoya. To'lov yozuvlari qonunga ko'ra saqlanadi, Pro obuna to'xtatiladi. | Удалить аккаунт Muhrla?<br><br>Ваши данные будут окончательно удалены через :days дн. Пока этот срок не прошёл, вы можете вернуться — достаточно отправить боту /start. Платёжные записи хранятся по закону, подписка Pro прекращается. |
| `bot.delete_account.yes_button` | Ha, o'chirish | Да, удалить |
| `bot.delete_account.no_button` | Bekor qilish | Отмена |
| `bot.delete_account.canceled` | Mayli, akkaunt o'chirilmadi. | Хорошо, аккаунт не удалён. |
| `bot.delete_account.done` | Akkaunt o'chirildi. Ma'lumotlar :days kundan keyin butunlay o'chiriladi. Fikringiz o'zgarsa — /start yuboring, akkaunt qaytadi. | Аккаунт удалён. Данные будут окончательно стёрты через :days дн. Передумали — отправьте /start, и аккаунт вернётся. |
| `bot.delete_account.none` | Akkaunt yo'q yoki allaqachon o'chirilgan. Qaytish uchun /start yuboring. | Аккаунта нет или он уже удалён. Чтобы вернуться, отправьте /start. |
| `bot.delete_account.blocked` | Akkauntga kirish cheklangan. Qo'llab-quvvatlash xizmatiga murojaat qiling. | Доступ к аккаунту ограничен. Обратитесь в поддержку. |
| `bot.delete_account.use_private` | Akkaunt faqat shaxsiy chatda o'chiriladi. Bot bilan chatni oching va /delete_account yuboring. | Аккаунт удаляется только в личном чате. Откройте чат с ботом и отправьте /delete_account. |
| `commands.private.delete_account` | Akkauntni o'chirish | Удалить аккаунт |

### TWA, «Sozlamalar» → «Xavfli hudud» и экран «Akkaunt o'chirildi» (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `settings.group.danger` | Xavfli hudud | Опасная зона |
| `settings.delete` | Akkauntni o'chirish | Удалить аккаунт |
| `settings.delete.title` | Akkauntni o'chirasizmi? | Удалить аккаунт? |
| `settings.delete.data` | Ma'lumotlaringiz 30 kundan keyin butunlay o'chiriladi. | Ваши данные будут окончательно удалены через 30 дней. |
| `settings.delete.return` | Bu muddatgacha qaytish mumkin: botga /start buyrug'ini yuborishning o'zi kifoya. | Вернуться можно до этого срока: достаточно отправить боту команду /start. |
| `settings.delete.payments` | To'lov yozuvlari qonunga ko'ra saqlanadi. | Платёжные записи хранятся по закону. |
| `settings.delete.pro` | Pro obuna to'xtatiladi. | Подписка Pro прекращается. |
| `settings.delete.yes` | Ha, o'chirish | Да, удалить |
| `settings.delete.no` | Bekor qilish | Отмена |
| `settings.deleted.title` | Akkaunt o'chirildi | Аккаунт удалён |
| `settings.deleted.text` | {date} gacha qaytish mumkin: botga /start buyrug'ini yuboring. Bu muddatdan keyin ma'lumotlar butunlay o'chiriladi. | Вернуться можно до {date}: отправьте боту команду /start. После этого срока данные будут удалены окончательно. |
| `settings.deleted.text_plain` | 30 kun ichida qaytish mumkin: botga /start buyrug'ini yuboring. Bu muddatdan keyin ma'lumotlar butunlay o'chiriladi. | Вернуться можно в течение 30 дней: отправьте боту команду /start. После этого срока данные будут удалены окончательно. |

### Возврат в течение 30 дней: «Аккаунт восстановлен» (R11b; бот `lang/uz/bot.php`, TWA `resources/twa/src/i18n/uz.ts`)

> Проверить: «Hisobingiz tiklandi» (Аккаунт восстановлен), «Obuna» (раздел «Подписка», как `billing.title`), «avtomatik uzaytirilishi» (автопродление).

| Ключ | uz | ru |
|---|---|---|
| `bot.account.restored` | Xush kelibsiz! Hisobingiz tiklandi — so'zlaringiz va natijalaringiz joyida. | С возвращением! Аккаунт восстановлен — слова и прогресс на месте. |
| `bot.account.restored_pro` | Hisob o'chirilganda Pro avtomatik uzaytirilishi o'chirilgan edi. Uni «Obuna» bo'limida qayta yoqishingiz mumkin. | Автопродление Pro было выключено при удалении. Включить его снова можно в «Подписке». |
| `restored.title` | Xush kelibsiz! | С возвращением! |
| `restored.text` | Hisobingiz tiklandi — so'zlaringiz va natijalaringiz joyida. | Аккаунт восстановлен — слова и прогресс на месте. |
| `restored.pro` | Hisob o'chirilganda Pro avtomatik uzaytirilishi o'chirilgan edi. Uni «Obuna» bo'limida qayta yoqishingiz mumkin. | Автопродление Pro было выключено при удалении. Включить его снова можно в «Подписке». |
| `restored.billing` | «Obuna» bo'limini ochish | Открыть «Подписку» |
| `restored.ok` | Tushunarli | Понятно |

### Публичный сайт, политика (`lang/uz/legal.php`)

> Блок `legal.privacy.sections.6.text` изменён (см. выше, исходная строка обновлена).

### TWA: «Караван» — карта (G2.7a, `docs/05` §5b)

> Тексты карты Шёлкового пути, листа стоянки, пейвола `game` и ошибок игры (коды `docs/18` §12.8, карта и старт). Забег, итог, босс и лавка добавят свои ключи отдельными разделами.
>
> Что решить носителю:
> - **«Караван»** — `Karvon`; **«забег»** — `reys`; **«стоянка»** — `bekat`; **«босс / Хранитель ворот»** — `qo'riqchi`; **«фляга»** — `mesh` (бурдюк для воды).
> - **«Модуль N»** в uz — `N-modul`, как в остальном приложении.
> - Названия городов (Самарканд, Бухара…) приходят с сервера (`lang/{ru,uz}/game.php`), здесь их нет.

| Ключ | uz | ru |
|---|---|---|
| `game.boss.defeated` | Qo'riqchi yengildi | Босс побеждён |
| `game.boss.not_ready_stops.one` | yana {count} ta bekat | ещё {count} стоянка |
| `game.boss.not_ready_stops.few` | _(в uz этой формы нет — используется `other`)_ | ещё {count} стоянки |
| `game.boss.not_ready_stops.many` | _(в uz этой формы нет — используется `other`)_ | ещё {count} стоянок |
| `game.boss.not_ready_stops.other` | yana {count} ta bekat | ещё {count} стоянки |
| `game.boss.not_ready_words.one` | yana {count} ta so'z | ещё {count} слово |
| `game.boss.not_ready_words.few` | _(в uz этой формы нет — используется `other`)_ | ещё {count} слова |
| `game.boss.not_ready_words.many` | _(в uz этой формы нет — используется `other`)_ | ещё {count} слов |
| `game.boss.not_ready_words.other` | yana {count} ta so'z | ещё {count} слова |
| `game.boss.pro` | Qo'riqchi · Pro | Босс · Pro |
| `game.boss.ready` | Qo'riqchi kutmoqda | Босс ждёт |
| `game.conflict.continue` | Reysni davom ettirish | Продолжить забег |
| `game.conflict.replace` | Shuni boshlash | Начать этот |
| `game.conflict.text` | Uni davom ettiring yoki shuni boshlang — oldingisi hisobga olinmaydi. | Продолжите его или начните этот — прежний не засчитается. |
| `game.conflict.title` | Reys davom etmoqda | Идёт забег |
| `game.map.active_progress` | {total} tadan {answered} ta | {answered} из {total} |
| `game.map.active_run` | Reys davom etmoqda | Идёт забег |
| `game.map.continue` | Davom etish | Продолжить |
| `game.map.empty_text` | Kartochkalarda darsni boshlang — birinchi bekat ochiladi. | Начните урок в карточках — откроется первая стоянка. |
| `game.map.friends` | Shu yerda: {names} | Здесь: {names} |
| `game.map.friends_more` | +{count} | +{count} |
| `game.map.learn` | O'rganish | Учить |
| `game.map.module` | {number}-modul | Модуль {number} |
| `game.map.no_course_text` | Karvon kursingiz so'zlari bo'ylab yuradi. | Караван идёт по словам вашего курса. |
| `game.map.no_course_title` | Kursni tanlang | Выберите курс |
| `game.map.road` | Karvon yo'li | Дорога каравана |
| `game.map.stars_aria` | 3 tadan {stars} ta yulduz | {stars} из 3 звёзд |
| `game.map.stop` | {number}-bekat | Стоянка {number} |
| `game.map.stop_locked` | darsni boshlang | начните урок |
| `game.map.to_course` | Kursga | К курсу |
| `game.map.to_courses` | Kurslarga | К курсам |
| `game.map.unavailable_text` | U keyinroq ochiladi. Kurs bo'yicha odatdagidek o'qishingiz mumkin. | Он откроется позже. А заниматься по курсу можно как обычно. |
| `game.map.unavailable_title` | Karvon hozircha mavjud emas | Караван пока недоступен |
| `game.material.text` | Bu bekat uchun ko'proq so'z kerak. Kartochkalarda yana o'rganing — bekat ochiladi. | Для этой стоянки нужно больше слов. Выучите ещё в карточках — и она откроется. |
| `game.daily.title` | Kunlik karvon | Караван дня |
| `game.daily.card.ready` | Takrorlash uchun {count} ta so'z | К повторению {count} слово |
| `game.daily.card.done` | O'ynaldi, ertaga yana | Сыграно, завтра снова |
| `game.daily.card.empty` | Hozircha takrorlaydigan narsa yo'q | Пока нечего повторять |
| `game.daily.card.running` | Reys davom etmoqda — davom eting | Идёт забег — продолжить |
| `game.daily.ready_text` | Takrorlash uchun {count} ta so'z — 8–10 topshiriqlik mashq. | К повторению {count} слово — разминка на 8–10 заданий. |
| `game.daily.go` | Yo'lga chiqish | В путь |
| `game.daily.running_title` | Reys davom etmoqda | Идёт забег |
| `game.daily.done_title` | Kunlik karvon o'ynaldi | Караван дня сыгран |
| `game.daily.done_text` | Keyingisi — ertaga. Oddiy takrorlash — kartochkalarda. | Следующий — завтра. Обычное повторение — в карточках. |
| `game.daily.review` | Kartochkalarda takrorlash | Повторять в карточках |
| `game.daily.empty_title` | Hozircha takrorlaydigan narsa yo'q | Пока нечего повторять |
| `game.daily.empty_text` | So'zlar takrorlashga yetib kelganda, kunlik karvon shu yerda sizni kutadi. | Когда слова подойдут к повторению, караван дня будет ждать вас здесь. |
| `game.daily.to_map` | Xaritaga | К карте |
| `game.material.title` | So'zlar hozircha kam | Слов пока мало |
| `game.stop.best` | Eng yaxshi hisob: {score} | Лучший счёт: {score} |
| `game.stop.free_today` | Bugun bepul: {limit} tadan {remaining} ta | Сегодня бесплатно: {remaining} из {limit} |
| `game.stop.go` | Yo'lga chiqish | В путь |
| `game.stop.text` | 8–10 ta topshiriq, 3 ta mesh | 8–10 заданий, 3 фляги |
| `game.stop.tickets` | chiptalar: {count} | билеты: {count} |
| `game.stop.tickets_only` | Reys chiptalari: {count} | Билеты на забеги: {count} |
| `game.title` | Karvon | Караван |
| `paywall.lead_game` | Karvon: kuniga bitta bepul reys va seriya hamda do'stlar uchun chiptalar. Pro'da — cheklovsiz. | Караван: бесплатный забег в день и билеты за серию и за друзей. В Pro — без ограничений. |
| `error.closed.game` | Bu reys allaqachon yopilgan. | Этот забег уже закрыт. |
| `error.forbidden.game` | Karvonga kirish huquqingiz yo'q. | У вас нет доступа к каравану. |
| `error.code.game_unavailable` | Karvon hozircha mavjud emas. | Караван пока недоступен. |
| `error.code.game_limit_reached` | Bugungi bepul reyslar tugadi. | Бесплатные забеги на сегодня закончились. |
| `error.code.game_pro_required` | Bu Pro'da mavjud. | Это доступно в Pro. |
| `error.code.game_run_active` | Sizda allaqachon davom etayotgan reys bor. | У вас уже есть идущий забег. |
| `error.code.game_daily_done` | Kunlik karvon o'ynalgan. Yangisi — ertaga. | Караван дня уже сыгран. Новый — завтра. |
| `error.code.boss_not_ready` | Qo'riqchi hali tayyor emas: ko'proq bekatdan o'ting. | Босс пока не готов: пройдите больше стоянок. |
| `error.code.stop_locked` | Bu bekat yopiq: kartochkalarda darsni boshlang. | Эта стоянка закрыта: начните урок в карточках. |
| `error.code.game_not_enough_material` | Bu bekat uchun so'z hozircha yetarli emas. | Для этой стоянки пока не хватает слов. |
| `error.code.stage_not_found` | Shahar topilmadi. | Город не найден. |
| `error.code.stage_not_in_course` | Bu shahar tanlangan kursga tegishli emas. | Этот город не относится к выбранному курсу. |

## Игра «Караван» 2026-11 · G2.7a (забег, TWA) — на проверку носителю

### TWA, экран забега и итог (`resources/twa/src/i18n/uz.ts`, ключи `gameRun.*` и коды ошибок забега)

> Что решить носителю:
> - **Название игры и «фляга».** «Karvon» — как в `lang/uz/game.php`; «фляга» (запас попыток в забеге) передана как «mesh» (бурдюк для воды). Если есть привычнее слово — заменить во всех строках `gameRun.*` сразу.
> - **«Voha»** (оазис), **«Bozor»** (базар), **«Qum bo'roni»** (песчаная буря) — названия событий забега; в событии «Оазис» потерянная фляга возвращается один раз за забег.
> - **«Yurish»** — «забег» (в ru «забег»). Рядом «Hisob» — счёт, «Kombo ×N» — серия верных ответов подряд (с третьего).
> - Формулировка «{price} tangaga maslahat» — «Подсказка за {price}» (цена в монетах).

| Ключ | uz | ru |
|---|---|---|
| `gameRun.progress` | {total} ta topshiriqdan {done}-si | Задание {done} из {total} |
| `gameRun.flasks` | Meshlar: {left} / {max} | Фляги: {left} из {max} |
| `gameRun.score` | Hisob | Счёт |
| `gameRun.combo` | Kombo ×{count} | Комбо ×{count} |
| `gameRun.to_map` | Xaritaga | На карту |
| `gameRun.exit.title` | Yurishdan chiqasizmi? | Выйти из забега? |
| `gameRun.exit.text` | Yurish hisobga olinmaydi. | Забег не засчитается. |
| `gameRun.exit.confirm` | Chiqish | Выйти |
| `gameRun.exit.stay` | Qolish | Остаться |
| `gameRun.event.sandstorm` | Qum bo'roni | Песчаная буря |
| `gameRun.event.sandstorm_text` | So'zni faqat eshitib topasiz. | Слово — только на слух. |
| `gameRun.event.oasis` | Voha | Оазис |
| `gameRun.event.oasis_text` | Yo'qolgan mesh qaytadi. | Потерянная фляга вернётся. |
| `gameRun.event.bazaar` | Bozor | Базар |
| `gameRun.event.bazaar_text` | Bu yerda maslahat sotib olish mumkin. | Здесь можно купить подсказку. |
| `gameRun.event.applied_oasis` | Voha: mesh qaytdi. | Оазис: фляга вернулась. |
| `gameRun.task.translate_fwd` | Tarjimani tanlang | Выберите перевод |
| `gameRun.task.translate_back` | Inglizcha qanday? | Как это по-английски? |
| `gameRun.task.listen` | Tinglang va so'zni tanlang | Послушайте и выберите слово |
| `gameRun.task.spell` | Inglizcha yozing | Напишите по-английски |
| `gameRun.task.gap` | Tushib qolgan so'zni qo'ying | Вставьте пропущенное слово |
| `gameRun.options` | Javob variantlari | Варианты ответа |
| `gameRun.option_removed` | maslahat bilan olib tashlandi | убран подсказкой |
| `gameRun.spell.placeholder` | Inglizcha so'z | Слово по-английски |
| `gameRun.spell.letters` | Harflar: {count} | Букв: {count} |
| `gameRun.gap.placeholder` | Tushib qolgan so'z | Пропущенное слово |
| `gameRun.hint.buy` | {price} tangaga maslahat | Подсказка за {price} |
| `gameRun.hint.free` | Maslahat bepul | Подсказка бесплатно |
| `gameRun.hint.coins` | Sizda {coins} | У вас {coins} |
| `gameRun.hint.prefix` | «{prefix}» bilan boshlanadi | Начинается на «{prefix}» |
| `gameRun.hint.wait` | Maslahat olinmoqda… | Покупаем подсказку… |
| `gameRun.reveal.right` | To'g'ri javob | Верный ответ |
| `gameRun.reveal.word` | So'z | Слово |
| `gameRun.reveal.translation` | Tarjima | Перевод |
| `gameRun.reveal.example` | Misol | Пример |
| `gameRun.reveal.points` | +{points} | +{points} |
| `gameRun.reveal.flask_lost` | Mesh yo'qoldi | Фляга потеряна |
| `gameRun.reveal.next` | Keyingisi | Дальше |
| `gameRun.reveal.to_summary` | Natijaga | К итогу |
| `gameRun.closed.title` | Yurish tugadi | Забег закончился |
| `gameRun.closed.abandoned` | Siz yurishdan chiqdingiz: u hisobga olinmadi. | Вы вышли из забега: он не засчитан. |
| `gameRun.closed.expired` | Yurish vaqti tugadi: u hisobga olinmadi. | Время забега вышло: он не засчитан. |
| `gameRun.closed.default` | Bu yurish allaqachon tugagan. | Этот забег уже закончен. |
| `gameRun.summary.title.completed` | Yurish yakunlandi | Забег пройден |
| `gameRun.summary.title.failed` | Meshlar tugadi | Фляги кончились |
| `gameRun.summary.stars` | Yulduzlar: 3 tadan {stars} | Звёзды: {stars} из 3 |
| `gameRun.summary.score` | Hisob | Счёт |
| `gameRun.summary.coins` | Tangalar | Монеты |
| `gameRun.summary.league` | Liga ochkolari | Очки лиги |
| `gameRun.summary.new_stars` | Yangi yulduzlar | Новые звёзды |
| `gameRun.summary.plus` | +{count} | +{count} |
| `gameRun.summary.streak_held` | Seriya saqlandi | Серия удержана |
| `gameRun.summary.boss_won` | Boss yengildi | Босс побеждён |
| `gameRun.summary.boss_lost` | Boss bardosh berdi | Босс устоял |
| `gameRun.summary.boss_accuracy` | Aniqlik {accuracy}% | Точность {accuracy}% |
| `gameRun.summary.title.boss_won` | Darvoza ochildi | Ворота открыты |
| `gameRun.summary.title.boss_lost` | Qo'riqchi bardosh berdi | Хранитель устоял |
| `gameRun.summary.boss_lost_hint` | Aniqlik {accuracy}% — takrorlagandan keyin qayting | Точность {accuracy}% — вернитесь после повторения |
| `gameRun.summary.title.class_boss_won` | Sinf boshlig'i yengildi | Босс класса побеждён |
| `gameRun.summary.title.class_boss_lost` | Sinf boshlig'i bardosh berdi | Босс класса устоял |
| `gameRun.summary.class_boss_won` | Sinf boshlig'i yengildi | Босс класса побеждён |
| `gameRun.summary.class_boss_lost` | Sinf boshlig'i bardosh berdi | Босс класса устоял |
| `gameRun.summary.class_boss_lost_hint` | Aniqlik {accuracy}% — har bir o'quvchiga bitta urinish, natija sinf jadvalida | Точность {accuracy}% — у каждого ученика одна попытка, результат уже в таблице класса |
| `gameRun.summary.to_class` | Sinf ekraniga | К экрану класса |
| `gameRun.booster.limit_pro` | Bu haftaning kuchaytirgichlari tugadi. Yangilari — {when}. | Бустеры этой недели закончились. Новые — {when}. |
| `gameRun.summary.card_caption` | Muhrla Karvoni | Караван Muhrla |
| `gameRun.summary.share` | Ulashish | Поделиться |
| `game.bossScreen.title` | Shahar qorovuli | Босс города |
| `game.bossScreen.keeper` | Darvoza qo'riqchisi | Хранитель ворот |
| `game.bossScreen.words` | {count} ta so'z | {count} слово |
| `game.bossScreen.need` | Kamida {percent}% to'g'ri javob kerak | Нужно {percent}% верных ответов |
| `game.bossScreen.beaten` | Siz bu shaharni allaqachon o'tgansiz. Takroriy jang uchun mukofot kamroq. | Вы уже прошли этот город. За повторный бой награда меньше. |
| `game.bossScreen.locked` | Bu shahar qo'riqchisi — Pro uchun. | Хранитель этого города — для Pro. |
| `game.bossScreen.pro_btn` | Pro'ni ochish | Открыть Pro |
| `game.bossScreen.challenge` | Jangga chiqish | Бросить вызов |
| `game.bossScreen.again` | Yana jang qilish | Сразиться ещё раз |
| `game.bossScreen.missing` | Bunday shahar yo'q. | Такого города нет. |
| `game.bossScreen.not_ready` | Qo'riqchi hali kutmayapti: {missing}. | Хранитель ещё не ждёт: {missing}. |
| `gameRun.summary.mistakes` | Ustida ishlash kerak | Над чем поработать |
| `gameRun.summary.your_answer` | Javobingiz: {answer} | Вы ответили: {answer} |
| `gameRun.summary.no_answer` | Javobsiz | Без ответа |
| `gameRun.summary.verdict.typo` | Imlo xatosi | Опечатка |
| `gameRun.summary.verdict.wrong` | Noto'g'ri | Неверно |
| `gameRun.summary.verdict.skipped` | Bilmadingiz | Не знали |
| `gameRun.summary.verdict.correct` | Maslahat bilan | С подсказкой |
| `gameRun.summary.review` | Kartochkalarda takrorlash | Повторить в карточках |
| `gameRun.summary.again` | Yana bir bor | Ещё раз |
| `gameRun.summary.failed_hint` | Bu so'zlar tez orada takrorlashga qaytadi. | Эти слова скоро вернутся в повторение. |
| `error.code.game_run_not_found` | Yurish topilmadi. | Забег не найден. |
| `error.code.game_run_closed` | Bu yurish allaqachon tugagan. | Этот забег уже закончился. |
| `error.code.unknown_option_id` | Topshiriqda bunday variant yo'q. Ekranni yangilang. | Такого варианта в задании нет. Обновите экран. |
| `error.code.hint_not_available` | Bu topshiriq uchun maslahat yo'q. | Подсказки для этого задания нет. |
| `error.code.coins_insufficient` | Tanga yetmaydi. Tangalar yurishlar va qo\'riqchilar uchun beriladi. | Не хватает монет. Монеты дают за забеги и боссов. |

### Karta «Я дошёл до …» va yutuq «Хранитель побеждён» (G2.4, `lang/uz/game.php` `card.*`, `lang/uz/achievements.php`)

> Birinchi marta shahar bossini yengganda botdan keladigan rasm-karta va uning sarlavhasi. Uzbekcha shahar nomi o'zgarmaydi (rus tilidagi kabi bosh kelishikda emas, «Men yetib keldim: Samarqand» shaklida).

| Kalit | uz | ru |
|---|---|---|
| `game.card.title` | Men yetib keldim: :city | Я дошёл до :city |
| `game.card.description` | "Karvon" o'yinida darvoza qo'riqchisini yengdim | Победил(а) хранителя ворот в игре «Караван» |
| `game.card.caption` | Men yetib keldim: :city! Darvoza qo'riqchisi yengildi. … | Я дошёл до :city! Хранитель ворот побеждён. … |
| `game.card.share_button` | Ulashish | Поделиться |
| `achievements.items.game_first_boss.title` | Qo'riqchi yengildi | Хранитель побеждён |
| `achievements.items.game_first_boss.description` | "Karvon" o'yinida shahar bossi ustidan birinchi g'alaba | Первая победа над боссом города в игре «Караван» |
| `game.card.caption_no_link` | Men yetib keldim: :city! Darvoza qo'riqchisi yengildi. … | Я дошёл до :city! Хранитель ворот побеждён. … |
| `game.card.share_text` | Men "Karvon" o'yinida yetib keldim: :city - Muhrla! Telegramda ingliz tili. | Я дошёл до :city в игре «Караван» — Muhrla! Учим английский в Telegram. |
| `game.cities_gen.1` | Toshkent | Ташкента |
| `game.cities_gen.2` | Qo'qon | Коканда |
| `game.cities_gen.3` | Samarqand | Самарканда |
| `game.cities_gen.4` | Buxoro | Бухары |
| `game.cities_gen.5` | Xiva | Хивы |
| `game.cities_gen.6` | Shahrisabz | Шахрисабза |
| `game.cities_gen.7` | Termiz | Термеза |
| `game.cities_gen.8` | Balx | Балха |
| `game.cities_gen.9` | Marv | Мерва |
| `game.cities_gen.10` | Nishopur | Нишапура |
| `game.cities_gen.11` | Tus | Туса |
| `game.cities_gen.12` | Ray | Рея |
| `game.cities_gen.13` | Hamadon | Хамадана |
| `game.cities_gen.14` | Bag'dod | Багдада |
| `game.cities_gen.15` | Damashq | Дамаска |
| `game.cities_gen.16` | Halab | Алеппо |
| `game.cities_gen.17` | Antioxiya | Антиохии |
| `game.cities_gen.18` | Konstantinopol | Константинополя |
| `game.cities_gen.19` | Qashqar | Кашгара |
| `game.cities_gen.20` | Xo'tan | Хотана |
| `game.cities_gen.21` | Dunxuan | Дуньхуана |
| `game.cities_gen.22` | Turfon | Турфана |
| `game.cities_gen.23` | Loyan | Лояна |
| `game.cities_gen.24` | Chang'an | Чанъани |
| `game.city_fallback_gen` | :number-shahar | города :number |

## Игра «Караван» 2026-11 · G2.9a (караван класса — итоги недели в чат) — на проверку носителю

### Сервер, итоги недели каравана класса (`lang/uz/game.php`, ключи `class.summary.*`; HTML, в чат группы)

| Ключ | uz | ru |
|---|---|---|
| `game.class.summary.title` | 🏁 «:group» sinf karvoni haftani yakunladi! | 🏁 Караван класса «:group» завершил неделю! |
| `game.class.summary.stars` | ⭐ Yig'ilgan yulduzlar: :stars / :target | ⭐ Звёзд собрано: :stars из :target |
| `game.class.summary.runs` | 🐪 Yurishlar: :runs | 🐪 Забегов: :runs |
| `game.class.summary.boss_defeated` | 👹 Sinf bossi yengildi! | 👹 Босс класса побеждён! |
| `game.class.summary.boss_survived` | 👹 Sinf bossi bardosh berdi — keyingi safar chiqadi. | 👹 Босс класса устоял — в следующий раз получится. |
| `game.class.summary.boss_locked` | 👹 Sinf bossigacha yetib bormadik — hafta maqsadi olinmadi. | 👹 До босса класса не дошли — цель недели не взята. |
| `game.class.summary.top` | Eng yaxshi karvonchilar: | Лучшие караванщики: |
| `game.class.summary.row` | :place :name — :stars ⭐ (yurishlar: :runs) | :place :name — :stars ⭐ (забегов: :runs) |
| `game.class.summary.nobody` | Bu hafta hech kim yo'lga chiqmadi. Yana urinib ko'ramiz! | На этой неделе никто не вышел в путь. Попробуем снова! |

### Караван класса — бот и кабинет `/org` (G2.9b; `lang/uz/game.php` `class.*`, `commands.php`, `bot.php`, `org.php`)

| Ключ | uz | ru |
|---|---|---|
| `game.class.started` | 🐪 Sinf karvoni yo'lga chiqdi! Hafta maqsadi — :target ⭐, karvon :until gacha yo'lda.<br>Har bir yakunlangan yurish yulduz qo'shadi; maqsadga yetilsa, sinf bossi ochiladi. | 🐪 Караван класса отправился! Цель недели — :target ⭐, караван в пути до :until.<br>Каждый завершённый забег добавляет звёзды; набрали цель — откроется босс класса. |
| `game.class.open_button` | Karvonni ochish | Открыть караван |
| `game.class.already_active` | Bu guruhning karvoni allaqachon yo'lda — :until gacha. | Караван этой группы уже в пути — до :until. |
| `game.class.canceled` | Sinf karvoni bekor qilindi. Yakunlar bo'lmaydi, ishtirokchilarning yurishlari o'zlarida qoladi. | Караван класса отменён. Итогов не будет, забеги участников остаются при них. |
| `game.class.no_active` | Bu guruhning yo'ldagi karvoni yo'q. | У этой группы нет каравана в пути. |
| `game.class.not_teacher` | Karvonni faqat shu guruhning o'qituvchisi ishga tushirishi va bekor qilishi mumkin. | Запускать и отменять караван может только учитель этой группы. |
| `game.class.group_inactive` | Guruh faollashtirilmagan — karvonni ishga tushirib bo'lmaydi. | Группа не активирована — караван запустить нельзя. |
| `game.class.centers_only` | Sinf karvoni — markazlar uchun: guruhni amaldagi obunali o'quv markaziga ulang. | Караван класса — для центров: подключите группу к учебному центру с действующей подпиской. |
| `game.class.not_delivered` | Chatga xabar yuborib bo'lmadi, shuning uchun karvon ishga tushmadi. Bot guruhga yoza olishini tekshirib, qayta urinib ko'ring. | Не удалось отправить сообщение в чат, поэтому караван не запущен. Проверьте, что бот может писать в группу, и повторите. |
| `game.class.failed` | Karvon buyrug'ini bajarib bo'lmadi. Keyinroq qayta urinib ko'ring. | Не удалось выполнить команду с караваном. Попробуйте ещё раз позже. |
| `commands.group.start_caravan` | Sinf karvonini boshlash | Запустить караван класса |
| `commands.group.cancel_caravan` | Sinf karvonini bekor qilish | Отменить караван класса |
| `bot.help.group_caravan` | /start_caravan — sinf karvonini boshlash<br>/cancel_caravan — sinf karvonini bekor qilish<br> | /start_caravan — запустить караван класса<br>/cancel_caravan — отменить караван класса<br> |
| `bot.help.private_caravan` | • Sinf karvoni: /start_caravan — boshlash, /cancel_caravan — bekor qilish.<br> | • Караван класса: /start_caravan — запустить, /cancel_caravan — отменить.<br> |
| `org.nav.caravans` | Karvonlar | Караваны |
| `org.nav.exams` | Imtihonlar | Экзамены |
| `org.exams.singular` | Imtihon | Экзамен |
| `org.exams.plural` | Imtihonlar | Экзамены |
| `org.exams.empty` | Hozircha imtihonlar yo'q | Экзаменов пока нет |
| `org.exams.lesson_label` | :stage-modul · :lesson-dars | Модуль :stage · Урок :lesson |
| `org.exams.minutes` | :value daq. | :value мин |
| `org.exams.columns.group` | Guruh | Группа |
| `org.exams.columns.lesson` | Modul · dars | Модуль · урок |
| `org.exams.columns.date` | Sana | Дата |
| `org.exams.columns.duration` | Davomiyligi | Длительность |
| `org.exams.columns.participants` | Ishtirokchilar | Участников |
| `org.exams.columns.average` | O'rtacha natija | Средний результат |
| `org.exams.columns.status` | Holati | Статус |
| `org.exams.status.open` | Ochiq | Открыт |
| `org.exams.status.closed` | Yopilgan | Закрыт |
| `org.exams.filters.period` | Davr | Период |
| `org.exams.filters.from` | Dan | С |
| `org.exams.filters.until` | Gacha | По |
| `org.exams.results.heading` | O'quvchilar natijalari | Результаты учеников |
| `org.exams.results.empty` | Hozircha natijalar yo'q | Результатов пока нет |
| `org.exams.results.rank` | O'rin | Место |
| `org.exams.results.learner` | O'quvchi | Ученик |
| `org.exams.results.correct` | To'g'ri / jami | Верно / всего |
| `org.exams.results.percent` | Natija | Результат |
| `org.exams.absent.heading` | Ishtirok etmaganlar | Не участвовали |
| `org.exams.absent.empty` | Hamma ishtirok etdi | Участвовали все |
| `org.exams.words.heading` | So'zlar bo'yicha tahlil (avval eng qiyinlari) | Разбор по словам (сначала самые трудные) |
| `org.exams.words.empty` | Hozircha javoblar yo'q | Ответов пока нет |
| `org.exams.words.word` | So'z | Слово |
| `org.exams.words.translation` | Tarjima | Перевод |
| `org.exams.words.correct` | To'g'ri / jami | Верно / всего |
| `org.exams.words.percent` | To'g'ri javoblar | Верных ответов |
| `org.exams.actions.csv` | CSV yuklab olish | Скачать CSV |
| `org.exams.csv.rank` | O'rin | Место |
| `org.exams.csv.learner` | O'quvchi | Ученик |
| `org.exams.csv.correct` | To'g'ri | Верно |
| `org.exams.csv.total` | Jami | Всего |
| `org.exams.csv.percent` | Natija, % | Результат, % |
| `org.exams.csv.score` | Ball | Баллы |
| `org.caravans.singular` | Karvon | Караван |
| `org.caravans.plural` | Karvonlar | Караваны |
| `org.caravans.columns.group` | Guruh | Группа |
| `org.caravans.columns.course` | Kurs | Курс |
| `org.caravans.columns.status` | Holat | Статус |
| `org.caravans.columns.progress` | Yulduzlar | Звёзды |
| `org.caravans.columns.window` | Hafta | Неделя |
| `org.caravans.columns.boss` | Sinf bossi | Босс класса |
| `org.caravans.columns.members` | Hissa qo'shgan ishtirokchilar | Участников с вкладом |
| `org.caravans.status.active` | Yo'lda | В пути |
| `org.caravans.status.finished` | Yakunlangan | Завершён |
| `org.caravans.status.canceled` | Bekor qilingan | Отменён |
| `org.caravans.boss.locked` | Yopiq | Закрыт |
| `org.caravans.boss.ready` | Ochiq | Открыт |
| `org.caravans.boss.defeated` | Yengilgan | Побеждён |
| `org.caravans.progress_of` | :stars / :target | :stars / :target |
| `org.caravans.actions.start` | Karvonni ishga tushirish | Запустить караван |
| `org.caravans.actions.start_help` | Karvon bir hafta yuradi: guruh o'quvchilarining har bir yurishi yulduz qo'shadi. Guruh chatiga «Karvon yo'lga chiqdi» xabari yuboriladi. | Караван идёт неделю: каждый забег учеников группы добавляет звёзды. В чат группы уйдёт сообщение «Караван отправился». |
| `org.caravans.actions.cancel` | Bekor qilish | Отменить |
| `org.caravans.actions.cancel_confirm` | Karvon bekor qilinadi, hafta yakunlari chatga yuborilmaydi. O'quvchilarning yurishlari o'zlarida qoladi. | Караван будет отменён, итоги недели в чат не придут. Забеги учеников останутся при них. |
| `org.caravans.fields.group` | Guruh | Группа |
| `org.caravans.fields.group_help` | Faqat markazdagi o'zingizning guruhlaringiz. Kurs — guruhning kursi. | Только ваши группы центра. Курс — курс группы. |
| `org.caravans.members.heading` | Ishtirokchilar hissasi | Вклад участников |
| `org.caravans.members.empty` | Hozircha hech kim yo'lga chiqmagan. | Пока никто не вышел в путь. |
| `org.caravans.members.name` | O'quvchi | Ученик |
| `org.caravans.members.stars` | Yulduzlar | Звёзды |
| `org.caravans.members.runs` | Yurishlar | Забеги |
| `org.caravans.members.best_score` | Eng yaxshi hisob | Лучший счёт |
| `org.caravans.members.boss_won` | Boss yengildi | Босс побеждён |
| `org.caravans.members.yes` | Ha | Да |
| `org.caravans.members.no` | Yo'q | Нет |
| `org.caravans.notifications.started` | Karvon yo'lga chiqdi. | Караван отправился. |
| `org.caravans.notifications.started_not_delivered` | Xabar chatga yetib bormadi, shuning uchun karvon ishga tushmadi. Bot guruhga yoza olishini tekshiring. | Сообщение не дошло до чата, поэтому караван не запущен. Проверьте, что бот может писать в группу. |
| `org.caravans.notifications.canceled` | Karvon bekor qilindi. | Караван отменён. |
| `org.caravans.notifications.already_over` | Karvon allaqachon yakunlangan yoki bekor qilingan — hech narsa o'zgarmadi. | Караван уже завершён или отменён — ничего не изменилось. |
| `org.caravans.errors.foreign_group` | Bu guruh mavjud emas. | Эта группа недоступна. |
| `org.caravans.errors.not_teacher` | Karvonni faqat shu guruhning o'qituvchisi ishga tushirishi va bekor qilishi mumkin. | Запускать и отменять караван может только учитель этой группы. |
| `org.caravans.errors.group_inactive` | Guruh faollashtirilmagan — karvonni ishga tushirib bo'lmaydi. | Группа не активирована — караван запустить нельзя. |
| `org.caravans.errors.centers_only` | Sinf karvoni — markazlar uchun: markazning amaldagi obunasi bo'lishi kerak. | Караван класса — для центров: у центра должна быть действующая подписка. |
| `org.caravans.errors.already_active` | Bu guruhning karvoni allaqachon yo'lda. | Караван этой группы уже в пути. |
| `org.caravans.errors.closed` | Sinf karvoni hozir mavjud emas. | Караван класса сейчас недоступен. |
| `org.caravans.errors.failed` | Karvon bilan amalni bajarib bo'lmadi. Sahifani yangilab, qayta urinib ko'ring. | Не удалось выполнить действие с караваном. Обновите страницу и попробуйте ещё раз. |

## Игра «Караван» 2026-11 · G2.6 (косметика в профиле и у друзей) — на проверку носителю

### TWA: карточка «Мой караван» на экране профиля (G2.6, `docs/05` §5b.6; `resources/twa/src/i18n/uz.ts`)

> Что решить носителю: «Мой караван» — «Mening karvonim», как на экране каравана (`gameCaravan.title`); подписи слотов — те же `gameCaravan.slot.*`.

| Ключ | uz | ru |
|---|---|---|
| `profile.caravan.title` | Mening karvonim | Мой караван |
| `profile.caravan.open` | Karvonni ochish | Открыть караван |

## Игра «Караван» 2026-11 · G2.9b (караван класса, TWA) — на проверку носителю

### TWA: экран «Sinf karvoni» `/game/class/:id`, карточка на карте и на «Сегодня» (`docs/05` §5b.7; `resources/twa/src/i18n/uz.ts`, ключи `gameClass.*` и коды ошибок)

> Что решить носителю: босс — «qo'riqchi» (как в `game.boss.*`); «забег» — «reys»; «класс» — «sinf». Время окончания собирается как «{день недели, время} gacha».

| Ключ | uz | ru |
|---|---|---|
| `error.code.class_caravan_not_found` | Bu sinf karvoni mavjud emas. | Этот караван класса недоступен. |
| `error.code.class_boss_locked` | Sinf qo'riqchisi karvon maqsadga yetganda ochiladi. | Босс класса откроется, когда караван возьмёт цель. |
| `error.code.class_boss_done` | Siz sinf qo'riqchisi bilan allaqachon jang qilgansiz. | Вы уже сражались с боссом класса. |
| `gameClass.title` | Sinf karvoni | Караван класса |
| `gameClass.card.text` | {stars} / {target} · {until} | {stars} / {target} · {until} |
| `gameClass.card.aria` | Sinf karvoni: {target} yulduzdan {stars} tasi, {until} | Караван класса: звёзд {stars} из {target}, {until} |
| `gameClass.subtitle` | {group} · {course} | {group} · {course} |
| `gameClass.until` | {when} gacha | до {when} |
| `gameClass.progress_aria` | Yig'ilgan yulduzlar: {target} dan {stars} | Собрано звёзд: {stars} из {target} |
| `gameClass.target_reached` | Maqsadga erishildi! | Цель взята! |
| `gameClass.stars_left` | Maqsadgacha yana {count} ta yulduz qoldi | До цели осталось звёзд: {count} |
| `gameClass.my.title` | Mening hissam | Мой вклад |
| `gameClass.my.stats` | Yulduzlar: {stars} · reyslar: {runs} · eng yaxshi hisob: {score} | Звёзды: {stars} · забеги: {runs} · лучший счёт: {score} |
| `gameClass.my.none` | Siz hali o'ynamagansiz: xaritadagi har qanday reys karvon hisobiga o'tadi. | Вы ещё не играли: любой забег по карте идёт в зачёт каравана. |
| `gameClass.members.title` | Ishtirokchilar | Участники |
| `gameClass.members.me` | Siz | Вы |
| `gameClass.members.stats` | Yulduzlar: {stars} · reyslar: {runs} | Звёзды: {stars} · забеги: {runs} |
| `gameClass.members.boss_won` | qo'riqchini yengdi | победил босса |
| `gameClass.members.empty` | Hozircha hech kim o'ynamagan. | Пока никто не играл. |
| `gameClass.boss.title` | Sinf qo'riqchisi | Босс класса |
| `gameClass.boss.locked` | Karvon maqsadga yetganda ochiladi. | Откроется, когда караван возьмёт цель. |
| `gameClass.boss.ready` | Maqsadga erishildi — qo'riqchi kutmoqda. Jang har kimga bitta, uni takrorlab bo'lmaydi. | Цель взята — босс ждёт. Бой один на каждого, повторить его нельзя. |
| `gameClass.boss.go` | Jangga | Сразиться |
| `gameClass.boss.won` | Siz sinf qo'riqchisini yengdingiz. | Вы победили босса класса. |
| `gameClass.boss.lost` | Qo'riqchi kuchliroq chiqdi. Jang bitta edi — uni takrorlab bo'lmaydi. | Босс оказался сильнее. Бой был один — повторить его нельзя. |
| `gameClass.boss.defeated` | Sinf qo'riqchini yengdi | Класс победил босса |
| `gameClass.boss.missed` | Sinf qo'riqchisi yengilmadi. | Босс класса не побеждён. |
| `gameClass.finished.title` | Karvon haftasi tugadi | Неделя каравана окончена |
| `gameClass.finished.target_reached` | Maqsadga erishildi | Цель взята |
| `gameClass.finished.target_missed` | Maqsadga erishilmadi | Цель не взята |
| `gameClass.finished.boss_defeated` | Qo'riqchi yengildi | Босс побеждён |
| `gameClass.finished.boss_not_defeated` | Qo'riqchi yengilmadi | Босс не побеждён |
| `gameClass.finished.at` | {date} da tugagan | Закончился {date} |
| `gameClass.canceled.title` | Karvon bekor qilindi | Караван отменён |
| `gameClass.canceled.text` | O'qituvchi bu karvonni bekor qildi. | Учитель отменил этот караван. |
| `gameClass.not_found.title` | Karvon mavjud emas | Караван недоступен |
| `gameClass.not_found.text` | U bekor qilingan yoki bu sizning sinfingiz emas. | Он отменён, или это не ваш класс. |
| `gameClass.to_map` | Xaritaga | К карте |


## Бот: понятность для обычного пользователя (аудит 2026-11-10)

> Новые ключи. Изменённые значения старых ключей (`bot.start.greeting`, `bot.help.private` — теперь только команды ученика, `bot.help.group`, `bot.stats.not_linked`, `errors.*`, `exam.started`, `training.started`, `reminders.*`, `onboarding.blocked`, `stats.*`) исправлены в строках выше не были: актуальные значения — в lang/uz/*.php.

| Ключ | uz | ru |
|---|---|---|
| `bot.help.private_teacher` | Muhrla — o'qituvchi buyruqlari.<br><br>• Botni guruhga qo'shing va administrator qiling. Buyruqlar guruh faollashtirilgandan keyin ishlaydi: hali faol bo'lmasa, qo'llab-quvvatlash xizmatiga yozing.<br>• Guruhda: /start_training — guruh mashg'uloti, /start_exam — imtihon, /close_exam — imtihonni yakunlash.<br>:caravan• /stats — 7 kunlik hisobotingiz<br>• /org — markaz kabineti | Muhrla — команды учителя.<br><br>• Добавьте бота в группу и сделайте его администратором. Команды заработают после активации группы: если она ещё не активна, напишите в поддержку.<br>• В группе: /start_training — тренировка, /start_exam — экзамен, /close_exam — завершить экзамен.<br>:caravan• /stats — ваш отчёт за 7 дней<br>• /org — кабинет центра |
| `bot.help.teacher_hint` | Siz o'qituvchi yoki markaz egasimisiz? Bizga yozing: :contact | Вы учитель или владелец центра? Напишите нам: :contact |
| `bot.support.line` | Qo'llab-quvvatlash xizmati: :contact | Поддержка: :contact |
| `bot.teacher.learner_command` | Bu buyruq — o'quvchilar uchun. O'qituvchi buyruqlaringiz: /help | Эта команда — для учеников. Ваши команды учителя: /help |
| `bot.group.untitled` | Nomsiz guruh | Группа без названия |
| `bot.group.welcome` | 👋 Muhrla «:title» guruhiga qo'shildi.<br><br>Keyingi qadamlar:<br>1. Botni guruh administratori qiling.<br>2. Guruh faollashtirilishi kutilmoqda — shundan keyin o'qituvchi buyruqlari ishlaydi.<br><br>Markaz kabineti uchun guruh raqami: <code>:chat_id</code> | 👋 Muhrla добавлен в группу «:title».<br><br>Что дальше:<br>1. Сделайте бота администратором группы.<br>2. Группа ждёт активации — после неё заработают команды учителя.<br><br>Номер группы для кабинета центра: <code>:chat_id</code> |
| `bot.group.pending_command` | Guruh hali faollashtirilmagan, shuning uchun buyruqlar hozircha ishlamaydi. | Группа ещё не активирована, поэтому команды пока не работают. |
| `bot.group.pending_help` | Guruh hali faollashtirilmagan, shuning uchun buyruqlar hozircha ishlamaydi.<br><br>Markaz kabineti uchun guruh raqami: <code>:chat_id</code> | Группа ещё не активирована, поэтому команды пока не работают.<br><br>Номер группы для кабинета центра: <code>:chat_id</code> |
| `exam.picker.prompt` | Imtihon uchun darsni tanlang: | Выберите урок для экзамена: |
| `exam.picker.duration_prompt` | :stage-modul · :lesson-dars. Imtihon necha daqiqa davom etadi? | Модуль :stage · Урок :lesson. Сколько минут будет идти экзамен? |
| `exam.picker.minutes_button` | :minutes daq | :minutes мин |
| `onboarding.welcome` | Salom! Men Muhrla — kuniga 5–10 daqiqada inglizcha so'zlarni o'rganishga yordam beraman. Bir necha qisqa savol — va boshlaymiz. | 👋 Привет! Я Muhrla — помогаю учить английские слова по 5–10 минут в день. Пара коротких вопросов — и начнём. |
| `onboarding.step_counter` | :n/:total-qadam | Шаг :n из :total |
| `onboarding.invited_by_organization` | Sizni «:organization» markazi taklif qildi | Вас пригласил центр «:organization» |
| `onboarding.invited_by_learner` | Sizni :name taklif qildi | Вас пригласил(а) :name |
| `stats.accuracy_none` | Imtihonlardagi to'g'ri javoblar: — | Точность экзаменов: — |

## Добавлено 10.11.2026 (аудит: лендинг, кабинет центра, мини-приложение)

| Ключ | uz | ru |
|---|---|---|
| `landing.how.lead` | So'z birdan emas, asta-sekin unutiladi. Muhrla uni unutilishidan oldin qaytaradi — har safar tanaffus uzayib boradi. | Слово забывается не сразу, а постепенно. Muhrla возвращает его перед тем, как оно сотрётся, — и с каждым разом пауза длиннее. |
| `landing.how.timeline.word` | breakfast | breakfast |
| `landing.how.timeline.points.0.when` | Bugun | Сегодня |
| `landing.how.timeline.points.0.what` | Yangi so'z | Новое слово |
| `landing.how.timeline.points.1.when` | Ertaga | Завтра |
| `landing.how.timeline.points.1.what` | Birinchi takrorlash | Первое повторение |
| `landing.how.timeline.points.2.when` | Bir haftadan so'ng | Через неделю |
| `landing.how.timeline.points.2.what` | Ikkinchisi | Второе |
| `landing.how.timeline.points.3.when` | Ikki haftadan so'ng | Через две недели |
| `landing.how.timeline.points.3.what` | Uchinchisi | Третье |
| `landing.how.timeline.points.4.when` | Bir oydan so'ng | Через месяц |
| `landing.how.timeline.points.4.what` | So'z uzoq vaqt esda qoladi | Слово с вами надолго |
| `landing.how.timeline.note` | Eslay olmasangiz — so'z ertaroq qaytadi. Oson eslasangiz — kechroq. | Не вспомнили — слово вернётся раньше. Вспомнили легко — позже. |
| `landing.teachers.title` | O'qituvchilar va o'quv markazlari uchun | Учителям и учебным центрам |
| `landing.teachers.lead` | Mashg'ulot va imtihonlar sinfning Telegram guruhida o'tadi, o'quvchilar faolligi esa markaz kabinetida ko'rinadi. | Тренировки и экзамены проходят прямо в Telegram-группе класса, а активность учеников видна в кабинете центра. |
| `landing.teachers.steps.0.title` | Ariza qoldiring | Оставьте заявку |
| `landing.teachers.steps.0.text` | Markaz kabinetini ochib beramiz va botni guruhga qanday qo'shishni tushuntiramiz. | Мы создадим кабинет центра и подскажем, как добавить бота в группу. |
| `landing.teachers.steps.1.title` | Botni sinf guruhiga qo'shing | Добавьте бота в группу класса |
| `landing.teachers.steps.1.text` | O'quvchilar mashg'ulotga bitta tugma bilan kiradi — hech narsa o'rnatish shart emas. | Ученики заходят на занятие одной кнопкой — ничего устанавливать не нужно. |
| `landing.teachers.steps.2.title` | Mashg'ulot va imtihonlarni boshlang | Запускайте тренировки и экзамены |
| `landing.teachers.steps.2.text` | Guruhda bitta buyruq bilan. Imtihon natijalarini botning o'zi e'lon qiladi. | Одной командой в группе. Итоги экзамена бот публикует сам. |
| `landing.teachers.tiers_title` | Markazlar uchun tariflar | Тарифы для центров |
| `landing.teachers.seats` | :count tagacha o'quvchi | до :count ученика\|до :count учеников\|до :count учеников |
| `landing.teachers.seats_unlimited` | o'rinlar cheklanmagan | без ограничения мест |
| `landing.teachers.seat_note` | O'rin — markaz hisobidan Pro oladigan bitta o'quvchi. | Место — это один ученик, который получает Pro за счёт центра. |
| `landing.teachers.year_discount` | Yillik to'lovda — :percent% chegirma. | При оплате за год — скидка :percent%. |
| `landing.teachers.cta` | Markazni ulash | Подключить центр |
| `landing.teachers.login` | Kabinetga kirish | Войти в кабинет |
| `org.groups.actions.course` | Guruh kursi | Курс группы |
| `org.groups.actions.course_help` | Shu kurs darslari bo'yicha guruhga vazifa bera olasiz. | По урокам этого курса вы сможете ставить группе задания. |
| `org.groups.fields.course` | Kurs | Курс |
| `org.groups.errors.course_unavailable` | Bu kurs guruhlar uchun mavjud emas. Boshqasini tanlang. | Этот курс недоступен для групп. Выберите другой. |
| `org.groups.notifications.linked_pending` | «:title» guruhi bog'landi. Keyingi qadam: guruh kursini tanlang va faollashtirishni kuting — shundan keyin Telegramda o'qituvchi buyruqlari ishlaydi. | Группа «:title» привязана. Дальше: выберите курс группы и дождитесь активации — после неё заработают команды учителя в Telegram. |
| `org.groups.notifications.course_saved` | «:title» guruhining kursi saqlandi. | Курс группы «:title» сохранён. |
| `org.assignments.fields.group_no_course` | Avval guruh uchun kurs tanlang: Guruhlar → «Guruh kursi». | Сначала выберите курс для группы: Группы → «Курс группы». |
| `org.billing.seat_explainer` | O'rin — markaz hisobidan Pro olayotgan bitta o'quvchi. | Место — это один ученик, который получает Pro за счёт центра. |
| `org.billing.choose.description_no_invoice` | To'lov joriy tarifni tanlangan muddatga uzaytiradi. Boshqa tarifga o'tish uchun qo'llab-quvvatlash xizmatiga yozing. | Оплата продлевает текущий тариф на выбранный срок. Чтобы перейти на другой тариф, напишите в поддержку. |
| `twofactor.challenge.lost` | Telefon ham, kodlar ham yo'qoldimi? Qo'llab-quvvatlash xizmatiga yozing — tekshiruvdan so'ng kirish huquqini tiklaymiz. | Потеряли и телефон, и коды? Напишите в поддержку — восстановим доступ после проверки. |

### TWA (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `common.exit_app` | Telegramga qaytish | Выйти в Telegram |
| `intro.title` | Bu qanday ishlaydi | Как это работает |
| `intro.step1.title` | Siz so'zni ko'rasiz va tarjimasini eslaysiz | Вы видите слово и вспоминаете перевод |
| `intro.step1.text` | So'ng javobni ochib, uni eslaganingizni halol belgilaysiz. | Потом открываете ответ и честно отмечаете, помните ли его. |
| `intro.step2.title` | So'zlar o'zi qaytadi | Слова возвращаются сами |
| `intro.step2.text` | Unutilgan so'zni tezroq, eslab qolganingizni keyinroq ko'rsatamiz. Shunda so'zlar xotirada qoladi. | Что забывается — покажем раньше, что помните — позже. Так слова остаются в памяти. |
| `intro.step3.title` | Topshiriqlar asta-sekin murakkablashadi | Задания становятся сложнее |
| `intro.step3.text` | Avval so'zni taniysiz, keyin uni o'zingiz eslaysiz, so'ng yozasiz va gapga qo'yasiz — shunda so'z uzoq vaqt esda qoladi. | Сначала вы узнаёте слово, потом вспоминаете его сами, потом пишете и вставляете в предложение — так слово остаётся надолго. |
| `intro.step4.title` | Kuniga 10 daqiqa yetarli | Хватит 10 минут в день |
| `intro.step4.text` | «Mashg'ulotni boshlash» tugmasini bosing — qolganini ilova o'zi qiladi. | Нажмите «Начать занятие» — остальное приложение сделает само. |
| `intro.next` | Keyingi | Дальше |
| `intro.start` | Boshlash | Начать |
| `profile.how_it_works` | Bu qanday ishlaydi | Как это работает |
| `benefits.game` | Karvon kunlik limitsiz | Караван без дневного лимита |
| `today.goal.daily` | { | { |
| `today.all_done` | Bugun uchun hammasi tayyor. Yangi so'zlar — ertaga | На сегодня всё. Новые слова — завтра |
| `today.all_done.pro` | Ko'proq yangi so'zlar — Pro'da | Больше новых слов — в Pro |
| `today.course.learn_hint` | Faqat shu darsning so'zlari, takrorlashsiz | Только слова этого урока, без повторений |
| `card.grade_new.hard` | Hali eslamadim | Ещё не запомнил |
| `card.grade_new.medium` | Esladim | Запомнил |
| `card.grade_new.easy` | Avvaldan bilardim | Уже знал |
| `card.grade_prompt_new` | Yangi so'z. Eslab qolishga harakat qiling | Новое слово. Постарайтесь запомнить |
| `finished.title_empty` | Bugun uchun hammasi tayyor | На сегодня всё |
| `decks.activate.title` | Kurs o'rniga shu to'plamni o'rganasizmi? | Учить эту колоду вместо курса? |
| `decks.activate.text` | Kunlik mashg'ulotdagi yangi so'zlar kursdan emas, shu to'plamdan olinadi. Kursni «Kurslar» bo'limida qaytarishingiz mumkin. | Новые слова в ежедневном занятии будут из этой колоды, а не из курса. Вернуть курс можно во вкладке «Курсы». |
| `decks.activate.no` | Bekor qilish | Отмена |
| `friends.challenge.button` | Haftalik musobaqa | Вызов на неделю |
| `friends.hint` | Bellashuv — hoziroq tez raundlar. Musobaqa — {days} kunda kim ko'proq o'rganadi. | Баттл — быстрые раунды прямо сейчас. Вызов — кто выучит больше за {days} дн. |
| `friends.hint_challenge` | Musobaqa — {days} kunda kim ko'proq o'rganadi. | Вызов — кто выучит больше за {days} дн. |
| `game.enter` | «Karvon» o'yini | Игра «Караван» |
| `gameIntro.title` | «Karvon» o'yini qanday o'ynaladi | Как играть в «Караван» |
| `gameIntro.p1` | Bu kursingizdagi so'zlar bo'yicha o'yin. Har bir dars — bekat, har bir modul — shahar. | Это игра по словам вашего курса. Каждый урок — стоянка, каждый модуль — город. |
| `gameIntro.p2` | Safar — {min}–{max} ta topshiriq. Sizda {flasks} ta mesh bor: xato qilsangiz, bitta mesh kamayadi. | Забег — {min}–{max} заданий. У вас {flasks} фляги: ошибка — минус фляга. |
| `gameIntro.p3` | Safarlar uchun yulduzlar va tangalar beriladi. Tangalar «Mening karvonim»da sarflanadi. | За забеги дают звёзды и монеты. Монеты тратятся в «Мой караван». |
| `gameIntro.ok` | Tushunarli | Понятно |
| `gameIntro.how` | Qanday o'ynash | Как играть |
| `gameShop.wallet.tickets_hint` | Chipta — bepul safardan tashqari bitta qo'shimcha safar. Chiptalar ketma-ketlikning har bir haftasi va taklif qilingan do'stlar uchun beriladi. | Билет — один дополнительный забег сверх бесплатного. Билеты дают за каждую неделю серии и за приглашённых друзей. |
| `gameShop.item.unequip` | Olib tashlash | Снять |

## Методика: лестница, трудные слова, подсказки (docs/06 §12, 11.11.2026) — на проверку носителю

### TWA (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `card.leech` | Qiyin so'z | Трудное слово |
| `card.hook.title` | Eslab qolish uchun | Как запомнить |
| `card.note.title` | Mening eslatmam | Моя подсказка |
| `card.note.add` | O'z eslatmangizni qo'shing | Добавить свою подсказку |
| `card.note.edit` | Eslatmani o'zgartirish | Изменить подсказку |
| `card.note.placeholder` | Assotsiatsiya, o'xshash so'z, qismlarga ajratish… | Ассоциация, похожее слово, разбор по частям… |
| `card.note.save` | Saqlash | Сохранить |
| `card.note.clear` | O'chirish | Удалить |
| `card.note.hint` | Faqat Siz ko'rasiz. {max} belgigacha. | Видите только вы. До {max} символов. |
| `card.confused_with` | Adashtirmang | Не путайте с |
| `card.say_aloud` | So'zni ovoz chiqarib ayting | Произнесите слово вслух |
| `exercise.pretest.title` | Bu so'zni bilasizmi? | Знаете это слово? |
| `exercise.pretest.skip` | Bilmayman | Не знаю |
| `exercise.pretest.known` | Siz bu so'zni allaqachon bilasiz — uni kamroq ko'rsatamiz. | Вы уже знаете это слово — покажем его реже. |
| `exercise.pretest.learn` | Yangi so'z. Uni eslab qoling | Новое слово. Запомните его |
| `settings.say_aloud` | So'zni ovoz chiqarib aytishni eslatish | Напоминать произносить слово вслух |
| `settings.retention` | Eslab qolish maqsadi | Цель удержания |
| `settings.retention.calm` | Sokin | Спокойно |
| `settings.retention.normal` | Odatiy | Обычно |
| `settings.retention.intense` | Jadal | Интенсивно |
| `settings.retention.hint` | Takrorlash vaqtida so'zlarning qancha qismi esda qolishi kerak: sokin — 85 %, odatiy — 90 %, jadal — 93 %. Maqsad qanchalik yuqori bo'lsa, takrorlashlar shuncha tez-tez bo'ladi. | Сколько слов должно помниться к моменту повторения: спокойно — 85 %, обычно — 90 %, интенсивно — 93 %. Чем выше цель, тем чаще повторения. |

## Привязка Telegram и групп через бота, согласие ученика 2026-11 (аудит 10.11 H1 / M2 / P1) — на проверку носителю

> Глоссарий: центр = markaz, группа = guruh, ученик = o'quvchi, учитель = o'qituvchi, кабинет = kabinet, подключить = ulash, приглашение = taklif, отключить = uzish. «Siz» — с заглавной.
> Изменились и старые строки: `bot.group.welcome`, `bot.group.pending_help`, `bot.help.group` (номера группы больше нет — вместо него путь в кабинет), `bot.stats.not_linked`, `org.bot.not_staff`, `org.members.actions.add`, `org.members.fields.telegram_help`, `org.members.via.admin`, `org.groups.actions.link_help`, `org.groups.actions.unlink_confirm`.

### Бот (`lang/uz/bot.php`)

| Ключ | uz | ru |
|---|---|---|
| `bot.group.welcome` | 👋 Muhrla «:title» guruhiga qo'shildi. Keyingi qadamlar: 1. Botni guruh administratori qiling. 2. O'quv markazining guruhimi? Uni markaz kabinetidan bog'lang: Guruhlar → «Guruhni bog'lash» — obunasi bor markazda guruh darhol ishlay boshlaydi. 3. Aks holda guruh Muhrla administratori tomonidan faollashtirilishini kutadi — shundan keyin o'qituvchi buyruqlari ishlaydi. | 👋 Muhrla добавлен в группу «:title». Что дальше: 1. Сделайте бота администратором группы. 2. Группа учебного центра? Привяжите её из кабинета центра: Группы → «Привязать группу» — у центра с подпиской она заработает сразу. 3. Иначе группа ждёт активации администратором Muhrla — после неё заработают команды учителя. |
| `bot.group.pending_help` | Guruh hali faollashtirilmagan, shuning uchun buyruqlar hozircha ishlamaydi. O'quv markazining guruhimi? Uni markaz kabinetidan bog'lang: Guruhlar → «Guruhni bog'lash». | Группа ещё не активирована, поэтому команды пока не работают. Группа учебного центра? Привяжите её из кабинета центра: Группы → «Привязать группу». |
| `bot.help.group` (последняя строка) | O'quv markazining guruhimi? Uni markaz kabinetidan bog'lang: Guruhlar → «Guruhni bog'lash». | Группа учебного центра? Привяжите её из кабинета центра: Группы → «Привязать группу». |
| `bot.stats.not_linked` | Hisobot o'qituvchilar uchun. Markaz xodimi: Telegramni kabinetda ulang — Profil → «Telegramni ulash». Kabinetsiz o'qituvchi: administratorga Telegram ID raqamingizni bering: :id. Agar Siz o'quvchi bo'lsangiz — /today ni oching. | Отчёт доступен учителям. Сотрудник центра: подключите Telegram в кабинете — Профиль → «Подключить Telegram». Учитель без кабинета: передайте администратору ваш Telegram ID :id. Если вы ученик — откройте /today. |
| `bot.link.account_linked` | ✅ Telegram :name akkauntiga ulandi. Endi bot Sizni o'qituvchi sifatida taniydi: guruhlardagi buyruqlar Sizning nomingizdan ishlaydi, bu chatda esa bot Sizga o'qituvchi sifatida javob beradi — /help ga qarang. | ✅ Telegram подключён к аккаунту :name. Теперь бот узнаёт вас как учителя: команды в группах работают от вашего имени, а в этом чате бот отвечает вам как учителю — см. /help. |
| `bot.link.account_taken` | Bu Telegram kabinetning boshqa akkauntiga ulangan. Avval uni o'sha yerda uzing (Profil → «Uzish»), so'ng havolani qayta oching. | Этот Telegram уже подключён к другому аккаунту кабинета. Сначала отключите его там (Профиль → «Отключить»), затем откройте ссылку снова. |
| `bot.link.account_refused` | Ulash havolasi yaroqsiz yoki eskirgan. Markaz kabinetini oching → Profil → «Telegramni ulash» va yangi havola oling. | Ссылка для подключения недействительна или устарела. Откройте кабинет центра → Профиль → «Подключить Telegram» и получите новую. |
| `bot.link.group_linked` | ✅ «:title» guruhi «:organization» markaziga bog'landi. | ✅ Группа «:title» привязана к центру «:organization». |
| `bot.link.group_next_active` | Guruh faol: o'qituvchi buyruqlari ishlaydi. Endi kabinetda guruh kursini tanlang: Guruhlar → «Guruh kursi». | Группа активна: команды учителя работают. Дальше выберите курс группы в кабинете: Группы → «Курс группы». |
| `bot.link.group_next_pending` | Guruh Muhrla administratori tomonidan faollashtirilishini kutmoqda — shundan keyin o'qituvchi buyruqlari ishlaydi. Guruh kursini hoziroq tanlash mumkin: kabinet → Guruhlar → «Guruh kursi». | Группа ждёт активации администратором Muhrla — после неё заработают команды учителя. Курс группы можно выбрать уже сейчас: кабинет → Группы → «Курс группы». |
| `bot.link.group_refused` | Guruhni bog'lab bo'lmadi. Markaz kabinetini oching → Guruhlar → «Guruhni bog'lash»: u yerda sababi ko'rinadi va yangi havola olish mumkin. | Не удалось привязать группу. Откройте кабинет центра → Группы → «Привязать группу»: там видна причина, и можно получить новую ссылку. |

### Бот, предложение центра ученику (`lang/uz/organizations.php`)

| Ключ | uz | ru |
|---|---|---|
| `organizations.invite.text` | «:organization» o'quv markazi Sizni qo'shilishga taklif qilmoqda. Qo'shilsangiz, markazda bo'sh o'rin bo'lsa, markaz bergan Pro'ni olasiz, markaz esa Muhrla'dagi faolligingizni ko'radi. Qo'shilasizmi? | Учебный центр «:organization» приглашает вас вступить. Вступив, вы получите Pro от центра, если у него есть свободные места, а центр будет видеть вашу активность в Muhrla. Вступить? |
| `organizations.invite.accept` | Qo'shilish | Вступить |
| `organizations.invite.decline` | Rad etish | Отклонить |
| `organizations.invite.declined` | Mayli, Siz «:organization» markazining taklifini rad etdingiz. Hech narsa o'zgarmadi. | Хорошо, вы отклонили приглашение центра «:organization». Ничего не изменилось. |
| `organizations.errors.invite_not_pending` | Bu taklif endi amal qilmaydi. | Это приглашение больше не действует. |

### Кабинет центра (`lang/uz/org.php`)

| Ключ | uz | ru |
|---|---|---|
| `org.bot.not_staff` | /org buyrug'i o'quv markazlari xodimlari uchun. Telegramingiz hech bir kabinetga ulanmagan: kabinetda Profil → «Telegramni ulash» ni oching. | Команда /org — для сотрудников учебных центров. Ваш Telegram не подключён ни к одному кабинету: в кабинете откройте Профиль → «Подключить Telegram». |
| `org.members.status.invited` | Rozilik kutilmoqda | Ожидает согласия |
| `org.members.status.declined` | Taklifni rad etgan | Отклонил приглашение |
| `org.members.via.admin` | Markaz taklifi bilan | По приглашению центра |
| `org.members.actions.add` | O'quvchini taklif qilish | Пригласить ученика |
| `org.members.actions.revoke` | Taklifni bekor qilish | Отозвать приглашение |
| `org.members.actions.revoke_confirm` | O'quvchiga yuborilgan xabardagi tugmalar ishlamay qoladi. Istalgan vaqtda qayta taklif qilish mumkin. | Кнопки в сообщении ученика перестанут работать. Пригласить снова можно в любой момент. |
| `org.members.fields.telegram_help` | O'quvchining @username yoki raqamli Telegram ID'si. Bot unga markazga qo'shilish taklifini yuboradi — o'quvchi rozi bo'lgach a'zo bo'ladi. | @username или числовой Telegram ID ученика. Бот отправит ему предложение вступить в центр — ученик станет участником, когда согласится. |
| `org.members.errors.invite_not_pending` | Bu taklifga allaqachon javob berilgan yoki u bekor qilingan. | На это приглашение уже ответили, или оно отозвано. |
| `org.members.errors.rate_limited` | Bir soatda juda ko'p taklif yuborildi. Keyinroq urinib ko'ring. | Слишком много приглашений за час. Попробуйте позже. |
| `org.members.notifications.invited` | Agar bunday o'quvchi Muhrla'da bo'lsa, taklif yuborildi. U botda rozi bo'lgach ro'yxatda paydo bo'ladi; ungacha — «Rozilik kutilmoqda» holatida. | Приглашение отправлено, если такой ученик есть в Muhrla. Когда он согласится в боте, он появится в списке; до этого — со статусом «Ожидает согласия». |
| `org.members.notifications.revoked` | Taklif bekor qilindi. | Приглашение отозвано. |
| `org.groups.actions.link_help` | «Telegramda ochish» tugmasini bosing — Telegram guruhni tanlashni taklif qiladi va botni unga qo'shadi, shundan so'ng guruh markazga bog'lanadi. Bot guruhda allaqachon bo'lsa, guruhda /link buyrug'ini quyidagi kod bilan yuboring. Faqat Siz yaratuvchi yoki administrator bo'lgan guruhni bog'lash mumkin. | Нажмите «Открыть в Telegram» — Telegram предложит выбрать группу и добавит в неё бота, после чего группа привяжется к центру. Если бот уже в группе, отправьте в ней команду /link с кодом ниже. Привязать можно только группу, где вы создатель или администратор. |
| `org.groups.actions.unlink_confirm` | Markazga shu guruh orqali qo'shilgan o'quvchilar, boshqa guruhlarda bo'lmasa, o'rnini yo'qotadi. Bog'lashda faollashtirilgan guruh yana faollashtirishni kutadi. | Ученики этой группы, вступившие в центр через неё, потеряют место, если не состоят в других группах центра. Группа, активированная при привязке, снова будет ждать активации. |
| `org.groups.fields.link_url` | Telegram uchun havola | Ссылка для Telegram |
| `org.groups.fields.link_open` | Telegramda ochish | Открыть в Telegram |
| `org.groups.fields.link_command` | Bot allaqachon bo'lgan guruh uchun buyruq | Команда для группы, где бот уже есть |
| `org.groups.fields.link_expires` | Havola bir martalik, :time gacha amal qiladi. Bog'langan guruh ro'yxatda o'zi paydo bo'ladi. | Ссылка одноразовая, действует до :time. Привязанная группа появится в списке сама. |
| `org.groups.fields.copied` | Nusxa olindi | Скопировано |
| `org.groups.errors.not_owner` | Guruhlarni faqat markaz egasi bog'lay oladi. | Привязывать группы может только владелец центра. |
| `org.groups.errors.owner_telegram_unverified` | Avval Telegramingizni bot orqali ulang: Profil → «Telegramni ulash». Usiz guruh Sizniki ekanini isbotlab bo'lmaydi. | Сначала подключите свой Telegram через бота: Профиль → «Подключить Telegram». Без этого нельзя доказать, что группа ваша. |
| `org.groups.errors.rate_limited` | Qisqa vaqtda juda ko'p havola so'raldi. Bir necha daqiqadan so'ng urinib ko'ring. | Слишком много ссылок за короткое время. Попробуйте через несколько минут. |
| `org.groups.link_result.title` | Oxirgi bog'lash urinishi | Последняя попытка привязки |
| `org.groups.link_result.pending` | Havola hali ishlatilmagan. | Ссылка ещё не использована. |
| `org.groups.link_result.expired` | Havola muddati tugagan — yangisini oling. | Срок ссылки истёк — получите новую. |
| `org.groups.link_result.linked` | Guruh bog'landi. | Группа привязана. |
| `org.groups.link_result.sender_mismatch` | Havolani boshqa Telegram akkaunti ochdi — profilingizga ulangani emas. | Ссылку открыл другой аккаунт Telegram — не тот, что подключён к вашему профилю. |
| `org.groups.link_result.not_owner` | Siz endi markaz egasi emassiz yoki markaz to'xtatilgan. | Вы больше не владелец центра, или центр приостановлен. |
| `org.groups.link_result.not_chat_admin` | Siz bu guruhning administratori emassiz. Faqat Siz yaratuvchi yoki administrator bo'lgan guruhni bog'lash mumkin. | Вы не администратор этой группы. Привязать можно только группу, где вы создатель или администратор. |
| `org.groups.link_result.group_taken` | Guruh boshqa markazga bog'langan. | Группа уже привязана к другому центру. |
| `org.groups.link_result.telegram_unavailable` | Telegram javob bermadi. Buyruqni guruhda qayta yuboring. | Telegram не ответил. Отправьте команду в группе ещё раз. |
| `org.profile.telegram.title` | Telegram | Telegram |
| `org.profile.telegram.connected` | Telegram ulangan: :account | Telegram подключён: :account |
| `org.profile.telegram.connected_help` | Bot Sizni guruhlarda o'qituvchi sifatida taniydi; markaz egasi guruhlarni bog'lay oladi. | Бот узнаёт вас как учителя в группах; владелец может привязывать группы. |
| `org.profile.telegram.unverified` | :id Telegram ID qo'lda kiritilgan va tasdiqlanmagan. Uni bot orqali tasdiqlang — aks holda guruhlarni bog'lab bo'lmaydi. | Telegram ID :id был указан вручную и не подтверждён. Подтвердите его через бота — иначе нельзя привязывать группы. |
| `org.profile.telegram.none` | Telegram ulanmagan. Usiz guruhlardagi o'qituvchi buyruqlari Sizni tanimaydi, markaz egasi esa guruhlarni bog'lay olmaydi. | Telegram не подключён. Без него команды учителя в группах вас не узнают, а владелец не сможет привязать группы. |
| `org.profile.telegram.connect` | Telegramni ulash | Подключить Telegram |
| `org.profile.telegram.confirm` | Telegramni tasdiqlash | Подтвердить Telegram |
| `org.profile.telegram.disconnect` | Uzish | Отключить |
| `org.profile.telegram.disconnect_confirm` | Telegramni qayta ulamaguningizcha bot Sizni o'qituvchi sifatida tanimay qo'yadi. | Бот перестанет узнавать вас как учителя, пока вы не подключите Telegram снова. |
| `org.profile.telegram.link_help` | Havolani Telegram o'rnatilgan qurilmada oching va «Start» tugmasini bosing. Havola bir martalik, :time gacha amal qiladi. Ulangach, sahifa tasdiqlashni o'zi ko'rsatadi. | Откройте ссылку там, где у вас Telegram, и нажмите «Start». Ссылка одноразовая и действует до :time. Страница сама покажет подтверждение. |
| `org.profile.telegram.link_url` | Havola | Ссылка |
| `org.profile.telegram.link_open` | Telegramda ochish | Открыть в Telegram |
| `org.profile.telegram.copied` | Nusxa olindi | Скопировано |
| `org.profile.telegram.disconnected` | Telegram uzildi. | Telegram отключён. |
| `org.profile.telegram.errors.rate_limited` | Qisqa vaqtda juda ko'p havola so'raldi. Bir necha daqiqadan so'ng urinib ko'ring. | Слишком много ссылок за короткое время. Попробуйте через несколько минут. |
| `org.profile.telegram.errors.not_linked` | Telegram allaqachon ulanmagan. | Telegram и так не подключён. |
| `org.dashboard.checklist.title` | Birinchi qadamlar | Первые шаги |
| `org.dashboard.checklist.progress` | :total tadan :done tasi bajarildi | Сделано :done из :total |
| `org.dashboard.checklist.open` | Ochish | Открыть |
| `org.dashboard.checklist.telegram` | Telegramingizni ulang | Подключите свой Telegram |
| `org.dashboard.checklist.telegram_help` | Profil → «Telegramni ulash» | Профиль → «Подключить Telegram» |
| `org.dashboard.checklist.group` | Guruhni bog'lang | Привяжите группу |
| `org.dashboard.checklist.group_help` | Guruhlar → «Guruhni bog'lash» | Группы → «Привязать группу» |
| `org.dashboard.checklist.course` | Guruh kursini tanlang | Выберите курс группы |
| `org.dashboard.checklist.course_help` | Guruhlar → «Guruh kursi» | Группы → «Курс группы» |
| `org.dashboard.checklist.learners` | O'quvchilarni taklif qiling | Пригласите учеников |
| `org.dashboard.checklist.learners_help` | O'quvchilar → «O'quvchini taklif qilish» yoki «Takliflar»dagi havola | Ученики → «Пригласить ученика» или ссылка в «Приглашениях» |
| `org.dashboard.checklist.training` | Birinchi mashg'ulotni boshlang | Запустите первую тренировку |
| `org.dashboard.checklist.training_help` | Guruhda /start_training yuboring | В группе отправьте /start_training |
| `org.nav.hard_words` | Qiyin so'zlar | Трудные слова |
| `org.hard_words.heading` | Guruhdagi qiyin so'zlar | Трудные слова группы |
| `org.hard_words.description` | Bir necha o'quvchi qayta-qayta xato qilayotgan so'zlar. Faqat o'quvchilar soni ko'rsatiladi, ismlar ko'rsatilmaydi. | Слова, на которых несколько учеников ошибаются снова и снова. Показано только число учеников, без имён. |
| `org.hard_words.empty` | Hozircha qiyin so'zlar yo'q. | Трудных слов пока нет. |
| `org.hard_words.columns.word` | So'z | Слово |
| `org.hard_words.columns.translation` | Tarjima | Перевод |
| `org.hard_words.columns.learners` | Qiyin deb hisoblaydi | Считают трудным |
| `org.hard_words.columns.confused_with` | Chalkashtiriladi | Путают с |
| `org.hard_words.learners_of` | :total o'quvchidan :count tasi | :count из :total |

## Ревью привязки Telegram и приглашений учеников (10.11.2026, B1 / W1 / W2) — на проверку носителю

> Глоссарий как в разделе выше: подключить = ulash, отключить = uzish, приглашение = taklif, ожидает ответа = javob kutilmoqda, истекло = muddati tugagan. Изменились старые строки: `bot.help.private_teacher` (добавлена строка про `/unlink`), `bot.link.account_linked` (добавлено «Uzish: /unlink»), `bot.link.account_taken` («tasdiqlangan» вместо «ulangan»), `org.members.actions.revoke` / `revoke_confirm`, `org.members.errors.invite_not_pending`, `org.members.notifications.invited`; удалены `org.members.status.invited` / `declined`.

### Бот (`lang/uz/bot.php`)

| Ключ | uz | ru |
|---|---|---|
| `bot.help.private_teacher` (новая строка) | • /unlink — bu Telegramni kabinetdan uzish | • /unlink — отключить этот Telegram от кабинета |
| `bot.link.account_prompt` | Bu Telegramni :centers markazi kabinetiga ulaysizmi? Akkaunt: :name (:email). Ulangandan so'ng bot Sizni markaz xodimi deb hisoblaydi: bu chatda u Sizga o'quvchi sifatida javob bermay qo'yadi. Istalgan vaqtda /unlink buyrug'i bilan uzish mumkin. | Подключить этот Telegram к кабинету центра :centers? Аккаунт: :name (:email). После подключения бот будет считать вас сотрудником центра: в этом чате он перестанет отвечать вам как ученику. Отключить можно в любой момент командой /unlink. |
| `bot.link.account_prompt_no_center` | Muhrla | Muhrla |
| `bot.link.account_yes` | Ha, ulash | Да, подключить |
| `bot.link.account_no` | Yo'q | Нет |
| `bot.link.account_declined` | Mayli, hech narsa ulanmadi. Fikringiz o'zgarsa — kabinetdagi havolani qayta oching. | Хорошо, ничего не подключено. Если передумаете — откройте ссылку из кабинета ещё раз. |
| `bot.link.account_linked` | ✅ Telegram :name akkauntiga ulandi. Endi bot Sizni o'qituvchi sifatida taniydi: guruhlardagi buyruqlar Sizning nomingizdan ishlaydi, bu chatda esa bot Sizga o'qituvchi sifatida javob beradi — /help ga qarang. Uzish: /unlink. | ✅ Telegram подключён к аккаунту :name. Теперь бот узнаёт вас как учителя: команды в группах работают от вашего имени, а в этом чате бот отвечает вам как учителю — см. /help. Отключить: /unlink. |
| `bot.link.account_taken` | Bu Telegram kabinetning boshqa akkauntida tasdiqlangan. Avval uni o'sha yerda uzing (Profil → «Uzish» yoki shu yerda /unlink), so'ng havolani qayta oching. | Этот Telegram уже подтверждён у другого аккаунта кабинета. Сначала отключите его там (Профиль → «Отключить» или /unlink здесь), затем откройте ссылку снова. |
| `bot.link.unlink_confirm` | Bu Telegramni kabinetdan uzasizmi (akkaunt: :name)? Bot Sizni o'qituvchi sifatida tanimay qo'yadi va yana o'quvchi sifatida javob beradi. | Отключить этот Telegram от кабинета (аккаунт :name)? Бот перестанет узнавать вас как учителя и снова будет отвечать вам как ученику. |
| `bot.link.unlink_yes` | Ha, uzish | Да, отключить |
| `bot.link.unlink_no` | Yo'q | Нет |
| `bot.link.unlink_done` | Telegram :name akkauntidan uzildi. Bot yana Sizga o'quvchi sifatida javob beradi — /start yuboring. | Telegram отключён от аккаунта :name. Бот снова отвечает вам как ученику — отправьте /start. |
| `bot.link.unlink_none` | Bu Telegram hech bir kabinetga ulanmagan. Uzadigan narsa yo'q. | Этот Telegram не подключён ни к одному кабинету. Отключать нечего. |
| `bot.link.unlink_cancelled` | Mayli, Telegram ulangan holda qoladi. | Хорошо, Telegram остаётся подключённым. |
| `bot.link.use_in_group` | Bu buyruq bog'lanishi kerak bo'lgan guruhda yuboriladi. | Эту команду отправляют в группе, которую нужно привязать. |
| `bot.link.group_anonymous` | Buyruqni anonim emas, o'z nomingizdan yuboring: bot kim yuborganini bilishi kerak. | Отправьте команду от своего имени, не анонимно: бот должен узнать, кто её отправил. |

### Кабинет центра (`lang/uz/org.php`)

| Ключ | uz | ru |
|---|---|---|
| `org.members.actions.revoke` | Bekor qilish | Отозвать |
| `org.members.actions.revoke_confirm` | Taklif amal qilmay qoladi. Istalgan vaqtda qayta taklif qilish mumkin. | Приглашение перестанет действовать. Пригласить снова можно в любой момент. |
| `org.members.invitations.heading` | O'quvchilarga takliflar | Приглашения учеников |
| `org.members.invitations.description` | Bu yerda faqat Siz kiritgan ma'lumot va javob muddati ko'rsatiladi. Kabinet bunday o'quvchi Muhrla'da bor-yo'qligini va u nima deb javob berganini ko'rsatmaydi: taklifni qabul qilgan o'quvchi o'quvchilar ro'yxatida paydo bo'ladi, qolgan takliflarning muddati 7 kundan keyin tugaydi. | Здесь только то, что вы ввели, и срок ответа. Кабинет не показывает, есть ли такой ученик в Muhrla и что он ответил: принявший приглашение появится в списке учеников, остальные приглашения истекают через 7 дней. |
| `org.members.invitations.empty` | Hozircha takliflar yo'q. | Приглашений пока нет. |
| `org.members.invitations.columns.handle` | Kim taklif qilindi | Кого пригласили |
| `org.members.invitations.columns.sent_at` | Yuborilgan | Отправлено |
| `org.members.invitations.columns.state` | Holat | Статус |
| `org.members.invitations.columns.expires_at` | Amal qilish muddati | Действует до |
| `org.members.invitations.state.pending` | Javob kutilmoqda | Ожидает ответа |
| `org.members.invitations.state.expired` | Muddati tugagan | Истекло |
| `org.members.invitations.state.accepted` | Qabul qilingan | Принято |
| `org.members.invitations.state.revoked` | Bekor qilingan | Отозвано |
| `org.members.errors.invite_not_pending` | Bu taklif endi javob kutmaydi: u qabul qilingan, muddati tugagan yoki bekor qilingan. | Это приглашение уже не ждёт ответа: оно принято, истекло или отозвано. |
| `org.members.errors.telegram_invalid` | O'quvchining @username yoki raqamli Telegram ID'sini kiriting. | Укажите @username или числовой Telegram ID ученика. |
| `org.members.notifications.invited` | Agar bunday o'quvchi Muhrla'da bo'lsa, taklif yuborildi. U quyidagi takliflar ro'yxatida paydo bo'ladi; o'quvchi botda rozi bo'lgach, u o'quvchilar orasida ko'rinadi. | Приглашение отправлено, если такой ученик есть в Muhrla. Оно появится в списке приглашений ниже; когда ученик согласится в боте, он появится среди учеников. |
| `org.profile.telegram.superseded` | Telegram uzildi: bu Telegram akkauntini boshqa foydalanuvchi tasdiqladi. O'z Telegramingizni bot orqali ulang. | Telegram отключён: этот аккаунт Telegram подтвердил другой пользователь. Подключите свой Telegram через бота. |

## Упражнение «выбор значения» (`meaning`, docs/06 §12.1) — на проверку носителю

### TWA (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `exercise.meaning.title` | Bu so'z nimani anglatadi? | Что значит это слово? |
| `settings.exercises.meaning` | Ma'noni tanlash | Выбор значения |
| `settings.exercises.meaning.hint` | So'z → to'rtta variantdan tarjima | Слово → перевод из четырёх вариантов |
| `training.update.title` | Ilovani yangilang | Обновите приложение |
| `training.update.text` | Bu topshiriq faqat yangi versiyada bor. Ilovani yopib, qayta oching — mashg'ulot shu joydan davom etadi. | Это задание есть только в новой версии. Закройте приложение и откройте его снова — занятие продолжится с этого места. |

## Курс без новых слов: «Сегодня» и экран завершения (15.11.2026) — на проверку носителю

Ученик с активным курсом, в котором для него не осталось новых слов (курс пуст или пройден), вместо пустого занятия получает ссылку в каталог курсов.

### TWA (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `today.course.empty` | Bu kursda hozircha so'z yo'q | В этом курсе пока нет слов |
| `today.new.course_done` | Bu kursda yangi so'z qolmadi | Новых слов в этом курсе не осталось |
| `today.course.choose_other` | Boshqa kursni tanlash | Выбрать другой курс |
| `finished.choose_course` | Kursni tanlash | Выбрать курс |

## Напоминания о перерыве в занятиях (16.11.2026) — на проверку носителю

Бот напоминает не больше одного раза в день: после 3 дней без занятий — «вы N дней не занимались», далее реже, после 60 дней — тишина. Ключи `reminders.review`, `reminders.streak_at_risk`, `reminders.open_button` без изменений.

### Бот (`lang/uz/reminders.php`)

| Ключ | uz | ru |
|---|---|---|
| `reminders.inactive` | Muhrla: :count kundan beri shug'ullanmadingiz. So'zlar takrorlanmasa unutiladi — qaytish uchun 5 daqiqa yetarli. | Вы :count день не занимались. Слова забываются без повторения — хватит 5 минут, чтобы вернуться.\|Вы :count дня не занимались. …\|Вы :count дней не занимались. … |
| `reminders.inactive_due` | Muhrla: :count kundan beri shug'ullanmadingiz. Takrorlash kerak bo'lgan so'zlar: :due. Qaytish uchun 5 daqiqa yetarli. | Вы :count день не занимались. Слов к повторению: :due. Хватит 5 минут, чтобы вернуться.\|Вы :count дня не занимались. …\|Вы :count дней не занимались. … |
| `reminders.never_started` | Siz Muhrla'da hali shug'ullanishni boshlamadingiz. Birinchi mashg'ulot atigi 5 daqiqa oladi. | Вы ещё не начали заниматься в Muhrla. Первое занятие займёт всего 5 минут. |
| `reminders.new_words` | Bugun Muhrla'da sizni yangi so'zlar kutmoqda. 5 daqiqa yetarli. | Сегодня вас ждут новые слова в Muhrla. Хватит 5 минут. |
| `reminders.choose_course` | Shug'ullanishni boshlash uchun Muhrla'da kursni tanlang. | Выберите курс в Muhrla, чтобы начать заниматься. |

`:count` — число дней без занятий, `:due` — число слов к повторению. В каждом тексте после пустой строки — прежний хвост «Vaqtni o'zgartirish yoki o'chirish: /settings». Проверить: «kundan beri shug'ullanmadingiz» (N дней не занимались), «takrorlanmasa unutiladi» (без повторения забываются), «Takrorlash kerak bo'lgan so'zlar» (слова к повторению).

## Язык в один тап и первый заход (16.11.2026) — на проверку носителю

Смена языка вынесена на «Сегодня», в «Профиль» и в первое интро; «основной курс» везде заменён на «мой курс», кнопки каталога — «Начать курс» / «Перейти на этот курс». Заголовок листа языка «Til · Язык» (он же подпись чипа, строки профиля и переключателя в интро) намеренно двуязычный и одинаковый в обоих языках: в словаре его нет (`LANGUAGE_TITLE` в `src/i18n/index.ts`), потому что человек, не читающий текущий язык, должен узнать его по слову «Til» или «Язык».

### TWA (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `intro.skip` | O'tkazib yuborish | Пропустить |
| `today.start.title` | Keling, boshlaymiz! | Начнём! |
| `today.start.text` | Kursni tanlang — har kuni yangi so'zlar o'rganasiz | Выберите курс — и каждый день будете учить новые слова |
| `today.course.none` | Kurs tanlanmagan | Курс не выбран |
| `catalog.start` | Kursni boshlash | Начать курс |
| `catalog.choose` | Shu kursga o'tish | Перейти на этот курс |
| `catalog.selected` | Kurs tanlandi | Курс выбран |
| `catalog.active` | Siz shu kursni o'rganyapsiz | Вы учите этот курс |
| `catalog.hint` | Har kuni yangi so'zlar — sizning kursingizdan | Каждый день новые слова — из вашего курса |
| `catalog.open_lessons` | Darslarni ochish | Открыть уроки |
| `settings.course` | Mening kursim | Мой курс |

## Пробный Pro и Pro за приглашения (16.11.2026) — на проверку носителю

Схема «вам и другу по 7 дней Pro» отменена. Теперь каждый новый ученик получает пробный Pro при регистрации, а пригласивший получает +7 дней Pro, когда засчитано 3 друга, и ещё +7, когда засчитано 6 (друг «засчитан», когда прошёл настройку в боте и оценил 10 карточек за один день). Тексты ниже заменяют строки `referrals.*` и `profile.referrals.hint` из прежних разделов (`referrals.hero`, `referrals.step2`, `referrals.step3`, `referrals.counts.rewarded`, `referrals.counts.capped` удалены). Числа (3, 6, 7, 10, 14) в строках подставляет сервер или они выводятся из ответа `GET /referrals`; в текстах «Сегодня», профиля и оплаты чисел нет намеренно. Проверить: «Pro oling» (получите Pro), «sinov Pro» (пробный Pro), «hisobga olindi / hisobga olinganlar» (засчитан / засчитаны), «Yana N ta do'st — va +7 kun Pro sizniki» (Ещё N друга — и +7 дней Pro ваши).

### TWA (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `profile.referrals.hint` | Do'stlarni taklif qiling — Pro oling | Приглашайте друзей — получайте Pro |
| `profile.plan.trial_until` | Sinov Pro {date} gacha | Пробный Pro до {date} |
| `billing.trial_until` | Sinov davri {date} gacha. | Пробный период до {date} |
| `lapsed.trial.title` | Sinov Pro tugadi | Пробный Pro закончился |
| `lapsed.trial.text` | Pro'ni rasmiylashtiring yoki do'stlarni taklif qilib, Pro'ni bepul oling. | Оформите Pro или пригласите друзей и получите Pro бесплатно. |
| `lapsed.trial.renew` | Pro'ni rasmiylashtirish | Оформить Pro |
| `lapsed.invite` | Do'stlarni taklif qilish | Пригласить друзей |
| `paywall.invite` | Yoki Pro'ni bepul oling — do'stlarni taklif qiling | Или получите Pro бесплатно — пригласите друзей |
| `today.trial.line` | Sizda sinov Pro — yana {count} kun | У вас пробный Pro — ещё {count} дн. |
| `today.trial.last` | Sinov Pro bugun tugaydi | Пробный Pro заканчивается сегодня |
| `today.invite.text` | Do'stlarni taklif qiling — Pro'ni bepul oling | Пригласите друзей — получите Pro бесплатно |
| `today.invite.more` | Bu qanday ishlaydi | Как это работает |
| `today.invite.dismiss` | Yopish | Скрыть |
| `referrals.title` | Do'stni taklif qilish | Пригласить друга |
| `referrals.hero` | Do'stlarni taklif qiling — Pro oling | Приглашайте друзей — получайте Pro |
| `referrals.link_label` | Sizning havolangiz | Ваша ссылка |
| `referrals.code_label` | Sizning kodingiz | Ваш код |
| `referrals.no_link` | Havola administrator bot nomini ko'rsatgach paydo bo'ladi. Hozircha do'stingizga kodni yuboring: u botda /start ref_{code} deb yozadi. | Ссылка появится, когда администратор укажет имя бота. Пока отправьте другу код: он вводит /start ref_{code} в боте. |
| `referrals.share` | Ulashish | Поделиться |
| `referrals.copy` | Havolani nusxalash | Скопировать ссылку |
| `referrals.share_text` | Muhrla'da ingliz tilini o'rganyapman. Havola orqali kiring — sinov davri uchun Pro'ni bepul olasiz | Учу английский в Muhrla. Заходи по ссылке — получишь Pro бесплатно на пробный период |
| `referrals.counts.invited` | Kelganlar | Пришли |
| `referrals.counts.activated` | Shug'ullanayotganlar | Занимаются |
| `referrals.counts.counted` | Hisobga olinganlar | Засчитаны |
| `referrals.list.title` | Taklif qilinganlar | Приглашённые |
| `referrals.list.empty` | Havolangiz orqali hali hech kim kelmadi. | Пока никто не пришёл по вашей ссылке. |
| `referrals.list.anonymous` | Do'st | Друг |
| `referrals.status.pending` | hali boshlamagan | ещё не начал |
| `referrals.status.activated` | shug'ullanmoqda | занимается |
| `referrals.status.rewarded` | hisobga olindi | засчитан |
| `referrals.progress.label` | Hisobga olingan do'stlar: {counted} / {total} | Засчитано друзей: {counted} из {total} |
| `referrals.milestone.caption` | {friends} → +{days} kun Pro | {friends} → +{days} дн. Pro |
| `referrals.milestone.done` | olindi | получено |
| `referrals.milestone.paying` | hisoblanmoqda | начисляется |
| `referrals.next.done` | Barcha mukofotlar olindi. Do'stlarni taklif qilayotganingiz uchun rahmat | Все награды получены. Спасибо, что зовёте друзей |
| `referrals.step1` | Do'stingizga havolani yuboring | Отправьте другу ссылку |
| `referrals.step2.day` | Do'stingiz botda sozlashni tugatadi va bir kunda {reviews} ta kartochkani baholaydi — havoladan o'tgandan keyin {window} kun ichida | Друг проходит настройку в боте и оценивает {reviews} карточек за один день — в течение {window} дн. после перехода по ссылке |
| `referrals.step2.days` | Do'stingiz botda sozlashni tugatadi va {days} kun shug'ullanadi (kuniga kamida {reviews} ta kartochka) — havoladan o'tgandan keyin {window} kun ichida | Друг проходит настройку в боте и занимается {days} дн. (от {reviews} карточек в день) в течение {window} дн. после перехода по ссылке |
| `referrals.step3.first` | Bepul Pro: {friends} — +{days} kun | Pro бесплатно: {friends} — +{days} дн. |
| `referrals.step3.more` | {friends} — yana +{days} kun | {friends} — ещё +{days} дн. |
| `referrals.friend_gets` | Do'st ro'yxatdan o'tganda sinov Pro oladi | Друг получает пробный Pro при регистрации |
| `referrals.friends` | {count} ta do'st \| {count} ta do'st | {count} друг \| {count} друга \| {count} друзей \| {count} друга |
| `referrals.for_friends` | {count} ta do'st uchun \| {count} ta do'st uchun | за {count} друга \| за {count} друга \| за {count} друзей \| за {count} друга |
| `referrals.next` | Yana {count} ta do'st — va +{days} kun Pro sizniki \| Yana {count} ta do'st — va +{days} kun Pro sizniki | Ещё {count} друг — и +{days} дн. Pro ваши \| Ещё {count} друга — и +{days} дн. Pro ваши \| Ещё {count} друзей — и +{days} дн. Pro ваши \| Ещё {count} друга — и +{days} дн. Pro ваши |

Плюральные ключи (`referrals.friends`, `referrals.for_friends`, `referrals.next`) показаны формами через «\|»: для uz формы совпадают (one = other).

## Бот: пробный Pro, /invite и /language (16.11.2026) — на проверку носителю

Пробный Pro новичку (7 дней), Pro за 3 и 6 засчитанных друзей, команда `/language`. Строки ниже **заменяют** прежние строки тех же ключей выше (черновики 2C.9 и «вам и другу»). Заголовок `/language` — «Tilni tanlang · Выберите язык» — двуязычный и одинаковый для обоих языков намеренно: собирается из `onboarding.settings.language_title` на uz и на ru (ниже строка uz). Проверить: «Pro'ni bepul oling», «hisobga olinadi» (засчитывается), «:count kun» без склонения числа, «ta do'stni» (винительный: пригласите N друзей).

### Бот (`lang/uz/referrals.php`, `billing.php`, `onboarding.php`, `commands.php`, `bot.php`)

| Ключ | uz | ru |
|---|---|---|
| `referrals.invite.text` | Do'stlaringizni Muhrla'ga taklif qiling — Pro'ni bepul oling.\n\n:rule\n\n:progress\n\nSizning havolangiz:\n:link | Пригласите друзей в Muhrla — получите Pro бесплатно.\n\n:rule\n\n:progress\n\nВаша ссылка:\n:link |
| `referrals.invite.rule` | Do'st sozlashdan o'tib, bir kunda :cards baholagach hisobga olinadi.\n:milestones ta hisobga olingan do'st uchun har safar +:reward Pro olasiz. | Друг засчитывается, когда пройдёт настройку и оценит :cards за день.\nЗа :milestones засчитанных друзей вы получите по +:reward Pro. |
| `referrals.invite.cards` | :count ta kartochkani | 10 карточек (:count карточку \| :count карточки \| :count карточек) |
| `referrals.invite.and` | va | и (между вехами: «3 va 6») |
| `referrals.invite.stats` | Havolangiz orqali kelganlar: :invited | Пришли по вашей ссылке: :invited |
| `referrals.invite.next` | Hisobga olingan do'stlar: :counted / :target — +:days Pro'gacha yana :remaining ta do'st qoldi. | Засчитано друзей: :counted из :target — до +:days Pro осталось :remaining. |
| `referrals.invite.owed` | Hisobga olingan do'stlar: :counted — +:days Pro mukofoti rasmiylashtirilmoqda. | Засчитано друзей: :counted — награда +:days Pro уже оформляется. |
| `referrals.invite.done` | Hisobga olingan do'stlar: :counted. Takliflar uchun barcha mukofotlar olindi — rahmat! | Засчитано друзей: :counted. Все награды за приглашения получены — спасибо! |
| `referrals.invite.share_text` | Muhrla'da ingliz tilini o'rganyapman — qo'shiling, birinchi :trial Pro bepul! | Учу английский в Muhrla — присоединяйся, первые :trial Pro бесплатно! |
| `referrals.invite.share_text_plain` | Muhrla'da ingliz tilini o'rganyapman — qo'shiling! | Учу английский в Muhrla — присоединяйся! |
| `referrals.days` | :count kun | 7 дней (:count день \| :count дня \| :count дней) |
| `referrals.friends_gen` | :count ta do'stni | 3 друзей (:count друга \| :count друзей \| :count друзей) |
| `referrals.hint` | Do'stlaringizni taklif qiling — Pro'ni bepul oling: /invite | Пригласите друзей — получите Pro бесплатно: /invite |
| `referrals.milestone.reached` | 🎉 :count ta do'stingiz o'rganishni boshladi — sizga +:days Pro (:date gacha). | 🎉 :count ваших друга/друзей начали заниматься — вам +:days Pro (до :date). |
| `referrals.milestone.next` | Keyingi mukofotgacha yana :count ta do'st qoldi. | До следующей награды: ещё :count друга/друзей. |
| `billing.trial.welcome` | 🎁 Sizga :days Pro bepul ochildi — :date gacha.\n\nPro nima beradi:\n:benefits\n\n:friends taklif qiling — yana :reward Pro olasiz: /invite | 🎁 Вам открыт Pro на :days — бесплатно, до :date.\n\nЧто даёт Pro:\n:benefits\n\nПригласите :friends — получите ещё :reward Pro: /invite (текст обновлён 25.11.2026, см. раздел «Кнопки бота») |
| `billing.trial.welcome_plain` | 🎁 Sizga :days Pro bepul ochildi — :date gacha.\n\nPro nima beradi:\n:benefits | 🎁 Вам открыт Pro на :days — бесплатно, до :date.\n\nЧто даёт Pro:\n:benefits |
| `billing.renewal.hint_trial` | Pro'ni yo'qotmaslik uchun obunani rasmiylashtiring (/pro) yoki do'stlaringizni taklif qiling (/invite). | Чтобы не потерять Pro: оформите подписку (/pro) или пригласите друзей (/invite). |
| `onboarding.settings.language_title` | Tilni tanlang | Выберите язык |
| `commands.private.language` | Til | Язык / Til |
| `commands.private.invite` | Do'stlarni taklif qilish | Пригласить друзей |
| `onboarding.done.text` | Tayyor! Kursingiz: :course. Tugmani bosing — birinchi mashg'ulot bir necha daqiqa oladi.\n\nDo'stlaringizni taklif qiling — Pro'ni bepul oling: /invite | Готово! Ваш курс: :course. Нажмите кнопку — первое занятие займёт пару минут.\n\nПригласите друзей — получите Pro бесплатно: /invite |
| `onboarding.done.text_plain` | Tayyor! Tugmani bosing — birinchi mashg'ulot bir necha daqiqa oladi.\n\nDo'stlaringizni taklif qiling — Pro'ni bepul oling: /invite | Готово! Нажмите кнопку — первое занятие займёт пару минут.\n\nПригласите друзей — получите Pro бесплатно: /invite |
| `onboarding.menu.text` | Keyingi qadam?\n/today — bugungi mashg'ulot\n/settings — sozlamalar\n/language — til\n/invite — do'stlarni taklif qilish va Pro olish\n/promo KOD — Pro uchun promokod\n/help — yordam | Что дальше?\n/today — занятие на сегодня\n/settings — настройки\n/language — язык\n/invite — пригласить друзей и получить Pro\n/promo КОД — промокод на Pro\n/help — справка |
| `bot.help.private` | (целиком, две строки заменены) • /settings — maqsad, daraja, vaqt mintaqasi, eslatmalar<br>• /language — tilni o'zgartirish<br>• Do'stlaringizni taklif qiling — Pro'ni bepul oling: /invite | • /settings — цель, уровень, часовой пояс, напоминания<br>• /language — сменить язык / Tilni o'zgartirish<br>• Пригласите друзей — получите Pro бесплатно: /invite |

## Рейтинг месяца в Mini App (16.11.2026) — на проверку носителю

Вкладка «Рейтинг» получила переключатель «Лига | Месяц | Друзья»; экран месяца — призы, моё место, топ, прошлый месяц; на экране итога занятия — «+N ball» и строка месяца. Склонения в ru — по числу; в uz после числительных ничего не меняется. Заголовок месяца («2026-yil noyabr») собирается кодом, не строкой словаря.

### TWA (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `month.tab` | Oy | Месяц |
| `month.days_left` | Oy tugashiga {count} kun qoldi | До конца месяца — {count} дн. |
| `month.last_day` | Bugun oyning oxirgi kuni | Сегодня последний день месяца |
| `month.closing` | Oy yakunlari hisoblanmoqda | Итоги месяца подводятся |
| `month.disabled` | Oylik reyting tez orada paydo bo'ladi | Рейтинг месяца скоро появится |
| `month.prizes` | Sovrinlar | Призы |
| `month.prize_place` | {place}-o'rin — {title} | {place} место — {title} |
| `month.prizes_note` | Sovrinlar natijalar tekshirilgandan keyin topshiriladi | Призы вручаются после проверки результатов |
| `month.points.one/other` | {count} ball | {count} балл |
| `month.my_place` | Siz {rank}-o'rindasiz · {points} | Вы на {rank} месте · {points} |
| `month.my_noplace` | Hozircha o'rin yo'q · {points} | Пока без места · {points} |
| `month.start_prompt` | Mashg'ulotni boshlang — oylik reytingga kirasiz | Начните заниматься — и попадёте в рейтинг месяца |
| `month.opted_out` | Siz reytinglarda qatnashmayapsiz. Sozlamalarda yoqish mumkin | Вы не участвуете в рейтингах. Включить можно в настройках |
| `month.not_counted_blocked` | Akkauntingiz reytingda qatnashmaydi, qo'llab-quvvatlash xizmatiga yozing | Ваш аккаунт не участвует в рейтинге, напишите в поддержку |
| `month.missing_days` | Sovrin uchun shu oyda yana {count} kun shug'ullanish kerak | Для приза нужно заниматься ещё {count} дн. в этом месяце |
| `month.missing_account` | Sovrin uchun akkaunt kamida {count} kunlik bo'lishi kerak | Для приза аккаунту должно быть не меньше {count} дн. |
| `month.eligible` | Siz sovrinlar o'yinida qatnashyapsiz | Вы участвуете в розыгрыше призов |
| `month.top` | Oy topi | Топ месяца |
| `month.empty` | Bu oyda hozircha hech kim ball to'plamagan | Пока никто не набрал баллов в этом месяце |
| `month.rules_title` | Ballar qanday hisoblanadi | Как начисляются баллы |
| `month.rules_points` | Ballar kartochkalarni takrorlash, to'g'ri javoblar, yangi so'zlar va bajarilgan kunlik maqsad uchun beriladi — haftalik ligadagi kabi. Oylik reytingga kuniga ko'pi bilan {cap} ball hisoblanadi. | Баллы дают за повторение карточек, верные ответы, новые слова и выполненную цель дня — те же, что в недельной лиге. В рейтинг месяца идёт не больше {cap} баллов в день. |
| `month.rules_prize` | Sovrinni 1-dan {places}-o'ringacha egallaganlar oladi, agar oy davomida kamida {days} kun shug'ullangan bo'lsangiz va akkauntingiz kamida {account} kunlik bo'lsa. | Призы получают места с 1 по {places}, если за месяц вы занимались не меньше {days} дн., а аккаунту не меньше {account} дн. |
| `month.last_winners` | G'oliblar: {month} | Победители: {month} |
| `month.last_pending` | Oy yakunlari ({month}) tekshirilmoqda | Итоги месяца ({month}) проверяются |
| `month.last_me` | Sizning o'rningiz: {rank} | Ваше место: {rank} |
| `finished.points_earned.one/other` | +{count} ball | +{count} балл |
| `finished.month_line` | Oylik reytingda: {rank}-o'rin · {points} | В рейтинге месяца: {rank} место · {points} |

### Бот, ЛС победителям месячного рейтинга (`lang/uz/leagues.php`)

| Ключ | uz | ru |
|---|---|---|
| `leagues.month.label` | :year-yil :name | :name :year (ноябрь 2026) |
| `leagues.month.names.1` | yanvar | январь |
| `leagues.month.names.2` | fevral | февраль |
| `leagues.month.names.3` | mart | март |
| `leagues.month.names.4` | aprel | апрель |
| `leagues.month.names.5` | may | май |
| `leagues.month.names.6` | iyun | июнь |
| `leagues.month.names.7` | iyul | июль |
| `leagues.month.names.8` | avgust | август |
| `leagues.month.names.9` | sentyabr | сентябрь |
| `leagues.month.names.10` | oktyabr | октябрь |
| `leagues.month.names.11` | noyabr | ноябрь |
| `leagues.month.names.12` | dekabr | декабрь |
| `leagues.month.points` | :count ball | :count балл / балла / баллов |
| `leagues.month.won` | 🏆 Tabriklaymiz! Siz :month reytingida :place-o'rinni egalladingiz — :points. Sovg'angiz: :prize. Uni topshirish uchun Telegram orqali siz bilan bog'lanamiz. | 🏆 Поздравляем! Вы заняли :place-е место в рейтинге за :month — :points. Ваш приз: :prize. Мы свяжемся с вами в Telegram, чтобы вручить его. |
| `leagues.month.won_plain` | 🏆 Tabriklaymiz! Siz :month reytingida :place-o'rinni egalladingiz — :points. | 🏆 Поздравляем! Вы заняли :place-е место в рейтинге за :month — :points. (без приза) |

## /invite: правило на несколько дней и текст без наград (16.11.2026) — на проверку носителю

### Бот (`lang/uz/referrals.php`)

| Ключ | uz | ru |
|---|---|---|
| `referrals.invite.rule_days` | Do'st sozlashdan o'tib, :days kun davomida kuniga kamida :cards baholagach hisobga olinadi.\n:milestones ta hisobga olingan do'st uchun har safar +:reward Pro olasiz. | Друг засчитывается, когда пройдёт настройку и будет заниматься :days дн., оценивая не менее :cards в день.\nЗа :milestones засчитанных друзей вы получите по +:reward Pro. (когда `referrals.activation.days` > 1) |
| `referrals.invite.cards_min` | :count ta kartochkani | :count карточки \| :count карточек (родительный: «не менее 10 карточек») |
| `referrals.invite.text_plain` | Do'stlaringizni Muhrla'ga taklif qiling.\n\nHozircha takliflar uchun mukofot berilmaydi.\n\nSizning havolangiz:\n:link | Пригласите друзей в Muhrla.\n\nСейчас награды за приглашения не выдаются.\n\nВаша ссылка:\n:link (когда вехи наград не заданы) |

## Без выбора часового пояса и цели (16.11.2026) — на проверку носителю

Решение владельца: часового пояса в онбординге, в `/settings` и в Mini App больше нет (у всех Ташкент), а при входе остаётся только «общий английский» (шаг цели пропускается). Новых узбекских текстов нет; изменился один заголовок, остальное — удалено. Строки выше в разделах про онбординг, `/settings` и настройки Mini App, которых нет в списке ниже, остаются как есть; удалённые (ключи `onboarding.steps.timezone`, `onboarding.options.timezone.*`, `onboarding.settings.buttons.timezone`, `onboarding.settings.timezone_too_soon`, `onboarding.settings.timezone_undo`, `settings.timezone`, `settings.timezone.undo`, `settings.timezone.locked`) смотреть не нужно.

| Ключ | uz | ru |
|---|---|---|
| `settings.group.region` | Til | Язык (заголовок блока в «Настройках» Mini App; раньше «Til va hudud» / «Язык и регион»; теперь в блоке только выбор языка) |

## Живой экран занятия и итога (17.11.2026) — на проверку носителю

Mini App, `resources/twa/src/i18n/uz.ts`: серия верных ответов, звуки, заголовки итога по результату, новое достижение, карточка «новые слова закончились» (раньше после занятия сам открывался экран оплаты).

| Ключ | uz | ru |
|---|---|---|
| `training.combo_label` | Ketma-ket to'g'ri javoblar: {count} | Верных ответов подряд: {count} (подпись для чтения с экрана к значку «🔥 ×N») |
| `finished.title_good` | Yaxshi ish! | Хорошая работа! (заголовок итога при 60–79% верных) |
| `finished.title_keep` | Shunday davom eting! | Так держать! (40–59% верных) |
| `finished.title_effort` | Asosiysi — mashq qildingiz | Главное — вы позанимались (меньше 40% верных) |
| `finished.best_combo` | Eng uzun ketma-ketlik: {count} | Лучшая серия: {count} (число верных ответов подряд за занятие) |
| `finished.new_achievement` | Yangi yutuq: {title} | Новое достижение: {title} (карточка со ссылкой на экран достижений) |
| `finished.quota.title` | Bugun yangi so'zlar tugadi. Ertaga yangilari bo'ladi | На сегодня новые слова закончились. Завтра будут новые (тарифа Free) |
| `finished.quota.pro` | Pro nima beradi | Что даёт Pro (кнопка открывает окно о Pro) |
| `finished.quota.invite` | Do'stlarni taklif qiling — Pro bepul | Пригласить друзей — Pro бесплатно |
| `settings.sounds` | Tovushlar | Звуки (переключатель в «Настройках», раздел обучения) |
| `settings.autospeak` | So'zlarni avtomatik o'qish | Автоозвучка слов (переключатель в «Настройках», раздел обучения; слово произносится само при показе) |

## Раунды, игры на виду (17.11.2026) — на проверку носителю

Mini App, `resources/twa/src/i18n/uz.ts`: ежедневное занятие стало коротким раундом (экран итога с кнопкой «Ещё раунд», строкой роста слов), на «Сегодня» появилась карточка игр, переписан лист «Bu qanday ishlaydi» и подсказка под кнопкой занятия. Прежние «Dars bo'yicha mashqlar» / «Kurs bo'yicha mashqlar» заменены одной подписью.

| Ключ | uz | ru |
|---|---|---|
| `intro.step1.title` | Mashg'ulot — qisqa raund | Занятие — короткий раунд |
| `intro.step1.text` | Raund bir necha daqiqa davom etadi: ozgina takrorlash va bir nechta yangi so'z. Tugatdingizmi — to'xtashingiz mumkin. | Раунд занимает несколько минут: немного повторения и несколько новых слов. Закончили — можно остановиться. |
| `intro.step3.title` | Topshiriqlar birinchi kundan xilma-xil | Задания разные с первого дня |
| `intro.step3.text` | Avval so'z bilan tanishasiz, keyin tarjimani tanlaysiz, so'ng so'zni o'zingiz eslaysiz, yozasiz va gapga qo'yasiz — shunda so'z uzoq vaqt esda qoladi. | Сначала вы знакомитесь со словом, потом выбираете перевод, а позже вспоминаете слово сами, пишете и вставляете в предложение — так оно остаётся надолго. |
| `intro.step4.title` | Yana xohlasangiz — yana bir raund o'ynang | Хочется ещё — сыграйте ещё раунд |
| `intro.step4.text` | Raunddan keyin keyingisini o'ynashingiz yoki so'zlarni o'yinlarda mustahkamlashingiz mumkin. Kuniga 10 daqiqa yetarli. | После раунда можно сыграть следующий или закрепить слова в играх. Хватит и 10 минут в день. |
| `today.session.hint` | Bir necha daqiqalik qisqa raund: takrorlash va kursingizdagi yangi so'zlar | Короткий раунд на несколько минут: повторение и новые слова из вашего курса (подпись под кнопкой «Начать занятие») |
| `training.daily_header` | Raund | Раунд (шапка экрана ежедневного занятия; раньше «Mashg'ulot» / «Занятие») |
| `finished.reason.sprint_complete` | Raund tugadi | Раунд пройден (под заголовком итога) |
| `finished.next_round` | Yana bir raund | Ещё раунд (главная кнопка итога: начать следующий раунд) |
| `finished.stages.graduated` | Yangi so'zlar: {count} | Новых слов: {count} (слова, впервые введённые в раунде) |
| `finished.stages.promoted` | Yuksaldi: {count} | Поднялись: {count} (слова, перешедшие на ступень выше) |
| `finished.stages.mastered` | O'rganildi: {count} | Выучено: {count} (слова, ставшие выученными) |
| `finished.practice` | O'ynab mustahkamlash | Поиграть: закрепить слова (кнопка на итоге → игры со словами) |
| `today.games.title` | So'z o'yinlari | Игры со словами (карточка на «Сегодня») |
| `today.games.play` | O'ynash | Играть (кнопка карточки) |

## Напоминания о Pro (17.11.2026) — на проверку носителю

Mini App, `resources/twa/src/i18n/uz.ts`: совет о Pro и карточка конца пробного на экране итога раунда, строка о заморозке серии на «Сегодня». Тон спокойный, без давления; «Zaxira kun» — как уже в `benefits.freezes` и `today.streak.freeze_teaser`.

| Ключ | uz | ru |
|---|---|---|
| `protip.title` | Pro haqida maslahat | Совет о Pro (заголовок карточки на итоге раунда) |
| `protip.more` | Pro haqida batafsil | Подробнее о Pro (кнопка открывает окно о Pro) |
| `protip.invite` | Do'stlar orqali Pro olish | Получить Pro за друзей (кнопка ведёт к приглашениям) |
| `protip.item.new_words` | Pro'da yangi so'zlar kunlik limitsiz | В Pro новые слова без дневного лимита |
| `protip.item.freezes` | Pro'da o'tkazib yuborilgan kun ketma-ketlikni uzmaydi — zaxira kunlar bor | В Pro пропущенный день не обрывает серию — есть заморозки |
| `protip.item.exercises` | Pro'da so'zni yozish mashqlari bor | В Pro есть упражнения на написание слова |
| `protip.item.practice_both` | Pro'da mustahkamlash mashqlari va bellashuvlar cheklovsiz | В Pro практика и баттлы без дневного лимита (только если баттлы включены) |
| `protip.item.practice_solo` | Pro'da mustahkamlash mashqlari cheklovsiz | В Pro практика без дневного лимита |
| `protip.item.game` | Pro'da Karvon kunlik limitsiz | В Pro караван без дневного лимита (только если игра открыта) |
| `finished.trial_ending.days` | Sinov Pro {count} kundan keyin tugaydi. | Пробный Pro закончится через {count} дн. |
| `finished.trial_ending.last` | Sinov Pro bugun tugaydi. | Пробный Pro заканчивается сегодня. |
| `finished.trial_ending.keep` | Pro'ni saqlab qolish uchun obunani rasmiylashtiring yoki do'stlaringizni taklif qiling. | Чтобы сохранить Pro, оформите подписку или пригласите друзей. (оплата открыта) |
| `finished.trial_ending.keep_invite` | Pro'ni saqlab qolish uchun do'stlaringizni taklif qiling. | Чтобы сохранить Pro, пригласите друзей. (оплата ещё не открыта) |
| `today.streak.freeze_line` | Pro'da zaxira kun ketma-ketlikni saqlab qolgan bo'lardi | В Pro заморозка сохранила бы серию (строка под карточкой серии, когда серия оборвалась) |

## Готовность к уровню и тест недели (17.11.2026) — на проверку носителю

Mini App, `resources/twa/src/i18n/uz.ts`. Тексты не обещают результат экзамена: это доля освоенного словаря курса. «O'zlashtirildi» — освоено (в отличие от «o'rganildi» в `finished.stages.mastered`: там «выучено»), «Hafta testi» — тест недели. Прошу проверить падежи, порядок слов в «{total} tadan {correct} ta» и выбор «mashq» для тренировочной попытки.

| Ключ | uz | ru |
|---|---|---|
| `readiness.title` | Darajaga tayyorlik | Готовность к уровню |
| `readiness.percent_level` | {level} darajasi so'zlarining {percent}% o'zlashtirildi | Освоено {percent}% слов уровня {level} |
| `readiness.percent_course` | Kurs so'zlarining {percent}% o'zlashtirildi | Освоено {percent}% слов курса (когда у курса нет подписи уровня) |
| `readiness.progress_label` | So'zlarning {percent}% o'zlashtirildi: {learned} ta o'zlashtirildi, {in_progress} ta o'rganilmoqda, {not_started} ta hali oldinda | Подпись полосы для экранных дикторов |
| `readiness.learned` / `.in_progress` / `.not_started` | o'zlashtirildi / o'rganilmoqda / hali oldinda | освоено / в работе / ещё впереди |
| `readiness.mastered` | shundan mustahkam: {count} ta | из них надёжно: {count} |
| `readiness.explain` | So'z {count} kunlik tanaffusdan keyin ishonch bilan eslansa, o'zlashtirilgan hisoblanadi. Bu lug'at bahosi, imtihon natijasi emas. | Слово считается освоенным, когда вы уверенно вспоминаете его с перерывом в {count} дней. Это оценка словаря, а не результат экзамена. |
| `readiness.modules` / `readiness.module` | Modullar bo'yicha / {number}-modul | По модулям / Модуль N |
| `readiness.quiz.title` | Hafta testi | Тест недели |
| `readiness.quiz.result` / `.line` | {total} tadan {correct} ta / Hafta testi: {total} tadan {correct} ta | «8 из 12» / «Тест недели: 8 из 12» |
| `readiness.quiz.take` | Hafta testini topshirish | Пройти тест недели |
| `readiness.quiz.again` | Yana topshirish (mashq, hisobga olinmaydi) | Пройти ещё раз (тренировочно, не в зачёт) |
| `readiness.quiz.practice_hint` | Bu haftaning hisobga olinadigan testi topshirilgan. Yana bir urinish — mashq: u hafta hisobiga o'tmaydi va grafikka tushmaydi. | Зачётный тест недели уже пройден; повтор тренировочный: не идёт в зачёт недели и в график |
| `readiness.quiz.hint` | Kurs so'zlaridan {count} ta savol, taxminan {minutes} daqiqa. Haftada bitta hisobga olinadigan test. Savollarning yarmidan kamiga javob berilsa, urinish hisobga olinmaydi. | N вопросов по словам курса, около M мин. Один зачётный тест в неделю. Если ответить меньше чем на половину вопросов, попытка не идёт в зачёт. |
| `readiness.quiz.best` | Eng yaxshi natija: {percent}% | Лучший результат |
| `readiness.quiz.chart_title` / `.chart_empty` | Haftalar bo'yicha / Hozircha natijalar yo'q | По неделям / Пока нет результатов |
| `readiness.quiz.bar` / `.bar_empty` | {week} dan boshlanadigan hafta: {total} tadan {correct} ta / ...: test bo'lmagan | Подпись столбика графика (для экранных дикторов) |
| `readiness.quiz.disabled`, `readiness.unavailable`, `error.code.level_quiz_disabled`, `error.code.readiness_disabled` | Hafta testi hozir mavjud emas. / Darajaga tayyorlik hozir mavjud emas. | Функция выключена |
| `readiness.not_enough_words` | Kursda hafta testi uchun so'z hozircha kam. | В курсе пока мало слов для теста недели. |
| `readiness.not_enough_distractors` | Hafta testi uchun kursda javob variantlariga so'z yetmaydi. | Для теста недели не хватает слов для вариантов ответа. |
| `readiness.open` | Tayyorlik haqida batafsil | Подробнее о готовности |
| `exam.quiz_header` / `exam.quiz_closed_title` | Hafta testi / Vaqt tugadi | Тест недели / Время вышло |
| `result.quiz_title` | Hafta testi natijalari | Итоги теста недели |
| `result.quiz_score` | {total} tadan {correct} ta | N из M |
| `result.quiz_percent` | Test savollarining {percent}% | {percent}% слов теста |
| `result.quiz_scored` | {week} dan boshlanadigan haftaning hisobga olinadigan testi | Зачётный тест недели с {week} |
| `result.quiz_practice` | Mashq urinishi — hafta hisobiga o'tmaydi | Тренировочная попытка — не идёт в зачёт недели |
| `result.quiz_unanswered` | Javobsiz: {count} | Без ответа |
| `result.to_readiness` | Tayyorlikka | К готовности |
| `profile.readiness` / `profile.readiness.hint` | Darajaga tayyorlik / O'zlashtirilgan so'zlar ulushi va hafta testi | Готовность к уровню / Доля освоенных слов и тест недели |
| `course.readiness` | Tayyorlik va hafta testi | Готовность и тест недели |
| `practice.mode.pairs_timed.title` / `.example` | Vaqtga juftlar / 60 soniya — iloji boricha ko'proq juft toping | Пары на время / 60 секунд — собери как можно больше пар (хаб практики, карточка режима) |
| `practice.timed.record_line` | Rekord: {score} | Рекорд: N (личный рекорд на карточке) |
| `practice.timed.ready_title` / `.ready_text` / `.go` / `.starting` | Tayyormisiz? / {seconds} soniya — iloji boricha ko'proq juft toping. Har bir xato 2 soniya oladi. / Start / Boshlanmoqda… | Готов? / 60 секунд — собери как можно больше пар. Каждая ошибка отнимает 2 секунды. / Старт / Запускаем… |
| `practice.timed.seconds_left` / `.score` / `.penalty` / `.time_up` | {seconds} soniya qoldi / Juftlar: {score} / −{seconds} soniya / Vaqt tugadi… | Осталось N с (для экранных дикторов) / Пар: N / −2 с (вспышка штрафа; на узбекском «soniya» целиком) / Время вышло… |
| `practice.timed.summary_score` / `.summary_new_record` / `.summary_best` / `.summary_completed` | Hisob: {score} / Yangi rekord! / Rekord: {score} / Barcha raundlar tugadi! | Счёт: N / Новый рекорд! / Рекорд: M / Все раунды пройдены! |
| `practice.timed.again` / `.to_games` | Yana bir marta / O'yinlarga | Ещё раз / К играм |
| `practice.summary.reason.time_over` | Vaqt tugadi. | Время вышло. |
| `error.code.practice_not_started` / `.practice_time_over` / `.practice_not_timed` | O'yin hali boshlanmagan. «Start» tugmasini bosing. / Vaqt tugadi. Natijani ko'ramiz. / Bu vaqtga o'yin emas. | Игра ещё не началась. / Время вышло, смотрим результат. / Это не игра на время. |
| `today.hard_round.title` / `.subtitle` / `.start` / `.continue` | Qiyin so'zlar raundi / {count} ta qiyin so'z tahlilni kutmoqda / Tahlil qilish / Davom ettirish | Раунд трудных слов / N трудных слов ждут разбора / Разобрать / Продолжить (карточка на «Сегодня») |
| `training.hard_round.chip` / `.progress` | Qiyin so'zlar raundi / {total} tadan {done} tasi yengildi | Раунд трудных слов / Побеждено X из N (шапка раунда) |
| `finished.hard_round.title` / `.title_none` | {total} ta qiyin so'zdan {won} tasini yengdingiz / Qiyin so'zlar raundi tugadi | Вы победили X из N трудных слов / Раунд трудных слов пройден (при 0) |
| `finished.hard_round.all` / `.later` | Barcha qiyin so'zlar yengildi. Shunday davom eting! / Bu so'zlar yana qaytadi — shunday rejalashtirilgan | Все трудные слова побеждены. Так держать! / Эти слова ещё вернутся — так и задумано |
| `finished.hard_round.offer` | {count} ta qiyin so'zni tahlil qilish | Разобрать N трудных слов (строка на финале обычного раунда) |
| `error.code.hard_round_unavailable` / `error.hard_round.disabled` | Qiyin so'zlar raundi hozir mavjud emas. | Раунд сейчас недоступен |
| `error.hard_round.not_enough` / `.played_today` / `.no_objective_exercise` | Qiyin so'zlar hozircha kam — ko'paysa, raund ochiladi. / Qiyin so'zlar raundi bugun allaqachon o'tilgan. Keyingisi — ertaga. / Bu so'zlar uchun hozircha mos topshiriqlar yo'q. | Трудных слов пока мало / Раунд на сегодня уже пройден, следующий завтра / Для этих слов нет подходящих заданий |

Те же ключи отдельными строками (выше они записаны составными; проверка полноты ищет полный ключ):

| Ключ | uz | ru |
|---|---|---|
| `today.game.map` | Karvon xaritasi: shaharlarni so'zlar bilan bosib o'ting | Карта каравана: проходи города словами (подпись карточки «Сегодня») |
| `today.hard_round.subtitle.one` | {count} ta qiyin so'z tahlilni kutmoqda | {count} трудное слово ждёт разбора (ru: one / few / many / other; uz: one = other) |
| `today.hard_round.subtitle.other` | {count} ta qiyin so'z tahlilni kutmoqda | {count} трудных слова ждут разбора |
| `today.hard_round.start` | Tahlil qilish | Разобрать |
| `today.hard_round.continue` | Davom ettirish | Продолжить |
| `training.hard_round.progress` | {total} tadan {done} tasi yengildi | Побеждено {done} из {total} (шапка раунда) |
| `readiness.in_progress` | o'rganilmoqda | в работе |
| `readiness.not_started` | hali oldinda | ещё впереди |
| `readiness.module` | {number}-modul | Модуль {number} |
| `readiness.quiz.line` | Hafta testi: {total} tadan {correct} ta | Тест недели: {correct} из {total} |
| `readiness.quiz.chart_empty` | Hozircha natijalar yo'q | Пока нет результатов |
| `readiness.quiz.bar_empty` | {week} dan boshlanadigan hafta: test bo'lmagan | Неделя с {week}: теста не было (подпись столбика для экранных дикторов) |
| `readiness.unavailable` | Darajaga tayyorlik hozir mavjud emas. | Готовность к уровню сейчас недоступна. |
| `exam.quiz_closed_title` | Vaqt tugadi | Время вышло |
| `profile.readiness.hint` | O'zlashtirilgan so'zlar ulushi va hafta testi | Доля освоенных слов и тест недели |
| `profile.learning` | O'qish natijalarim | Мои результаты |
| `profile.account` | Hisobim | Мой аккаунт |
| `error.code.level_quiz_disabled` | Hafta testi hozir mavjud emas. | Тест недели сейчас недоступен. |
| `error.code.readiness_disabled` | Darajaga tayyorlik hozir mavjud emas. | Готовность к уровню сейчас недоступна. |
| `finished.hard_round.title_none` | Qiyin so'zlar raundi tugadi | Раунд трудных слов пройден (при 0 побеждённых) |
| `finished.hard_round.later` | Bu so'zlar yana qaytadi — shunday rejalashtirilgan | Эти слова ещё вернутся — так и задумано |
| `practice.mode.pairs_timed.example` | 60 soniya — iloji boricha ko'proq juft toping | 60 секунд — собери как можно больше пар (карточка в хабе практики) |
| `practice.timed.ready_text` | {seconds} soniya — iloji boricha ko'proq juft toping. Har bir xato 2 soniya oladi. | {seconds} секунд — собери как можно больше пар. Каждая ошибка отнимает 2 секунды. |
| `practice.timed.go` | Start | Старт |
| `practice.timed.starting` | Boshlanmoqda… | Запускаем… |
| `practice.timed.score` | Juftlar: {score} | Пар: {score} |
| `practice.timed.penalty` | −{seconds} soniya | −{seconds} с (вспышка штрафа) |
| `practice.timed.time_up` | Vaqt tugadi… | Время вышло… |
| `practice.timed.summary_new_record` | Yangi rekord! | Новый рекорд! |
| `practice.timed.summary_best` | Rekord: {score} | Рекорд: {score} |
| `practice.timed.summary_completed` | Barcha raundlar tugadi! | Все раунды пройдены! |
| `practice.timed.to_games` | O'yinlarga | К играм |
| `error.hard_round.disabled` | Qiyin so'zlar raundi hozir mavjud emas. | Раунд трудных слов сейчас недоступен. |
| `error.hard_round.played_today` | Qiyin so'zlar raundi bugun allaqachon o'tilgan. Keyingisi — ertaga. | Раунд трудных слов на сегодня уже пройден. Следующий — завтра. |
| `error.hard_round.no_objective_exercise` | Bu so'zlar uchun hozircha mos topshiriqlar yo'q. | Для этих слов пока нет подходящих заданий. |
| `error.code.practice_time_over` | Vaqt tugadi. Natijani ko'ramiz. | Время вышло. Смотрим результат. |
| `error.code.practice_not_timed` | Bu vaqtga o'yin emas. | Это не игра на время. |

### Напоминание-вопрос (`lang/uz/reminders.php`, блок `quiz`; решение владельца 17.11.2026, docs/12 §7.5) — на проверку носителю

Текст без разметки: вводная строка, вопрос про слово (кнопки с вариантами — сами слова, не ключи), подвал и ответ после выбора.

| Ключ | uz | ru |
|---|---|---|
| `reminders.quiz.lead.review` | Muhrla'da :count ta so'zni takrorlash vaqti keldi. Birinchisidan shu yerning o'zida boshlaymiz. | Пора повторить :count слово. Начнём с одного прямо здесь.\|Пора повторить :count слова. Начнём с одного прямо здесь.\|Пора повторить :count слов. Начнём с одного прямо здесь. |
| `reminders.quiz.lead.streak_at_risk` | Ketma-ket :count kun shug'ullandingiz. Natijani saqlash uchun bugungi maqsadni bajaring. Mashq: | Серия — :count день. Выполните цель дня, чтобы не прервать её. Разминка:\|Серия — :count дня. Выполните цель дня, чтобы не прервать её. Разминка:\|Серия — :count дней. Выполните цель дня, чтобы не прервать её. Разминка: |
| `reminders.quiz.lead.inactive` | Muhrla: :count kundan beri shug'ullanmadingiz. Bitta so'zni tekshirib ko'ramiz: | Вы :count день не занимались. Проверим одно слово:\|Вы :count дня не занимались. Проверим одно слово:\|Вы :count дней не занимались. Проверим одно слово: |
| `reminders.quiz.lead.new_words` | Yangi so'zlardan oldin mashq: | Разминка перед новыми словами: |
| `reminders.quiz.question.meaning` | «:word» nima degani? | Что значит «:word»? |
| `reminders.quiz.question.reverse` | «:translation» inglizchada qanday? | Как по-английски «:translation»? |
| `reminders.quiz.footer` | Vaqtni o'zgartirish yoki o'chirish: /settings | Изменить время или отключить: /settings |
| `reminders.quiz.correct` | ✅ To'g'ri! :word — :answer. | ✅ Верно! :word — :answer. |
| `reminders.quiz.wrong` | ❌ Unday emas. :word — :answer. | ❌ Не совсем. :word — :answer. |
| `reminders.quiz.after_due` | Ilovada sizni :count ta so'z kutmoqda — 5 daqiqa yetarli. | В приложении ждут :count слово — хватит 5 минут.\|В приложении ждут :count слова — хватит 5 минут.\|В приложении ждут :count слов — хватит 5 минут. |
| `reminders.quiz.after_none` | Ilovada davom eting — u yerda yangi so'zlar bor. | Продолжите в приложении — там новые слова. |
| `reminders.quiz.open_more` | Muhrla'ni ochish | Открыть Muhrla |
| `reminders.quiz.expired` | Bu savol eskirgan. Ilovani oching — u yerda yangi so'zlar bor. | Этот вопрос устарел. Откройте приложение — там свежие слова. |

## Практика: новые типы 2026-11 (форма слова, найди ошибку) — на проверку носителю

### TWA (`resources/twa/src/i18n/uz.ts`, ключи `practice.mode.word_form.*`, `practice.mode.error_hunt.*`, `practice.word_form.*`, `practice.error_hunt.*`, `error.code.step_not_current`)

«Shakl» — форма слова (decide → decision), «gap» — предложение. В «Найди ошибку» два шага: сначала ученик выбирает слово с ошибкой (`instruction_locate`, кнопка `confirm`), затем выбирает исправление (`instruction_fix`). Примеры в карточке режима (`*.example`) — английские, не переводятся. `token.*` и `words` слышит только экранный диктор (подписи слов в предложении). В разборе две строки по исходу шагов (`result.*`: «ошибку нашли / не нашли», «исправили верно / неверно», «пропущено»), под неверным шагом — выбор ученика: «Siz tanlagan so'z: on», «Siz tanlagan variant: at» (`you_picked`, `your_fix`; после двоеточия — английское слово/вариант). Прошу проверить:
- `was` / `became` — заголовки капителью над предложением с ошибкой и исправленным предложением («Было» / «Стало»). Раньше стояло «Edi» / «Bo'ldi»: «edi» одно не употребляется как подпись, «bo'ldi» читается как «готово / хватит», поэтому заменено на «Avval» / «Keyin». Если есть вариант точнее — предложите;
- `base_hint` стоит перед чипом со словом («Shu so'zdan shakl yasang: DECIDE») — естественно ли;
- `step_not_current`: «davom etgan» или «davom ettirilgan» (задание продолжили в другой вкладке/окне);
- `result.fixed` / `result.not_fixed` — «To'g'ri tuzatildi» / «Noto'g'ri tuzatildi»: естественно ли, или лучше «To'g'ri tuzatdingiz» (обращение к ученику);
- `you_picked` / `your_fix` — подпись перед выбором ученика («Siz tanlagan so'z: on», «Siz tanlagan variant: at»).

| Ключ | uz | ru |
|---|---|---|
| `practice.mode.word_form.title` | So'z shakli | Форма слова |
| `practice.mode.word_form.example` | decide → decision | decide → decision (не переводится) |
| `practice.mode.error_hunt.title` | Xatoni toping | Найди ошибку |
| `practice.mode.error_hunt.example` | interested on → in | interested on → in (не переводится) |
| `practice.word_form.instruction` | So'zni kerakli shaklda qo'ying | Вставьте слово в нужной форме |
| `practice.word_form.base_hint` | Shu so'zdan shakl yasang | Образуйте форму от слова |
| `practice.word_form.placeholder` | Javobingiz | Ваш ответ |
| `practice.word_form.same_as_base` | So'zning boshqa shakli kerak | Нужна другая форма слова (ответ совпал с исходным словом) |
| `practice.error_hunt.instruction_locate` | Xato so'zni toping | Найдите слово с ошибкой |
| `practice.error_hunt.confirm` | Xato shu yerda | Это ошибка (кнопка подтверждения выбора) |
| `practice.error_hunt.instruction_fix` | Qanday tuzatiladi? | Как исправить? |
| `practice.error_hunt.located_ok` | To'g'ri, xato shu yerda | Верно, ошибка здесь |
| `practice.error_hunt.located_wrong` | Xato boshqa so'zda | Ошибка в другом слове |
| `practice.error_hunt.result.found` | Xato topildi | Ошибку нашли (строка разбора: первый шаг верный) |
| `practice.error_hunt.result.not_found` | Xato topilmadi | Ошибку не нашли (первый шаг неверный) |
| `practice.error_hunt.result.fixed` | To'g'ri tuzatildi | Исправили верно (второй шаг верный) |
| `practice.error_hunt.result.not_fixed` | Noto'g'ri tuzatildi | Исправили неверно (второй шаг неверный) |
| `practice.error_hunt.result.skipped` | O'tkazib yuborildi | Пропущено (шаг пропущен кнопкой «Не знаю») |
| `practice.error_hunt.you_picked` | Siz tanlagan so'z | Вы выбрали (перед словом, которое ученик счёл ошибкой: «Вы выбрали: on») |
| `practice.error_hunt.your_fix` | Siz tanlagan variant | Ваш вариант (перед исправлением, выбранным учеником: «Ваш вариант: at») |
| `practice.error_hunt.was` | Avval | Было (заголовок над предложением с ошибкой) |
| `practice.error_hunt.became` | Keyin | Стало (заголовок над исправленным предложением) |
| `practice.error_hunt.words` | Gapdagi so'zlar | Слова предложения (для экранных дикторов) |
| `practice.error_hunt.token.selected` | tanlandi | выбрано (для экранных дикторов) |
| `practice.error_hunt.token.yours` | sizning tanlovingiz | ваш выбор (для экранных дикторов) |
| `practice.error_hunt.token.error` | xato | ошибка (для экранных дикторов) |
| `error.code.step_not_current` | Topshiriq boshqa oynada davom etgan. Ekran yangilandi. | Задание уже продвинулось в другой вкладке. Экран обновлён. |

## Первый вход: задания центра не загрузились (19.11.2026) — на проверку носителю

### TWA (`resources/twa/src/i18n/uz.ts`, ключ `assignments.load_failed`)

Короткая строка на «Главной» только у участника группы центра, когда список заданий не загрузился (сбой сети или сервера); рядом кнопка «Qayta urinib ko'rish» (`common.retry`, уже проверена). Личная тренировка при этом доступна. Стиль — как у `common.copy_failed` («…bo'lmadi»). Прошу проверить, естественно ли «yuklab bo'lmadi» для списка заданий.

| Ключ | uz | ru |
|---|---|---|
| `assignments.load_failed` | Markaz vazifalarini yuklab bo'lmadi. | Не удалось загрузить задания центра. |

## Готовность к уровню: числа рядом с процентом (19.11.2026) — на проверку носителю

### TWA (`resources/twa/src/i18n/uz.ts`, ключи `readiness.percent_level`, `readiness.percent_course`, `readiness.progress_label`, `readiness.module_words`)

К заголовку готовности (на «Главной» и на экране готовности) добавлены числа, из которых считается процент: освоено слов и всего слов курса. Строки заменяют прежние значения тех же ключей из раздела «Готовность к уровню и тест недели (17.11.2026)». Порядок «{total} tadan {learned} ta» — как в уже проверенном `readiness.quiz.result`. Новый ключ `readiness.module_words` — строка модуля вместо голой дроби «20 / 50». Прошу проверить «{count} ta so'zdan {learned} ta» и не лучше ли «{learned} / {count} ta so'z».

| Ключ | uz | ru |
|---|---|---|
| `readiness.percent_level` | {level} darajasi so'zlarining {percent}% o'zlashtirildi: {total} tadan {learned} ta | Освоено {percent}% слов уровня {level}: {learned} из {total} |
| `readiness.percent_course` | Kurs so'zlarining {percent}% o'zlashtirildi: {total} tadan {learned} ta | Освоено {percent}% слов курса: {learned} из {total} |
| `readiness.progress_label` | So'zlarning {percent}% o'zlashtirildi: {total} tadan {learned} ta o'zlashtirildi, {in_progress} ta o'rganilmoqda, {not_started} ta hali oldinda | Освоено {percent}% слов: {learned} из {total} освоено, {in_progress} в работе, {not_started} ещё впереди (подпись полосы для экранных дикторов) |
| `readiness.module_words.one/other` | {count} ta so'zdan {learned} ta | «20 из 50 слов», «5 из 21 слова» (строка модуля) |

## Итог задания и «что повторить» в кабинете (19.11.2026) — на проверку носителю

### Кабинет (`lang/uz/org.php`, ключи `org.assignments.progress_summary`, `org.assignments.summary.*`, `org.assignments.repeat.*`)

Колонка списка заданий и страница задания: сколько учеников не начали, в процессе и выполнили (из числа тех, кто сейчас в группе), подсказка, кто входит в это число, и до трёх трудных слов урока, в которых ошибаются минимум двое учеников группы. Ключ `org.assignments.progress_of` удалён (заменён `progress_summary`), заголовок колонки `org.assignments.columns.progress` стал «O'quvchilar». Стиль «:total tadan :done tasi» — как у `org.hard_words.learners_of`. Прошу проверить «boshlamagan / jarayonda / bajargan» в одной строке и формулировку подсказки.

| Ключ | uz | ru |
|---|---|---|
| `org.assignments.progress_summary` | boshlamagan :not_started · jarayonda :in_progress · bajargan: :total tadan :done tasi | не начали :not_started · в процессе :in_progress · выполнили :done из :total |
| `org.assignments.summary.heading` | Vazifa bo'yicha o'quvchilar | Ученики по заданию |
| `org.assignments.summary.denominator` | Hozir guruhda bo'lgan o'quvchilar hisoblanadi: vazifa berilgandan keyin qo'shilganlar ham, chiqib ketganlar esa yo'q. Raqamlar har 30 daqiqada va shu sahifa ochilganda qayta hisoblanadi. | Считаются ученики, которые сейчас в группе: вступившие после выдачи задания — тоже, вышедшие — нет. Цифры пересчитываются каждые 30 минут и при открытии этой страницы. |
| `org.assignments.summary.not_started` | Boshlamagan | Не начали |
| `org.assignments.summary.in_progress` | Jarayonda | В процессе |
| `org.assignments.summary.done` | Bajargan | Выполнили |
| `org.assignments.summary.done_of` | :total tadan :done tasi | :done из :total |
| `org.assignments.repeat.heading` | Nimani takrorlash kerak | Что повторить |
| `org.assignments.repeat.description` | Bu darsning guruhdagi kamida ikki o'quvchi qayta-qayta xato qilayotgan so'zlari. Faqat o'quvchilar soni ko'rsatiladi, ismlar ko'rsatilmaydi. | Слова этого урока, в которых минимум двое учеников группы ошибаются снова и снова. Показано только число учеников, без имён. |
| `org.assignments.repeat.word` | :word — :translation (xato qilayotganlar: :count) | :word — :translation (ошибаются: :count) |
| `org.assignments.repeat.word_confused` | :word — :translation (xato qilayotganlar: :count; «:confused» bilan chalkashtiriladi) | :word — :translation (ошибаются: :count; путают с «:confused») |

## Исправленная ошибка на итоге раунда трудных слов (19.11.2026) — на проверку носителю

### TWA (`resources/twa/src/i18n/uz.ts`, ключи `finished.corrected.lead`, `finished.corrected.tail`, `finished.corrected.answer`)

На итоге раунда трудных слов, под строкой «Bu so'zlar yana qaytadi…», — одно слово, в котором ученик ошибся на одном из прошлых занятий и сегодня в раунде сразу ответил верно. Если тогда ученик вводил слово с клавиатуры, второй бледной строкой показан его тогдашний ответ. `{word}` — английское слово. Предложение собрано из двух ключей: `lead` + бледный перевод слова в скобках (только если он есть) + пробел + `tail`, например «Avval «borrow» (qarz olmoq) so'zida xato qilgan edingiz — bugun to'g'ri javob berdingiz.» / «Раньше вы ошибались в слове «borrow» (занимать) — сегодня ответили верно.» — перевод должен стоять сразу после слова, поэтому в uz `so'zida` ушло во второй ключ. Стиль кавычек «…» — как в `decks.edit.delete.confirm`. Прошу проверить «so'zida xato qilgan edingiz» и не лучше ли «O'shanda» заменить на «Avvalgi javob».

| Ключ | uz | ru |
|---|---|---|
| `finished.corrected.lead` | Avval «{word}» | Раньше вы ошибались в слове «{word}» (начало предложения; дальше — бледный перевод в скобках, если есть, и `tail`) |
| `finished.corrected.tail` | so'zida xato qilgan edingiz — bugun to'g'ri javob berdingiz. | — сегодня ответили верно. |
| `finished.corrected.answer` | O'shanda: {answer} | Тогда: {answer} (бледная строка под предыдущей: что ученик ввёл тогда, например «Тогда: borow») |

## Редизайн Mini App: названия вкладок (20.11.2026) — на проверку носителю

### TWA (`resources/twa/src/i18n/uz.ts`, ключи `nav.today`, `nav.courses`, `nav.rating`, `finished.home`, `error.closed.today`, `error.forbidden.today`, `decks.activate.text`)

Нижняя навигация теперь — только слова, без иконок (утверждённые макеты: «Сегодня / Курс / Лига / Профиль»). Ключи прежние, поменялись значения. Тексты, которые называют главный экран или вкладку курсов, переведены на новые имена, чтобы термин был один (docs/14 §3 п. 4). Прошу проверить: «Bugun» как имя экрана (не «Bugungi»), «Kurs» в единственном числе для вкладки, ««Bugun» ekraniga» на кнопке возврата.

| Ключ | uz | ru |
|---|---|---|
| `nav.today` | Bugun | Сегодня |
| `nav.courses` | Kurs | Курс |
| `nav.rating` | Liga | Лига |
| `nav.profile` | Profil (без изменений) | Профиль |
| `finished.home` | «Bugun» ekraniga | К экрану «Сегодня» |
| `error.closed.today`, `error.forbidden.today` | «Bugun» ekranini ochib bo'lmadi. Ilovani yoping va qayta oching. | Не удалось открыть экран «Сегодня». Закройте приложение и откройте снова. |
| `decks.activate.text` | … Kursni «Kurs» bo'limida qaytarishingiz mumkin. | … Вернуть курс можно во вкладке «Курс». |

## Редизайн Mini App: экран курса и итоги экзамена (20.11.2026) — на проверку носителю

### TWA (`resources/twa/src/i18n/uz.ts`, ключи `course.module_of`, `course.module_prev`, `course.module_next`, `course.here`, `course.learn_lesson`, `course.lesson_done`, `result.stat.*`)

Экран курса показывает один модуль за раз: над названием модуля — «модуль N из M», под уроками — переход к соседнему модулю. Текущий урок выделен меткой «вы здесь» и кнопкой «Учить урок»; пройденный — галочкой, которую экранный диктор читает как «Пройден». Итоги экзамена и теста недели — три числа в карточке, под каждым короткая подпись строчными буквами («верно из 12», «результат», «без ответа»). Прошу проверить: порядок «{number}-modul, jami {total} ta», «siz shu yerdasiz» (строчными, как бейдж), «{total} tadan to'g'ri» и «{total} tadan o'rin» как подписи под числом. Ключи `course.continue`, `result.quiz_score`, `result.quiz_percent`, `result.quiz_unanswered`, `result.mock_score`, `result.mock_unanswered`, `result.rank` удалены (больше не используются).

| Ключ | uz | ru |
|---|---|---|
| `course.module_of` | {number}-modul, jami {total} ta | Модуль {number} из {total} |
| `course.module_prev` | Oldingi modul: {module} | Предыдущий модуль: {module} (имя кнопки для экранного диктора) |
| `course.module_next` | Keyingi modul: {module} | Следующий модуль: {module} (имя кнопки для экранного диктора) |
| `course.here` | siz shu yerdasiz | вы здесь |
| `course.learn_lesson` | Darsni o'rganish | Учить урок |
| `course.lesson_done` | Tugallangan | Пройден (урок; читает экранный диктор) |
| `course.modules` | Kurs modullari | Модули курса (заголовок листа со списком модулей) |
| `course.to_current` | Joriy darsga | К текущему уроку (кнопка-ссылка, когда открыт другой модуль) |
| `result.stat.correct` | {total} tadan to'g'ri | верно из {total} (подпись под числом верных ответов) |
| `result.stat.percent` | natija | результат (подпись под процентом) |
| `result.stat.unanswered` | javobsiz | без ответа (подпись под числом) |
| `result.stat.score` | ball | баллы (подпись под числом баллов) |
| `result.stat.place` | {total} tadan o'rin | место из {total} (подпись под местом) |

## Редизайн Mini App: хаб практики (20.11.2026) — на проверку носителю

### TWA (`resources/twa/src/i18n/uz.ts`, ключи `practice.hub.all_modes`, `practice.hub.record`, `practice.hub.battle.text`)

Хаб практики стал одной карточкой «Все режимы»: строка на режим (название, пример, справа — время, рекорд или бейдж состояния) и последней строкой баттл с другом с кнопкой справа. Описание баттла укорочено до одной строки подзаголовка. «rekord» — строчными, перед числом справа в строке («rekord 23»). Ключи `practice.hub.choose` и `practice.timed.record_line` удалены (больше не используются).

| Ключ | uz | ru |
|---|---|---|
| `practice.hub.all_modes` | Barcha mashqlar | Все режимы (заголовок карточки со списком режимов) |
| `practice.hub.record` | rekord | рекорд (перед числом: «рекорд 23») |
| `practice.hub.battle.text` | Bir xil topshiriqlarda besh raund | Пять раундов на одинаковых заданиях (подзаголовок строки баттла) |

## Редизайн Mini App: экран «Bugun» (20.11.2026) — на проверку носителю

### TWA (`resources/twa/src/i18n/uz.ts`)

Главный экран переделан по макету: крупное число цели, рядом «из 20 слов · осталось 13»; список «На сегодня»; в карточке цели — «серия 12 дней», в карточке серии — «рекорд серии — 15 дней». У заморозок убрано украшение-эмодзи ❄️. Прошу проверить, как читается «7 · 20 ta so'zdan · 13 ta qoldi» (крупное число стоит отдельно перед строкой), и «Bugun uchun» как заголовок списка.

| Ключ | uz | ru |
|---|---|---|
| `today.list.title` | Bugun uchun | На сегодня |
| `today.goal.of` | {count} ta so'zdan | из {count} слов (после крупного числа выполненного) |
| `today.goal.left_short` | {count} ta qoldi | осталось {count} |
| `today.goal.edit` | Maqsadni o'zgartirish | Изменить цель |
| `today.streak.short` | {count} kun ketma-ket | серия {count} дней |
| `today.streak.record` | rekord — {count} kun | рекорд серии — {count} дней |
| `assignments.progress_short` | {pct}% bajarildi | выполнено {pct}% |
| `today.streak.freezes`, `today.streak.freezes_none`, `today.streak.freeze_teaser` | без ❄️, текст прежний | без ❄️, текст прежний |

## Редизайн Mini App: занятие и итог (20.11.2026) — на проверку носителю

### TWA (`resources/twa/src/i18n/uz.ts`)

Экран занятия и итог переделаны по макетам (Question, Feedback, Finish). Варианты ответа после проверки подписаны словами справа в строке варианта («javobingiz» / «to'g'ri javob»), внизу — серая панель с итогом ответа: слово — значение и справа «to'g'ri» / «noto'g'ri» строчными. Чип серии верных ответов без эмодзи 🔥: число и слово («3 ketma-ket»). На итоге надзаголовок над заголовком и главная кнопка «Tayyor» (ведёт на экран «Bugun»; ключ `finished.home` прежний и остаётся у кнопки закрытого занятия). Прошу проверить: естественно ли «3 ketma-ket» для «3 подряд» в маленьком чипе и «Tayyor» для кнопки «Готово» в конце занятия.

| Ключ | uz | ru |
|---|---|---|
| `exercise.option.yours` | javobingiz | ваш ответ (подпись справа в варианте, выбранном неверно) |
| `exercise.option.right` | to'g'ri javob | верный ответ (подпись справа в верном варианте) |
| `exercise.feedback.right` | to'g'ri | верно (справа от «слово — значение» в панели ответа) |
| `exercise.feedback.wrong` | noto'g'ri | неверно (там же) |
| `training.combo` | ketma-ket | подряд (после числа в чипе: «3 ketma-ket») |
| `finished.done` | Tayyor | Готово (главная кнопка итога) |
| `finished.eyebrow` | Mashg'ulot yakunlandi | Занятие завершено (надзаголовок итога) |

## Редизайн Mini App: игра «Караван» (20.11.2026) — на проверку носителю

### TWA (`resources/twa/src/i18n/uz.ts`)

Итог забега переделан по образцу итога занятия: три числа в одной карточке — «Hisob», звёзды и «Tangalar»; под каждым числом короткая подпись. Для звёзд нужна отдельная короткая подпись (полная фраза «Yulduzlar: 3 tadan {stars}» остаётся для экранного диктора). Прошу проверить, подходит ли «Yulduzlar» как подпись под тремя звёздами.

| Ключ | uz | ru |
|---|---|---|
| `gameRun.summary.stars_label` | Yulduzlar | Звёзды (подпись под звёздами в карточке чисел итога забега) |

## Редизайн Mini App: лига, Pro, профиль (20.11.2026) — на проверку носителю

### TWA (`resources/twa/src/i18n/uz.ts`)

Экран лиги по новому макету (заголовок — название лиги, линия зоны повышения/понижения, «Вся таблица»), пейвол Pro (заголовок — причина показа, выгоды «название — пояснение», карточки тарифов с новым тарифом «3 месяца», цена в главной кнопке, «Не сейчас»). Прошу проверить: «{price} evaziga Pro olish» на кнопке (не лучше ли «Pro'ni {price}ga olish»), падежи в «{rank}-o'ringacha», «ligasiga o'tadi / tushadi», «Zaxira kunlar» как название выгоды. Ключи `assignments.title`, `assignments.progress`, `assignments.start`, `assignments.continue`, `paywall.title_purchase`, `billing.pay_method`, `billing.period.year_save`, `league.my_place`, `league.zone.promotion`, `league.zone.safe`, `league.zone.demotion`, `today.goal.left`, `today.streak.best` удалены (после редизайна больше не используются); их строки в разделах выше проверять не нужно.

| Ключ | uz | ru |
|---|---|---|
| `billing.period.quarter` | 3 oy | 3 месяца (тариф на 3 месяца) |
| `billing.saving` | {pct}% arzonroq | выгоднее на {pct}% (подпись на карточке тарифа: дешевле, чем помесячно) |
| `billing.pay_cta` | {price} evaziga Pro olish | Оформить Pro за {price} (главная кнопка, {price} — «150 Stars») |
| `billing.pay_cta_renew` | {price} evaziga Pro'ni uzaytirish | Продлить Pro за {price} |
| `billing.pay_via_once` | To'lov {provider} orqali, avtomatik uzaytirishsiz. | Оплата через {provider}, без автопродления. |
| `billing.pay_via_renews` | To'lov {provider} orqali, har 30 kunda o'zi uzayadi — «Obuna» bo'limida o'chirish mumkin. | Оплата через {provider}, продлевается сама каждые 30 дней — отключить можно в «Подписке». |
| `billing.pay_other` | Yoki boshqa usulda to'lash | Или оплатить по-другому (над кнопками Payme / Click) |
| `billing.tariffs` | Tariflar | Тарифы |
| `paywall.not_now` | Hozir emas | Не сейчас |
| `paywall.lead_quota_short` | Takrorlash har doim ochiq. Pro yangi so'zlar uchun kunlik limitni olib tashlaydi. | Повторения доступны всегда. Pro снимает дневной лимит на новые слова. (строка под заголовком листа оплаты, когда новые слова на сегодня закончились) |
| `paywall.heading.quota` | Bugungi yangi so'zlar tugadi | Новые слова на сегодня закончились |
| `paywall.heading.info` | Cheklovsiz o'rganing | Учитесь без ограничений |
| `paywall.heading.decks` | Bepul tarifdagi to'plamlar limiti | Лимит колод бесплатного тарифа |
| `paywall.heading.streak_freeze` | Ketma-ketlikni saqlab qoling | Сохраните серию |
| `paywall.heading.exam_simulator` | IELTS va SAT sinov imtihonlari | Пробные тесты IELTS и SAT |
| `paywall.heading.practice` | Mashqlar — Pro'da | Практика — в Pro |
| `paywall.heading.practice_limit` | Pro bilan ko'proq mashq | Больше практики с Pro |
| `paywall.heading.game` | Karvon cheklovsiz | Караван без ограничений |
| `benefits.row.new_words` | Yangi so'zlar | Новые слова (название выгоды) |
| `benefits.row.new_words.note` | kunlik limitsiz | без дневного лимита (пояснение у Pro) |
| `benefits.row.new_words.note_free` | kuniga {limit} ta o'rniga cheklovsiz | без лимита вместо {limit} в день (пояснение у Free) |
| `benefits.row.practice` | Mashqlar va bellashuvlar | Практика и баттлы |
| `benefits.row.practice_solo` | Mashqlar | Практика (без баттлов) |
| `benefits.row.game` | Karvon | Караван |
| `benefits.row.no_limit` | kunlik limitsiz | без дневного лимита (пояснение у практики и каравана) |
| `benefits.row.exercises` | Yozish mashqlari | Упражнения |
| `benefits.row.exercises.note` | so'zni yozish va gaplarni to'ldirish | написание слова и пропуски в примерах |
| `benefits.row.decks` | O'z to'plamlaringiz | Свои колоды |
| `benefits.row.decks.note` | 2000 tagacha so'zdan 20 tagacha to'plam | до 20 колод по 2000 слов |
| `benefits.row.freezes` | Zaxira kunlar | Заморозка серии |
| `benefits.row.freezes.note` | bir kun o'tkazib yuborsangiz ham ketma-ketlik saqlanadi | пропуск дня не обрывает серию |
| `benefits.row.mock_exams` | Sinov imtihonlari | Пробные тесты |
| `benefits.row.mock_exams.note` | IELTS va SAT | IELTS и SAT |
| `league.heading.bronze` | Bronza liga | Бронзовая лига (заголовок экрана лиги) |
| `league.heading.silver` | Kumush liga | Серебряная лига |
| `league.heading.gold` | Oltin liga | Золотая лига |
| `league.heading.platinum` | Platina liga | Платиновая лига |
| `league.heading.diamond` | Olmos liga | Алмазная лига |
| `league.days_left` | {count} kun qoldi | осталось {count} дн. |
| `league.last_day` | oxirgi kun | последний день |
| `league.my_rank` | Siz {rank}-o'rindasiz | Вы на {rank}-м месте |
| `league.to_next` | {rank}-o'ringacha — {points} | До {rank}-го места — {points} ({points} — «25 ochko») |
| `league.first_place` | Siz guruhda hammadan oldindasiz | Вы впереди всех в группе |
| `league.next_progress` | Keyingi o'ringacha | До следующего места (подпись линии прогресса для экранного диктора) |
| `league.line.promotion` | bu chiziqdan yuqoridagilar «{tier}» ligasiga o'tadi | выше этой линии — переход в лигу «{tier}» ({tier} — «Oltin») |
| `league.line.demotion` | bu chiziqdan pastdagilar «{tier}» ligasiga tushadi | ниже этой линии — переход в лигу «{tier}» |
| `league.table_all` | Butun jadval · {members} | Вся таблица · {members} |
| `league.members` | {count} ishtirokchi | {count} участник/участника/участников |
| `league.table_less` | Jadvalni yig'ish | Свернуть таблицу |
| `league.daily_plan` | Bugungi rejaga o'tish | К плану на сегодня |
| `month.title` | Oy reytingi | Рейтинг месяца |
| `friends.list.streak_words` | ketma-ketlik {streak} · {words} | серия {streak} · {words} (вместо «🔥 {streak}») |

## Кнопки бота и приветствие пробного Pro (25.11.2026) — на проверку носителю

docs/36 §3б и §4б: у каждого сообщения бота, после которого логично действие, одна главная кнопка; тексты кнопок — общий файл `lang/uz/buttons.php`. Кнопки короткие (Telegram обрезает длинную подпись на узком экране), глагол — в форме существительного действия, как у прочих кнопок бота («…ni ochish»). «Musobaqa» — вызов другу на несколько дней (не «bellashuv» — живой баттл). Приветствие пробного Pro теперь перечисляет 4 пункта «что даёт Pro» (`billing.pro_promises.*`, по `ProPromises::top()`); строки о практике и «Караване» есть, только пока они открыты ученику. Носителю проверить: естественно ли «Revansh» (или лучше «Qayta bellashish»), и не длинна ли строка `billing.pro_promises.freezes` в списке.

### Кнопки (`lang/uz/buttons.php`)

| Ключ | uz | ru |
|---|---|---|
| `buttons.start_lesson` | ▶️ Mashg'ulotni boshlash | ▶️ Начать занятие |
| `buttons.first_lesson` | ▶️ Birinchi mashg'ulot | ▶️ Первое занятие |
| `buttons.choose_course` | 📚 Kursni tanlash | 📚 Выбрать курс |
| `buttons.open_app` | ▶️ Ilovani ochish | ▶️ Открыть приложение |
| `buttons.open_challenge` | 🎯 Musobaqani ochish | 🎯 Открыть вызов |
| `buttons.new_challenge` | 🎯 Yangi musobaqa | 🎯 Новый вызов |
| `buttons.rematch` | 🔁 Revansh | 🔁 Реванш |
| `buttons.challenge_friend` | ⚔️ Musobaqaga chaqirish | ⚔️ Бросить вызов |
| `buttons.friends` | 👥 Do'stlar | 👥 Друзья |
| `buttons.open_league` | 🏅 Ligani ochish | 🏅 Открыть лигу |
| `buttons.month_rating` | 🏆 Oy reytingi | 🏆 Рейтинг месяца |
| `buttons.invite_more` | 👥 Yana taklif qilish | 👥 Пригласить ещё |
| `buttons.share` | 📤 Ulashish | 📤 Поделиться |

### Что даёт Pro — строки бота (`lang/uz/billing.php`, блок `pro_promises`)

| Ключ | uz | ru |
|---|---|---|
| `billing.pro_promises.new_words` | Yangi so'zlar — kunlik limitsiz | Новые слова без дневного лимита |
| `billing.pro_promises.practice` | Mustahkamlash mashqlari va bellashuvlar — kunlik limitsiz | Практика и баттлы без дневного лимита |
| `billing.pro_promises.practice_solo` | Mustahkamlash mashqlari — kunlik limitsiz | Практика без дневного лимита |
| `billing.pro_promises.decks` | O'z so'z to'plamlaringiz | Свои колоды слов |
| `billing.pro_promises.freezes` | Zaxira kunlar: bir kun o'tkazib yuborsangiz ham ketma-ketlik saqlanadi | Заморозка серии: пропуск дня не обрывает серию |
| `billing.pro_promises.game` | Karvon — kunlik limitsiz | Караван без дневного лимита |
| `billing.pro_promises.exercises` | Yozish va gap to'ldirish mashqlari | Упражнения «Написание слова» и «Пропуск в примере» |
| `billing.pro_promises.mock_exams` | IELTS va SAT sinov imtihonlari | Пробные тесты IELTS и SAT |

Приветствие целиком (uz, 14 дней, практика закрыта): «🎁 Sizga 14 kun Pro bepul ochildi — 10.12.2026 gacha. / Pro nima beradi: / • Yangi so'zlar — kunlik limitsiz / • O'z so'z to'plamlaringiz / • Zaxira kunlar: … / • Yozish va gap to'ldirish mashqlari / 3 ta do'stni taklif qiling — yana 7 kun Pro olasiz: /invite».

## Цель дня после пробного Pro и предложения после него (docs/34 §2в P4–P7, 25 ноября 2026 года)

### Бот (`lang/uz/billing.php`, блок `trial_offer`; `lang/uz/buttons.php`)

| Ключ | uz | ru |
|---|---|---|
| `billing.trial_offer.ended` | Pro sinov muddati tugadi. Endi sizda Free — kuniga: :limits. | Пробный Pro закончился. Теперь у вас Free — в день: :limits. |
| `billing.trial_offer.ended_generic` | Pro sinov muddati tugadi. Endi sizda Free. | Пробный Pro закончился. Теперь у вас Free. |
| `billing.trial_offer.limit_words` | :count ta yangi so'z | :count новое слово / новых слова / новых слов |
| `billing.trial_offer.limit_goal` | maqsad :count tagacha kartochka | цель до :count карточки / карточек |
| `billing.trial_offer.limit_games` | :count ta so'z o'yini | :count игра / игры / игр со словами |
| `billing.trial_offer.ended_on` | Pro sinov muddati tugadi (:date). | Пробный Pro закончился :date. |
| `billing.trial_offer.learned` | Sinov davrida :words o'rgandingiz. | За пробный период вы выучили :words. |
| `billing.trial_offer.words` | :count ta yangi so'z | :count новое слово / новых слова / новых слов |
| `billing.trial_offer.best_streak` | Eng uzun ketma-ketlik — :streak. | Лучшая серия — :streak. |
| `billing.trial_offer.back` | Pro'ni qaytaring — kunlik limitlarsiz o'rganishda davom eting. | Верните Pro — и учитесь дальше без дневных лимитов. |
| `billing.trial_offer.last` | Pro haqida oxirgi eslatma: sinov muddati tugadi (:date). Bu haqda boshqa yozmaymiz — Pro'ni istalgan vaqtda /pro orqali qaytarishingiz mumkin. | Последнее напоминание о Pro: пробный период закончился :date. Больше писать об этом не будем — Pro можно вернуть в любой момент в /pro. |
| `billing.trial_offer.benefits` | Pro nima beradi: … | Что даёт Pro: … |
| `billing.trial_offer.from_month` | Muhrla Pro narxi — oyiga :price. | Muhrla Pro — от :price в месяц. |
| `billing.trial_offer.savings` | Uzoq muddatga foydaliroq: :items. | Выгоднее на срок: :items. |
| `billing.trial_offer.saving_item` | :period −:pct % | :period −:pct % |
| `billing.trial_offer.opted_out` | Yaxshi, Pro takliflari endi kelmaydi. To'lov xabarlari va mashg'ulot eslatmalari qoladi. | Хорошо, предложений Pro больше не будет. Сообщения об оплате и напоминания о занятиях останутся. |
| `buttons.invite` | 👥 Do'stlarni taklif qilish | 👥 Пригласить друзей |
| `buttons.offers_off` | 🔕 Takliflar kerak emas | 🔕 Не присылать предложения |

Носителю проверить: `from_month` — «от» (нижняя цена) передан без слова «-dan» (`:price` оканчивается на «so'm» / «⭐», аффикс к ним не приклеить); `limit_goal` внутри перечисления «kuniga: 10 ta yangi so'z, maqsad 10 tagacha kartochka, 3 ta so'z o'yini».

### Mini App (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `settings.daily_goal.unit` | kuniga nechta kartochka | карточек в день |
| `settings.daily_goal.locked` | {value} — Pro'da | {value} — в Pro |
| `paywall.heading.daily_goal` | {max} dan katta maqsad — Pro'da | Цель больше {max} — в Pro |
| `paywall.heading.trial_ended` | Pro sinov muddati tugadi | Пробный Pro закончился |
| `paywall.lead_daily_goal` | Bepul tarifda kunlik maqsad — {max} tagacha kartochka. Pro'da — istalgancha. | На бесплатном тарифе цель дня — до {max} карточек. В Pro — любая. |
| `paywall.lead_trial_ended` | Kunlik maqsad endi {max} ta kartochka — bu Free tarifidagi eng yuqori maqsad. | Цель дня теперь {max} карточек — это максимум на Free. |
| `paywall.lead_trial_ended_generic` | Endi sizda bepul tarif. Cheklovsiz o'rganish uchun Pro'ni rasmiylashtiring. | Теперь у вас бесплатный тариф. Оформите Pro, чтобы учиться без ограничений. |

## Выпуск 1 · регион ученика и эмодзи Pro (docs/35 R1–R5, docs/31 §5а) — на проверку носителю

Регион — «hudud» в тексте и «viloyat» в названиях областей. **С 26.11.2026 в тексте тоже «viloyat»** — актуальные строки в разделе «Область / Viloyat» в начале документа; таблица ниже — снимок до замены. Носителю проверить: «Hududni :date dan boshlab» (дата `25.12.2026` перед «dan»), «Ko'rsatmaslik» как кнопка отказа указать регион.

### Бот (`lang/uz/regions.php`, `lang/uz/onboarding.php`)

| Ключ | uz | ru |
|---|---|---|
| `regions.UZ-TK` | Toshkent shahri | город Ташкент |
| `regions.UZ-TO` | Toshkent viloyati | Ташкентская область |
| `regions.UZ-AN` | Andijon viloyati | Андижанская область |
| `regions.UZ-BU` | Buxoro viloyati | Бухарская область |
| `regions.UZ-FA` | Farg'ona viloyati | Ферганская область |
| `regions.UZ-JI` | Jizzax viloyati | Джизакская область |
| `regions.UZ-NG` | Namangan viloyati | Наманганская область |
| `regions.UZ-NW` | Navoiy viloyati | Навоийская область |
| `regions.UZ-QA` | Qashqadaryo viloyati | Кашкадарьинская область |
| `regions.UZ-QR` | Qoraqalpog'iston Respublikasi | Республика Каракалпакстан |
| `regions.UZ-SA` | Samarqand viloyati | Самаркандская область |
| `regions.UZ-SI` | Sirdaryo viloyati | Сырдарьинская область |
| `regions.UZ-SU` | Surxondaryo viloyati | Сурхандарьинская область |
| `regions.UZ-XO` | Xorazm viloyati | Хорезмская область |
| `regions.other` | Boshqa davlat | Другая страна |
| `onboarding.steps.region` | Qayerda yashaysiz? Bu hududingiz reytingi uchun kerak. | Где вы живёте? Это нужно для рейтинга вашего региона. |
| `onboarding.steps.region_list` | Hududingizni tanlang | Выберите ваш регион |
| `onboarding.options.region.uzbekistan` | 🇺🇿 O'zbekiston | 🇺🇿 Узбекистан |
| `onboarding.options.region.other` | 🌍 Boshqa davlat | 🌍 Другая страна |
| `onboarding.options.region.none` | Ko'rsatmaslik | Не указывать |
| `onboarding.options.region.back` | ← Orqaga | ← Назад |
| `onboarding.settings.region_saved` | Hudud: :region. Saqlandi. | Регион: :region. Сохранено. |
| `onboarding.settings.region_none` | ko'rsatilmagan | не указан |
| `onboarding.settings.region_undo` | ↩️ Bekor qilish | ↩️ Отменить |
| `onboarding.settings.region_too_soon` | Hududni 30 kunda bir marta o'zgartirish mumkin. Hududni :date dan boshlab o'zgartirishingiz mumkin. | Регион можно менять раз в 30 дней. Сменить регион можно с :date. |
| `onboarding.settings.region_reverted` | Avvalgi hudud tiklandi. | Прежний регион возвращён. |
| `onboarding.settings.region_revert_unavailable` | Hudud o'zgarishini endi bekor qilib bo'lmaydi: 10 daqiqadan ko'proq o'tdi yoki u allaqachon bekor qilingan. | Отменить смену региона уже нельзя: прошло больше 10 минут или она уже отменена. |
| `onboarding.settings.buttons.region` | Hudud | Регион |

### Mini App (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `settings.region` | Hudud | Регион |
| `settings.region.none` | Ko'rsatilmagan | Не указан |
| `settings.region.hint` | Hududingiz reytingi uchun kerak. Hududni 30 kunda bir marta o'zgartirish mumkin. | Нужен для рейтинга вашего региона. Сменить регион можно раз в 30 дней. |
| `settings.region.next_change` | Hududni {date} dan boshlab o'zgartirish mumkin. | Сменить регион можно с {date}. |
| `settings.region.undo` | Bekor qilish | Отменить смену |
| `region.sheet.title` | Qayerda yashaysiz? | Где вы живёте? |
| `region.sheet.lead` | Bu hududingiz reytingi uchun kerak. | Это нужно для рейтинга вашего региона. |
| `region.sheet.uzbekistan` | 🇺🇿 O'zbekiston | 🇺🇿 Узбекистан |
| `region.sheet.other` | 🌍 Boshqa davlat | 🌍 Другая страна |
| `region.sheet.none` | Ko'rsatmaslik | Не указывать |
| `region.sheet.pick` | Hududingizni tanlang | Выберите ваш регион |
| `region.sheet.back` | Orqaga | Назад |
| `region.prompt.title` | Hududingizni ko'rsating | Укажите регион |
| `region.prompt.text` | Hududingiz reytingi paydo bo'ladi. | Появится рейтинг вашего региона. |
| `region.prompt.choose` | Hududni tanlash | Выбрать регион |
| `region.prompt.later` | Hozir emas | Не сейчас |
| `settings.pro_emoji` | Ism yonidagi emoji | Эмодзи рядом с именем |
| `settings.pro_emoji.hint` | Pro bor ekan, ismingiz yonida ko'rinadi. Pro'siz tanlov saqlanib qoladi. | Виден рядом с вашим именем, пока у вас Pro. Без Pro выбор сохраняется. |
| `settings.pro_emoji.locked` | Ism yonidagi emoji — Pro afzalliklaridan biri. | Эмодзи рядом с именем — одно из преимуществ Pro. |
| `settings.pro_emoji.none` | Emojisiz | Без эмодзи |
| `error.code.region_change_too_soon` | Hududni 30 kunda bir marta o'zgartirish mumkin. | Регион можно менять раз в 30 дней. |
| `error.code.region_revert_unavailable` | Hudud o'zgarishini endi bekor qilib bo'lmaydi: 10 daqiqadan ko'proq o'tdi yoki u allaqachon bekor qilingan. | Отменить смену региона уже нельзя: прошло больше 10 минут или она уже отменена. |
| `error.code.pro_emoji_pro_required` | Ism yonidagi emoji — Pro'da. | Эмодзи рядом с именем — в Pro. |

## Экран «Курс» по макету 25.11.2026 (docs/14 §6.5, T7) — на проверку носителю

Вкладка «Курс» открывает курс ученика: шапка «Мой курс», карточка «120 / 1000 слов · 12%», плоский список уроков с тонкими
заголовками модулей («Модуль 2 · Еда», «1 из 5 уроков»). Ключи `course.learn`, `course.learn_lesson`, `course.module_of`,
`course.module_prev`, `course.module_next`, `course.modules`, `course.to_current` удалены (лист модулей и стрелки между модулями
убраны; кнопка урока теперь «Начать урок» / «Продолжить»).

Проверить: `course.repeat` — подпись у пройденного урока со строчной буквы («takrorlash» = «повторить»); `course.after_lesson` —
«{number}-darsdan keyin» (после урока N); `course.words_of` идёт после числа: «120 / 1000 ta so'z».

### Mini App (`resources/twa/src/i18n/uz.ts`)

| Ключ | uz | ru |
|---|---|---|
| `course.my_course` | Mening kursim | Мой курс |
| `course.all_courses` | Barcha kurslar | Все курсы |
| `course.lessons` | Darslar | Уроки |
| `course.words_of.one` | / {total} ta so'z | / {total} слова |
| `course.words_of.few` | _(в uz этой формы нет — используется `other`)_ | / {total} слов |
| `course.words_of.many` | _(в uz этой формы нет — используется `other`)_ | / {total} слов |
| `course.words_of.other` | / {total} ta so'z | / {total} слова |
| `course.module_lessons.one` | {total} ta darsdan {done} tasi | {done} из {total} урока |
| `course.module_lessons.few` | _(в uz этой формы нет — используется `other`)_ | {done} из {total} уроков |
| `course.module_lessons.many` | _(в uz этой формы нет — используется `other`)_ | {done} из {total} уроков |
| `course.module_lessons.other` | {total} ta darsdan {done} tasi | {done} из {total} урока |
| `course.new_words.one` | {count} ta yangi so'z | {count} новое слово |
| `course.new_words.few` | _(в uz этой формы нет — используется `other`)_ | {count} новых слова |
| `course.new_words.many` | _(в uz этой формы нет — используется `other`)_ | {count} новых слов |
| `course.new_words.other` | {count} ta yangi so'z | {count} новых слова |
| `course.repeat` | takrorlash | повторить |
| `course.after_lesson` | {number}-darsdan keyin | после урока {number} |
| `course.start_lesson` | Darsni boshlash | Начать урок |
| `course.continue_lesson` | Davom etish | Продолжить |

## Выпуск 1 · экраны занятия по макету 25.11 (Question, Feedback) — на проверку носителю

### Mini App (`resources/twa/src/i18n/uz.ts`)

Шапка занятия — «3 из 8» и пилюля режима; формулировки заданий приведены к одному стилю («Выберите…», «Напишите…»); под примером
после ошибки — строка о том, вернётся ли слово. Прошу проверить: естественно ли «8 tadan 3 ta» в маленьком счётчике шапки и «qaytadi»
для «вернётся» (о слове в уроке).

| Ключ | uz | ru |
|---|---|---|
| `training.progress.counter` | {total} tadan {done} ta | {done} из {total} (счётчик в шапке занятия: «3 из 8») |
| `exercise.miss.returns_lesson` | So'z shu darsda yana qaytadi. | Слово вернётся ещё раз в этом уроке. (после ошибки в уроке) |
| `exercise.miss.returns_round` | So'z shu raundda yana qaytadi. | Слово вернётся ещё раз в этом раунде. (после ошибки в ежедневном раунде / раунде трудных слов) |
| `exercise.miss.neutral` | To'g'ri javobni eslab qoling. | Запомните правильный ответ. (после ошибки, когда слово в этом занятии может не вернуться) |
| `exercise.meaning.title` | So'zning tarjimasini tanlang | Выберите перевод слова (было «Bu so'z nimani anglatadi?» / «Что значит это слово?») |
| `exercise.audio.title` | Tinglang va tarjimasini tanlang | Послушайте и выберите перевод (было «Nimani eshitdingiz?» / «Что вы услышали?») |
| `exercise.pretest.title` | So'zni bilsangiz, tarjimasini tanlang | Выберите перевод, если знаете слово (было «Bu so'zni bilasizmi?» / «Знаете это слово?») |

## Выпуск 1 · напоминание бота после урока (docs/31 §5б) — на проверку носителю

### Бот (`lang/uz/reminders.php`, `lang/uz/buttons.php`)

Через 45 минут после урока с новыми словами, если ученик не сыграл: предложение закрепить слова в игре «Пары на время» (название
игры — как в Mini App, `practice.mode.pairs_timed.title`). Об очках текст не говорит. Прошу проверить: «mustahkamlang» (закрепите) и
«esda qoladi» (запомнится).

| Ключ | uz | ru |
|---|---|---|
| `reminders.lesson_nudge.text` | «:lesson» darsi tugadi: :count ta yangi so'z. Ularni «Vaqtga juftlar» o'yinida mustahkamlang — bir daqiqa, o'yin uchun 20 tagacha reyting bali. | Урок «:lesson» пройден: :count новое слово. Закрепите его в игре «Пары на время» — одна минута, до 20 баллов рейтинга за игру.\|… :count новых слова. Закрепите их …\|… :count новых слов. Закрепите их … |
| `reminders.lesson_nudge.text_untitled` | Dars tugadi: :count ta yangi so'z. Ularni «Vaqtga juftlar» o'yinida mustahkamlang — bir daqiqa, o'yin uchun 20 tagacha reyting bali. | Урок пройден: :count новое слово. … (то же без названия урока) |
| `buttons.lesson_game` | 🎮 O'yinda mustahkamlash | 🎮 Закрепить в игре |

Подвал «Eslatma vaqtini o'zgartirish yoki eslatmalarni o'chirish uchun /settings buyrug'ini yuboring.» — тот же, что у остальных напоминаний.

## Выпуск 1 · «Урок пройден: что дальше» и «Игры со словами» по макету 25.11 (docs/31 §5б, T6) — на проверку носителю

### Mini App (`resources/twa/src/i18n/uz.ts`)

Цепочка дня «урок → тренировка → игра»: после урока — «Начать тренировку» (закрепление слов урока) и «Или сыграйте: пары на время»,
после тренировки — «Играть». Тренировка-закрепление не даёт баллов лиги и не двигает цель дня — текст об этом честный. Прошу
проверить: «2-qadam (3 tadan)» для «Шаг 2 из 3», «mustahkamlash» для «закрепление», «Vaqtga juftlar» в строке игры.

| Ключ | uz | ru |
|---|---|---|
| `finished.lesson.title` | Dars tugadi! | Урок пройден! |
| `finished.lesson.new_words.one` | {count} ta yangi so'z | {count} новое слово |
| `finished.lesson.new_words.other` | {count} ta yangi so'z | {count} новых слова (5 новых слов) |
| `finished.stats.of` | {total} tadan {done} ta | {done} из {total} (число на плитке итога: «7 из 8») |
| `finished.stats.correct_answers` | to'g'ri javob | верных ответов (подпись под «7 из 8») |
| `finished.stats.new_words` | yangi so'z | новых слов (подпись под «+5») |
| `finished.stats.league_points` | liga bali | баллов лиги (подпись под «+56») |
| `finished.goal_line` | Kunlik maqsad · {done} / {target} | Цель дня · {done} / {target} |
| `finished.goal_left` | yana {count} ta | ещё {count} (сколько осталось до цели) |
| `finished.next.title` | Keyingi qadam | Что дальше |
| `finished.next.training_title` | So'zlarni mashqda mustahkamlang | Закрепите слова в тренировке |
| `finished.next.training_text` | So'zlarni darhol takrorlasangiz, ular yaxshiroq esda qoladi. | Слова запоминаются лучше, если повторить их сразу. (дальше — «5 ta yangi so'z.») |
| `finished.next.training_start` | Mashqni boshlash | Начать тренировку |
| `finished.next.game_text` | So'z va tarjimasini rekorddan tezroq juftlang — shu dars so'zlarida. | Соедините слово и перевод быстрее рекорда — на словах этого урока. |
| `finished.next.play` | O'ynash | Играть |
| `finished.next.game_line` | Yoki o'ynang: vaqtga juftlar | Или сыграйте: пары на время |
| `finished.next.game_sub` | Dars so'zlari | Слова урока |
| `finished.lesson_review.title` | So'zlar mustahkamlandi | Слова закреплены (итог тренировки-закрепления) |
| `finished.lesson_review.won` | so'z mustahkamlandi | слов закреплено (подпись под «5 из 6») |
| `finished.lesson_review.first_try` | birinchi urinishda | с первой попытки |
| `error.code.lesson_review_unavailable` | Dars so'zlari bo'yicha mashq hozir mavjud emas. | Тренировка по словам урока сейчас недоступна. |
| `error.lesson_review.disabled` | Dars so'zlari bo'yicha mashq hozir mavjud emas. | Тренировка по словам урока сейчас недоступна. |
| `error.lesson_review.no_new_words` | Bugun bu darsda yangi so'zlar bo'lmadi — mustahkamlash uchun hozircha hech narsa yo'q. | Новых слов этого урока сегодня не было — закреплять пока нечего. |
| `error.lesson_review.no_objective_exercise` | Bu dars so'zlari uchun hozircha mos topshiriqlar yo'q. | Для слов этого урока пока нет подходящих заданий. |
| `practice.hub.games_title` | So'z o'yinlari | Игры со словами |
| `practice.hub.learned.one` | {count} ta o'rganilgan so'zda o'ynang | Играйте на {count} выученном слове |
| `practice.hub.learned.other` | {count} ta o'rganilgan so'zda o'ynang | Играйте на {count} выученных словах |
| `practice.hub.learned_unknown` | Allaqachon o'rgangan so'zlaringizda o'ynang | Играйте на словах, которые уже учили |
| `practice.hub.step.text` | So'z va tarjimasini rekorddan tezroq juftlang. «{lesson}» darsi so'zlari, taxminan {minutes} daqiqa. | Соедините слово и перевод быстрее рекорда. Слова из урока «{lesson}», около {minutes} мин. |
| `practice.hub.step.text_plain` | So'z va tarjimasini rekorddan tezroq juftlang. Shu dars so'zlari, taxminan {minutes} daqiqa. | Соедините слово и перевод быстрее рекорда. Слова этого урока, около {minutes} мин. |
| `practice.hub.step.play` | O'ynash | Играть |
| `practice.hub.caravan.title` | Kunlik karvon | Караван дня |
| `practice.hub.caravan.text` | Kurs so'zlari bo'ylab sayohat | Путешествие по словам курса |
| `practice.hub.all_modes` | Barcha o'yinlar | Все игры (было «Barcha mashqlar» / «Все режимы») |
| `practice.hub.battle.title` | Do'st bilan bellashuv | Баттл с другом (было «Yakkama-yakka bellashuv» / «Баттл 1 на 1») |

## Экран «Bugun» по макету 25.11.2026 и лист пробного Pro (W3) — на проверку носителю

### TWA (`resources/twa/src/i18n/uz.ts`)

Большая карточка шага плана дня (урок → mashq (закрепление урока) → игра «Vaqtga juftliklar»), карточка «Bugungi reja» с тремя шагами, цель дня, плитки «Takrorlash» / «So'z o'yinlari». Закрепление не даёт баллов лиги — в тексте только «mustahkamlang». Разовый лист пробного Pro: дни и дата — из API, бренд подставляется (`{brand}`). Прошу проверить: «Mashq» для «Тренировка» (шаг 2) и «{total} qadamdan {step}-qadam» для «шаг N из M».

| Ключ | uz | ru |
|---|---|---|
| `today.hero.lesson_eyebrow` | {level} · {number}-dars | {level} · урок {number} |
| `today.hero.lesson_eyebrow_plain` | {number}-dars | Урок {number} |
| `today.hero.new_words` | {count} ta yangi so'z | {count} новых слов |
| `today.hero.lesson_start` | Darsni boshlash | Начать урок |
| `today.hero.lesson_done` | Dars o'tildi | Урок пройден |
| `today.hero.lesson_done_named` | «{title}» darsi o'tildi | Урок «{title}» пройден |
| `today.hero.training_title` | Mashq | Тренировка |
| `today.hero.training_text` | {count} ta so'zni mustahkamlang | Закрепите {count} слов |
| `today.hero.training_start` | Mashqni boshlash | Начать тренировку |
| `today.hero.continue` | Davom ettirish | Продолжить |
| `today.hero.game_title` | Vaqtga juftliklar | Пары на время |
| `today.hero.game_text` | Shu dars so'zlari bilan o'yin | Игра на словах этого урока |
| `today.hero.play` | O'ynash | Играть |
| `today.hero.done_title` | Bugungi reja bajarildi | План на сегодня выполнен |
| `today.hero.done_text` | Yangi dars — ertaga. Takrorlash va o'yinlar doim ochiq | Новый урок — завтра. Повторение и игры доступны всегда |
| `today.hero.review` | {count} ta so'zni takrorlash | Повторить {count} слов |
| `today.steps.title` | Bugungi reja | План на сегодня |
| `today.steps.counter` | {total} qadamdan {step}-qadam | шаг {step} из {total} |
| `today.steps.all_done` | hammasi bajarildi | всё сделано |
| `today.steps.lesson` | Dars | Урок |
| `today.steps.training` | Mashq | Тренировка |
| `today.steps.training_note` | mustahkamlash | закрепить |
| `today.steps.game` | O'yin | Игра |
| `today.steps.game_note` | vaqtga juftliklar | пары на время |
| `today.steps.state.done` | bajarildi | сделано (для экранного диктора) |
| `today.steps.state.current` | hozir | сейчас (для экранного диктора) |
| `today.steps.state.upcoming` | navbatda | впереди (для экранного диктора) |
| `today.goal.count` | {done} / {count} ta so'z | {done} / {count} слов |
| `today.goal.more` | yana {count} ta so'z | ещё {count} слов |
| `today.tiles.review` | Takrorlash | Повторение |
| `today.tiles.review_ready` | {count} ta so'z tayyor | {count} слов готовы |
| `today.tiles.review_none` | Hozircha yo'q | Пока нечего |
| `today.tiles.review_continue` | Davom ettirish | Продолжить |
| `today.tiles.games_note` | Juftliklarni toping | Найдите пары |
| `today.tiles.games_step` | Bugungi {step}-qadam | Шаг {step} на сегодня |
| `trialSheet.label` | Pro sinov muddati | Пробный Pro (название листа для экранного диктора) |
| `trialSheet.badge` | {brand} Pro | {brand} Pro |
| `trialSheet.title` | {count} kunlik Pro — {date} gacha | Pro на {count} дней — до {date} |
| `trialSheet.text` | Sinov muddati boshlandi: Pro'ning barcha imkoniyatlari ochiq. Hech narsa to'lash shart emas. | Пробный период уже идёт: всё, что даёт Pro, открыто. Платить ничего не нужно. |
| `trialSheet.ok` | Tushunarli | Понятно |
| `trialSheet.more` | Pro haqida batafsil | Подробнее о Pro |

## Поделиться через бота (`share.php`, выпуск 1)

| Ключ | uz | ru |
|---|---|---|
| `share.button.start` | 🚀 O'rganishni boshlash | 🚀 Начать изучение |
| `share.button.add_friend` | 🤝 Do'st bo'lish | 🤝 Добавить в друзья |
| `share.caption.achievement` | 🏆 Men Muhrla'da «:title» yutug'ini oldim! Telegramda ingliz tilini o'rganamiz. | 🏆 Я получил(а) достижение «:title» в Muhrla! Учим английский прямо в Telegram. |
| `share.caption.invite` | Muhrla'da ingliz tilini o'rganyapman — qo'shiling, birinchi :trial Pro bepul! | Учу английский в Muhrla — присоединяйся, первые :trial Pro бесплатно! |
| `share.caption.invite_plain` | Muhrla'da ingliz tilini o'rganyapman — qo'shiling! | Учу английский в Muhrla — присоединяйся! |
| `share.caption.friend_invite` | Muhrla'da do'st bo'laylik: seriyalarni solishtiramiz va musobaqa qilamiz! | Давай дружить в Muhrla: сравним серии и устроим вызов! |
| `share.caption.game_city` | Men Muhrla'ning «Karvon» o'yinida yetib keldim: :city! Telegramda ingliz tilini o'rganamiz. | 🐪 Я дошёл(дошла) до :city в игре «Караван» в Muhrla! Учим английский прямо в Telegram. |
| `share.title.achievement` | «:title» yutug'i | Достижение «:title» |
| `share.title.invite` | Muhrla'ga taklif qilish | Пригласить в Muhrla |
| `share.title.friend_invite` | Muhrla'da do'st bo'lish | Добавить в друзья в Muhrla |
| `share.title.game_city` | Men yetib keldim: :city | Я дошёл до :city |

## Лига, профиль и подписка по макетам 2026-11-25 (выпуск 1, T9)

Экраны «Лига», «Профиль» и «Подписка Pro» переделаны по макетам `docs/design/2026-11-25-redesign/` (League, Profile, Pro). На экране
лиги баллы теперь «ball» (`league.score`, как в рейтинге месяца), а не «ochko»; `league.rules` выше обновлена («Ballar:»).
`league.points` («ochko») удалён: строка лиги экрана «Bugun» тоже пишет «ball» (`league.score`, см. раздел ниже). Носителю проверить:
естественно ли звучат заголовки-вопросы блока «Как подняться выше» и не короче ли сказать «Kun rejasiga» иначе.

| Ключ | uz | ru |
|---|---|---|
| `league.score.one/other` | {count} ball | {count} балл / балла / баллов |
| `league.weekly_title` | Haftalik liga | Недельная лига |
| `league.to_next_short` | {rank}-o'ringacha | до {rank}-го места |
| `league.climb.title` | Qanday qilib yuqoriga chiqish mumkin | Как подняться выше |
| `league.climb.title_first` | Birinchi o'rinni qanday saqlab qolish mumkin | Как удержать первое место |
| `league.climb.title_join` | Ligaga qanday kirish mumkin | Как попасть в лигу |
| `league.climb.points` | Ballarni darslar va takrorlashlar beradi | Баллы дают уроки и повторения |
| `league.climb.points_caravan` | Ballarni darslar, takrorlashlar va «Karvon» beradi | Баллы дают уроки, повторения и «Караван» |
| `league.climb.link` | Kun rejasiga | К плану дня |
| `profile.more` | Boshqa | Ещё |
| `profile.pro_emoji` | Pro emojisi | Эмодзи Pro |
| `profile.pro_emoji.none` | tanlanmagan | не выбран |
| `profile.pro_emoji.locked` | Pro'da | в Pro |
| `billing.period.chosen` | tanlangan | выбрано |
| `billing.benefit.pro_emoji` | Ism yonidagi emoji | Эмодзи у имени |
| `billing.benefit.pro_emoji.note` | ismingiz yonida o'zingiz tanlagan belgi | свой символ рядом с вашим именем |

## Выпуск 1 · правки по ревью Mini App: «Mashq», шаги плана, лига (25.11.2026) — на проверку носителю

Режим закрепления урока везде называется одним словом «Mashq» (ru «Тренировка»), «Takrorlash» — только ежедневное повторение: шапка
занятия, подпись на итоге и пояснение под ним. Счётчики «N-qadam (M tadan)» берут N и M из плана дня (без закрепления — «2-qadam (2 tadan)»);
без плана под рукой — только «Hozir tavsiya qilamiz». «Yangi dars — ertaga» на экране «Bugun» — только когда исчерпан дневной лимит
Free; иначе нейтральная строка и кнопка «Keyingi dars». `league.points` («ochko») удалён — баллы лиги везде «ball» (`league.score`).
Старые строки этих ключей в разделах выше убраны. Носителю проверить: естественно ли «Dars mashqi» и «{step}-qadam ({total} tadan)».

| Ключ | uz | ru |
|---|---|---|
| `training.lesson_review_header` | Mashq · {lesson} | Тренировка · {lesson} (шапка занятия и подпись итога; `{lesson}` — «2-modul · 4-dars · …» или название урока) |
| `training.lesson_review_header_plain` | Dars mashqi | Тренировка урока (то же, когда урок неизвестен) |
| `finished.lesson_review.note` | Bu mashq: takrorlash jadvali, kunlik maqsad va liga ballari o'zgarmaydi. | Это тренировка: расписание повторений, цель дня и баллы лиги не меняются. |
| `finished.next.step` | {step}-qadam ({total} tadan) · hozir tavsiya qilamiz | Шаг {step} из {total} · советуем сейчас (вместо `finished.next.step2` / `step3`) |
| `finished.next.now` | Hozir tavsiya qilamiz | Советуем сейчас (то же без плана дня) |
| `practice.hub.step.eyebrow` | {step}-qadam ({total} tadan) · hozir tavsiya qilamiz | Шаг {step} из {total} · советуем сейчас |
| `practice.hub.step.now` | Hozir tavsiya qilamiz | Советуем сейчас (карточка игры урока без плана дня: открыта из бота) |
| `today.hero.done_text_open` | Takrorlash va o'yinlar doim ochiq | Повторение и игры доступны всегда (план выполнен, лимит новых слов не исчерпан) |
| `today.hero.next_lesson` | Keyingi dars | Следующий урок (вторичная кнопка выполненного плана) |

## Выпуск 2 · достижение «Долгая память» `long_recall_25` (docs/32 §8.4, 26.11.2026) — на проверку носителю

Достижение за 25 слов, вспомненных после перерыва в неделю и больше (длинный повтор). Текст попадает и на PNG-карточку: заголовок — до двух строк, описание — до трёх (проверяет `ShareCardTextsTest`). Носителю проверить: естественно ли «Uzoq xotira» как название и «esga olindi» (вспомнено) в описании.

| Ключ | uz | ru |
|---|---|---|
| `achievements.items.long_recall_25.title` | Uzoq xotira | Долгая память |
| `achievements.items.long_recall_25.description` | 25 ta so'z bir hafta va undan ko'p tanaffusdan keyin esga olindi | 25 слов вспомнено после перерыва в неделю и больше |

## Выпуск 2 · очки за слова v2 в Mini App: «Сегодня N из 100», чип ответа, финиш, неделя и месяц Free / Pro (docs/32 §8, S13, 26.11.2026) — на проверку носителю

Термин один во всём приложении — «ball» (ru «балл»), как у баллов лиги (`league.score`). Числа (баллы, потолок дня, места) приходят с сервера; «5» лучших дней — число сервера (`best_days` в `GET /league`), у старого сервера — константа приложения (`WEEK_BEST_DAYS`). «Free» и «Pro» — названия таблиц, не переводятся. Носителю проверить: естественно ли «Bugungi maksimum», «uzoq: {count}» (сокращение «долгих повторений» в строке таблицы), «ball olgan kunlari» и «bellashyapsiz».

| Ключ | uz | ru |
|---|---|---|
| `score.today.title` | Bugungi ballar | Баллы сегодня (заголовок карточки «Сегодня N из 100») |
| `score.today.count` | {points} / {count} ball | {points} / {count} баллов (`count` — потолок дня из API) |
| `score.today.more` | yana {count} ball | ещё {count} баллов (сколько осталось до потолка) |
| `score.today.max` | Bugungi maksimum | Максимум на сегодня |
| `score.today.capped` | Bugun boshqa ball berilmaydi — so'zlar baribir o'rganiladi | На сегодня баллов больше не будет — слова всё равно учатся (карточка и занятие) |
| `score.today.day_ends` | Yangi ballar soat {time} dan boshlab | Новые баллы — с {time} (начало следующего рейтингового дня) |
| `score.today.month` | Oylik reytingga: {points} | В рейтинг месяца: {points} |
| `score.today.week_capped` | Haftalik reytingga bugun maksimum, oylik reytingga yana {points} | В недельный рейтинг на сегодня максимум, в рейтинг месяца ещё {points} (у месяца свой остаток дня) |
| `score.today.week_capped_month_open` | Haftalik reytingga bugun maksimum, oylik reytingga ballar hali qo'shiladi | В недельный рейтинг на сегодня максимум, в рейтинг месяца баллы ещё идут (месяц без потолка дня) |
| `score.today.words` | So'zlar {points} / {cap} · yangi {new} · takrorlash {review} | Слова {points} из {cap} · новые {new} · повторения {review} |
| `score.today.games` | O'yinlar {points} / {max} · o'yin {used} / {limit} | Игры {points} из {max} · игр {used} из {limit} |
| `score.totals.week` | Hafta | Неделя |
| `score.totals.month` | Oy | Месяц |
| `score.totals.all_time` | Barcha vaqt | Всё время |
| `score.totals.help` | Bu raqamlar qanday hisoblanadi | Как считаются эти числа |
| `score.totals.month_v1` | Bu oy eski qoidalar bo'yicha hisoblanadi — yangilari {date} dan boshlanadi | Этот месяц считается по прежним правилам — новые начнутся с {date} |
| `score.totals.month_v1_plain` | Bu oy eski qoidalar bo'yicha hisoblanadi | Этот месяц считается по прежним правилам |
| `score.totals.all_time_since` | {date} dan beri hisoblanadi | Считается с {date} |
| `score.explain.week` | Hafta: dushanbadan boshlab barcha 7 kun ballari. O'rin — ligadagi guruhingiz ichida; dushanba kuni eng yaxshilar yuqoriga ko'tariladi. | Неделя: баллы с понедельника, все 7 дней. Место — среди вашей группы в лиге; в понедельник лучшие поднимаются выше. |
| `score.explain.month` | Oy: oyning 1-kunidan boshlab ballar. O'rin — barcha {category} o'quvchilar orasida; eng yaxshilar sovrin olishi mumkin. | Месяц: баллы с 1-го числа. Место — среди всех учеников {category}; лучшие могут получить приз. |
| `score.explain.all_time` | Barcha vaqt: {date} dan — yangi qoidalar boshlangan kundan. Bu sanagacha olingan ballar bu yerga kirmaydi. | За всё время: баллы с {date} — с запуска новых правил. Баллы до этой даты сюда не входят. |
| `score.explain.why` | Nima uchun raqamlar farq qiladi? Hafta dushanbadan, oy 1-kundan boshlanadi; o'rin esa raqiblarga bog'liq: haftada — guruhingiz, oyda — barcha o'quvchilar. | Почему числа разные? Неделя начинается в понедельник, месяц — 1-го числа, а место зависит от соперников: в неделе это ваша группа, в месяце — все ученики. |
| `score.practice.credited` | +{points} reyting bali | +{points} баллов рейтинга |
| `score.practice.left` | bugun hisobga olinadigan o'yinlardan {left} ta qoldi | оплачиваемых игр сегодня осталось {left} |
| `score.practice.limit` | Bugungi hisobga olinadigan o'yinlar limiti tugadi — o'yin ballsiz | Лимит оплачиваемых игр на сегодня исчерпан — игра без баллов |
| `score.practice.nothing` | Birinchi urinishda to'g'ri javob yo'q — ball yo'q | Верных с первой попытки нет — баллов нет |
| `score.practice.unpaid` | Xatolarni takrorlash va tugallanmagan o'yin ball bermaydi | Повтор ошибок и незавершённая игра баллов не дают |
| `score.practice.not_counted` | Reyting ballari — eski qoidalar bo'yicha | Баллы рейтинга — по прежним правилам |
| `practice.hub.paid_games` | Bugun hisobga olinadigan o'yinlar: {used} / {limit} | Зачётных игр сегодня: {used} из {limit} |
| `finished.score.lesson_hint` | Yangi so'zlar uchun ballar — Mashqda: har biri uchun +2 | Баллы за новые слова — в Тренировке: +2 за каждое |
| `league.rules_v2.best_days_all` | Hafta hisobiga haftaning barcha kunlari kiradi. Ballar teng bo'lsa, uzoq takrorlashlari ko'proq, so'ng ball olgan kunlari ko'proq bo'lgan yuqorida turadi. | В зачёт недели идут все дни недели. При равных баллах выше тот, у кого больше долгих повторений, затем — дней с баллами. |
| `score.category.free` | Free | Free (таблица) |
| `score.category.pro` | Pro | Pro (таблица) |
| `score.chip_label` | Berildi: {points} | Начислено: {points} (подпись чипа «+3» для экранного диктора) |
| `finished.score.week` | haftalik reytingga +{count} | в недельный рейтинг +{count} |
| `finished.score.month` | oylik reytingga +{count} | в месяц +{count} |
| `finished.score.both` | haftalik va oylik reytingga +{count} | в неделю и месяц +{count} |
| `finished.score.capped` | {count} ball kunlik limitlardan oshgani uchun hisoblanmadi | {count} баллов сверх дневных лимитов не засчитаны (потолок дня и лимиты штук: новых слов, повторений) |
| `finished.score.today` | Bugun: {count} | Сегодня: {count} |
| `league.category` | {category} guruhi | Группа {category} |
| `league.shared_first` | Siz birinchi o'rinni boshqalar bilan bo'lishyapsiz | Вы делите первое место |
| `league.to_next_above` | yuqoridagi o'ringacha | до места выше (над строкой «N баллов», когда места выше нет среди строк) |
| `league.last.unranked` | {tier}: hisobdan tashqari, {points} | {tier}: вне зачёта, {points} (прошлая неделя ученика вне рангов: отказ от лиг, блокировка) |
| `league.row.days` | {count} kun | {count} дн. (дни с баллами в строке таблицы) |
| `league.row.long` | uzoq: {count} | долгих: {count} (долгие повторения в строке таблицы) |
| `league.rules_v2` | Guruhlar {capacity} kishigacha. Top-{promote} yuqoriga ko'tariladi, oxirgi {demote} tasi pastga tushadi. | Группы до {capacity} человек. Топ-{promote} переходят выше, последние {demote} — ниже. |
| `league.rules_v2.points` | Ballarni darslar va takrorlashlar beradi: yangi so'z, o'z vaqtidagi takrorlash va uzoq takrorlash (bir hafta va undan ko'proq tanaffusdan keyin). Bitta so'z uchun kuniga bir martadan ko'p emas, kunning chegarasi bor. | Баллы дают уроки и повторения: новое слово, повторение в срок и долгое повторение (через неделю и больше). За одно слово — не чаще раза в день, у дня есть потолок. |
| `league.rules_v2.points_caravan` | Ballarni darslar, takrorlashlar va «Karvon» beradi: … (как выше) | Баллы дают уроки, повторения и «Караван»: … (то же, когда игра открыта) |
| `league.rules_v2.best_days` | Hafta hisobiga eng yaxshi {days} kun kiradi. Ballar teng bo'lsa, uzoq takrorlashlari ko'proq, so'ng ball olgan kunlari ko'proq bo'lgan yuqorida turadi. | В зачёт недели идут {days} лучших дней. При равных баллах выше тот, у кого больше долгих повторений, затем — дней с баллами. |
| `month.category_switch` | Oylik jadval | Таблица месяца (подпись переключателя Free / Pro) |
| `month.read_only` | Bu {category} jadvali. Siz {mine} jadvalida bellashyapsiz. | Это таблица {category}. Вы соревнуетесь в таблице {mine}. |
| `month.prizes_category` | Sovrinlar · {category} | Призы · {category} |
| `month.next_gap_plain` | Yuqoridagi o'ringacha — {points} | До места выше — {points} (участника выше нет среди показанных строк) |
| `month.long_words` | Uzoq takrorlashlar: {count} | Долгих повторений: {count} |
| `month.more` | Yana ko'rsatish | Показать ещё |
| `month.neighbours` | Sizga yaqinlar | Рядом с вами (подпись группы соседей) |
| `month.rules_points_v2` | Ballar haftalik ligadagi kabi: yangi so'zlar va takrorlashlar uchun. Free va Pro alohida jadvallarda bellashadi, har birining o'z sovrinlari bor. | Баллы те же, что в недельной лиге: за новые слова и повторения. Free и Pro соревнуются в отдельных таблицах, у каждой свои призы. |

## Выпуск 4 · опросы в боте: кнопки и ответы на нажатие (docs/35 O3, O5) — на проверку носителю

### Бот (`lang/uz/polls.php`)

Кнопка под опросом с несколькими ответами (отмеченные варианты уходят после неё) и тексты после нажатия. После ответа ученик видит
только «Rahmat» — без своего ответа. `thanks` заменяет подпись под вопросом; `closed` и `unavailable` — всплывающие окна (alert);
`empty`, `limit`, `locked` — короткие уведомления вверху чата. `:max` — число («2»). Прошу проверить «so'rovnoma» (опрос) и
«yakunlandi» (завершён).

| Ключ | uz | ru |
|---|---|---|
| `polls.submit` | ✅ Yuborish | ✅ Отправить |
| `polls.change` | ✏️ Javobni o'zgartirish | ✏️ Изменить ответ |
| `polls.thanks` | ✅ Rahmat! Javobingiz qabul qilindi. | ✅ Спасибо! Ответ принят. |
| `polls.closed` | So'rovnoma yakunlandi. | Опрос завершён. |
| `polls.unavailable` | So'rovnoma mavjud emas. | Опрос недоступен. |
| `polls.empty` | Kamida bitta variantni tanlang. | Выберите хотя бы один вариант. |
| `polls.limit` | Ko'pi bilan :max ta variant tanlash mumkin. | Можно выбрать не больше :max. |
| `polls.locked` | Javob allaqachon qabul qilingan, uni o'zgartirib bo'lmaydi. | Ответ уже принят, изменить его нельзя. |

## Выпуск 2 · картинка победителя месяца (docs/36 A5) и напоминание следующего дня про баллы (docs/31 §5б) — на проверку носителю

### Бот (`lang/uz/leagues.php`, `lang/uz/reminders.php`, `lang/uz/buttons.php`)

Картинка победителя месяца (её пересылают; имени ученика на ней нет): метка над заголовком (на картинке — заглавными), заголовок с местом,
описание с месяцем и баллами. `:month` — «2026-yil oktyabr» (`leagues.month.label`), `:points` — «900 ball». Напоминание следующего дня
заменяет обычное «пора повторить» в день после урока, когда слова урока пришли на повторение и баллы считаются. Прошу проверить
«o'z vaqtida takrorlash» (повторение в срок) и «reyting ballari» (баллы рейтинга).

| Ключ | uz | ru |
|---|---|---|
| `leagues.month.card.label` | Oy reytingi | Рейтинг месяца |
| `leagues.month.card.label_category` | Oy reytingi · :category | Рейтинг месяца · :category (Free / Pro) |
| `leagues.month.card.category.free` | Free | Free |
| `leagues.month.card.category.pro` | Pro | Pro |
| `leagues.month.card.title` | :place-o'rin | :place место |
| `leagues.month.card.description` | :month reytingida — :points | в рейтинге за :month — :points |
| `reminders.score_due` | Kechagi dars so'zlarini takrorlash vaqti keldi. Ularni bugun takrorlang: o'z vaqtida takrorlash uchun reyting ballari beriladi. | Слова вчерашнего урока пришли на повторение. Повторите их сегодня: за повторение в срок начисляются баллы рейтинга. |
| `reminders.quiz.lead.score_due` | Kechagi dars so'zlarini takrorlash vaqti keldi — o'z vaqtida takrorlash uchun ball beriladi. Birinchisidan shu yerning o'zida boshlaymiz. | Слова вчерашнего урока пришли на повторение — за повторение в срок начисляются баллы. Начнём с одного прямо здесь. |
| `buttons.review_words` | 🔁 So'zlarni takrorlash | 🔁 Повторить слова |

Подвал `reminders.score_due` «Eslatma vaqtini o'zgartirish yoki eslatmalarni o'chirish uchun /settings buyrug'ini yuboring.» — тот же, что у остальных напоминаний.

## Выпуск 3 · «За всё время» и рейтинг региона в Mini App (docs/35 R8, docs/32 S13b, 25.11.2026) — на проверку носителю

Термины прежние: «ball» (балл), «hudud» (регион; с 26.11.2026 — «viloyat», см. начало документа), «jadval» (таблица), «bellashyapsiz». Числа (баллы, места, участники, порог региона) — с сервера; названия регионов приходят с сервера на языке интерфейса. «Free» и «Pro» не переводятся. Носителю проверить: естественно ли «Barcha vaqt» как название вкладки (рус. «За всё время»), «{date} dan beri hisoblanadi» и «{count} tadan {participants} ishtirokchi bor» (рус. «пока 3 из 5 участников»).

| Ключ | uz | ru |
|---|---|---|
| `alltime.tab` | Barcha vaqt | За всё время (сегмент вкладки «Лига») |
| `alltime.title` | Barcha vaqt reytingi | Рейтинг за всё время |
| `alltime.counted_since` | {date} dan beri hisoblanadi | Считается с {date} |
| `alltime.category_switch` | Barcha vaqt jadvali | Таблица за всё время (подпись переключателя Free / Pro) |
| `alltime.my_total` | Barcha vaqtdagi ballarim: {points} | Мои баллы за всё время: {points} |
| `alltime.my_total_split` | Barcha vaqtdagi ballarim: {points} (Free {free} + Pro {pro}) | Мои баллы за всё время: {points} (Free {free} + Pro {pro}) |
| `alltime.start_prompt` | Shug'ullaning — ballar barcha vaqt reytingiga tushadi | Занимайтесь — баллы попадут в рейтинг за всё время |
| `alltime.no_points_category` | {category} jadvalida hozircha ballaringiz yo'q | В таблице {category} у вас пока нет баллов |
| `alltime.top` | Barcha vaqt peshqadamlari | Лучшие за всё время |
| `alltime.empty` | Hozircha hech kim ball to'plamagan | Пока никто не набрал баллов |
| `board.area_switch` | Qaysi jadval | Чья таблица (подпись переключателя «Все / Мой регион / Другой регион») |
| `board.area.all` | Hammasi | Все |
| `board.area.mine` | Mening hududim | Мой регион |
| `board.area.other` | Boshqa hudud… | Другой регион… |
| `board.region_rank` | «{name}» hududi: {rank}-o'rin | Регион «{name}»: {rank} место |
| `board.read_only_region` | Bu «{name}» hududi jadvali. Siz «{mine}» hududida bellashyapsiz. | Это таблица региона «{name}». Вы соревнуетесь в регионе «{mine}». |
| `board.read_only_region_none` | Bu «{name}» hududi jadvali. Siz hududingizni ko'rsatmagansiz. | Это таблица региона «{name}». Вы не указали свой регион. |
| `board.region_card.title` | Qatnashish uchun hududingizni ko'rsating | Укажите регион, чтобы участвовать |
| `board.below.title.one/other` | «{name}» hududida hozircha {count} tadan {participants} ishtirokchi bor | В регионе «{name}» пока {participants} из {count} участников (`count` — порог) |
| `board.below.text` | Jadval {min} ishtirokchi bo'lganda paydo bo'ladi. Do'stlaringizni taklif qiling | Таблица появится, когда участников будет {min}. Пригласите друзей |
| `board.below.invite` | Do'stlarni taklif qilish | Пригласить друзей |
| `region.sheet.view_title` | Qaysi hudud jadvali? | Таблица какого региона? (лист выбора чужого региона, без сохранения) |
| `region.sheet.view_pick` | Hududni tanlang | Выберите регион |

## Выпуск 5 · кубок друзей в группе: бот (docs/33 K6, 25.11.2026) — на проверку носителю

Сообщения в группе — на языке кубка, тосты под кнопками — на языке нажавшего. Простой текст, без HTML. Термины: «kubok» (кубок), «Do'stlar kubogi» (Кубок друзей), «raund» (раунд), «ball» (очко), «ishtirokchi» (участник), «jadval» (таблица), «daraja» (уровень). `:brand` — название продукта из конфигурации (Muhrla). Носителю проверить: порядок «:days kundan :day-kun» (рус. «День :day из :days»), «kun yakuni :time da» (рус. «сводка в :time»), «ta eng yaxshi kun hisobga olinadi» (рус. «в зачёт идут N лучших дней»).

| Ключ | uz | ru |
|---|---|---|
| `cup.photo.label` | Guruhdagi turnir | Турнир в группе |
| `cup.photo.title` | Do'stlar kubogi | Кубок друзей |
| `cup.photo.description` | :days · kuniga :tasks ta so'z · :best hisobga olinadi | :days · :tasks слов в день · в зачёт :best |
| `cup.photo.final_title` | Kubok yakunlari | Итоги кубка |
| `cup.photo.final_description` | Do'stlar kubogi · :level daraja | Кубок друзей · уровень :level |
| `cup.days` | :count kun | :count день\|:count дня\|:count дней |
| `cup.best_days` | :count ta eng yaxshi kun | :count лучший день\|:count лучших дня\|:count лучших дней |
| `cup.proposal.text` | 🏆 :brand do'stlar kubogi<br>«:group» · :level daraja<br><br>Ketma-ket :days — har kuni :tasks ta so'zdan iborat raund, har bir to'g'ri javob uchun 2 ball. :best hisobga olinadi. Bu chatdagi har kim qatnashishi mumkin.<br><br>Kubokni chat administratori e'lon qila oladi. | 🏆 Кубок друзей :brand<br>«:group» · уровень :level<br><br>:days подряд — раунд из :tasks слов в день, за верный ответ 2 очка. В зачёт идут :best. Участвовать может каждый в этом чате.<br><br>Опубликовать кубок может администратор чата. |
| `cup.card.title` | 🏆 :brand do'stlar kubogi · «:group» · :level | 🏆 Кубок друзей :brand · «:group» · :level |
| `cup.card.scheduled` | Boshlanish :start, 00:00 · yakun :end, 00:00 | Старт :start в 00:00 · финиш :end, 00:00 |
| `cup.card.running` | :days kundan :day-kun · yakun :end, 00:00 | День :day из :days · финиш :end, 00:00 |
| `cup.card.finished` | Kubok yakunlandi | Кубок завершён |
| `cup.card.canceled` | Kubok bekor qilindi | Кубок отменён |
| `cup.card.expired` | Taklif muddati o'tdi | Предложение истекло |
| `cup.card.no_players` | Kubok bekor qilindi: ikki ishtirokchi to'planmadi | Кубок отменён: не набралось двух участников |
| `cup.card.join_hint` | «Qatnashish» tugmasini bosing. Boshlash uchun kamida ikki ishtirokchi kerak. | Нажмите «Участвовать». Для старта нужно хотя бы два участника. |
| `cup.card.empty` | Hozircha hech kim ball to'plamadi. | Пока никто не набрал очков. |
| `cup.card.row` | :place. :name — :points | :place. :name — :points |
| `cup.card.left` | (chiqib ketgan) | (вышел(а)) |
| `cup.card.more` | …va yana :count | …и ещё :count |
| `cup.card.participants` | Ishtirokchilar: :count | Участников: :count |
| `cup.card.summary_at` | kun yakuni :time da | сводка в :time |
| `cup.card.bot_not_admin` | ⚠️ Bot chat administratori emas — ishtirokni tekshirib bo'lmaydi. Botni administrator qiling. | ⚠️ Бот не администратор чата — участие проверить нельзя. Сделайте бота администратором. |
| `cup.summary.title` | 📊 Do'stlar kubogi · :days kundan :day-kun yakunlari | 📊 Кубок друзей · итоги дня :day из :days |
| `cup.summary.footer` | Yakun :end, 00:00. Yangi kun raundi yarim tunda ochiladi. | Финиш :end, 00:00. Раунд нового дня откроется в полночь. |
| `cup.summary.footer_last` | Bu oxirgi kun: raundni yarim tungacha o'ynash mumkin. Yakun :end, 00:00 — undan keyin kubok natijalari. | Это последний день: раунд можно сыграть до полуночи. Финиш :end, 00:00 — после него итоги кубка. |
| `cup.final.title` | 🏆 Do'stlar kubogi yakunlandi! | 🏆 Кубок друзей завершён! |
| `cup.final.group` | «:group» · :level daraja | «:group» · уровень :level |
| `cup.final.winner` | Tabriklaymiz: :names! | Поздравляем: :names! |
| `cup.final.empty` | Hech kim ball to'plamadi. | Никто не набрал очков. |
| `cup.duel.open_any` | ⚔️ :challenger kubokning istalgan ishtirokchisini duelga chaqiradi | ⚔️ :challenger вызывает на дуэль любого участника кубка |
| `cup.duel.open_to` | ⚔️ :challenger duelga chaqiradi: :opponent | ⚔️ :challenger вызывает на дуэль: :opponent |
| `cup.duel.rated` | Hisobli duel: har kimga o'z to'g'ri javobi uchun kubok bali, :max tagacha. | Зачётная дуэль: каждому — очко кубка за свой верный ответ, до :max. |
| `cup.duel.friendly` | O'rtoqlik o'yini: kubok ballarisiz. | Товарищеский матч: без очков кубка. |
| `cup.duel.until` | Chaqiruv :time gacha amal qiladi. | Вызов действует до :time. |
| `cup.duel.playing` | ⚔️ Duel davom etmoqda: :challenger — :opponent | ⚔️ Дуэль идёт: :challenger — :opponent |
| `cup.duel.result` | ⚔️ Duel: :challenger :challenger_points : :opponent_points :opponent | ⚔️ Дуэль: :challenger :challenger_points : :opponent_points :opponent |
| `cup.duel.winner` | G'alaba: :name | Победа: :name |
| `cup.duel.draw` | Durang | Ничья |
| `cup.duel.not_counted` | Natija kubok yakunlangandan keyin keldi va hisobga olinmadi. | Результат пришёл после финиша кубка и в зачёт не вошёл. |
| `cup.duel.friendly_done` | O'rtoqlik o'yini, kubok ballarisiz. | Товарищеский матч, без очков кубка. |
| `cup.duel.fell_through` | Chaqiruv bo'lib o'tmadi. | Вызов не состоялся. |
| `cup.command.exists` | Chatda allaqachon «:group» kubogi bor. Jadval va qatnashish — quyidagi tugma orqali. | В чате уже есть кубок «:group». Таблица и участие — по кнопке ниже. |
| `cup.command.draft` | Chatda «:group» kubogining qoralamasi bor. Chat administratori uni quyidagi tugma orqali sozlab, e'lon qilishi mumkin. | В чате уже есть черновик кубка «:group». Администратор чата может настроить и опубликовать его по кнопке ниже. |
| `cup.command.material` | Hozir kubok mavjud emas: bu daraja uchun so'zlar yetarli emas. | Сейчас кубок недоступен: для уровня не хватает слов. |
| `cup.welcome.line` | 🏆 Do'stlar bilan bellashmoqchimisiz? Do'stlar kubogini yarating: shu chatning o'zida bir hafta qisqa raundlar. | 🏆 Хотите соревноваться с друзьями? Создайте кубок друзей: неделя коротких раундов прямо в этом чате. |
| `cup.toast.not_admin` | Buni faqat chat administratori qila oladi. | Это может сделать только администратор чата. |
| `cup.toast.stale` | Bu tugma endi ishlamaydi. | Эта кнопка больше не действует. |
| `cup.toast.exists` | Bu chatda allaqachon kubok bor — uning kartasini ko'ring. | В этом чате уже есть кубок — смотрите его карточку. |
| `cup.toast.published` | Kubok e'lon qilindi! | Кубок опубликован! |
| `cup.toast.canceled` | Kubok bekor qilindi. | Кубок отменён. |
| `cup.toast.bot_not_admin` | Botni chat administratori qiling. Maxsus huquqlar kerak emas. | Сделайте бота администратором чата. Особые права не нужны. |
| `cup.toast.unverifiable` | Huquqlarni tekshirib bo'lmadi, yana urinib ko'ring. | Не удалось проверить права, попробуйте ещё раз. |
| `cup.toast.material` | Bu daraja uchun hozircha so'zlar yetarli emas. | Для этого уровня пока не хватает слов. |
| `cup.toast.cooldown` | Kubokni 10 daqiqada bir marta taklif qilish mumkin. | Предложить кубок можно раз в 10 минут. |
| `cup.toast.paused` | Bu chatda kuboklar hozir mavjud emas. | Кубки в этом чате сейчас недоступны. |
| `cup.toast.failed` | Bo'lmadi. Keyinroq urinib ko'ring. | Не получилось. Попробуйте позже. |
| `buttons.cup_create` | 🏆 Do'stlar kubogini yaratish | 🏆 Создать кубок друзей |
| `buttons.cup_publish` | ✅ E'lon qilish | ✅ Опубликовать |
| `buttons.cup_setup` | ⚙️ Sozlash | ⚙️ Настроить |
| `buttons.cup_cancel` | ✖️ Bekor qilish | ✖️ Отменить |
| `buttons.cup_join` | 🏆 Qatnashish | 🏆 Участвовать |
| `buttons.cup_play` | ▶️ Bugun o'ynash | ▶️ Играть сегодня |
| `buttons.cup_table` | 📊 Jadval | 📊 Таблица |
| `buttons.cup_rules` | 📖 Qoidalar | 📖 Правила |
| `buttons.cup_final_table` | 🏆 Yakuniy jadval | 🏆 Итоговая таблица |
| `buttons.cup_open` | 🏆 Kubokni ochish | 🏆 Открыть кубок |
| `buttons.cup_duel_accept` | ⚔️ Chaqiruvni qabul qilish | ⚔️ Принять вызов |

## Выпуск 6 · дуэли кубка: личные сообщения бота (docs/33 D2, 26.11.2026) — на проверку носителю

Личное сообщение тому, кого вызвали (личный вызов), и вызвавшему, когда вызов приняли (комната матча ждёт 30 секунд). Язык — язык получателя. Простой текст. Термины — как у кубка: «duel», «chaqiruv» (вызов), «hisobli duel» (зачётная дуэль), «o'rtoqlik o'yini» (товарищеский матч). Носителю проверить: «:name … chaqiruvingizni qabul qildi» (рус. «принял(а) ваш вызов»), «30 soniya ichida kiring» (рус. «заходите в течение 30 секунд»), кнопка «Duelga» (рус. «К дуэли»).

| Ключ | uz | ru |
|---|---|---|
| `cup.duel_dm.challenged` | ⚔️ :name sizni «:group» kubogida duelga chaqirmoqda. | ⚔️ :name вызывает вас на дуэль в кубке «:group». |
| `cup.duel_dm.rated` | Hisobli duel: har bir o'z to'g'ri javobingiz uchun kubok bali. | Зачётная дуэль: очко кубка за каждый свой верный ответ. |
| `cup.duel_dm.friendly` | O'rtoqlik o'yini: kubok ballarisiz. | Товарищеский матч: без очков кубка. |
| `cup.duel_dm.accepted` | ⚔️ :name «:group» kubogidagi chaqiruvingizni qabul qildi. O'yin kutmoqda — 30 soniya ichida kiring. | ⚔️ :name принял(а) ваш вызов в кубке «:group». Матч уже ждёт — заходите в течение 30 секунд. |
| `buttons.cup_duel_open` | ⚔️ Chaqiruvni ochish | ⚔️ Открыть вызов |
| `buttons.cup_duel_play` | ⚔️ Duelga | ⚔️ К дуэли |

## Выпуск 6 · дуэли кубка: экраны Mini App (docs/33 D2, 26.11.2026) — на проверку носителю

Блок «Дуэли» на экране кубка, список дуэлей, вызов, экран вызова и ожидания. Термины — как у ЛС бота (D2): «duel», «chaqiruv» (вызов), «hisobli duel» / «Hisobli» (зачётная), «o'rtoqlik o'yini» / «O'rtoqlik» (товарищеский матч), «raqib» (соперник), «o'yin» (матч). Числа, лимиты и время — с сервера. Носителю проверить: «{name}ni chaqirasizmi?» (рус. «Вызвать {name}?» — аффикс после имени), «Kun hisobingizga» (рус. «Вам в зачёт дня»), «xonaga o'z vaqtida kirilmadi» (рус. «в комнату не зашли вовремя»), «{time} gacha» (рус. «до {time}»).

| Ключ | uz | ru |
|---|---|---|
| `cup.duel.title` | Duel | Дуэль |
| `cup.duel.off_title` | Duellar mavjud emas | Дуэли недоступны |
| `cup.duel.open_cup` | Kubokni ochish | Открыть кубок |
| `cup.duel.anybody` | Guruhning istalgan ishtirokchisi | Любой участник группы |
| `cup.duel.versus` | qarshi | против |
| `cup.duel.time_left` | Qoldi | Осталось |
| `cup.duel.waiting_hint` | Raqib chaqiruvni qabul qilishi bilan darhol o'yinga o'tasiz. Bu ekranni yopmang. | Как только соперник примет вызов, вы сразу перейдёте в матч. Не закрывайте этот экран. |
| `cup.duel.to_match_hint` | Chaqiruv qabul qilindi — o'yinga o'tyapmiz. | Вызов принят — переходим в матч. |
| `cup.duel.to_match` | O'yinga | В матч |
| `cup.duel.my_points` | Kun hisobingizga: {points} | Вам в зачёт дня: {points} |
| `cup.duel.list_title` | Kubok duellari | Дуэли кубка |
| `cup.duel.accept` | Qabul qilish | Принять |
| `cup.duel.decline` | Rad etish | Отклонить |
| `cup.duel.cancel` | Chaqiruvni bekor qilish | Отменить вызов |
| `cup.duel.challenge` | Duelga chaqirish | Вызвать на дуэль |
| `cup.duel.open_mine` | Chaqiruvimni ochish | Открыть мой вызов |
| `cup.duel.until` | {time} gacha | до {time} |
| `cup.duel.empty` | Hozircha chaqiruvlar yo'q. | Пока вызовов нет. |
| `cup.duel.group.incoming` | Menga chaqiruvlar | Вызовы мне |
| `cup.duel.group.open` | Guruhdagi hammaga chaqiruvlar | Вызовы всем в группе |
| `cup.duel.group.mine` | Mening chaqiruvim | Мой вызов |
| `cup.duel.group.today` | Bugungi duellarim | Мои дуэли сегодня |
| `cup.duel.challenges_left.one/other` | Bugun yana {count} ta chaqiruv yuborish mumkin | Сегодня можно отправить ещё {count} вызов / Сегодня можно отправить ещё {count} вызова / Сегодня можно отправить ещё {count} вызовов |
| `cup.duel.incoming_count.one/other` | Sizga {count} ta chaqiruv | {count} вызов вам / {count} вызова вам / {count} вызовов вам |
| `cup.duel.block_title` | Duellar | Дуэли |
| `cup.duel.block_waiting` | Chaqiruvingiz raqibni kutmoqda. | Ваш вызов ждёт соперника. |
| `cup.duel.block_rated` | Hisobli duel — har bir o'z to'g'ri javobingiz uchun kubok bali. Kuniga bitta. | Зачётная дуэль — очко кубка за каждый свой верный ответ. Одна в день. |
| `cup.duel.block_rated_played` | Bugungi hisobli duel o'ynalgan — o'rtoqlik o'yinini o'ynash mumkin. | Зачётная дуэль сегодня уже сыграна — можно сыграть товарищеский матч. |
| `cup.duel.kind.rated` | Hisobli | Зачётная |
| `cup.duel.kind.friendly` | O'rtoqlik | Товарищеская |
| `cup.duel.kind.rated_hint` | Har bir o'z to'g'ri javobingiz uchun kubok bali. Kuniga bitta hisobli duel. | Очко кубка за каждый свой верный ответ. Одна зачётная дуэль в день. |
| `cup.duel.kind.friendly_hint` | Kubok ballarisiz. Free tarifida chaqirgan kishining kunlik bepul o'yinlaridan birini sarflaydi. | Без очков кубка. На тарифе Free тратит одну из бесплатных игр дня у того, кто вызвал. |
| `cup.duel.state.open` | Chaqiruv javob kutmoqda | Вызов ждёт ответа |
| `cup.duel.state.accepted` | Chaqiruv qabul qilindi | Вызов принят |
| `cup.duel.state.waiting` | Raqibni kutyapmiz | Ждём соперника |
| `cup.duel.state.open_to_all` | {name} guruhdagi hammani chaqirmoqda | {name} вызывает всех в группе |
| `cup.duel.state.challenged` | {name} sizni duelga chaqirmoqda | {name} вызывает вас на дуэль |
| `cup.duel.state.done` | Duel o'ynaldi | Дуэль сыграна |
| `cup.duel.state.not_played` | Duel bo'lmadi | Дуэль не состоялась |
| `cup.duel.outcome.done_rated` | To'g'ri javoblar uchun ballar kun hisobiga qo'shildi. | Очки за верные ответы пошли в зачёт дня. |
| `cup.duel.outcome.done_friendly` | O'rtoqlik o'yini: kubok ballarisiz. | Товарищеский матч: без очков кубка. |
| `cup.duel.outcome.done_cup_closed` | Kubok allaqachon yakunlangan — ballar berilmadi. | Кубок уже завершился — очки не начислены. |
| `cup.duel.outcome.void` | O'yin bo'lmadi: xonaga o'z vaqtida kirilmadi, javoblar bo'lmadi. Qayta chaqirish mumkin. | Матч не состоялся: в комнату не зашли вовремя, ответов не было. Можно вызвать снова. |
| `cup.duel.outcome.void_material` | O'yin bo'lmadi: topshiriqlar uchun so'zlar yetmadi. | Матч не состоялся: не хватило слов для заданий. |
| `cup.duel.outcome.void_battle_gone` | O'yin to'xtab qoldi. Qayta chaqirish mumkin. | Матч прервался. Можно вызвать снова. |
| `cup.duel.outcome.declined` | Raqib chaqiruvni rad etdi. | Соперник отклонил вызов. |
| `cup.duel.outcome.declined_by_me` | Siz chaqiruvni rad etdingiz. | Вы отклонили вызов. |
| `cup.duel.outcome.expired` | Hech kim chaqiruvni o'z vaqtida qabul qilmadi. | Никто не принял вызов вовремя. |
| `cup.duel.outcome.cup_over` | Kubok kuni tugadi — chaqiruv yopildi. | День кубка закончился — вызов закрыт. |
| `cup.duel.outcome.canceled` | Chaqiruv bekor qilindi. | Вызов отменён. |
| `cup.duel.outcome.canceled_by_me` | Siz chaqiruvni bekor qildingiz. | Вы отменили вызов. |
| `cup.duel.outcome.canceled_left` | Chaqiruv bekor qilindi: o'yinchi guruhdan chiqib ketdi. | Вызов отменён: игрок вышел из группы. |
| `cup.duel.outcome.canceled_limit` | Chaqiruv bekor qilindi: chaqirgan kishining bugungi bepul o'yinlari tugadi. | Вызов отменён: у того, кто вызвал, закончились бесплатные игры на сегодня. |
| `cup.duel.outcome.cup_closed` | Kubok yakunlandi — chaqiruv yopildi. | Кубок завершился — вызов закрыт. |
| `cup.duel.outcome.taken` | Chaqiruv allaqachon qabul qilingan. | Вызов уже принят. |
| `cup.duel.reason.left` | Siz guruhdan chiqqansiz — duellar mavjud emas. | Вы вышли из группы — дуэли недоступны. |
| `cup.duel.reason.paused` | Kubok to'xtatilgan — hozir duelga chaqirib bo'lmaydi. | Кубок на паузе — вызывать на дуэль сейчас нельзя. |
| `cup.duel.reason.not_started` | Duellar kubok bilan birga boshlanadi. | Дуэли начнутся вместе с кубком. |
| `cup.duel.reason.not_running` | Duellar faqat kubok davom etayotganda. | Дуэли — только пока идёт кубок. |
| `cup.duel.reason.no_challenges` | Bugungi chaqiruvlar tugadi. | Вызовы на сегодня закончились. |
| `cup.duel.reason.other` | Bugun duelga chaqirib bo'lmaydi. | Сегодня вызвать на дуэль нельзя. |
| `cup.duel.failure.disabled` | Kubok duellari hozircha mavjud emas. | Дуэли кубка сейчас недоступны. |
| `cup.duel.failure.not_found` | Chaqiruv topilmadi. | Вызов не найден. |
| `cup.duel.failure.unavailable` | Hozir buni qilib bo'lmaydi: ishtirokchi duel uchun mavjud emas. | Сейчас это сделать нельзя: участник недоступен для дуэли. |
| `cup.duel.failure.not_recipient` | Bu chaqiruv sizga emas. | Этот вызов адресован не вам. |
| `cup.duel.failure.closed` | Chaqiruv allaqachon yopilgan. | Вызов уже закрыт. |
| `cup.duel.failure.own` | Bu sizning chaqiruvingiz — uni raqib qabul qiladi. | Это ваш вызов — его примет соперник. |
| `cup.duel.failure.already_open` | Sizda ochiq chaqiruv allaqachon bor. | У вас уже есть открытый вызов. |
| `cup.duel.failure.rating_changed` | Chaqiruv shartlari o'zgardi. Tekshiring va yana qabul qiling. | Условия вызова изменились. Проверьте и примите ещё раз. |
| `cup.duel.failure.rating_changed_rated` | Chaqiruv shartlari o'zgardi: endi bu hisobli duel. Tekshiring va yana qabul qiling. | Условия вызова изменились: теперь это зачётная дуэль. Проверьте и примите ещё раз. |
| `cup.duel.failure.rating_changed_friendly` | Chaqiruv shartlari o'zgardi: endi bu kubok ballarisiz o'rtoqlik o'yini. Tekshiring va yana qabul qiling. | Условия вызова изменились: теперь это товарищеский матч без очков кубка. Проверьте и примите ещё раз. |
| `cup.duel.failure.limit` | Bugungi chaqiruvlar chegarasi tugadi. | Лимит вызовов на сегодня исчерпан. |
| `cup.duel.failure.limit_daily.one/other` | Bugun ko'pi bilan {count} ta chaqiruv yuborish mumkin. | Сегодня можно отправить не больше {count} вызова. / Сегодня можно отправить не больше {count} вызовов. |
| `cup.duel.failure.limit_pair.one/other` | Bitta ishtirokchiga kuniga ko'pi bilan {count} ta chaqiruv. | Одному участнику — не больше {count} вызова в день. / Одному участнику — не больше {count} вызовов в день. |
| `cup.duel.failure.limit_public_participant.one/other` | Guruhdagi hammaga chaqiruv — kuniga ko'pi bilan {count} ta. Ishtirokchini shaxsan chaqiring. | Вызовов всем в группе — не больше {count} в день. Вызовите участника лично. |
| `cup.duel.failure.limit_public_chat.one/other` | Guruhda bugun hammaga {count} ta chaqiruv bo'ldi — boshqa mumkin emas. Ishtirokchini shaxsan chaqiring. | В группе сегодня уже {count} вызов всем — больше нельзя. Вызовите участника лично. / В группе сегодня уже {count} вызова всем — больше нельзя. Вызовите участника лично. / В группе сегодня уже {count} вызовов всем — больше нельзя. Вызовите участника лично. |
| `cup.duel.failure.opponent_busy` | Raqib hozir boshqa o'yinda. Birozdan keyin urinib ko'ring. | Соперник сейчас в другом матче. Попробуйте чуть позже. |
| `cup.duel.failure.self` | O'zingizni chaqirib bo'lmaydi. | Нельзя вызвать самого себя. |
| `cup.duel.failure.mode_invalid` | Bu format duel uchun mos emas. | Этот формат не подходит для дуэли. |
| `cup.duel.failure.battle_busy` | Sizda allaqachon o'yin bor. Chaqiruvni qabul qilish uchun uni yakunlang. | У вас уже идёт матч. Завершите его, чтобы принять вызов. |
| `cup.duel.failure.not_participant` | Duellar kubok ishtirokchilari uchun. Guruhdagi havola orqali kubokka qo'shiling. | Дуэли — для участников кубка. Вступите в кубок по ссылке из группы. |
| `cup.duel.new.title` | Duelga chaqiruv | Вызов на дуэль |
| `cup.duel.new.whom` | Kimni chaqirish | Кого вызвать |
| `cup.duel.new.public` | Guruhdagi hammani | Всех в группе |
| `cup.duel.new.public_hint` | Chaqiruv guruh chatida chiqadi, uni kubokning istalgan ishtirokchisi qabul qilishi mumkin | Вызов появится в чате группы, принять может любой участник кубка |
| `cup.duel.new.no_candidates` | Kubokda hozircha boshqa ishtirokchilar yo'q — guruhdagi hammani chaqiring. | В кубке пока нет других участников — вызовите всех в группе. |
| `cup.duel.new.kind` | Duel turi | Вид дуэли |
| `cup.duel.new.rated_note` | Agar raqib bugun hisobli duelni o'ynagan bo'lsa, bu o'rtoqlik o'yini bo'ladi. | Если соперник уже сыграл зачётную дуэль сегодня, это будет товарищеский матч. |
| `cup.duel.new.next` | Keyingi | Далее |
| `cup.duel.new.confirm_public` | Guruhdagi hammani chaqirasizmi? | Вызвать всех в группе? |
| `cup.duel.new.confirm_personal` | {name}ni chaqirasizmi? | Вызвать {name}? |
| `cup.duel.new.confirm_public_text` | Bot chaqiruvni guruh chatida e'lon qiladi. Chaqiruv javobni cheklangan vaqt kutadi — ekranda taymer bo'ladi. | Бот опубликует вызов в чате группы. Вызов ждёт ответа ограниченное время — на экране будет таймер. |
| `cup.duel.new.confirm_personal_text` | Raqib chaqiruvni kubokda ko'radi, bot unga shaxsiy xabar yozadi. Chaqiruv javobni cheklangan vaqt kutadi — ekranda taymer bo'ladi. | Соперник увидит вызов в кубке, бот напишет ему в личные сообщения. Вызов ждёт ответа ограниченное время — на экране будет таймер. |
| `cup.duel.new.send` | Chaqiruvni yuborish | Отправить вызов |
| `cup.duel.new.back` | Orqaga | Назад |

## Выпуск 5 · кубок друзей в группе: экраны Mini App (docs/33 K8, 25.11.2026) — на проверку носителю

Экраны приглашения, кубка, раунда дня, настройки и «Мои кубки», карточка на «Bugun» и строка в профиле. Термины те же, что у бота (K6): «kubok», «Do'stlar kubogi», «raund», «ball», «ishtirokchi», «jadval», «daraja»; «{brand}» — название продукта (Muhrla). Числа, даты и время — с сервера. Носителю проверить: «O'ynayapman: {group}» (рус. «Играю за: …»), «chiqib ketgan» как пометку в таблице (рус. «вышел(а)»), «xato yozilgan javob» (рус. «ответ с опечаткой»), «{total} tadan {correct}» (рус. «Верно: 7 из 10»).

| Ключ | uz | ru |
|---|---|---|
| `cup.title` | Do'stlar kubogi | Кубок друзей |
| `cup.brand_title` | {brand} do'stlar kubogi | Кубок друзей {brand} |
| `cup.level` | {level} daraja | Уровень {level} |
| `cup.period` | {from} – {to} | {from} – {to} |
| `cup.off_title` | Kuboklar mavjud emas | Кубки недоступны |
| `cup.points.one/other` | {count} ball | {count} очко / {count} очка / {count} очков |
| `cup.my_place` | Sizning o'rningiz: {rank} | Ваше место: {rank} |
| `cup.final_place` | Yakuniy o'rin: {rank} | Итоговое место: {rank} |
| `cup.status.draft` | Kubok hali e'lon qilinmagan | Кубок ещё не опубликован |
| `cup.status.scheduled` | Boshlanish: {date}, 00:00 | Ждём старта: {date}, 00:00 |
| `cup.status.scheduled_soon` | Boshlanishini kutyapmiz | Ждём старта |
| `cup.status.running` | {days} kundan {day}-kun | День {day} из {days} |
| `cup.status.running_closing` | Yakunlar chiqarilmoqda | Подводим итоги |
| `cup.status.finished` | Kubok yakunlandi | Кубок завершён |
| `cup.status.canceled` | Kubok bekor qilindi | Кубок отменён |
| `cup.status.paused` | Kubok to'xtatilgan | Кубок на паузе |
| `cup.status.paused_bot_removed` | Kubok to'xtatilgan: bot guruhdan o'chirildi | Кубок на паузе: бота удалили из группы |
| `cup.failure.unavailable` | Kubok guruh chatidagi havola orqali va faqat uning a'zolari uchun ochiladi. | Кубок открывается по ссылке из чата группы и только для её участников. |
| `cup.failure.off` | Do'stlar kuboklari hozircha mavjud emas. | Кубки друзей сейчас недоступны. |
| `cup.failure.telegram` | Telegram hozir javob bermayapti, guruhdagi a'zolikni tekshira olmayapmiz. Keyinroq urinib ko'ring. | Telegram сейчас не отвечает, и мы не можем проверить участие в группе. Попробуйте позже. |
| `cup.failure.busy` | Guruhdagi a'zolikni tekshiryapmiz. Bir necha soniya kuting va «Qayta urinib ko'rish»ni bosing. | Проверяем участие в группе. Подождите несколько секунд и нажмите «Повторить». |
| `cup.failure.bot_not_admin` | Bot ishtirokchilarni tekshira olmaydi: u guruh administratori emas. Guruh adminidan botni administrator qilishni so'rang. | Бот не может проверить участников: он не администратор группы. Попросите админа группы сделать бота администратором. |
| `cup.failure.bot_not_admin_publish` | Botni guruh administratori qiling (maxsus huquqlar kerak emas) va kubokni qayta e'lon qiling. | Сделайте бота администратором группы (особые права не нужны) и опубликуйте кубок снова. |
| `cup.failure.paused` | Bu guruhda kuboklar hozircha mavjud emas. | Кубки в этой группе сейчас недоступны. |
| `cup.failure.paused_bot_removed` | Kubok to'xtatilgan: bot guruhdan o'chirildi. Guruh adminidan botni qaytarishni so'rang. | Кубок на паузе: бота удалили из группы. Попросите админа группы вернуть бота. |
| `cup.failure.not_admin` | Buni faqat guruh administratori qila oladi. | Это может сделать только администратор группы. |
| `cup.failure.closed` | Kubok allaqachon yakunlangan. | Кубок уже завершён. |
| `cup.failure.not_open` | Kubok hali e'lon qilinmagan. E'lon qilingandan keyin qatnashish mumkin. | Кубок ещё не опубликован. Участвовать можно после публикации. |
| `cup.failure.not_started` | Kubok hali boshlanmagan. | Кубок ещё не начался. |
| `cup.failure.round_unavailable` | Bugun raund yo'q. | Сегодня раунда нет. |
| `cup.failure.round_done` | Bugungi raund allaqachon o'ynalgan. | Раунд сегодня уже сыгран. |
| `cup.failure.name_invalid` | Ism 1 dan 32 tagacha belgidan iborat bo'lsin, xizmat belgilarisiz. | Имя — от 1 до 32 символов, без служебных знаков. |
| `cup.failure.name_link` | Ism havola yoki sayt manziliga o'xshamasligi kerak. | Имя не должно быть похоже на ссылку или адрес сайта. |
| `cup.failure.name_marks` | Ismda harflar ustidagi belgilar juda ko'p. | В имени слишком много значков над буквами. |
| `cup.failure.rename_limit` | Ismni bir kubokda ko'pi bilan 3 marta o'zgartirish mumkin. | Имя можно сменить не больше 3 раз за кубок. |
| `cup.failure.material` | Bu daraja uchun hozircha so'zlar yetarli emas. Boshqasini tanlang. | Для этого уровня пока не хватает слов. Выберите другой. |
| `cup.failure.level_invalid` | Darajani ro'yxatdan tanlang. | Выберите уровень из списка. |
| `cup.failure.already_published` | E'lon qilingandan keyin daraja va til o'zgarmaydi. | Уровень и язык после публикации не меняются. |
| `cup.failure.already_active` | Guruhda allaqachon kubok ketmoqda. | В группе уже идёт кубок. |
| `cup.rules.title` | Qoidalar | Правила |
| `cup.rules.round` | Har kuni {tasks} ta so'zdan iborat raund, unga {minutes} daqiqa. Kuniga bitta urinish. | Каждый день — раунд из {tasks} слов, на него {minutes} минут. Одна попытка в день. |
| `cup.rules.points` | To'g'ri javob uchun — {points}, xato yozilgan javob uchun — {typo}. | За верный ответ — {points}, ответ с опечаткой — {typo}. |
| `cup.rules.best.one/other` | {days} kundan {count} ta eng yaxshi kun hisobga olinadi. | В зачёт идёт {count} лучший день из {days}. / В зачёт идут {count} лучших дня из {days}. / В зачёт идут {count} лучших дней из {days}. |
| `cup.rules.max` | Ko'pi bilan kuniga {day} va kubokda {total}. | Максимум — {day} за день и {total} за кубок. |
| `cup.rules.day_tashkent` | Kubok kuni — Toshkent vaqti bilan 00:00 dan 24:00 gacha. | День кубка — с 00:00 до 24:00 по Ташкенту. |
| `cup.rules.day_zone` | Kubok kuni — {zone} vaqt mintaqasi bo'yicha 00:00 dan 24:00 gacha. | День кубка — с 00:00 до 24:00 по часовому поясу {zone}. |
| `cup.rules.summary` | Kun yakunlarini bot guruhda {time} da e'lon qiladi. | Итоги дня бот публикует в группе в {time}. |
| `cup.invite.join` | Qatnashish | Участвовать |
| `cup.invite.rejoin` | Kubokka qaytish | Вернуться в кубок |
| `cup.invite.name_label` | Turnirdagi ism | Имя в турнире |
| `cup.invite.name_hint` | Bu ismni guruh chatida ko'rishadi. | Это имя увидят в чате группы. |
| `cup.invite.draft` | Kubok hali e'lon qilinmagan. Guruh admini uni e'lon qilganda qatnashish mumkin. | Кубок ещё не опубликован. Участвовать можно, когда админ группы его опубликует. |
| `cup.invite.closed` | Kubok allaqachon tugagan, unga qo'shilib bo'lmaydi. | Кубок уже закончился, вступить в него нельзя. |
| `cup.invite.unavailable_title` | Kubok mavjud emas | Кубок недоступен |
| `cup.invite.check_title` | A'zolikni tekshirib bo'lmadi | Не удалось проверить участие |
| `cup.invite.bot_title` | Guruh admini kerak | Нужен админ группы |
| `cup.invite.paused_title` | Kubok to'xtatilgan | Кубок на паузе |
| `cup.table.title` | Jadval | Таблица |
| `cup.table.empty` | Hozircha hech kim qo'shilmagan. | Пока никто не вступил. |
| `cup.table.left` | chiqib ketgan | вышел(а) |
| `cup.table.place` | {rank}-o'rin | {rank} место |
| `cup.table.place_shared` | {rank}-o'rin (umumiy) | {rank} место (общее) |
| `cup.today.play` | Kun raundini o'ynash | Играть раунд дня |
| `cup.today.continue` | Raundni davom ettirish | Продолжить раунд |
| `cup.today.active_until` | Raund {time} gacha davom etadi | Раунд идёт до {time} |
| `cup.today.done` | Raund o'ynaldi: {points}. Keyingisi — ertaga {time} da. | Раунд сыгран: {points}. Следующий — завтра в {time}. |
| `cup.today.done_last` | Raund o'ynaldi: {points}. Bu kubokning oxirgi kuni edi. | Раунд сыгран: {points}. Это был последний день кубка. |
| `cup.me.left` | Siz guruhdan chiqdingiz: yangi raundlar mavjud emas, ballar jadvalda qoladi. | Вы вышли из группы: новые раунды недоступны, очки остаются в таблице. |
| `cup.me.not_joined` | Siz hali bu kubokda qatnashmayapsiz. | Вы ещё не участвуете в этом кубке. |
| `cup.days.title` | Mening kunlarim | Мои дни |
| `cup.days.hint.one/other` | Ramka bilan hisobga olinadigan kunlar belgilangan: {count} ta eng yaxshi. | Рамкой отмечен день, который идёт в зачёт: {count} лучший. / Рамкой отмечены дни, которые идут в зачёт: {count} лучших. / Рамкой отмечены дни, которые идут в зачёт: {count} лучших. |
| `cup.days.counted` | {day}-kun: {points}, hisobga olinadi | День {day}: {points}, в зачёте |
| `cup.days.played` | {day}-kun: {points} | День {day}: {points} |
| `cup.days.not_played` | {day}-kun: o'ynalmagan | День {day}: не сыгран |
| `cup.days.unavailable` | {day}-kun: qo'shilishdan oldin | День {day}: до вступления |
| `cup.name.change` | O'zgartirish | Изменить |
| `cup.name.title` | Turnirdagi ism | Имя в турнире |
| `cup.name.save` | Saqlash | Сохранить |
| `cup.name.left.one/other` | Ismni yana {count} marta o'zgartirish mumkin. | Сменить имя можно ещё {count} раз. / Сменить имя можно ещё {count} раза. / Сменить имя можно ещё {count} раз. |
| `cup.cancel.open` | Kubokni bekor qilish | Отменить кубок |
| `cup.cancel.title` | Kubok bekor qilinsinmi? | Отменить кубок? |
| `cup.cancel.text` | Kubok barcha ishtirokchilar uchun to'xtaydi, yakunlar e'lon qilinmaydi. Uni qaytarib bo'lmaydi. | Кубок остановится для всех участников, итоги не будут опубликованы. Вернуть его нельзя. |
| `cup.cancel.keep` | Bekor qilmaslik | Не отменять |
| `cup.cancel.confirm` | Kubokni bekor qilish | Отменить кубок |
| `cup.list.title` | Do'stlar kuboklari | Кубки друзей |
| `cup.list.open` | Davom etmoqda | Идут |
| `cup.list.over` | Yakunlangan | Завершённые |
| `cup.list.empty` | Siz hozircha kuboklarda qatnashmayapsiz. Kubok bot bor Telegram guruhida yaratiladi. | Вы пока не участвуете в кубках. Кубок создают в группе Telegram, где есть бот. |
| `cup.round.playing_for` | O'ynayapman: {group} | Играю за: {group} |
| `cup.round.playing_for_day` | O'ynayapman: {group} · {day}-kun | Играю за: {group} · День {day} |
| `cup.round.confirm_title` | Kun raundi | Раунд дня |
| `cup.round.confirm_text` | Bitta urinish: {tasks} ta topshiriq, {minutes} daqiqa. Vaqt darhol boshlanadi va to'xtamaydi. | Одна попытка: {tasks} заданий, {minutes} минут. Время пойдёт сразу и не остановится. |
| `cup.round.confirm_points` | To'g'ri javob uchun — 2 ball, xato yozilgan javob uchun — 0. | За верный ответ — 2 очка, ответ с опечаткой — 0. |
| `cup.round.start` | Raundni boshlash | Начать раунд |
| `cup.round.later` | Hozir emas | Не сейчас |
| `cup.round.time_left` | Qoldi: {time} | Осталось {time} |
| `cup.round.exit_title` | Raunddan chiqasizmi? | Выйти из раунда? |
| `cup.round.exit_text` | Vaqt to'xtamaydi. {time} gacha qaytib, oxirigacha o'ynash mumkin. | Время не остановится. Вернуться и доиграть можно до {time}. |
| `cup.round.exit_stay` | Raundni davom ettirish | Продолжить раунд |
| `cup.round.exit_leave` | Chiqish | Выйти |
| `cup.round.done_title` | Raund o'ynaldi | Раунд сыгран |
| `cup.round.expired_title` | Vaqt tugadi | Время вышло |
| `cup.round.expired_text` | Berilgan javoblar uchun ballar saqlandi. | Очки за данные ответы сохранены. |
| `cup.round.correct` | To'g'ri: {total} tadan {correct} | Верно: {correct} из {total} |
| `cup.round.review_title` | Tahlil | Разбор |
| `cup.round.no_answer` | Javobsiz | Без ответа |
| `cup.round.to_table` | Kubok jadvaliga | К таблице кубка |
| `cup.round.to_cup` | Kubokka | К кубку |
| `cup.round.unavailable_title` | Hozir raund yo'q | Раунда сейчас нет |
| `cup.round.not_participant` | Faqat kubok ishtirokchilari o'ynay oladi. | Играть могут только участники кубка. |
| `cup.round.not_available` | Hozir raund yo'q: kubok hali boshlanmagan, allaqachon tugagan yoki siz guruhdan chiqqansiz. | Сейчас раунда нет: кубок ещё не начался, уже закончился или вы вышли из группы. |
| `cup.setup.title` | Kubok sozlamalari | Настройка кубка |
| `cup.setup.not_admin_title` | Faqat guruh admini uchun | Только для админа группы |
| `cup.setup.level` | So'zlar darajasi | Уровень слов |
| `cup.setup.locale` | Guruhdagi xabarlar tili | Язык сообщений в группе |
| `cup.setup.locale_ru` | Rus tili | Русский |
| `cup.setup.locale_uz` | O'zbek tili | Узбекский |
| `cup.setup.publish_hint` | E'lon qilingandan keyin daraja va til o'zgarmaydi. Boshlanish — kamida 6 soat qolgan eng yaqin yarim tunda. | После публикации уровень и язык не меняются. Старт — в ближайшую полночь, до которой не меньше 6 часов. |
| `cup.setup.publish` | Kubokni e'lon qilish | Опубликовать кубок |
| `cup.setup.summaries` | Guruhda kun yakunlari | Итоги дня в группе |
| `cup.setup.summary_time` | Yakunlar vaqti | Время итогов |
| `cup.setup.save` | Saqlash | Сохранить |
| `cup.setup.to_cup` | Kubokni ochish | Открыть кубок |
| `today.cup.title` | «{group}» kubogi | Кубок «{group}» |
| `today.cup.play` | {days} kundan {day}-kun · kun raundini o'ynang | День {day} из {days} · сыграйте раунд дня |
| `today.cup.played` | {days} kundan {day}-kun · raund o'ynaldi | День {day} из {days} · раунд сыгран |
| `today.cup.go` | O'ynash | Играть |
| `profile.cups` | Do'stlar kuboklari | Кубки друзей |

## Выпуск 5 · кубок друзей: правки экранов Mini App по ревью контракта (docs/04 A.23, 25.11.2026) — на проверку носителю

Причины отказа имени (`cup_display_name_invalid {reason}`) — по одной фразе на причину (`cup.failure.name_symbol` убран: вместо него `name_mention` / `name_command` / `name_tag`); вступление по id без участия — «по ссылке-приглашению»; точное состояние раунда дня на «Bugun» и в «Мои кубки»; время следующего раунда — с сервера. Носителю проверить: «eslatma» (рус. «упоминание», @имя), «buyruq» (рус. «команда», /start), «teg» (рус. «тег», #слово), «taklif havolasi» (рус. «ссылка-приглашение»).

| Ключ | uz | ru |
|---|---|---|
| `cup.failure.name_empty` | Ismni kiriting. | Введите имя. |
| `cup.failure.name_too_long` | Ism juda uzun: ko'pi bilan {max} ta belgi. | Имя слишком длинное: не больше {max} символов. |
| `cup.failure.name_mention` | Ismda @ bilan boshlanadigan so'z bo'lmasin — chatda bu eslatmaga aylanadi. | В имени не может быть слов с @ в начале — в чате это станет упоминанием. |
| `cup.failure.name_command` | Ismda / bilan boshlanadigan so'z bo'lmasin — chatda bu buyruqqa aylanadi. | В имени не может быть слов с / в начале — в чате это станет командой. |
| `cup.failure.name_tag` | Ismda # bilan boshlanadigan so'z yoki lotin harfi oldida $ bo'lmasin — chatda bu tegga aylanadi. | В имени не может быть слов с # в начале или $ перед латинской буквой — в чате это станет тегом. |
| `cup.failure.join_by_link` | Guruhdagi taklif havolasi orqali qo'shilish mumkin. | Вступить можно по ссылке-приглашению из группы. |
| `cup.today.done_open` | Raund o'ynaldi: {points}. Yangi kun raundi allaqachon ochiq. | Раунд сыгран: {points}. Раунд нового дня уже доступен. |
| `cup.today.refresh` | Yangilash | Обновить |
| `cup.round.next_at` | Keyingi raund — ertaga {time} da. | Следующий раунд — завтра в {time}. |
| `cup.round.next_last` | Bu kubokning oxirgi kuni edi. | Это был последний день кубка. |
| `cup.round.next_open` | Yangi kun raundi kubokda allaqachon ochiq. | Раунд нового дня уже доступен в кубке. |
| `cup.list.today_play` | kun raundini o'ynang | сыграйте раунд дня |
| `cup.list.today_continue` | raundni davom ettiring | продолжите раунд |
| `cup.list.today_done` | raund o'ynaldi | раунд сыгран |
| `today.cup.continue` | {days} kundan {day}-kun · raundni davom ettiring | День {day} из {days} · продолжите раунд |
| `today.cup.day` | {days} kundan {day}-kun | День {day} из {days} |
| `today.cup.go_continue` | Davom ettirish | Продолжить |
| `today.cup.open` | Ochish | Открыть |

## Выпуск 7 · разговорные фразы в Mini App: карточка, метки, каталог, «Сегодня» (docs/35 F3, 25.11.2026) — на проверку носителю

Фраза по-узбекски — «ibora» (мн. «iboralar»): раздел каталога «Iboralar», счёт «300 ta ibora». Носителю проверить: подходит ли «ibora» для
английского устойчивого выражения в целом (идиома, формула, фразовый глагол); метки регистра («so'zlashuv» — разговорное, «rasmiy» — официальное,
«qo'pol» — грубоватое); «so'zma-so'z» как «буквально»; «so'zlashuv iborasi» для разговорной формулы (*How's it going?*), «turg'un ibora» для
устойчивого выражения; порядок слов в «iboralar 3-darsi» (рус. «урок фраз 3»). «UK» / «US» не переводятся.

| Ключ | uz | ru |
|---|---|---|
| `exercise.meaning.title_phrase` | Iboraning tarjimasini tanlang | Выберите перевод фразы |
| `exercise.reverse.title_phrase` | Inglizcha iborani tanlang | Выберите английскую фразу |
| `exercise.gap_fill.title_phrase` | Iboradagi tushib qolgan so'zni yozing | Вставьте пропущенное слово во фразу |
| `exercise.pretest.title_phrase` | Iborani bilsangiz, tarjimasini tanlang | Выберите перевод, если знаете фразу |
| `exercise.pretest.known_phrase` | Siz bu iborani allaqachon bilasiz — uni kamroq ko'rsatamiz. | Вы уже знаете эту фразу — покажем её реже. |
| `exercise.pretest.learn_phrase` | Yangi ibora. Uni eslab qoling | Новая фраза. Запомните её |
| `exercise.miss.returns_lesson_phrase` | Ibora shu darsda yana qaytadi. | Фраза вернётся ещё раз в этом уроке. |
| `exercise.miss.returns_round_phrase` | Ibora shu raundda yana qaytadi. | Фраза вернётся ещё раз в этом раунде. |
| `phrase.labels` | Ibora belgilari | Метки фразы |
| `phrase.literal` | So'zma-so'z | Буквально |
| `phrase.register.neutral` | neytral | нейтральное |
| `phrase.register.informal` | so'zlashuv | разговорное |
| `phrase.register.formal` | rasmiy | официальное |
| `phrase.register.slang` | sleng | сленг |
| `phrase.register.rude` | qo'pol | грубоватое |
| `phrase.variant.uk` | UK | UK |
| `phrase.variant.us` | US | US |
| `phrase.kind.formula` | so'zlashuv iborasi | разговорная формула |
| `phrase.kind.fixed` | turg'un ibora | устойчивое выражение |
| `phrase.kind.idiom` | idioma | идиома |
| `phrase.kind.phrasal_verb` | frazali fe'l | фразовый глагол |
| `phrase.kind.proverb` | maqol | пословица |
| `catalog.phrases.one/other` | {count} ta ibora | {count} фраза / фразы / фраз |
| `catalog.phrases_title` | Iboralar | Фразы |
| `catalog.phrases_hint` | Jonli iboralar: idiomalar, frazali fe'llar, so'zlashuv iboralari. Iboralar darsini asosiy kursni o'zgartirmasdan o'tish mumkin. | Живые выражения: идиомы, фразовые глаголы, разговорные формулы. Урок фраз можно пройти, не меняя основной курс. |
| `catalog.goal.phrases` | So'zlashuv iboralari | Разговорные фразы |
| `course.phrases_of.one/other` | / {total} ta ibora | / {total} фразы / фраз |
| `course.new_phrases.one/other` | {count} ta yangi ibora | {count} новая фраза / новые фразы / новых фраз |
| `course.lesson_phrases.one/other` | {total} ta iboradan {done} tasi | {done} из {total} фразы / фраз |
| `course.choose_hint_phrases` | Kunlik mashg'ulotdagi yangi iboralar shu kursdan bo'ladi | Новые фразы в ежедневном занятии будут из этого курса |
| `today.hero.lesson_eyebrow_phrases` | {level} · iboralar {number}-darsi | {level} · урок фраз {number} |
| `today.hero.lesson_eyebrow_phrases_plain` | Iboralar {number}-darsi | Урок фраз {number} |
| `today.hero.new_phrases.one/other` | {count} ta yangi ibora | {count} новая фраза / новые фразы / новых фраз |
| `today.hero.training_text_phrases.one/other` | {count} ta iborani mustahkamlang | Закрепите {count} фразу / фразы / фраз |
| `today.hero.game_text_phrases` | Shu dars iboralari bilan o'yin | Игра на фразах этого урока |

## Выпуск 8 · кубок: вид дуэли при вызове и «Выйти из кубка» (docs/33 §11.12, 27.11.2026) — на проверку носителю

Mini App, `resources/twa/src/i18n/uz.ts`. Строки бота не менялись (вид дуэли в сообщениях бота уже называется строками `cup.duel.*` /
`cup.duel_dm.*` выпуска 6).

| Ключ | uz (не проверено носителем) | ru |
|---|---|---|
| `cup.duel.new.kind_rated_hint` | Har bir o'z to'g'ri javobingiz uchun kubok bali. Kuniga bitta. | Очко кубка за каждый свой верный ответ. Одна в день. |
| `cup.duel.new.rated_gone` | Bugungi hisobli duel o'ynalgan — o'rtoqlik o'yiniga chaqirish mumkin. | Зачётная дуэль сегодня уже сыграна — можно вызвать на товарищеский матч. |
| `cup.duel.outcome.canceled_left` (изменено) | Chaqiruv bekor qilindi: o'yinchi kubokdan chiqib ketdi. | Вызов отменён: игрок вышел из кубка. |
| `cup.leave.open` | Kubokdan chiqish | Выйти из кубка |
| `cup.leave.title` | Kubokdan chiqilsinmi? | Выйти из кубка? |
| `cup.leave.text` | Ballaringiz jadvalda «chiqib ketgan» belgisi bilan qoladi, lekin boshqa o'ynay olmaysiz va jadvalni ko'ra olmaysiz. Ochiq duel chaqiruvlari bekor qilinadi. Bu kubokka qaytib bo'lmaydi. | Ваши очки останутся в таблице с пометкой «вышел(а)», но играть дальше и видеть таблицу вы не сможете. Открытые вызовы на дуэль отменятся. Вернуться в этот кубок будет нельзя. |
| `cup.leave.keep` | Qolish | Остаться |
| `cup.leave.confirm` | Chiqish | Выйти |


## F5 «Нет сети»: экран «Нет соединения» в Mini App (docs/40 §2.6, T13, 27.11.2026) — на проверку носителю

Mini App, `resources/twa/src/i18n/uz.ts`. Кнопка — существующий `common.retry`.

| Ключ | uz (не проверено носителем) | ru |
|---|---|---|
| `offline.title` | Aloqa yo'q | Нет соединения |
| `offline.text` | Internetni tekshiring. Tarmoq qaytishi bilan shu joydan davom etamiz. | Проверьте интернет. Как только сеть вернётся — продолжим с того же места. |
| `offline.text_pending` | Oxirgi javobingiz telefonda saqlandi — tarmoq qaytishi bilan uni yuboramiz. | Последний ответ сохранён на телефоне — отправим его, как только сеть вернётся. |
| `offline.chip_lesson` | {lesson}-dars · {total} tadan {done} tasi saqlandi | Урок {lesson} · сохранено {done} из {total} |
| `offline.chip_session` | {total} tadan {done} tasi saqlandi | Сохранено {done} из {total} |
| `offline.chip_server` | Progress serverda saqlangan | Прогресс сохранён на сервере |

## Выпуск 1 · онбординг Mini App O1–O8 (docs/40 §2.1, T4, 27.11.2026) — на проверку носителю

Mini App, `resources/twa/src/i18n/onboarding/uz.ts` — словарь онбординга лежит отдельно от `uz.ts` (ленивый чанк экранов онбординга). «Muhrcha» — имя маскота, не переводится. Цель дня — «kartochka» (как в настройках: «kuniga nechta kartochka»), замок — «Pro'da». Носителю проверить: «{level} darajasidan boshlash» (кнопка O5 с «A1–A2» / «B1»), «har kuni {time} da», «{n}-qadam, jami {total}» (подпись прогресса для экранного диктора), «Ko'chib o'tish» для «Переезд», «Xotirjam / Jiddiy / Jadal» для «Спокойно / Серьёзно / Интенсив».

| Ключ | uz (не проверено носителем) | ru |
|---|---|---|
| `onboarding.progress_label` | {n}-qadam, jami {total} | Шаг {n} из {total} |
| `onboarding.continue` | Davom etish | Продолжить |
| `onboarding.continue_selected.one/other` | Davom etish · {count} ta tanlandi | Продолжить · выбрано {count} / Продолжить · выбрано {count} / Продолжить · выбрано {count} |
| `onboarding.saving` | Saqlanmoqda… | Сохраняем… |
| `onboarding.welcome.lead` | Har kuni ingliz so'zlari — va har biri daftardagi muhrdek esda qoladi. | Английские слова каждый день — и каждое запоминается, как печать в тетради. |
| `onboarding.welcome.start` | Boshlash | Начать |
| `onboarding.welcome.note` | Telegram orqali kirish — parolsiz va ro'yxatdan o'tmasdan | Вход через Telegram — без паролей и регистрации |
| `onboarding.name.title` | Ismingiz nima? | Как вас зовут? |
| `onboarding.name.lead` | Muhrcha darslarda sizga shunday murojaat qiladi. | Так Muhrcha будет обращаться к вам в уроках. |
| `onboarding.name.label` | Ism | Имя |
| `onboarding.name.placeholder` | Ismingiz | Ваше имя |
| `onboarding.name.from_telegram` | Telegramdan olindi — o'zgartirish mumkin | Взяли из Telegram — можно изменить |
| `onboarding.name.error.empty` | Ismingizni kiriting. | Введите имя. |
| `onboarding.name.error.too_long` | Ism juda uzun: {max} ta belgidan oshmasin. | Имя слишком длинное: не больше {max} символов. |
| `onboarding.name.error.link` | Ism havola yoki sayt manziliga o'xshamasligi kerak. | Имя не должно быть похоже на ссылку или адрес сайта. |
| `onboarding.name.error.symbols` | So'z boshidagi @, / va # belgilarini olib tashlang. | Уберите @, / и # в начале слов. |
| `onboarding.name.error.marks` | Ismda harf ustidagi belgilar juda ko'p. | В имени слишком много значков над буквами. |
| `onboarding.name.error.invalid` | Ism — 1 dan 32 tagacha belgi, xizmat belgilarisiz. | Имя — от 1 до 32 символов, без служебных знаков. |
| `onboarding.age.title` | Yoshingiz nechada? | Сколько вам лет? |
| `onboarding.age.lead` | So'z va misollarni yoshingizga moslab tanlaymiz. | Подберём слова и примеры под ваш возраст. |
| `onboarding.age.note` | Yoshingizni hech kim ko'rmaydi — u faqat mavzularni tanlash uchun kerak. | Возраст никто не увидит — он нужен только для подбора тем. |
| `onboarding.age.lt14` | 14 gacha | до 14 |
| `onboarding.age.14_17` | 14–17 | 14–17 |
| `onboarding.age.18_24` | 18–24 | 18–24 |
| `onboarding.age.25_34` | 25–34 | 25–34 |
| `onboarding.age.35_44` | 35–44 | 35–44 |
| `onboarding.age.45p` | 45+ | 45+ |
| `onboarding.goals.title` | Ingliz tili nima uchun kerak? | Зачем вам английский? |
| `onboarding.goals.lead` | Bir nechtasini tanlash mumkin — reja hammasini hisobga oladi. | Можно выбрать несколько — план учтёт всё. |
| `onboarding.goals.career` | Ish va karyera | Работа и карьера |
| `onboarding.goals.study` | O'qish va imtihonlar | Учёба и экзамены |
| `onboarding.goals.travel` | Sayohat | Путешествия |
| `onboarding.goals.relocation` | Ko'chib o'tish | Переезд |
| `onboarding.goals.communication` | Muloqot | Общение |
| `onboarding.goals.media` | Filmlar va musiqa | Фильмы и музыка |
| `onboarding.goals.short.career` | ish | работа |
| `onboarding.goals.short.study` | o'qish | учёба |
| `onboarding.goals.short.travel` | sayohat | путешествия |
| `onboarding.goals.short.relocation` | ko'chib o'tish | переезд |
| `onboarding.goals.short.communication` | muloqot | общение |
| `onboarding.goals.short.media` | filmlar va musiqa | фильмы и музыка |
| `onboarding.level.title` | Qaysi darajadan boshlaymiz? | С какого уровня начнём? |
| `onboarding.level.lead` | Kursni tanlang — uni istalgan vaqtda o'zgartirish mumkin. | Выберите курс — сменить его можно в любой момент. |
| `onboarding.level.desc.A1` | Noldan boshlayman | Начинаю с нуля |
| `onboarding.level.desc.A2` | Asoslarni bilaman | Знаю основы |
| `onboarding.level.desc.B1` | Oddiy matnlarni tushunaman | Понимаю простые тексты |
| `onboarding.level.desc.B2` | Kundalik mavzularda gaplashaman | Говорю на бытовые темы |
| `onboarding.level.desc.C1` | Maqola va kitoblarni o'qiyman | Читаю статьи и книги |
| `onboarding.level.desc.C2` | Nozik ma'no va uslubni xohlayman | Хочу оттенки и стиль |
| `onboarding.level.start` | {level} darajasidan boshlash | Начать с {level} |
| `onboarding.level.empty` | Kurslar hozir mavjud emas. Keyinroq urinib ko'ring. | Курсы сейчас недоступны. Попробуйте позже. |
| `onboarding.daily_goal.title` | Kuniga nechta kartochka? | Сколько карточек в день? |
| `onboarding.daily_goal.lead` | Muntazamlik hajmdan muhimroq. Keyin o'zgartirish mumkin. | Регулярность важнее объёма. Можно поменять позже. |
| `onboarding.daily_goal.label.10` | Xotirjam | Спокойно |
| `onboarding.daily_goal.label.20` | Jiddiy | Серьёзно |
| `onboarding.daily_goal.label.40` | Jadal | Интенсив |
| `onboarding.daily_goal.unit.one/other` | kuniga kartochka · ~{minutes} daqiqa | карточка в день · ~{minutes} мин / карточки в день · ~{minutes} мин / карточек в день · ~{minutes} мин |
| `onboarding.daily_goal.recommended` | tavsiya etamiz | рекомендуем |
| `onboarding.daily_goal.locked` | {value} — Pro'da | {value} — в Pro |
| `onboarding.daily_goal.pro_required` | {max} dan katta maqsad — Pro'da. Kuniga {max} ta tanlandi. | Цель больше {max} — в Pro. Выбрали {max} в день. |
| `onboarding.reminder.title` | Qachon eslatamiz? | Когда напомнить? |
| `onboarding.reminder.lead` | Seriya uzilmasligi uchun Muhrcha Telegramda yozadi. | Muhrcha напишет в Telegram, чтобы серия не прервалась. |
| `onboarding.reminder.custom` | O'zim | Своё |
| `onboarding.reminder.custom_label` | O'zingiz tanlagan vaqt | Своё время |
| `onboarding.reminder.custom_hint` | {step} daqiqalik qadam bilan | Время — с шагом {step} минут |
| `onboarding.reminder.bot_title` | Botdan xabarlar | Сообщения от бота |
| `onboarding.reminder.bot_caption` | Telegramda xabar yuborishga ruxsat | Разрешение Telegram на сообщения |
| `onboarding.reminder.denied` | Ruxsatsiz bot eslata olmaydi. Ruxsat berish uchun tugmani yoqing. | Без разрешения бот не сможет напомнить. Включите переключатель, чтобы разрешить. |
| `onboarding.reminder.skip` | Eslatma kerak emas | Не напоминать |
| `onboarding.plan.title` | {name}, rejangiz tayyor | {name}, ваш план готов |
| `onboarding.plan.title_plain` | Rejangiz tayyor | Ваш план готов |
| `onboarding.plan.lead` | Birinchi mashg'ulot — bugunoq. | Первое занятие — уже сегодня. |
| `onboarding.plan.course` | Kurs | Курс |
| `onboarding.plan.goal` | Maqsad | Цель |
| `onboarding.plan.reminder` | Eslatma | Напоминание |
| `onboarding.plan.why` | Nima uchun | Зачем |
| `onboarding.plan.course_modules.one/other` | {title} · {count} ta modul | {title} · {count} модуль / {title} · {count} модуля / {title} · {count} модулей |
| `onboarding.plan.goal_value.one/other` | kuniga {count} ta kartochka | {count} карточка в день / {count} карточки в день / {count} карточек в день |
| `onboarding.plan.reminder_at` | har kuni {time} da | каждый день в {time} |
| `onboarding.plan.reminder_off` | o'chirilgan | выключено |
| `onboarding.plan.start` | Birinchi darsni boshlash | Начать первый урок |

## Кит Muhrla 27.11.2026: подписи печати, статистика профиля, курс и достижения — на проверку носителю

Mini App, `resources/twa/src/i18n/uz.ts`: строки перерисовки экранов по киту (27.11.2026), которых не было в этом документе; дописаны при выпуске онбординга, чтобы список был полным.

| Ключ | uz (не проверено носителем) | ru |
|---|---|---|
| `today.streak.unit.one/other` | kun | день / дня / дней |
| `profile.stats` | Statistika | Статистика |
| `profile.stats.streak.one/other` | kun ketma-ket | день подряд / дня подряд / дней подряд |
| `profile.stats.words.one/other` | so'z o'rganildi | слово выучено / слова выучено / слов выучено |
| `profile.stats.league` | ligadagi o'rin | место в лиге |
| `catalog.tile_active` | o'qilmoqda · {percent}% | идёт · {percent}% |
| `course.lessons_passed.one/other` | {total} ta darsdan {done} tasi tugallangan | Пройдено {done} из {total} урока / Пройдено {done} из {total} уроков / Пройдено {done} из {total} уроков |
| `course.lesson_of` | {total} ta darsdan {number}-dars | урок {number} из {total} |
| `course.after_module` | {number}-moduldan keyin | после модуля {number} |
| `achievements.received` | Olinganlar | Получены |
| `achievements.ahead` | Oldinda | Впереди |
| `battle.result.stamp_unit.one/other` | ochko | очко / очка / очков |
| `gameRun.summary.stamp_unit.one/other` | ochko | очко / очка / очков |
| `cup.final_stamp_unit` | o'rin | место |

## F4 «Серия спасена / прервалась» (27.11.2026, docs/40 §2.5) — не проверено носителем

Mini App, `resources/twa/src/i18n/streak/uz.ts` (свой словарь ленивого экрана `/streak/saved`). Серия — «ketma-ketlik», заморозка — «zaxira kun», как в существующих строках «Сегодня» и пейвола. Носителю проверить: «Ketma-ketlik saqlandi!», «Davom ettirish» (короче «Ketma-ketlikni davom ettirish», чтобы кнопка была в одну строку на 320 px), «{count} kunlik ketma-ketlikni», «shug'ullangan edingiz», сокращения дней недели (Du, Se, Ch, Pa, Ju, Sh, Ya).

| Ключ | uz (не проверено носителем) | ru |
|---|---|---|
| `streak.saved.title` | Ketma-ketlik saqlandi! | Серия спасена! |
| `streak.saved.lead.one/other` | Kecha bir kunni o'tkazib yubordingiz, lekin zaxira kun {count} kunlik ketma-ketlikni saqlab qoldi. | Вчера вы пропустили день, но заморозка сохранила серию — {count} день / все {count} дня / все {count} дней. |
| `streak.saved.lead_missed.one/other` | {count} kunni o'tkazib yubordingiz, lekin zaxira kunlar ketma-ketlikni saqlab qoldi. | Вы пропустили {count} день / дня / дней, но заморозки сохранили серию. |
| `streak.saved.freezes_left` | Qolgan zaxira kunlar: {count} | Осталось заморозок: {count} |
| `streak.saved.continue` | Davom ettirish | Продолжить серию |
| `streak.lost.title` | Ketma-ketlik uzildi | Серия прервалась |
| `streak.lost.lead.one/other` | {count} kun ketma-ket shug'ullangan edingiz. | Было {count} день / дня / дней подряд. |
| `streak.lost.text` | Yangi ketma-ketlik bugun boshlanadi: kunlik maqsadni bajaring — birinchi muhr o'z joyida. | Новая серия начинается сегодня: выполните цель дня — и первая печать на месте. |
| `streak.lost.pro_offer` | Zaxira kun ketma-ketlikni saqlab qolgan bo'lardi — Pro'da | Заморозка сохранила бы серию — в Pro |
| `streak.lost.pro_more` | Batafsil | Подробнее |
| `streak.lost.pro_note` | Zaxira kunlar yetmadi: o'tkazib yuborilgan kunlar zaxira kunlardan ko'p edi. | Заморозок не хватило: пропущено дней больше, чем было заморозок. |
| `streak.lost.restart` | Qaytadan boshlash | Начать заново |
| `streak.week.label` | Shu hafta | Эта неделя |
| `streak.week.day.1…7` | Du, Se, Ch, Pa, Ju, Sh, Ya | Пн, Вт, Ср, Чт, Пт, Сб, Вс |
| `streak.week.state.done` | {day}: kun hisoblandi | {day}: день засчитан |
| `streak.week.state.freeze` | {day}: zaxira kun | {day}: заморозка |
| `streak.week.state.today` | {day}: bugun | {day}: сегодня |
| `streak.week.state.future` | {day}: oldinda | {day}: впереди |
| `streak.week.state.missed` | {day}: o'tkazib yuborilgan | {day}: пропущен |

## Выпуск 2 · F1 «Повторение» и F2 «Мой словарь» в Mini App (docs/40 §2.2–2.3, T7–T8, 27.11.2026) — на проверку носителю

Mini App: точки силы памяти под карточкой (`resources/twa/src/i18n/uz.ts`) и экран «Мой словарь» (свой ленивый словарь
`resources/twa/src/i18n/vocabulary/uz.ts`). Носителю проверить: «5 dan 3» как «3 из 5»; «takrorlanadi» в подписи под карточкой; «Zaif / Kuchli» для фильтров.

| Ключ | uz (не проверено носителем) | ru |
|---|---|---|
| `card.memory.label` | Xotira: 5 dan {strength} | Память: {strength} из 5 |
| `card.memory.next_days.one/other` | {count} kundan keyin takrorlanadi | повтор через {count} день / дня / дней |
| `card.memory.today` | bugun takrorlanadi | повтор сегодня |
| `card.memory.this_session` | shu mashg'ulotda takrorlanadi | повтор в этой сессии |
| `course.vocabulary` | Mening lug'atim | Мой словарь |
| `vocabulary.title` | Mening lug'atim | Мой словарь |
| `vocabulary.total.one/other` | {count} ta so'z | {count} слово / слова / слов |
| `vocabulary.search` | So'z yoki tarjimani qidiring | Найти слово или перевод |
| `vocabulary.filters` | Qaysi so'zlarni ko'rsatish | Какие слова показать |
| `vocabulary.filter.all` | Hammasi | Все |
| `vocabulary.filter.weak` | Zaif | Слабые |
| `vocabulary.filter.strong` | Kuchli | Сильные |
| `vocabulary.filter_count` | {label} · {count} | {label} · {count} |
| `vocabulary.listen` | Tinglash: {word} | Прослушать: {word} |
| `vocabulary.more` | Yana ko'rsatish | Показать ещё |
| `vocabulary.empty` | Birinchi darsni o'ting — so'zlar shu yerda paydo bo'ladi | Пройдите первый урок — слова появятся здесь |
| `vocabulary.not_found` | Hech narsa topilmadi | Ничего не нашли |
| `vocabulary.not_found_text` | Yozilishini tekshiring yoki tarjima bo'yicha qidiring. | Проверьте написание или поищите по переводу. |
| `vocabulary.filter_empty` | Bu yerda hozircha so'z yo'q | Здесь пока нет слов |

## Выпуски 4–5 · F3 «Поделиться в сторис» и тест уровня на O5 в Mini App (docs/40 §2.4, §2.1a, T12, T15, 27.11.2026) — не проверено носителем

Mini App: экран `/share/story` (свой словарь ленивого экрана `resources/twa/src/i18n/story/uz.ts`; кнопка «В сторис» на «Достижениях» читает его же),
ссылка «Поделиться серией» на F4 (`resources/twa/src/i18n/streak/uz.ts`), тест уровня (`resources/twa/src/i18n/onboarding/uz.ts`). Сторис — «storis»,
баттл — «bellashuv» (как в существующих строках), заморозка/Pro — как раньше. Носителю проверить: «Storisga ulashish» / «Storisga» (короткая кнопка рядом
с «Ulashish»), «Do'stni bellashuvga chaqirish», «har kuni {count} tadan kartochka», «{count} kundan beri ketma-ket», «Darajangiz: {level}», «{level} bilan davom etish».

| Ключ | uz (не проверено носителем) | ru |
|---|---|---|
| `story.heading` | Storisga ulashish | Поделиться в сторис |
| `story.streak.title.one/other` | {count} kun ketma-ket | {count} день / дня / дней подряд |
| `story.streak.text.one/other` | {brand}'da ingliz tilini o'rganyapman — har kuni {count} tadan kartochka. | Учу английский в {brand} — каждый день по {count} карточке / карточки / карточек. |
| `story.streak.share_text.one/other` | {count} kundan beri ketma-ket {brand}'da ingliz tilini o'rganyapman! | {count} день / дня / дней подряд учу английский в {brand}! |
| `story.hint` | Muhrni do'stlaringizga ko'rsating — shug'ullana boshlagan do'stlar uchun Pro kunlarini olasiz. | Покажите печать друзьям — за друзей, которые начнут заниматься, вы получите дни Pro. |
| `story.share` | Storisga ulashish | Поделиться в сторис |
| `story.share_plain` | Ulashish | Поделиться |
| `story.preparing` | Rasm tayyorlanmoqda… | Готовим картинку… |
| `story.battle` | Do'stni bellashuvga chaqirish | Позвать друга на баттл |
| `story.no_link` | Hozircha ulashib bo'lmaydi: havola hali tayyor emas. Keyinroq urinib ko'ring. | Поделиться пока не получится: ссылка ещё не готова. Попробуйте позже. |
| `story.to_story` | Storisga | В сторис |
| `streak.saved.share` | Ketma-ketlikni ulashish | Поделиться серией |
| `onboarding.level.lead_test` | Ishonchingiz komil emasmi — 2 daqiqalik testdan o'ting. | Не уверены — пройдите тест за 2 минуты. |
| `onboarding.level.test` | 2 daqiqalik testdan o'tish | Пройти тест за 2 минуты |
| `onboarding.level.by_test` | Test bo'yicha taxminiy daraja — o'zgartirish mumkin. | Примерный уровень по тесту — можно сменить. |
| `onboarding.placement.title` | Daraja testi | Тест уровня |
| `onboarding.placement.progress_label` | {n}-savol, jami {total} | Вопрос {n} из {total} |
| `onboarding.placement.prompt` | Tarjimasini tanlang | Выберите перевод |
| `onboarding.placement.skip` | Bilmayman | Не знаю |
| `onboarding.placement.loading` | Savollar tayyorlanmoqda… | Готовим вопросы… |
| `onboarding.placement.checking` | Javoblar tekshirilmoqda… | Проверяем ответы… |
| `onboarding.placement.result_title` | Darajangiz: {level} | Ваш уровень: {level} |
| `onboarding.placement.result_lead` | Bu taxminiy daraja — kursni keyingi ekranda o'zgartirish mumkin. | Это примерный уровень — курс можно сменить на следующем экране. |
| `onboarding.placement.correct` | To'g'ri javoblar: {total} tadan {count} ta | Верных ответов: {count} из {total} |
| `onboarding.placement.choose` | {level} bilan davom etish | Продолжить с {level} |
| `onboarding.placement.expired_title` | Test vaqti tugadi | Время теста вышло |
| `onboarding.placement.expired_text` | Test 20 daqiqa amal qiladi. Qaytadan boshlang — savollar yangi bo'ladi. | Тест действует 20 минут. Начните заново — вопросы будут новые. |
| `onboarding.placement.restart` | Qaytadan boshlash | Начать заново |
| `onboarding.placement.unavailable_title` | Test hozir mavjud emas | Тест сейчас недоступен |
| `onboarding.placement.unavailable_text` | Darajani o'zingiz tanlang — uni istalgan vaqtda o'zgartirish mumkin. | Выберите уровень сами — его можно сменить в любой момент. |
| `onboarding.placement.back` | Darajani tanlash | Выбрать уровень |
| `story.preview_note` | Storis taxminan shunday ko'rinadi | Примерно так будет выглядеть сторис |
| `today.onboarding.title` (`i18n/uz.ts`) | Sozlashni yakunlang | Закончите настройку |
| `today.onboarding.text` (`i18n/uz.ts`) | Bir necha qadam — kurs va kunlik maqsadni tanlab beramiz | Пара шагов — и подберём курс и цель дня |

## Выпуск 4 · сервер сторис: тексты карточки 9:16 и подписи (`lang/uz/share.php`, ключи `share.story.*`; docs/40 §2.4, T11, 27.11.2026) — не проверено носителем

Карточка 1080×1920 для `shareToStory` и подпись к ней. `:days` — «7 kun» (`share.story.days`), `:cards` — «20 ta kartochka» (`share.story.cards`), `:title` — название достижения.
`text` — фраза без ссылки: сервер добавляет « · https://t.me/<bot>?start=ref_…» сам и держит подпись в 200 символах. Носителю проверить: «ketma-ket» для серии дней, «har kuni :cards» без аффикса, порядок «Muhrla'da … yutug'i».

| Ключ | uz (не проверено носителем) | ru |
|---|---|---|
| `share.story.days` | :count kun | :count день / дня / дней |
| `share.story.cards` | :count ta kartochka | :count карточке / карточки / карточек |
| `share.story.streak.title` | :days ketma-ket | :days подряд |
| `share.story.streak.description` | Muhrla'da ingliz tilini o'rganyapman — har kuni :cards | Учу английский в Muhrla — каждый день по :cards |
| `share.story.streak.text` | Muhrla'da :days ketma-ket | :days подряд в Muhrla |
| `share.story.achievement.text` | Muhrla'da «:title» yutug'i | Достижение «:title» в Muhrla |
