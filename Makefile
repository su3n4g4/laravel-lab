# 各ターゲットは docker compose を1〜2回呼ぶだけの短縮形。
# 実行したコマンドはmakeがそのまま表示する。
DC := docker compose
# 例: make logs SERVICE=worker / make restart SERVICE=app
SERVICE ?=

.DEFAULT_GOAL := help
.PHONY: help setup up down restart ps logs shell migrate seed reset test verify \
        worker-start worker-stop worker-once \
        scheduler-start scheduler-stop schedule-run schedule-list

help: ## ターゲットの一覧を表示する
	@grep -hE '^[a-z-]+:.*## ' $(MAKEFILE_LIST) | awk -F ':.*## ' '{printf "  %-16s %s\n", $$1, $$2}'

setup: ## 初期構築(.env作成、ビルド、依存導入、起動、Migration、Seeder)
	./scripts/setup.sh

up: ## 起動してHealthcheckの成功を待つ(SERVICE=で限定可)
	$(DC) up -d --wait $(SERVICE)

down: ## コンテナを削除する(Volumeのデータは残る)
	$(DC) down

restart: ## 再起動する(SERVICE=で限定可)
	$(DC) restart $(SERVICE)

ps: ## コンテナの状態を表示する
	$(DC) ps -a

logs: ## ログを追跡する(SERVICE=で限定可、Ctrl+Cで終了)
	$(DC) logs -f --tail=100 $(SERVICE)

shell: ## appコンテナのシェルに入る
	$(DC) exec app bash

migrate: ## Migrationを実行する
	$(DC) exec app php artisan migrate

seed: ## Seederを実行する
	$(DC) exec app php artisan db:seed

reset: ## 学習用データをすべて消して作り直す(確認入力が必要)
	./scripts/reset.sh

# config:clear は必須。設定キャッシュが残るとphpunit.xmlのDB指定が無視される。
test: ## 自動テスト(UnitとFeature)を実行する
	$(DC) exec app php artisan config:clear
	$(DC) exec app php artisan test --testsuite=Unit,Feature

verify: ## 実際のコンテナを使った結合確認を実行する
	./scripts/verify.sh

worker-start: ## Workerを起動する
	$(DC) up -d --wait worker

worker-stop: ## Workerを停止する(処理中のJobの完了を待つ)
	$(DC) stop worker

worker-once: ## Jobを1件だけ処理する(常駐Workerとは別のプロセス)
	$(DC) run --rm --no-deps app php artisan queue:work redis --once -v

scheduler-start: ## Schedulerを起動する
	$(DC) up -d --wait scheduler

scheduler-stop: ## Schedulerを停止する
	$(DC) stop scheduler

schedule-run: ## 現在時刻に該当するタスクを1回だけ実行する
	$(DC) run --rm --no-deps app php artisan schedule:run

schedule-list: ## 登録済みのスケジュールを表示する
	$(DC) run --rm --no-deps app php artisan schedule:list
