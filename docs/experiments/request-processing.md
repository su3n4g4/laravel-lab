# 実験: リクエスト処理の順序

機能ID: HTTP-01〜HTTP-06

## 実験目的

ルート、Binding、検証、Controllerのうち、どれが先に働くかを、わざと失敗させて確かめる。

## 前提条件

`make up`、`make migrate`、`make seed` が成功している。商品1が存在し、商品99999は存在しない。

## 実行前に予測すること

- 存在しない商品に不正な価格を送ると、404と422のどちらか
- 壊れたJSONを送ると、400と422のどちらか

## 実行方法

```bash
B=http://localhost:8080/api
send() { curl -s -o /dev/null -w "$1 $2 %{http_code}\n" -X "$1" -H 'Content-Type: application/json' -d "$3" "$B$2"; }

send PATCH /products/99999 '{"price":-1}'
send PATCH /products/1     '{"price":-1}'
send POST  /products       '{"name":'
send PUT   /products/1     '{}'
send GET   /products/1abc  ''
curl -s "$B/products?per_page=1&page=2" | python3 -m json.tool --no-ensure-ascii | head -30
```

検証に失敗するリクエストだけなので、データは変わらない。

## 確認するログ

`docker compose logs --tail=20 app`。404や422はログに残らない([exception.md](../exception.md))。

## 確認するDB・Redisのデータ

```bash
docker compose exec app php artisan tinker --execute 'echo App\Models\Product::count();'
```

実行前後で件数は変わらない。

## 期待結果

| リクエスト | HTTP | 失敗した段階 |
| --- | --- | --- |
| PATCH /products/99999 | 404 | Binding |
| PATCH /products/1 | 422 | 検証 |
| POST /products(壊れたJSON) | 422 | 検証 |
| PUT /products/1 | 405 | ルートの選択 |
| GET /products/1abc | 404 | ルートの選択 |

一覧の応答には `data`、`links`、`meta` が含まれる。2026-12-25に同じ結果を確認した。

## 条件を変更した場合の挙動

`routes/api.php` の `whereNumber('product')` を外すと、`/products/1abc` は商品1を返すと考えられる(未検証。同じ条件のSQLが商品1に一致することは確認済み)。

## 元の状態への戻し方

変更したファイルを `git restore routes/api.php` で戻す。

## 考察用の質問

1. 認可を検証より先に行うのはなぜか
2. 壊れたJSONに400を返したいなら、どの段階で判定すべきか
3. `ProductResource` を使わずにモデルを直接返すと、列を追加したときに何が起きるか
