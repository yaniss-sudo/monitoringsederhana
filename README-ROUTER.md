# Patch: ESP32 menjadi router + kontrol akses + WIDS

```
HP (hotspot 2.4 GHz) ──► [ESP32: STA + SoftAP + NAT] ──► HP/laptop klien
                                   │
                                   └─ HTTP ─► Laravel: Devices (izin/blokir), Logs, Telegram
```

## 1. Pasang (Laravel)
1. Backup proyek dan `database/database.sqlite`.
2. Salin isi folder ini ke root proyek (timpa file yang sama): `routes/api.php` (hanya ditambah 1 baris `require`),
   `routes/web.php`, `layouts/app.blade.php`, `Node.php`, `SecurityLog.php`, `config/wids.php`.
   Bila `config/wids.php`-mu sudah kamu ubah sendiri, salin saja blok "Mode router" ke dalamnya.
3. `php artisan migrate` lalu `php artisan config:clear`, lalu `php artisan test` (ada `RouterTest.php`).
4. Menu baru **Devices** muncul di sidebar.

## 2. Pasang (ESP32)
- Arduino-ESP32 **core 3.x**, board ESP32 biasa. Buka `kode untuk esp32/esp32_router_wids.ino`, isi:
  `UPLINK_SSID/PASS` (hotspot HP), `AP_SSID/PASS` (AP ESP32, sandi ≥ 8 karakter, SSID unik per node),
  `API_BASE`, `NODE_TOKEN` (menu Nodes, ganti token bila token lama sudah pernah dibagikan).
- Hotspot HP wajib **2.4 GHz** (Android: Band 2.4 GHz; iPhone: aktifkan "Maximize Compatibility").
- Jika Serial menampilkan **"NAPT TIDAK AKTIF"**: library prebuilt Arduino-mu tidak menyertakan NAPT. Klien akan dapat IP
  tetapi tanpa internet. Solusi: pakai ESP-IDF/PlatformIO dengan `CONFIG_LWIP_IPV4_NAPT=y`, atau Arduino-as-IDF-component.

## 3. Agar ESP32 bisa menjangkau Laravel
ESP32 hanya punya internet lewat hotspot HP, jadi server harus terjangkau dari sana. Pilih salah satu:
1. **Laptop ikut hotspot HP yang sama** → `API_BASE=http://<IP laptop di hotspot>:8000/api` (jalankan `php artisan serve --host=0.0.0.0`, izinkan port 8000 di firewall). Paling mudah untuk demo.
2. **Laptop menyambung ke AP milik ESP32** → `API_BASE=http://192.168.50.x:8000/api` (IP laptop dari DHCP ESP32; set laptop ke IP statis di 192.168.50.0/24 agar tetap). Laptop admin otomatis ada di daftar klien.
3. **Server di VPS** (disarankan untuk penggunaan nyata, pakai HTTPS di belakang Nginx/Caddy; ganti `http://` dan sesuaikan klien HTTP di firmware).

Kebijakan disimpan di flash ESP32: bila Laravel mati atau hotspot putus, **penegakan tetap jalan** dengan kebijakan terakhir.

## 4. Cara pakai kontrol akses
1. Biarkan mode **open**, sambungkan semua perangkat milikmu ke AP ESP32.
2. Di **Devices**, klik "Setujui semua yang sedang terhubung", beri nama tiap perangkat.
3. Ubah mode ke **allowlist**. Mulai ≤ 10 detik kemudian perangkat lain ditendang, tercatat di Logs (`UNKNOWN_DEVICE`), dan masuk daftar "Menunggu" untuk kamu setujui/blokir.
4. **Blokir** selalu menang atas izin. "Maks. klien" membatasi jumlah perangkat bersamaan (1–8).

## 5. Yang dideteksi
| Kategori log | Sumber deteksi |
|---|---|
| `DEAUTH_FLOOD` | Deauth/disassoc yang menyasar hotspot atau AP ESP32 (tetangga tidak lagi memicu alarm) |
| `AUTH_FLOOD` | Banjir auth/asosiasi ke AP ESP32 (DoS/brute-force) |
| `EVIL_TWIN_AP` | SSID hotspot atau SSID AP ESP32 dipancarkan BSSID lain |
| `PROBE_FLOOD`, `BEACON_FLOOD`, `LINK_DEGRADATION` | tetap seperti sebelumnya |
| `UNKNOWN_DEVICE` | Perangkat baru / tak dikenal mencoba masuk |
| `BLOCKED_ATTEMPT` | Perangkat yang diblokir mencoba masuk lagi |
| `CLIENT_FLOOD` | Satu klien mengirim > `WIDS_CLIENT_FLOOD_PPS` frame/dtk lewat router (blokir otomatis opsional: `WIDS_AUTO_BLOCK_FLOOD=true`) |

Halaman Devices juga menandai **MAC acak** (HP modern memakainya per jaringan; perangkat yang sama bisa muncul sebagai MAC baru bila "Private Wi-Fi address" diganti).

## 6. Batasan jujur (baca sebelum mengandalkan)
- **Belum dikompilasi dan belum diuji di perangkat keras.** Sandbox tidak punya PHP, Arduino toolchain, maupun ESP32. Sisi PHP hanya saya periksa dengan membaca kode; jalankan `php artisan test` dulu. Firmware kemungkinan perlu perbaikan kecil saat kompilasi pertama (nama field event / NAPT bergantung versi core).
- **Filter MAC bukan keamanan kuat.** MAC bisa dipalsukan (cukup menyalin MAC perangkat sah yang terlihat di udara). Lapisan utamanya tetap sandi WPA2 yang kuat pada AP; allowlist adalah tambahan dan alat audit.
- **Penegakan = deauth setelah asosiasi**, bukan penolakan di awal. Ada jeda ≤ ~0,3 dtk di mana perangkat asing sempat terhubung (belum sempat DHCP/NAT, tapi secara teknis terhubung). ESP32 tidak punya filter MAC native di SoftAP.
- **Tidak ada deteksi level IP** (ARP spoofing, SYN flood, port scan): data klien terenkripsi WPA2 dan firmware ini tidak mengait ke lwIP. Yang dihitung hanya laju frame per klien dari header. Menambah inspeksi paket di lwIP itu mungkin tapi pekerjaan terpisah.
- Deauth/disassoc pada jaringan dengan **PMF (802.11w)** dikebal sebagian; ESP32 SoftAP tidak mengaktifkan PMF wajib di konfigurasi ini.
- Performa: NAT di ESP32 hanya belasan Mbps, dan sniffer data + CSI menambah beban CPU. Cocok untuk beberapa perangkat, bukan router utama.
- Radio tunggal: kanal AP selalu mengikuti kanal hotspot. Jika HP pindah kanal, klien sempat putus.
- ESP32 mengirim ke Laravel lewat HTTP polos; token node bisa disadap di jaringan yang sama. Pakai HTTPS bila server di luar jaringan lokal.
