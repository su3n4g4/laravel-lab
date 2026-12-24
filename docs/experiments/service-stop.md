# 実験: サービス停止と影響範囲

機能ID: ENV-08

## 実験目的

MySQL、Redis、appを1つずつ止め、エラーがどの層で発生するかを区別する。

## 前提条件

- `make up` が成功している
- データは変更しないため、初期データは問わない

## 実行前に予測すること

- MySQLが止まったとき、Laravelは応答できるか
- appが止まったとき、エラーを返すのは誰か。応答はJSONか

## 実行方法

```bash
./scripts/experiments/service-stop.sh
```

スクリプトは、mysql・redis・appのそれぞれについて次を順に実行する。

```bash
docker compose stop mysql
curl -s -w '\n-> HTTP %{http_code}\n' http://127.0.0.1:8080/api/health
docker compose up -d --wait mysql
```

## 確認するログ

```bash
docker compose logs --tail=20 app
docker compose logs --tail=20 nginx
```

- app: 「ヘルスチェックで接続に失敗」と例外クラス
- nginx: `upstream=` と `upstream_time=`

## 確認するDB・Redisのデータ

なし。この実験はデータを変更しない。

## 期待結果

| 停止 | HTTP | 本文 | 応答を作ったもの |
| --- | --- | --- | --- |
| なし | 200 | JSON | Laravel |
| mysql | 503 | `mysql` だけが `error` | Laravel |
| redis | 503 | `redis` だけが `error` | Laravel |
| app | 502 | HTML | nginx |

2026-12-24に同じ結果を確認した。

## 条件を変更した場合の挙動

- `docker compose stop worker` ではヘルスチェックは200のまま。このAPIはWorkerを確認しない
- `nginx.conf` の `fastcgi_connect_timeout` を外すと、app停止直後の応答が大きく遅れることがある。nginxが古いIPを数秒間覚えているため。この環境では30秒待っても応答がなかった

## 元の状態への戻し方

スクリプトは、途中で失敗しても最後に次を実行する。

```bash
docker compose up -d --wait
```

## 考察用の質問

1. MySQLが止まってもLaravelが応答できるのはなぜか。DBへの接続はいつ始まるか
2. 接続失敗を500ではなく503で返す意味は何か
3. このAPIをコンテナのHealthcheckに使うと、MySQLの停止時に何が起きるか
