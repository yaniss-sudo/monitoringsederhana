<?php

namespace App\Http\Controllers;

use App\Models\Configuration;
use App\Models\Node;
use Illuminate\Http\Request;

class ConfigurationController extends Controller
{
    public function index()
    {
        $nid = Node::currentId();
        $configs = Configuration::forNode($nid)->orderByDesc('is_active')->latest()->get();
        $activeConfig = $configs->firstWhere('is_active', true) ?? $configs->first();

        return view('pages.configuration', compact('configs', 'activeConfig'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'profile_name'      => 'required|string|max:100',
            'server_ip'         => 'required|string|max:64',
            'esp_ip'            => 'required|string|max:64',
            'target_ssid'       => 'required|string|max:64',
            'target_bssid'      => 'nullable|string|max:32',
            'channel'           => 'required|integer|min:1|max:14',
            'csi_threshold'     => 'required|numeric|min:0.1',
            'dos_limit'         => 'required|integer|min:1',
            'sampling_interval' => 'required|integer|min:5|max:5000',
        ]);

        $nid = Node::currentId();
        Configuration::forNode($nid)->update(['is_active' => false]);
        $data['is_active'] = true;
        $data['node_id'] = $nid;

        Configuration::create($data);

        return redirect()->route('configuration.index')->with('success', 'Profil konfigurasi baru disimpan & diaktifkan.');
    }

    public function update(Request $request, Configuration $configuration)
    {
        $data = $request->validate([
            'profile_name'      => 'required|string|max:100',
            'server_ip'         => 'required|string|max:64',
            'esp_ip'            => 'required|string|max:64',
            'target_ssid'       => 'required|string|max:64',
            'target_bssid'      => 'nullable|string|max:32',
            'channel'           => 'required|integer|min:1|max:14',
            'csi_threshold'     => 'required|numeric|min:0.1',
            'dos_limit'         => 'required|integer|min:1',
            'sampling_interval' => 'required|integer|min:5|max:5000',
        ]);

        $configuration->update($data);

        return redirect()->route('configuration.index')->with('success', 'Konfigurasi berhasil diperbarui.');
    }

    public function activate(Configuration $configuration)
    {
        Configuration::forNode($configuration->node_id)->update(['is_active' => false]);
        $configuration->update(['is_active' => true]);

        return redirect()->route('configuration.index')->with('success', "Profil [{$configuration->profile_name}] diaktifkan.");
    }

    public function destroy(Configuration $configuration)
    {
        $configuration->delete();

        if (!Configuration::forNode($configuration->node_id)->where('is_active', true)->exists()) {
            Configuration::forNode($configuration->node_id)->latest()->first()?->update(['is_active' => true]);
        }

        return redirect()->route('configuration.index')->with('success', 'Profil konfigurasi dihapus.');
    }
}
