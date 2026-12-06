@extends('layouts.app')

@section('title', 'Vouchers')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6">
    <!-- Judul & aksi cepat -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
        <div>
            <h1 class="page-title">Manajemen Voucher Hotspot</h1>
            <p class="label mt-1">Buat, pantau, dan cabut kode akses Captive Portal untuk klien router.</p>
        </div>

        <form action="{{ route('vouchers.generate') }}" method="POST" class="flex flex-wrap items-center gap-3">
            @csrf
            <div class="flex flex-col gap-1">
                <label class="ax-label">Jumlah</label>
                <input type="number" name="count" value="5" min="1" max="50" required
                       class="ax-card-2 px-3 py-2 text-xs w-24 mono">
            </div>
            <div class="flex flex-col gap-1">
                <label class="ax-label">Durasi (Menit)</label>
                <select name="duration_minutes" class="ax-card-2 px-3 py-2 text-xs">
                    <option value="15">15 Menit</option>
                    <option value="30">30 Menit</option>
                    <option value="60" selected>1 Jam (60m)</option>
                    <option value="180">3 Jam (180m)</option>
                    <option value="720">12 Jam (720m)</option>
                    <option value="1440">24 Jam (1440m)</option>
                </select>
            </div>
            <button class="ax-btn">Generate</button>
        </form>
    </div>

    <!-- Alert flash -->
    @if(session('success'))
        <div class="ax-card border-l-4 border-l-emerald-700 px-4 py-3 mb-6 text-sm text-white">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="ax-card border-l-4 border-l-red-700 px-4 py-3 mb-6 text-sm text-red-400">
            {{ session('error') }}
        </div>
    @endif

<!-- Kartu ringkasan statistik -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
    <div class="ax-card p-4">
        <span class="ax-label">Total Voucher</span>
        <div class="mono text-xl font-bold mt-1">{{ $stats['total'] }}</div>
    </div>
    <div class="ax-card p-4">
        <span class="ax-label">Tersedia (Unused)</span>
        <div class="mono text-xl font-bold mt-1 text-white">{{ $stats['unused'] }}</div>
    </div>
    <div class="ax-card p-4">
        <span class="ax-label">Aktif</span>
        <div class="mono text-xl font-bold mt-1 text-emerald-400">{{ $stats['active'] }}</div>
    </div>
    <div class="ax-card p-4">
        <span class="ax-label">Kedaluwarsa</span>
        <div class="mono text-xl font-bold mt-1 text-red-400">{{ $stats['expired'] }}</div>
    </div>
</div>

<!-- Filter status + pencarian -->
<div class="ax-card p-4 mb-6">
    <form method="GET" class="flex flex-wrap items-center gap-3">
        <label class="label hidden sm:block">Status</label>
        <select name="status" class="ax-card-2 px-3 py-2 text-xs" onchange="this.form.submit()">
            <option value="all" {{ $status === 'all' ? 'selected' : '' }}>Semua Status</option>
            <option value="unused" {{ $status === 'unused' ? 'selected' : '' }}>Tersedia</option>
            <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Aktif</option>
            <option value="expired" {{ $status === 'expired' ? 'selected' : '' }}>Kedaluwarsa</option>
        </select>
        <div class="flex flex-col gap-1 w-full md:w-auto">
            <label class="label hidden sm:block">Cari kode / MAC</label>
            <input type="search" name="search" value="{{ $search }}"
                   placeholder="Kode voucher atau MAC…"
                   class="ax-card-2 px-3 py-2 text-xs w-full md:w-48 mono">
        </div>
        <button type="submit" class="ax-btn ax-btn-ghost text-xs">Cari</button>
        @if($search !== '')
            <a href="{{ route('vouchers.index', ['status' => $status]) }}" class="ax-btn ax-btn-ghost text-xs">Reset</a>
        @endif
    </form>
    <div class="mt-3 flex flex-wrap gap-2">
        @if(auth()->user()?->isAdmin())
            <form method="POST" action="{{ route('vouchers.purge') }}"
                  onsubmit="return confirm('Hapus SEMUA voucher kedaluwarsa? Tindakan tidak dapat dibatalkan.')"
                  class="inline">
                @csrf @method('DELETE')
                <button class="ax-btn ax-btn-danger text-xs">Hapus Semua Expired</button>
            </form>
        @endif
    </div>
</div>

<!-- Tabel voucher -->
<div class="ax-card overflow-x-auto">
    <table class="ax-table w-full">
        <thead>
            <tr>
                <th>Kode Voucher</th>
                <th>Durasi</th>
                <th>Status</th>
                <th class="mono">MAC Perangkat</th>
                <th>Node</th>
                <th>Diaktifkan</th>
                <th>Kedaluwarsa</th>
                <th class="mono">Sisa Waktu</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
                @forelse($vouchers as $v)
                <tr>
                    <td class="mono font-semibold">{{ $v->code }}</td>
                    <td>{{ $v->duration_minutes }} menit</td>
                    <td>
                        @php
                            $badge = [
                                'unused' => ['ax-badge-mute', 'Tersedia'],
                                'active' => ['ax-badge-ok', 'Aktif'],
                                'expired' => ['ax-badge-crit', 'Kedaluwarsa'],
                            ][$v->status] ?? ['ax-badge-mute', '-'];
                        @endphp
                        <span class="ax-badge {{ $badge[0] }}">{{ $badge[1] }}</span>
                    </td>
                    <td class="mono text-xs">{{ $v->mac_address ?? '-' }}</td>
                    <td>{{ $v->node?->name ?? '-' }}</td>
                    <td class="mono text-xs">{{ $v->activated_at ? $v->activated_at->format('d M, H:i') : '-' }}</td>
                    <td class="mono text-xs">{{ $v->expires_at ? $v->expires_at->format('d M, H:i') : '-' }}</td>
                    <td class="mono text-xs">
                        @if($v->status === 'active')
                            {{ $v->remainingMinutes() }} menit
                        @else
                            –
                        @endif
                    </td>
                    <td class="text-right">
                        <div class="flex flex-wrap justify-end gap-1.5">
                            <!-- Salin kode -->
                            <button class="ax-btn ax-btn-ghost text-xs" onclick="copyCode('{{ $v->code }}', this)" title="Salin kode voucher">
                                <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                Salin
                            </button>
                            @if(auth()->user()?->isAdmin())
                                @if($v->status === 'active')
                                    <form method="POST" action="{{ route('vouchers.revoke', $v) }}"
                                          onsubmit="return confirm('Cabut akses voucher {{ $v->code }}? Perangkat akan dicabut dan dikembalikan ke status menunggu.')">
                                        @csrf @method('PATCH')
                                        <button class="ax-btn ax-btn-danger text-xs">Cabut Akses</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('vouchers.destroy', $v) }}"
                                      onsubmit="return confirm('Hapus voucher {{ $v->code }}?')">
                                    @csrf @method('DELETE')
                                    <button class="ax-btn ax-btn-ghost text-xs">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="label !text-sm p-4 text-center">Belum ada kode voucher. Klik <strong>Generate</strong> di atas untuk membuat kode baru.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4 flex justify-end">
        {{ $vouchers->links() }}
    </div>
</div>

@push('scripts')
<script>
function copyCode(code, btn) {
    navigator.clipboard.writeText(code).then(function () {
        const old = btn.innerHTML;
        btn.innerHTML = '<span class="text-emerald-400 font-bold">Disalin!</span>';
        btn.classList.add('bg-emerald-100');
        setTimeout(function () {
            btn.innerHTML = old;
            btn.classList.remove('bg-emerald-100');
        }, 1400);
    }, function () {
        // Fallback untuk browser yang tidak mendukung Clipboard API
        const ta = document.createElement('textarea');
        ta.value = code;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.focus();
        ta.select();
        try { document.execCommand('copy'); } catch (e) {}
        document.body.removeChild(ta);
    });
}
</script>
@endpush
@endsection
