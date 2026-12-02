<?php

namespace App\Http\Controllers;

use App\Services\TelegramNotifier;

class TelegramController extends Controller
{
    public function test(TelegramNotifier $telegram)
    {
        $result = $telegram->send("✅ Tes notifikasi ESP32 WIDS\nWaktu: " . now()->format('d M Y H:i:s'));

        return $result['ok']
            ? back()->with('success', 'Pesan tes terkirim ke Telegram.')
            : back()->withErrors(['telegram' => $result['message']]);
    }
}
