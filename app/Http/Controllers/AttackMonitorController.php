<?php

namespace App\Http\Controllers;

use App\Models\Configuration;
use App\Models\SecurityLog;
use App\Models\WifiWave;
use Illuminate\Http\Request;

class AttackMonitorController extends Controller
{
    public function index()
    {
        $config = Configuration::active();
        $latestWave = WifiWave::latest('id')->first();
        $attacks = SecurityLog::whereIn('category', [
            'DEAUTH_FLOOD', 'BEACON_FLOOD', 'EVIL_TWIN_AP', 'PROBE_FLOOD', 'LINK_DEGRADATION'
        ])->latest()->take(25)->get();

        return view('pages.checking-attack', compact('config', 'latestWave', 'attacks'));
    }

    public function storeManualTest(Request $request)
    {
        $data = $request->validate([
            'category'   => 'required|in:DEAUTH_FLOOD,BEACON_FLOOD,EVIL_TWIN_AP,PROBE_FLOOD',
            'source_mac' => 'required|string|max:32',
            'pkt_rate'   => 'required|integer|min:1',
        ]);

        SecurityLog::create([
            'category'     => $data['category'],
            'severity'     => 'CRITICAL',
            'metric_value' => "{$data['pkt_rate']} pkt/s",
            'source_mac'   => strtoupper($data['source_mac']),
            'details'      => "Simulasi / catatan manual insiden Layer-2 WIDS",
            'status'       => 'OPEN',
        ]);

        return redirect()->route('attack.index')->with('success', 'Insiden WIDS dicatat ke log forensik.');
    }

    public function resolve(SecurityLog $log)
    {
        $log->update(['status' => 'RESOLVED']);
        return redirect()->route('attack.index')->with('success', 'Status insiden ditandai RESOLVED.');
    }
}
