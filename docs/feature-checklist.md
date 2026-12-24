# 機能チェックリスト

- **実装状況:** 未実装 / 実装済み
- **動作確認状況:** 未検証 / 検証済み(根拠は [verification-results.md](verification-results.md))
- **学習状況:** 未学習 / 学習中 / 学習済み。**人間だけが更新する。AIは変更しない**

| 機能ID | 分類 | 機能名 | 関連ファイル | 実験手順 | 実装状況 | 動作確認状況 | 学習状況 |
| --- | --- | --- | --- | --- | --- | --- | --- |
| ENV-01 | 環境 | 7サービスのCompose構成 | `compose.yaml` | [environment.md](environment.md) | 実装済み | 検証済み | 未学習 |
| ENV-02 | 環境 | 共通PHPイメージ | `docker/php/` | [environment.md](environment.md) | 実装済み | 検証済み | 未学習 |
| ENV-03 | 環境 | nginxからPHP-FPMへの転送 | `docker/nginx/nginx.conf` | [service-stop.md](experiments/service-stop.md) | 実装済み | 検証済み | 未学習 |
| ENV-04 | 環境 | Healthcheck | `compose.yaml` | [environment.md](environment.md) | 実装済み | 検証済み | 未学習 |
| ENV-05 | 環境 | 開発用DBとテスト用DBの分離 | `docker/mysql/`、`phpunit.xml`、`tests/TestCase.php` | [environment.md](environment.md) | 実装済み | 検証済み | 未学習 |
| ENV-06 | 環境 | Redisの用途別の分離 | `config/database.php` | [environment.md](environment.md) | 実装済み | 検証済み | 未学習 |
| ENV-07 | 環境 | 対象を限定したreset | `scripts/reset.sh` | [environment.md](environment.md) | 実装済み | 検証済み | 未学習 |
| ENV-08 | 環境 | 接続状態の確認API | `app/Http/Controllers/HealthController.php` | [service-stop.md](experiments/service-stop.md) | 実装済み | 検証済み | 未学習 |
| BOOT-01 | 起動 | 起動処理の順序 | `scripts/experiments/boot-order.php` | [boot-order.md](experiments/boot-order.md) | 実装済み | 検証済み | 未学習 |
| BOOT-02 | 起動 | registerとboot | `app/Lab/Providers/` | [boot-order.md](experiments/boot-order.md) | 実装済み | 検証済み | 未学習 |
| CONFIG-01 | 設定 | 設定キャッシュの有無 | `ConfigController` | [config-cache.md](experiments/config-cache.md) | 実装済み | 検証済み | 未学習 |
| DI-01 | コンテナ | 自動解決と多段階の依存 | `app/Lab/Di/` | [dependency-resolution.md](experiments/dependency-resolution.md) | 実装済み | 検証済み | 未学習 |
| DI-02 | コンテナ | コンストラクタインジェクション | `DiController` | [dependency-resolution.md](experiments/dependency-resolution.md) | 実装済み | 検証済み | 未学習 |
| DI-03 | コンテナ | メソッドインジェクション | `DiController` | [dependency-resolution.md](experiments/dependency-resolution.md) | 実装済み | 検証済み | 未学習 |
| DI-04 | コンテナ | InterfaceのBinding | `app/Lab/Contracts/`、`app/Lab/Greeters/` | [dependency-resolution.md](experiments/dependency-resolution.md) | 実装済み | 検証済み | 未学習 |
| DI-05 | コンテナ | bind / singleton / scoped / instance | `app/Lab/Lifetime/` | [container-lifetime.md](experiments/container-lifetime.md) | 実装済み | 検証済み | 未学習 |
| DI-06 | コンテナ | 別リクエストとの比較 | `scripts/experiments/container-lifetime.sh` | [container-lifetime.md](experiments/container-lifetime.md) | 実装済み | 検証済み | 未学習 |
| FACADE-01 | Facade | FacadeとDIの比較 | `app/Lab/Facades/` | [dependency-resolution.md](experiments/dependency-resolution.md) | 実装済み | 検証済み | 未学習 |
| MW-01 | Middleware | 前処理・後処理・中断 | `app/Lab/Http/Middleware/` | [middleware-order.md](experiments/middleware-order.md) | 実装済み | 検証済み | 未学習 |
| MW-02 | Middleware | terminateのインスタンス | `OuterMiddleware` | [middleware-order.md](experiments/middleware-order.md) | 実装済み | 検証済み | 未学習 |
| EX-01 | 例外 | 記録と応答の違い | `ExceptionController` | [exception-handling.md](experiments/exception-handling.md) | 実装済み | 検証済み | 未学習 |
| EX-02 | 例外 | 例外クラスによる応答 | `app/Lab/Exceptions/` | [exception-handling.md](experiments/exception-handling.md) | 実装済み | 検証済み | 未学習 |
| LOG-01 | ログ | Request IDと実行段階の記録 | `AssignRequestId`、`app/Logging/` | [middleware.md](middleware.md) | 実装済み | 検証済み | 未学習 |
| HTTP-01 | HTTP | ルートとRoute Group | `routes/api.php` | [request-processing.md](experiments/request-processing.md) | 実装済み | 検証済み | 未学習 |
| HTTP-02 | HTTP | Route Model Binding | `ProductController` | [request-processing.md](experiments/request-processing.md) | 実装済み | 検証済み | 未学習 |
| HTTP-03 | HTTP | RequestとForm Requestによる検証 | `app/Http/Requests/`、`ProductController::index` | [request-processing.md](experiments/request-processing.md) | 実装済み | 検証済み | 未学習 |
| HTTP-04 | HTTP | API ResourceとJSON応答 | `app/Http/Resources/ProductResource.php` | [request-processing.md](experiments/request-processing.md) | 実装済み | 検証済み | 未学習 |
| HTTP-05 | HTTP | Pagination | `ProductController::index` | [request-processing.md](experiments/request-processing.md) | 実装済み | 検証済み | 未学習 |
| HTTP-06 | HTTP | 商品CRUD | `ProductController`、`app/Models/Product.php` | [request-processing.md](experiments/request-processing.md) | 実装済み | 検証済み | 未学習 |
| HTTP-07 | HTTP | 9種類のHTTPステータス | `StatusController`、`scripts/experiments/http-status.sh` | [http-status.md](experiments/http-status.md) | 実装済み | 検証済み | 未学習 |
| HTTP-08 | HTTP | 回数の制限(429) | `routes/lab.php` | [http-status.md](experiments/http-status.md) | 実装済み | 検証済み | 未学習 |

Phase 3以降の機能は、各Phaseの実装時に追加する。
