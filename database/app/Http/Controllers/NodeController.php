<?php

namespace App\Http\Controllers;

use App\Models\Configuration;
use App\Models\Server;
use App\Models\ServerCheck;
use App\Services\TelegramNotifier;
use App\Models\Node;
use App\Models\SecurityLog;
use App\Models\WifiWave;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NodeController extends Controller
{
    public function index()
    {
        $nodes = Node::orderBy('id')->get()->map(function (Node $n) {
            $n->open_incidents = SecurityLog::forNode($n->id)->where('status', 'OPEN')->count();
            return $n;
        });

        $telegramReady = app(TelegramNotifier::class)->enabled();

        return view('pages.nodes', compact('nodes', 'telegramReady'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:100',
            'location' => 'nullable|string|max:150',
        ]);

        [$plain, $hash] = Node::newToken();

        $node = new Node($data);
        $node->token_hash = $hash;
        $node->save();

        return redirect()->route('nodes.index')
            ->with('new_token', ['name' => $node->name, 'token' => $plain])
            ->with('success', "Node [{$node->name}] dibuat. Salin token-nya sekarang, tidak akan ditampilkan lagi.");
    }

    public function rotate(Node $node)
    {
        [$plain, $hash] = Node::newToken();
        $node->token_hash = $hash;
        $node->save();

        return redirect()->route('nodes.index')
            ->with('new_token', ['name' => $node->name, 'token' => $plain])
            ->with('success', "Token node [{$node->name}] diganti. Token lama langsung tidak berlaku.");
    }

    public function toggle(Node $node)
    {
        $node->update(['is_active' => !$node->is_active]);

        return redirect()->route('nodes.index')
            ->with('success', "Node [{$node->name}] " . ($node->is_active ? 'diaktifkan.' : 'dinonaktifkan; data dari ESP32-nya ditolak.'));
    }

    public function destroy(Node $node)
    {
        DB::transaction(function () use ($node) {
            WifiWave::where('node_id', $node->id)->delete();
            SecurityLog::where('node_id', $node->id)->delete();
            Configuration::where('node_id', $node->id)->delete();
            ServerCheck::where('node_id', $node->id)->delete();
            Server::where('node_id', $node->id)->delete();
            $node->delete();
        });

        return redirect()->route('nodes.index')->with('success', 'Node dan seluruh datanya dihapus.');
    }

    /** Pilih node yang sedang dilihat di dasbor (berlaku untuk semua halaman kecuali Home). */
    public function select(Request $request)
    {
        $data = $request->validate(['node_id' => 'required|integer|exists:nodes,id']);
        $request->session()->put('node_id', (int) $data['node_id']);

        if ($request->input('to') === 'monitoring') {
            return redirect()->route('monitoring.index');
        }

        return back();
    }
}
