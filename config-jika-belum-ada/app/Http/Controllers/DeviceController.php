<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Node;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    private const MAC = '/^([0-9A-Fa-f]{2}:){5}[0-9A-Fa-f]{2}$/';

    public function index()
    {
        $nodes = Node::orderBy('id')->get();
        $devices = Device::orderByRaw("case status when 'pending' then 0 when 'allowed' then 1 else 2 end")
            ->orderByDesc('connected')->orderByDesc('last_seen_at')->get()->groupBy('node_id');

        return view('pages.devices', compact('nodes', 'devices'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'node_id' => 'required|integer|exists:nodes,id',
            'mac'     => ['required', 'regex:' . self::MAC],
            'name'    => 'nullable|string|max:100',
            'status'  => 'required|in:allowed,blocked',
        ]);
        $mac = Device::normalize($data['mac']);

        Device::updateOrCreate(
            ['node_id' => $data['node_id'], 'mac' => $mac],
            ['name' => $data['name'] ?? null, 'status' => $data['status']]
        );

        return back()->with('success', "Perangkat {$mac} disimpan. ESP32 memuat kebijakan baru dalam ≤ 10 detik.");
    }

    public function setStatus(Device $device, string $status)
    {
        abort_unless(in_array($status, ['allowed', 'blocked', 'pending'], true), 404);
        $device->update(['status' => $status]);

        $txt = ['allowed' => 'diizinkan', 'blocked' => 'diblokir', 'pending' => 'dikembalikan ke menunggu'][$status];

        return back()->with('success', "{$device->mac} {$txt}. ESP32 memuat kebijakan baru dalam ≤ 10 detik.");
    }

    public function rename(Request $request, Device $device)
    {
        $data = $request->validate(['name' => 'nullable|string|max:100']);
        $device->update(['name' => $data['name'] ?? null]);

        return back()->with('success', 'Nama perangkat diperbarui.');
    }

    public function destroy(Device $device)
    {
        $device->delete();

        return back()->with('success', 'Perangkat dilupakan. Bila terhubung lagi ia muncul sebagai “menunggu”.');
    }

    /** Setujui semua perangkat yang sedang terhubung (langkah awal sebelum mengaktifkan allowlist). */
    public function approveConnected(Node $node)
    {
        $n = Device::forNode($node->id)->where('connected', true)->where('status', 'pending')->update(['status' => 'allowed']);

        return back()->with('success', "{$n} perangkat yang sedang terhubung disetujui.");
    }

    public function access(Request $request, Node $node)
    {
        $data = $request->validate([
            'access_mode' => 'required|in:open,blocklist,allowlist',
            'max_clients' => 'required|integer|between:1,8',
        ]);
        $node->forceFill($data)->save();

        return back()->with('success', "Mode akses node [{$node->name}] diubah ke {$data['access_mode']}.");
    }
}
