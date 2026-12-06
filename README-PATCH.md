# Patch perbaikan (WIDS ESP32)
Salin ke root proyek (timpa file yang sama), lalu: `php artisan config:clear` dan `php artisan test`.

1. `untuk testing/*.sh` — token tidak lagi di-hardcode; pakai `NODE_TOKEN=... API_URL=... ./test-dos.sh baseline`.
2. `routes/api.php` — jeda CSI_MOTION 30 dtk (atur `WIDS_CSI_COOLDOWN`).
3. `TelegramNotifier` — CSI_MOTION tidak dikirim ke Telegram.
4. `IncidentCorrelator` — hanya DEAUTH_FLOOD, EVIL_TWIN_AP, PROBE_FLOOD, BEACON_FLOOD yang dikorelasikan.
5. `Node::ONLINE_WINDOW` 3 -> 8 detik; `wids:watch` memakai konstanta yang sama.
6. `AnomalyDetector` — tidak mencatat ulang serangan yang baru dicatat aturan tetap.
7. `tests/Feature/WidsTest.php` — 11 tes (auth ingest, validasi MAC, peran, korelasi).
8. `config-jika-belum-ada/wids.php` — salin ke `config/wids.php` HANYA bila belum ada.

Belum dijalankan di Laravel sungguhan (arsip tanpa vendor). Alias middleware `node`/`admin` harus sudah ada di bootstrap/app.php.
Setelah ini: ganti token Node Lab (token lama sudah pernah ada di zip).
