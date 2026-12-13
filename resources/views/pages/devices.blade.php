@extends('layouts.app')

@section('title', 'Devices')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/oversee-devices.css') }}">
@endpush

@section('content')
@php
    $admin = auth()->user()?->isAdmin();
    $modeText = [
        'open'      => 'Terbuka: semua boleh terhubung kecuali yang diblokir',
        'blocklist' => 'Blocklist: semua boleh kecuali yang diblokir',
        'allowlist' => 'Allowlist: HANYA perangkat yang disetujui',
    ];

    $initialDevices = [];
    foreach ($nodes as $n) {
        foreach ($devices->get($n->id, collect()) as $d) {
            $initialDevices[] = [
                'id'         => $d->id,
                'node_id'    => $n->id,
                'node_name'  => $n->name,
                'name'       => $d->name ?: $d->mac,
                'mac'        => $d->mac,
                'status'     => $d->status,
                'connected'  => $d->isConnectedNow(),
                'rssi'       => $d->rssi,
                'deny_count' => $d->deny_count,
            ];
        }
    }
@endphp

<div id="devices-root" data-status-url="{{ url('/api/devices/status') }}" class="space-y-4">
    <div class="ax-card p-4">
        <h1 class="page-title">Perangkat &amp; kontrol akses router</h1>
        <p class="text-xs text-[#9ca3af] mt-1">Perangkat ini berperan sebagai router: internet dari hotspot HP, klien terhubung ke AP milik perangkat. Kebijakan di bawah diperbarui tiap &le; 10 detik; perangkat yang tak diizinkan langsung ditendang (deauth) dan tercatat di Logs.</p>
        <p class="text-xs text-[#9ca3af] mt-1">Catatan: filter MAC adalah lapisan tambahan, bukan pengganti sandi WPA2. MAC bisa dipalsukan; HP modern juga memakai MAC acak per jaringan.</p>
    </div>

    <!-- Radar 3D Klien & Perisai Kontrol Akses -->
    <div class="ax-card overflow-hidden">
        <div class="p-4 border-b border-[#3d2618] flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-semibold text-white">Radar Klien &amp; Perisai Akses 3D</h2>
                <p class="label mt-0.5">Klien terhubung berada di dalam zona perisai; perangkat diblokir ditahan di luar perimeter. Klik titik untuk menyorot baris tabel.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3 text-xs text-muted">
                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-emerald-400"></span>Terhubung</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-amber-400"></span>Menunggu</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-rose-500"></span>Diblokir</span>
            </div>
        </div>

        <div id="devices-3d-stage" class="ax-dev3d-stage" data-initial-devices='@json($initialDevices)'>
            <div class="ax-dev3d-controls">
                <button type="button" data-dev3d-filter="all" class="ax-dev3d-btn is-active">Semua</button>
                <button type="button" data-dev3d-filter="connected" class="ax-dev3d-btn">Terhubung</button>
                <button type="button" data-dev3d-filter="blocked" class="ax-dev3d-btn">Diblokir</button>
                <button type="button" id="dev3d-btn-rotate" class="ax-dev3d-btn">Auto-Rotate</button>
                <button type="button" id="dev3d-btn-reset" class="ax-dev3d-btn">Reset Sudut</button>
            </div>
            <div id="dev3d-hud" class="ax-dev3d-hud is-hidden" aria-live="polite">
                <div class="flex items-center justify-between gap-3">
                    <span id="dev3d-hud-name" class="text-xs font-bold text-white">&ndash;</span>
                    <span id="dev3d-hud-status" class="text-[11px] font-bold">&ndash;</span>
                </div>
                <div id="dev3d-hud-meta" class="mono text-[11px] text-muted mt-1">&ndash;</div>
            </div>
        </div>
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
            <thead>
                <tr>
                    <th>Perangkat</th>
                    <th>MAC</th>
                    <th>Status</th>
                    <th>Koneksi</th>
                    <th>RSSI</th>
                    <th>Ditolak</th>
                    <th>Terakhir terlihat</th>
                    @if($admin)<th>Aksi</th>@endif
                </tr>
            </thead>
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
                <tr><td colspan="{{ $admin ? 8 : 7 }}" class="label !text-sm p-4">Belum ada perangkat. Sambungkan HP ke access point atau tambahkan MAC manual.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @empty
    <div class="ax-card p-4 ax-label !text-sm">Belum ada node. Buat node dulu di menu Nodes.</div>
    @endforelse
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/oversee-devices.js') }}" defer></script>
    <script type="module" src="{{ asset('js/oversee-devices-3d.js') }}"></script>
@endpush
