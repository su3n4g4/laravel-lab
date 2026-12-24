# 機能チェックリスト

- **実装状況:** 未実装 / 実装済み
- **動作確認状況:** 未検証 / 検証済み(根拠は [verification-results.md](verification-results.md))
- **学習状況:** 未学習 / 学習中 / 学習済み。**人間だけが更新する。AIは変更しない**

| 機能ID | 分類 | 機能名 | 関連ファイル | 実験手順 | 実装状況 | 動作確認状況 | 学習状況 |
| --- | --- | --- | --- | --- | --- | --- | --- |
| ENV-01 | 環境 | 7サービスのCompose構成 | `compose.yaml` | [environment.md](environment.md) | 実装済み | 検証済み | 未学習 |
| ENV-02 | 環境 | 共通PHPイメージ | `docker/php/` | [environment.md](environment.md) | 実装済み | 検証済み | 未学習 |
| ENV-03 | 環境 | nginxからPHP-FPMへの転送 | `docker/nginx/nginx.conf` | [service-stop.md](experiments/service-stop.md) | 実装済み | 検証済み | 未学習 |
| ENV-04 | 環境 | Healthcheck | `compose.yaml` | [environment.md](environment.md) | 実装済み | 検証済み | 未学習 |
| ENV-05 | 環境 | 開発用DBとテスト用DBの分離 | `docker/mysql/`、`phpunit.xml`、`tests/TestCase.php` | [environment.md](environment.md) | 実装済み | 検証済み | 未学習 |
| ENV-06 | 環境 | Redisの用途別の分離 | `config/database.php` | [environment.md](environment.md) | 実装済み | 検証済み | 未学習 |
| ENV-07 | 環境 | 対象を限定したreset | `scripts/reset.sh` | [environment.md](environment.md) | 実装済み | 検証済み | 未学習 |
| ENV-08 | 環境 | 接続状態の確認API | `app/Http/Controllers/HealthController.php` | [service-stop.md](experiments/service-stop.md) | 実装済み | 検証済み | 未学習 |

Phase 1以降の機能は、各Phaseの実装時に追加する。
