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
