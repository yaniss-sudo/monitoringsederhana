@extends('layouts.app')

@section('title', 'Dashboard')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/oversee-home.css') }}">
@endpush

@section('content')
@php
    $admin = auth()->user()?->isAdmin();
    $totalNodes = $nodes->count();
    $onlineNodes = $nodes->where('online', true)->count();
    $offlineNodes = $totalNodes - $onlineNodes;
    $activeNodes = $nodes->where('active', true)->count();
    $activePct = $totalNodes ? round(($onlineNodes / $totalNodes) * 100) : 0;
    $threatPct = $total24h ? round(($critical24h / $total24h) * 100) : 0;
    $topCats = $summary24h->filter(fn ($r) => $r['total'] > 0)->take(3);
    $topCatsTotal = $topCats->sum('total');
    $donutRatio = $total24h > 0 ? ($topCatsTotal ? min(1, $topCatsTotal / $total24h) : 1) : 0;
    $voucherActivePct = $voucherStats['total'] ? min(100, round(($voucherStats['active'] / $voucherStats['total']) * 100)) : 0;
@endphp

<section class="fx-hero mb-6" data-tilt-scene>
    <div class="fx-art" aria-hidden="true">
        <i class="fx-disc" style="--d:14"></i>
        <div class="fx-phone" style="--d:28"><svg class="fx-wifi" viewBox="0 0 100 80"><path d="M38 56a17 17 0 0 1 24 0"/><path d="M24 42a37 37 0 0 1 52 0"/><path d="M10 28a57 57 0 0 1 80 0"/><circle cx="50" cy="70" r="3"/></svg></div>
        <i class="fx-ball fx-coin" style="--d:50">$</i>
        <i class="fx-ball fx-gold" style="--d:44;left:62%;top:12%;--s:76px"></i>
        <i class="fx-ball fx-black" style="--d:60;left:14%;top:52%;--s:58px"></i>
        <i class="fx-ball fx-white" style="--d:80;left:66%;top:66%;--s:64px">%</i>
        <i class="fx-ball fx-black" style="--d:100;left:2%;top:4%;--s:44px"></i>
        <i class="fx-ball fx-gold" style="--d:90;left:84%;top:44%;--s:34px"></i>
    </div>
    <div class="fx-copy">
        <h1>Jaringanmu,<br>terpantau penuh</h1>
        <p>Ringkasan jaringan, keamanan, dan captive portal saat ini.</p>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('monitoring.index') }}" class="fx-pill">Pantau Jaringan</a>
            <a href="{{ route('vouchers.index') }}" class="fx-pill fx-solid">Kelola Voucher</a>
        </div>
    </div>
</section>

<!-- Baris kartu metrik utama -->
<div class="grid grid-cols-1 lg:grid-cols-4 gap-4 mb-6">
    <!-- Insiden -->
    <div class="ax-card p-5 ax-stat">
        <div class="flex items-center justify-between mb-3">
            <div class="ax-stat-badge">Insiden</div>
            <div class="text-[10px] font-bold text-muted uppercase tracking-wider">24 jam</div>
        </div>
        <div class="ax-stat-value">{{ number_format($total24h) }}</div>
        <div class="ax-stat-foot mt-2">
            <span class="mono text-xs {{ $critical24h ? 'text-red-400' : 'text-emerald-400' }}">
                {{ $critical24h }} kritis{{ $total24h ? ' · ' . $threatPct . '%' : '' }}
            </span>
        </div>
        <div class="ax-stat-bg"></div>
    </div>

    <!-- Perangkat / Node -->
    <div class="ax-card p-5 ax-stat">
        <div class="flex items-center justify-between mb-3">
            <div class="ax-stat-badge">Perangkat</div>
            <div class="text-[10px] font-bold text-muted uppercase tracking-wider">Node</div>
        </div>
        <div class="ax-stat-value">{{ $totalNodes }}</div>
        <div class="space-y-2 mt-3">
            <div class="flex items-center gap-2">
                <div class="w-1 h-3 rounded-full bg-emerald-400"></div>
                <span class="text-xs text-muted"><span id="home-online-count">{{ $onlineNodes }}</span> Online</span>
            </div>
            <div class="flex items-center gap-2">
                <div class="w-1 h-3 rounded-full bg-red-500"></div>
                <span class="text-xs text-muted"><span id="home-offline-count">{{ $offlineNodes }}</span> Offline</span>
            </div>
            <div class="flex items-center gap-2">
                <div class="w-1 h-3 rounded-full bg-orange-400"></div>
                <span class="text-xs text-muted">{{ $activeNodes }} Aktif</span>
            </div>
        </div>
        <div class="ax-stat-bg ax-stat-bg-sm"></div>
    </div>

    <!-- Kategori Insiden (Donut) -->
    <div class="ax-card p-5 ax-stat flex flex-col">
        <div class="flex items-center justify-between mb-3">
            <div class="ax-stat-badge">Kategori</div>
            <div class="text-[10px] font-bold text-muted uppercase tracking-wider">Insiden</div>
        </div>
        <div class="flex items-center gap-4">
            <div class="ax-donut" data-donut-ratio="{{ $donutRatio }}">
                <svg viewBox="0 0 112 112">
                    <circle class="ax-donut-circle" cx="56" cy="56" r="44"></circle>
                    <circle class="ax-donut-progress" cx="56" cy="56" r="44" stroke-dashoffset="283"></circle>
                </svg>
                <div class="ax-donut-center">
                    <div class="ax-donut-number">{{ $total24h }}</div>
                    <div class="ax-donut-label">Total</div>
                </div>
            </div>
            <div class="flex flex-col gap-1.5">
                @foreach($topCats as $cat)
                    @php
                        $pct = $topCatsTotal ? round(($cat['total'] / $topCatsTotal) * 100) : 0;
                    @endphp
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full {{ $loop->first ? 'bg-orange-400' : ($loop->index === 1 ? 'bg-emerald-400' : 'bg-amber-400') }}"></span>
                        <span class="text-xs text-muted truncate max-w-[80px]">{{ $cat['label'] }}</span>
                        <span class="text-xs mono font-bold text-right w-10 text-[#9ca3af]">{{ $pct }}%</span>
                    </div>
                @endforeach
                @if($topCats->isEmpty())
                    <div class="text-xs text-muted">Belum ada data</div>
                @endif
            </div>
        </div>
    </div>

    <!-- Captive Portal -->
    <div class="ax-card ax-card-accent p-5 ax-stat">
        <div class="flex items-center justify-between mb-3">
            <div class="ax-stat-badge ax-stat-badge-strong">Captive Portal</div>
            <div class="text-[10px] font-bold text-muted uppercase tracking-wider">Klien</div>
        </div>
        <div class="ax-stat-value">{{ $authorizedClients }}</div>
        <div class="ax-stat-foot">Klien yang diizinkan terhubung</div>
        <a href="{{ route('devices.index') }}" class="ax-btn ax-btn-ghost mt-auto text-xs w-full text-center">Kelola perangkat &rarr;</a>
    </div>
</div>

<!-- Baris statistik tambahan -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="ax-card p-5">
        <div class="ax-stat-badge">Tingkat Ancaman</div>
        <div class="ax-stat-value mt-1">{{ $threatPct }}%</div>
        <div class="ax-stat-foot">Insiden kritis dari total 24 jam terakhir</div>
        <div class="ax-progress-track">
            <div class="ax-progress-fill bg-gradient-to-r from-orange-500 to-orange-600" style="width:{{ min(100, max(1, $threatPct)) }}%"></div>
        </div>
    </div>
    <div class="ax-card p-5">
        <div class="ax-stat-badge">Node Aktif</div>
        <div class="ax-stat-value mt-1" id="home-active-pct">{{ $activePct }}%</div>
        <div class="ax-stat-foot"><span id="home-online-count2">{{ $onlineNodes }}</span> dari {{ $totalNodes }} node mengirim data</div>
        <div class="ax-progress-track">
            <div id="home-active-bar" class="ax-progress-fill bg-gradient-to-r from-emerald-400 to-teal-500" style="width:{{ $activePct }}%"></div>
        </div>
    </div>
    <div class="ax-card p-5">
        <div class="ax-stat-badge">Voucher Aktif</div>
        <div class="ax-stat-value mt-1">{{ $voucherStats['active'] }}</div>
        <div class="ax-stat-foot">{{ $voucherStats['unused'] }} tersedia &middot; {{ $voucherStats['expired'] }} kedaluwarsa</div>
        <div class="ax-progress-track">
            <div class="ax-progress-fill bg-gradient-to-r from-blue-400 to-cyan-500" style="width:{{ $voucherActivePct }}%"></div>
        </div>
    </div>
</div>

<!-- Visualisasi Topologi Node 3D -->
<div class="ax-card overflow-hidden mb-6">
    <div class="p-4 border-b border-[#29292d] flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="ax-panel-title">Topologi Node 3D</h2>
            <p class="ax-subtitle">Arahkan kursor ke node untuk detail latensi &amp; status koneksi langsung.</p>
        </div>
        <div class="flex items-center gap-3 text-xs text-muted">
            <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-emerald-400"></span>Online</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-rose-500"></span>Offline</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-gray-500"></span>Nonaktif</span>
        </div>
    </div>

    <div id="home-topology-3d" class="ax-topo-stage" data-initial-nodes='@json($nodes)'>
        <div class="ax-topo-controls">
            <button type="button" id="topo-btn-rotate" class="ax-topo-ctrl-btn">Auto-Rotate</button>
            <button type="button" id="topo-btn-reset" class="ax-topo-ctrl-btn">Reset Sudut</button>
        </div>
        <div id="topo-hud" class="ax-topo-hud is-hidden" aria-live="polite">
            <div class="flex items-center justify-between gap-3">
                <span id="topo-hud-name" class="text-xs font-bold text-white">–</span>
                <span id="topo-hud-status" class="text-[11px] font-bold">–</span>
            </div>
            <div id="topo-hud-meta" class="mono text-[11px] text-muted mt-1">–</div>
        </div>
    </div>
</div>

<!-- Ringkasan node terbaru -->
<div class="ax-card overflow-hidden">
    <div class="p-4 border-b border-[#29292d] flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="ax-panel-title">Node Terkini</h2>
            <p class="ax-subtitle">Status terbaru setiap node terpantau.</p>
        </div>
        @if($admin)
            <a href="{{ route('nodes.index') }}" class="ax-btn ax-btn-ghost text-xs">Kelola node</a>
        @endif
    </div>
    <div class="overflow-x-auto">
        <table class="ax-table w-full text-sm">
            <thead>
                <tr>
                    <th class="w-1/3">Node</th>
                    <th>Status</th>
                    <th class="text-right">RTT</th>
                    <th class="text-right">Loss</th>
                    <th class="text-right">Terakhir</th>
                    <th class="text-right">Insiden</th>
                </tr>
            </thead>
            <tbody>
            @forelse($nodes as $n)
                <tr>
                    <td>
                        <div class="font-semibold">{{ $n['name'] }}</div>
                        <div class="text-xs text-muted">{{ $n['location'] ?: 'Lokasi belum diisi' }}</div>
                    </td>
                    <td>
                        <span data-node-badge="{{ $n['id'] }}" class="ax-badge {{ !$n['active'] ? 'ax-badge-mute' : ($n['online'] ? 'ax-badge-ok' : 'ax-badge-crit') }} text-xs">
                            {{ !$n['active'] ? 'Nonaktif' : ($n['online'] ? 'Online' : 'Offline') }}
                        </span>
                    </td>
                    <td class="text-right mono text-xs">{{ $n['rtt'] ? $n['rtt'] . ' ms' : '–' }}</td>
                    <td class="text-right mono text-xs">{{ $n['loss'] !== null ? number_format($n['loss'], 1) . '%' : '–' }}</td>
                    <td data-node-seen="{{ $n['id'] }}" class="text-right mono text-xs">{{ $n['seen'] ?: 'Belum ada' }}</td>
                    <td class="text-right mono text-xs {{ $n['critical'] ? 'text-red-400' : 'text-muted' }}">{{ $n['open'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="p-4 text-center text-xs text-muted">Belum ada node. Tambahkan di menu Nodes.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/oversee-home.js') }}" defer></script>
    <script type="module" src="{{ asset('js/oversee-home-3d.js') }}"></script>
@endpush
