# Нагрузочное тестирование расписания

Все команды выполняются из корня репозитория в PowerShell.

## Подготовка

```powershell
docker compose -p booking-perf -f load/compose.yml up -d --build
```

При первом заполнении пустой нагрузочной базы:

```powershell
docker compose -p booking-perf -f load/compose.yml exec app php artisan db:seed --class=PerformanceSeeder --force
```

Сидер выводит идентификатор врача и дату расписания.
Повторный запуск при наличии слотов останавливается.

## Параметры k6

```powershell
$k6Image = "grafana/k6@sha256:3d8e5c7f1d53ec59408c2ffbd9943602a0985ffcbd4a2430ec00f3ffca89796e"
$testDate = "2026-12-09"
New-Item -ItemType Directory -Force load/results
```

Для новых данных заменить testDate датой из вывода сидера.
В измерениях использован врач с ID 1.
Другой ID передаётся параметром --env DOCTOR_ID=ID.

## Исходное состояние

```powershell
docker compose -p booking-perf -f load/compose.yml exec app php artisan config:clear
```

Прогрев:

```powershell
docker run --rm --network booking-perf_default -v "${PWD}/load:/scripts:ro" $k6Image run --no-thresholds --env TEST_DATE=$testDate --env RATE=50 --env DURATION=10s /scripts/schedule.js
```

Три измерения:

```powershell
1..3 | ForEach-Object {
    docker run --rm --network booking-perf_default -v "${PWD}/load:/scripts:ro" -v "${PWD}/load/results:/results" $k6Image run --env TEST_DATE=$testDate --summary-export=/results/before-$_.json /scripts/schedule.js
}
```

## После оптимизации

```powershell
docker compose -p booking-perf -f load/compose.yml exec app php artisan config:cache
```

Повторить прогрев, затем:

```powershell
1..3 | ForEach-Object {
    docker run --rm --network booking-perf_default -v "${PWD}/load:/scripts:ro" -v "${PWD}/load/results:/results" $k6Image run --env TEST_DATE=$testDate --summary-export=/results/after-$_.json /scripts/schedule.js
}
```

## Сводная таблица

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File load/summarize.ps1
```

Результат: load/results/comparison.csv.
Повторные запуски с теми же именами перезаписывают файлы результатов.

## Анализ SQL

В explain-schedule.sql указаны врач и дата исходного эксперимента.
При изменении данных обновить эти значения.

```powershell
Get-Content load/explain-schedule.sql |
    docker compose -p booking-perf -f load/compose.yml exec -T db psql -U booking_perf -d booking_perf -v ON_ERROR_STOP=1
```

## Профилирование

profile-request.php измеряет загрузку приложения, подключение
к базе, обработку страницы и время SQL.
Внутри скрипта указаны врач и дата исходного эксперимента.

Для HTTP-профиля скрипт временно копируется
в public/_profile.php только нагрузочного контейнера.
После измерений временный файл удаляется.

## Остановка

```powershell
docker compose -p booking-perf -f load/compose.yml stop
```