# Service Provider

事実の根拠を **[コード]**(Laravel 13.49.0のソースで確認)、**[実行]**(実行して確認)、**[補足]**(推測・一般知識)で区別する。
Laravel本体のパスは `vendor/laravel/framework/src/Illuminate/` からの相対。

## 1. 目的

`register` と `boot` の役割と、実行される時点の違いを理解する。

## 2. 解決する課題

サービスの登録と、登録済みサービスを使う初期化が混ざると、読み込み順によって壊れる。2段階に分けると順序に依存しにくくなる。

## 3. 全体構成における位置づけ

起動処理の5段階目(register)と6段階目(boot)で動く([request-lifecycle.md](request-lifecycle.md))。Laravel自身の機能も、ほとんどがProviderで登録される。

## 4. 構成要素

| メソッド | 行うこと | 使ってよいもの |
| --- | --- | --- |
| `register` | コンテナへの登録 | `config` と自分の登録。他のProviderの登録は、まだないかもしれない |
| `boot` | ルートやイベントの登録など | すべての登録済みサービス。引数でも受け取れる |

## 5. 依存関係

`bootstrap/providers.php` → AppServiceProvider → LabServiceProvider → LateServiceProvider の順に登録する。

## 6. 処理フロー

`GET /api/lab/config` の `provider_timeline` **[実行]**

```text
LabServiceProvider   register
LateServiceProvider  register   ← LabServiceProviderのregister内で登録
LateServiceProvider  boot       ← 後から登録したほうが先にboot
LabServiceProvider   boot
```

すべての `register` が終わってから `boot` が始まる。

`register` の中で別のProviderを登録すると、そちらが先に `boot` される。`Application::register()` は、`$provider->register()` が終わった**後**で `markAsRegistered()` を呼ぶため、内側のProviderが先に一覧へ入る **[コード]**

## 7. データの保持場所と生存期間

Providerのインスタンスは、Applicationの `$serviceProviders` に保持される。HTTPではリクエストごとに、Workerではプロセスの起動時に1回だけ実行される **[補足: WorkerはPhase 8で検証]**

## 8. 関連する設定ファイル

- `bootstrap/providers.php`: アプリケーションのProvider
- `bootstrap/cache/services.php`、`packages.php`: 自動生成される一覧

## 9. アプリケーション側の実装

- `app/Providers/AppServiceProvider.php`: local / testing環境でだけ実験機能を登録する
- `app/Lab/Providers/`: 実験用の2つのProvider
- `app/Lab/BootTimeline.php`: 呼ばれた順序の記録

## 10. Laravel本体の関連実装

| 処理 | ファイル | クラス::メソッド |
| --- | --- | --- |
| 一覧の合成 | `Foundation/Bootstrap/RegisterProviders.php` | `RegisterProviders::bootstrap()`、`mergeAdditionalProviders()` |
| 読み込み順の決定 | `Foundation/Application.php` | `Application::registerConfiguredProviders()` |
| 遅延Providerの振り分け | `Foundation/ProviderRepository.php` | `ProviderRepository::load()` |
| 1件の登録 | `Foundation/Application.php` | `Application::register()`、`markAsRegistered()` |
| bootの実行 | `Foundation/Application.php` | `Application::boot()`、`bootProvider()` |

Laravel本体のProvider、パッケージ、アプリケーションの順に登録される **[コード]**

## 11. 実験手順

- [起動順序](experiments/boot-order.md)

起動処理中のログは、必要なときだけ有効にする。

```bash
docker compose exec -e LAB_LOG_BOOT=true app php artisan about --only=environment
```

## 12. 異常時の挙動

Providerの例外は起動を止めるため、すべてのリクエストとArtisan Commandが失敗する **[補足]**

## 13. 設計判断とトレードオフ

実験機能は、Middlewareで拒否するのではなく登録しないことで本番から外した。ルート自体が存在しないため、確認漏れで公開される余地が小さい。
そのかわり、`APP_ENV` の設定を誤ると公開されてしまう。
