# 例外処理

事実の根拠を **[コード]**(Laravel 13.49.0のソースで確認)、**[実行]**(実行して確認)、**[補足]**(推測・一般知識)で区別する。
Laravel本体のパスは `vendor/laravel/framework/src/Illuminate/` からの相対。

## 1. 目的

例外が「記録(report)」と「応答への変換(render)」の2つに分けて処理されることを理解する。

## 2. 解決する課題

各Controllerで `try-catch` を書かずに、記録と応答の形式をそろえる。

## 3. 全体構成における位置づけ

Middleware・ルーター・Controllerの外側で例外を受け止める。起動処理の3段階目(HandleExceptions)より後で有効になる。

## 4. 構成要素

| 段階 | 決めること |
| --- | --- |
| report | ログに残すか。どんな追加情報を付けるか |
| render | HTTPステータスと本文 |

## 5. 依存関係

例外クラスは `render()`・`context()` を持つことで、自分の扱いを決められる。

## 6. 処理フロー

```mermaid
flowchart TD
    A[例外が発生] --> B[Routing/Pipelineが捕捉]
    B --> C{記録の対象か}
    C -- はい --> D[ログに記録]
    C -- いいえ --> E
    D --> E{例外にrender があるか}
    E -- あり --> F[その応答を使う]
    E -- なし --> G{JSONで返すべきか}
    G -- はい --> H[JSON]
    G -- いいえ --> I[HTML]
```

| `?type=` | 応答 | ログ |
| --- | --- | --- |
| `unhandled` | 500 | 残る |
| `http`(`abort(404)`) | 404 | **残らない** |
| `self-rendering` | 409(例外クラスが決める) | 残る |
| `binding` | 500 | 残る |
| `reported`(捕まえて `report()`) | 200 | 残る |

すべて **[実行]**

## 7. データの保持場所と生存期間

例外の情報は、ログ(標準エラー)にだけ残る。応答の `X-Request-Id` とログの `request_id` で対応を取れる **[実行]**

## 8. 関連する設定ファイル

- `bootstrap/app.php` の `withExceptions()`: `api/*` は常にJSONで返す。モデルが見つからない404は、内部のクラス名を出さない本文に変える
- `.env` の `APP_DEBUG`

## 9. アプリケーション側の実装

- `app/Http/Controllers/Lab/ExceptionController.php`
- `app/Lab/Exceptions/SelfRenderingException.php`

## 10. Laravel本体の関連実装

| 処理 | ファイル | クラス::メソッド |
| --- | --- | --- |
| ルート内の捕捉 | `Routing/Pipeline.php` | `Pipeline::handleException()` |
| 最も外側の捕捉 | `Foundation/Http/Kernel.php` | `Kernel::handle()` |
| 記録 | `Foundation/Exceptions/Handler.php` | `Handler::report()`、`$internalDontReport` |
| 応答への変換 | `Foundation/Exceptions/Handler.php` | `Handler::render()`、`shouldReturnJson()` |
| 詳細を返すかの判断 | `Foundation/Exceptions/Handler.php` | `convertExceptionToArray()` |

## 11. 実験手順

- [例外の記録と応答](experiments/exception-handling.md)

## 12. 異常時の挙動

`APP_DEBUG=true` では、ファイルのパスとスタックトレースが応答に含まれる。`false` では `{"message":"Server Error"}` だけになる **[実行]**
ただし `abort()` などHTTP例外のメッセージは、`false` でもそのまま返る **[コード]**

## 13. 設計判断とトレードオフ

HTTP例外が記録されないのは、404などがログを埋めないようにするため。調査に必要なら、例外クラスを分けて記録の対象にする。
