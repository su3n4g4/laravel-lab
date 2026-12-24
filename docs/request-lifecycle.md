# リクエストのライフサイクル

事実の根拠を **[コード]**(Laravel 13.49.0のソースで確認)、**[実行]**(実行して確認)、**[補足]**(推測・一般知識)で区別する。
Laravel本体のパスは `vendor/laravel/framework/src/Illuminate/` からの相対。

## 1. 目的

`public/index.php` からレスポンスの送信後まで、何がどの順に実行されるかを追えるようにする。

## 2. 解決する課題

「なぜここで `config()` が使えないのか」「このコードはいつ動くのか」は、起動の順序を知らないと判断できない。

## 3. 全体構成における位置づけ

PHP-FPMの子プロセスがリクエストを1件受けるたびに、この全体が最初から実行される。
Artisan、Worker、Schedulerは入口が `artisan` に変わり、HTTP KernelのかわりにConsole Kernelを使う。

## 4. 構成要素

| 要素 | 役割 |
| --- | --- |
| `public/index.php` | HTTPの唯一の入口 |
| `bootstrap/app.php` | Applicationを作り、ルート・Middleware・例外処理の設定を予約する |
| Application | Service Container本体。起動状態とProviderも管理する |
| HTTP Kernel | Bootstrapperを実行し、Middlewareとルーターへ渡す |
| Bootstrapper | 起動処理を6段階に分けたクラス |

## 5. 依存関係

`index.php` → Application → HTTP Kernel → Bootstrapper → Service Provider の順に、前の段階が次を動かす。

## 6. 処理フロー

```mermaid
sequenceDiagram
    participant I as public/index.php
    participant A as Application
    participant K as HTTP Kernel
    participant P as Service Provider
    participant M as Middleware / Router
    I->>A: bootstrap/app.php で生成
    Note over A: 基本の4 Providerだけ登録済み。configはまだない
    I->>A: handleRequest(Request::capture())
    A->>K: make → handle()
    K->>A: bootstrapWith(6つのBootstrapper)
    A->>P: すべてのregister()
    A->>P: すべてのboot()
    K->>M: Pipeline
    M-->>K: Response
    K-->>A: Response
    A->>I: send() でクライアントへ送信
    A->>K: terminate()
```

| 順 | Bootstrapper | 終わると使えるもの |
| --- | --- | --- |
| 1 | LoadEnvironmentVariables | `.env` の値(設定キャッシュがあれば何もしない) |
| 2 | LoadConfiguration | `config`、環境名、タイムゾーン |
| 3 | HandleExceptions | Laravelによるエラーと例外の処理 |
| 4 | RegisterFacades | Facadeとクラスの別名 |
| 5 | RegisterProviders | 全Providerが登録したサービス |
| 6 | BootProviders | ルートなど、起動完了後の状態 |

この順序とProvider数の変化(4 → 24 → 26)は **[実行]** で確認した。最後の2つは、`booting` コールバックで登録されるイベント用とルート用のProvider **[コード]**

## 7. データの保持場所と生存期間

ApplicationはPHPプロセスのメモリにあり、リクエストごとに作り直される。
同じPIDの子プロセスが次のリクエストを処理しても、Applicationは別のものになる **[実行]**([実験](experiments/container-lifetime.md))

## 8. 関連する設定ファイル

- `bootstrap/app.php`、`bootstrap/providers.php`
- `docker/nginx/nginx.conf`: すべてのリクエストを `index.php` に渡す

## 9. アプリケーション側の実装

- `app/Http/Middleware/AssignRequestId.php`: 起動後、最初に通るMiddleware
- `app/Logging/ExecutionPhaseProcessor.php`: ログに `phase` を付け、起動処理中(`boot`)と起動後(`http` / `console`)を区別する

## 10. Laravel本体の関連実装

| 処理 | ファイル | クラス::メソッド |
| --- | --- | --- |
| Applicationの組み立て | `Foundation/Application.php` | `Application::configure()`、`__construct()` |
| Kernelの登録 | `Foundation/Configuration/ApplicationBuilder.php` | `ApplicationBuilder::withKernels()` |
| リクエストの受け渡し | `Foundation/Application.php` | `Application::handleRequest()` |
| 起動とPipeline | `Foundation/Http/Kernel.php` | `Kernel::handle()`、`sendRequestThroughRouter()`、`bootstrap()` |
| Bootstrapperの実行 | `Foundation/Application.php` | `Application::bootstrapWith()` |
| 各Bootstrapper | `Foundation/Bootstrap/*.php` | 各クラスの `bootstrap()` |
| 終了処理 | `Foundation/Http/Kernel.php` | `Kernel::terminate()`、`terminateMiddleware()` |

## 11. 実験手順

- [起動順序](experiments/boot-order.md)
- [別リクエストとの比較](experiments/container-lifetime.md)

## 12. 異常時の挙動

- ルートが決まった後の流れは [routing.md](routing.md) にある
- Middleware・ルーター・Controllerの例外は `Kernel::handle()` か `Routing/Pipeline.php` が捕まえ、応答に変える([exception.md](exception.md))
- PHP-FPMに到達できないときは、Laravelは動かずnginxが502を返す **[実行]**

## 13. 設計判断とトレードオフ

毎回の起動には時間がかかるが、前のリクエストの状態が残らない。
常駐するWorkerは逆に、起動が1回で済むかわりに状態が残る。この違いはPhase 8で検証する。
