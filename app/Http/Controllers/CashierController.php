<?php

namespace App\Http\Controllers;

use App\Models\Cashier;
use App\Models\Node;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class CashierController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'all');

        $query = Cashier::with('node')->latest();
        if (in_array($status, ['pending', 'active', 'rejected'])) {
            $query->where('status', $status);
        }

        $cashiers = $query->paginate(15)->withQueryString();

        $stats = [
            'total'    => Cashier::count(),
            'pending'  => Cashier::where('status', 'pending')->count(),
            'active'   => Cashier::where('status', 'active')->count(),
            'rejected' => Cashier::where('status', 'rejected')->count(),
        ];

        $nodes = Node::orderBy('name')->get();
        $assignedMap = Cashier::where('status', 'active')
            ->whereNotNull('node_id')
            ->pluck('name', 'node_id');

        return view('pages.cashiers', compact('cashiers', 'stats', 'status', 'nodes', 'assignedMap'));
    }

    public function approve(Request $request, Cashier $cashier)
    {
        $request->validate([
            'node_id' => ['required', 'exists:nodes,id'],
        ]);

        $taken = Cashier::where('status', 'active')
            ->where('node_id', $request->node_id)
            ->where('id', '!=', $cashier->id)
            ->exists();

        if ($taken) {
            return back()->withErrors(['node_id' => 'Node tersebut sudah dipegang oleh kasir aktif lain.']);
        }

        $cashier->update([
            'status'  => 'active',
            'node_id' => $request->node_id,
        ]);

        $this->notifyShopStatus($cashier);

        return back()->with('success', "Kasir {$cashier->name} disetujui dan ditetapkan ke node.");
    }

    public function reject(Cashier $cashier)
    {
        $cashier->update([
            'status'  => 'rejected',
            'node_id' => null,
        ]);

        $this->notifyShopStatus($cashier);

        return back()->with('success', "Akses kasir {$cashier->name} ditolak / dinonaktifkan.");
    }

    public function destroy(Cashier $cashier)
    {
        $name = $cashier->name;
        $cashier->delete();

        return back()->with('success', "Data kasir {$name} berhasil dihapus.");
    }

    private function notifyShopStatus(Cashier $cashier): void
    {
        $shopUrl = rtrim((string) env('SHOP_PUBLIC_URL', 'http://127.0.0.1:8080'), '/');
        $apiKey  = (string) config('wids_shop.api_key', env('WIDS_SHOP_API_KEY'));

        try {
            Http::withToken($apiKey)
                ->timeout(5)
                ->post("{$shopUrl}/api/wids/cashiers/status", [
                    'email'   => $cashier->email,
                    'status'  => $cashier->status,
                    'node_id' => $cashier->node_id,
                ]);
        } catch (\Throwable $e) {
            // Biarkan tetap jalan meski server wids-shop sedang offline
        }
    }
}
