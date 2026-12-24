## Phase 8 プロセス・メモリ・横断検証

以下の実行環境を比較してください。

- PHP-FPM
- Artisan CLI
- Queue Worker
- Scheduler

確認項目

- OSプロセスID
- 親子プロセス
- メモリ使用量
- Applicationの生成タイミング
- Service Providerの実行タイミング
- インスタンスの生成回数
- singletonの生存期間
- scopedの生存期間
- 設定変更の反映タイミング
- プロセス再起動の影響

Queue Workerでは複数Jobを連続実行し、
同一プロセス内でのインスタンス共有を確認してください。

PHP-FPMのプロセス再利用と
Laravel Applicationの生存期間を区別してください。

以下の障害実験を用意してください。

- Redis停止
- MySQL停止
- Worker停止
- Scheduler停止

各障害について以下を確認してください。

- 影響を受ける機能
- 影響を受けない機能
- 発生する例外
- ログ
- データの状態
- 復旧方法

実験前後で環境を正常状態に戻せるようにしてください。
