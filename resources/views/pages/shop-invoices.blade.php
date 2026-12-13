@extends('layouts.app')

@section('title', 'Semua Nota Toko')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6">
    <div class="mb-6">
        <h1 class="page-title">Buku Besar Nota wids-shop</h1>
        <p class="label mt-1">Rekap seluruh nota transaksi grosir (Kasir ke Pengelola Toko) dan penjualan ritel (Pelanggan ke Kasir).</p>
    </div>

    <!-- Statistik -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
        <div class="ax-card p-4">
            <span class="ax-label">Total Nota Tercatat</span>
            <div class="mono text-xl font-bold mt-1">{{ number_format($stats['total_count']) }}</div>
        </div>
        <div class="ax-card p-4">
            <span class="ax-label">Setoran Stok Kasir (Grosir)</span>
            <div class="mono text-xl font-bold mt-1 text-amber-400">Rp {{ number_format($stats['wholesale_total'], 0, ',', '.') }}</div>
        </div>
        <div class="ax-card p-4">
            <span class="ax-label">Penjualan ke Pelanggan (Ritel)</span>
            <div class="mono text-xl font-bold mt-1 text-emerald-400">Rp {{ number_format($stats['retail_total'], 0, ',', '.') }}</div>
        </div>
        <div class="ax-card p-4">
            <span class="ax-label">Total Voucher Terjual</span>
            <div class="mono text-xl font-bold mt-1 text-white">{{ number_format($stats['total_vouchers']) }}</div>
        </div>
    </div>

    <!-- Filter -->
    <div class="ax-card p-4 mb-6">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <select name="type" class="ax-card-2 px-3 py-2 text-xs" onchange="this.form.submit()">
                <option value="all" {{ $type === 'all' ? 'selected' : '' }}>Semua Jenis Nota</option>
                <option value="wholesale" {{ $type === 'wholesale' ? 'selected' : '' }}>Grosir (Kasir Bayar Stok)</option>
                <option value="retail" {{ $type === 'retail' ? 'selected' : '' }}>Ritel (Penjualan Pelanggan)</option>
            </select>
            <input type="search" name="search" value="{{ $search }}" placeholder="Kode nota, nama kasir, node..." class="ax-card-2 px-3 py-2 text-xs w-64 mono">
            <button type="submit" class="ax-btn ax-btn-ghost text-xs">Cari</button>
        </form>
    </div>

    <!-- Tabel Nota -->
    <div class="ax-card overflow-x-auto">
        <table class="ax-table w-full">
            <thead>
                <tr>
                    <th>Waktu &amp; Kode Nota</th>
                    <th>Jenis</th>
                    <th>Lokasi Node</th>
                    <th>Kasir / Mitra</th>
                    <th>Pembeli &amp; Rincian</th>
                    <th class="text-right">Nominal</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoices as $inv)
                <tr>
                    <td class="mono text-xs">
                        <div class="font-bold text-white">{{ $inv->invoice_code }}</div>
                        <div class="text-neutral-400 mt-0.5">{{ ($inv->issued_at ?? $inv->created_at)->format('d M Y, H:i') }}</div>
                    </td>
                    <td>
                        @if($inv->type === 'wholesale')
                            <span class="ax-badge ax-badge-warn">Grosir Stok</span>
                        @else
                            <span class="ax-badge ax-badge-ok">Ritel Voucher</span>
                        @endif
                    </td>
                    <td class="text-xs">{{ $inv->node_name ?? '-' }}</td>
                    <td class="text-xs">
                        <div class="font-semibold">{{ $inv->cashier_name ?? '-' }}</div>
                        @if($inv->cashier_email)
                            <div class="mono text-neutral-400">{{ $inv->cashier_email }}</div>
                        @endif
                    </td>
                    <td class="text-xs">
                        <div>{{ $inv->description }} ({{ $inv->voucher_qty }}x)</div>
                        @if($inv->customer_name)
                            <div class="text-neutral-400 mt-0.5">Pihak: {{ $inv->customer_name }} &middot; {{ strtoupper($inv->payment_method) }}</div>
                        @endif
                    </td>
                    <td class="mono text-xs font-bold text-right">
                        Rp {{ number_format($inv->amount, 0, ',', '.') }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="label !text-sm p-4 text-center">Belum ada nota yang tercatat dari wids-shop.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4 flex justify-end">
        {{ $invoices->links() }}
    </div>
</div>
@endsection
