#!/usr/bin/env bash
# 実験: MySQL / Redis / app を1つずつ止め、GET /api/health の変化を観察する。
# 手順と考察は docs/experiments/service-stop.md を参照。
set -euo pipefail
cd "$(dirname "$0")/../.."

restore() { echo; echo '# 復旧: docker compose up -d --wait'; docker compose up -d --wait 2>/dev/null; }
trap restore EXIT

show() { curl -s -m 30 -w '\n-> HTTP %{http_code} (%{time_total}s)\n' http://127.0.0.1:8080/api/health || true; }

echo '# 正常時: curl http://127.0.0.1:8080/api/health'
show
for s in mysql redis app; do
    echo; echo "# docker compose stop $s"
    docker compose stop "$s" 2>/dev/null
    show
    echo "# docker compose up -d --wait $s"
    docker compose up -d --wait "$s" 2>/dev/null
    show
done
