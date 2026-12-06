<?php

namespace App\Services;

use App\Models\SecurityLog;
use App\Models\WifiWave;
use Illuminate\Support\Facades\Cache;

class AnomalyDetector
{
    private const FEATURES = [
        'pps'            => ['both', 8.0],
        'gateway_rtt'    => ['up', 3.0],
        'packet_loss'    => ['up', 5.0],
        'deauth_pps'     => ['up', 2.0],
        'beacon_pps'     => ['both', 4.0],
        'probe_pps'      => ['up', 3.0],
        'rogue_ap_count' => ['up', 0.5],
    ];

    private const LABELS = [
        'pps'            => 'Laju paket CSI',
        'gateway_rtt'    => 'RTT gateway',
        'packet_loss'    => 'Packet loss',
        'deauth_pps'     => 'Deauth/Disassoc',
        'beacon_pps'     => 'Beacon',
        'probe_pps'      => 'Probe Request',
        'rogue_ap_count' => 'Rogue AP',
    ];

    private const CRITICAL_FEATURES = ['deauth_pps', 'rogue_ap_count'];

    private const BASELINE_SAMPLES = 300;
    private const RECENT_SAMPLES   = 5;
    private const MIN_BASELINE     = 60;
    private const Z_THRESHOLD      = 4.0;
    private const MIN_HITS         = 3;
    private const COOLDOWN_SECONDS = 15;

    public function evaluate(WifiWave $current, ?string $attackerMac = null): array
    {
        $cols = array_keys(self::FEATURES);

        // Baseline dihitung per node, supaya data beberapa ESP32 tidak tercampur.
        $rows = WifiWave::query()
            ->forNode($current->node_id)
            ->orderByDesc('id')
            ->limit(500)
            ->get(array_merge(['id', 'anomaly_score'], $cols))
            ->values();

        $recent = $rows->take(self::RECENT_SAMPLES)->values();
        $older  = $rows->slice(self::RECENT_SAMPLES)
            ->filter(fn ($r) => (float) $r->anomaly_score < self::Z_THRESHOLD)
            ->take(self::BASELINE_SAMPLES)
            ->values();

        if ($older->count() < self::MIN_BASELINE || $recent->count() < self::RECENT_SAMPLES) {
            return [];
        }

        $stats = [];
        foreach ($cols as $f) {
            $values = $older->map(fn ($r) => (float) $r->{$f})->all();
            $median = $this->median($values);
            $mad    = $this->median(array_map(fn ($v) => abs($v - $median), $values));
            $stats[$f] = [$median, max(1.4826 * $mad, self::FEATURES[$f][1])];
        }

        $currentScore = 0.0;
        $hits = [];

        foreach ($cols as $f) {
            [$median, $scale] = $stats[$f];
            $mode = self::FEATURES[$f][0];

            $zs = $recent->map(fn ($r) => $this->z((float) $r->{$f}, $median, $scale, $mode))->all();
            $zNow = $zs[0];
            $currentScore = max($currentScore, $zNow);

            $count = count(array_filter($zs, fn ($z) => $z >= self::Z_THRESHOLD));
            if ($count >= self::MIN_HITS && $zNow >= self::Z_THRESHOLD) {
                $hits[$f] = [
                    'z'      => $zNow,
                    'value'  => (float) $current->{$f},
                    'median' => $median,
                ];
            }
        }

        $current->forceFill(['anomaly_score' => round($currentScore, 2)])->save();

        foreach ($hits as $f => $info) {
            $key = "ai_anomaly_cooldown_{$current->node_id}_{$f}";
            if (Cache::has($key)) {
                continue;
            }

            // Serangan yang sudah dicatat aturan tetap (30 dtk terakhir) tidak dicatat ulang oleh AI.
            $covered = ['deauth_pps' => 'DEAUTH_FLOOD', 'rogue_ap_count' => 'EVIL_TWIN_AP', 'probe_pps' => 'PROBE_FLOOD'][$f] ?? null;
            if ($covered && SecurityLog::forNode($current->node_id)->where('category', $covered)
                    ->where('created_at', '>=', now()->subSeconds(30))->exists()) {
                continue;
            }

            $source = null;
            if (in_array($f, ['deauth_pps', 'probe_pps'], true)) {
                $source = $attackerMac;
            } elseif ($f === 'rogue_ap_count') {
                $source = $current->rogue_bssid;
            }

            SecurityLog::create([
                'node_id'      => $current->node_id,
                'category'     => 'AI_ANOMALY',
                'severity'     => ($info['z'] >= 8 || in_array($f, self::CRITICAL_FEATURES, true)) ? 'CRITICAL' : 'WARNING',
                'metric_value' => sprintf('%s=%s (normal≈%s, z=%.1f)', self::LABELS[$f],
                    $this->fmt($info['value']), $this->fmt($info['median']), $info['z']),
                'source_mac'   => $source,
                'details'      => sprintf(
                    'Detektor anomali adaptif: %s menyimpang dari baseline (z=%.1f, minimal %d dari %d sampel terakhir)',
                    self::LABELS[$f], $info['z'], self::MIN_HITS, self::RECENT_SAMPLES
                ),
                'status'       => 'OPEN',
            ]);
            Cache::put($key, true, self::COOLDOWN_SECONDS);
        }

        return $hits;
    }

    private function z(float $x, float $median, float $scale, string $mode): float
    {
        $d = ($x - $median) / $scale;
        return $mode === 'both' ? abs($d) : $d;
    }

    private function median(array $values): float
    {
        $n = count($values);
        if ($n === 0) {
            return 0.0;
        }
        sort($values);
        $mid = intdiv($n, 2);
        return $n % 2 ? (float) $values[$mid] : ($values[$mid - 1] + $values[$mid]) / 2;
    }

    private function fmt(float $v): string
    {
        return rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.');
    }
}
