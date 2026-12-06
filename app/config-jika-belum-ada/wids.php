<?php

// Salin ke config/wids.php HANYA bila belum ada. Lalu: php artisan config:clear
return [
    'telegram' => [
        'token'        => env('TELEGRAM_BOT_TOKEN'),
        'chat_id'      => env('TELEGRAM_CHAT_ID'),
        'min_severity' => env('TELEGRAM_MIN_SEVERITY', 'WARNING'),
    ],
    'correlation_window'    => (int) env('WIDS_CORRELATION_WINDOW', 30),
    'server_fail_threshold' => (int) env('WIDS_SERVER_FAIL_THRESHOLD', 2),
    'server_stale_after'    => (int) env('WIDS_SERVER_STALE_AFTER', 60),
    'node_offline_after'    => (int) env('WIDS_NODE_OFFLINE_AFTER', 15),
    'csi_cooldown'          => (int) env('WIDS_CSI_COOLDOWN', 30),
];
