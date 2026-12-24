# 進捗

最終更新: 2026-12-25

## 次回の再開地点

**Phase 2が完了し、Phase 3の着手前。** ユーザーの指示は「Phase 2を開始」だったため、ここで区切った。

1. `make up` と `make verify` で環境が正常か確認する
2. [phases/phase-3.md](phases/phase-3.md) と [implementation-plan.md](implementation-plan.md) のPhase 3を読む
3. productsテーブルは作成済み。usersの `role`、inventories、orders、order_itemsのMigrationから始める

## Phaseの状況

| Phase | 状況 |
| --- | --- |
| 実装前: 要求の分割とハーネス文書 | 完了 |
| Phase 0 開発環境・検証基盤 | 完了(2026-12-24) |
| Phase 1 Laravelの実行基盤 | 完了(2026-12-24) |
| Phase 2 HTTPリクエスト処理 | 完了(2026-12-25) |
| Phase 3 データ永続化・トランザクション | 未着手 |
| Phase 4 認証・認可 | 未着手 |
| Phase 5 状態管理・Redis | 未着手 |
| Phase 6 Event・Queue・非同期処理 | 未着手 |
| Phase 7 Scheduler・Artisan | 未着手 |
| Phase 8 プロセス・メモリ・横断検証 | 未着手 |

## 現在の作業

なし。

## 未完了項目

- Phase 3〜8のすべて
- 商品の更新系APIへの認証・認可(Phase 4。現在はlocal / testing環境でだけ登録している)
- `requests/`、`scripts/experiments/`、学習用ドキュメントの残り(各Phaseで作成する)

## 発生した問題

| 日付 | 内容 | 状態 |
| --- | --- | --- |
| 2026-12-24 | ホストに `make` がない。Phase 0の `make` 操作に必要 | 解決(ユーザーが導入) |
| 2026-12-24 | phase-4.mdの「管理者みに許可」は「管理者のみに許可」の脱字と思われる。原文のまま残し、「のみ」と解釈して計画した | 解釈して続行 |
| 2026-12-24 | phase-0.mdのサービス表に区切り行がなく、Markdownの表として表示されない。原文のまま残した | 対応不要 |
| 2026-12-24 | `composer:2` イメージでDNSエラーになり、パッケージを取得できない | 解決。PHPイメージにComposerを取り込んだ(environment.md 12章) |
| 2026-12-24 | app停止時、nginxが古いIPへの接続を待ち続けた | 解決。接続の待ち時間を2秒にした |
| 2026-12-24 | `forgetScopedInstances()` がLaravelの `Context` も破棄し、以後のログから `request_id` が消える | 仕様。`/api/lab/lifetime` だけで起きる。Phase 6でWorkerでの引き継ぎを確認する |
| 2026-12-25 | MySQLが `'1abc'` を1とみなすため、不正なIDで商品が返りうる | 解決。ルートのIDを数値に限定した |
