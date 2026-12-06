<?php

namespace App\Services;

use App\Models\SecurityLog;
use App\Models\Server;
use App\Models\ServerCheck;

class ServerMonitor
{
    /** Catat satu hasil cek dari ESP32 dan perbarui status server. */
    public function record(Server $server, bool $ok, ?float $ms): void
    {
        ServerCheck::create([
            'server_id'  => $server->id,
            'node_id'    => $server->node_id,
            'ok'         => $ok,
            'latency_ms' => $ok ? $ms : null,
            'created_at' => now(),
        ]);

        $threshold = max(1, (int) config('wids.server_fail_threshold', 2));
        $prev = $server->status;

        $failures = $ok ? 0 : min(60000, $server->consecutive_failures + 1);
        $new = $ok ? 'UP' : ($failures >= $threshold ? 'DOWN' : $prev);

        $server->consecutive_failures = $failures;
        $server->last_latency_ms = $ok ? $ms : null;
        $server->last_checked_at = now();
        $server->status = $new;
        if ($new !== $prev) {
            $server->status_changed_at = now();
        }
        $server->save();

        if ($new === 'DOWN' && $prev !== 'DOWN') {
            SecurityLog::create([
                'node_id'      => $server->node_id,
                'category'     => 'SERVER_DOWN',
                'severity'     => 'CRITICAL',
                'metric_value' => $server->address() . ' (' . $server->type . ')',
                'details'      => "Server “{$server->name}” tidak merespons {$failures}x berturut-turut",
                'status'       => 'OPEN',
            ]);
        } elseif ($new === 'UP' && $prev === 'DOWN') {
            SecurityLog::create([
                'node_id'      => $server->node_id,
                'category'     => 'SERVER_RECOVERED',
                'severity'     => 'INFO',
                'metric_value' => $server->address() . ($ms !== null ? ' · ' . round($ms) . ' ms' : ''),
                'details'      => "Server “{$server->name}” kembali merespons",
                'status'       => 'RESOLVED',
            ]);
        }

        // Pangkas riwayat: simpan 300 cek terakhir per server (dicek sesekali agar hemat query).
        if (random_int(1, 20) === 1) {
            $cutoff = ServerCheck::where('server_id', $server->id)->orderByDesc('id')->skip(300)->take(1)->value('id');
            if ($cutoff) {
                ServerCheck::where('server_id', $server->id)->where('id', '<=', $cutoff)->delete();
            }
        }
    }
}
