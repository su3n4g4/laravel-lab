# 実験: HTTPステータス

機能ID: HTTP-07、HTTP-08

## 実験目的

9種類のHTTPステータスを発生させ、それぞれを誰が決めているかを区別する。

## 前提条件

`make up` と `make migrate` が成功している。ホストに `python3` がある。

## 実行前に予測すること

- `ProductController` には201を指定するコードがない。誰が201にするのか
- 回数制限の記録は、どこに保存されるか

## 実行方法

```bash
./scripts/experiments/http-status.sh
```

商品を1件作り、更新・削除しながら各ステータスを確認する。429のために `/api/lab/throttle` を4回呼ぶ。
内部のコマンドは次の形の `curl`。

```bash
curl -s -o /dev/null -w '%{http_code}\n' -X POST -H 'Content-Type: application/json' \
  -d '{"name":"ステータス確認用","price":100}' http://localhost:8080/api/products
```

回数制限の残りは、ヘッダーで確認する。

```bash
curl -s -i http://localhost:8080/api/lab/throttle | grep -iE '^HTTP|ratelimit|retry'
```

## 確認するログ

`docker compose logs --since 1m app | grep ERROR`。500だけが残る。

## 確認するDB・Redisのデータ

```bash
docker compose exec redis redis-cli -n 1 --scan --pattern 'lab:cache:lab-throttle*'
```

回数と、解除される時刻(`:timer`)の2つのキーがある。

## 期待結果

| HTTP | 決めているもの | 発生させる場所 |
| --- | --- | --- |
| 200 | API Resource | 業務API |
| 201 | `ResourceResponse`(作成直後のモデル) | 業務API |
| 204 | `response()->noContent()` | 業務API |
| 401 | `AuthenticationException` | 実験専用ルート |
| 403 | `AuthorizationException` | 実験専用ルート |
| 404 | Route Model Binding | 業務API |
| 422 | `ValidationException` | 業務API |
| 429 | `throttle` Middleware | 実験専用ルート |
| 500 | 捕まえられなかった例外 | 実験専用ルート |

2026-12-25に9種類すべてを確認した。401と403は例外を直接投げている。認証・認可を通る経路はPhase 4で確認する。

## 条件を変更した場合の挙動

最後の実行から1分待つと、`/api/lab/throttle` は再び200を返す。

## 元の状態への戻し方

商品はスクリプトが削除する。回数制限の記録は1分で消える。

## 考察用の質問

1. 401と403は、クライアントに何を伝え分けているか
2. 回数制限の記録をPHPのメモリに置くと、なぜ正しく数えられないか
3. ログイン前の利用者は何で区別されるか。同じ回線の利用者が多いと何が起きるか
