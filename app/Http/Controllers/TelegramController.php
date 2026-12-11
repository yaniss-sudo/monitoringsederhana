<?php

namespace App\Http\Controllers;

use App\Services\TelegramNotifier;
use Illuminate\Http\Request;

class TelegramController extends Controller
{
    /**
     * Mengirim pesan tes Telegram.
     */
    public function test(TelegramNotifier $telegram)
    {
        $result = $telegram->send(
            "Tes notifikasi ESP32 WIDS\nWaktu: " . now()->format('d M Y H:i:s')
        );

        return $result['ok']
            ? back()->with('success', 'Pesan tes terkirim ke Telegram.')
            : back()->withErrors([
                'telegram' => $result['message'] ?? 'Gagal mengirim pesan Telegram.'
            ]);
    }

    /**
     * Mengirim pesan pribadi dari dashboard.
     */
    public function message(Request $request, TelegramNotifier $telegram)
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:4000'],
        ]);

        $result = $telegram->send($validated['message']);

        return $result['ok']
            ? back()->with('success', 'Pesan berhasil dikirim ke Telegram.')
            : back()->withErrors([
                'telegram' => $result['message'] ?? 'Gagal mengirim pesan Telegram.'
            ]);
    }
}
