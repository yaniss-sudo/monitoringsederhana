<?php

namespace App\Http\Controllers;

use App\Models\Configuration;
use App\Models\Node;
use App\Models\SecurityLog;
use App\Models\WifiWave;
use Illuminate\Http\Request;

class AttackMonitorController extends Controller
{
    public function index()
    {
        $nid = Node::currentId();
        $config = Configuration::activeFor($nid);
        $latestWave = WifiWave::forNode($nid)->latest('id')->first();
        $attacks = SecurityLog::forNode($nid)->whereIn('category', [
            'DEAUTH_FLOOD', 'BEACON_FLOOD', 'EVIL_TWIN_AP', 'PROBE_FLOOD', 'LINK_DEGRADATION'
        ])->latest()->take(25)->get();

        return view('pages.checking-attack', compact('config', 'latestWave', 'attacks'));
    }

    public function storeManualTest(Request $request)
    {
        $data = $request->validate([
            'category'   => 'required|in:DEAUTH_FLOOD,BEACON_FLOOD,EVIL_TWIN_AP,PROBE_FLOOD',
            'source_mac' => ['required', 'regex:/^([0-9A-Fa-f]{2}:){5}[0-9A-Fa-f]{2}$/'],
            'pkt_rate'   => 'required|integer|min:1',
        ]);

        SecurityLog::create([
            'node_id'      => Node::currentId(),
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
