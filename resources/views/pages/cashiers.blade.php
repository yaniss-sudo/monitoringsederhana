@extends('layouts.app')

@section('title', 'Manajemen Kasir')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
        <div>
            <h1 class="page-title">Manajemen Kasir Toko</h1>
            <p class="label mt-1">Verifikasi identitas KTP/foto pendaftar dan tetapkan satu Node WiFi untuk setiap kasir aktif.</p>
        </div>
    </div>

    <!-- Kartu ringkasan statistik -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
        <div class="ax-card p-4">
            <span class="ax-label">Total Kasir</span>
            <div class="mono text-xl font-bold mt-1">{{ $stats['total'] }}</div>
        </div>
        <div class="ax-card p-4">
            <span class="ax-label">Menunggu Verifikasi</span>
            <div class="mono text-xl font-bold mt-1 text-amber-400">{{ $stats['pending'] }}</div>
        </div>
        <div class="ax-card p-4">
            <span class="ax-label">Aktif Bertugas</span>
            <div class="mono text-xl font-bold mt-1 text-emerald-400">{{ $stats['active'] }}</div>
        </div>
        <div class="ax-card p-4">
            <span class="ax-label">Ditolak / Nonaktif</span>
            <div class="mono text-xl font-bold mt-1 text-red-400">{{ $stats['rejected'] }}</div>
        </div>
    </div>

    <!-- Filter status -->
    <div class="ax-card p-4 mb-6">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <label class="label hidden sm:block">Filter Status</label>
            <select name="status" class="ax-card-2 px-3 py-2 text-xs" onchange="this.form.submit()">
                <option value="all" {{ $status === 'all' ? 'selected' : '' }}>Semua Status</option>
                <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Aktif</option>
                <option value="rejected" {{ $status === 'rejected' ? 'selected' : '' }}>Ditolak / Nonaktif</option>
            </select>
        </form>
    </div>

    <!-- Tabel kasir -->
    <div class="ax-card overflow-x-auto">
        <table class="ax-table w-full">
            <thead>
                <tr>
                    <th>Identitas Kasir</th>
                    <th>Kontak &amp; Alamat</th>
                    <th>Berkas Foto</th>
                    <th>Status</th>
                    <th>Penempatan Node (1 Kasir = 1 Node)</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($cashiers as $c)
                <tr>
                    <td>
                        <div class="font-semibold">{{ $c->name }}</div>
                        <div class="mono text-xs text-neutral-400 mt-0.5">NIK: {{ $c->nik ?? '-' }}</div>
                    </td>
                    <td class="text-xs max-w-xs">
                        <div class="mono">{{ $c->email }}</div>
                        @if($c->phone)
                            <div class="mono text-neutral-400 mt-0.5">WA: {{ $c->phone }}</div>
                        @endif
                        @if($c->address)
                            <div class="text-neutral-400 mt-1 line-clamp-2" title="{{ $c->address }}">{{ $c->address }}</div>
                        @endif
                    </td>
                    <td>
                        <div class="flex flex-wrap gap-1.5">
                            @if($c->ktp_photo_url)
                                <button type="button"
                                        onclick="openDocModal('{{ $c->ktp_photo_url }}', 'Foto KTP — {{ addslashes($c->name) }} (NIK: {{ $c->nik }})')"
                                        class="ax-btn ax-btn-ghost text-xs">
                                    Lihat KTP
                                </button>
                            @endif
                            @if($c->selfie_photo_url)
                                <button type="button"
                                        onclick="openDocModal('{{ $c->selfie_photo_url }}', 'Foto Diri — {{ addslashes($c->name) }}')"
                                        class="ax-btn ax-btn-ghost text-xs">
                                    Foto Diri
                                </button>
                            @endif
                            @if(!$c->ktp_photo_url && !$c->selfie_photo_url)
                                <span class="text-xs text-neutral-500">-</span>
                            @endif
                        </div>
                    </td>
                    <td>
                        @php
                            $badge = [
                                'pending'  => ['ax-badge-mute', 'Menunggu'],
                                'active'   => ['ax-badge-ok', 'Aktif'],
                                'rejected' => ['ax-badge-crit', 'Ditolak'],
                            ][$c->status] ?? ['ax-badge-mute', $c->status];
                        @endphp
                        <span class="ax-badge {{ $badge[0] }}">{{ $badge[1] }}</span>
                    </td>
                    <td>
                        <form id="approve-form-{{ $c->id }}" method="POST" action="{{ route('cashiers.approve', $c) }}">
                            @csrf @method('PATCH')
                            <select name="node_id" class="ax-card-2 px-2.5 py-1.5 text-xs" required>
                                <option value="">-- Pilih 1 Node --</option>
                                @foreach($nodes as $n)
                                    @php
                                        $holder = $assignedMap->get($n->id);
                                        $takenByOther = $holder && $holder !== $c->name;
                                    @endphp
                                    <option value="{{ $n->id }}"
                                        {{ (int) $c->node_id === (int) $n->id ? 'selected' : '' }}
                                        {{ $takenByOther ? 'disabled' : '' }}>
                                        {{ $n->name }} {{ $n->location ? "({$n->location})" : '' }}
                                        {{ $takenByOther ? "— Dipegang {$holder}" : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    </td>
                    <td class="text-right">
                        <div class="flex flex-wrap justify-end gap-1.5">
                            <button type="submit" form="approve-form-{{ $c->id }}" class="ax-btn text-xs">
                                {{ $c->status === 'active' ? 'Ganti Node' : 'Setujui & Tetapkan' }}
                            </button>

                            @if($c->status !== 'rejected')
                                <form method="POST" action="{{ route('cashiers.reject', $c) }}"
                                      onsubmit="return confirm('Tolak atau nonaktifkan akses kasir {{ $c->name }}? Node miliknya akan dilepas.')">
                                    @csrf @method('PATCH')
                                    <button class="ax-btn ax-btn-danger text-xs">
                                        {{ $c->status === 'pending' ? 'Tolak' : 'Nonaktifkan' }}
                                    </button>
                                </form>
                            @endif

                            <form method="POST" action="{{ route('cashiers.destroy', $c) }}"
                                  onsubmit="return confirm('Hapus permanen data kasir {{ $c->name }}?')">
                                @csrf @method('DELETE')
                                <button class="ax-btn ax-btn-ghost text-xs">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="label !text-sm p-4 text-center">
                        Belum ada pendaftaran kasir. Calon kasir dapat mendaftar melalui halaman toko (<code>/kasir/daftar</code>).
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4 flex justify-end">
        {{ $cashiers->links() }}
    </div>
</div>

<!-- Modal Pratinjau Dokumen KTP / Foto Diri -->
<div id="doc-modal" class="hidden fixed inset-0 z-50 bg-black/80 flex items-center justify-center p-4" onclick="if(event.target === this) closeDocModal()">
    <div class="ax-card max-w-lg w-full p-4 space-y-3">
        <div class="flex items-center justify-between gap-2 border-b border-[#29292d] pb-2">
            <strong id="doc-modal-title" class="text-sm text-white">Pratinjau Dokumen</strong>
            <button type="button" onclick="closeDocModal()" class="ax-btn ax-btn-ghost text-xs">Tutup</button>
        </div>
        <div class="bg-black/50 rounded-lg overflow-hidden flex items-center justify-center max-h-[70vh]">
            <img id="doc-modal-img" src="" alt="Dokumen identitas kasir" class="max-h-[70vh] w-auto object-contain">
        </div>
    </div>
</div>

@push('scripts')
<script>
function openDocModal(src, title) {
    document.getElementById('doc-modal-img').src = src;
    document.getElementById('doc-modal-title').textContent = title;
    document.getElementById('doc-modal').classList.remove('hidden');
}
function closeDocModal() {
    document.getElementById('doc-modal').classList.add('hidden');
    document.getElementById('doc-modal-img').src = '';
}
</script>
@endpush
@endsection
