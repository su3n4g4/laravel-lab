#!/usr/bin/env bash
# 実験: 別々のリクエストで、インスタンスとプロセスがどう変わるかを比べる。
# 手順と考察は docs/experiments/container-lifetime.md を参照。
set -euo pipefail

URL=http://127.0.0.1:8080/api/lab/lifetime
echo "# curl $URL を8回"
printf '%-4s %-5s %-10s %-10s %-10s %-10s %-10s\n' 回 PID Application bind singleton scoped instance
for i in $(seq 8); do
    curl -fsS "$URL" | python3 -c '
import json, sys
d = json.load(sys.stdin)
s = d["services"]
ids = [d["application_uuid"]] + [s[k]["first"] for k in ("bind", "singleton", "scoped", "instance")]
print(sys.argv[1].ljust(5), str(d["process_id"]).ljust(5), *(x[:8].ljust(10) for x in ids))
' "$i"
done
