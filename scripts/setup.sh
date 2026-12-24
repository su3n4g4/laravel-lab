#!/usr/bin/env bash
# 初期構築。何度実行しても、既存の .env とデータは残る。
set -euo pipefail
cd "$(dirname "$0")/.."

step() { printf '\n==> %s\n' "$*"; }

command -v docker >/dev/null || { echo 'docker が見つかりません' >&2; exit 1; }
docker compose version >/dev/null

if [ ! -f .env ]; then
    # MySQLのパスワードはVolumeの初期化時に決まる。新しい .env とは一致しないため先に止める。
    if docker volume inspect laravel-lab_mysql-data >/dev/null 2>&1; then
        echo '.env がありませんが、MySQLのVolume(laravel-lab_mysql-data)が残っています。' >&2
        echo '元の .env を戻すか、データが不要なら make down の後に次を実行してください:' >&2
        echo '  docker volume rm laravel-lab_mysql-data' >&2
        exit 1
    fi
    step '.env を作成(パスワードは乱数で生成し、画面には表示しない)'
    umask 077
    random() { od -An -N24 -tx1 /dev/urandom | tr -d ' \n'; }
    sed -e "s/^APP_UID=.*/APP_UID=$(id -u)/" \
        -e "s/^APP_GID=.*/APP_GID=$(id -g)/" \
        -e "s/^DB_PASSWORD=.*/DB_PASSWORD=$(random)/" \
        -e "s/^DB_ROOT_PASSWORD=.*/DB_ROOT_PASSWORD=$(random)/" \
        .env.example > .env.tmp
    mv .env.tmp .env
    umask 022
fi

step 'PHPイメージをビルド: docker compose build app'
docker compose build app

step '依存パッケージを導入: composer install'
docker compose run --rm --no-deps app composer install --no-interaction --no-progress

if grep -q '^APP_KEY=$' .env; then
    step 'APP_KEYを生成: php artisan key:generate'
    docker compose run --rm --no-deps app php artisan key:generate
fi

step '全コンテナを起動: docker compose up -d --wait'
docker compose up -d --wait

step 'テーブルを作成: php artisan migrate'
docker compose exec -T app php artisan migrate --force

step '初期データを投入: php artisan db:seed'
docker compose exec -T app php artisan db:seed --force

step '完了'
echo 'API:     http://localhost:8080/api/health'
echo 'Mailpit: http://localhost:8025'
