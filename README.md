# laravel-lab

小規模なECサイトAPIを題材に、Laravelの内部構造、処理フロー、プロセスの生存期間を追跡・比較検証する学習用環境。
本番向けの構成ではない。

## 必要なもの

- Docker Engine と Docker Compose v2
- GNU Make
- 空いているポート: 127.0.0.1 の 8080 と 8025

PHPとComposerはコンテナ内のものを使うため、ホストには不要。

## 初期構築

```bash
make setup
```

`.env` の作成、イメージのビルド、依存パッケージの導入、起動、Migration、Seederの実行までを行う。
再実行しても既存の `.env` とデータは残る。各手順のコマンドは `scripts/setup.sh` にある。

```bash
curl http://localhost:8080/api/health
# {"status":"ok","services":{"laravel":"ok","mysql":"ok","redis":"ok"}}
```

受信メールは <http://localhost:8025> で確認する。

## 主な操作

全ターゲットは `make help` で確認できる。

| 目的 | コマンド |
| --- | --- |
| 起動 / 停止 | `make up` / `make down`(データは残る) |
| 1サービスだけ操作する | `make restart SERVICE=nginx`、`docker compose stop mysql` |
| ログを見る | `make logs SERVICE=worker` |
| 自動テスト | `make test` |
| 結合確認 | `make verify` |
| データの初期化 | `make reset`(`reset` の入力が必要) |

## ドキュメント

- 学習を始める: [docs/learning-roadmap.md](docs/learning-roadmap.md)
- 環境の仕組み: [docs/environment.md](docs/environment.md)
- 機能と学習状況: [docs/feature-checklist.md](docs/feature-checklist.md)
- 構成と設計判断: [docs/architecture.md](docs/architecture.md)
- 進捗と検証結果: [docs/progress.md](docs/progress.md)、[docs/verification-results.md](docs/verification-results.md)
- 要求: [docs/requirements.md](docs/requirements.md)
