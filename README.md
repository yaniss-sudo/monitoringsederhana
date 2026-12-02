# Patch: multi-node + keamanan (ESP32 WIDS)

Isi patch ini menimpa/menambah file di project Laravel-mu. Tidak ada paket baru.

## 1. Terapkan
1. Backup project dan `database/database.sqlite`.
2. Salin isi folder patch ke root project (timpa file yang sama).
3. Jalankan:
   ```
   php artisan migrate
   php artisan wids:user-create admin@contoh.com --name="Admin" --role=admin
   php artisan wids:node-create "Node Lab" --location="Lab Jaringan" --adopt-legacy
   php artisan wids:node-create "Node Ruang Server" --location="Ruang Server"
   ```
   - `--adopt-legacy` memindahkan data lama (500 sampel, log, konfigurasi) ke node pertama.
   - Token tiap node muncul SEKALI di terminal. Salin ke firmware.
4. Di tiap ESP32: isi `WIFI_SSID`, `WIFI_PASS`, `LARAVEL_API_URL`, dan `NODE_TOKEN` (token node itu), lalu upload.
5. Jalankan server, buka dasbor, login, pilih node di sidebar.

## 2. Yang berubah
**Multi-node**
- Tabel `nodes` + kolom `node_id` di `wifi_waves`, `security_logs`, `configurations`.
- Satu ESP32 = satu node, token sendiri. Home menampilkan kartu semua node; halaman lain mengikuti node yang dipilih di sidebar.
- Cooldown alert, baseline detektor anomali, batas 500 sampel, dan profil konfigurasi sekarang per node.
- Log/hapus/purge hanya berlaku untuk node yang dipilih.

**Keamanan**
- Endpoint `POST /api/wifi-sensing` wajib `Authorization: Bearer <token node>` (token disimpan sebagai hash sha256), dibatasi 300 request/menit per token.
- Dasbor dan API baca wajib login. Dua peran: `admin` (semua) dan `viewer` (hanya lihat). Ubah/hapus konfigurasi, target, log, dan node hanya admin.
- Login dibatasi 5 percobaan/menit per IP+email.
- Validasi ketat input ESP32 (angka berbatas, MAC harus format valid). Ini menutup celah XSS lewat `attacker_mac`/`rogue_bssid` yang sebelumnya bisa diisi siapa saja lewat POST tanpa login dan tampil lewat `innerHTML` di panel notifikasi.
- Panel notifikasi memakai `textContent`, bukan `innerHTML`.

## 3. Uji cepat
- Tanpa token: `curl -i -X POST http://IP:8000/api/wifi-sensing -H 'Content-Type: application/json' -d '{}'` harus 401.
- Dengan token node: `NODE_TOKEN=wids_xxx ./test-dos.sh baseline` lalu `... attack`; cek log muncul di node yang benar.
- Buka `/logs` tanpa login harus dialihkan ke `/login`.
- Login sebagai viewer, coba hapus log: harus 403.
- Matikan satu ESP32: kartu node-nya jadi Offline dalam beberapa detik, node lain tetap Online.

## 4. Catatan
- Disarankan `APP_DEBUG=false` dan `APP_ENV=production` di `.env` saat demo/penggunaan nyata.
- Kirim data masih lewat HTTP biasa. Untuk HTTPS, pasang Nginx/Caddy di depan Laravel (lihat saran di PPT).
- `php artisan serve` bersifat single-thread; untuk banyak node sebaiknya Nginx + PHP-FPM.
