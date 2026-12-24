## Phase 6 Event・Queue・非同期処理

注文完了メールを題材にしてください。

以下のフローを実装してください。

1. 注文登録
2. DB Commit
3. OrderCreated Event
4. Listener
5. SendOrderConfirmationJobのdispatch
6. RedisへのJob登録
7. WorkerによるJob取得
8. Mailpitへのメール送信

EventとListenerとJobの役割を比較できるように、
同期Listenerから明示的にJobをdispatchしてください。

利用する機能

- Event
- Listener
- Job
- Queue
- Worker
- Mail
- Notification
- Serialization
- Retry
- Backoff
- Timeout
- Failed Jobs
- afterCommit

以下の実験を用意してください。

- 同期処理と非同期処理
- Worker停止中のJob登録
- Worker再起動後の処理
- queue:work --once
- Jobの意図的な失敗
- 再試行
- Failed Jobsへの登録
- queue:retry
- Transaction Rollback時のJob登録
- 重複実行と冪等性

失敗実験には専用Jobを利用してください。

通常業務のJobに意図的な失敗処理を混在させないでください。

外部へのメール送信は行わないでください。
