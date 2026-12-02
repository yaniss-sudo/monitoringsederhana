#!/usr/bin/env bash
#
# test-fitur-baru.sh — uji monitoring server, korelasi insiden, dan Telegram TANPA ESP32 asli.
#
# 1) Server DOWN/UP (buat dulu server target di menu Servers, catat ID-nya di kolom #):
#      NODE_TOKEN=wids_xxx ./test-fitur-baru.sh server 1 down   # 3x gagal -> DOWN + notifikasi
#      NODE_TOKEN=wids_xxx ./test-fitur-baru.sh server 1 up     # pulih
# 2) Korelasi: serangan yang sama di dua node dalam 30 detik -> satu insiden gabungan
#      NODE_TOKEN_A=wids_aaa NODE_TOKEN_B=wids_bbb ./test-fitur-baru.sh korelasi
#
# Server tujuan (default sama dengan test-dos.sh): ubah API_URL bila perlu.

set -euo pipefail
API_URL="${API_URL:-http://10.20.136.146:8000/api/wifi-sensing}"

post() { # token json
  curl -s -o /dev/null -w "%{http_code} " -X POST "$API_URL" \
    -H "Content-Type: application/json" -H "Authorization: Bearer $1" -d "$2"
}

base='"wave":1.1,"threshold":3.87,"detected":false,"pps":120,"gateway_rtt":4.0,"packet_loss":0.0,"upload_kbps":500.0,"beacon_pps":10,"probe_pps":2,"rogue_ap_count":0,"rogue_bssid":"","attacker_mac":""'

case "${1:-}" in
  server)
    : "${NODE_TOKEN:?Set NODE_TOKEN}"; ID="${2:?ID server}"; STATE="${3:?up|down}"
    OK=$([ "$STATE" = "up" ] && echo true || echo false)
    for i in 1 2 3; do
      post "$NODE_TOKEN" "{${base},\"deauth_pps\":0,\"checks\":[{\"id\":${ID},\"ok\":${OK},\"ms\":12}]}"
      sleep 1
    done; echo ;;
  korelasi)
    : "${NODE_TOKEN_A:?Set NODE_TOKEN_A}"; : "${NODE_TOKEN_B:?Set NODE_TOKEN_B}"
    for t in "$NODE_TOKEN_A" "$NODE_TOKEN_B"; do
      for i in 1 2 3; do
        post "$t" "{${base},\"deauth_pps\":90,\"attacker_mac\":\"AA:BB:CC:DD:EE:01\"}"
        sleep 1
      done
    done; echo
    echo "Cek menu Incidents / kartu merah di Home / pesan Telegram." ;;
  *) echo "Pemakaian: $0 server <id> up|down  |  $0 korelasi"; exit 1 ;;
esac
