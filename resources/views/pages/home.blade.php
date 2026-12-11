@extends('layouts.app')

@section('title', 'Dashboard')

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
@endphp

<div class="mb-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 mb-2">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Dashboard</h1>
            <p class="text-xs text-muted mt-0.5">Ringkasan jaringan, keamanan, dan captive portal saat ini.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('monitoring.index') }}" class="ax-btn ax-btn-ghost text-xs px-3 py-2">Pantau Jaringan</a>
            <a href="{{ route('vouchers.index') }}" class="ax-btn ax-btn-primary text-xs px-3 py-2">Kelola Voucher</a>
        </div>
    </div>
</div>

<!-- Baris kartu metrik utama (gaya referensi) -->
<div class="grid grid-cols-1 lg:grid-cols-4 gap-4 mb-6">
    <!-- Aktivitas (mirip Unique Visitors) -->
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

    <!-- Perangkat (mirip Devices: Mobile/Tablet/Desktop) -->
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
                <div class="w-1 h-3 rounded-full bg-purple-400"></div>
                <span class="text-xs text-muted">{{ $activeNodes }} Aktif</span>
            </div>
        </div>
        <div class="ax-stat-bg" style="bottom:-20px; right:-20px; width:110px; height:110px;"></div>
    </div>

    <!-- Saluran lalu lintas (mirip Traffic Channels donut) -->
    <div class="ax-card p-5 ax-stat flex flex-col">
        <div class="flex items-center justify-between mb-3">
            <div class="ax-stat-badge">Kategori</div>
            <div class="text-[10px] font-bold text-muted uppercase tracking-wider">Insiden</div>
        </div>
        <div class="flex items-center gap-4">
            <div class="ax-donut">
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
                        <span class="w-2 h-2 rounded-full {{ $loop->first ? 'bg-purple-400' : ($loop->index === 1 ? 'bg-emerald-400' : 'bg-amber-400') }}"></span>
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

    <!-- Klien terotorisasi (mirip Live Visitors) -->
    <div class="ax-card p-5 ax-stat" style="background: linear-gradient(135deg, rgba(139,92,246,.12), rgba(139,92,246,.06)); border-color: rgba(139,92,246,.35);">
        <div class="ax-stat-badge" style="background: rgba(139,92,246,.25); color: var(--purple); border-color: rgba(139,92,246,.45);">Captive Portal</div>
        <div class="ax-stat-value">{{ $authorizedClients }}</div>
        <div class="ax-stat-foot">Klien yang diizinkan terhubung</div>
        <a href="{{ route('devices.index') }}" class="ax-btn ax-btn-ghost mt-4 text-xs w-full text-center">Kelola perangkat &rarr;</a>
    </div>
</div>

<!-- Baris statistik tambahan (mirip Bounce Rate / Avg Visit Duration) -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="ax-card p-5">
        <div class="ax-stat-badge">Tingkat Ancaman</div>
        <div class="ax-stat-value mt-1">{{ $threatPct }}%</div>
        <div class="ax-stat-foot">Insiden kritis dari total 24 jam terakhir</div>
        <div class="mt-3 h-1.5 w-full bg-[#1a1a2e] rounded-full overflow-hidden">
            <div class="h-full bg-gradient-to-r from-purple-500 to-violet-600" style="width:{{ min(100, max(1, $threatPct)) }}%"></div>
        </div>
    </div>
    <div class="ax-card p-5">
        <div class="ax-stat-badge">Node Aktif</div>
        <div class="ax-stat-value mt-1" id="home-active-pct">{{ $activePct }}%</div>
        <div class="ax-stat-foot"><span id="home-online-count2">{{ $onlineNodes }}</span> dari {{ $totalNodes }} node mengirim data</div>
        <div class="mt-3 h-1.5 w-full bg-[#1a1a2e] rounded-full overflow-hidden">
            <div id="home-active-bar" class="h-full bg-gradient-to-r from-emerald-400 to-teal-500" style="width:{{ $activePct }}%"></div>
        </div>
    </div>
    <div class="ax-card p-5">
        <div class="ax-stat-badge">Voucher Aktif</div>
        <div class="ax-stat-value mt-1">{{ $voucherStats['active'] }}</div>
        <div class="ax-stat-foot">{{ $voucherStats['unused'] }} tersedia &middot; {{ $voucherStats['expired'] }} kedaluwarsa</div>
        <div class="mt-3 h-1.5 w-full bg-[#1a1a2e] rounded-full overflow-hidden">
            <div class="h-full bg-gradient-to-r from-blue-400 to-cyan-500" style="width:{{ $voucherStats['total'] ? min(100, round(($voucherStats['active'] / $voucherStats['total']) * 100)) : 0 }}%"></div>
        </div>
    </div>
</div>

<!-- Ringkasan node terbaru -->
<div class="ax-card overflow-hidden">
    <div class="p-4 border-b border-[#1a1a2e] flex flex-wrap items-center justify-between gap-2">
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
            <thead><tr>
                <th class="w-1/3">Node</th><th>Status</th><th class="text-right">RTT</th><th class="text-right">Loss</th><th class="text-right">Terakhir</th><th class="text-right">Insiden</th>
            </tr></thead>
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
                <tr><td colspan="6" class="p-4 text-center text-xs text-muted">Belum ada node. Tambahkan di menu Nodes.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    // Status node di Home dirender server sekali saat dimuat; polling ini menjaganya tetap hidup
    // dari /api/nodes/overview (sumber status yang sama dengan sidebar dan halaman Monitoring).
    const $ = id => document.getElementById(id);
    async function refreshNodeStatus() {
        try {
            const res = await fetch('/api/nodes/overview', { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) return;
            const list = await res.json();
            if (!Array.isArray(list)) return;
            let online = 0;
            list.forEach(n => {
                const live = n.active && n.online;
                if (live) online++;
                const badge = document.querySelector('[data-node-badge="' + n.id + '"]');
                if (badge) {
                    badge.className = 'ax-badge ' + (!n.active ? 'ax-badge-mute' : (live ? 'ax-badge-ok' : 'ax-badge-crit')) + ' text-xs';
                    badge.textContent = !n.active ? 'Nonaktif' : (live ? 'Online' : 'Offline');
                }
                const seen = document.querySelector('[data-node-seen="' + n.id + '"]');
                if (seen && n.last_seen_text) seen.textContent = n.last_seen_text;
            });
            const total = list.length, pct = total ? Math.round(online * 100 / total) : 0;
            if ($('home-online-count')) $('home-online-count').textContent = online;
            if ($('home-offline-count')) $('home-offline-count').textContent = total - online;
            if ($('home-online-count2')) $('home-online-count2').textContent = online;
            if ($('home-active-pct')) $('home-active-pct').textContent = pct + '%';
            if ($('home-active-bar')) $('home-active-bar').style.width = pct + '%';
        } catch (e) { /* coba lagi pada putaran berikutnya */ }
    }
    refreshNodeStatus(); setInterval(refreshNodeStatus, 4000);
})();
</script>
@endpush
