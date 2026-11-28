<?php

namespace App\Http\Controllers;

use App\Models\Configuration;
use App\Models\SecurityLog;
use App\Models\TargetNetwork;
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
        $config = Configuration::active();
        $networkCount = TargetNetwork::count();
        $openIncidents = SecurityLog::where('status', 'OPEN')->count();

        $since = now()->subDay();

        $categoryCounts = SecurityLog::where('created_at', '>=', $since)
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

        $critical24h = SecurityLog::where('created_at', '>=', $since)->where('severity', 'CRITICAL')->count();
        $total24h = SecurityLog::where('created_at', '>=', $since)->count();

        $lastWave = WifiWave::latest('id')->first();
        $espOnline = $lastWave && $lastWave->created_at->diffInSeconds(now()) <= 3;

        return view('pages.home', compact(
            'config', 'networkCount', 'openIncidents',
            'summary24h', 'maxCount', 'critical24h', 'total24h',
            'lastWave', 'espOnline'
        ));
    }
}
