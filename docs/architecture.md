# アーキテクチャ

> **状態:** コンテナ構成とRedis・DBの分離はPhase 0で実装・検証した。
> 「予定」と書いた章は未実装の設計案。各Phaseで実装に合わせて更新する。

## 1. コンテナ構成

```mermaid
flowchart LR
    client[curl / .http] -->|127.0.0.1:8080| nginx
    browser[ブラウザ] -->|127.0.0.1:8025| mailpit
    subgraph net[Compose専用ネットワーク]
        nginx -->|FastCGI :9000| app[app<br/>PHP-FPM]
        app --> mysql[(mysql)]
        app --> redis[(redis)]
        worker[worker<br/>queue:work] --> mysql
        worker --> redis
        worker -->|SMTP :1025| mailpit
        scheduler[scheduler<br/>schedule:work] --> mysql
        scheduler --> redis
    end
```

- app / worker / scheduler は同じPHPイメージとソースコードを使い、実行コマンドだけを変える
- 各コンテナを単独で起動・停止できるよう、`depends_on` は使わない
- MySQLとRedisはホストへ公開せず、`docker compose exec` で操作する
- 詳細は [environment.md](environment.md) にある

## 2. バージョン選定

2026-12-24に確認・導入した。

導入された版: Laravel 13.49.0、PHP 8.5.14、phpredis 6.4.0、MySQL 8.4.13、Redis 8.12.2、nginx 1.30.9、Mailpit 1.35.1、Composer 2.11.4、PHPUnit 12.5.50。SanctumはPhase 4で導入する。
PHPパッケージは `composer.lock` で固定される。イメージはタグ指定のため、再取得すると修正版に上がることがある。

| 対象 | 選定 | 根拠 |
| --- | --- | --- |
| Laravel | 13.x | 要求で指定 |
| PHP | 8.5 | 公式の対応範囲は8.3〜8.6。8.4は2026-12-31でアクティブサポートが終わる。8.6は2026-11-19公開と新しく、拡張の対応状況を未確認のため見送った。8.5は2027-12-31までアクティブサポートがある |
| MySQL | 8.4 | 要求で指定。Laravelの対応は5.7以上 |
| Redis | 8系 | 要求にバージョン指定なし。公式イメージがある |
| PHPのRedisクライアント | phpredis (PECL安定版 6.4.0) | Laravelの既定で、公式が推奨。frameworkの対応範囲は `^4.0 \|\| ^5.0 \|\| ^6.0` |
| Nginx | stable | 固有機能を使わないため安定版 |
| Mailpit | v1.35系 | 確認時点の公開タグ |
| Composer | 2系 | 公式イメージから取り込む |
| Sanctum | 4.x | `illuminate/*` の `^13.0` に対応 |
| PHPUnit | 12.5系 | Laravel 13スケルトンの指定が `^12.5.12` |

必須のPHP拡張: Ctype, cURL, DOM, Fileinfo, Filter, Hash, Mbstring, OpenSSL, PCRE, PDO, Session, Tokenizer, XML。
加えて `pdo_mysql` と `redis`、Workerのシグナル処理用に `pcntl` と `posix` を使う。

出典:

- <https://github.com/laravel/docs/blob/13.x/releases.md>
- <https://github.com/laravel/docs/blob/13.x/deployment.md>
- <https://github.com/laravel/docs/blob/13.x/database.md>
- <https://github.com/laravel/docs/blob/13.x/redis.md>
- <https://github.com/laravel/framework/blob/13.x/composer.json>
- <https://github.com/laravel/laravel/blob/13.x/composer.json>
- <https://github.com/laravel/sanctum/blob/4.x/composer.json>
- <https://www.php.net/releases/states.php>

## 3. アプリケーション構成(予定)

Laravel標準のディレクトリ構成に従い、独自の層は設けない。業務機能と実験機能は場所とルートで分ける。

| 区分 | 業務機能 | 実験機能 |
| --- | --- | --- |
| 登録 | `AppServiceProvider` | `LabServiceProvider`(対象環境でだけ登録) |
| ルート | `routes/api.php` | `routes/lab.php`(`/api/lab/*`) |
| Controller | `app/Http/Controllers/` | `app/Http/Controllers/Lab/` |
| その他のクラス | `app/` 配下の標準の場所 | `app/Lab/` |
| 有効な環境 | すべて | local / testing のみ |

実験ルートは、実行時に拒否するのではなく、対象外の環境では登録しない。

## 4. データの保持場所(予定)

| データ | 保存先 | 消える契機 |
| --- | --- | --- |
| 商品・在庫・注文・ユーザー・トークン | MySQL(名前付きVolume) | 明示的なreset |
| Failed Jobs | MySQL | `queue:flush`、reset |
| Session | Redis | TTL、ログアウト |
| Cache | Redis | TTL、明示的な削除 |
| Queue | Redis | Workerによる処理 |
| Atomic Lock | Redis | 解放、TTL |
| 受信メール | Mailpit | コンテナの再作成 |
| コンテナ内のインスタンス | PHPプロセスのメモリ | Phase 1とPhase 8で検証する |

- Redisは用途ごとに接続(DB番号)とプレフィックスを分ける。値は [environment.md](environment.md) の7章にある
- 開発用DBとテスト用DBは、同じMySQLコンテナ内の別データベースにする

## 5. 実行経路の追跡方針

- HTTPの入口(`AssignRequestId`)でRequest IDを発行し、Laravelの `Context` に入れる。ログに自動で付き、Jobにも引き継がれる(JobはPhase 6で検証)
- ログには `phase`(boot / http / console)、`process_id`、`memory_usage` を付け、起動処理中とリクエスト処理中を見分ける
- 実際に実行した箇所からだけログを出す
- パスワード、トークン、Cookie、セッションIDはログに出さない

## 6. Phaseをまたぐ設計判断

要求をPhase順に実装すると前後関係が問題になる箇所と、その扱い。

| 箇所 | 問題 | 方針 |
| --- | --- | --- |
| productsテーブル | 商品CRUDはPhase 2、テーブル定義はPhase 3 | Phase 3の定義どおりのMigrationをPhase 2で先に作る |
| 401 / 403 | 確認はPhase 2、認証・認可はPhase 4 | Phase 2は実験専用ルートで発生させ、Phase 4で本来の経路を検証する |
| 注文の所有者 | 注文APIはPhase 3、認証はPhase 4 | Phase 3はlocal/testing限定のMiddlewareでSeederのユーザーを仮に認証し、Phase 4で本来の認証に置き換えて削除する |
| 決済と期限切れの競合 | 検証はPhase 3、`orders:expire` はPhase 7 | Phase 3は期限切れキャンセルの処理自体を実MySQLで競合させ、Phase 7でCommandとJobを通して再検証する |
| RedisのSession | 利用はPhase 4、詳しい実験はPhase 5 | 接続とプレフィックスの分離はPhase 0で済ませる |
| MailとNotification | 注文完了メールは1通だが、Phase 6は両方を要求 | 注文完了メールはMailableで送り、Notificationは実験側で比較する |
