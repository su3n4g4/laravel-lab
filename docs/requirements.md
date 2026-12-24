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

---

## Phase 1 Laravelの実行基盤

以下の仕組みを調査・検証してください。

- public/index.php
- bootstrap/app.php
- Application
- Bootstrapper
- Configuration
- Service Container
- Service Provider
- register
- boot
- Dependency Injection
- Reflection
- Interface Binding
- bind
- singleton
- scoped
- instance
- Facade
- Middleware
- Exception Handling

以下の実験用APIを用意してください。

GET /api/lab/config
GET /api/lab/di
GET /api/lab/binding
GET /api/lab/lifetime
GET /api/lab/facade
GET /api/lab/middleware
GET /api/lab/exception

以下を比較できるようにしてください。

- 具体クラスの自動解決
- Interfaceの明示的なBinding
- コンストラクタインジェクション
- メソッドインジェクション
- 多段階の依存関係
- bindとsingletonとscoped
- FacadeとDI
- config cacheの有無
- Middlewareの前処理と後処理

インスタンスの生成時には実験用UUIDを付与し、
同一リクエスト内で複数回解決した結果を比較してください。

別リクエストとの比較もできるようにしてください。

起動処理の調査は実際のLaravel本体のコードを参照し、
ファイルパス、クラス名、メソッド名を記録してください。

---

## Phase 2 HTTPリクエスト処理

商品CRUDを実装してください。

GET /api/products
GET /api/products/{product}
POST /api/products
PATCH /api/products/{product}
DELETE /api/products/{product}

以下を利用してください。

- Routing
- Route Group
- Controller
- Request
- Form Request
- Validation
- Middleware
- Route Model Binding
- API Resource
- Pagination
- JSON Response
- Exception Handling

以下のHTTPステータスを確認できるようにしてください。

- 200
- 201
- 204
- 401
- 403
- 404
- 422
- 429
- 500

異常系を意図的に発生させる処理は
実験専用ルートに限定してください。

認証実装前の更新系APIはローカル環境のみに限定し、
Phase 4で適切な認証・認可を適用してください。

---

## Phase 3 データ永続化・トランザクション

以下のテーブルを作成してください。

### users

- id
- name
- email
- password
- role
- timestamps

### products

- id
- name
- description
- price
- timestamps

### inventories

- id
- product_id
- quantity
- timestamps

### orders

- id
- user_id
- status
- total_price
- expires_at
- timestamps

### order_items

- id
- order_id
- product_id
- quantity
- unit_price
- timestamps

適切な外部キー、インデックス、一意制約、
データ型を設定してください。

金額は円単位の整数としてください。

以下のAPIを実装してください。

POST /api/orders
GET /api/orders
GET /api/orders/{order}
POST /api/orders/{order}/pay
POST /api/orders/{order}/cancel

注文の状態は以下とします。

- pending
- paid
- cancelled

注文作成時に在庫を引き当て、
キャンセル時に在庫を復元してください。

決済は状態変更のみのモックとします。

以下の機能を検証してください。

- Migration
- Seeder
- Factory
- Eloquent
- Query Builder
- Raw SQL
- Relationship
- Eager Loading
- N+1問題
- Cast
- Enum
- Scope
- Transaction
- Rollback
- lockForUpdate
- SQLログ

同じデータ取得をEloquent、Query Builder、
Raw SQLで比較できる実験を用意してください。

同時注文、二重キャンセル、決済と期限切れの競合を
実際のMySQLを利用して検証してください。

---

## Phase 4 認証・認可

Laravel Sanctumを導入してください。

以下の2方式を比較できるようにしてください。

1. CookieとRedisを利用したセッション認証
2. SanctumのPersonal Access Token認証

API

POST /api/register
POST /api/auth/session/login
POST /api/auth/session/logout
POST /api/auth/token/login
POST /api/auth/token/logout
GET /api/me

セッション認証ではCSRF保護を有効にしてください。

curlのCookie jarを利用して、
CSRF Cookie取得、ログイン、認証済みアクセス、
ログアウトまで確認できるようにしてください。

トークン認証ではAuthorizationヘッダーを利用し、
Cookie認証とは独立して検証してください。

以下を調査してください。

- Guard
- User Provider
- Auth Manager
- Authentication Middleware
- Hash
- Cookie
- Session
- CSRF
- CORS
- Token発行と失効
- Session生成と破棄
- Rate Limiting

### 認可

以下のユーザーをSeederで作成してください。

- 管理者
- 一般ユーザーA
- 一般ユーザーB

商品閲覧は公開してください。

商品登録・更新・削除は管理者みに許可してください。

注文の閲覧・操作は本人と管理者に限定してください。

一般ユーザーは自分の注文のみ一覧取得可能としてください。

ユーザー登録APIから管理者権限を指定できないようにしてください。

以下を利用してください。

- Gate
- Policy
- Authorization Middleware

未認証の401と権限不足の403を比較してください。

---

## Phase 5 状態管理・Redis

Redisを以下の用途で利用してください。

- Session
- Cache
- Queue
- Atomic Lock

用途ごとに保存先やキープレフィックスを分離してください。

以下の実験を用意してください。

- セッションの保存内容とTTL
- セッションIDの再生成
- ログアウト時の無効化
- セッション有効期限切れ
- Cacheの有無によるSQL発行回数の比較
- Cacheの期限切れ
- Cacheの削除と更新
- Cache::remember
- Cache::lock
- 同時処理時の排他制御

商品一覧を題材にCacheあり・なしを比較してください。

商品更新後のキャッシュ無効化も実装してください。

Redis CLIで保存データを確認する手順を用意してください。

秘密情報や認証情報そのものを
ドキュメントやログに残さないでください。

---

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

---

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

---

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