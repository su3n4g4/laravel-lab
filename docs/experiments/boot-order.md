# 実験: 起動順序

機能ID: BOOT-01、BOOT-02

## 実験目的

`public/index.php` からの各段階が、どの順に実行されるかを確認する。

## 前提条件

`make up` が成功している。データは使わない。

## 実行前に予測すること

- `bootstrap/app.php` が終わった時点で、`config()` は使えるか
- `boot` は、自分の `register` の直後に呼ばれるか

## 実行方法

```bash
docker compose exec app php scripts/experiments/boot-order.php
curl -s http://localhost:8080/api/lab/config | python3 -m json.tool --no-ensure-ascii
```

1つ目は `public/index.php` と同じ手順でLaravelを起動し、本体のイベントとコールバックで順序を表示する。
CLIで動くため、PHP-FPMとは `runningInConsole()` の結果が異なる。

## 確認するログ

```bash
docker compose exec -e LAB_LOG_BOOT=true app php artisan about --only=environment
```

起動処理中のログは `"phase":"boot"` になる。

## 確認するDB・Redisのデータ

なし。

## 期待結果

- 6つのBootstrapperが、LoadEnvironmentVariables、LoadConfiguration、HandleExceptions、RegisterFacades、RegisterProviders、BootProvidersの順に完了する
- `config` は、LoadConfigurationの完了後に使えるようになる
- `provider_timeline` は register、register、boot、boot の順になる

2026-12-24に同じ結果を確認した。

## 条件を変更した場合の挙動

`LabServiceProvider::register()` の `LateServiceProvider` の登録を先頭に移すとどうなるか、予測してから試す。`BootTimeline` の登録より前になるため、解決の結果も変わる。

## 元の状態への戻し方

変更したファイルを `git restore app/Lab/Providers/LabServiceProvider.php` で戻す。

## 考察用の質問

1. `register` の中で他のサービスを `make` すると、なぜ危険なのか
2. `LateServiceProvider` が先に `boot` されるのはなぜか
3. レスポンスの送信は、表示された順序のどこで行われるか
