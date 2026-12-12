<?php

use App\Models\Configuration;
use App\Models\Incident;
use App\Models\Node;
use App\Models\SecurityLog;
use App\Models\Server;
use App\Models\ServerCheck;
use App\Models\WifiWave;
use App\Services\AnomalyDetector;
use App\Services\ServerMonitor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 1) Endpoint untuk ESP32: wajib token Bearer milik node + dibatasi laju
|--------------------------------------------------------------------------
*/
Route::middleware(['throttle:node-ingest', 'node'])->post('/wifi-sensing', function (Request $request) {
    /** @var Node $node */
    $node = $request->attributes->get('node');
    $nid  = $node->id;

    // Nilai MAC hanya boleh berupa alamat MAC valid atau penanda khusus.
    // Ini juga menutup celah XSS: string bebas dari luar tidak lagi masuk ke log/dasbor.
    $mac = '/^(NONE|UNKNOWN|SCANNER|([0-9A-Fa-f]{2}:){5}[0-9A-Fa-f]{2})$/';

    $v = $request->validate([
        'wave'           => 'nullable|numeric|between:0,100000',
        'threshold'      => 'nullable|numeric|between:0,100000',
        'detected'       => 'nullable|boolean',
        'pps'            => 'nullable|integer|between:0,1000000',
        'gateway_rtt'    => 'nullable|numeric|between:0,1000000',
        'packet_loss'    => 'nullable|numeric|between:0,100',
        'upload_kbps'    => 'nullable|numeric|between:0,100000000',
        'deauth_pps'     => 'nullable|integer|between:0,1000000',
        'beacon_pps'     => 'nullable|integer|between:0,1000000',
        'probe_pps'      => 'nullable|integer|between:0,1000000',
        'rogue_ap_count' => 'nullable|integer|between:0,1000000',
        'rogue_bssid'    => ['nullable', 'regex:' . $mac],
        'attacker_mac'   => ['nullable', 'regex:' . $mac],
        // Hasil cek server target yang dikumpulkan ESP32 sejak kiriman sebelumnya.
        'checks'         => 'nullable|array|max:20',
        'checks.*.id'    => 'required|integer',
        'checks.*.ok'    => 'required|boolean',
        'checks.*.ms'    => 'nullable|numeric|between:0,100000',
    ]);

    $waveValue    = (float) ($v['wave'] ?? 0);
    $threshold    = (float) ($v['threshold'] ?? 0);
    $detected     = $request->boolean('detected');
    $pps          = (int) ($v['pps'] ?? 0);
    $gatewayRtt   = (float) ($v['gateway_rtt'] ?? 0);
    $packetLoss   = (float) ($v['packet_loss'] ?? 0);
    $uploadKbps   = (float) ($v['upload_kbps'] ?? 0);
    $deauthPps    = (int) ($v['deauth_pps'] ?? 0);
    $beaconPps    = (int) ($v['beacon_pps'] ?? 0);
    $probePps     = (int) ($v['probe_pps'] ?? 0);
    $rogueApCount = (int) ($v['rogue_ap_count'] ?? 0);
    $rogueBssid   = $v['rogue_bssid'] ?? null;
    $attackerMac  = $v['attacker_mac'] ?? null;
    if ($attackerMac === 'NONE') {
        $attackerMac = null;
    }

    $record = WifiWave::create([
        'node_id'        => $nid,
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

    // Hasil cek server target. Server harus milik node ini (id dari node lain diabaikan).
    if (!empty($v['checks'])) {
        $owned = Server::where('node_id', $nid)->whereIn('id', collect($v['checks'])->pluck('id'))->get()->keyBy('id');
        foreach ($v['checks'] as $c) {
            if ($srv = $owned->get($c['id'])) {
                app(ServerMonitor::class)->record($srv, filter_var($c['ok'], FILTER_VALIDATE_BOOLEAN), isset($c['ms']) ? (float) $c['ms'] : null);
            }
        }
    }

    // 0. Deteksi anomali adaptif (baseline median/MAD) per node
    app(AnomalyDetector::class)->evaluate($record, $attackerMac);

    $activeCfg = Configuration::activeFor($nid);
    $dosLimit  = $activeCfg?->dos_limit ?? 15;

    // Semua cooldown dipisah per node, supaya alert satu node tidak menutupi node lain.
    $cool = fn (string $name) => "{$name}_{$nid}";

    // 1. Deteksi Gerakan Fisik (CSI)
    if ($detected && !Cache::has($cool('csi_alert_cooldown'))) {
        SecurityLog::create([
            'node_id'      => $nid,
            'category'     => 'CSI_MOTION',
            'severity'     => 'WARNING',
            'metric_value' => "ΔA={$waveValue} / τ={$threshold}",
            'details'      => 'Gangguan amplitudo gelombang CSI melewati ambang batas',
            'status'       => 'OPEN',
        ]);
        Cache::put($cool('csi_alert_cooldown'), true, (int) config('wids.csi_cooldown', 30));
    }

    // 2. Deauthentication / Disassociation Flood
    if ($deauthPps >= $dosLimit && !Cache::has($cool('dos_alert_cooldown'))) {
        SecurityLog::create([
            'node_id'      => $nid,
            'category'     => 'DEAUTH_FLOOD',
            'severity'     => 'CRITICAL',
            'metric_value' => "{$deauthPps} pkt/s",
            'source_mac'   => $attackerMac ?? 'UNKNOWN',
            'details'      => "Serangan Deauth/Disassoc Flood terdeteksi (batas {$dosLimit} pkt/s)",
            'status'       => 'OPEN',
        ]);
        Cache::put($cool('dos_alert_cooldown'), true, 5);
    }

    // 3. Evil Twin / Rogue AP (SSID sama, BSSID berbeda)
    if ($rogueApCount > 0 && !Cache::has($cool('rogue_ap_cooldown'))) {
        SecurityLog::create([
            'node_id'      => $nid,
            'category'     => 'EVIL_TWIN_AP',
            'severity'     => 'CRITICAL',
            'metric_value' => "{$rogueApCount} Rogue Beacon",
            'source_mac'   => $rogueBssid ?? 'UNKNOWN',
            'details'      => 'Terdeteksi AP palsu menyiarkan SSID target dengan BSSID berbeda',
            'status'       => 'OPEN',
        ]);
        Cache::put($cool('rogue_ap_cooldown'), true, 10);
    }

    // 4. Reconnaissance / Probe Request Flood
    if ($probePps >= ($dosLimit * 2) && !Cache::has($cool('probe_flood_cooldown'))) {
        SecurityLog::create([
            'node_id'      => $nid,
            'category'     => 'PROBE_FLOOD',
            'severity'     => 'WARNING',
            'metric_value' => "{$probePps} pkt/s",
            'source_mac'   => $attackerMac ?? 'SCANNER',
            'details'      => 'Lonjakan Probe Request (0x40) terindikasi aktivitas network scanning',
            'status'       => 'OPEN',
        ]);
        Cache::put($cool('probe_flood_cooldown'), true, 8);
    }

    // 5. Degradasi Link / Interferensi Berat
    if ($packetLoss >= 25.0 && !Cache::has($cool('link_loss_cooldown'))) {
        SecurityLog::create([
            'node_id'      => $nid,
            'category'     => 'LINK_DEGRADATION',
            'severity'     => 'WARNING',
            'metric_value' => "Loss={$packetLoss}% | RTT={$gatewayRtt}ms",
            'details'      => 'Packet loss gateway tinggi (potensi interferensi kanal / RF jamming)',
            'status'       => 'OPEN',
        ]);
        Cache::put($cool('link_loss_cooldown'), true, 10);
    }

    // Simpan 500 sampel terakhir PER NODE (dicek sesekali agar hemat query).
    if (random_int(1, 20) === 1) {
        $cutoff = WifiWave::forNode($nid)->orderByDesc('id')->skip(500)->take(1)->value('id');
        if ($cutoff) {
            WifiWave::forNode($nid)->where('id', '<=', $cutoff)->delete();
        }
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

// Daftar server target milik node ini, format teks agar ringan diurai ESP32:
// satu baris per server -> id|tipe|host|port   (port 0 untuk ping)
Route::middleware(['throttle:node-ingest', 'node'])->get('/node/targets', function (Request $request) {
    $node = $request->attributes->get('node');

    $lines = Server::where('node_id', $node->id)->where('enabled', true)->orderBy('id')->take(8)->get()
        ->map(fn (Server $s) => implode('|', [$s->id, $s->type, $s->host, $s->type === 'tcp' ? (int) $s->port : 0]));

    return response($lines->implode("\n"), 200)->header('Content-Type', 'text/plain');
});

// Template HTML Captive Portal untuk di-cache oleh ESP32
Route::middleware(['throttle:node-ingest', 'node'])->get('/portal/template', function () {
    $css = is_file(public_path('css/portal-login.css'))
        ? file_get_contents(public_path('css/portal-login.css'))
        : '';

    $js = is_file(public_path('js/portal-login.js'))
        ? file_get_contents(public_path('js/portal-login.js'))
        : '';

    return response()->view('portal.esp', [
        'css' => $css,
        'js'  => $js,
    ]);
});

/*
|--------------------------------------------------------------------------
| 2) Endpoint baca untuk dasbor (polling JS): wajib login (session)
|--------------------------------------------------------------------------
*/
Route::middleware(['web', 'auth'])->group(function () {

    // Insiden baru dari SEMUA node, untuk popup notifikasi global.
    Route::get('/alerts/latest', function (Request $request) {
        // Panggilan pertama (tanpa after_id): kembalikan hanya titik awal. Tanpa ini
        // riwayat lama dikirim 20 demi 20 dan muncul sebagai notifikasi "baru".
        if (!$request->has('after_id')) {
            return response()->json([
                'last_id' => (int) (SecurityLog::max('id') ?? 0),
                'alerts'  => [],
            ]);
        }

        $afterId = (int) $request->input('after_id', 0);
        $names   = Node::pluck('name', 'id');

        $logs = SecurityLog::query()
            ->where('id', '>', $afterId)
            ->whereIn('severity', ['WARNING', 'CRITICAL'])
            ->orderBy('id')
            ->limit(20)
            ->get(['id', 'node_id', 'category', 'severity', 'metric_value', 'details', 'source_mac', 'created_at']);

        return response()->json([
            'last_id' => $logs->max('id') ?? $afterId,
            'alerts'  => $logs->map(fn ($l) => [
                'id'           => $l->id,
                'node'         => $names[$l->node_id] ?? null,
                'category'     => $l->category,
                'severity'     => $l->severity,
                'metric_value' => $l->metric_value,
                'details'      => $l->details,
                'source_mac'   => $l->source_mac,
                'time'         => $l->created_at->format('H:i:s'),
            ]),
        ]);
    });

    // Status semua node (kartu ringkasan di Home).
    Route::get('/nodes/status', function () {
        return response()->json(
            Node::orderBy('id')->get()->map(fn (Node $n) => [
                'id'             => $n->id,
                'name'           => $n->name,
                'active'         => $n->is_active,
                'online'         => $n->isOnline(),
                'silent_seconds' => $n->silentSeconds(),
                'last_seen_text' => $n->last_seen_at?->format('d M H:i:s'),
            ])
        );
    });

    // Status semua server target (halaman Servers).
    Route::get('/servers/status', function () {
        $agg = ServerCheck::where('created_at', '>=', now()->subDay())
            ->selectRaw('server_id, count(*) as total, sum(case when ok then 1 else 0 end) as up')
            ->groupBy('server_id')->get()->keyBy('server_id');
        $nodes = Node::get()->keyBy('id');

        return response()->json(
            Server::orderBy('node_id')->orderBy('id')->get()->map(function (Server $s) use ($agg, $nodes) {
                $a = $agg->get($s->id);

                return [
                    'id'      => $s->id,
                    'node_id' => $s->node_id,
                    'state'   => $s->displayState($nodes->get($s->node_id)),
                    'latency' => $s->last_latency_ms,
                    'uptime'  => $a && $a->total > 0 ? round($a->up * 100 / $a->total, 1) : null,
                    'checks'  => (int) ($a->total ?? 0),
                    'last'    => $s->last_checked_at?->format('H:i:s'),
                    'recent'  => ServerCheck::where('server_id', $s->id)->latest('id')->take(20)->pluck('ok')->reverse()->map(fn ($v) => (bool) $v)->values(),
                ];
            })
        );
    });

    // Status node untuk denah (posisi, online, gerakan, server UP, insiden terbuka).
    Route::get('/map/status', function () {
        $servers = Server::where('enabled', true)->get()->groupBy('node_id');
        $open = SecurityLog::where('status', 'OPEN')->whereIn('severity', ['WARNING', 'CRITICAL'])
            ->selectRaw('node_id, count(*) as c')->groupBy('node_id')->pluck('c', 'node_id');
        $corrNodes = Incident::where('status', 'OPEN')->get()->pluck('node_ids')->flatten()->unique()->values();

        return response()->json([
            'correlated_open'  => Incident::where('status', 'OPEN')->count(),
            'correlated_nodes' => $corrNodes,
            'nodes' => Node::orderBy('id')->get()->map(function (Node $n) use ($servers, $open) {
                $list = $servers->get($n->id, collect());
                $online = $n->is_active && $n->isOnline();

                return [
                    'id'            => $n->id,
                    'name'          => $n->name,
                    'active'        => $n->is_active,
                    'online'        => $online,
                    'motion'        => $online && (bool) WifiWave::forNode($n->id)->latest('id')->value('detected'),
                    'x'             => $n->map_x,
                    'y'             => $n->map_y,
                    'servers_total' => $list->count(),
                    'servers_up'    => $list->filter(fn (Server $s) => $s->displayState($n) === 'UP')->count(),
                    'servers_down'  => $list->filter(fn (Server $s) => $s->displayState($n) === 'DOWN')->count(),
                    'open'          => (int) ($open[$n->id] ?? 0),
                ];
            }),
        ]);
    });

    // Ringkasan + grafik mini SEMUA node (kartu di halaman Monitoring).
    Route::get('/nodes/overview', function () {
        return response()->json(
            Node::orderBy('id')->get()->map(function (Node $n) {
                $recent = WifiWave::forNode($n->id)->latest('id')->take(30)->get()->reverse()->values();
                $last   = $recent->last();
                $live   = $n->is_active && $n->isOnline() && $last;

                return [
                    'id'             => $n->id,
                    'name'           => $n->name,
                    'active'         => $n->is_active,
                    'online'         => (bool) $live,
                    'last_seen_text' => $n->last_seen_at?->format('d M H:i:s'),
                    'latest'         => $live ? [
                        'wave'          => (float) $last->wave,
                        'threshold'     => (float) $last->threshold,
                        'detected'      => (bool) $last->detected,
                        'pps'           => (int) $last->pps,
                        'gateway_rtt'   => (float) $last->gateway_rtt,
                        'packet_loss'   => (float) $last->packet_loss,
                        'anomaly_score' => (float) $last->anomaly_score,
                        'time'          => $last->created_at->format('H:i:s'),
                    ] : null,
                    'series'         => $live ? $recent->map(fn ($w) => [
                        'wave'      => (float) $w->wave,
                        'threshold' => (float) $w->threshold,
                        'detected'  => (bool) $w->detected,
                    ])->all() : [],
                ];
            })
        );
    });

    // Kesehatan node yang sedang dipilih (indikator di sidebar).
    Route::get('/wifi-sensing/health', function () {
        $node = Node::current();

        if (!$node || !$node->last_seen_at) {
            return response()->json([
                'online' => false, 'last_seen_at' => null, 'silent_seconds' => null,
                'node' => $node?->name,
            ]);
        }

        return response()->json([
            'online'         => $node->isOnline(),
            'node'           => $node->name,
            'last_seen_at'   => $node->last_seen_at->toIso8601String(),
            'last_seen_text' => $node->last_seen_at->format('d M H:i:s'),
            'silent_seconds' => $node->silentSeconds(),
        ]);
    });

    // Data real-time node yang sedang dipilih.
    Route::get('/wifi-sensing/stream', function () {
        $node = Node::current();
        $nid  = $node?->id;

        $latestRecord = $nid ? WifiWave::forNode($nid)->latest('id')->first() : null;
        // Sumber kebenaran status online sama dengan /wifi-sensing/health dan /nodes/overview:
        // last_seen_at milik node, bukan umur record gelombang terakhir.
        $silent = $node?->silentSeconds();

        if (!$latestRecord || !$node || !$node->isOnline()) {
            return response()->json([
                'online'         => false,
                'latest'         => null,
                'history'        => [],
                'last_seen_text' => $latestRecord?->created_at->format('d M H:i:s'),
                'silent_seconds' => $silent,
                'node'           => $node?->name,
            ]);
        }

        $records = WifiWave::forNode($nid)->latest('id')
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

        $anomalies = SecurityLog::forNode($nid)->where('category', 'AI_ANOMALY')
            ->latest('id')->take(5)->get()
            ->map(fn ($l) => [
                'severity' => $l->severity,
                'metric'   => $l->metric_value,
                'time'     => $l->created_at->format('H:i:s'),
            ]);

        return response()->json([
            'online'    => true,
            'node'      => $node->name,
            'latest'    => $records->last(),
            'history'   => $records,
            'anomalies' => $anomalies,
        ]);
    });
});

// Mode router: kebijakan akses, laporan klien, status perangkat
require __DIR__ . '/router_api.php';
require __DIR__ . '/shop_api.php';
