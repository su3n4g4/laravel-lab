# Facade

事実の根拠を **[コード]**(Laravel 13.49.0のソースで確認)、**[実行]**(実行して確認)、**[補足]**(推測・一般知識)で区別する。
Laravel本体のパスは `vendor/laravel/framework/src/Illuminate/` からの相対。

## 1. 目的

`Log::info()` のような静的に見える呼び出しが、実際にはコンテナのインスタンスを使うことを理解する。

## 2. 解決する課題

依存を引数で受け取らなくても、どこからでも短い書き方でサービスを使えるようにする。

## 3. 全体構成における位置づけ

Service Containerの入口の1つ。4段階目のBootstrapper(RegisterFacades)でコンテナと結び付く。

## 4. 構成要素

| 要素 | 役割 |
| --- | --- |
| `getFacadeAccessor()` | コンテナで解決する名前を返す |
| `__callStatic()` | 静的な呼び出しを、解決したインスタンスのメソッドへ渡す |
| `$resolvedInstance` | 解決した結果を覚える静的プロパティ |

## 5. 依存関係

Facade → コンテナ → 実体。`Config` Facadeの実体と、DIで受け取る `Illuminate\Contracts\Config\Repository` は同じインスタンス **[実行]**

## 6. 処理フロー

```mermaid
sequenceDiagram
    participant C as 呼び出し側
    participant F as Facade
    participant A as コンテナ
    C->>F: Log::info()
    F->>F: __callStatic() → getFacadeRoot()
    alt 未解決
        F->>A: $app['log']
        A-->>F: インスタンスを覚える
    end
    F->>F: 実体のinfo()を呼ぶ
```

## 7. データの保持場所と生存期間

Facadeは解決したインスタンスを静的プロパティに覚える。そのため、`bind` で登録したサービスでも、Facade経由では毎回同じインスタンスになる **[実行]**

| 登録 | DIと `make` | Facadeの1回目と2回目 | FacadeとDI |
| --- | --- | --- | --- |
| singleton | 同じ | 同じ | 同じ |
| bind | 毎回別 | **同じ** | 別 |

覚えた結果は、起動時(RegisterFacades)と、WorkerがJobを処理する前に消される **[コード]**

## 8. 関連する設定ファイル

`config/app.php` の `aliases`(省略時は本体の既定値)

## 9. アプリケーション側の実装

- `app/Lab/Facades/`: singletonとbindを指す2つのFacade
- `app/Http/Controllers/Lab/FacadeController.php`

## 10. Laravel本体の関連実装

| 処理 | ファイル | クラス::メソッド |
| --- | --- | --- |
| 呼び出しの転送 | `Support/Facades/Facade.php` | `Facade::__callStatic()` |
| 解決と記憶 | `Support/Facades/Facade.php` | `getFacadeRoot()`、`resolveFacadeInstance()` |
| コンテナとの結び付け | `Foundation/Bootstrap/RegisterFacades.php` | `RegisterFacades::bootstrap()` |
| Worker側での消去 | `Queue/QueueServiceProvider.php` | `registerWorker()` 内の `$resetScope` |

## 11. 実験手順

- [依存の解決](experiments/dependency-resolution.md)

## 12. 異常時の挙動

コンテナと結び付く前に使うと、`A facade root has not been set.` という `RuntimeException` になる **[コード]**

## 13. 設計判断とトレードオフ

| | DI | Facade |
| --- | --- | --- |
| 依存の見え方 | コンストラクタや引数で分かる | 本体を読むまで分からない |
| 書く量 | 多い | 少ない |
| テストでの差し替え | できる | できる(`shouldReceive()`、`fake()`) |
| 依存の増えすぎ | 引数の多さで気付く | 気付きにくい |

この環境では、ログや接続確認などの基盤機能はFacade、業務上の依存はDIを基本とする。
