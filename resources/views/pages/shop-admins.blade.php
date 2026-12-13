@extends('layouts.app')

@section('title', 'Admin Pengelola Toko')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6">
    <div class="mb-6">
        <h1 class="page-title">Admin Pengelola wids-shop</h1>
        <p class="label mt-1">Buat dan kelola akun pengelola toko yang bertugas menyetujui mitra kasir dan mengalokasikan stok voucher.</p>
    </div>

    <!-- Form Buat Akun Admin Pengelola Baru -->
    <form method="POST" action="{{ route('shop.admins.store') }}" class="ax-card p-5 mb-6">
        @csrf
        <h2 class="text-sm font-bold text-white mb-4">+ Buat Akun Admin Pengelola Baru</h2>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <div>
                <label class="ax-label block mb-1">Nama Lengkap</label>
                <input type="text" name="name" placeholder="Nama Pengelola" required class="ax-card-2 px-3 py-2 text-xs w-full">
            </div>
            <div>
                <label class="ax-label block mb-1">Email Login</label>
                <input type="email" name="email" placeholder="pengelola@axen.id" required class="ax-card-2 px-3 py-2 text-xs w-full">
            </div>
            <div>
                <label class="ax-label block mb-1">No. WhatsApp</label>
                <input type="text" name="phone" placeholder="0812..." class="ax-card-2 px-3 py-2 text-xs w-full">
            </div>
            <div>
                <label class="ax-label block mb-1">Kata Sandi Awal (min. 8)</label>
                <input type="password" name="password" placeholder="••••••••" required class="ax-card-2 px-3 py-2 text-xs w-full">
            </div>
        </div>
        <div class="mt-4">
            <button type="submit" class="ax-btn text-xs">Buat Akun Admin Toko</button>
        </div>
    </form>

    <!-- Daftar Admin Pengelola -->
    <div class="ax-card overflow-x-auto">
        <table class="ax-table w-full">
            <thead>
                <tr>
                    <th>Nama Pengelola</th>
                    <th>Email &amp; WhatsApp</th>
                    <th>Status</th>
                    <th>Reset Password</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($admins as $adm)
                <tr>
                    <td class="font-semibold">{{ $adm->name }}</td>
                    <td class="mono text-xs">
                        <div>{{ $adm->email }}</div>
                        @if($adm->phone)
                            <div class="text-neutral-400 mt-0.5">{{ $adm->phone }}</div>
                        @endif
                    </td>
                    <td>
                        <span class="ax-badge {{ $adm->is_active ? 'ax-badge-ok' : 'ax-badge-crit' }}">
                            {{ $adm->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td>
                        <form method="POST" action="{{ route('shop.admins.password', $adm) }}" class="flex items-center gap-1.5">
                            @csrf @method('PATCH')
                            <input type="password" name="password" placeholder="Sandi baru..." required class="ax-card-2 px-2.5 py-1 text-xs w-32">
                            <button type="submit" class="ax-btn ax-btn-ghost text-xs">Ubah</button>
                        </form>
                    </td>
                    <td class="text-right">
                        <div class="flex justify-end gap-1.5">
                            <form method="POST" action="{{ route('shop.admins.toggle', $adm) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="ax-btn ax-btn-ghost text-xs">
                                    {{ $adm->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('shop.admins.destroy', $adm) }}"
                                  onsubmit="return confirm('Hapus akun pengelola {{ $adm->name }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="ax-btn ax-btn-danger text-xs">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="label !text-sm p-4 text-center">Belum ada akun Admin Pengelola Toko. Buat akun pertama di atas.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
