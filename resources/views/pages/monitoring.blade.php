@extends('layouts.app')

@section('title', 'Monitoring')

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

<div>
    <h1 class="page-title">Monitoring jaringan</h1>
    <p class="label mt-0.5">Semua node ESP32 dipantau dalam satu halaman. Klik kartu untuk membuka detail node tersebut.</p>
</div>

<div>
    <div class="flex items-center justify-between mb-2">
        <h2 class="text-sm font-bold text-zinc-900">Semua node <span class="label">({{ $allNodes->count() }})</span></h2>
        @if(auth()->user()?->isAdmin())
            <a href="{{ route('nodes.index') }}" class="text-xs font-semibold underline">Kelola node</a>
        @endif
    </div>

    @if($allNodes->isEmpty())
        <div class="surface-card p-4"><p class="label !text-sm">Belum ada node. Tambahkan di menu Nodes &amp; Telegram (admin).</p></div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
            @foreach($allNodes as $n)
                <form method="POST" action="{{ route('nodes.select') }}">
                    @csrf
                    <input type="hidden" name="node_id" value="{{ $n->id }}">
                    <input type="hidden" name="to" value="monitoring">
                    <button type="submit" data-node-card="{{ $n->id }}"
                        class="surface-card p-3.5 w-full text-left block {{ $n->id === $selectedNodeId ? 'ring-2 ring-sky-700' : '' }}"
                        aria-label="Buka detail {{ $n->name }}">
                        <span class="flex items-start justify-between gap-2">
                            <span class="min-w-0 block">
                                <span class="block text-sm font-bold text-zinc-950 truncate">{{ $n->name }}</span>
                                <span class="block label truncate">{{ $n->location ?: 'Lokasi belum diisi' }}</span>
                            </span>
                            <span data-f="badge" class="badge {{ $n->is_active ? 'badge-crit' : 'badge-mute' }}">{{ $n->is_active ? 'Offline' : 'Nonaktif' }}</span>
                        </span>
                        <span class="flex items-end justify-between mt-2">
                            <span class="block">
                                <span class="label">Laju paket</span>
                                <span data-f="pps" class="mono text-2xl font-bold block">-</span>
                            </span>
                            <span class="block text-right">
                                <span class="label">Skor anomali</span>
                                <span data-f="anom" class="mono text-lg font-bold block">-</span>
                            </span>
                        </span>
                        <span class="block w-full h-14 surface-well mt-2"><canvas class="w-full h-full block"></canvas></span>
                        <span class="grid grid-cols-2 gap-2 mt-2 text-center">
                            <span class="block"><span data-f="rtt" class="mono text-xs font-bold block">-</span><span class="label">RTT gateway</span></span>
                            <span class="block"><span data-f="loss" class="mono text-xs font-bold block">-</span><span class="label">Packet loss</span></span>
                        </span>
                        <span data-f="seen" class="block label mt-2">Belum ada data</span>
                    </button>
                </form>
            @endforeach
        </div>
    @endif
</div>

<div class="pt-1 flex flex-wrap items-center justify-between gap-2">
    <div>
        <h2 class="text-sm font-bold text-zinc-900">Detail: {{ $currentNode?->name ?? '-' }}</h2>
        <p class="label mt-0.5">Data langsung node terpilih, diperbarui setiap 1 detik</p>
    </div>
    <div class="flex items-center gap-2">
        <span id="live-state"><span class="badge badge-mute">Memeriksa…</span></span>
        <a href="{{ route('attack.index') }}" class="btn btn-quiet">Deteksi serangan</a>
    </div>
</div>

<div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-3">
    <div class="surface-card p-3.5">
        <span class="label">Laju paket</span>
        <div id="val-pps" class="mono text-2xl font-bold mt-1">0</div>
        <div class="label mt-1">pkt/s</div>
    </div>
    <div class="surface-card p-3.5">
        <span class="label">RTT gateway</span>
        <div id="val-rtt" class="mono text-2xl font-bold mt-1">0.0</div>
        <div class="label mt-1">ms</div>
    </div>
    <div class="surface-card p-3.5">
        <span class="label">Packet loss</span>
        <div id="val-loss" class="mono text-2xl font-bold mt-1">0.0%</div>
        <div id="sub-loss" class="label mt-1">Link normal</div>
    </div>
    <div class="surface-card p-3.5">
        <span class="label">Upload telemetri</span>
        <div id="val-ul" class="mono text-2xl font-bold mt-1">0.0</div>
        <div class="label mt-1">Kbps ke server</div>
    </div>
    <div class="surface-card p-3.5">
        <span class="label">Rogue AP</span>
        <div id="val-rogue" class="mono text-2xl font-bold mt-1 text-emerald-800">BERSIH</div>
        <div id="sub-rogue" class="label mt-1 mono truncate">Tidak ada BSSID palsu</div>
    </div>
    <div class="surface-card p-3.5">
        <span class="label">Skor anomali (z)</span>
        <div id="val-anomaly" class="mono text-2xl font-bold mt-1">0.0</div>
        <div id="sub-anomaly" class="label mt-1">Menunggu baseline</div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-3">
    <div class="lg:col-span-8 surface-card p-3.5">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#C9C9CE] pb-2 mb-3">
            <span id="chart-title" class="text-sm font-semibold">Laju paket</span>
            <span id="chart-scale" class="mono text-[11px] text-zinc-600">Skala Y: 10</span>
        </div>
        <div id="chart-tabs" class="flex flex-wrap gap-1.5 mb-3" role="tablist" aria-label="Pilih metrik grafik"></div>
        <div class="w-full h-[300px] surface-well">
            <canvas id="chartCanvas" class="w-full h-full block"></canvas>
        </div>
    </div>

    <div class="lg:col-span-4 surface-card p-3.5">
        <div class="flex items-center justify-between border-b border-[#C9C9CE] pb-2 mb-3">
            <span class="text-sm font-semibold">Server target node ini</span>
            <a href="{{ route('servers.index') }}" class="text-xs font-semibold underline">Kelola</a>
        </div>
        @if($nodeServers->isEmpty())
            <p class="label !text-sm">Belum ada server target untuk node ini. Tambahkan di menu Servers.</p>
        @else
            <ul class="space-y-2">
                @foreach($nodeServers as $s)
                    <li class="surface-well p-2.5 flex items-center justify-between gap-2" data-server-id="{{ $s->id }}">
                        <div class="min-w-0">
                            <div class="text-xs font-semibold text-zinc-950 truncate">{{ $s->name }}</div>
                            <div class="mono text-[11px] text-zinc-600 truncate">{{ strtoupper($s->type) }} {{ $s->address() }}</div>
                        </div>
                        <div class="text-right shrink-0">
                            <span data-role="state" class="badge badge-mute">…</span>
                            <div data-role="latency" class="mono text-[11px] text-zinc-600 mt-0.5">-</div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>

<div class="surface-card p-3.5">
    <div class="flex items-center justify-between border-b border-[#C9C9CE] pb-2 mb-3">
        <span class="text-sm font-semibold">Anomali terbaru</span>
        <a href="{{ route('logs.index', ['category' => 'AI_ANOMALY']) }}" class="text-xs font-semibold underline">Lihat semua</a>
    </div>
    <ul id="anomaly-list" class="space-y-2 text-xs">
        <li class="label">Belum ada anomali terdeteksi.</li>
    </ul>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const DOS_LIMIT = @json($dosLimit);

    // Metrik yang bisa digambar. ref = garis batas yang dipakai backend untuk memicu log.
    const METRICS = {
        pps:           { label: 'Laju paket',        unit: 'pkt/s', min: 10 },
        gateway_rtt:   { label: 'RTT gateway',       unit: 'ms',    min: 20 },
        packet_loss:   { label: 'Packet loss',       unit: '%',     min: 30, ref: 25, refLabel: 'Batas degradasi link (25%)' },
        deauth_pps:    { label: 'Deauth / disassoc', unit: 'pkt/s', min: 10, ref: DOS_LIMIT, refLabel: 'Batas deauth flood (' + DOS_LIMIT + ' pkt/s)' },
        beacon_pps:    { label: 'Beacon',            unit: 'pkt/s', min: 10 },
        probe_pps:     { label: 'Probe request',     unit: 'pkt/s', min: 10, ref: DOS_LIMIT * 2, refLabel: 'Batas probe flood (' + (DOS_LIMIT * 2) + ' pkt/s)' },
        anomaly_score: { label: 'Skor anomali',      unit: 'z',     min: 6,  ref: 4, refLabel: 'Ambang anomali (z = 4)' },
    };
    let currentMetric = 'pps';
    let lastHistory = [];

    const canvas = document.getElementById('chartCanvas');
    const ctx = canvas.getContext('2d');
    const num = v => Number(v) || 0;

    /* ---------- Tab pilih metrik ---------- */
    const tabs = document.getElementById('chart-tabs');
    Object.entries(METRICS).forEach(([key, m]) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.dataset.metric = key;
        b.setAttribute('role', 'tab');
        b.textContent = m.label;
        b.addEventListener('click', () => { currentMetric = key; paintTabs(); drawChart(lastHistory); });
        tabs.appendChild(b);
    });
    function paintTabs() {
        tabs.querySelectorAll('button').forEach(b => {
            const on = b.dataset.metric === currentMetric;
            b.className = 'btn !py-1 !px-2.5 ' + (on ? '' : 'btn-quiet');
            b.setAttribute('aria-selected', String(on));
        });
        document.getElementById('chart-title').textContent = METRICS[currentMetric].label + ' (' + METRICS[currentMetric].unit + ')';
    }
    paintTabs();

    /* ---------- Util gambar ---------- */
    function setupCanvas(c, cx) {
        const rect = c.getBoundingClientRect();
        const dpr = window.devicePixelRatio || 1;
        c.width = rect.width * dpr;
        c.height = rect.height * dpr;
        cx.setTransform(dpr, 0, 0, dpr, 0, 0);
        return { w: rect.width, h: rect.height };
    }

    // Kurva halus melalui titik-titik data (Catmull-Rom -> Bezier).
    function smoothLine(cx, points) {
        if (points.length < 2) return;
        cx.beginPath();
        cx.moveTo(points[0].x, points[0].y);
        for (let i = 0; i < points.length - 1; i++) {
            const p0 = points[i === 0 ? i : i - 1], p1 = points[i], p2 = points[i + 1];
            const p3 = points[i + 2 < points.length ? i + 2 : i + 1];
            cx.bezierCurveTo(p1.x + (p2.x - p0.x) / 6, p1.y + (p2.y - p0.y) / 6,
                             p2.x - (p3.x - p1.x) / 6, p2.y - (p3.y - p1.y) / 6, p2.x, p2.y);
        }
    }

    function drawChart(history) {
        const m = METRICS[currentMetric];
        const { w, h } = setupCanvas(canvas, ctx);
        const padL = 46, padR = 14, padT = 26, padB = 26;
        const plotW = w - padL - padR, plotH = h - padT - padB;
        ctx.clearRect(0, 0, w, h);

        const values = history.map(d => num(d[currentMetric]));
        const maxData = Math.max(m.min, Math.ceil(Math.max(0, ...values, m.ref ? m.ref * 1.2 : 0) * 1.2));
        document.getElementById('chart-scale').textContent = 'Skala Y: ' + maxData;

        ctx.font = '10px "JetBrains Mono", monospace';
        for (let r = 0; r <= 5; r++) {
            const y = padT + (plotH / 5) * r;
            ctx.strokeStyle = r === 5 ? '#D4D4D8' : '#EEEEF0'; ctx.lineWidth = 1;
            ctx.beginPath(); ctx.moveTo(padL, y); ctx.lineTo(padL + plotW, y); ctx.stroke();
            ctx.fillStyle = '#8A8A92'; ctx.textAlign = 'right';
            ctx.fillText((maxData - (maxData / 5) * r).toFixed(maxData < 10 ? 1 : 0), padL - 8, y + 3);
        }
        if (history.length < 2) {
            ctx.fillStyle = '#8A8A92'; ctx.textAlign = 'center';
            ctx.fillText('Menunggu data dari node…', padL + plotW / 2, padT + plotH / 2);
            return;
        }

        const getY = v => padT + plotH - (Math.min(v, maxData) / maxData) * plotH;
        const stepX = plotW / (history.length - 1);
        const pts = values.map((v, i) => ({ x: padL + i * stepX, y: getY(v) }));

        // Label waktu di sumbu X
        const every = Math.max(1, Math.ceil(history.length / 6));
        ctx.fillStyle = '#8A8A92'; ctx.textAlign = 'center';
        history.forEach((d, i) => { if (i % every === 0 || i === history.length - 1) ctx.fillText(d.time || '', pts[i].x, padT + plotH + 16); });

        // Area gradasi
        const grad = ctx.createLinearGradient(0, padT, 0, padT + plotH);
        grad.addColorStop(0, 'rgba(3,105,161,0.22)'); grad.addColorStop(1, 'rgba(3,105,161,0.02)');
        ctx.save(); smoothLine(ctx, pts);
        ctx.lineTo(pts[pts.length - 1].x, padT + plotH); ctx.lineTo(pts[0].x, padT + plotH); ctx.closePath();
        ctx.fillStyle = grad; ctx.fill(); ctx.restore();

        // Garis batas
        if (m.ref) {
            const yRef = getY(m.ref);
            ctx.strokeStyle = '#D97706'; ctx.lineWidth = 1.5; ctx.setLineDash([5, 4]);
            ctx.beginPath(); ctx.moveTo(padL, yRef); ctx.lineTo(padL + plotW, yRef); ctx.stroke(); ctx.setLineDash([]);
        }

        // Kurva utama
        ctx.lineJoin = 'round'; ctx.lineCap = 'round';
        ctx.strokeStyle = '#0369A1'; ctx.lineWidth = 2.5;
        smoothLine(ctx, pts); ctx.stroke();

        // Titik; merah bila melewati batas
        pts.forEach((p, i) => {
            const over = m.ref && values[i] >= m.ref;
            ctx.beginPath(); ctx.arc(p.x, p.y, over ? 4 : 2, 0, Math.PI * 2);
            ctx.fillStyle = over ? '#DC2626' : '#0369A1'; ctx.fill();
        });

        // Legenda
        let lx = padL; const ly = 8;
        ctx.font = '11px Inter, sans-serif'; ctx.textAlign = 'left'; ctx.textBaseline = 'middle';
        const legend = [{ color: '#0369A1', label: m.label, dash: false }];
        if (m.ref) legend.push({ color: '#D97706', label: m.refLabel, dash: true });
        legend.forEach(it => {
            ctx.strokeStyle = it.color; ctx.lineWidth = 2; ctx.setLineDash(it.dash ? [4, 3] : []);
            ctx.beginPath(); ctx.moveTo(lx, ly); ctx.lineTo(lx + 16, ly); ctx.stroke(); ctx.setLineDash([]);
            ctx.fillStyle = '#52525B'; ctx.fillText(it.label, lx + 20, ly + 1);
            lx += 20 + ctx.measureText(it.label).width + 18;
        });
        ctx.textBaseline = 'alphabetic';
    }

    /* ---------- Panel angka & anomali ---------- */
    function setLive(text, cls) {
        const box = document.getElementById('live-state');
        const el = document.createElement('span');
        el.className = 'badge ' + cls;
        el.textContent = text;
        box.replaceChildren(el);
    }

    function renderAnomaly(score, items) {
        score = num(score);
        const v = document.getElementById('val-anomaly');
        v.textContent = score.toFixed(1);
        v.className = 'mono text-2xl font-bold mt-1 ' + (score >= 8 ? 'text-red-700' : score >= 4 ? 'text-amber-700' : 'text-zinc-950');
        document.getElementById('sub-anomaly').textContent = score >= 4 ? 'Menyimpang dari baseline' : 'Normal';

        const list = document.getElementById('anomaly-list');
        if (!items.length) {
            const li = document.createElement('li');
            li.className = 'label';
            li.textContent = 'Belum ada anomali terdeteksi.';
            list.replaceChildren(li);
            return;
        }
        list.replaceChildren(...items.map(it => {
            const li = document.createElement('li');
            li.className = 'flex items-start gap-2';
            const b = document.createElement('span');
            b.className = 'badge ' + (it.severity === 'CRITICAL' ? 'badge-crit' : 'badge-warn');
            b.textContent = it.severity === 'CRITICAL' ? 'Kritis' : 'Peringatan';
            const t = document.createElement('span');
            t.className = 'mono';
            t.textContent = it.time + '  ' + it.metric;
            li.append(b, t);
            return li;
        }));
    }

    function renderStats(d) {
        document.getElementById('val-pps').textContent = num(d.pps);
        document.getElementById('val-rtt').textContent = num(d.gateway_rtt).toFixed(1);
        document.getElementById('val-ul').textContent = num(d.upload_kbps).toFixed(1);

        const loss = num(d.packet_loss);
        const lossEl = document.getElementById('val-loss');
        lossEl.textContent = loss.toFixed(1) + '%';
        lossEl.className = 'mono text-2xl font-bold mt-1 ' + (loss >= 25 ? 'text-red-700' : loss >= 10 ? 'text-amber-700' : 'text-zinc-950');
        document.getElementById('sub-loss').textContent = loss >= 25 ? 'Link terdegradasi / interferensi' : loss >= 10 ? 'Mulai tinggi' : 'Link normal';

        const rogue = num(d.rogue_ap_count) > 0;
        const rEl = document.getElementById('val-rogue');
        rEl.textContent = rogue ? 'TERDETEKSI' : 'BERSIH';
        rEl.className = 'mono text-2xl font-bold mt-1 ' + (rogue ? 'text-red-700' : 'text-emerald-800');
        document.getElementById('sub-rogue').textContent = rogue ? (d.rogue_bssid || 'BSSID tidak diketahui') : 'Tidak ada BSSID palsu';
    }

    async function pollStream() {
        try {
            const res = await fetch('/api/wifi-sensing/stream');
            const json = await res.json();
            if (!json.online || !json.latest) {
                setLive('Offline', 'badge-crit');
                lastHistory = [];
                drawChart([]);
                return;
            }
            lastHistory = json.history || [];
            const L = json.latest;
            setLive(num(L.anomaly_score) >= 4 ? 'Online · anomali' : 'Online · stabil', num(L.anomaly_score) >= 4 ? 'badge-warn' : 'badge-ok');
            renderStats(L);
            renderAnomaly(L.anomaly_score, json.anomalies || []);
            drawChart(lastHistory);
        } catch (e) { /* coba lagi pada putaran berikutnya */ }
    }

    /* ---------- Kartu semua node: angka ringkas + grafik mini yang menumpuk selama halaman terbuka ---------- */
    const sparkBuf = {};
    function drawSpark(c, series, online) {
        const cx = c.getContext('2d');
        const { w, h } = setupCanvas(c, cx);
        cx.clearRect(0, 0, w, h);
        const pad = 4;
        if (!online || series.length < 2) {
            cx.strokeStyle = '#D4D4D8'; cx.lineWidth = 1;
            cx.beginPath(); cx.moveTo(pad, h - pad); cx.lineTo(w - pad, h - pad); cx.stroke();
            return;
        }
        const max = Math.max(5, ...series);
        const step = (w - 2 * pad) / (series.length - 1);
        const pts = series.map((v, i) => ({ x: pad + i * step, y: pad + (h - 2 * pad) * (1 - v / max) }));
        cx.lineJoin = 'round'; cx.lineCap = 'round'; cx.strokeStyle = '#0369A1'; cx.lineWidth = 2;
        smoothLine(cx, pts); cx.stroke();
    }

    async function pollOverview() {
        try {
            const res = await fetch('/api/nodes/overview');
            const list = await res.json();
            list.forEach(n => {
                const card = document.querySelector('[data-node-card="' + n.id + '"]');
                if (!card) return;
                const set = (f, t) => { const el = card.querySelector('[data-f="' + f + '"]'); if (el) el.textContent = t; };
                const L = n.latest;
                let txt = 'Offline', cls = 'badge-crit';
                if (!n.active) { txt = 'Nonaktif'; cls = 'badge-mute'; }
                else if (L && num(L.anomaly_score) >= 4) { txt = 'Anomali'; cls = 'badge-warn'; }
                else if (L) { txt = 'Online'; cls = 'badge-ok'; }
                const badge = card.querySelector('[data-f="badge"]');
                badge.className = 'badge ' + cls;
                badge.textContent = txt;

                set('pps', L ? num(L.pps) + ' pkt/s' : '-');
                set('rtt', L ? Math.round(num(L.gateway_rtt)) + ' ms' : '-');
                set('loss', L ? num(L.packet_loss).toFixed(1) + '%' : '-');
                set('anom', L ? num(L.anomaly_score).toFixed(1) : '-');
                set('seen', L ? 'Data masuk ' + L.time : (n.last_seen_text ? 'Terakhir: ' + n.last_seen_text : 'Belum ada data'));

                if (!sparkBuf[n.id]) sparkBuf[n.id] = [];
                if (L) { sparkBuf[n.id].push(num(L.pps)); if (sparkBuf[n.id].length > 40) sparkBuf[n.id].shift(); }
                else sparkBuf[n.id] = [];
                drawSpark(card.querySelector('canvas'), sparkBuf[n.id], !!L);
            });
        } catch (e) { /* coba lagi pada putaran berikutnya */ }
    }

    /* ---------- Status server target node terpilih ---------- */
    const SRV_CLS = { UP: 'badge-ok', DOWN: 'badge-crit', UNKNOWN: 'badge-mute', STALE: 'badge-warn', DISABLED: 'badge-mute' };
    const SRV_TXT = { UP: 'UP', DOWN: 'DOWN', UNKNOWN: 'Belum dicek', STALE: 'Data basi', DISABLED: 'Nonaktif' };
    async function pollServers() {
        if (!document.querySelector('[data-server-id]')) return;
        try {
            const res = await fetch('/api/servers/status');
            const list = await res.json();
            list.forEach(s => {
                const row = document.querySelector('li[data-server-id="' + s.id + '"]');
                if (!row) return;
                const st = row.querySelector('[data-role="state"]');
                st.className = 'badge ' + (SRV_CLS[s.state] || 'badge-mute');
                st.textContent = SRV_TXT[s.state] || s.state;
                row.querySelector('[data-role="latency"]').textContent = s.latency != null ? Math.round(s.latency) + ' ms' : '-';
            });
        } catch (e) { /* abaikan */ }
    }

    pollStream(); pollOverview(); pollServers();
    setInterval(pollStream, 1000);
    setInterval(pollOverview, 1000);
    setInterval(pollServers, 3000);
    window.addEventListener('resize', () => drawChart(lastHistory));
})();
</script>
@endpush
