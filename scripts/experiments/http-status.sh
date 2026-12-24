#!/usr/bin/env bash
# 実験: 9種類のHTTPステータスを、実際のHTTPリクエストで発生させる。
# 商品を1件作り、最後に削除する。手順と考察は docs/experiments/http-status.md を参照。
set -euo pipefail

BASE=http://127.0.0.1:8080/api
body=$(mktemp)
id=
cleanup() {
    rm -f "$body"
    [ -z "$id" ] || curl -s -o /dev/null -X DELETE "$BASE/products/$id"
}
trap cleanup EXIT

fail=0
request() { # request 期待するステータス メソッド パス [JSON]
    local expected=$1 method=$2 path=$3 actual mark=OK
    local args=(-s -o "$body" -w '%{http_code}' -X "$method" -H 'Accept: application/json')
    [ $# -lt 4 ] || args+=(-H 'Content-Type: application/json' -d "$4")
    actual=$(curl "${args[@]}" "$BASE$path")
    [ "$actual" = "$expected" ] || { mark=NG; fail=1; }
    printf '%s  %s  %-6s %s\n' "$mark" "$actual" "$method" "$path"
}

echo '# 業務API'
request 200 GET '/products?per_page=1'
request 201 POST /products '{"name":"ステータス確認用","price":100}'
id=$(python3 -c 'import json, sys; print(json.load(sys.stdin)["data"]["id"])' < "$body")
request 200 PATCH "/products/$id" '{"price":200}'
request 422 POST /products '{"name":"","price":-1}'
request 204 DELETE "/products/$id"
request 404 GET "/products/$id"
id=

echo '# 実験専用ルート'
request 401 GET /lab/status/401
request 403 GET /lab/status/403
request 500 GET /lab/status/500
for _ in 1 2 3; do curl -s -o /dev/null "$BASE/lab/throttle"; done
request 429 GET /lab/throttle

exit "$fail"
