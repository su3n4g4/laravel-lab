# ルーティングとリクエスト処理

事実の根拠を **[コード]**(Laravel 13.49.0のソースで確認)、**[実行]**(実行して確認)、**[補足]**(推測・一般知識)で区別する。
Laravel本体のパスは `vendor/laravel/framework/src/Illuminate/` からの相対。

## 1. 目的

URLが決まってからJSONが返るまでに、どの部品が、どの順で、何を担当するかを説明できるようにする。

## 2. 解決する課題

検索、入力の検証、保存、JSONへの変換を1つのメソッドに書くと、変更の影響が広がる。担当を分けると、Controllerは処理の流れだけに集中できる。

## 3. 全体構成における位置づけ

起動処理と全体のMiddlewareが終わった後の段階([request-lifecycle.md](request-lifecycle.md))。

## 4. 構成要素

| 要素 | 担当 | 失敗したとき |
| --- | --- | --- |
| Route | URLとHTTPメソッドから処理を選ぶ | 404、405 |
| Route Group | 共通の接頭辞、名前、Controller、条件をまとめる | — |
| Route Model Binding | URLのIDをモデルに変える | 404 |
| Request | 入力とヘッダーを読む | — |
| Form Request | 認可と検証をControllerの前に行う | 403、422 |
| Controller | 処理の流れを決める | — |
| API Resource | 公開する項目を選び、JSONにする | — |
| Pagination | 件数を分け、前後のリンクを付ける | — |

## 5. 依存関係

`routes/api.php` → `ProductController` → `StoreProductRequest` / `UpdateProductRequest`、`Product`、`ProductResource`

Form Requestは、アクションの引数に型を書くだけでコンテナが解決し、解決の直後に検証する。

## 6. 処理フロー

`PATCH /api/products/1` の場合。

```mermaid
sequenceDiagram
    participant R as Router
    participant B as SubstituteBindings
    participant F as UpdateProductRequest
    participant C as ProductController
    participant J as ProductResource
    R->>R: ルートを選ぶ(なければ404か405)
    R->>B: api グループのMiddleware
    B->>B: Productを検索(なければ404)
    B->>F: Controllerの引数を解決
    F->>F: 認可(403)→ 検証(422)
    F->>C: update()
    C->>C: 検証済みの値だけで更新
    C->>J: モデルを渡す
    J-->>R: JSON
```

存在しない商品に不正な値を送ると、422ではなく404になる。Bindingが検証より先のため **[実行]**

## 7. データの保持場所と生存期間

- 商品はMySQLの `products` テーブルに保存する
- `throttle` の回数はCache(Redis、`lab:cache:`)に保存する。1分で消える **[実行]**
- モデル、Form Request、Resourceは、1リクエストの間だけメモリにある

## 8. 関連する設定ファイル

- `bootstrap/app.php`: `routes/api.php` の読み込みと、404の本文の変更
- `config/cache.php`: `throttle` の保存先

## 9. アプリケーション側の実装

- `routes/api.php`、`routes/lab.php`
- `app/Http/Controllers/ProductController.php`
- `app/Http/Requests/`、`app/Http/Resources/ProductResource.php`
- `app/Http/Controllers/Lab/StatusController.php`: 401 / 403 / 500と回数制限の実験

一覧の検証は1項目だけなので、`Request::validate()` を使った。登録と更新のForm Requestと比べられる。

## 10. Laravel本体の関連実装

| 処理 | ファイル | クラス::メソッド |
| --- | --- | --- |
| `/api` の接頭辞と `api` グループ | `Foundation/Configuration/ApplicationBuilder.php` | `buildRoutingCallback()` |
| ルートの選択 | `Routing/Router.php` | `Router::dispatch()`、`findRoute()`、`runRoute()` |
| モデルの検索 | `Routing/Middleware/SubstituteBindings.php`、`Routing/ImplicitRouteBinding.php` | `handle()`、`resolveForRoute()` |
| Form Requestの起動 | `Foundation/Providers/FormRequestServiceProvider.php` | `boot()` |
| 認可と検証の順序 | `Validation/ValidatesWhenResolvedTrait.php` | `validateResolved()` |
| 201か200かの判断 | `Http/Resources/Json/ResourceResponse.php` | `calculateStatus()` |
| ページ情報の付加 | `Http/Resources/Json/PaginatedResourceResponse.php` | `toResponse()`、`meta()` |
| 例外からステータスへの変換 | `Foundation/Exceptions/Handler.php` | `prepareException()` |
| 回数の制限 | `Routing/Middleware/ThrottleRequests.php` | `handleRequest()`、`buildException()` |

## 11. 実験手順

- [リクエスト処理の順序](experiments/request-processing.md)
- [HTTPステータス](experiments/http-status.md)

## 12. 異常時の挙動

すべて **[実行]**

| 入力 | 結果 | 理由 |
| --- | --- | --- |
| 壊れたJSON | 422(必須項目がない) | 解析に失敗すると、入力が空として扱われる |
| 空白だけの名前 | 422 | TrimStringsとConvertEmptyStringsToNullが `null` に変える |
| ルールにない項目 | 無視 | `validated()` に含まれない |
| `/products/1abc` | 404 | ルートを数値に限定している |
| 許可していないメソッド | 405 | URLは一致するが、メソッドが一致しない |

`whereNumber` がないと、`/products/1abc` で商品1が返りうる。MySQLが `'1abc'` を1とみなして比較するため、`where id = '1abc'` は商品1に一致した **[実行]**

## 13. 設計判断とトレードオフ

| 判断 | 得るもの | 失うもの |
| --- | --- | --- |
| 登録と更新でForm Requestを分ける | それぞれのルールが読みやすい | 似たルールが2か所にある |
| 更新系を対象外の環境で登録しない | 認証がない間、本番で誤って使えない | 環境によってルートが変わる。Phase 4でなくす |
| 404の本文を変える | 内部のクラス名が出ない | どのモデルか本文では分からない |
| 総件数つきの `paginate()` | 全体のページ数が分かる | 毎回 `count(*)` も実行する |
