#!/usr/bin/env bash
# 実験: 設定キャッシュの有無で、env() と config() の結果がどう変わるかを比べる。
# .env は変更しない。手順と考察は docs/experiments/config-cache.md を参照。
set -euo pipefail
cd "$(dirname "$0")/../.."

clear_cache() { docker compose exec -T app php artisan config:clear >/dev/null; }
trap 'echo; echo "# 後片付け: php artisan config:clear"; clear_cache' EXIT

show() {
    curl -fsS http://127.0.0.1:8080/api/lab/config | python3 -c '
import json, sys
d = json.load(sys.stdin)
print("config_cached =", d["config_cached"], "/ env() =", d["app_name"]["env()"], "/ config() =", d["app_name"]["config()"])'
}

echo '# 1. キャッシュなし(php artisan config:clear)'
clear_cache
show

echo; echo '# 2. キャッシュあり(php artisan config:cache)'
docker compose exec -T app php artisan config:cache >/dev/null
show

echo; echo '# 3. 別の値で作ったキャッシュ(APP_NAME=from-cache php artisan config:cache)'
echo '#    .env のAPP_NAMEは変えていない'
clear_cache
docker compose exec -T -e APP_NAME=from-cache app php artisan config:cache >/dev/null
show

echo; echo '# 4. キャッシュを削除(php artisan config:clear)'
clear_cache
show
