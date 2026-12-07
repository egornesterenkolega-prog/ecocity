#!/usr/bin/env bash
# Формирует db/ecocity.sql: структура (FK, UNIQUE, CHECK, индексы, генерируемые столбцы) + демо-данные.
# Требуется: PHP, Composer-зависимости, MySQL 8 и mysqldump; настроенный ecocity/.env.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT/ecocity"

get_env() { grep -E "^$1=" .env | head -n1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//'; }
DB_HOST="$(get_env DB_HOST)"; DB_PORT="$(get_env DB_PORT)"
DB_DATABASE="$(get_env DB_DATABASE)"; DB_USERNAME="$(get_env DB_USERNAME)"; DB_PASSWORD="$(get_env DB_PASSWORD)"

php artisan migrate:fresh --seed --force
MYSQL_PWD="$DB_PASSWORD" mysqldump --routines --single-transaction --default-character-set=utf8mb4 \
  -h"${DB_HOST:-127.0.0.1}" -P"${DB_PORT:-3306}" -u"$DB_USERNAME" "$DB_DATABASE" > "$ROOT/db/ecocity.sql"
echo "Готово: $ROOT/db/ecocity.sql"
