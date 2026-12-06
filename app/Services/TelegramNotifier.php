<?php

namespace App\Services;

use App\Models\Incident;
use App\Models\Node;
use App\Models\SecurityLog;
use Illuminate\Support\Facades\Http;

class TelegramNotifier
{
    private const RANK = ['INFO' => 0, 'WARNING' => 1, 'CRITICAL' => 2];
    private const ALWAYS = ['SERVER_RECOVERED', 'NODE_ONLINE'];   // kabar pemulihan selalu dikirim
    private const SKIP = ['SPEED_TEST', 'CSI_MOTION']; // gerakan terlalu sering; cukup di dasbor

    public function enabled(): bool
    {
        return filled(config('wids.telegram.token')) && filled(config('wids.telegram.chat_id'));
    }

    /** @return array{ok:bool,message:string} */
    public function send(string $text): array
    {
        if (!$this->enabled()) {
            return ['ok' => false, 'message' => 'TELEGRAM_BOT_TOKEN / TELEGRAM_CHAT_ID belum diisi di .env.'];
        }

        try {
            $res = Http::timeout(5)->asForm()->post(
                'https://api.telegram.org/bot' . config('wids.telegram.token') . '/sendMessage',
                [
                    'chat_id' => config('wids.telegram.chat_id'),
                    'text' => mb_substr($text, 0, 3500),
                    'disable_web_page_preview' => true,
                ]
            );
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Tidak bisa menghubungi Telegram (cek koneksi internet server).'];
        }

        if ($res->successful()) {
            return ['ok' => true, 'message' => 'Terkirim.'];
        }

        return ['ok' => false, 'message' => 'Telegram menolak: ' . ($res->json('description') ?? ('HTTP ' . $res->status()))];
    }

    /** Kirim setelah respons ke ESP32 selesai, supaya pengiriman data tidak tertahan. */
    public function sendDeferred(string $text): void
    {
        if (!$this->enabled()) {
            return;
        }
        if (app()->runningInConsole()) {
            $this->send($text);
            return;
        }
        app()->terminating(fn () => $this->send($text));
    }

    public function notifyLog(SecurityLog $log): void
    {
        if (in_array($log->category, self::SKIP, true)) {
            return;
        }
        $min = self::RANK[strtoupper((string) config('wids.telegram.min_severity', 'WARNING'))] ?? 1;
        if (!in_array($log->category, self::ALWAYS, true) && (self::RANK[$log->severity] ?? 0) < $min) {
            return;
        }

        $icon = ['CRITICAL' => '🚨', 'WARNING' => '⚠️', 'INFO' => '✅'][$log->severity] ?? 'ℹ️';
        $node = $log->node_id ? Node::find($log->node_id)?->name : null;

        $lines = [
            $icon . ' ' . SecurityLog::categoryLabel($log->category) . ' · ' . $log->severity,
            'Node: ' . ($node ?? '-'),
            'Metrik: ' . $log->metric_value,
            'Detail: ' . $log->details,
        ];
        if ($log->source_mac) {
            $lines[] = 'Sumber: ' . $log->source_mac;
        }
        $lines[] = 'Waktu: ' . $log->created_at->format('d M Y H:i:s');

        $this->sendDeferred(implode("\n", $lines));
    }

    public function notifyIncident(Incident $incident, bool $updated): void
    {
        $names = Node::pluck('name', 'id');
        $lines = [
            '🔗🚨 INSIDEN TERKORELASI' . ($updated ? ' (diperbarui)' : ''),
            $incident->label() . ' terdeteksi di ' . count($incident->node_ids) . ' node sekaligus',
            'Node: ' . $incident->nodeNames($names)->implode(', '),
            'Jumlah kejadian: ' . $incident->event_count,
        ];
        if ($incident->source) {
            $lines[] = 'Sumber: ' . $incident->source;
        }
        $lines[] = 'Pertama: ' . $incident->first_event_at->format('H:i:s') . ' · Terakhir: ' . $incident->last_event_at->format('H:i:s');

        $this->sendDeferred(implode("\n", $lines));
    }
}
