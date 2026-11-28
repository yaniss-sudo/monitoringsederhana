<?php

use App\Models\Configuration;
use App\Models\SecurityLog;
use App\Models\WifiWave;
use App\Services\AnomalyDetector;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

Route::post('/wifi-sensing', function (Request $request) {
    $waveValue    = (float) $request->input('wave', 0);
    $threshold    = (float) $request->input('threshold', 0);
    $detected     = (bool) $request->input('detected', false);
    $pps          = (int) $request->input('pps', 0);
    $gatewayRtt   = (float) $request->input('gateway_rtt', 0);
    $packetLoss   = (float) $request->input('packet_loss', 0);
    $uploadKbps   = (float) $request->input('upload_kbps', 0);
    $deauthPps    = (int) $request->input('deauth_pps', 0);
    $beaconPps    = (int) $request->input('beacon_pps', 0);
    $probePps     = (int) $request->input('probe_pps', 0);
    $rogueApCount = (int) $request->input('rogue_ap_count', 0);
    $rogueBssid   = $request->input('rogue_bssid');

    $record = WifiWave::create([
        'wave'           => $waveValue,
        'threshold'      => $threshold,
        'detected'       => $detected,
        'pps'            => $pps,
        'gateway_rtt'    => $gatewayRtt,
        'packet_loss'    => $packetLoss,
        'upload_kbps'    => $uploadKbps,
        'deauth_pps'     => $deauthPps,
        'beacon_pps'     => $beaconPps,
        'probe_pps'      => $probePps,
        'rogue_ap_count' => $rogueApCount,
        'rogue_bssid'    => ($rogueBssid && $rogueBssid !== 'NONE') ? $rogueBssid : null,
    ]);

    // 0. Deteksi anomali adaptif (baseline median/MAD)
    app(AnomalyDetector::class)->evaluate($record, $request->input('attacker_mac'));

    $activeCfg = Configuration::active();
    $dosLimit  = $activeCfg?->dos_limit ?? 15;

    // 1. Deteksi Gerakan Fisik (CSI)
    if ($detected && !Cache::has('csi_alert_cooldown')) {
        SecurityLog::create([
            'category'     => 'CSI_MOTION',
            'severity'     => 'WARNING',
            'metric_value' => "ΔA={$waveValue} / τ={$threshold}",
            'details'      => 'Gangguan amplitudo gelombang CSI melewati ambang batas',
            'status'       => 'OPEN',
        ]);
        Cache::put('csi_alert_cooldown', true, 5);
    }

    // 2. Deteksi Deauthentication / Disassociation Flood
    if ($deauthPps >= $dosLimit && !Cache::has('dos_alert_cooldown')) {
        SecurityLog::create([
            'category'     => 'DEAUTH_FLOOD',
            'severity'     => 'CRITICAL',
            'metric_value' => "{$deauthPps} pkt/s",
            'source_mac'   => $request->input('attacker_mac', 'UNKNOWN'),
            'details'      => "Serangan Deauth/Disassoc Flood terdeteksi (batas {$dosLimit} pkt/s)",
            'status'       => 'OPEN',
        ]);
        Cache::put('dos_alert_cooldown', true, 5);
    }

    // 3. Deteksi Evil Twin / Rogue AP (SSID sama, BSSID berbeda)
    if ($rogueApCount > 0 && !Cache::has('rogue_ap_cooldown')) {
        SecurityLog::create([
            'category'     => 'EVIL_TWIN_AP',
            'severity'     => 'CRITICAL',
            'metric_value' => "{$rogueApCount} Rogue Beacon",
            'source_mac'   => $rogueBssid ?? 'UNKNOWN',
            'details'      => "Terdeteksi AP palsu menyiarkan SSID target dengan BSSID berbeda",
            'status'       => 'OPEN',
        ]);
        Cache::put('rogue_ap_cooldown', true, 10);
    }

    // 4. Deteksi Reconnaissance / Probe Request Flood
    if ($probePps >= ($dosLimit * 2) && !Cache::has('probe_flood_cooldown')) {
        SecurityLog::create([
            'category'     => 'PROBE_FLOOD',
            'severity'     => 'WARNING',
            'metric_value' => "{$probePps} pkt/s",
            'source_mac'   => $request->input('attacker_mac', 'SCANNER'),
            'details'      => "Lonjakan Probe Request (0x40) terindikasi aktivitas network scanning",
            'status'       => 'OPEN',
        ]);
        Cache::put('probe_flood_cooldown', true, 8);
    }

    // 5. Deteksi Degradasi Link / Interferensi Berat
    if ($packetLoss >= 25.0 && !Cache::has('link_loss_cooldown')) {
        SecurityLog::create([
            'category'     => 'LINK_DEGRADATION',
            'severity'     => 'WARNING',
            'metric_value' => "Loss={$packetLoss}% | RTT={$gatewayRtt}ms",
            'details'      => "Packet loss gateway tinggi (potensi interferensi kanal / RF jamming)",
            'status'       => 'OPEN',
        ]);
        Cache::put('link_loss_cooldown', true, 10);
    }

    $total = WifiWave::count();
    if ($total > 500) {
        WifiWave::orderBy('id', 'asc')->limit($total - 500)->delete();
    }

    return response()->json([
        'status' => 'ok',
        'config' => $activeCfg ? [
            'csi_threshold'     => $activeCfg->csi_threshold,
            'dos_limit'         => $activeCfg->dos_limit,
            'sampling_interval' => $activeCfg->sampling_interval,
        ] : null,
    ]);
});

// Dipakai oleh popup notifikasi global (polling) untuk mengambil insiden baru
// yang belum pernah ditampilkan ke pengguna, berdasarkan id terakhir yang dilihat.
Route::get('/alerts/latest', function (Request $request) {
    $afterId = (int) $request->input('after_id', 0);

    $logs = SecurityLog::query()
        ->where('id', '>', $afterId)
        ->whereIn('severity', ['WARNING', 'CRITICAL'])
        ->orderBy('id')
        ->limit(20)
        ->get(['id', 'category', 'severity', 'metric_value', 'details', 'source_mac', 'created_at']);

    return response()->json([
        'last_id' => $logs->max('id') ?? $afterId,
        'alerts'  => $logs->map(fn ($l) => [
            'id'           => $l->id,
            'category'     => $l->category,
            'severity'     => $l->severity,
            'metric_value' => $l->metric_value,
            'details'      => $l->details,
            'source_mac'   => $l->source_mac,
            'time'         => $l->created_at->format('H:i:s'),
        ]),
    ]);
});

// Status kesehatan ringan ESP32, dipakai indikator global di layout (tidak perlu riwayat penuh).
Route::get('/wifi-sensing/health', function () {
    $latestRecord = WifiWave::latest('id')->first();

    if (!$latestRecord) {
        return response()->json(['online' => false, 'last_seen_at' => null, 'silent_seconds' => null]);
    }

    $silent = $latestRecord->created_at->diffInSeconds(now());

    return response()->json([
        'online'         => $silent <= 3,
        'last_seen_at'   => $latestRecord->created_at->toIso8601String(),
        'last_seen_text' => $latestRecord->created_at->format('d M H:i:s'),
        'silent_seconds' => $silent,
    ]);
});

Route::get('/wifi-sensing/stream', function () {
    $latestRecord = WifiWave::latest('id')->first();

    if (!$latestRecord || $latestRecord->created_at->diffInSeconds(now()) > 3) {
        return response()->json([
            'online'         => false,
            'latest'         => null,
            'history'        => [],
            'last_seen_text' => $latestRecord?->created_at->format('d M H:i:s'),
            'silent_seconds' => $latestRecord?->created_at->diffInSeconds(now()),
        ]);
    }

    $records = WifiWave::latest('id')
        ->take(40)
        ->get()
        ->reverse()
        ->values()
        ->map(fn ($item) => [
            'wave'           => $item->wave,
            'threshold'      => $item->threshold,
            'detected'       => $item->detected,
            'pps'            => $item->pps,
            'gateway_rtt'    => $item->gateway_rtt,
            'packet_loss'    => $item->packet_loss,
            'upload_kbps'    => $item->upload_kbps,
            'deauth_pps'     => $item->deauth_pps,
            'beacon_pps'     => $item->beacon_pps,
            'probe_pps'      => $item->probe_pps,
            'rogue_ap_count' => $item->rogue_ap_count,
            'rogue_bssid'    => $item->rogue_bssid,
            'anomaly_score'  => (float) $item->anomaly_score,
            'time'           => $item->created_at->format('H:i:s'),
        ]);

    $anomalies = SecurityLog::where('category', 'AI_ANOMALY')
        ->latest('id')->take(5)->get()
        ->map(fn ($l) => [
            'severity' => $l->severity,
            'metric'   => $l->metric_value,
            'time'     => $l->created_at->format('H:i:s'),
        ]);

    return response()->json([
        'online'    => true,
        'latest'    => $records->last(),
        'history'   => $records,
        'anomalies' => $anomalies,
    ]);
});
