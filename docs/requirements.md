# Laravel学習用実験環境の構築依頼

## 1. プロジェクトの目的

Laravelの内部構造、処理フロー、依存関係、
実行タイミング、データの保持場所、
プロセスの生存期間を理解するための実験環境を構築してください。

最終目標は、Laravelを利用したシステムについて
自分でアーキテクチャを設計し、
技術選定や設計判断ができるようになることです。

小規模なECサイトのAPIを題材にします。

以下の観点を重視してください。

- 機能の目的
- 解決している課題
- 構成要素
- 構成要素間の依存関係
- 処理の実行順序
- インスタンスの生成と破棄
- データの保存場所
- プロセス間の連携
- 正常時と異常時の挙動
- 設計上のトレードオフ

業務機能の充実より、仕組みの追跡と比較検証の
しやすさを優先してください。

---

## 2. 作業場所

新規プロジェクトとして以下に作成してください。

~/develop/laravel-lab

既存ディレクトリが存在する場合は内容を確認し、
既存ファイルを無断で上書き・削除しないでください。

Gitでバージョン管理してください。

---

## 3. 技術構成

- Ubuntu 24.04を想定
- Docker
- Docker Compose
- Nginx
- PHP-FPM
- Laravel 13.x
- Composer
- MySQL 8.4
- Redis
- Mailpit
- Laravel Sanctum
- PHPUnit
- Makefile

PHPなどのバージョンはLaravelとの互換性を
公式ドキュメントで確認して決定してください。

利用するバージョンと選定理由を記録してください。

APIのみを実装してください。
フロントエンドは不要です。

Laravel Sailは利用せず、
Docker ComposeやNginxの構成を直接確認できるようにしてください。

---

## 4. AI開発用ハーネス

実装開始前に以下を作成してください。

- CLAUDE.md
- docs/requirements.md
- docs/architecture.md
- docs/implementation-plan.md
- docs/progress.md
- docs/verification-results.md

### CLAUDE.md

以下の開発原則を記録してください。

- このプロジェクトの目的はLaravelの仕組みの理解
- Laravel標準の機能と構成を優先する
- 独自フレームワークを作成しない
- 不要な抽象化を避ける
- 学習対象を隠蔽する共通化を避ける
- vendor配下を直接変更しない
- 業務機能と実験機能を分離する
- 実験機能はlocal/testing環境に限定する
- 実装変更時は関連ドキュメントも更新する
- 未検証の内容を検証済みと記載しない
- 実際のソースコードと実行結果を根拠にする
- ドキュメントは日本語で記載する
- 秘密情報をGitやログに含めない

### implementation-plan.md

Phaseごとに以下を管理してください。

- 目的
- 実装対象
- 前提条件
- 作業項目
- 検証方法
- 完了条件

### progress.md

以下を管理してください。

- 完了したPhase
- 現在の作業
- 未完了項目
- 発生した問題
- 次回の再開地点

作業セッションをまたいでも継続できるようにしてください。

---

## 5. 実装の進め方

Phase 0からPhase 8まで順番に実装してください。

各Phaseで以下を実施してください。

1. 要求と実装計画を確認する
2. 実装する
3. 自動テストを実行する
4. 実際の動作を確認する
5. 不具合を修正する
6. 関連ドキュメントを更新する
7. 進捗を記録する
8. Phase単位でGitコミットする

通常の実装判断については都度確認を求めず、
合理的に判断して進めてください。

要求変更や既存データの破壊が必要な場合は
作業を止めて確認してください。

依存関係に問題がなければ、
全Phaseの完了まで継続してください。

---

<!-- phase-index:start 分割時に追加した索引。原文ではない -->
## Phase別の要求

Phase 0〜8の要求は以下に原文のまま分割した。

- [Phase 0 開発環境・検証基盤](phases/phase-0.md)
- [Phase 1 Laravelの実行基盤](phases/phase-1.md)
- [Phase 2 HTTPリクエスト処理](phases/phase-2.md)
- [Phase 3 データ永続化・トランザクション](phases/phase-3.md)
- [Phase 4 認証・認可](phases/phase-4.md)
- [Phase 5 状態管理・Redis](phases/phase-5.md)
- [Phase 6 Event・Queue・非同期処理](phases/phase-6.md)
- [Phase 7 Scheduler・Artisan](phases/phase-7.md)
- [Phase 8 プロセス・メモリ・横断検証](phases/phase-8.md)
<!-- phase-index:end -->

---

## 6. ログ・実行経路の追跡

以下を必要に応じて記録してください。

- Timestamp
- Request ID
- Process ID
- Job ID
- 実行クラス
- 実行メソッド
- インスタンスUUID
- SQL
- 実行時間
- メモリ使用量

HTTPリクエストから非同期Jobまで
関連付けて追跡できるようにしてください。

実行されていない処理をログとして出力しないでください。

起動処理中のログとリクエスト処理中のログを
区別してください。

---

## 7. 実験用ハーネス

以下の構成を用意してください。

requests/
  health.http
  container.http
  middleware.http
  products.http
  authentication.http
  authorization.http
  orders.http
  cache.http

scripts/
  setup.sh
  reset.sh
  verify.sh
  experiments/

実験スクリプトは必要に応じて以下を用意してください。

- DIの解決確認
- インスタンス生存期間
- セッション認証
- トークン認証
- 権限制御
- N+1問題
- キャッシュ比較
- 同時注文
- Worker停止
- Job失敗と再試行
- Scheduler実行
- 期限切れ注文
- プロセス比較

各実験は可能な限り独立して再実行できるようにしてください。

前提条件、初期データ、実行手順、
期待結果、後片付けを明示してください。

自動化によって仕組みが隠れないように、
スクリプト内部で実行するコマンドも説明してください。

---

## 8. テスト

各Phaseで必要なテストを実装してください。

- Unit Test
- Feature Test
- HTTP Test
- Database Test
- Authentication Test
- Authorization Test
- Event Fake
- Queue Fake
- Mail Fake
- Notification Fake

Fakeによるテストと実際のコンテナを利用した
結合テストを分離してください。

特に以下は実際のサービスを利用して確認してください。

- MySQLのTransactionと排他制御
- RedisのSession・Cache・Queue
- WorkerによるJob処理
- Schedulerによる定期実行
- Mailpitによるメール受信

テストの実行結果を記録してください。

---

## 9. 学習用ドキュメント

以下のドキュメントを作成してください。

docs/
  learning-roadmap.md
  feature-checklist.md
  environment.md
  request-lifecycle.md
  service-container.md
  service-provider.md
  configuration.md
  middleware.md
  facade.md
  exception.md
  routing.md
  database.md
  eloquent.md
  transaction.md
  authentication.md
  authorization.md
  session-cookie.md
  sanctum.md
  redis.md
  cache.md
  event-listener.md
  queue-worker.md
  scheduler.md
  artisan.md
  process-lifecycle.md
  experiments/

各ドキュメントは以下の形式を基本としてください。

1. 目的
2. 解決する課題
3. 全体構成における位置づけ
4. 構成要素
5. 依存関係
6. 処理フロー
7. データの保持場所と生存期間
8. 関連する設定ファイル
9. アプリケーション側の実装
10. Laravel本体の関連実装
11. 実験手順
12. 異常時の挙動
13. 設計判断とトレードオフ

適宜Mermaidを利用してください。

- 構成図
- フローチャート
- シーケンス図
- ER図
- 状態遷移図

Laravel本体のコードについては、
実際にインストールしたバージョンを参照してください。

ソースコードから確認した事実、
実際の実行から確認した事実、
推測や補足説明を区別してください。

### 実験手順書

各実験では以下を記載してください。

- 実験目的
- 前提条件
- 実行前に予測すること
- 実行方法
- 確認するログ
- 確認するDB・Redisのデータ
- 期待結果
- 条件を変更した場合の挙動
- 元の状態への戻し方
- 考察用の質問

### feature-checklist.md

以下の項目を管理してください。

- 機能ID
- 分類
- 機能名
- 関連ファイル
- 実験手順
- 実装状況
- 動作確認状況
- 学習状況

実装済み、検証済み、学習済みを別に管理してください。

学習状況は人間が更新するため、
AIが自動的に学習済みにしないでください。

---

## 10. 対象外

以下は今回実装しないでください。

- フロントエンド
- JWT
- OAuth
- 外部決済
- AWS
- Kubernetes
- マイクロサービス
- Clean Architectureの全面導入
- Repository Patternの全面導入
- DDDの全面導入
- Telescope
- Horizon
- Octane
- 独自AIエージェント基盤
- Spec Kit
- 不要な外部パッケージ

---

## 11. 最終完了条件

- Docker Composeで全環境を構築できる
- READMEから初期構築を再現できる
- 各コンテナを個別に操作できる
- 商品・注文APIが動作する
- 2種類の認証方式を検証できる
- GateとPolicyを検証できる
- Redisの保存データを確認できる
- QueueとWorkerを独立して検証できる
- Schedulerを独立して検証できる
- プロセスとインスタンスの生存期間を比較できる
- 自動テストが成功する
- 結合動作確認が完了している
- 学習用ドキュメントが整備されている
- 実験を繰り返し実行できる

最後に以下を報告してください。

1. 作成した環境の構成
2. 実装した機能一覧
3. 実行したテストと結果
4. 実際に動作確認した範囲
5. 未実装・未検証項目
6. 既知の問題
7. 環境の起動方法
8. 最初に取り組む学習手順