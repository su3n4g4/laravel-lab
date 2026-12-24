# 実験: インスタンスの生存期間

機能ID: DI-05、DI-06

## 実験目的

登録方法による共有範囲の違いを、同一リクエスト内と別リクエストで比べる。

## 前提条件

`make up` が成功している。ホストに `python3` がある。

## 実行前に予測すること

- singletonは、次のリクエストでも同じインスタンスか
- 同じPIDの子プロセスが処理した2つのリクエストではどうか

## 実行方法

```bash
# 同一リクエスト内
curl -s http://localhost:8080/api/lab/lifetime | python3 -m json.tool
# 別リクエストとの比較(上のURLを8回呼び、UUIDの先頭8文字を並べる)
./scripts/experiments/container-lifetime.sh
```

## 確認するログ

```bash
docker compose logs --tail=20 app
```

「インスタンスを生成」の回数は、実際に `new` された回数と一致する。1リクエストで、bindは3回、scopedは2回、singletonは1回生成される。

`forgetScopedInstances()` より後のログには `request_id` が付かない。IDを保持するLaravelの `Context` もscopedで登録されており、一緒に破棄されるため。

## 確認するDB・Redisのデータ

なし。インスタンスはPHPプロセスのメモリにだけある。

## 期待結果

| 登録 | 同一リクエスト内 | scopedの破棄後 | 別リクエスト |
| --- | --- | --- | --- |
| bind | 別 | 別 | 別 |
| singleton | 同じ | 同じ | 別 |
| scoped | 同じ | **別** | 別 |
| instance | 同じ | 同じ | 別 |

同じPIDが再び現れても、Applicationとすべてのインスタンスは別のものになる。2026-12-24に同じ結果を確認した。

## 条件を変更した場合の挙動

`forgetScopedInstances()` は、実験のためにControllerから呼んでいる。この行を消すと、scopedとsingletonの結果は同じになる。

## 元の状態への戻し方

変更したファイルを `git restore` で戻す。実行だけなら不要。

## 考察用の質問

1. PIDが同じなのに、singletonが別になるのはなぜか
2. HTTPしか使わないアプリケーションで、scopedを選ぶ意味はあるか
3. ログインユーザーの情報をsingletonに持たせると、Workerで何が起きるか
