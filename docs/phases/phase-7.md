## Phase 7 Scheduler・Artisan

以下のCommandを作成してください。

php artisan orders:expire

未入金注文の期限切れ処理を実装してください。

1. 有効期限切れのpending注文を検索
2. キャンセルJobを登録
3. Workerが注文状態と期限を再確認
4. Transaction内で注文キャンセル
5. 在庫復元

期限は環境設定で変更可能にしてください。

Schedulerから毎分Commandを実行してください。

以下の比較実験を用意してください。

- Artisan Commandの直接実行
- schedule:list
- schedule:run
- schedule:work
- Scheduler停止中
- Worker停止中
- withoutOverlapping
- onOneServer
- Redisを利用したLock
- 重複Jobの実行

Schedulerによる重複実行防止と
Job自体の冪等性を区別してください。

Cronとschedule:workの関係も説明してください。
