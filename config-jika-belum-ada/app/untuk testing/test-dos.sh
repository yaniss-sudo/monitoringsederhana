#!/usr/bin/env bash
#
# test-dos.sh — simulasi traffic normal + deauth flood ke endpoint WIDS Laravel.
# Tujuan: menguji AnomalyDetector & threshold DEAUTH_FLOOD tanpa harus
# menjalankan serangan WiFi sungguhan dulu.
#
# Pemakaian:
#   chmod +x test-dos.sh
#   ./test-dos.sh baseline        # kirim 70 sampel "normal" (isi data historis)
#   ./test-dos.sh attack          # kirim 10 sampel deauth_pps tinggi
#   ./test-dos.sh attack 80 20    # custom: deauth_pps=80, jumlah=20
#
# Ganti URL di bawah sesuai server_ip kamu.

set -euo pipefail

# Isi lewat environment, jangan ditulis di file ini:
#   API_URL=http://IP:8000/api/wifi-sensing NODE_TOKEN=wids_xxx ./test-dos.sh baseline
API_URL="${API_URL:-http://127.0.0.1:8000/api/wifi-sensing}"
: "${NODE_TOKEN:?Set NODE_TOKEN (token node dari menu Nodes)}"
MODE="${1:-}"

send() {
  local deauth="$1" probe="$2" rogue="$3" mac="$4"
  curl -s -o /dev/null -w "%{http_code}\n" -X POST "$API_URL" \
    -H "Content-Type: application/json" \
    -H "Authorization: Bearer ${NODE_TOKEN}" \
    -d "{
      \"wave\": 1.1,
      \"threshold\": 3.87,
      \"detected\": false,
      \"pps\": 100,
      \"gateway_rtt\": 8.0,
      \"packet_loss\": 0.5,
      \"upload_kbps\": 500,
      \"deauth_pps\": ${deauth},
      \"beacon_pps\": 2,
      \"probe_pps\": ${probe},
      \"rogue_ap_count\": ${rogue},
      \"rogue_bssid\": \"NONE\",
      \"attacker_mac\": \"${mac}\"
    }"
}

case "$MODE" in
  baseline)
    COUNT="${2:-70}"
    echo "Mengirim $COUNT sampel baseline (normal) ke $API_URL ..."
    for i in $(seq 1 "$COUNT"); do
      send 1 2 0 "NONE"
      printf "."
    done
    echo
    echo "Baseline terkirim. Tunggu beberapa detik sebelum lanjut ke mode 'attack'."
    ;;

  attack)
    RATE="${2:-60}"
    COUNT="${3:-10}"
    echo "Mensimulasikan deauth flood: deauth_pps=$RATE x $COUNT kali ke $API_URL ..."
    for i in $(seq 1 "$COUNT"); do
      send "$RATE" 2 0 "DE:AD:BE:EF:00:01"
      printf "."
      sleep 0.5
    done
    echo
    echo "Simulasi selesai. Cek halaman Monitoring / Logs / Checking attack di Laravel."
    ;;

  *)
    echo "Pemakaian: $0 baseline [jumlah]"
    echo "           $0 attack [deauth_pps] [jumlah]"
    exit 1
    ;;
esac
