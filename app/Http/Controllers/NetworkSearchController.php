<?php

namespace App\Http\Controllers;

use App\Models\Configuration;
use App\Models\Node;
use App\Models\TargetNetwork;
use Illuminate\Http\Request;

class NetworkSearchController extends Controller
{
    public function index()
    {
        $networks = TargetNetwork::orderByDesc('is_target')->orderByDesc('rssi')->get();
        $activeConfig = Configuration::activeFor(Node::currentId());

        return view('pages.search', compact('networks', 'activeConfig'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'ssid'     => 'required|string|max:32',
            'bssid'    => ['required', 'regex:/^([0-9A-Fa-f]{2}:){5}[0-9A-Fa-f]{2}$/'],
            'channel'  => 'required|integer|min:1|max:14',
            'rssi'     => 'required|integer|min:-100|max:0',
            'security' => 'required|string|max:32',
        ]);

        TargetNetwork::updateOrCreate(['bssid' => strtoupper($data['bssid'])], $data);

        return redirect()->route('search.index')->with('success', 'Access Point ditambahkan ke daftar.');
    }

    public function select(TargetNetwork $network)
    {
        TargetNetwork::query()->update(['is_target' => false]);
        $network->update(['is_target' => true]);

        $config = Configuration::activeFor(Node::currentId());
        if ($config) {
            $config->update([
                'target_ssid'  => $network->ssid,
                'target_bssid' => $network->bssid,
                'channel'      => $network->channel,
            ]);
        }

        return redirect()->route('search.index')->with('success', "Target dikunci ke [{$network->ssid} / {$network->bssid}].");
    }

    public function destroy(TargetNetwork $network)
    {
        $network->delete();
        return redirect()->route('search.index')->with('success', 'Access Point dihapus.');
    }
}
