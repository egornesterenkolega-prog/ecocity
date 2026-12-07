# db/

- `er-diagram.mmd` / `er-diagram.png` — ER-диаграмма всех таблиц (столбцы, PK/FK/UK, кардинальность связей). Исходник — Mermaid; перерисовать: `mmdc -i er-diagram.mmd -o er-diagram.png -w 2400 -b white`.
- `make-dump.sh` — формирует `db/ecocity.sql` (mysqldump структуры и демонстрационных данных).
- `ecocity.sql` — **не лежит в репозитории, пока не создан**: файл нужно получить на машине с MySQL 8,
  выполнив `bash db/make-dump.sh` (скрипт сам выполнит `php artisan migrate:fresh --seed` по настройкам из `ecocity/.env`).
  Дамп получается из миграций, поэтому содержит внешние ключи, UNIQUE- и CHECK-ограничения, индексы и генерируемые столбцы.
  Подготовить его вручную без MySQL невозможно (в среде автора MySQL не было), поэтому поддельного дампа здесь нет.
- Нагрузочные данные (не входят в дамп): `php artisan db:seed --class=LoadTestSeeder`.
