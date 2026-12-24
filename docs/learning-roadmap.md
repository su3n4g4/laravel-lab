# 学習ロードマップ

各段階で「結果を予測する → 実験する → コードで確かめる → 説明する」を繰り返す。
学習状況は [feature-checklist.md](feature-checklist.md) に自分で記録する。

| 順 | テーマ | 答えられるようになる問い | 教材 |
| --- | --- | --- | --- |
| 0 | 環境 | リクエストはどのプロセスを通るか | [environment.md](environment.md)、[サービス停止の実験](experiments/service-stop.md) |
| 1 | 実行基盤 | インスタンスは誰が、いつ作るか | [request-lifecycle.md](request-lifecycle.md)、[service-provider.md](service-provider.md)、[service-container.md](service-container.md)、[facade.md](facade.md)、[configuration.md](configuration.md)、[middleware.md](middleware.md)、[exception.md](exception.md) |
| 2 | HTTP | 検証や変換はどの段階で行われるか | [routing.md](routing.md)、[リクエスト処理の順序](experiments/request-processing.md)、[HTTPステータス](experiments/http-status.md) |
| 3 | データ | 同時に注文されても在庫が合うのはなぜか | Phase 3で作成 |
| 4 | 認証・認可 | Cookieとトークンは何が違うか | Phase 4で作成 |
| 5 | 状態管理 | どのデータを、いつまで、どこに置くか | Phase 5で作成 |
| 6 | 非同期 | 失敗した処理はどこに残り、どう再実行されるか | Phase 6で作成 |
| 7 | 定期実行 | 二重起動の防止と冪等性は何が違うか | Phase 7で作成 |
| 8 | 横断 | 障害はどこまで影響するか | Phase 8で作成 |

## 最初に取り組むこと

1. `make setup` で環境を作り、`make ps` で7つのコンテナを確認する
2. `make logs` を開いたまま、別の端末から `curl http://localhost:8080/api/health` を実行し、nginxとappのログを見比べる
3. [サービス停止の実験](experiments/service-stop.md)を、結果を予測してから実行する

## 実行基盤の進め方

1. [起動順序](experiments/boot-order.md): 全体の流れをつかむ
2. [依存の解決](experiments/dependency-resolution.md): 誰が生成するかを確かめる
3. [インスタンスの生存期間](experiments/container-lifetime.md): いつまで残るかを確かめる
4. [設定キャッシュ](experiments/config-cache.md)、[Middleware](experiments/middleware-order.md)、[例外](experiments/exception-handling.md)
