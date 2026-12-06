<?php

namespace App\Http\Controllers;

use App\Models\Node;
use App\Models\Server;
use App\Models\ServerCheck;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ServerController extends Controller
{
    private const MAX_PER_NODE = 8; // sesuai batas MAX_TARGETS di firmware

    private function rules(): array
    {
        return [
            'node_id' => 'required|integer|exists:nodes,id',
            'name'    => 'required|string|max:100',
            'type'    => 'required|in:tcp,ping',
            // IPv4 atau nama host; tanpa spasi, '|' atau karakter lain yang bisa merusak format ke ESP32.
            'host'    => ['required', 'string', 'max:253', 'regex:/^(?:[A-Za-z0-9](?:[A-Za-z0-9\-]{0,61}[A-Za-z0-9])?\.)*[A-Za-z0-9](?:[A-Za-z0-9\-]{0,61}[A-Za-z0-9])?$/'],
            'port'    => 'nullable|required_if:type,tcp|integer|between:1,65535',
        ];
    }

    public function index()
    {
        $nodes = Node::orderBy('id')->with('servers')->get();

        return view('pages.servers', compact('nodes'));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        if ($data['type'] === 'ping') {
            $data['port'] = null;
        }

        if (Server::where('node_id', $data['node_id'])->count() >= self::MAX_PER_NODE) {
            return back()->withErrors(['name' => 'Satu node maksimal ' . self::MAX_PER_NODE . ' server target.'])->withInput();
        }

        Server::create($data + ['enabled' => true]);

        return redirect()->route('servers.index')->with('success', 'Server target ditambahkan. ESP32 akan memuatnya dalam ≤ 30 detik.');
    }

    public function update(Request $request, Server $server)
    {
        $data = $request->validate($this->rules());
        if ($data['type'] === 'ping') {
            $data['port'] = null;
        }

        $moved = (int) $data['node_id'] !== $server->node_id;
        $server->fill($data);
        if ($moved || $server->isDirty(['host', 'port', 'type'])) {
            // Target berubah: hasil lama tidak relevan lagi.
            $server->fill(['status' => 'UNKNOWN', 'consecutive_failures' => 0, 'last_latency_ms' => null, 'last_checked_at' => null]);
        }
        $server->save();

        return redirect()->route('servers.index')->with('success', 'Server target diperbarui.');
    }

    public function toggle(Server $server)
    {
        $server->update(['enabled' => !$server->enabled]);

        return redirect()->route('servers.index')
            ->with('success', "Server [{$server->name}] " . ($server->enabled ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    public function destroy(Server $server)
    {
        DB::transaction(function () use ($server) {
            ServerCheck::where('server_id', $server->id)->delete();
            $server->delete();
        });

        return redirect()->route('servers.index')->with('success', 'Server target dihapus.');
    }
}
