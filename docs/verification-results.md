# 検証結果

実際に実行した確認だけを記録する。未実施のものは「未検証」と書く。

## 記録の形式

各記録には、日付、対象、実行したコマンドまたは手順、期待結果、実際の結果、判定を書く。
自動テスト(Fake)と、実際のコンテナを使った結合確認は分けて記録する。
パスワード、トークン、Cookie、セッションIDは載せない。

## 状況

| 対象 | 自動テスト | 結合確認 |
| --- | --- | --- |
| Phase 0 | 成功(3件) | 成功 |
| Phase 1 | 成功(20件。Phase 0の分を含む) | 成功 |
| Phase 2 | 成功(37件。以前のPhaseを含む) | 成功 |
| Phase 3〜8 | 未検証 | 未検証 |

## Phase 2(2026-12-25)

### 自動テスト

`make test`: 37件成功、133アサーション(以前のPhaseの20件を含む)。商品のテストは、テスト用MySQLに対して実行した。

### 結合確認(実際のコンテナ)

`make verify`: すべて成功。

| 対象 | 手順 | 結果 |
| --- | --- | --- |
| HTTPステータス | `scripts/experiments/http-status.sh` | 200 / 201 / 204 / 401 / 403 / 404 / 422 / 429 / 500をすべて確認 |
| 処理の順序 | 不正な値を存在しない商品へPATCH | 404(検証より先にBinding) |
| 不正な入力 | 壊れたJSON、空白だけの名前、PUT、`/products/1abc` | 422、422、405、404 |
| 回数の制限 | `/api/lab/throttle` を繰り返し実行 | 429と `Retry-After`。回数はRedisのDB 1に保存 |
| 本番設定での限定 | `APP_ENV=production` で設定をキャッシュ | 商品の一覧は200、POSTとDELETEは405、実験用ルートは404 |
| 開発用データ | 確認の前後で商品の件数を比較 | 30件のまま |

### 未検証

- 認証・認可を通る経路での401と403(Phase 4)
- `requests/products.http` のHTTPクライアントからの実行

## Phase 1(2026-12-24)

### 自動テスト

`make test`: 20件成功、66アサーション(Phase 0の3件を含む)。

### 結合確認(実際のコンテナ)

`make verify`: すべて成功。

| 対象 | 手順 | 結果 |
| --- | --- | --- |
| 実験API | 7エンドポイントをcurlで実行 | 期待どおりの応答。例外は種類ごとに500 / 404 / 409 / 200 |
| 起動順序 | `scripts/experiments/boot-order.php` | 6つのBootstrapperが順に完了。Provider数は4 → 24 → 26 |
| 別リクエストとの比較 | `scripts/experiments/container-lifetime.sh` | 4つのPIDが2回ずつ現れ、Applicationと全インスタンスは毎回別 |
| 設定キャッシュ | `scripts/experiments/config-cache.sh` | キャッシュ時に `env()` がnull。`config()` はキャッシュの値 |
| Middleware | 応答とログの比較 | `terminate` は `handle` と別のインスタンス |
| 起動処理中のログ | `LAB_LOG_BOOT=true` で `artisan about` | `phase` が `boot` になった |
| 本番設定での限定 | `APP_ENV=production` で設定をキャッシュし、curlで確認 | 実験APIは404、`/api/health` は200。確認後に元へ戻した |

### 未検証

- singletonとscopedのWorkerでの違い(Phase 8)
- Request IDのJobへの引き継ぎ(Phase 6)
- `requests/*.http` のHTTPクライアントからの実行

## Phase 0(2026-12-24)

### 自動テスト(Fake)

`make test`: 3件成功、16アサーション。DBとRedisをモックし、ヘルスチェックの200と503、例外の詳細が応答に出ないことを確認した。

### 結合確認(実際のコンテナ)

`make verify`: すべて成功。うち `tests/Integration` は5件成功、12アサーション。

| 対象 | 手順 | 結果 |
| --- | --- | --- |
| 初期構築の再現 | Gitに登録する内容だけを別ディレクトリに展開し、プロジェクト名とポートを変えて `make setup`・`make verify`・`make test` | すべて成功。確認後に削除 |
| 個別の停止と起動 | 7サービスを1つずつ `docker compose stop`、`up -d --wait` | 停止中は残り6つが稼働。すべて復帰 |
| 停止時の応答 | `scripts/experiments/service-stop.sh` | mysql停止とredis停止は503、app停止は502 |
| 公開範囲 | `ss -ltn` と `make verify` | 127.0.0.1の8080と8025だけ |
| データの永続化 | `make down`、`make up` | ユーザーのデータが残った |
| Seederの再実行 | `make seed` を再実行 | 件数は1のまま |
| Worker | 停止中に `Artisan::queue('inspire')` を登録し、`make worker-once`。別の1件は `make worker-start` で処理 | どちらもDONE、残り0件 |
| Scheduler | `make scheduler-stop` / `scheduler-start` / `schedule-run` / `schedule-list` | 動作した。登録済みのタスクはまだない |
| メール | `Mail::raw()` で送信し、MailpitのAPIで確認 | 1件受信 |
| テストの誤接続防止 | `config:cache` の後に `php artisan test` | 例外で停止。`make test` は成功 |
| resetの拒否 | `no` を入力、入力なし、`DB_HOST` を外部の名前に変更 | いずれも中止。Volumeは変化なし |
| resetの実行 | `reset` を入力 | 追加データ、Failed Jobs、受信メールが消え、初期状態に戻った |
| 他プロジェクトへの影響 | resetの前後で、別プロジェクトのVolumeとコンテナを比較 | 変化なし |
| 秘密情報 | `.env` のAPP_KEYとパスワードを、Gitの登録内容から検索 | 該当なし |

### 未検証

- 定期タスクが実際に毎分実行されること(タスクはPhase 7で追加する)
- `requests/health.http` のHTTPクライアントからの実行(同じURLをcurlでは確認した)
- 8080または8025が使用中の場合の挙動

## 実装前の確認

### 要求文書の分割(2026-12-24)

- **対象:** 分割前の原文(コミット `dafa64f` の `docs/requirements.md`)と、分割後の `requirements.md`・`phases/phase-0.md`〜`phase-8.md`
- **手順:** requirements.mdの索引ブロック(`phase-index:start`〜`phase-index:end`)を、区切り線でつないだ9つのPhaseファイルに置き換え、原文と比較した
- **期待結果:** 原文と完全に一致する
- **結果:** バイト単位で一致した。非空行(区切り線を除く)の欠落と余分はどちらも0
- **判定:** 合格

| ファイル | 非空行 | 箇条書き | API |
| --- | ---: | ---: | ---: |
| requirements.md(索引を除く) | 299 | 173 | 0 |
| phase-0.md | 55 | 30 | 1 |
| phase-1.md | 44 | 28 | 7 |
| phase-2.md | 34 | 21 | 5 |
| phase-3.md | 71 | 46 | 5 |
| phase-4.md | 46 | 20 | 6 |
| phase-5.md | 23 | 14 | 0 |
| phase-6.md | 41 | 31 | 0 |
| phase-7.md | 25 | 15 | 0 |
| phase-8.md | 34 | 24 | 0 |
| 合計 | 672 | 402 | 24 |
| 原文 | 672 | 402 | 24 |

### ホスト環境(2026-12-24)

| 項目 | 結果 |
| --- | --- |
| OS | Ubuntu 24.04.5 LTS |
| Docker Engine | 28.5.2 |
| Docker Compose | v2.40.3 |
| Git | 2.43.0 |
| make | 4.3(当初は未導入。同日にユーザーが導入) |
| ポート8080 / 8025 | 待ち受けなし |

### バージョンの互換性(2026-12-24)

公式ドキュメントと各パッケージのcomposer.jsonで確認した。結果と出典は [architecture.md](architecture.md) の2章にある。
イメージのビルドとインストールはPhase 0で確認した。
