# Configuration

事実の根拠を **[コード]**(Laravel 13.49.0のソースで確認)、**[実行]**(実行して確認)、**[補足]**(推測・一般知識)で区別する。
Laravel本体のパスは `vendor/laravel/framework/src/Illuminate/` からの相対。

## 1. 目的

`.env`、`config/*.php`、設定キャッシュの関係と、値が決まる時点を理解する。

## 2. 解決する課題

環境ごとの値と秘密情報をコードから分け、アプリケーションからは同じ方法で読めるようにする。

## 3. 全体構成における位置づけ

起動処理の1段階目(`.env`)と2段階目(`config`)。以降の処理はすべて `config` に依存する。

## 4. 構成要素

| 要素 | 役割 |
| --- | --- |
| `.env` | 環境ごとの値。Gitに入れない |
| `env()` | 環境変数を読む。`config/*.php` の中だけで使う |
| `config/*.php` | 設定の構造と既定値 |
| `config()` | 読み込み済みの設定を読む |
| `bootstrap/cache/config.php` | 全設定を1ファイルにまとめたキャッシュ |

## 5. 依存関係

`.env` → `env()` → `config/*.php` → `config()` の一方向。

## 6. 処理フロー

```mermaid
flowchart TD
    A[起動] --> B{設定キャッシュがあるか}
    B -- なし --> C[.envを読む] --> D[config/*.phpを実行] --> F[configが使える]
    B -- あり --> E[.envを読まず、キャッシュを読む] --> F
```

## 7. データの保持場所と生存期間

- 読み込んだ設定はApplicationの `config` インスタンスにあり、HTTPではリクエストごとに読み直される
- **設定キャッシュには、パスワードやAPP_KEYも平文で入る。** `bootstrap/cache/.gitignore` により、Gitには入らない

## 8. 関連する設定ファイル

`.env`、`.env.example`、`config/`、`phpunit.xml`

## 9. アプリケーション側の実装

`app/Http/Controllers/Lab/ConfigController.php`。違いを見せるため、ここだけは `env()` を直接呼ぶ。

## 10. Laravel本体の関連実装

| 処理 | ファイル | クラス::メソッド |
| --- | --- | --- |
| `.env` の読み込み | `Foundation/Bootstrap/LoadEnvironmentVariables.php` | `bootstrap()`(キャッシュがあれば即座に戻る) |
| 設定の読み込み | `Foundation/Bootstrap/LoadConfiguration.php` | `bootstrap()`、`loadConfigurationFiles()` |
| キャッシュの場所 | `Foundation/Application.php` | `getCachedConfigPath()`、`configurationIsCached()` |
| `env()` の実体 | `Support/Env.php` | `Env::getRepository()` |

## 11. 実験手順

- [設定キャッシュの有無](experiments/config-cache.md)

## 12. 異常時の挙動

設定キャッシュがある状態では、次のようになる **[実行]**

- `config` 以外で呼んだ `env()` は `null` を返す
- `.env` と異なる値でキャッシュを作ると、キャッシュの値が使われる
- テストが開発用DBに接続しうる。`tests/TestCase.php` で止めている

## 13. 設計判断とトレードオフ

本番ではキャッシュにより、設定ファイルを1つ読むだけで済む。そのかわり、値を変えるたびに作り直しが必要になる。
この環境では、変更がすぐ反映されるよう普段はキャッシュしない。
