#!/usr/bin/env bash
# 実際のコンテナを使った結合確認。確認用の商品を1件作って削除する以外、開発用データは変更しない。
set -uo pipefail
cd "$(dirname "$0")/.."

fail=0
check() { # check "説明" コマンド...
    local name=$1; shift
    if "$@" >/dev/null 2>&1; then echo "OK   $name"; else echo "NG   $name"; fail=1; fi
}
status_is() { [ "$(curl -s -m 10 -o /dev/null -w '%{http_code}' "http://127.0.0.1:8080$2")" = "$1" ]; }

echo '== コンテナ (docker compose ps)'
for s in nginx app worker scheduler mysql redis mailpit; do
    check "$s がhealthy" test "$(docker inspect -f '{{.State.Health.Status}}' "$(docker compose ps -q "$s")" 2>/dev/null)" = healthy
done

echo '== HTTP (curl)'
check 'GET /api/health が200' status_is 200 /api/health
check '未定義のAPIが404' status_is 404 /api/undefined
check '.env が公開されていない' status_is 404 /.env
check 'Mailpitの画面' curl -fsS -m 10 http://127.0.0.1:8025/readyz

echo '== 実験機能の限定 (php artisan route:list)'
routes() { docker compose exec -T -e APP_ENV="$1" app php artisan route:list --json 2>/dev/null | tr -d '\\'; }
local_routes=$(routes local)
production_routes=$(routes production)
check 'localでは実験ルートがある' grep -q '"api/lab/config"' <<<"$local_routes"
# 一覧の取得自体に失敗した場合を合格にしないよう、業務ルートがあることも確かめる。
check 'productionでも業務ルートはある' grep -q '"api/health"' <<<"$production_routes"
check 'productionでは実験ルートがない' bash -c '! grep -q "api/lab" <<<"$1"' _ "$production_routes"
check 'productionでは商品の更新系ルートがない' bash -c 'grep -q products.index <<<"$1" && ! grep -qE "products\.(store|update|destroy)" <<<"$1"' _ "$production_routes"

echo '== HTTPステータス (scripts/experiments/http-status.sh)'
./scripts/experiments/http-status.sh || fail=1

echo '== 公開範囲 (docker compose ps)'
publishers=$(docker compose ps --format '{{range .Publishers}}{{if .PublishedPort}}{{println .URL}}{{end}}{{end}}' | grep -v '^$' | sort -u)
check '公開アドレスが127.0.0.1だけ' test "$publishers" = 127.0.0.1

echo '== Laravelからの接続 (tests/Integration)'
docker compose exec -T app php artisan config:clear >/dev/null
docker compose exec -T app php artisan test --testsuite=Integration || fail=1

echo
if [ "$fail" -eq 0 ]; then echo '結合確認: すべて成功'; else echo '結合確認: 失敗あり'; fi
exit "$fail"
