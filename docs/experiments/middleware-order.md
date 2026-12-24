# 実験: Middlewareの実行順序

機能ID: MW-01、MW-02

## 実験目的

前処理、後処理、中断、`terminate()` の順序を確認する。

## 前提条件

`make up` が成功している。

## 実行前に予測すること

- 後処理は、外側と内側のどちらが先か
- 内側で中断したとき、外側の後処理は実行されるか

## 実行方法

```bash
curl -s http://localhost:8080/api/lab/middleware          | python3 -m json.tool --no-ensure-ascii
curl -s "http://localhost:8080/api/lab/middleware?stop=1" | python3 -m json.tool --no-ensure-ascii
```

## 確認するログ

```bash
docker compose logs --tail=20 app
```

- `outer: terminate` は応答には載らず、ログにだけ出る
- `OuterMiddleware` の「インスタンスを生成」が、1リクエストで2回出る

## 確認するDB・Redisのデータ

なし。

## 期待結果

- 通常: outer前 → inner前 → controller → inner後 → outer後
- `stop=1`: outer前 → inner前 → inner中断 → outer後。HTTP 403
- `terminate` のUUIDは、応答の `outer_uuid` と異なる

2026-12-24に同じ結果を確認した。

## 条件を変更した場合の挙動

`LabServiceProvider` で `OuterMiddleware` を `singleton` として登録すると、`terminate` のUUIDは一致すると考えられる(未検証)。

## 元の状態への戻し方

変更したファイルを `git restore` で戻す。

## 考察用の質問

1. 認証のMiddlewareは、外側と内側のどちらに置くべきか
2. 処理時間を測るMiddlewareを作るなら、開始時刻をどこに保存するか
3. `terminate()` に時間のかかる処理を書くと、PHP-FPMの子プロセスはどうなるか
