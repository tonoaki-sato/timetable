#!/bin/sh
set -eu
umask 077

if [ "${1:-}" != "--confirm-production" ]; then
    cat >&2 <<'EOF'
Usage: sh scripts/sakura-harden-permissions.sh --confirm-production

[WARNING] このスクリプトは本番さくらレンタルサーバー（同一ユーザー実行環境）専用です。
ローカル開発環境（WebサーバーとCLIの実行ユーザーが異なる環境）で実行すると、
.env が 0600 になりブラウザアクセスが 500 エラーになります。

適用対象:
  - .env                                        -> 0600
  - scripts/sakura-db-backup.sh                 -> 0700
  - scripts/sakura-harden-permissions.sh        -> 0700
  - storage/, bootstrap/cache/ (dir / file)     -> 0700 / 0600
  - public/ (dir / file)                        -> 0755 / 0644
EOF
    exit 1
fi

SCRIPT_DIR="$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)"
APP_DIR="$(CDPATH= cd -- "$SCRIPT_DIR/.." && pwd)"

if [ -f "$APP_DIR/.env" ]; then
    chmod 600 "$APP_DIR/.env"
fi

for script in "$APP_DIR/scripts/sakura-db-backup.sh" "$APP_DIR/scripts/sakura-harden-permissions.sh"; do
    if [ -f "$script" ]; then
        chmod 700 "$script"
    fi
done

for dir in "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"; do
    if [ -d "$dir" ]; then
        find "$dir" -type d -exec chmod 700 {} +
        find "$dir" -type f -exec chmod 600 {} +
    fi
done

if [ -d "$APP_DIR/public" ]; then
    find "$APP_DIR/public" -type d -exec chmod 755 {} +
    find "$APP_DIR/public" -type f -exec chmod 644 {} +
fi

echo "Permissions hardened for: $APP_DIR"
if [ -f "$APP_DIR/.env" ]; then
    ls -la "$APP_DIR/.env"
fi
