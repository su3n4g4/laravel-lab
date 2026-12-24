# 実験: 設定キャッシュの有無

機能ID: CONFIG-01

## 実験目的

設定キャッシュによって、`.env` の読み込みと `env()` の結果がどう変わるかを確認する。

## 前提条件

`make up` が成功している。ホストに `python3` がある。

## 実行前に予測すること

- キャッシュがあるとき、Controllerで呼んだ `env('APP_NAME')` は何を返すか
- `.env` とキャッシュの値が違うとき、どちらが使われるか

## 実行方法

```bash
./scripts/experiments/config-cache.sh
```

スクリプトは次を実行し、各段階で `/api/lab/config` を呼ぶ。`.env` は変更しない。

```bash
docker compose exec app php artisan config:clear
docker compose exec app php artisan config:cache
docker compose exec -e APP_NAME=from-cache app php artisan config:cache
docker compose exec app php artisan config:clear
```

## 確認するログ

なし。

## 確認するDB・Redisのデータ

なし。キャッシュは `bootstrap/cache/config.php` にある。**パスワードを含むため、内容を共有しない。**

## 期待結果

| 状態 | `env()` | `config()` |
| --- | --- | --- |
| キャッシュなし | laravel-lab | laravel-lab |
| キャッシュあり | null | laravel-lab |
| 別の値で作ったキャッシュ | null | from-cache |

2026-12-24に同じ結果を確認した。

## 条件を変更した場合の挙動

キャッシュがあるまま `php artisan test` を実行すると、`tests/TestCase.php` の例外で止まる。

## 元の状態への戻し方

スクリプトは、途中で失敗しても最後に `php artisan config:clear` を実行する。

## 考察用の質問

1. `config/*.php` 以外で `env()` を使うと、なぜ本番だけで壊れるのか
2. デプロイのとき、`config:cache` はどの時点で実行すべきか
3. 起動中のWorkerは、キャッシュを作り直すと新しい設定を使うか(Phase 8で検証)
