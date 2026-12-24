## Phase 0 開発環境・検証基盤

以下のコンテナを用意してください。

| サービス | 役割 |
| nginx | HTTP受付 |
| app | PHP-FPM |
| mysql | データ永続化 |
| redis | Session・Cache・Queue |
| worker | Queue Worker |
| scheduler | Scheduler |
| mailpit | メール確認 |

app、worker、schedulerは
共通のPHPイメージとLaravelソースコードを利用し、
実行コマンドを変更してください。

各コンテナを独立して起動・停止できるようにしてください。

以下を実装してください。

- Dockerfile
- compose.yaml
- nginx.conf
- php.ini
- .env.example
- Composer環境
- 永続化Volume
- Docker Network
- Healthcheck
- ログ確認手段
- 開発用DBとテスト用DBの分離

公開ポートはローカルアクセスに限定してください。

GET /api/health

Laravel、MySQL、Redisの接続状態を確認できるようにしてください。

### Makefile

以下の操作を用意してください。

- make setup
- make up
- make down
- make restart
- make ps
- make logs
- make shell
- make migrate
- make seed
- make reset
- make test
- make verify
- make worker-start
- make worker-stop
- make worker-once
- make scheduler-start
- make scheduler-stop
- make schedule-run
- make schedule-list

resetはこのプロジェクトの学習用データのみを
対象としてください。

外部DB、他プロジェクトのVolume、
共有Redisなどを削除しない仕組みにしてください。

破壊的な初期化は明示的な確認を必要としてください。
