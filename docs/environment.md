# 開発環境

事実の根拠を **[コード]**(設定・ソースで確認)、**[実行]**(実行して確認)、**[補足]**(推測・一般知識)で区別する。

## 1. 目的

Laravelの動作を、HTTP受付・PHP実行・データ保存・非同期処理・定期実行に分けて観察できるようにする。

## 2. 解決する課題

1つのプロセスにまとまった開発環境では、どの処理がどのプロセスで動き、どこにデータが残るかが見えにくい。
役割ごとにコンテナを分けると、1つだけ止めて影響を観察できる。

## 3. 全体構成における位置づけ

すべての実験の土台。構成図は [architecture.md](architecture.md) の1章にある。

## 4. 構成要素

| サービス | 実行するもの | 公開ポート | 設定 |
| --- | --- | --- | --- |
| nginx | HTTP受付。PHPは実行しない | 127.0.0.1:8080 | `docker/nginx/nginx.conf` |
| app | `php-fpm` | なし | `docker/php/` |
| worker | `php artisan queue:work redis` | なし | `compose.yaml` |
| scheduler | `php artisan schedule:work` | なし | `compose.yaml` |
| mysql | MySQL 8.4 | なし | `docker/mysql/` |
| redis | Redis 8(AOF有効) | なし | `compose.yaml` |
| mailpit | メールの受信と表示 | 127.0.0.1:8025 | `compose.yaml` |

## 5. 依存関係

`depends_on` は使わない。各サービスを単独で起動・停止できるようにするため。

- nginxは、`app` の名前をリクエスト時に解決する(`resolver` と変数を使った `fastcgi_pass`)。appがなくても起動できる **[コード]**
- 7サービスのどれを止めても、残り6つは動き続ける **[実行]**
- 起動順は決めず、`docker compose up --wait` で全体のHealthcheckを待つ

## 6. 処理フロー

```mermaid
sequenceDiagram
    participant C as curl
    participant N as nginx
    participant F as PHP-FPM子プロセス
    participant L as Laravel
    participant M as MySQL
    participant R as Redis
    C->>N: GET /api/health
    N->>N: try_files: 実ファイルがなければ /index.php
    N->>F: FastCGI (app:9000)
    F->>L: public/index.php
    L->>M: select 1
    L->>R: PING
    L-->>C: 200、または503
```

Laravel内部の流れはPhase 1で調査する。

### Healthcheckが示す範囲

| サービス | 確認内容 | 分からないこと |
| --- | --- | --- |
| nginx | `/nginx-health` が204を返す | PHP-FPMの状態 |
| app | FastCGIのpingにPHP-FPMが応答する | Laravelの状態 |
| worker / scheduler | プロセスが存在する | JobやTaskを処理できるか |
| mysql | テスト用DBにTCPで接続できる | テーブルの有無 |
| redis / mailpit | 各製品の応答確認コマンド | — |
| `GET /api/health` | LaravelからMySQLとRedisへ接続できる | worker / scheduler / mailpitの状態 |

## 7. データの保持場所と生存期間

| データ | 場所 | `make down` | `make reset` |
| --- | --- | --- | --- |
| MySQL | Volume `laravel-lab_mysql-data` | 残る | 消える |
| Redis | Volume `laravel-lab_redis-data` | 残る | 消える |
| 受信メール | mailpitコンテナ内 | 消える | 消える |
| アプリのログ | Dockerのコンテナログ | 消える | 消える |
| ソース、`vendor/`、`.env` | ホストのディレクトリ | 残る | 残る |

### Redisの分離

| 用途 | 接続名 | DB番号 | テスト時 | プレフィックス |
| --- | --- | --- | --- | --- |
| その他 | default | 0 | 10 | `lab:default:` |
| Cache | cache | 1 | 11 | `lab:cache:` |
| Session | session | 2 | 12 | `lab:session:` |
| Queue | queue | 3 | 13 | `lab:queue:` |
| Atomic Lock | lock | 4 | 14 | `lab:lock:` |

```bash
docker compose exec redis redis-cli -n 1 --scan --pattern 'lab:cache:*'
```

### 開発用DBとテスト用DB

`make test` のFeatureテストはテスト用MySQLを使い、Redis・Queue・Mailは使わない。同じDBを共有するため、`make test` と `make verify` を同時に実行しない。

開発用は `laravel_lab`、テスト用は `laravel_lab_test`。接続先は `phpunit.xml` で切り替える。
設定キャッシュが残っていると、Laravelは環境変数を読まず `phpunit.xml` の指定も効かない。
そのため `make test` は先に `config:clear` を実行し、`tests/TestCase.php` でも接続先を確かめて止める **[実行]**

Laravelの標準Migrationが作る `sessions`・`cache`・`jobs` テーブルは、この環境ではRedisを使うため空のまま。`failed_jobs` は使う。

## 8. 関連する設定ファイル

| ファイル | 変更を反映する方法 |
| --- | --- |
| `.env` | appは次のリクエストから。worker / schedulerは再起動が必要 **[補足: Phase 8で検証]** |
| `docker/nginx/nginx.conf` | `make restart SERVICE=nginx` **[実行]** |
| `docker/php/*` | `docker compose build app` の後に `make up` **[実行]** |
| `compose.yaml` | `make up` |
| `docker/mysql/01-test-database.sh` | MySQLのVolumeが空のときだけ実行される |

`.env` はLaravelとDocker Composeの両方が読む。Composeはパスワードをmysqlコンテナへ渡すためだけに使い、PHPのコンテナには環境変数を渡さない。

## 9. アプリケーション側の実装

- `routes/api.php`: ルート定義
- `app/Logging/ExecutionPhaseProcessor.php`: ログに実行段階を付ける
- `app/Http/Controllers/HealthController.php`: 接続確認。例外の詳細はログにだけ出す
- `config/database.php`: Redisの5つの接続

## 10. Laravel本体の関連実装

Laravel 13.49.0で確認した **[コード]**。パスは `vendor/laravel/framework/src/Illuminate/` から。

- `Redis/Connectors/PhpRedisConnector.php` `connect()`: 接続ごとの `prefix` を、共通の `options` より優先する
- `Session/SessionManager.php` `createRedisDriver()`: CacheのRedisストアを使い、接続を `session.connection` に差し替える
- `Queue/Worker.php` `listenForSignals()`: SIGQUIT / SIGTERM / SIGINTを受けると終了フラグを立てる
- `Console/Scheduling/ScheduleWorkCommand.php` `handle()`: `schedule:run` を別プロセスとして実行するコマンドを組み立て、シグナルを監視する

## 11. 実験手順

- [サービス停止と影響範囲](experiments/service-stop.md)

## 12. 異常時の挙動

いずれも **[実行]**。

| 状況 | 結果 |
| --- | --- |
| MySQLまたはRedisが停止 | 503。止めたサービスだけが `error` |
| appが停止 | nginxが502を返す |
| `.env` がない | `docker compose` がmysqlの設定でエラーになる **[コード]** |

### Composerの公式イメージを直接使わない理由

`composer:2`(Alpine)では、パッケージ取得が `Misformatted DNS reply` で失敗した。構築時のネットワークでは、DNSサーバーがIPv6の問い合わせに不正な応答を返しており、このイメージのcurlが使うc-aresがそれを拒否した **[実行]**。
Debian系のPHPイメージでは起きないため、Composerのバイナリだけを取り込んで使う。

## 13. 設計判断とトレードオフ

| 判断 | 得るもの | 失うもの |
| --- | --- | --- |
| `depends_on` を使わない | 個別に停止する実験がしやすい | 起動直後は接続に失敗しうる |
| ソースをマウントする | 編集がすぐ反映される | イメージ単体では動かない |
| PHP-FPMの子プロセスを4つに固定 | プロセスの再利用を観察しやすい | 負荷に応じて増減しない |
| worker / schedulerを `unless-stopped` にする | 自ら終了しても復帰する | 終了に気付きにくい。Dockerの起動時にも立ち上がる |
| ログを標準エラーに出す | 全サービスを `docker compose logs` で追える | コンテナを削除すると消える |
| 時刻をUTCにそろえる | DBとログを比べやすい | 日本時間への読み替えが必要 |
| resetをVolumeの削除で行う | 接続先を誤っても外部のデータを消さない | 作り直しに時間がかかる |
