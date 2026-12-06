@extends('layouts.app')

@section('title', 'Servers')

@section('content')
@php $admin = auth()->user()?->isAdmin(); @endphp
<div class="ax-card p-4">
    <h1 class="page-title">Server target</h1>
    <p class="text-xs text-[#9ca3af] mt-1">Tiap node mengecek server di jaringannya sendiri (ping atau port TCP) lalu melaporkan hasilnya ke sini. Status DOWN muncul setelah {{ config('wids.server_fail_threshold') }} kegagalan berturut-turut dan dikirim ke Telegram, begitu juga saat server pulih.</p>
</div>

@if($admin)
<form method="POST" action="{{ route('servers.store') }}" class="ax-card p-4 grid grid-cols-2 md:grid-cols-6 gap-3 items-end">
    @csrf
    <div class="col-span-2 md:col-span-1">
        <label for="s-node" class="label block mb-1">Node</label>
        <select id="s-node" name="node_id" required class="w-full ax-card-2 px-3 py-2 text-xs">
            @foreach($nodes as $n)<option value="{{ $n->id }}">{{ $n->name }}</option>@endforeach
        </select>
    </div>
    <div class="col-span-2 md:col-span-1">
        <label for="s-name" class="label block mb-1">Nama</label>
        <input id="s-name" name="name" maxlength="100" required placeholder="Web server" class="w-full ax-card-2 px-3 py-2 text-xs">
    </div>
    <div>
        <label for="s-type" class="label block mb-1">Jenis cek</label>
        <select id="s-type" name="type" class="w-full ax-card-2 px-3 py-2 text-xs">
            <option value="tcp">Port TCP</option><option value="ping">Ping</option>
        </select>
    </div>
    <div>
        <label for="s-host" class="label block mb-1">Host / IP</label>
        <input id="s-host" name="host" maxlength="253" required placeholder="192.168.1.10" class="w-full ax-card-2 px-3 py-2 text-xs">
    </div>
    <div>
        <label for="s-port" class="label block mb-1">Port</label>
        <input id="s-port" name="port" type="number" min="1" max="65535" placeholder="80" class="w-full ax-card-2 px-3 py-2 text-xs">
    </div>
    <button type="submit" class="ax-btn">Tambah</button>
</form>
@endif

@forelse($nodes as $n)
<div class="ax-card overflow-x-auto">
    <div class="px-4 pt-3 pb-2 flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-sm font-bold text-white">{{ $n->name }} <span class="ax-label">{{ $n->location }}</span></h2>
        <span class="ax-badge {{ !$n->is_active ? 'ax-badge-mute' : ($n->isOnline() ? 'ax-badge-ok' : 'ax-badge-crit') }}">{{ !$n->is_active ? 'Nonaktif' : ($n->isOnline() ? 'Node online' : 'Node offline') }}</span>
    </div>
    <table class="ax-table w-full text-xs">
        <thead><tr><th>Server</th><th>Target</th><th>Status</th><th>Latensi</th><th>Uptime 24 jam</th><th>Riwayat</th><th>Cek terakhir</th>@if($admin)<th>Aksi</th>@endif</tr></thead>
        <tbody>
        @forelse($n->servers as $s)
            <tr data-server-id="{{ $s->id }}">
                <td class="font-semibold">{{ $s->name }}@if(!$s->enabled) <span class="ax-badge ax-badge-mute">nonaktif</span>@endif</td>
                <td class="mono">{{ strtoupper($s->type) }} {{ $s->address() }}</td>
                <td><span data-role="state" class="ax-badge ax-badge-mute">…</span></td>
                <td class="mono" data-role="latency">-</td>
                <td class="mono" data-role="uptime">-</td>
                <td><span data-role="recent" class="mono tracking-widest"></span></td>
                <td class="mono" data-role="last">-</td>
                @if($admin)
                <td>
                    <div class="flex flex-wrap gap-1.5">
                        <form method="POST" action="{{ route('servers.toggle', $s) }}">@csrf @method('PATCH')
                            <button class="ax-btn ax-btn-ghost">{{ $s->enabled ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                        <form method="POST" action="{{ route('servers.destroy', $s) }}" onsubmit="return confirm('Hapus server target ini?')">@csrf @method('DELETE')
                            <button class="ax-btn ax-btn-danger">Hapus</button></form>
                    </div>
                </td>
                @endif
            </tr>
        @empty
            <tr><td colspan="8" class="label !text-sm p-4">Belum ada server target untuk node ini.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@empty
<div class="ax-card p-4 ax-label !text-sm">Belum ada node. Buat node dulu.</div>
@endforelse
@endsection

@push('scripts')
<script>
(function () {
    const CLS = { UP: 'ax-badge-ok', DOWN: 'ax-badge-crit', UNKNOWN: 'ax-badge-mute', STALE: 'ax-badge-warn', DISABLED: 'ax-badge-mute' };
    const TXT = { UP: 'UP', DOWN: 'DOWN', UNKNOWN: 'Belum dicek', STALE: 'Data basi', DISABLED: 'Nonaktif' };
    async function tick() {
        try {
            const r = await fetch('{{ url('/api/servers/status') }}', { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!r.ok) return;
            (await r.json()).forEach(s => {
                const row = document.querySelector('[data-server-id="' + s.id + '"]');
                if (!row) return;
                const st = row.querySelector('[data-role=state]');
                st.className = 'ax-badge ' + (CLS[s.state] || 'ax-badge-mute');
                st.textContent = TXT[s.state] || s.state;
                row.querySelector('[data-role=latency]').textContent = s.latency != null ? Math.round(s.latency) + ' ms' : '-';
                row.querySelector('[data-role=uptime]').textContent = s.uptime != null ? s.uptime + '% (' + s.checks + ')' : '-';
                row.querySelector('[data-role=last]').textContent = s.last || '-';
                row.querySelector('[data-role=recent]').textContent = (s.recent || []).map(v => v ? '▮' : '▯').join('');
            });
        } catch (e) {}
    }
    tick(); setInterval(tick, 3000);
})();
</script>
@endpush
