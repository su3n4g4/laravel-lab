# 実装計画

要求の正は [requirements.md](requirements.md) と [phases/](phases/)。この文書は進め方だけを管理し、要求の一覧は繰り返さない。
Phaseをまたぐ判断は [architecture.md](architecture.md) の6章にある。

## 全Phase共通の完了条件

- 該当する `phases/phase-N.md` の全項目を、実装済みまたは未実施(理由つき)として説明できる
- 自動テストが成功し、実際のコンテナでも動作を確認している
- 実行したコマンドと結果を `verification-results.md` に記録している
- 関連する学習用ドキュメント、実験手順書、`feature-checklist.md` を更新している
- `progress.md` を更新し、Phase単位でコミットしている

---

## Phase 0 開発環境・検証基盤

要求: [phase-0.md](phases/phase-0.md)

- **目的:** 以降の実験を再現できる環境を作り、各プロセスを個別に操作できるようにする
- **実装対象:** Docker構成一式、Laravel 13の導入、`GET /api/health`、Makefile、`scripts/setup.sh`・`reset.sh`・`verify.sh`、`requests/health.http`、README
- **前提条件:** Docker Engine、Compose v2、ホストの `make`(2026-12-24時点で未導入)、ポート8080と8025の空き
- **作業項目:**
  - [ ] PHPイメージを作り、phpredisがPHP 8.5でビルドできることを確認する
  - [ ] compose.yamlに7サービス、Volume、Network、Healthcheckを定義する
  - [ ] `docs/` と `CLAUDE.md` を残したままLaravelを導入する(空でないディレクトリへの `create-project` に注意)
  - [ ] `.env.example` と `.gitignore` を整備し、`.env` がGitに入らないことを確認する
  - [ ] 開発用DBとテスト用DBを分け、Redisの接続とプレフィックスを決める
  - [ ] ヘルスチェックAPIを実装する
  - [ ] Makefileの全ターゲットとスクリプトを作る
  - [ ] resetの対象をこのプロジェクトのリソースに限定し、確認入力を必須にする
  - [ ] README、environment.md、learning-roadmap.md、feature-checklist.mdを作る
- **検証方法:** 初期状態からの `make setup`、各サービスの個別停止と起動、MySQL停止時とRedis停止時のヘルスチェック応答、公開アドレスの確認、確認を拒否したresetが何も消さないこと、resetの前後で他プロジェクトのVolumeが残ること
- **完了条件:** READMEの手順だけで環境を構築でき、Makefileの全ターゲットが動作する

## Phase 1 Laravelの実行基盤

要求: [phase-1.md](phases/phase-1.md)

- **目的:** 起動処理、Service Container、Middlewareの動きを、コードと実行結果の両方で説明できるようにする
- **実装対象:** `/api/lab/*` の7エンドポイント、実験用クラス、Service Provider、Request IDとログの基盤
- **前提条件:** Phase 0の完了
- **作業項目:**
  - [ ] インストール済みのLaravel本体を読み、`public/index.php` からの起動順序を記録する
  - [ ] 実験ルートをlocal/testing環境だけで登録する
  - [ ] 生成時にUUIDを付ける実験クラスで、bind / singleton / scopedを比較する
  - [ ] 自動解決、Interface Binding、各インジェクション、多段階の依存、Facadeの実験を作る
  - [ ] Middlewareの前処理・後処理と、例外処理の実験を作る
  - [ ] config cacheの有無を比較し、終了後に元へ戻す
- **検証方法:** 同一リクエスト内と別リクエスト間のUUID比較、production相当の環境で実験ルートが404になること
- **完了条件:** 要求の比較項目すべてに実行結果があり、起動処理の参照箇所がパス・クラス・メソッド名で記録されている

## Phase 2 HTTPリクエスト処理

要求: [phase-2.md](phases/phase-2.md)

- **目的:** リクエストがルーティングからレスポンスになるまでの各段階の役割を理解する
- **実装対象:** 商品CRUD、productsのMigrationとFactory、Form Request、API Resource、ステータス確認用の実験ルート
- **前提条件:** Phase 1の完了
- **作業項目:**
  - [ ] Phase 3の定義どおりにproductsテーブルを作る
  - [ ] 商品CRUDを、要求に挙がった機能を使って実装する
  - [ ] 更新系APIをlocal/testing環境に限定する
  - [ ] 401 / 403 / 429 / 500などを実験専用ルートで発生させる
- **検証方法:** Feature Testと `requests/products.http` による9種類のステータスの確認
- **完了条件:** 9種類のステータスを再現でき、業務ルートに意図的な異常処理がない

## Phase 3 データ永続化・トランザクション

要求: [phase-3.md](phases/phase-3.md)

- **目的:** データアクセス手段の違いと、同時実行時の整合性の守り方を理解する
- **実装対象:** 残りのテーブル、注文API、在庫の引き当てと復元、モック決済、データ取得の比較実験、競合実験
- **前提条件:** Phase 2の完了
- **作業項目:**
  - [ ] Migration、Model、Factory、Seederを作り、制約とインデックスの理由を記録する
  - [ ] 注文作成・決済・キャンセルをTransactionと行ロックで実装する
  - [ ] ロックの取得順序を決め、複数商品の注文でのデッドロックを避ける
  - [ ] local/testing限定の仮認証で注文の所有者を決める
  - [ ] Eloquent / Query Builder / Raw SQLの比較と、N+1の実験を作る
- **検証方法:** 実MySQLに対する複数プロセスの同時実行で、在庫が負にならないこと、在庫が二重に復元されないこと、注文が決済済みかつキャンセル済みにならないことを確認する
- **完了条件:** 3種類の競合実験を繰り返しても、毎回データの整合性が保たれる

## Phase 4 認証・認可

要求: [phase-4.md](phases/phase-4.md)

- **目的:** セッション認証とトークン認証の違い、認証と認可の境界を理解する
- **実装対象:** Sanctum、認証API、Gate、Policy、3種類のユーザーのSeeder
- **前提条件:** Phase 3の完了
- **作業項目:**
  - [ ] セッション認証をCSRF保護つきで実装し、Cookie jarで一連の流れを確認する
  - [ ] トークン認証を、Cookieを使わない経路で確認する
  - [ ] 登録APIで `role` を受け付けないようにする
  - [ ] 商品と注文に認可を適用し、Phase 2の環境限定とPhase 3の仮認証を取り除く
  - [ ] Guardなどの調査対象をLaravel本体のコードで追う
- **検証方法:** 管理者・A・B・未認証の組み合わせによる認可テスト、CSRFトークンなしの拒否、失効したトークンとログアウト済みセッションの拒否
- **完了条件:** 2方式を独立して検証でき、401と403の違いを実際の経路で再現できる

## Phase 5 状態管理・Redis

要求: [phase-5.md](phases/phase-5.md)

- **目的:** Redis上の状態の保存形式、生存期間、無効化を理解する
- **実装対象:** 商品一覧のCache、更新時の無効化、Session・Cache・Lockの実験
- **前提条件:** Phase 4の完了
- **作業項目:**
  - [ ] Session、Cache、Queue、Lockの保存先が分かれていることを確認する
  - [ ] Cacheの有無でSQL発行回数を比較する
  - [ ] 登録・更新・削除後のCache無効化を実装する(ページごとのキーに注意)
  - [ ] Sessionの再生成、無効化、期限切れの実験を作る
  - [ ] Cache::lockによる排他制御の実験を作る
  - [ ] Redis CLIの確認手順を、認証情報を残さない形で書く
- **検証方法:** SQL発行回数の計測、TTLの確認、更新直後の一覧が古くないこと、同時実行時の排他
- **完了条件:** 要求の10実験を再実行でき、記録に認証情報が含まれない

## Phase 6 Event・Queue・非同期処理

要求: [phase-6.md](phases/phase-6.md)

- **目的:** Event・Listener・Jobの役割と、プロセスをまたぐ処理の成功・失敗を理解する
- **実装対象:** 注文完了メールのフロー、失敗実験専用のJob、Notificationの比較実験
- **前提条件:** Phase 5の完了
- **作業項目:**
  - [ ] Commit後のEventから、同期Listenerを経てJobをdispatchする
  - [ ] Request IDをJobへ引き継ぐ
  - [ ] Worker停止、再起動、`--once` の実験を作る
  - [ ] 専用Jobで失敗、Retry、Backoff、Timeout、Failed Jobsを確認する
  - [ ] Rollback時のJob登録を、afterCommitの有無で比較する
  - [ ] 重複実行してもメールが重複しない仕組みを作り、限界も記録する
- **検証方法:** Fakeによるテストと、実際のRedis・Worker・Mailpitを通す結合テストの両方
- **完了条件:** 注文からメール受信までを1つのRequest IDで追跡でき、業務Jobに失敗用の処理がない

## Phase 7 Scheduler・Artisan

要求: [phase-7.md](phases/phase-7.md)

- **目的:** 定期実行の仕組みと、重複起動の防止とJobの冪等性の違いを理解する
- **実装対象:** `orders:expire`、期限切れキャンセルJob、毎分のスケジュール、比較実験
- **前提条件:** Phase 6の完了
- **作業項目:**
  - [ ] 期限を環境設定で変更できるようにする
  - [ ] Commandは検索とJob登録だけを行い、Jobが状態と期限を再確認する
  - [ ] キャンセルと在庫復元を1つのTransactionで行う
  - [ ] withoutOverlappingとonOneServerの実験を作る
  - [ ] CronとSchedulerの関係を文書にする
- **検証方法:** Scheduler停止中とWorker停止中の挙動、同じJobを重複実行しても在庫の復元が1回であること、決済との競合の再検証
- **完了条件:** 期限切れ注文が自動でキャンセルされ、要求の10実験を再実行できる

## Phase 8 プロセス・メモリ・横断検証

要求: [phase-8.md](phases/phase-8.md)

- **目的:** 実行環境ごとのプロセスとインスタンスの生存期間を比べ、障害の影響範囲を説明できるようにする
- **実装対象:** 4つの実行環境の計測、Workerでのインスタンス共有の実験、4種類の障害実験
- **前提条件:** Phase 7の完了
- **作業項目:**
  - [ ] PID、メモリ使用量、生成回数を同じ形式で計測する
  - [ ] 同じWorkerプロセスの連続Jobで、singletonとscopedを比較する
  - [ ] PHP-FPMのプロセス再利用とApplicationの生存期間を区別して示す
  - [ ] 設定変更が反映される時点を、実行環境ごとに確認する
  - [ ] 障害実験を、前後の正常確認つきで作る
  - [ ] 最終完了条件を照合し、最終報告をまとめる
- **検証方法:** 計測結果の比較、障害ごとの影響範囲・例外・ログ・データの確認、復旧後の `make verify`
- **完了条件:** requirements.md「11. 最終完了条件」の全項目を照合し、未達があれば明記している
