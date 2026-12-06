<?php

namespace App\Services;

use App\Models\Incident;
use App\Models\SecurityLog;

/**
 * Menggabungkan log dari BEBERAPA node menjadi satu insiden terkorelasi.
 *
 * Aturan: log WARNING/CRITICAL berkategori sama dari node berbeda dalam rentang waktu
 * (config wids.correlation_window, default 30 detik) dianggap satu kejadian. Jika sumbernya
 * (MAC penyerang) diketahui di kedua sisi, sumbernya juga harus sama.
 */
class IncidentCorrelator
{
    /** Hanya kategori serangan yang dikorelasikan. Gerakan CSI di dua ruangan bukan satu insiden. */
    private const CORRELATE = ['DEAUTH_FLOOD', 'EVIL_TWIN_AP', 'PROBE_FLOOD', 'BEACON_FLOOD'];
    private const NO_SOURCE = [null, '', 'UNKNOWN', 'SCANNER', 'NONE'];

    public function handle(SecurityLog $log): void
    {
        if (!$log->node_id
            || !in_array($log->severity, ['WARNING', 'CRITICAL'], true)
            || !in_array($log->category, self::CORRELATE, true)) {
            return;
        }

        $window = now()->subSeconds((int) config('wids.correlation_window', 30));
        $src = in_array($log->source_mac, self::NO_SOURCE, true) ? null : $log->source_mac;

        // 1) Sudah ada insiden terbuka untuk kejadian ini? Tambahkan node/kejadian ke sana.
        $incident = Incident::where('status', 'OPEN')
            ->where('category', $log->category)
            ->where('last_event_at', '>=', $window)
            ->when($src, fn ($q) => $q->where(fn ($q) => $q->whereNull('source')->orWhere('source', $src)))
            ->latest('last_event_at')
            ->first();

        if ($incident) {
            $nodes = $incident->node_ids;
            $newNode = !in_array($log->node_id, $nodes, true);
            if ($newNode) {
                $nodes[] = $log->node_id;
            }
            $incident->fill([
                'node_ids'      => array_values($nodes),
                'event_count'   => $incident->event_count + 1,
                'last_event_at' => now(),
                'source'        => $incident->source ?? $src,
            ])->save();

            SecurityLog::whereKey($log->id)->update(['incident_id' => $incident->id]);

            if ($newNode) { // hanya beri tahu saat cakupan bertambah, bukan tiap kejadian
                app(TelegramNotifier::class)->notifyIncident($incident, true);
            }
            return;
        }

        // 2) Belum ada insiden: adakah log serupa dari node LAIN dalam rentang waktu?
        $others = SecurityLog::where('node_id', '!=', $log->node_id)
            ->whereNotNull('node_id')
            ->where('category', $log->category)
            ->whereIn('severity', ['WARNING', 'CRITICAL'])
            ->where('created_at', '>=', $window)
            ->when($src, fn ($q) => $q->where(fn ($q) => $q
                ->where('source_mac', $src)->orWhereNull('source_mac')->orWhere('source_mac', 'UNKNOWN')))
            ->get();

        if ($others->isEmpty()) {
            return;
        }

        $incident = Incident::create([
            'category'       => $log->category,
            'severity'       => 'CRITICAL',
            'source'         => $src,
            'node_ids'       => $others->pluck('node_id')->push($log->node_id)->unique()->values()->all(),
            'event_count'    => $others->count() + 1,
            'status'         => 'OPEN',
            'first_event_at' => $others->min('created_at'),
            'last_event_at'  => now(),
        ]);

        SecurityLog::whereIn('id', $others->pluck('id')->push($log->id))->update(['incident_id' => $incident->id]);

        app(TelegramNotifier::class)->notifyIncident($incident, false);
    }
}
