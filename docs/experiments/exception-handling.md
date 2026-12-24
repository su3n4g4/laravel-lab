# 実験: 例外の記録と応答

機能ID: EX-01、EX-02

## 実験目的

例外の種類によって、HTTPの応答とログの有無がどう変わるかを確認する。

## 前提条件

`make up` が成功している。

## 実行前に予測すること

- 404と500のどちらがログに残るか
- `report()` を呼ぶと、処理は止まるか

## 実行方法

```bash
for t in unhandled http self-rendering binding reported; do
  curl -s -o /dev/null -w "$t %{http_code}\n" "http://localhost:8080/api/lab/exception?type=$t"
done
```

## 確認するログ

```bash
docker compose logs --since 1m app | grep ERROR
```

応答の `X-Request-Id` は `curl -i` で確認できる。

## 確認するDB・Redisのデータ

なし。

## 期待結果

| type | HTTP | ログ |
| --- | --- | --- |
| unhandled | 500 | あり |
| http | 404 | なし |
| self-rendering | 409 | あり(追加情報 `lab` 付き) |
| binding | 500 | あり |
| reported | 200 | あり |

2026-12-24に同じ結果を確認した。

## 条件を変更した場合の挙動

`.env` の `APP_DEBUG` を `false` にすると、`unhandled` の本文は `{"message": "Server Error"}` だけになる。

## 元の状態への戻し方

`.env` の `APP_DEBUG` を `true` に戻す。

## 考察用の質問

1. 本番で `APP_DEBUG=true` にすると、何が漏れるか
2. 在庫不足は、例外と通常の戻り値のどちらで表すべきか。HTTPステータスは何か
3. 外部APIの失敗を `reported` のように扱ってよいのは、どんなときか
