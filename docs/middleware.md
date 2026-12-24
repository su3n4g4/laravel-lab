# Middleware

事実の根拠を **[コード]**(Laravel 13.49.0のソースで確認)、**[実行]**(実行して確認)、**[補足]**(推測・一般知識)で区別する。
Laravel本体のパスは `vendor/laravel/framework/src/Illuminate/` からの相対。

## 1. 目的

Middlewareの前処理、後処理、中断、送信後の処理が、いつ実行されるかを理解する。

## 2. 解決する課題

認証やログのように多くのルートに共通する処理を、Controllerから切り離す。

## 3. 全体構成における位置づけ

起動処理の後、Controllerの前後を包む。全リクエストに適用するものと、ルートごとに適用するものがある。

## 4. 構成要素

| 部分 | 実行される時点 |
| --- | --- |
| `$next($request)` より前 | Controllerの前 |
| `$next($request)` より後 | Controllerの後、送信の前 |
| `terminate()` | レスポンスの送信後 |

## 5. 依存関係

Middlewareはコンテナが生成するため、コンストラクタで依存を受け取れる。

## 6. 処理フロー

```mermaid
sequenceDiagram
    participant G as 全体のMiddleware
    participant O as Outer
    participant I as Inner
    participant C as Controller
    G->>O: AssignRequestId などを通過
    Note over O: 前処理
    O->>I: $next
    Note over I: 前処理
    I->>C: $next
    C-->>I: Response
    Note over I: 後処理
    I-->>O: Response
    Note over O: 後処理
    O-->>G: Response
```

`$next` を呼ばずに応答を返すと内側は実行されないが、**外側の後処理は実行される** **[実行]**

## 7. データの保持場所と生存期間

`handle()` と `terminate()` は、別のインスタンスで呼ばれる **[実行]**
終了時に `terminateMiddleware()` がもう一度 `make()` するため **[コード]**。`handle()` でプロパティに入れた値を `terminate()` で使うには、singletonとして登録する必要がある。

## 8. 関連する設定ファイル

- `bootstrap/app.php` の `withMiddleware()`
- `routes/lab.php`: ルートごとの指定

## 9. アプリケーション側の実装

- `app/Http/Middleware/AssignRequestId.php`: 全リクエストに適用。IDを `Context` に入れ、以後のログに付ける
- `app/Lab/Http/Middleware/`: 実験用の2つ
- `app/Lab/MiddlewareTrace.php`: 通過した処理の記録

## 10. Laravel本体の関連実装

| 処理 | ファイル | クラス::メソッド |
| --- | --- | --- |
| 入れ子の組み立て | `Pipeline/Pipeline.php` | `Pipeline::then()`、`carry()` |
| 全体のMiddleware | `Foundation/Http/Kernel.php` | `Kernel::sendRequestThroughRouter()` |
| 既定の一覧 | `Foundation/Configuration/Middleware.php` | `getGlobalMiddleware()`、`getMiddlewareGroups()` |
| ルートのMiddleware | `Routing/Router.php` | `Router::runRouteWithinStack()` |
| 送信後の処理 | `Foundation/Http/Kernel.php` | `Kernel::terminateMiddleware()` |

## 11. 実験手順

- [Middlewareの実行順序](experiments/middleware-order.md)

## 12. 異常時の挙動

内側で例外が起きても、`Routing/Pipeline.php` がその場で応答に変えるため、外側の後処理は実行される **[コード]**。例外の応答にも `X-Request-Id` が付く **[実行]**

## 13. 設計判断とトレードオフ

共通処理をまとめられる一方、Controllerを読むだけでは何が実行されるか分からない。`php artisan route:list -v` で適用順を確認できる。
