#!/usr/bin/env bash
# 学習用データの初期化。対象は下記の2つのVolumeとMailpitの受信メールだけ。
# SQLやFLUSHALLは使わない。接続先の設定を誤っても、外部のDBやRedisのデータは消えない。
set -euo pipefail
cd "$(dirname "$0")/.."

PROJECT=laravel-lab
VOLUMES=("${PROJECT}_mysql-data" "${PROJECT}_redis-data")
unset COMPOSE_FILE COMPOSE_PROJECT_NAME
DC=(docker compose -p "$PROJECT" -f compose.yaml)

env_value() { grep -E "^$1=" .env | tail -1 | cut -d= -f2- | tr -d "\"'" ; }

# 再作成後のMigrationとSeederが外部へ書き込まないよう、接続先を確かめる。
[ -f .env ] || { echo '.env がありません。make setup を実行してください。' >&2; exit 1; }
[ "$(env_value DB_HOST)" = mysql ] && [ "$(env_value REDIS_HOST)" = redis ] \
    || { echo '中止: DB_HOST=mysql、REDIS_HOST=redis 以外の接続先では実行しません。' >&2; exit 1; }
if grep -qE '^(DB_URL|REDIS_URL)=.+' .env; then
    echo '中止: DB_URL / REDIS_URL が設定されています。' >&2; exit 1
fi

# 名前だけでなく、Composeが付けたラベルでも所有を確かめる。
existing=()
for v in "${VOLUMES[@]}"; do
    docker volume inspect "$v" >/dev/null 2>&1 || continue
    owner=$(docker volume inspect -f '{{ index .Labels "com.docker.compose.project" }}' "$v")
    [ "$owner" = "$PROJECT" ] || { echo "中止: $v はこのプロジェクトのVolumeではありません。" >&2; exit 1; }
    existing+=("$v")
done

cat <<MSG
次のデータをすべて削除し、作り直します。元には戻せません。

  - MySQL:   laravel_lab と laravel_lab_test (${VOLUMES[0]})
  - Redis:   Session・Cache・Queue・Lock (${VOLUMES[1]})
  - Mailpit: 受信メール

MSG
read -r -p '続けるには reset と入力してください: ' answer || true
[ "${answer:-}" = reset ] || { echo '中止しました。何も削除していません。'; exit 1; }

"${DC[@]}" down
[ ${#existing[@]} -eq 0 ] || docker volume rm "${existing[@]}"
"${DC[@]}" up -d --wait
"${DC[@]}" exec -T app php artisan config:clear
"${DC[@]}" exec -T app php artisan migrate --force
"${DC[@]}" exec -T app php artisan db:seed --force
echo '初期化が完了しました。'
