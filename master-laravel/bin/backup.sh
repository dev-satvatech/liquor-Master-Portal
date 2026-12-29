#!/usr/bin/env bash
#
# Saves the database, the images and .env of this application in one dated folder.
#
#   bin/backup.sh [folder] [days to keep]      default: ~/backups/liquor-master 14
#
# The database user and password come from ~/.my.cnf, see DEPLOYMENT.md.
# The backup contains .env with APP_KEY, so keep it private and outside public_html.

set -euo pipefail
umask 077

app="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
target="${1:-$HOME/backups/liquor-master}"
days="${2:-14}"

if ! [[ "$days" =~ ^[1-9][0-9]*$ ]]; then
    echo "The number of days must be 1 or more." >&2
    exit 1
fi

target="$(realpath -m "$target")"

if [[ "$target/" == "$app"/* || "$target/" == */public_html/* ]]; then
    echo "Choose a folder outside the application and outside public_html: $target" >&2
    exit 1
fi

setting() {
    sed -n "s/^$1=//p" "$app/.env" | tail -n 1 | tr -d "\"'\r"
}

name="$(date -u +%Y-%m-%d_%H%M%S)"
mkdir -p "$target"
partial="$target/.partial-$name"
trap 'rm -rf "$partial"' EXIT
mkdir "$partial"

host="$(setting DB_HOST)"
port="$(setting DB_PORT)"
mysqldump --host="${host:-127.0.0.1}" --port="${port:-3306}" \
    --single-transaction --no-tablespaces --default-character-set=utf8mb4 \
    "$(setting DB_DATABASE)" | gzip > "$partial/database.sql.gz"
tar -czf "$partial/images.tar.gz" -C "$app/storage/app" public private
cp "$app/.env" "$partial/env"

# Only a complete backup gets its final name.
mv "$partial" "$target/$name"
echo "Backup saved: $target/$name"

# Only folders this script made, and only after a new backup succeeded.
find "$target" -mindepth 1 -maxdepth 1 -type d -name '20??-??-??_??????' -mtime "+$((days - 1))" -exec rm -rf {} +
