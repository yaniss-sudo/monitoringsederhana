<?php

namespace App\Http\Controllers;

use App\Models\ShopAdmin;
use App\Models\ShopInvoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ShopGovernanceController extends Controller
{
    /**
     * Halaman Admin Master WIDS untuk membuat & mengelola akun Admin Pengelola wids-shop
     */
    public function admins()
    {
        $admins = ShopAdmin::latest()->get();
        return view('pages.shop-admins', compact('admins'));
    }

    public function storeAdmin(Request $request)
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'email', 'unique:shop_admins,email'],
            'phone'    => ['nullable', 'string', 'max:25'],
            'password' => ['required', 'string', 'min:8'],
        ], [
            'email.unique' => 'Email tersebut sudah terdaftar sebagai Admin Pengelola Toko.',
        ]);

        ShopAdmin::create([
            'name'      => trim($data['name']),
            'email'     => strtolower(trim($data['email'])),
            'phone'     => $data['phone'] ?? null,
            'password'  => Hash::make($data['password']),
            'is_active' => true,
        ]);

        return back()->with('success', "Akun Admin Pengelola Toko ({$data['name']}) berhasil dibuat.");
    }

    public function toggleAdmin(ShopAdmin $shopAdmin)
    {
        $shopAdmin->update(['is_active' => !$shopAdmin->is_active]);
        $state = $shopAdmin->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Akun {$shopAdmin->name} berhasil {$state}.");
    }

    public function resetAdminPassword(Request $request, ShopAdmin $shopAdmin)
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:8'],
        ]);

        $shopAdmin->update(['password' => Hash::make($data['password'])]);

        return back()->with('success', "Kata sandi untuk {$shopAdmin->name} berhasil diperbarui.");
    }

    public function destroyAdmin(ShopAdmin $shopAdmin)
    {
        $name = $shopAdmin->name;
        $shopAdmin->delete();

        return back()->with('success', "Akun Admin Toko {$name} dihapus.");
    }

    /**
     * Halaman Buku Besar Semua Nota yang masuk dari wids-shop
     */
    public function invoices(Request $request)
    {
        $type = $request->input('type', 'all'); // all | wholesale | retail
        $search = trim((string) $request->input('search', ''));

        $query = ShopInvoice::query()
            ->when(in_array($type, ['wholesale', 'retail'], true), fn ($q) => $q->where('type', $type))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%' . $search . '%';
                $q->where(function ($sub) use ($like) {
                    $sub->where('invoice_code', 'like', $like)
                        ->orWhere('cashier_name', 'like', $like)
                        ->orWhere('customer_name', 'like', $like)
                        ->orWhere('node_name', 'like', $like);
                });
            });

        $invoices = $query->orderByDesc('issued_at')->orderByDesc('id')->paginate(25)->withQueryString();

        $stats = [
            'total_count'     => ShopInvoice::count(),
            'wholesale_total' => (int) ShopInvoice::where('type', ShopInvoice::TYPE_WHOLESALE)->sum('amount'),
            'retail_total'    => (int) ShopInvoice::where('type', ShopInvoice::TYPE_RETAIL)->sum('amount'),
            'total_vouchers'  => (int) ShopInvoice::where('type', ShopInvoice::TYPE_RETAIL)->sum('voucher_qty'),
        ];

        return view('pages.shop-invoices', compact('invoices', 'stats', 'type', 'search'));
    }
}
