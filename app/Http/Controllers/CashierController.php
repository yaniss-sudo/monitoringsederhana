<?php

namespace App\Http\Controllers;

use App\Models\Cashier;
use App\Models\Node;
use Illuminate\Http\Request;

class CashierController extends Controller
{
    public function index(Request $request)
    {
        $rawStatus = strtolower(trim((string) $request->input('status', 'all')));
        $status = in_array($rawStatus, ['all', 'pending', 'active', 'rejected'], true)
            ? $rawStatus
            : 'all';

        $cashiers = Cashier::with('node')
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->orderByRaw("CASE status WHEN 'pending' THEN 1 WHEN 'active' THEN 2 ELSE 3 END")
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $stats = [
            'total'    => Cashier::count(),
            'pending'  => Cashier::where('status', Cashier::STATUS_PENDING)->count(),
            'active'   => Cashier::where('status', Cashier::STATUS_ACTIVE)->count(),
            'rejected' => Cashier::where('status', Cashier::STATUS_REJECTED)->count(),
        ];

        // Daftar node aktif beserta info kasir aktif yang sedang memegangnya (1 Node = 1 Kasir)
        $nodes = Node::where('is_active', true)->orderBy('id')->get();
        $assignedMap = Cashier::where('status', Cashier::STATUS_ACTIVE)
            ->whereNotNull('node_id')
            ->pluck('name', 'node_id'); // [node_id => cashier_name]

        return view('pages.cashiers', compact('cashiers', 'stats', 'status', 'nodes', 'assignedMap'));
    }

    public function approve(Request $request, Cashier $cashier)
    {
        $data = $request->validate([
            'node_id' => ['required', 'exists:nodes,id'],
        ], [
            'node_id.required' => 'Pilih satu Node penugasan untuk kasir ini.',
        ]);

        // Pastikan 1 Node hanya dipegang oleh 1 Kasir aktif
        $conflict = Cashier::where('status', Cashier::STATUS_ACTIVE)
            ->where('node_id', $data['node_id'])
            ->where('id', '!=', $cashier->id)
            ->first();

        if ($conflict) {
            $nodeName = Node::find($data['node_id'])?->name ?? "Node #{$data['node_id']}";
            return back()->withErrors([
                'node_id' => "Node {$nodeName} sudah dipegang oleh kasir aktif ({$conflict->name}). Nonaktifkan kasir lama atau pilih Node lain.",
            ]);
        }

        $cashier->update([
            'node_id' => $data['node_id'],
            'status'  => Cashier::STATUS_ACTIVE,
        ]);

        return back()->with('success', "Kasir {$cashier->name} disetujui dan ditugaskan ke Node {$cashier->fresh()->node?->name}.");
    }

    public function reject(Cashier $cashier)
    {
        // Lepas node_id saat ditolak/dinonaktifkan agar Node tersebut tersedia untuk kasir baru
        $cashier->update([
            'status'  => Cashier::STATUS_REJECTED,
            'node_id' => null,
        ]);

        return back()->with('success', "Akses kasir {$cashier->name} ditolak / dinonaktifkan dan Node dilepas.");
    }

    public function destroy(Cashier $cashier)
    {
        $name = $cashier->name;
        $cashier->delete();

        return back()->with('success', "Data kasir {$name} berhasil dihapus.");
    }
}
