#!/usr/bin/env bash
#
# test-router.sh — uji sisi Laravel mode router TANPA ESP32.
#
#   NODE_TOKEN=wids_xxx ./test-router.sh policy          # lihat kebijakan yang akan dimuat ESP32
#   NODE_TOKEN=wids_xxx ./test-router.sh join  AA:BB:CC:DD:EE:01   # simulasi klien terhubung
#   NODE_TOKEN=wids_xxx ./test-router.sh denied AA:BB:CC:DD:EE:99  # simulasi perangkat asing ditendang
#   NODE_TOKEN=wids_xxx ./test-router.sh authflood                 # simulasi banjir auth ke AP
#   NODE_TOKEN=wids_xxx ./test-router.sh clientflood AA:BB:CC:DD:EE:01
#
# API_BASE default http://127.0.0.1:8000/api

set -euo pipefail
: "${NODE_TOKEN:?Set NODE_TOKEN}"
API_BASE="${API_BASE:-http://127.0.0.1:8000/api}"

post() { curl -s -w "  -> HTTP %{http_code}\n" -X POST "$API_BASE/node/clients" \
  -H "Content-Type: application/json" -H "Authorization: Bearer $NODE_TOKEN" -d "$1"; }

case "${1:-}" in
  policy)
    curl -s -w "\n  -> HTTP %{http_code}\n" "$API_BASE/node/policy" -H "Authorization: Bearer $NODE_TOKEN" ;;
  join)
    post "{\"clients\":[{\"m\":\"${2:?MAC}\",\"r\":-52}],\"denied\":[],\"auth_pps\":0,\"flood\":[]}" ;;
  denied)
    for i in 1 2 3; do post "{\"clients\":[],\"denied\":[{\"m\":\"${2:?MAC}\",\"n\":2}],\"auth_pps\":0,\"flood\":[]}"; sleep 1; done ;;
  authflood)
    post '{"clients":[],"denied":[],"auth_pps":120,"auth_mac":"DE:AD:BE:EF:00:01","flood":[]}' ;;
  clientflood)
    post "{\"clients\":[],\"denied\":[],\"auth_pps\":0,\"flood\":[{\"m\":\"${2:?MAC}\",\"p\":1500}]}" ;;
  *) sed -n 2,14p "$0"; exit 1 ;;
esac
