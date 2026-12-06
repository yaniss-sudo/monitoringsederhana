@extends('layouts.app')

@section('title', 'Deteksi Serangan')

@section('content')
@php
    $admin    = auth()->user()?->isAdmin();
    $dosLimit = (int) ($config->dos_limit ?? 15);
    $sevClass = ['INFO' => 'badge-info', 'WARNING' => 'badge-warn', 'CRITICAL' => 'badge-crit'];
    $sevText  = ['INFO' => 'Info', 'WARNING' => 'Peringatan', 'CRITICAL' => 'Kritis'];

    // Deteksi sisi router (AP milik ESP32): jumlah kejadian 24 jam terakhir untuk node terpilih.
    $routerCats = [
        'AUTH_FLOOD'      => ['Auth / asosiasi flood', 'Banjir permintaan auth ke AP ESP32 (DoS / brute-force)'],
        'CLIENT_FLOOD'    => ['Klien membanjiri trafik', 'Satu klien mengirim frame jauh di atas batas wajar'],
        'UNKNOWN_DEVICE'  => ['Perangkat tak dikenal', 'Perangkat baru mencoba masuk / belum disetujui'],
        'BLOCKED_ATTEMPT' => ['Perangkat diblokir', 'Perangkat yang diblokir mencoba terhubung lagi'],
    ];
    $routerCounts = \App\Models\SecurityLog::forNode(\App\Models\Node::currentId())
        ->whereIn('category', array_keys($routerCats))
        ->where('created_at', '>=', now()->subDay())
        ->selectRaw('category, count(*) as total')
        ->groupBy('category')
        ->pluck('total', 'category');
@endphp

<div class="surface-card p-4 flex flex-wrap items-center justify-between gap-3 border-l-4 border-l-zinc-900">
    <div>
        <h1 class="page-title">Deteksi serangan (WIDS)</h1>
        <p class="text-xs text-zinc-600 mt-0.5">Inspeksi frame 802.11 (deauth, beacon, probe), deteksi evil twin AP, kualitas link, dan serangan terhadap AP router ESP32. Insiden WARNING/CRITICAL juga dikirim ke Telegram.</p>
    </div>
    <span class="mono text-xs font-bold px-3 py-1 rounded bg-[#18181B] text-white">BATAS DEAUTH: {{ $dosLimit }} PKT/S</span>
</div>

<!-- Pengukuran langsung dari frame yang ditangkap ESP32 -->
<div>
    <h2 class="text-sm font-bold text-zinc-900 mb-2">Pengukuran langsung <span id="live-state" class="ml-1"></span></h2>
    <div class="grid grid-cols-2 lg:grid-cols-3 gap-3">
        <div class="surface-card p-4" id="card-deauth">
            <span class="label">Deauth / disassoc</span>
            <div id="live-deauth" class="mono text-2xl font-bold mt-1">{{ $latestWave->deauth_pps ?? 0 }} <span class="text-xs font-normal">pkt/s</span></div>
            <p class="label mt-1">Frame 0xC0 / 0xA0 · batas {{ $dosLimit }} pkt/s</p>
        </div>
        <div class="surface-card p-4" id="card-beacon">
            <span class="label">Beacon flood</span>
            <div id="live-beacon" class="mono text-2xl font-bold mt-1">{{ $latestWave->beacon_pps ?? 0 }} <span class="text-xs font-normal">pkt/s</span></div>
            <p class="label mt-1">Frame 0x80 broadcast</p>
        </div>
        <div class="surface-card p-4" id="card-probe">
            <span class="label">Probe request (scanning)</span>
            <div id="live-probe" class="mono text-2xl font-bold mt-1">{{ $latestWave->probe_pps ?? 0 }} <span class="text-xs font-normal">pkt/s</span></div>
            <p class="label mt-1">Frame 0x40 · batas {{ $dosLimit * 2 }} pkt/s</p>
        </div>
        <div class="surface-card p-4" id="card-rogue">
            <span class="label">Evil twin / rogue AP</span>
            <div id="live-rogue" class="mono text-2xl font-bold mt-1 {{ ($latestWave->rogue_ap_count ?? 0) > 0 ? 'text-red-800' : 'text-emerald-800' }}">
                {{ ($latestWave->rogue_ap_count ?? 0) > 0 ? 'TERDETEKSI' : 'BERSIH' }}
            </div>
            <p id="live-rogue-mac" class="label mono mt-1 truncate">{{ $latestWave->rogue_bssid ?? 'Tidak ada BSSID palsu' }}</p>
        </div>
        <div class="surface-card p-4" id="card-loss">
            <span class="label">Packet loss gateway (jamming)</span>
            <div id="live-loss" class="mono text-2xl font-bold mt-1">{{ number_format((float) ($latestWave->packet_loss ?? 0), 1) }}%</div>
            <p class="label mt-1">Degradasi link bila ≥ 25%</p>
        </div>
        <div class="surface-card p-4" id="card-anomaly">
            <span class="label">Skor anomali adaptif</span>
            <div id="live-anomaly" class="mono text-2xl font-bold mt-1">{{ number_format((float) ($latestWave->anomaly_score ?? 0), 1) }}</div>
            <p class="label mt-1">Menyimpang dari baseline bila z ≥ 4</p>
        </div>
    </div>
</div>

<!-- Deteksi sisi router -->
<div class="surface-card p-4">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#C9C9CE] pb-2 mb-3">
        <h2 class="text-sm font-bold text-zinc-900">Deteksi sisi router (AP ESP32) — 24 jam terakhir</h2>
        <a href="{{ route('devices.index') }}" class="text-xs font-semibold underline">Kelola perangkat &amp; mode akses</a>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        @foreach($routerCats as $cat => [$title, $desc])
            @php $cnt = (int) ($routerCounts[$cat] ?? 0); @endphp
            <a href="{{ route('logs.index', ['category' => $cat]) }}" class="surface-well p-3 block hover:bg-[#EDEDEF]">
                <div class="flex items-start justify-between gap-2">
                    <span class="text-xs font-semibold text-zinc-950">{{ $title }}</span>
                    <span class="mono text-lg font-bold {{ $cnt > 0 ? 'text-amber-700' : 'text-zinc-950' }}">{{ $cnt }}</span>
                </div>
                <p class="label mt-1">{{ $desc }}</p>
            </a>
        @endforeach
    </div>
</div>

@if($admin)
<!-- Catat / simulasi insiden (hanya admin) -->
<form method="POST" action="{{ route('attack.store') }}" class="surface-card p-4 grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
    @csrf
    <div>
        <label for="atk-cat" class="label block mb-1">Vektor serangan</label>
        <select id="atk-cat" name="category" class="w-full surface-well px-2.5 py-2 mono text-xs">
            <option value="DEAUTH_FLOOD">DEAUTH_FLOOD (0xC0)</option>
            <option value="BEACON_FLOOD">BEACON_FLOOD (0x80)</option>
            <option value="EVIL_TWIN_AP">EVIL_TWIN_AP (SSID palsu)</option>
            <option value="PROBE_FLOOD">PROBE_FLOOD (0x40)</option>
        </select>
    </div>
    <div>
        <label for="atk-mac" class="label block mb-1">MAC sumber / rogue</label>
        <input id="atk-mac" type="text" name="source_mac" placeholder="DE:AD:BE:EF:00:01" maxlength="17" class="w-full surface-well px-2.5 py-2 mono text-xs" required>
    </div>
    <div>
        <label for="atk-rate" class="label block mb-1">Laju / jumlah (pkt/s)</label>
        <input id="atk-rate" type="number" name="pkt_rate" value="45" min="1" class="w-full surface-well px-2.5 py-2 mono text-xs" required>
    </div>
    <button type="submit" class="btn">Catat insiden</button>
    <p class="label sm:col-span-4">Untuk uji alur peringatan dan catatan manual. Insiden tercatat sebagai CRITICAL dan ikut dikirim ke Telegram.</p>
</form>
@endif

<!-- Tabel insiden serangan -->
<div class="surface-card overflow-x-auto">
    <div class="px-4 py-3 border-b border-[#C9C9CE] flex items-center justify-between">
        <h2 class="text-sm font-bold text-zinc-900">Insiden serangan terbaru</h2>
        <a href="{{ route('logs.index') }}" class="text-xs font-semibold underline">Semua log</a>
    </div>
    <table class="data-table w-full text-xs">
        <thead>
            <tr>
                <th>Waktu</th>
                <th>Vektor</th>
                <th>Tingkat</th>
                <th>MAC sumber</th>
                <th>Metrik</th>
                <th>Status</th>
                @if($admin)<th class="text-right">Aksi</th>@endif
            </tr>
        </thead>
        <tbody>
            @forelse($attacks as $atk)
                <tr>
                    <td class="mono whitespace-nowrap">{{ $atk->created_at->format('d M H:i:s') }}</td>
                    <td class="font-semibold whitespace-nowrap">{{ \App\Models\SecurityLog::categoryLabel($atk->category) }}</td>
                    <td><span class="badge {{ $sevClass[$atk->severity] ?? 'badge-mute' }}">{{ $sevText[$atk->severity] ?? $atk->severity }}</span></td>
                    <td class="mono">{{ $atk->source_mac ?? 'UNKNOWN' }}</td>
                    <td class="mono">{{ $atk->metric_value }}</td>
                    <td><span class="badge {{ $atk->status === 'OPEN' ? 'badge-warn' : 'badge-ok' }}">{{ $atk->status === 'OPEN' ? 'Terbuka' : 'Selesai' }}</span></td>
                    @if($admin)
                    <td class="text-right">
                        @if($atk->status === 'OPEN')
                            <form action="{{ route('attack.resolve', $atk) }}" method="POST" class="inline">
                                @csrf @method('PATCH')
                                <button class="btn btn-quiet !py-1 !px-2.5">Tandai selesai</button>
                            </form>
                        @endif
                    </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ $admin ? 7 : 6 }}" class="!py-8 text-center text-zinc-600">Tidak ada ancaman WIDS yang tercatat.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const DOS_LIMIT = @json($dosLimit);
    const num = v => Number(v) || 0;

    const state = document.getElementById('live-state');
    function setState(text, cls) {
        const el = document.createElement('span');
        el.className = 'badge ' + cls;
        el.textContent = text;
        state.replaceChildren(el);
    }

    function paintValue(id, text, level) {
        const el = document.getElementById(id);
        el.textContent = text;
        el.classList.remove('text-red-800', 'text-amber-700', 'text-emerald-800');
        if (level === 'crit') el.classList.add('text-red-800');
        else if (level === 'warn') el.classList.add('text-amber-700');
    }

    async function poll() {
        try {
            const res = await fetch('/api/wifi-sensing/stream');
            const json = await res.json();
            if (!json.online || !json.latest) { setState('Node offline', 'badge-crit'); return; }
            setState('Live', 'badge-ok');

            const d = json.latest;
            const deauth = num(d.deauth_pps), beacon = num(d.beacon_pps), probe = num(d.probe_pps);
            const loss = num(d.packet_loss), z = num(d.anomaly_score);

            paintValue('live-deauth', deauth + ' pkt/s', deauth >= DOS_LIMIT ? 'crit' : null);
            paintValue('live-beacon', beacon + ' pkt/s', null);
            paintValue('live-probe',  probe + ' pkt/s',  probe >= DOS_LIMIT * 2 ? 'warn' : null);
            paintValue('live-loss',   loss.toFixed(1) + '%', loss >= 25 ? 'crit' : loss >= 10 ? 'warn' : null);
            paintValue('live-anomaly', z.toFixed(1), z >= 8 ? 'crit' : z >= 4 ? 'warn' : null);

            const rogue = num(d.rogue_ap_count) > 0;
            paintValue('live-rogue', rogue ? 'TERDETEKSI' : 'BERSIH', rogue ? 'crit' : 'ok');
            if (!rogue) document.getElementById('live-rogue').classList.add('text-emerald-800');
            document.getElementById('live-rogue-mac').textContent = rogue ? (d.rogue_bssid || 'SSID dipalsukan') : 'Tidak ada BSSID palsu';
        } catch (e) { /* coba lagi pada putaran berikutnya */ }
    }
    poll();
    setInterval(poll, 600);
})();
</script>
@endpush
