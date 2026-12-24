#!/bin/bash
# MySQLのデータが空のときだけ、公式イメージのentrypointから実行される。
# 開発用DB(MYSQL_DATABASE)とは別に、テスト専用DBを作る。
set -euo pipefail

MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot <<SQL
CREATE DATABASE IF NOT EXISTS laravel_lab_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON laravel_lab_test.* TO '${MYSQL_USER}'@'%';
SQL
