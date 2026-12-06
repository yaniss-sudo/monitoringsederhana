@extends('layouts.app')

@section('title', 'Devices')

@section('content')
@php
    $admin = auth()->user()?->isAdmin();
    $modeText = [
        'open'      => 'Terbuka: semua boleh terhubung kecuali yang diblokir',
        'blocklist' => 'Blocklist: semua boleh kecuali yang diblokir',
        'allowlist' => 'Allowlist: HANYA perangkat yang disetujui',
    ];
@endphp
<div class="ax-card p-4">
    <h1 class="page-title">Perangkat &amp; kontrol akses router</h1>
    <p class="text-xs text-[#9ca3af] mt-1">Perangkat ini berperan sebagai router: internet dari hotspot HP, klien terhubung ke AP milik perangkat. Kebijakan di bawah diperbarui tiap ≤ 10 detik; perangkat yang tak diizinkan langsung ditendang (deauth) dan tercatat di Logs.</p>
    <p class="text-xs text-[#9ca3af] mt-1">Catatan: filter MAC adalah lapisan tambahan, bukan pengganti sandi WPA2. MAC bisa dipalsukan; HP modern juga memakai MAC acak per jaringan.</p>
</div>

@forelse($nodes as $n)
@php $list = $devices->get($n->id, collect()); @endphp
<div class="ax-card overflow-x-auto">
    <div class="px-4 pt-3 pb-2 flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-sm font-bold text-white">{{ $n->name }} <span class="ax-label">{{ $n->location }}</span></h2>
        <div class="flex gap-1.5">
            <span class="ax-badge {{ !$n->is_active ? 'ax-badge-mute' : ($n->isOnline() ? 'ax-badge-ok' : 'ax-badge-crit') }}">{{ !$n->is_active ? 'Nonaktif' : ($n->isOnline() ? 'Node online' : 'Node offline') }}</span>
            <span class="ax-badge {{ $n->access_mode === 'allowlist' ? 'ax-badge-warn' : 'ax-badge-info' }}">{{ $n->access_mode }}</span>
        </div>
    </div>

    @if($admin)
    <div class="px-4 pb-3 flex flex-wrap gap-3 items-end">
        <form method="POST" action="{{ route('nodes.access', $n) }}" class="flex flex-wrap gap-3 items-end">
            @csrf @method('PATCH')
            <div>
                <label class="label block mb-1" for="m-{{ $n->id }}">Mode akses</label>
                <select id="m-{{ $n->id }}" name="access_mode" class="ax-card-2 px-3 py-2 text-xs">
                    @foreach($modeText as $k => $t)<option value="{{ $k }}" @selected($n->access_mode === $k)>{{ $t }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="label block mb-1" for="x-{{ $n->id }}">Maks. klien</label>
                <input id="x-{{ $n->id }}" name="max_clients" type="number" min="1" max="8" value="{{ $n->max_clients }}" class="ax-card-2 px-3 py-2 text-xs w-20">
            </div>
            <button class="ax-btn">Simpan mode</button>
        </form>
        <form method="POST" action="{{ route('devices.approve', $n) }}" onsubmit="return confirm('Setujui semua perangkat yang SEKARANG terhubung?')">
            @csrf
            <button class="ax-btn ax-btn-ghost">Setujui semua yang sedang terhubung</button>
        </form>
    </div>

    <form method="POST" action="{{ route('devices.store') }}" class="px-4 pb-3 grid grid-cols-2 md:grid-cols-5 gap-3 items-end">
        @csrf
        <input type="hidden" name="node_id" value="{{ $n->id }}">
        <div>
            <label class="label block mb-1" for="a-mac-{{ $n->id }}">MAC</label>
            <input id="a-mac-{{ $n->id }}" name="mac" required placeholder="AA:BB:CC:DD:EE:FF" maxlength="17" class="w-full ax-card-2 px-3 py-2 text-xs mono">
        </div>
        <div>
            <label class="label block mb-1" for="a-name-{{ $n->id }}">Nama</label>
            <input id="a-name-{{ $n->id }}" name="name" maxlength="100" placeholder="HP Budi" class="w-full ax-card-2 px-3 py-2 text-xs">
        </div>
        <div>
            <label class="label block mb-1" for="a-st-{{ $n->id }}">Status</label>
            <select id="a-st-{{ $n->id }}" name="status" class="w-full ax-card-2 px-3 py-2 text-xs">
                <option value="allowed">Diizinkan</option><option value="blocked">Diblokir</option>
            </select>
        </div>
        <button class="ax-btn">Tambah manual</button>
    </form>
    @endif

    <table class="ax-table w-full text-xs">
        <thead><tr><th>Perangkat</th><th>MAC</th><th>Status</th><th>Koneksi</th><th>RSSI</th><th>Ditolak</th><th>Terakhir terlihat</th>@if($admin)<th>Aksi</th>@endif</tr></thead>
        <tbody>
        @forelse($list as $d)
            <tr data-device-id="{{ $d->id }}">
                <td class="font-semibold">
                    @if($admin)
                    <form method="POST" action="{{ route('devices.rename', $d) }}" class="flex gap-1">
                        @csrf @method('PATCH')
                        <input name="name" value="{{ $d->name }}" maxlength="100" placeholder="(beri nama)" aria-label="Nama perangkat {{ $d->mac }}" class="ax-card-2 px-2 py-1 text-xs w-36">
                        <button class="ax-btn ax-btn-ghost">Simpan</button>
                    </form>
                    @else {{ $d->name ?: '-' }} @endif
                </td>
                <td class="mono">{{ $d->mac }}@if($d->isRandomized()) <span class="ax-badge ax-badge-mute" title="MAC acak (privasi HP)">acak</span>@endif</td>
                <td><span data-role="status" class="ax-badge {{ ['allowed' => 'ax-badge-ok', 'blocked' => 'ax-badge-crit', 'pending' => 'ax-badge-warn'][$d->status] }}">{{ ['allowed' => 'Diizinkan', 'blocked' => 'Diblokir', 'pending' => 'Menunggu'][$d->status] }}</span></td>
                <td><span data-role="conn" class="ax-badge {{ $d->isConnectedNow() ? 'ax-badge-ok' : 'ax-badge-mute' }}">{{ $d->isConnectedNow() ? 'Terhubung' : 'Putus' }}</span></td>
                <td class="mono" data-role="rssi">{{ $d->isConnectedNow() && $d->rssi ? $d->rssi . ' dBm' : '-' }}</td>
                <td class="mono">{{ $d->deny_count }}</td>
                <td class="mono" data-role="last">{{ $d->last_seen_at?->format('d M H:i:s') ?? '-' }}</td>
                @if($admin)
                <td>
                    <div class="flex flex-wrap gap-1.5">
                        @if($d->status !== 'allowed')
                        <form method="POST" action="{{ route('devices.status', [$d, 'allowed']) }}">@csrf @method('PATCH')<button class="ax-btn">Izinkan</button></form>
                        @endif
                        @if($d->status !== 'blocked')
                        <form method="POST" action="{{ route('devices.status', [$d, 'blocked']) }}" onsubmit="return confirm('Blokir {{ $d->mac }}? Bila sedang terhubung, ia akan ditendang.')">@csrf @method('PATCH')<button class="ax-btn ax-btn-danger">Blokir</button></form>
                        @endif
                        <form method="POST" action="{{ route('devices.destroy', $d) }}" onsubmit="return confirm('Lupakan perangkat ini?')">@csrf @method('DELETE')<button class="ax-btn ax-btn-ghost">Lupakan</button></form>
                    </div>
                </td>
                @endif
            </tr>
        @empty
            <tr><td colspan="8" class="label !text-sm p-4">Belum ada perangkat. Sambungkan HP ke access point atau atau tambahkan MAC manual.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@empty
<div class="ax-card p-4 ax-label !text-sm">Belum ada node. Buat node dulu di menu Nodes.</div>
@endforelse
@endsection

@push('scripts')
<script>
(function () {
    const ST = { allowed: ['ax-badge-ok', 'Diizinkan'], blocked: ['ax-badge-crit', 'Diblokir'], pending: ['ax-badge-warn', 'Menunggu'] };
    async function tick() {
        try {
            const r = await fetch('{{ url('/api/devices/status') }}', { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!r.ok) return;
            (await r.json()).forEach(d => {
                const row = document.querySelector('[data-device-id="' + d.id + '"]');
                if (!row) return;
                const c = row.querySelector('[data-role=conn]');
                c.className = 'ax-badge ' + (d.connected ? 'ax-badge-ok' : 'ax-badge-mute');
                c.textContent = d.connected ? 'Terhubung' : 'Putus';
                row.querySelector('[data-role=rssi]').textContent = d.connected && d.rssi ? d.rssi + ' dBm' : '-';
                row.querySelector('[data-role=last]').textContent = d.last || '-';
                const s = row.querySelector('[data-role=status]');
                if (ST[d.status]) { s.className = 'ax-badge ' + ST[d.status][0]; s.textContent = ST[d.status][1]; }
            });
        } catch (e) {}
    }
    tick(); setInterval(tick, 3000);
})();
</script>
@endpush
