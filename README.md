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
- Endpoint `POST /api/wifi-sensing` wajib `Authorization: Bearer <token node>` (token disimpan sebagai hash sha256), dibatasi 300 request/menit per token.dalam pengujian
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

---

# Tambahan: Server target, Telegram, Insiden terkorelasi, Denah

## Pasang
1. Salin isi patch ini ke proyek (timpa file yang sama), lalu `php artisan migrate`
   (migrasi baru: `2026_12_02_000001_add_servers_incidents_map`).
2. Folder `public/uploads` harus bisa ditulis web server (untuk gambar denah).
3. Telegram (opsional): buat bot lewat @BotFather, ambil `chat_id`, lalu tambahkan ke `.env`:
   ```
   TELEGRAM_BOT_TOKEN=123456:ABC...
   TELEGRAM_CHAT_ID=123456789
   TELEGRAM_MIN_SEVERITY=WARNING   # INFO | WARNING | CRITICAL
   ```
   lalu `php artisan config:clear`. Tes lewat menu Nodes > "Kirim pesan tes".
4. Jalankan pengawas node (deteksi node offline/online) di terminal terpisah:
   `php artisan wids:watch --interval=3` (atau pakai `php artisan schedule`/supervisor bila di server).
5. Upload ulang firmware ESP32 (`kode untuk esp32/esp32_wids_1_.ino`) ke tiap node.

## Fitur
- **Servers** (menu baru): tambah server target per node (ping atau port TCP). ESP32 mengambil daftar target tiap 30 detik, mengecek tiap 5 detik di task terpisah, dan melaporkan hasilnya bersama data CSI. Dasbor menampilkan UP/DOWN, latensi, uptime 24 jam, riwayat. DOWN muncul setelah beberapa kegagalan berturut-turut (`WIDS_SERVER_FAIL_THRESHOLD`, default 2). Maks 8 target per node.
- **Telegram**: notifikasi untuk log WARNING/CRITICAL, server DOWN/pulih, node offline/online, dan insiden terkorelasi.
- **Incidents** (menu baru): kejadian kategori sama di ≥2 node dalam `WIDS_CORRELATION_WINDOW` detik (default 30) digabung jadi satu insiden. Home menampilkan insiden terbuka.
- **Denah** (menu baru): unggah gambar denah gedung, admin drag penanda tiap node. Warna: hijau normal, merah masalah, oranye gerakan, abu nonaktif.

## Uji tanpa ESP32
`untuk testing/test-fitur-baru.sh` (lihat komentar di dalam file): simulasi server DOWN/UP dan serangan di dua node untuk memicu insiden terkorelasi.

## Keamanan tambahan
- Hasil cek hanya diterima untuk server milik node pengirim token itu.
- Host server divalidasi (hanya IP/nama host, tanpa karakter pemisah) agar format ke ESP32 tidak bisa dirusak.
- Unggah denah hanya PNG/JPG/WebP (SVG ditolak), nama file tetap, bukan dari input.
- Pesan Telegram dikirim sebagai teks biasa (tanpa parse mode).

## Batasan jujur
Kode ini baru dicek sintaksnya (`php -l`), belum dijalankan di Laravel sungguhan, dan firmware belum dikompilasi. Kemungkinan perlu perbaikan kecil saat uji pertama.

# Catatan perbaikan (Blade / UI)

Setelah mengganti file, jalankan:  `php artisan view:clear`  lalu Ctrl+F5 di browser.

## Bug yang diperbaiki
- JS rusak karena rename "badge/btn/label" -> "ax-badge/ax-btn/ax-label" menjadi nama variabel
  (`const ax-badge = ...`). Memperbaiki: layout, monitoring, test-speed, vouchers, map, wifi-sensing.
- Layout: `<body>` flex-row membuat header jatuh ke samping sidebar. Sekarang kolom.
- Layout: endpoint notifikasi salah (`/api/alerts/poll` -> `/api/alerts/latest?after_id=`),
  `pushHistory` belum ada, panel `#alert-panel` hilang, hitungan unread ganda, toast banjir saat load.
- Kelas `.label` dipakai 66x tapi tidak didefinisikan -> ditambahkan.
- Tab grafik aktif tidak bergaya; garis `#C9C9CE` terlalu terang di tema gelap.
- home: `&ndash;` tampil mentah (di-escape) -> karakter `–`; tombol "Kelola perangkat" jadi link.
- Avatar acak pravatar.cc diganti inisial user. Typo `bg-[#141420]0`.
- Ditambahkan tombol Keluar (logout) dan link Profil (admin) di sidebar.

## Responsif perangkat
- < 1024px: sidebar jadi drawer (tombol menu, backdrop, Esc, tutup otomatis), header lengket.
- Tab/grid menyesuaikan: 2 kolom (HP) -> 3 (tablet) -> 6 (layar sangat lebar).
- Input 16px di HP (cegah zoom iOS), target sentuh min 40px, safe-area notch,
  tabel scroll horizontal, pin denah bisa digeser dengan sentuhan, login bisa di-scroll.
- Pencarian menu cepat (Ctrl+K) aktif lewat axen-ui.js.

## Pembaruan: HP & notifikasi
- Toast tidak lagi menutupi sidebar/menu (z-index di bawah drawer, disembunyikan saat drawer terbuka).
- Toast hanya untuk insiden KRITIS, maks 2, hilang 6 dtk, tap untuk menutup, 1x/menit per kategori.
  Peringatan biasa masuk lonceng + badge. Saklar "Popup kritis" ada di panel lonceng.
- Di HP toast ada di bawah layar; panel lonceng selebar layar (sebelumnya terpotong).
- routes/api.php: /api/alerts/latest tanpa after_id kini hanya mengembalikan titik awal
  (sebelumnya mengirim 20 insiden terlama terus-menerus sehingga riwayat lama muncul sebagai "baru").
- Tombol menu (#axMenuBtn) kini mandiri, tidak bergantung pada axen-ui.js.
