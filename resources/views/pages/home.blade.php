@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php
    $admin = auth()->user()?->isAdmin();
    $telegramOn = app(\App\Services\TelegramNotifier::class)->enabled();
    $telegramMin = strtoupper((string) config('wids.telegram.min_severity', 'WARNING'));
    $sevText = ['INFO' => 'Info', 'WARNING' => 'Peringatan', 'CRITICAL' => 'Kritis'];
    $legacyMotion24 = (int) ($summary24h->firstWhere('key', 'CSI_MOTION')['total'] ?? 0);
    $total24Shown = max(0, $total24h - $legacyMotion24);
@endphp

<style>
    .dash-hero{position:relative;overflow:hidden;padding:28px 30px;border-radius:20px;background:linear-gradient(115deg,#112956 0%,#173d7d 58%,#2468c8 100%);color:#fff;box-shadow:0 14px 35px rgba(24,63,130,.16)}
    .dash-hero:before,.dash-hero:after{content:"";position:absolute;border:1px solid rgba(255,255,255,.09);border-radius:50%;pointer-events:none}
    .dash-hero:before{width:380px;height:380px;right:-80px;top:-245px;box-shadow:0 0 0 28px rgba(255,255,255,.025),0 0 0 58px rgba(255,255,255,.025)}
    .dash-hero:after{width:260px;height:260px;right:110px;bottom:-220px;box-shadow:0 0 0 25px rgba(255,255,255,.025),0 0 0 52px rgba(255,255,255,.025)}
    .dash-hero-inner{position:relative;z-index:1}.dash-eyebrow{font-size:11px;font-weight:700;letter-spacing:.13em;text-transform:uppercase;color:#b8d1ff}
    .dash-stat{position:relative;min-height:142px;padding:19px 20px;overflow:hidden}.dash-stat-icon{width:39px;height:39px;border-radius:12px;display:grid;place-items:center;background:#edf4ff;color:#2863c4}.dash-stat-value{font-size:29px;line-height:1.15;font-weight:750;letter-spacing:-.04em;color:#152746}.dash-stat-foot{font-size:11px;color:#8492a9;margin-top:8px}.dash-section-title{font-size:15px;font-weight:750;color:#1b2e4d}.dash-node{transition:transform .18s ease,box-shadow .18s ease}.dash-node:hover{transform:translateY(-2px);box-shadow:0 12px 28px rgba(26,53,96,.08)}.dash-progress{height:8px;background:#edf1f7;border-radius:99px;overflow:hidden}.dash-progress>span{display:block;height:100%;border-radius:99px;background:linear-gradient(90deg,#3478e8,#69a4ff)}
    @media(max-width:640px){.dash-hero{padding:22px 19px}.dash-stat{min-height:125px;padding:15px}.dash-stat-value{font-size:25px}}
</style>

<section class="dash-hero">
    <div class="dash-hero-inner flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
        <div class="max-w-2xl">
            <div class="dash-eyebrow flex items-center gap-2"><span class="inline-block w-2 h-2 rounded-full bg-emerald-300"></span> WiFi Network Control Center</div>
            <h1 class="text-2xl md:text-3xl font-bold tracking-tight mt-3 text-white">Dashboard jaringan</h1>
            <p class="text-sm leading-relaxed text-blue-100/85 mt-2">Pantau kondisi node ESP32, keamanan jaringan, perangkat terhubung, dan layanan voucher dari satu tempat.</p>
            <div class="flex flex-wrap gap-2 mt-5">
                <a href="{{ route('monitoring.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-bold text-blue-900 hover:bg-blue-50 transition">Buka monitoring <span aria-hidden="true">→</span></a>
                <a href="{{ route('vouchers.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 py-2.5 text-xs font-semibold text-white hover:bg-white/15 transition">Kelola voucher</a>
            </div>
        </div>
        <div class="min-w-[210px] rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-sm">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-blue-100">Node dipantau</div>
            <div class="mt-2 flex items-center gap-2">
                <span class="h-2.5 w-2.5 rounded-full {{ $espOnline ? 'bg-emerald-300 shadow-[0_0_0_5px_rgba(110,231,183,.12)]' : 'bg-rose-300' }}"></span>
                <span class="text-lg font-bold text-white">{{ $currentNode?->name ?? 'Belum ada node' }}</span>
            </div>
            <div class="mt-2 text-xs text-blue-100">{{ $espOnline ? 'ESP32 terhubung dan aktif' : 'Menunggu data dari ESP32' }}</div>
            <div class="mt-3 border-t border-white/15 pt-3 text-[11px] text-blue-100">{{ now()->translatedFormat('l, d F Y') }}</div>
        </div>
    </div>
</section>

@if($accessModeWarning)
    <div class="surface-card flex items-start gap-3 border-l-4 border-l-amber-400 p-4">
        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-600">⚠</span>
        <div><div class="text-sm font-bold text-amber-900">Periksa mode akses voucher</div><div class="mt-1 text-sm text-slate-700">{!! $accessModeWarning !!}</div></div>
    </div>
@endif

@if($corrCount > 0)
    <div class="surface-card border-l-4 border-l-rose-500 p-5">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <div class="flex items-center gap-2"><span class="grid h-8 w-8 place-items-center rounded-lg bg-rose-50 text-rose-600">!</span><h2 class="text-sm font-bold text-rose-900">{{ $corrCount }} insiden terkorelasi masih terbuka</h2></div>
            <a href="{{ route('incidents.index') }}" class="text-xs font-bold">Lihat semua →</a>
        </div>
        <ul class="space-y-2 text-sm text-slate-700">
            @foreach($corr as $i)
                <li class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-2"><span><strong>{{ $i->label() }}</strong> · {{ $i->nodeNames($nodeNames)->implode(', ') }}</span><span class="text-xs text-slate-500">{{ $i->event_count }} kejadian · {{ $i->last_event_at?->format('H:i:s') }}</span></li>
            @endforeach
        </ul>
    </div>
@endif

<section class="grid grid-cols-2 xl:grid-cols-4 gap-3 md:gap-4">
    <article class="surface-card dash-stat">
        <div class="flex items-center justify-between"><span class="label">Status node utama</span><span class="dash-stat-icon">⌁</span></div>
        <div class="dash-stat-value mt-4">{{ $espOnline ? 'Online' : 'Offline' }}</div>
        <div class="dash-stat-foot">{{ $currentNode?->name ?? 'Node belum dipilih' }}</div>
        <span class="absolute right-5 bottom-5 badge {{ $espOnline ? 'badge-ok' : 'badge-crit' }}">{{ $espOnline ? 'Terhubung' : 'Terputus' }}</span>
    </article>
    <article class="surface-card dash-stat">
        <div class="flex items-center justify-between"><span class="label">Insiden terbuka</span><span class="dash-stat-icon">⚑</span></div>
        <div class="dash-stat-value mt-4">{{ $openIncidents }}</div>
        <a href="{{ route('logs.index') }}" class="dash-stat-foot inline-block">Lihat log keamanan →</a>
    </article>
    <article class="surface-card dash-stat">
        <div class="flex items-center justify-between"><span class="label">Insiden 24 jam</span><span class="dash-stat-icon">◷</span></div>
        <div class="dash-stat-value mt-4">{{ $total24Shown }}</div>
        <div class="dash-stat-foot">{{ $critical24h }} insiden berkategori kritis</div>
    </article>
    <article class="surface-card dash-stat">
        <div class="flex items-center justify-between"><span class="label">Server target</span><span class="dash-stat-icon">▤</span></div>
        <div id="srv-summary" class="dash-stat-value mt-4">—</div>
        <a href="{{ route('servers.index') }}" class="dash-stat-foot inline-block">Lihat status server →</a>
    </article>
</section>

<section class="grid grid-cols-1 xl:grid-cols-3 gap-4">
    <div class="surface-card p-5 xl:col-span-2">
        <div class="flex items-center justify-between gap-3 mb-4">
            <div><h2 class="dash-section-title">Status seluruh node</h2><p class="label mt-1">Kondisi perangkat pemantau yang terdaftar</p></div>
            @if($admin)<a href="{{ route('nodes.index') }}" class="text-xs font-bold">Kelola node →</a>@endif
        </div>
        @if($nodes->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center"><div class="text-2xl">⌁</div><p class="mt-2 text-sm font-semibold text-slate-700">Belum ada node terdaftar</p><p class="label mt-1">Tambahkan ESP32 melalui menu Nodes &amp; Telegram.</p>@if($admin)<a href="{{ route('nodes.index') }}" class="btn mt-4">Tambah node</a>@endif</div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach($nodes as $n)
                    <article class="surface-well dash-node p-4" data-node-id="{{ $n['id'] }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0"><div class="truncate text-sm font-bold text-slate-800">{{ $n['name'] }}</div><p class="label mt-1 truncate">{{ $n['location'] ?: 'Lokasi belum diisi' }}</p></div>
                            <span data-role="badge" class="badge {{ !$n['active'] ? 'badge-mute' : ($n['online'] ? 'badge-ok' : 'badge-crit') }}">{{ !$n['active'] ? 'Nonaktif' : ($n['online'] ? 'Online' : 'Offline') }}</span>
                        </div>
                        <div class="grid grid-cols-4 gap-2 mt-4 rounded-xl bg-white p-3 text-center">
                            <div><div class="mono text-lg font-bold {{ $n['open'] > 0 ? 'text-amber-600' : 'text-slate-800' }}">{{ $n['open'] }}</div><span class="label text-[10px]">Terbuka</span></div>
                            <div><div class="mono text-lg font-bold {{ $n['critical'] > 0 ? 'text-rose-600' : 'text-slate-800' }}">{{ $n['critical'] }}</div><span class="label text-[10px]">Kritis</span></div>
                            <div><div class="mono text-lg font-bold text-slate-800">{{ $n['rtt'] !== null ? round($n['rtt']) : '—' }}</div><span class="label text-[10px]">RTT ms</span></div>
                            <div><div class="mono text-lg font-bold text-slate-800">{{ $n['loss'] !== null ? round($n['loss']).'%' : '—' }}</div><span class="label text-[10px]">Loss</span></div>
                        </div>
                        <div class="mt-3 flex items-center justify-between gap-2"><p data-role="seen" class="label text-[10px]">{{ $n['seen'] ? 'Data terakhir: '.$n['seen'] : 'Belum ada data masuk' }}</p>
                            <form method="POST" action="{{ route('nodes.select') }}">@csrf<input type="hidden" name="node_id" value="{{ $n['id'] }}"><input type="hidden" name="to" value="monitoring"><button type="submit" class="text-[11px] font-bold text-blue-700 hover:text-blue-900">Monitoring →</button></form>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>

    <div class="surface-card p-5">
        <div class="flex items-center justify-between"><div><h2 class="dash-section-title">Voucher hotspot</h2><p class="label mt-1">Ringkasan akses pengguna</p></div><span class="dash-stat-icon">▣</span></div>
        <div class="mt-5 text-3xl font-bold tracking-tight text-slate-800">{{ $voucherStats['total'] }}<span class="ml-2 text-xs font-medium text-slate-400">total voucher</span></div>
        <div class="mt-5 space-y-4">
            <div><div class="flex justify-between text-xs mb-2"><span class="text-slate-600">Tersedia</span><strong class="text-slate-800">{{ $voucherStats['unused'] }}</strong></div><div class="dash-progress"><span style="width:{{ $voucherStats['total'] ? round($voucherStats['unused']/$voucherStats['total']*100) : 0 }}%"></span></div></div>
            <div><div class="flex justify-between text-xs mb-2"><span class="text-slate-600">Aktif</span><strong class="text-emerald-700">{{ $voucherStats['active'] }}</strong></div><div class="dash-progress"><span style="width:{{ $voucherStats['total'] ? round($voucherStats['active']/$voucherStats['total']*100) : 0 }}%;background:linear-gradient(90deg,#22a06b,#74d6a2)"></span></div></div>
            <div><div class="flex justify-between text-xs mb-2"><span class="text-slate-600">Kedaluwarsa</span><strong class="text-slate-700">{{ $voucherStats['expired'] }}</strong></div><div class="dash-progress"><span style="width:{{ $voucherStats['total'] ? round($voucherStats['expired']/$voucherStats['total']*100) : 0 }}%;background:linear-gradient(90deg,#94a3b8,#cbd5e1)"></span></div></div>
        </div>
        <div class="mt-5 rounded-xl bg-blue-50 p-3 flex items-center justify-between"><div><div class="text-xs font-semibold text-blue-900">Perangkat terotorisasi</div><div class="text-2xl font-bold text-blue-800 mt-1">{{ $authorizedClients }}</div></div><span class="text-2xl text-blue-400">⌁</span></div>
        <a href="{{ route('vouchers.index') }}" class="btn w-full mt-4">Kelola voucher</a>
    </div>
</section>

<section class="grid grid-cols-1 lg:grid-cols-3 gap-4">
    <div class="surface-card p-5">
        <div class="flex items-center justify-between mb-4"><div><h2 class="dash-section-title">Notifikasi Telegram</h2><p class="label mt-1">Pengiriman peringatan</p></div><span class="dash-stat-icon">➤</span></div>
        <span class="badge {{ $telegramOn ? 'badge-ok' : 'badge-mute' }}">{{ $telegramOn ? 'Aktif' : 'Belum diatur' }}</span>
        <p class="text-xs text-slate-500 mt-3">{{ $telegramOn ? 'Mengirim notifikasi mulai tingkat '.($sevText[$telegramMin] ?? $telegramMin).'.' : 'Notifikasi belum dikonfigurasi.' }}</p>
        @if($admin)<a href="{{ route('nodes.index') }}" class="text-xs font-bold mt-4 inline-block">Pengaturan Telegram →</a>@endif
    </div>
    <div class="surface-card p-5">
        <div class="flex items-center justify-between mb-4"><div><h2 class="dash-section-title">Target jaringan</h2><p class="label mt-1">Access point tersimpan</p></div><span class="dash-stat-icon">⌕</span></div>
        <div class="text-3xl font-bold text-slate-800">{{ $networkCount }}</div><a href="{{ route('search.index') }}" class="text-xs font-bold mt-3 inline-block">Kelola target AP →</a>
    </div>
    <div class="surface-card p-5">
        <div class="flex items-center justify-between mb-4"><div><h2 class="dash-section-title">Konfigurasi sistem</h2><p class="label mt-1">Profil pemantauan aktif</p></div><span class="dash-stat-icon">⚙</span></div>
        <span class="badge {{ $config ? 'badge-ok' : 'badge-warn' }}">{{ $config ? 'Terkonfigurasi' : 'Belum dikonfigurasi' }}</span>
        <p class="text-xs text-slate-500 mt-3">{{ $config ? $config->profile_name.' · '.$config->target_ssid.' · CH '.$config->channel : 'Lengkapi konfigurasi agar pemantauan berjalan.' }}</p>
        <a href="{{ route('configuration.index') }}" class="text-xs font-bold mt-3 inline-block">{{ $config ? 'Lihat konfigurasi' : 'Atur konfigurasi' }} →</a>
    </div>
</section>

@if($activeSessions->isNotEmpty())
<section class="surface-card p-5 md:p-6">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4"><div><h2 class="dash-section-title">Sesi voucher aktif terbaru</h2><p class="label mt-1">Pengguna yang sedang menggunakan akses internet</p></div><a href="{{ route('vouchers.index') }}" class="text-xs font-bold">Semua voucher →</a></div>
    <div class="overflow-x-auto"><table class="data-table w-full text-sm"><thead><tr><th>Kode voucher</th><th>MAC perangkat</th><th>Node</th><th>Kedaluwarsa</th><th class="text-right">Sisa waktu</th></tr></thead><tbody>
        @foreach($activeSessions as $s)<tr><td class="mono font-semibold">{{ $s->code }}</td><td class="mono text-xs">{{ $s->mac_address ?? '—' }}</td><td>{{ $s->node?->name ?? '—' }}</td><td class="mono text-xs">{{ $s->expires_at?->format('d M, H:i') ?? '—' }}</td><td class="mono text-right font-semibold">{{ $s->remainingMinutes() }} menit</td></tr>@endforeach
    </tbody></table></div>
</section>
@endif

<section class="grid grid-cols-1 lg:grid-cols-2 gap-4">
    <div class="surface-card p-5 md:p-6">
        <div class="flex items-center justify-between gap-2 mb-5"><div><h2 class="dash-section-title">Ringkasan insiden</h2><p class="label mt-1">Aktivitas keamanan dalam 24 jam terakhir</p></div><a href="{{ route('logs.index') }}" class="text-xs font-bold">Buka log →</a></div>
        @if($total24Shown === 0)<div class="rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800">Tidak ada insiden tercatat dalam 24 jam terakhir.</div>
        @else<div class="space-y-4">@foreach($summary24h as $row)@if($row['total'] > 0 && $row['key'] !== 'CSI_MOTION')<div><div class="flex justify-between gap-3 text-xs mb-2"><span class="font-semibold text-slate-700">{{ $row['label'] }}</span><span class="mono text-slate-500">{{ $row['total'] }}</span></div><div class="dash-progress"><span style="width:{{ max(4,round($row['total']/$maxCount*100)) }}%;background:linear-gradient(90deg,#e35c67,#f39a9f)"></span></div></div>@endif @endforeach</div>@endif
    </div>
    <div class="surface-card p-5 md:p-6">
        <div class="flex items-center justify-between gap-2 mb-5"><div><h2 class="dash-section-title">Detail konfigurasi</h2><p class="label mt-1">Parameter utama jaringan</p></div><a href="{{ route('configuration.index') }}" class="text-xs font-bold">Pengaturan →</a></div>
        @php $rows = [['Alamat IP',$config ? 'Server: '.$config->server_ip.' · ESP32: '.$config->esp_ip : 'Belum tersedia'],['Target WiFi',$config ? $config->target_ssid.($config->target_bssid ? ' ('.$config->target_bssid.')' : '').' · CH '.$config->channel : 'Belum tersedia'],['Batas deteksi DoS',$config ? 'Deauth ≥ '.$config->dos_limit.' pkt/s · Probe ≥ '.($config->dos_limit*2).' pkt/s' : 'Belum tersedia'],['Interval sampling',$config ? $config->sampling_interval.' ms' : 'Belum tersedia']]; @endphp
        <div class="space-y-2">@foreach($rows as [$title,$value])<div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-slate-50 px-3.5 py-3"><div class="min-w-0"><div class="text-xs font-bold text-slate-700">{{ $title }}</div><div class="mono text-[11px] text-slate-500 mt-1 break-words">{{ $value }}</div></div><span class="badge {{ $config ? 'badge-ok' : 'badge-mute' }}">{{ $config ? 'Siap' : 'Belum diatur' }}</span></div>@endforeach</div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    async function refreshNodes() {
        try {
            const res = await fetch('/api/nodes/status', {headers:{'Accept':'application/json'}});
            if (!res.ok) return;
            const list = await res.json();
            list.forEach(n => {
                const card = document.querySelector('[data-node-id="' + n.id + '"]');
                if (!card) return;
                const badge = card.querySelector('[data-role="badge"]');
                badge.className = 'badge ' + (!n.active ? 'badge-mute' : (n.online ? 'badge-ok' : 'badge-crit'));
                badge.textContent = !n.active ? 'Nonaktif' : (n.online ? 'Online' : 'Offline');
                card.querySelector('[data-role="seen"]').textContent = n.last_seen_text ? 'Data terakhir: ' + n.last_seen_text : 'Belum ada data masuk';
            });
        } catch (e) { /* retry pada interval berikutnya */ }
    }
    async function refreshServers() {
        const box = document.getElementById('srv-summary');
        try {
            const res = await fetch('/api/servers/status', {headers:{'Accept':'application/json'}});
            if (!res.ok) return;
            const list = await res.json();
            const active = list.filter(s => s.state !== 'DISABLED');
            if (!active.length) { box.textContent = 'Belum ada'; box.className = 'dash-stat-value mt-4 text-base'; return; }
            const up = active.filter(s => s.state === 'UP').length;
            const down = active.filter(s => s.state === 'DOWN').length;
            box.textContent = up + '/' + active.length + ' UP';
            box.className = 'dash-stat-value mt-4 ' + (down > 0 ? 'text-rose-600' : 'text-emerald-700');
        } catch (e) { /* abaikan gangguan sementara */ }
    }
    refreshNodes(); refreshServers();
    setInterval(refreshNodes, 4000); setInterval(refreshServers, 5000);
})();
</script>
@endpush
