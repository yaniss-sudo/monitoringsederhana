<?php

return [
    // Dua node (atau lebih) yang melaporkan kategori insiden sama dalam rentang ini (detik)
    // digabung menjadi satu insiden terkorelasi.
    'correlation_window' => (int) env('WIDS_CORRELATION_WINDOW', 30),

    // Node tampil ONLINE di dasbor bila terakhir mengirim data dalam rentang ini (detik).
    // ESP32 mengirim tiap 500 ms, tetapi loop-nya bisa tertahan (kalibrasi 5 dtk saat boot,
    // laporan klien, reconnect WiFi, server dev single-thread), jadi 8 dtk terlalu rapat.
    'node_online_window' => (int) env('WIDS_NODE_ONLINE_WINDOW', 20),

    // Insiden NODE_OFFLINE / notifikasi Telegram dikirim bila senyap lebih dari ini (detik).
    // Harus lebih besar dari node_online_window supaya dasbor berubah dulu sebelum alarm.
    // Dipakai oleh `php artisan wids:watch`.
    'node_offline_after' => (int) env('WIDS_NODE_OFFLINE_AFTER', 30),

    // Server dinyatakan DOWN setelah gagal berturut-turut sebanyak ini.
    'server_fail_threshold' => (int) env('WIDS_SERVER_FAIL_THRESHOLD', 2),

    // Data hasil cek dianggap basi (status UNKNOWN) bila lebih lama dari ini (detik).
    'server_stale_after' => (int) env('WIDS_SERVER_STALE_AFTER', 60),

    // --- Mode router ---
    // Frame auth/asosiasi per detik ke AP router yang dianggap serangan.
    'auth_flood_limit' => (int) env('WIDS_AUTH_FLOOD_LIMIT', 20),
    // Frame data per detik dari satu klien yang dianggap membanjiri.
    'client_flood_pps' => (int) env('WIDS_CLIENT_FLOOD_PPS', 600),
    // Blokir otomatis klien pembanjir (default mati: salah deteksi bisa memblokir perangkat sah).
    'auto_block_flood' => (bool) env('WIDS_AUTO_BLOCK_FLOOD', false),

    'telegram' => [
        'token'        => env('TELEGRAM_BOT_TOKEN'),
        'chat_id'      => env('TELEGRAM_CHAT_ID'),
        'min_severity' => env('TELEGRAM_MIN_SEVERITY', 'WARNING'), // INFO | WARNING | CRITICAL
    ],
];
