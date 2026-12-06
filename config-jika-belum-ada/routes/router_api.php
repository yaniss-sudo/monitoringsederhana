<?php

use App\Http\Controllers\VoucherController;
use App\Models\Device;
use App\Models\Node;
use App\Models\SecurityLog;
use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Mode router: kebijakan akses + laporan klien + captive portal dari ESP32
| (di-require dari routes/api.php, jadi otomatis berawalan /api)
|--------------------------------------------------------------------------
*/

// Kebijakan akses untuk node ini, teks ringan agar mudah diurai ESP32:
//   M|mode|max_klien      mode: open | blocklist | allowlist
//   A|AA:BB:CC:DD:EE:FF   perangkat diizinkan
//   B|AA:BB:CC:DD:EE:FF   perangkat diblokir (selalu menang atas A)
Route::middleware(['throttle:node-ingest', 'node'])->get('/node/policy', function (Request $request) {
    /** @var Node $node */
    $node  = $request->attributes->get('node');
    $lines = ["M|{$node->access_mode}|{$node->max_clients}"];

    // Otomatis cabut status 'allowed' jika masa aktif voucher perangkat sudah habis
    $expiredMacs = Voucher::where('node_id', $node->id)
        ->where('status', 'active')
        ->where('expires_at', '<=', now())
        ->pluck('mac_address');

    if ($expiredMacs->isNotEmpty()) {
        Voucher::where('node_id', $node->id)
            ->whereIn('mac_address', $expiredMacs)
            ->where('status', 'active')
            ->update(['status' => 'expired']);

        Device::forNode($node->id)
            ->whereIn('mac', $expiredMacs)
            ->where('status', 'allowed')
            ->update(['status' => 'pending']);
    }

    foreach (Device::forNode($node->id)->whereIn('status', ['allowed', 'blocked'])->orderBy('id')->take(120)->get(['mac', 'status']) as $d) {
        $lines[] = ($d->status === 'allowed' ? 'A|' : 'B|') . $d->mac;
    }

    return response(implode("\n", $lines), 200)->header('Content-Type', 'text/plain');
});

// Laporan ESP32 tiap beberapa detik: siapa yang sedang terhubung, siapa yang ditendang,
// dan statistik serangan sisi AP (auth flood, klien yang membanjiri trafik).
Route::middleware(['throttle:node-ingest', 'node'])->post('/node/clients', function (Request $request) {
    /** @var Node $node */
    $node = $request->attributes->get('node');
    $nid  = $node->id;
    $mac  = '/^([0-9A-Fa-f]{2}:){5}[0-9A-Fa-f]{2}$/';

    $v = $request->validate([
        'clients'     => 'nullable|array|max:16',
        'clients.*.m' => ['required', 'regex:' . $mac],
        'clients.*.r' => 'nullable|integer|between:-127,0',
        'denied'      => 'nullable|array|max:32',
        'denied.*.m'  => ['required', 'regex:' . $mac],
        'denied.*.n'  => 'required|integer|between:1,100000',
        'auth_pps'    => 'nullable|integer|between:0,1000000',
        'auth_mac'    => ['nullable', 'regex:' . $mac],
        'flood'       => 'nullable|array|max:8',
        'flood.*.m'   => ['required', 'regex:' . $mac],
        'flood.*.p'   => 'required|integer|between:0,10000000',
    ]);

    $log = function (string $category, string $severity, string $metric, string $details, ?string $src = null) use ($nid) {
        SecurityLog::create([
            'node_id' => $nid, 'category' => $category, 'severity' => $severity,
            'metric_value' => $metric, 'source_mac' => $src, 'details' => $details, 'status' => 'OPEN',
        ]);
    };

    $touch = function (string $m) use ($nid): array {
        $m = Device::normalize($m);
        $d = Device::firstOrCreate(['node_id' => $nid, 'mac' => $m], ['status' => 'pending', 'first_seen_at' => now()]);

        return [$d, $d->wasRecentlyCreated];
    };

    $mode    = $node->access_mode;
    $seen    = [];

    // 1) Klien yang sedang terhubung
    foreach ($v['clients'] ?? [] as $c) {
        [$d, $new] = $touch($c['m']);
        $seen[] = $d->mac;

        if (!$d->connected) {
            $d->connect_count++;
        }
        $d->fill(['connected' => true, 'rssi' => $c['r'] ?? null, 'last_seen_at' => now()])->save();

        if ($new) {
            $log('UNKNOWN_DEVICE', $mode === 'allowlist' ? 'WARNING' : 'INFO', 'Perangkat baru',
                "Perangkat baru terhubung ke router node “{$node->name}” dan menunggu persetujuan", $d->mac);
        }
    }
    Device::forNode($nid)->where('connected', true)->whereNotIn('mac', $seen ?: ['-'])->update(['connected' => false]);

    // 2) Perangkat yang ditolak ESP32 (ditendang karena tak diizinkan / diblokir / melebihi batas)
    foreach ($v['denied'] ?? [] as $x) {
        [$d, $new] = $touch($x['m']);
        $d->fill(['deny_count' => $d->deny_count + (int) $x['n'], 'last_seen_at' => now()])->save();

        if ($d->status === 'blocked') {
            if (Cache::add("blocked_try_{$nid}_{$d->mac}", true, 60)) {
                $log('BLOCKED_ATTEMPT', 'WARNING', "{$x['n']}× ditolak",
                    'Perangkat yang DIBLOKIR mencoba terhubung ke router' . ($d->name ? " ({$d->name})" : ''), $d->mac);
            }
        } elseif ($d->status === 'pending' && ($new || Cache::add("unknown_try_{$nid}_{$d->mac}", true, 120))) {
            $log('UNKNOWN_DEVICE', 'WARNING', "{$x['n']}× ditolak",
                'Perangkat tak dikenal mencoba terhubung dan ditolak; setujui di menu Devices bila itu milikmu', $d->mac);
        }
    }

    // 3) Auth/assoc flood terhadap AP milik ESP32
    $limit = (int) config('wids.auth_flood_limit', 20);
    $authPps = (int) ($v['auth_pps'] ?? 0);
    if ($authPps >= $limit && Cache::add("auth_flood_{$nid}", true, 10)) {
        $log('AUTH_FLOOD', 'CRITICAL', "{$authPps} frame/s",
            "Banjir permintaan auth/asosiasi ke AP router (batas {$limit}/s), terindikasi serangan DoS atau brute-force", $v['auth_mac'] ?? 'UNKNOWN');
    }

    // 4) Klien yang membanjiri trafik lewat router
    $floodLimit = (int) config('wids.client_flood_pps', 600);
    foreach ($v['flood'] ?? [] as $f) {
        if ((int) $f['p'] < $floodLimit) {
            continue;
        }
        $m = Device::normalize($f['m']);
        if (Cache::add("client_flood_{$nid}_{$m}", true, 30)) {
            $log('CLIENT_FLOOD', 'WARNING', "{$f['p']} frame/s",
                "Klien mengirim trafik sangat tinggi lewat router (batas {$floodLimit}/s)", $m);

            if (config('wids.auto_block_flood', false)) {
                Device::forNode($nid)->where('mac', $m)->update(['status' => 'blocked']);
            }
        }
    }

    return response()->json(['status' => 'ok']);
});

// Captive Portal: verifikasi kode voucher dari client yang terhubung ke ESP32
Route::middleware(['throttle:node-ingest', 'node'])->prefix('portal')->group(function () {
    Route::post('/verify', [VoucherController::class, 'verify']);
    Route::get('/active-clients', [VoucherController::class, 'activeClients']);
});

// Polling dasbor: status terhubung/RSSI tiap perangkat.
Route::middleware(['web', 'auth'])->get('/devices/status', function () {
    return response()->json(
        Device::orderBy('id')->get()->map(fn (Device $d) => [
            'id'        => $d->id,
            'connected' => $d->isConnectedNow(),
            'rssi'      => $d->rssi,
            'status'    => $d->status,
            'last'      => $d->last_seen_at?->format('d M H:i:s'),
        ])
    );
});
