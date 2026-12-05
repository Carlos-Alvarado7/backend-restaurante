#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "$0")" && pwd)"

pkill -f 'php -S 127.0.0.1:800' 2>/dev/null || true
sleep 1

nohup php -S 127.0.0.1:8001 -t "$ROOT/ms-auth/public" >/tmp/ms-auth.log 2>&1 &
nohup php -S 127.0.0.1:8002 -t "$ROOT/ms-reservas/public" >/tmp/ms-reservas.log 2>&1 &
nohup php -S 127.0.0.1:8003 -t "$ROOT/ms-productos/public" >/tmp/ms-productos.log 2>&1 &
nohup php -S 127.0.0.1:8004 -t "$ROOT/ms-pedidos/public" >/tmp/ms-pedidos.log 2>&1 &
disown || true

sleep 1
echo "Backends iniciados:"
ss -ltn | grep -E '8001|8002|8003|8004' || true
for p in 8001 8002 8003 8004; do
  echo -n "health :$p -> "
  curl -s "http://127.0.0.1:$p/health" || echo "FAIL"
  echo
done
echo
echo "Deja esta terminal abierta o usa este script cada vez que reinicies el PC."
