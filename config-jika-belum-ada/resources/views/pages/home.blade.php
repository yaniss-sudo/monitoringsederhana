@extends('layouts.app')

@section('title', 'Home')

@section('content')
@php
    $admin       = auth()->user()?->isAdmin();
    $telegramOn  = app(\App\Services\TelegramNotifier::class)->enabled();
    $telegramMin = strtoupper((string) config('wids.telegram.min_severity', 'WARNING'));
    $sevText     = ['INFO' => 'Info', 'WARNING' => 'Peringatan', 'CRITICAL' => 'Kritis'];

    // Log gerakan CSI lama (sebelum fitur dihapus) tidak ikut dihitung di ringkasan.
    $legacyMotion24 = (int) ($summary24h->firstWhere('key', 'CSI_MOTION')['total'] ?? 0);
    $total24Shown   = max(0, $total24h - $legacyMotion24);
@endphp

<div class="surface-card p-6 md:p-8">
    <h1 class="text-2xl md:text-3xl font-bold tracking-tight text-zinc-950">Monitoring jaringan &amp; deteksi serangan WiFi</h1>
    <p class="text-sm text-zinc-700 max-w-3xl mt-2 leading-relaxed">
        Setiap ESP32 memantau kualitas link dan server target, mendeteksi serangan wireless Layer-2 (deauth, beacon/probe flood, evil twin, auth flood),
        mengontrol perangkat yang boleh terhubung, lalu mengirim peringatan ke Telegram.
    </p>
    <div class="mt-5 flex flex-wrap gap-2">
        <a href="{{ route('monitoring.index') }}" class="btn !px-5 !py-2.5">Buka monitoring</a>
        <a href="{{ route('attack.index') }}" class="btn btn-quiet !px-5 !py-2.5">Deteksi serangan</a>
        <a href="{{ route('logs.index') }}" class="btn btn-quiet !px-5 !py-2.5">Lihat log</a>
        @unless($config)
            <a href="{{ route('configuration.index') }}" class="btn btn-quiet !px-5 !py-2.5">Atur konfigurasi dulu</a>
        @endunless
    </div>
</div>

@if($accessModeWarning)
<div class="surface-card border-l-4 border-l-amber-700 p-4 mb-5">
    <span class="label text-xs">Peringatan Voucher</span>
    <div class="mt-1 text-sm text-zinc-900">{!! $accessModeWarning !!}</div>
</div>
@endif

@if($corrCount > 0)
<div class="surface-card border-l-4 border-l-red-700 p-5">
    <div class="flex items-center justify-between mb-2">
        <h2 class="text-sm font-bold text-red-900">{{ $corrCount }} insiden terkorelasi terbuka</h2>
        <a href="{{ route('incidents.index') }}" class="text-xs font-semibold underline">Lihat semua</a>
    </div>
    <ul class="text-sm text-zinc-900 space-y-1">
        @foreach($corr as $i)
            <li><span class="font-semibold">{{ $i->label() }}</span> di {{ $i->nodeNames($nodeNames)->implode(', ') }} <span class="label">({{ $i->event_count }} kejadian, terakhir {{ $i->last_event_at?->format('H:i:s') }})</span></li>
        @endforeach
    </ul>
</div>
@endif

<div class="surface-card p-5 md:p-6">
    <div class="flex items-center justify-between border-b border-[#C9C9CE] pb-3 mb-4">
        <h2 class="text-sm font-bold text-zinc-900">Status semua node</h2>
        @if($admin)
            <a href="{{ route('nodes.index') }}" class="text-xs font-semibold underline">Kelola node</a>
        @endif
    </div>
    @if($nodes->isEmpty())
        <p class="label !text-sm">Belum ada node. Buat node pertama di menu Nodes &amp; Telegram (admin) atau lewat <span class="mono">php artisan wids:node-create</span>.</p>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
            @foreach($nodes as $n)
                <div class="surface-well p-4" data-node-id="{{ $n['id'] }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-sm font-bold text-zinc-950 truncate">{{ $n['name'] }}</div>
                            <p class="label truncate">{{ $n['location'] ?: 'Lokasi belum diisi' }}</p>
                        </div>
                        <span data-role="badge" class="badge {{ !$n['active'] ? 'badge-mute' : ($n['online'] ? 'badge-ok' : 'badge-crit') }}">
                            {{ !$n['active'] ? 'Nonaktif' : ($n['online'] ? 'Online' : 'Offline') }}
                        </span>
                    </div>
                    <div class="grid grid-cols-4 gap-2 mt-3 text-center">
                        <div><div class="mono text-lg font-bold {{ $n['open'] > 0 ? 'text-amber-700' : 'text-zinc-950' }}">{{ $n['open'] }}</div><span class="label">Terbuka</span></div>
                        <div><div class="mono text-lg font-bold {{ $n['critical'] > 0 ? 'text-red-700' : 'text-zinc-950' }}">{{ $n['critical'] }}</div><span class="label">Kritis 24j</span></div>
                        <div><div class="mono text-lg font-bold">{{ $n['rtt'] !== null ? round($n['rtt']) : '-' }}</div><span class="label">RTT ms</span></div>
                        <div><div class="mono text-lg font-bold {{ ($n['loss'] ?? 0) >= 25 ? 'text-red-700' : 'text-zinc-950' }}">{{ $n['loss'] !== null ? round($n['loss']) . '%' : '-' }}</div><span class="label">Loss</span></div>
                    </div>
                    <p data-role="seen" class="label mt-3">{{ $n['seen'] ? 'Data terakhir: ' . $n['seen'] : 'Belum ada data masuk' }}</p>
                    <form method="POST" action="{{ route('nodes.select') }}" class="mt-3">
                        @csrf
                        <input type="hidden" name="node_id" value="{{ $n['id'] }}">
                        <input type="hidden" name="to" value="monitoring">
                        <button type="submit" class="btn btn-quiet w-full">Buka monitoring</button>
                    </form>
                </div>
            @endforeach
        </div>
    @endif
</div>

<div class="grid grid-cols-2 lg:grid-cols-3 gap-3">
    <div class="surface-card p-4">
        <span class="label">Node terpilih</span>
        <div class="mt-1.5 flex items-center gap-2 flex-wrap">
            <span class="text-sm font-bold text-zinc-950">{{ $currentNode?->name ?? '-' }}</span>
            <span class="badge {{ $espOnline ? 'badge-ok' : 'badge-crit' }}">{{ $espOnline ? 'Online' : 'Offline' }}</span>
        </div>
        <p class="label mt-1.5">
            @if($lastWave)
                Data terakhir: {{ $lastWave->created_at->format('d M, H:i:s') }}
            @else
                Belum ada data masuk
            @endif
        </p>
    </div>
    <div class="surface-card p-4">
        <span class="label">Insiden terbuka</span>
        <div class="mono text-2xl font-bold mt-1 {{ $openIncidents > 0 ? 'text-amber-700' : 'text-zinc-950' }}">{{ $openIncidents }}</div>
        <a href="{{ route('logs.index') }}" class="text-xs font-semibold underline mt-1 inline-block">Lihat log</a>
    </div>
    <div class="surface-card p-4">
        <span class="label">Insiden 24 jam terakhir</span>
        <div class="mono text-2xl font-bold mt-1">{{ $total24Shown }}</div>
        <p class="label mt-1.5">{{ $critical24h }} di antaranya kritis</p>
    </div>
    <div class="surface-card p-4">
        <span class="label">Server target (semua node)</span>
        <div id="srv-summary" class="mono text-2xl font-bold mt-1">-</div>
        <a href="{{ route('servers.index') }}" class="text-xs font-semibold underline mt-1 inline-block">Kelola server</a>
    </div>
    <div class="surface-card p-4">
        <span class="label">Notifikasi Telegram</span>
        <div class="mt-1.5"><span class="badge {{ $telegramOn ? 'badge-ok' : 'badge-mute' }}">{{ $telegramOn ? 'Aktif' : 'Belum diatur' }}</span></div>
        <p class="label mt-1.5">
            @if($telegramOn)
                Mengirim tingkat ≥ {{ $sevText[$telegramMin] ?? $telegramMin }}
            @elseif($admin)
                <a href="{{ route('nodes.index') }}" class="font-semibold underline">Atur di Nodes &amp; Telegram</a>
            @else
                Hubungi admin untuk mengaktifkan
            @endif
        </p>
    </div>
    <div class="surface-card p-4">
        <span class="label">Target jaringan tersimpan</span>
        <div class="mono text-2xl font-bold mt-1">{{ $networkCount }}</div>
        <a href="{{ route('search.index') }}" class="text-xs font-semibold underline mt-1 inline-block">Kelola target AP</a>
    </div>
    <div class="surface-card p-4">
        <span class="label">Voucher Hotspot</span>
        <div class="grid grid-cols-3 gap-2 text-center mt-1.5">
            <div>
                <div class="mono text-lg font-bold text-zinc-950">{{ $voucherStats['unused'] }}</div>
                <span class="label text-xs">Tersedia</span>
            </div>
            <div>
                <div class="mono text-lg font-bold text-emerald-700">{{ $voucherStats['active'] }}</div>
                <span class="label text-xs">Aktif</span>
            </div>
            <div>
                <div class="mono text-lg font-bold text-zinc-950">{{ $authorizedClients }}</div>
                <span class="label text-xs">Terotorisasi</span>
            </div>
        </div>
        <a href="{{ route('vouchers.index') }}" class="mt-3 btn btn-quiet w-full text-xs">Kelola Voucher</a>
    </div>
</div>

<!-- Sesi voucher aktif terbaru -->
@if($activeSessions->isNotEmpty())
<div class="surface-card p-5 md:p-6">
    <div class="flex items-center justify-between border-b border-[#C9C9CE] pb-3 mb-4">
        <h2 class="text-sm font-bold text-zinc-900">Sesi Voucher Aktif Terbaru</h2>
        <a href="{{ route('vouchers.index') }}" class="text-xs font-semibold underline">Kelola semua voucher</a>
    </div>
    <table class="data-table w-full text-sm">
        <thead>
            <tr>
                <th>Kode Voucher</th>
                <th class="mono">MAC Perangkat</th>
                <th>Node</th>
                <th class="mono">Kedaluwarsa</th>
                <th class="mono text-right">Sisa Waktu</th>
            </tr>
        </thead>
        <tbody>
            @foreach($activeSessions as $s)
            <tr>
                <td class="mono font-semibold">{{ $s->code }}</td>
                <td class="mono">{{ $s->mac_address ?? '-' }}</td>
                <td>{{ $s->node?->name ?? '-' }}</td>
                <td class="mono">{{ $s->expires_at?->format('d M, H:i') ?? '-' }}</td>
                <td class="mono text-right">{{ $s->remainingMinutes() }} menit</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

<div class="surface-card p-5 md:p-6">
    <div class="flex items-center justify-between border-b border-[#C9C9CE] pb-3 mb-4">
        <h2 class="text-sm font-bold text-zinc-900">Ringkasan insiden 24 jam terakhir</h2>
        <a href="{{ route('logs.index') }}" class="text-xs font-semibold underline">Lihat semua log</a>
    </div>
    @if($total24Shown === 0)
        <p class="label !text-sm">Belum ada insiden dalam 24 jam terakhir.</p>
    @else
        <ul class="space-y-2.5">
            @foreach($summary24h as $row)
                @if($row['total'] > 0 && $row['key'] !== 'CSI_MOTION')
                    <li>
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="font-semibold text-zinc-800">{{ $row['label'] }}</span>
                            <span class="mono text-zinc-600">{{ $row['total'] }}</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-[#E4E4E7] overflow-hidden">
                            <div class="h-full rounded-full bg-red-600" style="width: {{ max(4, round($row['total'] / $maxCount * 100)) }}%"></div>
                        </div>
                    </li>
                @endif
            @endforeach
        </ul>
    @endif
</div>

<div class="surface-card p-5 md:p-6">
    <div class="flex items-center justify-between border-b border-[#C9C9CE] pb-3 mb-4">
        <h2 class="text-sm font-bold text-zinc-900">Ringkasan konfigurasi</h2>
        <a href="{{ route('configuration.index') }}" class="text-xs font-semibold underline">{{ $config ? 'Ubah konfigurasi' : 'Atur konfigurasi' }}</a>
    </div>
    @php
        $rows = [
            ['Alamat IP',          $config ? 'Server: ' . $config->server_ip . ' · ESP32: ' . $config->esp_ip : '-'],
            ['Target WiFi',        $config ? $config->target_ssid . ($config->target_bssid ? ' (' . $config->target_bssid . ')' : '') . ' · CH ' . $config->channel : '-'],
            ['Batas deteksi DoS',  $config ? 'Deauth ≥ ' . $config->dos_limit . ' pkt/s · Probe ≥ ' . ($config->dos_limit * 2) . ' pkt/s' : '-'],
            ['Interval sampling',  $config ? $config->sampling_interval . ' ms' : '-'],
        ];
    @endphp
    <ul class="space-y-2.5">
        @foreach($rows as [$title, $value])
            <li class="surface-well p-3.5 flex items-center justify-between gap-4">
                <div class="min-w-0">
                    <span class="text-sm font-semibold text-zinc-950">{{ $title }}</span>
                    <p class="mono text-xs text-zinc-600 mt-0.5 break-words">{{ $value }}</p>
                </div>
                <span class="badge {{ $config ? 'badge-ok' : 'badge-mute' }}">{{ $config ? 'Sudah diatur' : 'Belum diatur' }}</span>
            </li>
        @endforeach
    </ul>
</div>
@endsection

@push('scripts')
<script>
(function () {
    // Perbarui lencana node dan ringkasan server tanpa memuat ulang halaman.
    async function refreshNodes() {
        try {
            const res = await fetch('/api/nodes/status');
            const list = await res.json();
            list.forEach(n => {
                const card = document.querySelector('[data-node-id="' + n.id + '"]');
                if (!card) return;
                const badge = card.querySelector('[data-role="badge"]');
                badge.className = 'badge ' + (!n.active ? 'badge-mute' : (n.online ? 'badge-ok' : 'badge-crit'));
                badge.textContent = !n.active ? 'Nonaktif' : (n.online ? 'Online' : 'Offline');
                card.querySelector('[data-role="seen"]').textContent = n.last_seen_text ? 'Data terakhir: ' + n.last_seen_text : 'Belum ada data masuk';
            });
        } catch (e) { /* coba lagi pada putaran berikutnya */ }
    }

    async function refreshServers() {
        const box = document.getElementById('srv-summary');
        try {
            const res = await fetch('/api/servers/status');
            const list = await res.json();
            const active = list.filter(s => s.state !== 'DISABLED');
            if (!active.length) { box.textContent = 'Belum ada'; box.className = 'mono text-base font-bold mt-2 text-zinc-600'; return; }
            const up = active.filter(s => s.state === 'UP').length;
            const down = active.filter(s => s.state === 'DOWN').length;
            box.textContent = up + '/' + active.length + ' UP';
            box.className = 'mono text-2xl font-bold mt-1 ' + (down > 0 ? 'text-red-700' : 'text-zinc-950');
        } catch (e) { /* abaikan */ }
    }

    refreshServers();
    setInterval(refreshNodes, 4000);
    setInterval(refreshServers, 5000);
})();
</script>
@endpush
