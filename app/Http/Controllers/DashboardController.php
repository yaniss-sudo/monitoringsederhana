<?php

namespace App\Http\Controllers;

use App\Models\Configuration;
use App\Models\Device;
use App\Models\Incident;
use App\Models\Node;
use App\Models\SecurityLog;
use App\Models\TargetNetwork;
use App\Models\Voucher;
use App\Models\WifiWave;

class DashboardController extends Controller
{
    private const CATEGORY_LABEL = [
        'AI_ANOMALY'        => 'Anomali adaptif (AI)',
        'CSI_MOTION'        => 'Gerakan CSI',
        'DEAUTH_FLOOD'      => 'Deauth / disassoc flood',
        'EVIL_TWIN_AP'      => 'Evil twin / rogue AP',
        'PROBE_FLOOD'       => 'Probe flood',
        'LINK_DEGRADATION'  => 'Degradasi link',
        'BEACON_FLOOD'      => 'Beacon flood',
    ];

    public function home()
    {
        $nid = Node::currentId();
        $config = Configuration::activeFor($nid);
        $networkCount = TargetNetwork::count();
        $openIncidents = SecurityLog::forNode($nid)->where('status', 'OPEN')->count();

        $since = now()->subDay();

        $categoryCounts = SecurityLog::forNode($nid)->where('created_at', '>=', $since)
            ->selectRaw('category, count(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $summary24h = collect(self::CATEGORY_LABEL)
            ->map(fn ($label, $key) => [
                'key'   => $key,
                'label' => $label,
                'total' => (int) ($categoryCounts[$key] ?? 0),
            ])
            ->sortByDesc('total')
            ->values();

        $maxCount = max(1, $summary24h->max('total'));

        $critical24h = SecurityLog::forNode($nid)->where('created_at', '>=', $since)->where('severity', 'CRITICAL')->count();
        $total24h = SecurityLog::forNode($nid)->where('created_at', '>=', $since)->count();

        $currentNode = Node::current();
        $lastWave = $nid ? WifiWave::forNode($nid)->latest('id')->first() : null;
        $espOnline = (bool) $currentNode?->isOnline();

        $corr = Incident::where('status', 'OPEN')->latest('last_event_at')->take(3)->get();
        $corrCount = Incident::where('status', 'OPEN')->count();
        $nodeNames = Node::pluck('name', 'id');

        // --- Ringkasan Captive Portal Voucher untuk dasbor utama ---
        $voucherStats = [
            'total'   => Voucher::count(),
            'unused'  => Voucher::unused()->count(),
            'active'  => Voucher::active()->count(),
            'expired' => Voucher::expired()->count(),
        ];
        // Klien hotspot yang status perangkatnya 'allowed' (terotorisasi lewat voucher)
        $authorizedClients = Device::where('status', 'allowed')->count();

        // Daftar ringkas sesi voucher aktif terbaru
        $activeSessions = Voucher::where('status', 'active')
            ->where('expires_at', '>', now())
            ->with('node')
            ->orderBy('expires_at', 'asc')
            ->take(8)
            ->get();

        // Peringatan cepat: voucher aktif tetapi node yang dipilih masih mode 'open'
        $currentNode = Node::current();
        $accessModeWarning = null;
        if ($currentNode && $currentNode->access_mode === 'open' && $voucherStats['active'] > 0) {
            $accessModeWarning = 'Ada ' . $voucherStats['active'] . ' voucher aktif, tetapi node “' . e($currentNode->name) . '” masih dalam mode akses <b>open</b>. Ubah ke mode allowlist di halaman Devices agar hanya pemegang voucher yang dapat terhubung.';
        }

        // Ringkasan SEMUA node untuk kartu di bagian atas Home.
        $nodes = Node::orderBy('id')->get()->map(function (Node $n) use ($since) {
            $last = WifiWave::forNode($n->id)->latest('id')->first();
            $online = $n->isOnline();

            return [
                'id'       => $n->id,
                'name'     => $n->name,
                'location' => $n->location,
                'active'   => $n->is_active,
                'online'   => $online,
                'silent'   => $n->silentSeconds(),
                'seen'     => $n->last_seen_at?->format('d M, H:i:s'),
                'open'     => SecurityLog::forNode($n->id)->where('status', 'OPEN')->count(),
                'critical' => SecurityLog::forNode($n->id)->where('created_at', '>=', $since)->where('severity', 'CRITICAL')->count(),
                'motion'   => $online && (bool) $last?->detected,
                'rtt'      => $last?->gateway_rtt,
                'loss'     => $last?->packet_loss,
            ];
        });

        return view('pages.home', compact(
            'config', 'networkCount', 'openIncidents',
            'summary24h', 'maxCount', 'critical24h', 'total24h',
            'lastWave', 'espOnline', 'nodes', 'currentNode', 'corr', 'corrCount', 'nodeNames',
            'voucherStats', 'authorizedClients', 'activeSessions', 'accessModeWarning'
        ));
    }
}
