# Технический долг и hotspots

## Реестр технического долга


| Issue | Проблема | Квадрант Фаулера | Проценты по долгу | Трудоёмкость |
|---|---|---|---|---|
| [#36](https://github.com/Knojeks/specialist-booking-service/issues/36) | Дублирование правил доступности слота | Благоразумный, неосознанный | Изменение двух мест, риск расхождения правил | 1–2 часа |
| [#37](https://github.com/Knojeks/specialist-booking-service/issues/37) | Часовой пояс повторяется в коде | Благоразумный, неосознанный | Поиск всех повторений, отладка пропущенных мест | 1–2 часа |
| [#38](https://github.com/Knojeks/specialist-booking-service/issues/38) | Отправка уведомлений без очереди и повторных попыток | Благоразумный, неосознанный | Ожидание SMTP и ручной разбор неотправленных писем | 3–5 часов |
| [#39](https://github.com/Knojeks/specialist-booking-service/issues/39) | Нет теста конкурентного бронирования на PostgreSQL | Благоразумный, неосознанный | Позднее обнаружение и сложная отладка ошибок конкурентного доступа | 4–6 часов |
| [#40](https://github.com/Knojeks/specialist-booking-service/issues/40) | Не проверяется содержимое писем | Благоразумный, неосознанный | Ручная проверка писем и исправление пропущенных ошибок | 2–3 часа |
| [#41](https://github.com/Knojeks/specialist-booking-service/issues/41) | Операция отмены смешана с HTTP-обработкой | Благоразумный, неосознанный | Дополнительные затраты на разбор контроллера и проверку изменений | 2–3 часа |


## Методика анализа hotspots

Область анализа — PHP-файлы каталога app.


Частота изменений — количество коммитов, затронувших файл,
включая его создание.

Сложность файла — сумма CCN2 его методов из отчёта PHP_Depend.

Показатель приоритета рассчитывается как:
частота изменений × сложность файла.


## Hotspots

| Файл относительно app | Коммитов | Сумма CCN2 | Коммитов × CCN2 |
|---|---:|---:|---:|
| Http/Controllers/MyAppointmentController.php | 3 | 5 | 15 |
| Models/AppointmentSlot.php | 3 | 3 | 9 |
| Http/Controllers/AppointmentController.php | 1 | 9 | 9 |
| Http/Controllers/AuthController.php | 1 | 7 | 7 |
| Models/Appointment.php | 2 | 3 | 6 |
| Http/Controllers/Admin/AppointmentSlotController.php | 1 | 4 | 4 |
| Http/Controllers/DoctorScheduleController.php | 3 | 1 | 3 |
| Notifications/AppointmentBookedNotification.php | 1 | 3 | 3 |
| Notifications/AppointmentCancelledNotification.php | 1 | 3 | 3 |
| Rules/AppointmentCancellationRule.php | 1 | 3 | 3 |
| Models/User.php | 2 | 1 | 2 |
| Notifications/WelcomeNotification.php | 1 | 2 | 2 |
| Providers/AppServiceProvider.php | 1 | 2 | 2 |
| Http/Controllers/DoctorController.php | 1 | 1 | 1 |
| Http/Middleware/EnsureUserIsAdmin.php | 1 | 1 | 1 |
| Http/Controllers/Controller.php | 1 | 0 | 0 |
| Models/Doctor.php | 1 | 0 | 0 |

## Рефакторинг

## Выбор рефакторингов

1. [#36](https://github.com/Knojeks/specialist-booking-service/issues/36):
   выделить общее правило доступности слота.
   AppointmentController: 1 коммит, сумма CCN2 — 9,
   показатель hotspot — 9.
   Проверки доступности повторяются в create() и store().

2. [#41](https://github.com/Knojeks/specialist-booking-service/issues/41):
   выделить операцию отмены записи.
   MyAppointmentController: 3 коммита, сумма CCN2 — 5,
   показатель hotspot — 15, самый высокий в проекте.
   Выделить транзакцию, блокировки, проверку правила
   и сохранение отмены в отдельный класс.


## Диаграмма hotspots

![Частота изменений и сложность PHP-файлов](hotspots.svg)

## Воспроизведение анализа

Из корня репозитория в PowerShell получить частоту изменений:

```powershell
git log 17d6acb --format=format: --name-only -- src/specialist-booking-service/app |
    Where-Object { $_.Trim() -ne '' } |
    Group-Object |
    Sort-Object Count -Descending |
    Select-Object Count, Name
```

Метрики сложности получены на коммите 17d6acb командой
из папки src/specialist-booking-service:

```powershell
New-Item -ItemType Directory -Force reports
php vendor/bin/pdepend --summary-xml=reports/pdepend-summary.xml app
```

Для каждого файла суммированы значения ccn2 его методов.
Частота изменений и сложность сохранены в hotspots.csv.
Столбец score рассчитан как commits × ccn2.

Построить диаграмму из сохранённого CSV, находясь в корне репозитория:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File docs/03-quality/plot-hotspots.ps1
```

## Рефакторинг #36: правило доступности слота

Проверки времени начала и занятости слота выделены
в SlotAvailabilityRule и используются в create() и store().
При сохранении проверка остаётся внутри транзакции
после блокировки слота.

| Метрика CCN2 | До | После |
|---|---:|---:|
| AppointmentController::create() | 4 | 2 |
| AppointmentController::store() | 5 | 4 |
| AppointmentController, сумма | 9 | 6 |
| SlotAvailabilityRule::error() | — | 3 |
| Весь app, сумма | 48 | 48 |

Контроллер стал проще, общая сложность приложения сохранилась.
Добавлены 5 модульных тестов правила.
Все 38 тестов проходят, выполнено 189 проверок.

Дублирование jscpd: 2,11% → 2,06%.
Количество повторяющихся строк осталось равным 16;
процент снизился из-за увеличения общего объёма кода.

## Рефакторинг #41: операция отмены записи

Транзакция, блокировки, проверка правила и сохранение отмены
выделены из MyAppointmentController в действие CancelAppointment.
Проверка прав доступа, уведомление и HTTP-ответ остаются
в контроллере. Порядок блокировок сохранён.

| Метрика | До | После |
|---|---:|---:|
| CCN2 метода cancel() | 3 | 2 |
| Строк в методе cancel() | 53 | 32 |
| Сумма CCN2 MyAppointmentController | 5 | 4 |
| Сумма CCN2 CancelAppointment | — | 3 |
| Сумма CCN2 всего app | 48 | 50 |

Контроллер стал короче и проще.
Общая сумма CCN2 выросла из-за появления двух методов каждый с базовой сложностью 1.
Все 38 тестов проходят, выполнено 189 проверок.


Дублирование jscpd: 2,06% → 2%.
Количество повторяющихся строк осталось равным 16;
процент снизился из-за увеличения общего объёма кода.