#!/bin/sh
set -eu
umask 077

# さくらのレンタルサーバー（FreeBSD）CRON 環境では PATH が初期化されるため明示設定
PATH="/usr/local/bin:/usr/bin:/bin:${PATH:-}"
export PATH

SCRIPT_DIR="$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)"
APP_DIR="$(CDPATH= cd -- "$SCRIPT_DIR/.." && pwd)"

if [ -n "${PHP_BIN:-}" ]; then
    PHP="$PHP_BIN"
elif [ -x "/usr/local/bin/php" ]; then
    PHP="/usr/local/bin/php"
else
    PHP="$(command -v php || true)"
fi

if [ -z "$PHP" ] || [ ! -x "$PHP" ]; then
    printf 'Error: php binary not found.\n' >&2
    exit 1
fi

cd "$APP_DIR"
exec "$PHP" "$APP_DIR/artisan" db:backup --silent-on-success "$@"
