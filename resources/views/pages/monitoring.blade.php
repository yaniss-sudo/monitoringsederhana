@extends('layouts.app')

@section('title', 'Monitoring')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/oversee-monitoring.css') }}">
@endpush

@section('content')
@php
    $allNodes   = \App\Models\Node::orderBy('id')->get();
    $currentNode = \App\Models\Node::current();
    $selectedNodeId = $currentNode?->id;
    $nodeServers = $selectedNodeId
        ? \App\Models\Server::where('node_id', $selectedNodeId)->orderBy('id')->get()
        : collect();
    $dosLimit = (int) ($config->dos_limit ?? 15);
@endphp

<div id="monitoring-root" data-dos-limit="{{ $dosLimit }}" class="space-y-4">
    <div>
        <h1 class="page-title">Monitoring jaringan</h1>
        <p class="label mt-0.5">Semua node dipantau dalam satu halaman. Klik kartu untuk membuka detail node tersebut.</p>
    </div>

    <div>
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
            <h2 class="text-sm font-bold text-white">Semua node <span class="ax-label">({{ $allNodes->count() }})</span></h2>
            @if(auth()->user()?->isAdmin())
                <a href="{{ route('nodes.index') }}" class="text-xs font-semibold underline">Kelola node</a>
            @endif
        </div>

        @if($allNodes->isEmpty())
            <div class="ax-card p-4"><p class="label !text-sm">Belum ada node. Tambahkan di menu Nodes &amp; Telegram (admin).</p></div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-2 gap-4">
                @foreach($allNodes as $n)
                    <form method="POST" action="{{ route('nodes.select') }}">
                        @csrf
                        <input type="hidden" name="node_id" value="{{ $n->id }}">
                        <input type="hidden" name="to" value="monitoring">
                        <button type="submit" data-node-card="{{ $n->id }}"
                            class="ax-card ax-node-card p-3.5 w-full text-left block {{ $n->id === $selectedNodeId ? 'ring-2 ring-sky-700' : '' }}"
                            aria-label="Buka detail {{ $n->name }}">
                            <span class="flex items-start justify-between gap-2">
                                <span class="min-w-0 block">
                                    <span class="block text-sm font-bold text-white truncate">{{ $n->name }}</span>
                                    <span class="block ax-label truncate">{{ $n->location ?: 'Lokasi belum diisi' }}</span>
                                </span>
                                <span data-f="badge" class="ax-badge {{ $n->is_active ? 'ax-badge-crit' : 'ax-badge-mute' }}">{{ $n->is_active ? 'Offline' : 'Nonaktif' }}</span>
                            </span>
                            <span class="flex items-end justify-between mt-2">
                                <span class="block">
                                    <span class="ax-label">Laju paket</span>
                                    <span data-f="pps" class="mono text-2xl font-bold block">-</span>
                                </span>
                                <span class="block text-right">
                                    <span class="ax-label">Skor anomali</span>
                                    <span data-f="anom" class="mono text-lg font-bold block">-</span>
                                </span>
                            </span>
                            <span class="block w-full h-14 ax-card-2 mt-2"><canvas class="w-full h-full block"></canvas></span>
                            <span class="grid grid-cols-2 gap-2 mt-2 text-center">
                                <span class="block"><span data-f="rtt" class="mono text-xs font-bold block">-</span><span class="ax-label">RTT gateway</span></span>
                                <span class="block"><span data-f="loss" class="mono text-xs font-bold block">-</span><span class="ax-label">Packet loss</span></span>
                            </span>
                            <span data-f="seen" class="block ax-label mt-2">Belum ada data</span>
                        </button>
                    </form>
                @endforeach
            </div>
        @endif
    </div>

    <div class="pt-1 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="text-sm font-bold text-white">Detail: {{ $currentNode?->name ?? '-' }}</h2>
            <p class="label mt-0.5">Data langsung node terpilih, diperbarui setiap 1 detik</p>
        </div>
        <div class="flex items-center gap-2">
            <span id="live-state"><span class="ax-badge ax-badge-mute">Memeriksa…</span></span>
            <a href="{{ route('attack.index') }}" class="ax-btn ax-btn-ghost">Deteksi serangan</a>
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-3 2xl:grid-cols-6 gap-3">
        <div class="ax-card p-3.5">
            <span class="ax-label">Laju paket</span>
            <div id="val-pps" class="mono text-2xl font-bold mt-1">0</div>
            <div class="label mt-1">pkt/s</div>
        </div>
        <div class="ax-card p-3.5">
            <span class="ax-label">RTT gateway</span>
            <div id="val-rtt" class="mono text-2xl font-bold mt-1">0.0</div>
            <div class="label mt-1">ms</div>
        </div>
        <div class="ax-card p-3.5">
            <span class="ax-label">Packet loss</span>
            <div id="val-loss" class="mono text-2xl font-bold mt-1">0.0%</div>
            <div id="sub-loss" class="label mt-1">Link normal</div>
        </div>
        <div class="ax-card p-3.5">
            <span class="ax-label">Upload telemetri</span>
            <div id="val-ul" class="mono text-2xl font-bold mt-1">0.0</div>
            <div class="label mt-1">Kbps ke server</div>
        </div>
        <div class="ax-card p-3.5">
            <span class="ax-label">Rogue AP</span>
            <div id="val-rogue" class="mono text-2xl font-bold mt-1 text-emerald-400">BERSIH</div>
            <div id="sub-rogue" class="label mt-1 mono truncate">Tidak ada BSSID palsu</div>
        </div>
        <div class="ax-card p-3.5">
            <span class="ax-label">Skor anomali (z)</span>
            <div id="val-anomaly" class="mono text-2xl font-bold mt-1">0.0</div>
            <div id="sub-anomaly" class="label mt-1">Menunggu baseline</div>
        </div>
    </div>

    <!-- Visualisasi 3D Gelombang Telemetri & Node Aktif -->
    <div class="ax-card overflow-hidden">
        <div class="p-3.5 border-b border-[#1f1f2e] flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-sm font-semibold text-white">Visualisasi Telemetri 3D — {{ $currentNode?->name ?? 'Node' }}</h3>
                <p class="label mt-0.5">Gelombang RF &amp; orbit server target bereaksi langsung terhadap trafik paket serta skor anomali.</p>
            </div>
            <div class="flex items-center gap-3 text-xs text-muted">
                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-sky-400"></span>Stabil</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-amber-400"></span>Anomali</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-rose-500"></span>Kritis / Rogue</span>
            </div>
        </div>

        <div id="monitoring-3d-stage" class="ax-mon3d-stage" data-initial-servers='@json($nodeServers)'>
            <div class="ax-mon3d-controls">
                <button type="button" id="mon3d-btn-rotate" class="ax-mon3d-btn">Auto-Rotate</button>
                <button type="button" id="mon3d-btn-reset" class="ax-mon3d-btn">Reset Sudut</button>
            </div>
            <div class="ax-mon3d-hud" aria-live="polite">
                <div id="mon3d-hud-mode" class="text-xs font-bold text-slate-400">MEMERIKSA SINYAL…</div>
                <div id="mon3d-hud-detail" class="mono text-[11px] text-muted mt-0.5">Menghubungkan ke stream telemetri node</div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3">
        <div class="lg:col-span-8 ax-card p-3.5">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#1f1f2e] pb-2 mb-3">
                <span id="chart-title" class="text-sm font-semibold">Laju paket</span>
                <span id="chart-scale" class="mono text-[11px] text-[#9ca3af]">Skala Y: 10</span>
            </div>
            <div id="chart-tabs" class="flex flex-wrap gap-1.5 mb-3" role="tablist" aria-label="Pilih metrik grafik"></div>
            <div class="w-full h-[220px] sm:h-[280px] ax-card-2">
                <canvas id="chartCanvas" class="w-full h-full block"></canvas>
            </div>
        </div>

        <div class="lg:col-span-4 ax-card p-3.5">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#1f1f2e] pb-2 mb-3">
                <span class="text-sm font-semibold">Server target node ini</span>
                <a href="{{ route('servers.index') }}" class="text-xs font-semibold underline">Kelola</a>
            </div>
            @if($nodeServers->isEmpty())
                <p class="label !text-sm">Belum ada server target untuk node ini. Tambahkan di menu Servers.</p>
            @else
                <ul class="space-y-2">
                    @foreach($nodeServers as $s)
                        <li class="ax-card-2 p-2.5 flex items-center justify-between gap-2" data-server-id="{{ $s->id }}">
                            <div class="min-w-0">
                                <div class="text-xs font-semibold text-white truncate">{{ $s->name }}</div>
                                <div class="mono text-[11px] text-[#9ca3af] truncate">{{ strtoupper($s->type) }} {{ $s->address() }}</div>
                            </div>
                            <div class="text-right shrink-0">
                                <span data-role="state" class="ax-badge ax-badge-mute">…</span>
                                <div data-role="latency" class="mono text-[11px] text-[#9ca3af] mt-0.5">-</div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    <div class="ax-card p-3.5">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#1f1f2e] pb-2 mb-3">
            <span class="text-sm font-semibold">Anomali terbaru</span>
            <a href="{{ route('logs.index', ['category' => 'AI_ANOMALY']) }}" class="text-xs font-semibold underline">Lihat semua</a>
        </div>
        <ul id="anomaly-list" class="space-y-2 text-xs">
            <li class="ax-label">Belum ada anomali terdeteksi.</li>
        </ul>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/oversee-monitoring.js') }}" defer></script>
    <script type="module" src="{{ asset('js/oversee-monitoring-3d.js') }}"></script>
@endpush
