# AXEN — ESP32 WIDS & Router Captive Portal

Sistem pemantau keamanan Wi-Fi (*Wireless Intrusion Detection System*), manajemen router, dan *captive portal* voucher berbasis **ESP32** dan **Laravel** (dasbor administrator + API).  
Setiap ESP32 bertindak sebagai **node** yang mengirim data telemetri ke server Laravel. Server menganalisis trafik, mendeteksi serangan/anomali, mengirim notifikasi Telegram, mengatur kebijakan akses router berbasis penguncian node, serta menjadi pusat kendali tata kelola **WIDS Shop** (akun Admin Pengelola toko, penerbitan voucher per node, dan buku besar seluruh nota transaksi) yang terintegrasi dengan **Payment Gateway Simulator (OCR)**.

> **Prasyarat Ekosistem Terkait:** Sebelum menjalankan sistem secara penuh, pastikan dua proyek pendukung berikut juga telah diinstal dan dikonfigurasi:
> 1. **Payment Gateway Simulator (OCR):** https://github.com/yaniss-sudo/PaymentsMonitoringSederhana
> 2. **WIDS Shop (Etalase & Panel Mitra Kasir):** https://github.com/yaniss-sudo/monitoringsederhanaLink

## Daftar isi

1. [Fitur](#1-fitur)
2. [Arsitektur](#2-arsitektur)
3. [Kebutuhan](#3-kebutuhan)
4. [Struktur proyek](#4-struktur-proyek)
5. [Instalasi](#5-instalasi)
6. [Konfigurasi `.env`](#6-konfigurasi-env)
7. [Akun dummy bawaan (`db:seed`) & membuat node](#7-akun-dummy-bawaan-dbseed--membuat-node)
8. [Memasang firmware ESP32](#8-memasang-firmware-esp32)
9. [Menjalankan aplikasi](#9-menjalankan-aplikasi)
10. [Referensi command Artisan](#10-referensi-command-artisan)
11. [Cara kerja deteksi](#11-cara-kerja-deteksi)
12. [Mode router, kebijakan akses, dan voucher terkunci node](#12-mode-router-kebijakan-akses-dan-voucher-terkunci-node)
13. [Tata kelola WIDS Shop, stok mitra & Payment Gateway (OCR)](#13-tata-kelola-wids-shop-stok-mitra--payment-gateway-ocr)
14. [Telegram, server target, insiden, dan denah](#14-telegram-server-target-insiden-dan-denah)
15. [Peran pengguna](#15-peran-pengguna)
16. [Referensi API](#16-referensi-api)
17. [Pengujian](#17-pengujian)
18. [Troubleshooting](#18-troubleshooting)
19. [Keamanan dan produksi](#19-keamanan-dan-produksi)
20. [Batasan](#20-batasan)

---

## 1. Fitur

- **Multi-node**: satu ESP32 = satu node dengan token sendiri. Data, log, konfigurasi, voucher, dan baseline anomali dipisah per node.
- **Deteksi serangan Wi-Fi**: deauth/disassoc flood, evil twin / rogue AP, probe flood, beacon flood, auth flood, client flood, perangkat asing.
- **Detektor anomali adaptif** (median + MAD / z-score) yang belajar dari kondisi normal tiap node.
- **Sensing CSI**: mendeteksi gerakan dari perubahan *Channel State Information*.
- **Monitoring kualitas link**: RTT gateway, packet loss, kecepatan unggah, uji kecepatan.
- **Monitoring server target**: cek ping/TCP dari sisi node, status UP/DOWN, latensi, uptime 24 jam.
- **Insiden terkorelasi**: serangan sama di >= 2 node dalam jendela waktu tertentu digabung menjadi satu insiden.
- **Notifikasi Telegram** untuk log penting, server DOWN/pulih, node offline/online, dan insiden.
- **Mode router + Walled Garden + Captive Portal**: ESP32 bertindak sebagai router (STA + SoftAP + NAT) dengan intersepsi DNS, pemblokiran Private DNS (DoT) sebelum login, login voucher `/hotspot/login`, portal cadangan lokal di ESP32 (`/portal-fallback`), kebijakan `open` / `blocklist` / `allowlist`, dan batas jumlah klien.
- **Penguncian Voucher per Node (*Node-Scoped Vouchers*)**: voucher yang diterbitkan melalui WIDS Shop otomatis terikat pada `node_id` lokasi pembelian dan ditolak jika digunakan pada node Wi-Fi lain.
- **Tata Kelola Pusat WIDS Shop (3-Tier B2B2C)**:
  - **Admin Master WIDS (`:8000`)**: membuat dan mengelola akun **Admin Pengelola WIDS Shop** (`shop_admins`), serta memantau **Buku Besar Semua Nota** (`shop_invoices`) baik transaksi grosir maupun ritel.
  - **Sinkronisasi Node & SSO Admin Pengelola**: API untuk mengambil daftar node aktif (`GET /api/shop/nodes`), memverifikasi kredensial Admin Pengelola toko (`POST /api/shop/admins/login`), dan mencatat seluruh salinan nota (`POST /api/shop/invoices`).
- **Denah gedung**: unggah gambar denah, tempatkan penanda node, warna berubah sesuai status.
- **Dasbor gelap responsif** (HP, tablet, desktop), pencarian menu `Ctrl+K`, lonceng notifikasi, dan manajemen profil admin.
- **Dua peran internal WIDS**: `admin` (Admin Master) dan `viewer`.

## 2. Arsitektur

```text
  Klien Wi-Fi ──► [ ESP32 Node ]  ──(HTTP, Bearer token node)──►  [ OVERSEE / WIDS :8000 ] (Admin Master)
- Sniffer 802.11                                 • API ingest, WIDS & AnomalyDetector
- CSI motion sensing                             • Router Policy & Captive Portal Login
- Ping/TCP target check                          • Penerbitan Voucher Terkunci Node
- Router + NAT + Walled Garden                   • Manajemen Akun Admin Pengelola Toko
- Fallback portal (:80)                          • Buku Besar Semua Nota (Grosir & Ritel)
                         ▲                                                 ▲
                         └──── kebijakan akses & daftar target ◄───────────┤
                                                                           │ (Bearer WIDS_SHOP_API_KEY)
  Pelanggan & Mitra Kasir ──────────────────────────────────────►  [ WIDS Shop :8080 ] (Pengelola & Mitra)
- Pelanggan: cek stok node & pesan paket                        │ • Verifikasi KYC Kasir (1 Kasir = 1 Node)
- Mitra Kasir: request kuota stok & jual voucher                │ • Manajemen Kuota Stok & Buku Kas Mitra
- Admin Pengelola: setujui kasir & alokasi stok                 │ (127.0.0.1 / Private API)
                                                                           ▼
                                                                   [ Payment Gateway :8090 ] (Privat)
- Tesseract OCR bukti transfer
- Validasi nominal & anti-duplikat SHA-256
- Webhook HMAC-SHA256 -> :8080
```

Alur singkat:

1. ESP32 mengirim sampel (CSI, WIDS, kualitas link, hasil cek server) ke `POST /api/wifi-sensing` sekitar 2 kali per detik.
2. Laravel memvalidasi, menyimpan, menjalankan aturan tetap dan `AnomalyDetector`, lalu membuat `SecurityLog`.
3. `IncidentCorrelator` menggabungkan log sejenis dari beberapa node menjadi satu insiden.
4. Pada mode router, ESP32 mengambil kebijakan akses dari `GET /api/node/policy` setiap 2 detik dan melaporkan klien lewat `POST /api/node/clients`.
5. **Tata Kelola Toko & Mitra**:
   - **Admin Master WIDS (`:8000`)** membuat akun **Admin Pengelola WIDS Shop** di menu *wids-shop → Admin Pengelola*.
   - **Mitra Kasir** mendaftar di **WIDS Shop (`:8080`)** (melampirkan KTP & foto diri), diverifikasi oleh Admin Pengelola, dan ditetapkan pada **1 Node** khusus.
   - **Mitra Kasir** mengajukan kuota stok voucher + bukti bayar ke Admin Pengelola; setelah disetujui, kuota stok bertambah dan salinan **Nota Grosir** otomatis terkirim ke `POST /api/shop/invoices` di **WIDS Master (`:8000`)**.
6. **Pembelian Pelanggan**:
   - Pelanggan memilih paket & lokasi Node di **WIDS Shop (`:8080`)** (sistem memeriksa ketersediaan stok kuota pada Node tersebut).
   - Setelah pembayaran lunas (via Payment Gateway OCR `:8090`, konfirmasi transfer, atau tunai *walk-in*), toko memotong 1 stok kuota mitra kasir node terkait, memanggil `POST /api/shop/vouchers` dengan `node_code` ke **WIDS (`:8000`)** untuk menerbitkan voucher terkunci node, dan mengirim **Nota Ritel** ke buku besar WIDS Master.

## 3. Kebutuhan

**Server**

| Komponen | Versi |
|---|---|
| PHP | ^8.3 (ekstensi umum Laravel + `pdo_sqlite`) |
| Composer | 2.x |
| Laravel | ^13 (terpasang lewat Composer) |
| Node.js + npm | untuk build aset (Vite + Tailwind 4) |
| Database | SQLite (bawaan) |

**Perangkat keras dan firmware**

- Board ESP32 (satu per node).
- Arduino IDE atau PlatformIO dengan paket board **ESP32 (Arduino-ESP32)**. Gunakan versi core yang sama dengan yang dipakai saat firmware ini dikembangkan.
- Laptop/server Laravel dan ESP32 berada di jaringan yang bisa saling menjangkau (atau melalui Cloudflare Tunnel untuk domain publik).

## 4. Struktur proyek

```text
app/
  Console/Commands/     wids:user-create, wids:node-create, wids:watch
  Http/Controllers/     Dashboard, Voucher, ShopApi, ShopGovernance, Device, Server, Incident, Map, Profile, dst.
  Http/Middleware/      AuthenticateNode (token ESP32), AuthenticateShop (API key toko), EnsureAdmin
  Models/               Node, WifiWave, SecurityLog, Device, Voucher, ShopAdmin, ShopInvoice, Server, Incident, ...
  Services/             AnomalyDetector, IncidentCorrelator, ServerMonitor, TelegramNotifier
config/
  wids.php              Ambang batas dan opsi WIDS (bisa diubah lewat .env)
  wids_shop.php         Konfigurasi API key & integrasi WIDS Shop
database/
  migrations/           Skema database (termasuk node_id/external_ref pada vouchers, shop_admins, shop_invoices)
  seeders/              DatabaseSeeder (akun dummy Admin Master, Viewer, Pengelola Toko, dan 2 Node contoh)
resources/views/
  pages/                Dasbor OVERSEE, vouchers, nodes, shop-admins, shop-invoices, dst.
  portal/               Captive portal login (/hotspot/login) & halaman sukses
routes/
  web.php               Dasbor admin master dan portal login hotspot
  api.php               API ingest node + API baca dasbor
  router_api.php        API mode router (kebijakan, klien, verifikasi voucher)
  shop_api.php          API node, SSO pengelola, penerbitan voucher & pencatatan nota untuk WIDS Shop
kode untuk esp32/       Firmware ESP32 (.ino)
untuk testing/          Skrip simulasi tanpa ESP32 (curl)
tests/                  Pengujian PHPUnit (Feature & Unit)
```

> Catatan: pastikan hanya ada **satu** salinan folder `app/`, `config/`, dan `tests/` di root proyek.  
> Jika terdapat salinan folder proyek di dalam `database/`, hapus folder salinan tersebut dan sisakan hanya `factories/`, `migrations/`, `seeders/`, serta `database.sqlite`.

## 5. Instalasi

```bash
# 1. Ambil proyek, masuk ke root Laravel
cd monitoringsederhana

# 2. Pasang dependensi PHP
composer install

# 3. Siapkan .env (lihat bagian 6 bila .env.example tidak ada)
cp .env.example .env
php artisan key:generate

# 4. Siapkan database SQLite, jalankan migrasi & seeder akun dummy
touch database/database.sqlite
php artisan migrate --seed

# 5. Pasang dan build aset
npm install
npm run build

# 6. Folder yang harus bisa ditulis web server
chmod -R ug+rw storage bootstrap/cache database
mkdir -p public/uploads && chmod -R ug+rw public/uploads
```

Jika `composer.json` memiliki skrip `setup`, langkah 2–5 dapat diringkas menjadi `composer run setup` (lalu jalankan `php artisan db:seed` bila belum terisi).

**Memperbarui dari versi lama (patch)**

1. Cadangkan proyek dan `database/database.sqlite`.
2. Salin file baru ke root (timpa file yang sama).
3. Jalankan:
   ```bash
   php artisan migrate
   php artisan view:clear
   php artisan config:clear
   ```
4. Muat ulang browser dengan `Ctrl+F5`.

## 6. Konfigurasi `.env`

Jika tidak ada `.env.example`, buat `.env` minimal seperti berikut:

```env
APP_NAME="OVERSEE"
APP_ENV=local            # gunakan production saat demo/penggunaan nyata
APP_DEBUG=true           # gunakan false saat demo/penggunaan nyata
APP_URL=http://localhost:8000
APP_KEY=                 # diisi oleh: php artisan key:generate

DB_CONNECTION=sqlite
# DB_DATABASE=/path/absolut/ke/database/database.sqlite   (opsional)

# --- Telegram (opsional) ---
TELEGRAM_BOT_TOKEN=
TELEGRAM_CHAT_ID=
TELEGRAM_MIN_SEVERITY=WARNING      # INFO | WARNING | CRITICAL

# --- Integrasi WIDS Shop (wajib sama dengan .env WIDS Shop) ---
WIDS_SHOP_API_KEY=                 # buat dengan: php -r "echo bin2hex(random_bytes(24)) . PHP_EOL;"

# --- Ambang WIDS (opsional, nilai di bawah adalah bawaan) ---
WIDS_CORRELATION_WINDOW=30         # detik, jendela penggabungan insiden
WIDS_NODE_OFFLINE_AFTER=15         # detik, node dianggap offline
WIDS_SERVER_FAIL_THRESHOLD=2       # gagal berturut-turut sebelum server DOWN
WIDS_SERVER_STALE_AFTER=60         # detik, hasil cek server dianggap basi
WIDS_AUTH_FLOOD_LIMIT=20           # frame auth/asosiasi per detik ke AP
WIDS_CLIENT_FLOOD_PPS=600          # paket per detik per klien yang dianggap membanjiri
WIDS_AUTO_BLOCK_FLOOD=false        # blokir otomatis klien pembanjir (hati-hati salah deteksi)
```

Setelah mengubah `.env`, jalankan `php artisan config:clear`.

## 7. Akun dummy bawaan (`db:seed`) & membuat node

### Akun & Node Dummy (Otomatis setelah `php artisan migrate --seed`)

Agar proyek langsung siap diuji setelah di-*clone*, `DatabaseSeeder` menyediakan kredensial dan data awal berikut:

| Peran | Aplikasi Tujuan | Email | Kata Sandi |
|---|---|---|---|
| **Admin Master WIDS** (`admin`) | OVERSEE (`http://localhost:8000/login`) | `admin@oversee.local` | `password123` |
| **Viewer WIDS** (`viewer`) | OVERSEE (`http://localhost:8000/login`) | `viewer@oversee.local` | `password123` |
| **Admin Pengelola WIDS Shop** | WIDS Shop (`http://localhost:8080/admin/login`) | `pengelola@shop.local` | `password123` |

Selain akun di atas, seeder juga membuat 2 node contoh (**Node Lab Jaringan** dan **Node Kantin Utama**) agar langsung muncul pada etalase dan penugasan mitra kasir di **WIDS Shop (`:8080`)**.

> **Peringatan Keamanan:** Segera ubah kata sandi seluruh akun dummy di atas (atau hapus akun dummy dan buat akun baru) sebelum menjalankan sistem di jaringan publik/produksi.

### Membuat Akun Tambahan Secara Manual

```bash
php artisan wids:user-create admin@contoh.com --name="Admin Master" --role=admin
php artisan wids:user-create tamu@contoh.com  --name="Tamu"         --role=viewer
```

Akun **Admin Pengelola WIDS Shop** tambahan juga dapat dibuat langsung melalui dasbor web WIDS (`http://<IP-server>:8000/shop-admins`) pada menu **wids-shop → Admin Pengelola**.

### Membuat Node ESP32 (Dengan Token Perangkat Keras)

```bash
# Node pertama sambil memindahkan data lama (data tanpa node) ke node ini
php artisan wids:node-create "Node Lab" --location="Lab Jaringan" --adopt-legacy

# Node berikutnya
php artisan wids:node-create "Node Ruang Server" --location="Ruang Server"
```

> **Token node hanya tampil sekali** di terminal. Salin dan simpan untuk dimasukkan ke firmware ESP32. Di database hanya tersimpan hash SHA-256-nya.  
> Jika token hilang atau bocor, buat token baru (rotasi) atau buat node baru dan nonaktifkan node lama dari menu **Nodes**.

Node juga bisa dikelola dari dasbor (menu **Nodes**, khusus admin).

## 8. Memasang firmware ESP32

Firmware ada di `kode untuk esp32/esp32_router_wids.ino`.

1. Buka file di Arduino IDE / PlatformIO.
2. Ubah bagian `KONFIGURASI` di bagian atas file:

   | Variabel | Isi |
   |---|---|
   | `UPLINK_SSID`, `UPLINK_PASS` | Wi-Fi sumber internet (mis. hotspot HP) |
   | `AP_SSID`, `AP_PASS` | Wi-Fi yang dipancarkan ESP32 (`ESP-Router`; kosongkan sandi agar captive portal muncul otomatis) |
   | `AP_HW_MAX_CLIENTS` | Batas klien perangkat keras (bawaan `8`) |
   | `LARAVEL_IP` | IP laptop/server OVERSEE & WIDS Shop |
   | `LARAVEL_PORT` | Port OVERSEE (bawaan `8000`) |
   | `SHOP_PORT` | Port WIDS Shop pada Walled Garden (bawaan `8080`, agar pembeli bisa membuka toko & mengunggah bukti sebelum punya voucher) |
   | `API_BASE` | `http://<IP-server>:8000/api` |
   | `PORTAL_LOGIN_URL` | `http://<IP-server>:8000/hotspot/login` |
   | `NODE_TOKEN` | Token yang dihasilkan `wids:node-create` |
   | `DENY_ALL_WITHOUT_POLICY` | `true` bila klien harus ditolak saat kebijakan belum termuat |

3. Pilih board ESP32 yang sesuai, lalu **Upload**.
4. Buka Serial Monitor. Jika muncul pesan `Token ditolak (401)`, periksa `NODE_TOKEN` dan status node di dasbor.

> **Jangan commit token dan sandi Wi-Fi ke repositori.** Simpan nilai rahasia di file terpisah (mis. `secrets.h`) yang masuk `.gitignore`.

## 9. Menjalankan aplikasi

Gunakan beberapa terminal:

```bash
# Terminal 1 — server OVERSEE / WIDS Master (gunakan 0.0.0.0 agar ESP32, WIDS Shop, dan klien bisa menjangkau)
php artisan serve --host=0.0.0.0 --port=8000

# Terminal 2 — pengawas node offline/online dan notifikasinya
php artisan wids:watch --interval=3
```

Buka `http://<IP-server>:8000`, login sebagai admin, lalu pilih node di sidebar.

Untuk lebih dari satu atau dua node, gunakan **Nginx + PHP-FPM** karena `php artisan serve` bersifat single-thread.  
`wids:watch` sebaiknya dijalankan lewat **Supervisor** atau **systemd** agar hidup terus.

Contoh Supervisor:

```ini
[program:wids-watch]
command=php /var/www/oversee/artisan wids:watch --interval=3
autostart=true
autorestart=true
user=www-data
```

## 10. Referensi command Artisan

| Command | Fungsi |
|---|---|
| `php artisan migrate --seed` | Menjalankan migrasi database sekaligus mengisi akun dummy dan node contoh. |
| `php artisan db:seed` | Mengisi akun dummy (`admin@oversee.local`, `viewer@oversee.local`, `pengelola@shop.local`) dan node contoh secara idempoten. |
| `php artisan wids:user-create {email} [--name=] [--role=admin\|viewer]` | Membuat akun dasbor WIDS. Kata sandi diminta interaktif. |
| `php artisan wids:node-create {name} [--location=] [--adopt-legacy]` | Membuat node dan menampilkan token sekali. `--adopt-legacy` memindahkan data lama tanpa node ke node ini. |
| `php artisan wids:watch [--interval=3] [--once]` | Mengawasi node. Mencatat insiden dan mengirim Telegram saat node offline atau kembali online. `--once` menjalankan satu putaran lalu berhenti. |
| `php artisan test` | Menjalankan seluruh pengujian. |
| `php artisan view:clear` | Menghapus cache view Blade (wajib setelah mengganti file tampilan). |
| `php artisan config:clear` | Menghapus cache konfigurasi (wajib setelah mengubah `.env`). |
| `php artisan route:list` | Melihat seluruh rute. |

## 11. Cara kerja deteksi

### Kategori log

| Kategori | Arti |
|---|---|
| `DEAUTH_FLOOD` | Banjir frame deauth/disassoc |
| `EVIL_TWIN_AP` | AP palsu yang meniru SSID target |
| `PROBE_FLOOD` | Banjir probe request |
| `BEACON_FLOOD` | Banjir beacon |
| `AUTH_FLOOD` | Banjir autentikasi/asosiasi ke AP router |
| `CLIENT_FLOOD` | Satu klien membanjiri trafik |
| `UNKNOWN_DEVICE` | Perangkat belum dikenal mencoba terhubung |
| `BLOCKED_ATTEMPT` | Perangkat terblokir mencoba terhubung |
| `SCANNER` | Aktivitas pemindaian |
| `CSI_MOTION` | Gerakan terdeteksi dari CSI |
| `LINK_DEGRADATION` | Kualitas link menurun |
| `AI_ANOMALY` | Penyimpangan statistik dari baseline |
| `SERVER_DOWN` / `SERVER_RECOVERED` | Status server target |
| `NODE_OFFLINE` / `NODE_ONLINE` | Status node |
| `SPEED_TEST` | Hasil uji kecepatan |

Tingkat keparahan: `INFO`, `WARNING`, `CRITICAL`. Status log: `OPEN` atau `RESOLVED`.

### Detektor anomali (`AnomalyDetector`)

- Memakai **median** dan **MAD** (lebih tahan terhadap data pencilan daripada rata-rata).
- Fitur yang dipantau: laju paket CSI, RTT gateway, packet loss, deauth/s, beacon/s, probe/s, jumlah rogue AP.
- Baseline: hingga 300 sampel normal per node, minimal 60 sampel sebelum mulai aktif. Sampel yang sudah dianggap anomali tidak dipakai sebagai baseline.
- Alarm bila **z-score >= 4** pada minimal **3 dari 5** sampel terbaru.
- Cooldown 15 detik per node dan fitur agar log tidak membanjir.
- Tidak mencatat ulang bila aturan tetap sudah mencatat serangan sejenis dalam 30 detik terakhir.
- Fitur deauth dan rogue AP selalu berstatus `CRITICAL`.

Sampel baru bisa dikumpulkan lebih cepat dengan skrip `test-dos.sh baseline` (lihat [Pengujian](#17-pengujian)).

### Korelasi insiden (`IncidentCorrelator`)

Log kategori `DEAUTH_FLOOD`, `EVIL_TWIN_AP`, `PROBE_FLOOD`, atau `BEACON_FLOOD` yang muncul di **>= 2 node** dalam `WIDS_CORRELATION_WINDOW` detik (bawaan 30) digabung menjadi satu insiden. Sumber yang tidak dikenal (`UNKNOWN`, `SCANNER`, `NONE`) tidak digabung. Gerakan CSI di beberapa node **bukan** insiden.

### Profil konfigurasi per node

Menu **Configuration** menyimpan profil per node: SSID/BSSID target, kanal, ambang CSI (bawaan `3.87`), batas DoS (bawaan `15`), dan interval sampling (bawaan `20`). Hanya satu profil aktif per node.

## 12. Mode router, kebijakan akses, dan voucher terkunci node

Pada mode router, ESP32 memancarkan AP sendiri (`192.168.50.1`), melakukan NAT, memblokir DNS eksternal/DoT untuk klien yang belum terotorisasi (*Walled Garden*), dan mengarahkan klien ke captive portal OVERSEE.

### Kebijakan akses

| Mode | Perilaku |
|---|---|
| `open` | Semua klien boleh, sampai batas `max_clients`. |
| `blocklist` | Semua boleh kecuali MAC yang diblokir. |
| `allowlist` | Hanya MAC berstatus `allowed` yang boleh (mode wajib untuk sistem voucher). |

Status perangkat: `pending`, `allowed`, `blocked`. Status `blocked` selalu menang atas `allowed`.  
Mode dan batas klien diatur per node dari menu **Devices**.

Format kebijakan yang diambil ESP32 dari `GET /api/node/policy` (teks biasa):

```text
M|<mode>|<max_klien>
A|AA:BB:CC:DD:EE:FF      # diizinkan
B|AA:BB:CC:DD:EE:FF      # diblokir
```

### Voucher Terkunci Node & Portal Login

1. Admin Master dapat membuat voucher secara manual di menu **Vouchers** (opsional terikat pada `node_id` tertentu), atau diterbitkan otomatis melalui **WIDS Shop** yang selalu menyertakan `node_code`.
2. Klien terhubung ke AP ESP32 dan dialihkan ke `/hotspot/login?mac=XX:XX:XX:XX:XX:XX` (atau dapat memakai `/portal-fallback` di `http://192.168.50.1` bila *AP Isolation* hotspot HP aktif).
3. **Validasi Penguncian Node (`node_id`)**: baik melalui API fallback `POST /api/portal/verify` maupun form web `POST /hotspot/login`, sistem memeriksa kecocokan antara `node_id` pemilik voucher dengan node tempat perangkat klien terhubung. Voucher milik Node A tidak dapat digunakan pada Node B.
4. Pada pemakaian pertama yang sah, voucher **dikunci ke satu MAC** dan masa aktif mulai berjalan. Perangkat lain yang mencoba memakai kode voucher yang sama akan ditolak.
5. Setelah masa aktif habis, `GET /api/node/policy` otomatis mengubah status voucher menjadi `expired` dan mengembalikan perangkat dari `allowed` ke `pending` khusus pada node terkait.

Status voucher: `unused`, `active`, `expired`. Admin dapat mencabut (*revoke*), menghapus, atau membersihkan voucher kedaluwarsa di menu **Vouchers**.

## 13. Tata kelola WIDS Shop, stok mitra & Payment Gateway (OCR)

**OVERSEE (`:8000`)** bertindak sebagai pusat otoritas jaringan, generator kode voucher, dan pengawas tata kelola (**Admin Master**), sedangkan operasional niaga dijalankan oleh **WIDS Shop (`:8080`)** dan **Payment Gateway Simulator (`127.0.0.1:8090`)**:

1. **Topologi Layanan:**
   - **OVERSEE (`:8000`)** & **WIDS Shop (`:8080`)**: diekspos ke klien/mitra (lokal maupun via Cloudflare Tunnel).
   - **Payment Gateway (`127.0.0.1:8090`)**: berjalan privat di `localhost` server dan hanya dihubungi oleh backend WIDS Shop.
2. **Sinkronisasi API Key:**
   Buat API key acak 48 karakter heksadesimal:
   ```bash
   php -r "echo bin2hex(random_bytes(24)) . PHP_EOL;"
   ```
   Pasang key yang sama persis di `.env` **OVERSEE** dan `.env` **WIDS Shop**:
   ```env
   WIDS_SHOP_API_KEY=<key_yang_sama>
   ```
   Lalu jalankan `php artisan config:clear` di kedua aplikasi.
3. **Walled Garden ESP32:**
   Pastikan port `8080` (`SHOP_PORT`) diizinkan pada *Walled Garden* ESP32 agar pelanggan yang belum memiliki voucher dapat mengakses etalase toko, mengecek ketersediaan stok per node, dan mengunggah bukti pembayaran.
4. **Hierarki 3 Peran & Arus Nota ke WIDS Master:**
   - **Admin Master WIDS (`:8000`)**: membuat akun **Admin Pengelola WIDS Shop** di `/shop-admins` serta memantau seluruh rekap transaksi grosir dan ritel di `/shop-invoices`.
   - **Admin Pengelola WIDS Shop (`:8080`)**: login menggunakan akun yang dibuatkan Admin Master, memverifikasi identitas KYC pendaftar mitra kasir (NIK, alamat, foto KTP, foto diri), menetapkan **1 Node** untuk setiap mitra kasir aktif (`1 Kasir = 1 Node`), serta menyetujui pengajuan stok voucher dari kasir sesuai nominal pembayaran yang diterima.
   - **Mitra Kasir (`:8080`)**: mengajukan permintaan kuota voucher ke Admin Pengelola (mencatat **Nota Grosir** ke WIDS Master), melayani penjualan pelanggan pada Node miliknya dengan pemotongan stok otomatis (mencatat **Nota Ritel** ke WIDS Master), dan memantau buku kas pemasukan vs pengeluaran.

## 14. Telegram, server target, insiden, dan denah

### Telegram

1. Buat bot lewat **@BotFather** dan ambil token.
2. Ambil `chat_id` Anda (mis. lewat bot `@userinfobot` atau `getUpdates`).
3. Isi `TELEGRAM_BOT_TOKEN`, `TELEGRAM_CHAT_ID`, `TELEGRAM_MIN_SEVERITY` di `.env`.
4. `php artisan config:clear`.
5. Uji dari menu **Nodes → Kirim pesan tes**.

Pesan dikirim sebagai teks biasa (tanpa parse mode) untuk menghindari injeksi format.

### Server target

Menu **Servers**: tambahkan target per node (ping atau port TCP), maksimal 8 per node.  
ESP32 mengambil daftar target tiap 30 detik, mengecek tiap 5 detik, dan melaporkan hasilnya bersama data sensor.  
Status `UP`, `DOWN`, atau `UNKNOWN`; `DOWN` ditetapkan setelah gagal berturut-turut sebanyak `WIDS_SERVER_FAIL_THRESHOLD`.

### Insiden

Menu **Incidents** menampilkan insiden terkorelasi. Admin dapat menandainya `RESOLVED`. Insiden terbuka juga tampil di halaman **Home**.

### Denah

Menu **Map**: admin mengunggah gambar denah (PNG/JPG/WebP; SVG ditolak), lalu menyeret penanda tiap node.  
Warna: hijau normal, merah bermasalah, oranye ada gerakan, abu-abu nonaktif.  
Folder `public/uploads` harus bisa ditulis web server.

## 15. Peran pengguna

| Aksi | `viewer` | `admin` (Master) |
|---|:---:|:---:|
| Melihat dasbor, log, insiden, denah | ✅ | ✅ |
| Ekspor log | ✅ | ✅ |
| Ubah konfigurasi, target, server | ❌ | ✅ |
| Hapus / selesaikan log dan insiden | ❌ | ✅ |
| Kelola perangkat dan voucher | ❌ | ✅ |
| Kelola node, denah, Telegram, profil akun | ❌ | ✅ |
| Buat & kelola akun **Admin Pengelola WIDS Shop** | ❌ | ✅ |
| Lihat **Buku Besar Semua Nota** (Grosir & Ritel) | ❌ | ✅ |

Percobaan login dibatasi **5 kali per menit** per kombinasi IP + email.

## 16. Referensi API

### Dipanggil ESP32 (header `Authorization: Bearer <token node>`, batas 300 permintaan/menit per token)

| Metode | Endpoint | Fungsi |
|---|---|---|
| `POST` | `/api/wifi-sensing` | Mengirim sampel CSI, WIDS, kualitas link, dan hasil cek server |
| `GET` | `/api/node/targets` | Mengambil daftar server target |
| `GET` | `/api/node/policy` | Mengambil kebijakan akses (mode router) & mencabut voucher kedaluwarsa |
| `POST` | `/api/node/clients` | Melaporkan klien terhubung, yang ditolak, dan statistik serangan sisi AP |
| `POST` | `/api/portal/verify` | Verifikasi voucher dari fallback portal ESP32 (validasi `node_id`) |
| `GET` | `/api/portal/active-clients` | Sinkronisasi daftar MAC aktif khusus node pemanggil |

### Dipanggil WIDS Shop (header `Authorization: Bearer <WIDS_SHOP_API_KEY>`, batas 300 permintaan/menit)

| Metode | Endpoint | Fungsi |
|---|---|---|
| `GET` | `/api/shop/nodes` | Mengambil daftar node aktif (`code`, `name`) |
| `POST` | `/api/shop/admins/login` | Memverifikasi kredensial login **Admin Pengelola WIDS Shop** |
| `POST` | `/api/shop/vouchers` | Menerbitkan voucher idempoten terkunci node (`reference`, `duration_minutes`, `node_code`) |
| `GET` | `/api/shop/vouchers/{code}` | Memeriksa status (`unused`, `active`, `expired`) dan sisa detik voucher |
| `POST` | `/api/shop/invoices` | Mencatat salinan nota transaksi grosir (`wholesale`) maupun ritel (`retail`) ke buku besar WIDS Master |

### Dipanggil dasbor (wajib login)

`GET /api/alerts/latest`, `/api/nodes/status`, `/api/nodes/overview`, `/api/servers/status`,  
`/api/map/status`, `/api/devices/status`, `/api/wifi-sensing/health`, `/api/wifi-sensing/stream`.

## 17. Pengujian

### Pengujian otomatis

```bash
php artisan test
# atau
composer test
```

Pengujian memakai SQLite di memori (`:memory:`). Cakupan saat ini antara lain: ingest tanpa token / token salah / node nonaktif, validasi MAC, log deauth `CRITICAL`, pengalihan tamu ke login, pembatasan peran, korelasi insiden antar node, router, dan voucher.

### Simulasi tanpa ESP32 (folder `untuk testing/`)

Beri izin eksekusi: `chmod +x "untuk testing/"*.sh`

**Serangan deauth**

```bash
export NODE_TOKEN=wids_xxx
export API_URL=[http://127.0.0.1:8000/api/wifi-sensing](http://127.0.0.1:8000/api/wifi-sensing)

./test-dos.sh baseline          # 70 sampel normal (mengisi baseline)
./test-dos.sh attack            # 10 sampel deauth_pps tinggi
./test-dos.sh attack 80 20      # deauth_pps=80, 20 kali
```

**Server target dan korelasi insiden**

```bash
./test-fitur-baru.sh server 1 down            # 3x gagal → DOWN + notifikasi
./test-fitur-baru.sh server 1 up              # pulih
NODE_TOKEN_A=wids_aaa NODE_TOKEN_B=wids_bbb ./test-fitur-baru.sh korelasi
```

### Daftar uji manual cepat

- Tanpa token: `curl -i -X POST http://IP:8000/api/wifi-sensing -H 'Content-Type: application/json' -d '{}'` harus **401**.
- Buka `/logs` tanpa login harus dialihkan ke `/login`.
- Login sebagai `viewer`, coba hapus log: harus **403**.
- Matikan satu ESP32: kartu node-nya menjadi **Offline** dalam beberapa detik, node lain tetap **Online** (pastikan `wids:watch` berjalan).
- Coba masukkan kode voucher yang diterbitkan untuk **Node A** melalui klien yang terhubung ke **Node B**: sistem harus menolak dengan pesan bahwa voucher hanya berlaku di lokasi Node A.

## 18. Troubleshooting

| Gejala | Penyebab / solusi |
|---|---|
| ESP32 menerima `401` | `NODE_TOKEN` salah, node nonaktif, atau node dihapus. Buat token baru. |
| WIDS Shop gagal mengambil node / menerbitkan voucher / mencatat nota | `WIDS_SHOP_API_KEY` di `.env` OVERSEE dan WIDS Shop tidak cocok, atau port `8000` belum jalan. |
| Voucher ditolak dengan pesan lokasi tidak sesuai | Voucher terikat pada `node_id` tertentu saat dibeli di WIDS Shop; pastikan klien terhubung ke SSID/Node yang dipilih saat membeli. |
| ESP32 tidak bisa menjangkau server | Jalankan `artisan serve --host=0.0.0.0`, cek firewall dan IP di firmware. |
| Klien gagal membuka portal login | Pastikan *Private DNS* di HP klien mati/otomatis, atau gunakan `/portal-fallback` di `http://192.168.50.1`. |
| `attempt to write a readonly database` | File dan folder `database/` harus bisa ditulis user web server: `chmod -R ug+rw database`. |
| `syntax error ... endforeach` atau error view lain setelah update | `php artisan view:clear`, lalu `Ctrl+F5` di browser. |
| Perubahan `.env` tidak berlaku | `php artisan config:clear`. |
| Telegram tidak terkirim | Periksa token/chat_id, kirim satu pesan ke bot lebih dulu, lalu tes dari menu Nodes. |
| Tidak ada log AI_ANOMALY | Baseline belum cukup (minimal 60 sampel normal). Jalankan `test-dos.sh baseline`. |
| Node tidak pernah tampil Offline | Proses `wids:watch` belum berjalan. |
| Denah gagal diunggah | `public/uploads` belum bisa ditulis, atau format bukan PNG/JPG/WebP. |
| Tampilan berantakan setelah update | `npm run build`, lalu hapus cache view dan browser. |

## 19. Keamanan dan produksi

Yang sudah diterapkan:

- Token node dan API key toko diautentikasi lewat header `Authorization: Bearer`, dibatasi 300 permintaan/menit.
- Dasbor administrator dan API baca wajib login; ubah/hapus dan tata kelola toko hanya untuk admin master.
- Login dibatasi 5 percobaan/menit.
- Voucher dari WIDS Shop terkunci pada `node_id` spesifik dan terikat pada satu alamat MAC pada penggunaan pertama.
- Input ESP32 divalidasi ketat; panel notifikasi memakai `textContent` (bukan `innerHTML`) sehingga aman dari XSS lewat MAC/BSSID.
- Unggahan denah hanya PNG/JPG/WebP dengan nama file tetap.
- Hasil cek server hanya diterima untuk server milik node pengirim token.

Yang perlu Anda lakukan sebelum demo atau penggunaan nyata:

1. Ubah kata sandi seluruh akun dummy bawaan `db:seed` atau hapus akun dummy tersebut.
2. Atur `APP_ENV=production` dan `APP_DEBUG=false`.
3. Pasang **HTTPS** (Nginx/Caddy di depan Laravel) bila diakses melalui jaringan publik.
4. Jangan menyimpan token node, `WIDS_SHOP_API_KEY`, sandi Wi-Fi, atau `.env` di repositori. Cabut dan buat ulang token yang pernah terekspos.
5. Jangan sertakan `database.sqlite` dan `storage/logs/*.log` saat membagikan proyek; masukkan ke `.gitignore`.
6. Beri izin tulis hanya pada `storage/`, `bootstrap/cache/`, `database/`, dan `public/uploads/`.
7. Gunakan Nginx + PHP-FPM dan Supervisor untuk `wids:watch`.
8. Biarkan `WIDS_AUTO_BLOCK_FLOOD=false` kecuali Anda sudah menguji ambang batasnya, agar perangkat sah tidak terblokir.

## 20. Batasan

- Kode diuji dengan pengujian PHPUnit dan skrip simulasi; pengujian dengan perangkat ESP32 sungguhan perlu dilakukan di lingkungan Anda dan mungkin membutuhkan penyesuaian ambang.
- Deteksi berbasis sniffer 802.11 pada ESP32 terbatas pada satu kanal pada satu waktu.
- Kode voucher 6 karakter cocok untuk penggunaan skala kecil/demo; untuk penggunaan luas, tambahkan pembatasan percobaan pada portal (`/hotspot/login`) dan perpanjang kode.
- Proyek ini ditujukan untuk memantau dan mengamankan jaringan **milik sendiri**.
