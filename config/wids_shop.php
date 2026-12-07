<?php

return [
    // Kunci rahasia yang dipakai web pelanggan (aplikasi terpisah) untuk memanggil /api/shop/*.
    // Buat dengan:  php -r "echo bin2hex(random_bytes(24));"   (minimal 32 karakter)
    'api_key' => env('WIDS_SHOP_API_KEY'),

    // Alamat web pelanggan; bila diisi, halaman login portal menampilkan tautan "Beli voucher".
    'shop_url' => env('SHOP_PUBLIC_URL'),
];
