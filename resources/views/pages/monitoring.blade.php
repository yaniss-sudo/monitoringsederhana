@extends('layouts.app')

@section('title', 'CSI Monitoring')

@section('content')
<div>
    <h1 class="page-title">Monitoring CSI</h1>
    <p class="label mt-0.5">Data langsung dari ESP32, diperbarui setiap 0,4 detik</p>
</div>

<div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
    <div class="surface-card p-3.5">
        <span class="label">Delta amplitudo (ΔA)</span>
        <div id="val-wave" class="mono text-2xl font-bold mt-1">0.00</div>
        <div id="sub-wave" class="label mt-1">Gangguan sinyal saat ini</div>
    </div>
    <div class="surface-card p-3.5">
        <span class="label">Ambang batas (τ)</span>
        <div id="val-threshold" class="mono text-2xl font-bold text-amber-700 mt-1">{{ $config->csi_threshold ?? '0.00' }}</div>
        <div class="label mt-1">Hasil kalibrasi</div>
    </div>
    <div class="surface-card p-3.5">
        <div class="flex justify-between items-center">
            <span class="label">Puncak tertinggi</span>
            <button onclick="resetPeak()" class="text-[11px] font-semibold underline">Reset</button>
        </div>
        <div id="val-peak" class="mono text-2xl font-bold mt-1">0.00</div>
        <div id="sub-peak" class="label mt-1">Pukul --:--:--</div>
    </div>
    <div class="surface-card p-3.5">
        <span class="label">Laju paket</span>
        <div id="val-pps" class="mono text-2xl font-bold text-emerald-800 mt-1">0 pkt/s</div>
        <div id="live-state" class="mt-1"><span class="badge badge-mute">Offline</span></div>
    </div>
    <div class="surface-card p-3.5 col-span-2 lg:col-span-1">
        <span class="label">Skor anomali (z)</span>
        <div id="val-anomaly" class="mono text-2xl font-bold mt-1">0.0</div>
        <div id="sub-anomaly" class="label mt-1">Menunggu baseline</div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-3">
    <div class="lg:col-span-8 surface-card p-3.5">
        <div class="flex items-center justify-between border-b border-[#C9C9CE] pb-2 mb-3">
            <span class="text-sm font-semibold">Variansi CSI terhadap waktu</span>
            <span id="scope-scale" class="mono text-[11px] text-zinc-600">Skala Y: 10.0</span>
        </div>
        <div class="w-full h-[300px] surface-well">
            <canvas id="scopeCanvas" class="w-full h-full block"></canvas>
        </div>
    </div>

    <div class="lg:col-span-4 surface-card p-3.5">
        <div class="flex items-center justify-between border-b border-[#C9C9CE] pb-2 mb-3">
            <span class="text-sm font-semibold">Waterfall energi</span>
            <span class="mono text-[11px] text-zinc-600">Terbaru di atas</span>
        </div>
        <div class="w-full h-[300px] surface-well">
            <canvas id="waterfallCanvas" class="w-full h-full block"></canvas>
        </div>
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
    let peakValue = 0;
    let lastTimestamp = '';
    const scopeCanvas = document.getElementById('scopeCanvas');
    const sCtx = scopeCanvas.getContext('2d');
    const wfCanvas = document.getElementById('waterfallCanvas');
    const wfCtx = wfCanvas.getContext('2d');
    let wfBuffer = [];

    function setLive(text, cls) {
        const box = document.getElementById('live-state');
        const el = document.createElement('span');
        el.className = 'badge ' + cls;
        el.textContent = text;
        box.replaceChildren(el);
    }

    function renderAnomaly(score, items) {
        const v = document.getElementById('val-anomaly');
        v.textContent = Number(score || 0).toFixed(1);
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

    function resetPeak() {
        peakValue = 0;
        document.getElementById('val-peak').textContent = '0.00';
        document.getElementById('sub-peak').textContent = 'Pukul --:--:--';
    }

    function setupCanvas(canvas, ctx) {
        const rect = canvas.getBoundingClientRect();
        const dpr = window.devicePixelRatio || 1;
        canvas.width = rect.width * dpr;
        canvas.height = rect.height * dpr;
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        return { w: rect.width, h: rect.height };
    }

    // Kurva halus melalui titik-titik data (Catmull-Rom -> Bezier), bukan garis patah-patah.
    function drawSmoothLine(ctx, points) {
        if (points.length < 2) return;
        ctx.beginPath();
        ctx.moveTo(points[0].x, points[0].y);
        for (let i = 0; i < points.length - 1; i++) {
            const p0 = points[i === 0 ? i : i - 1];
            const p1 = points[i];
            const p2 = points[i + 1];
            const p3 = points[i + 2 < points.length ? i + 2 : i + 1];
            const cp1x = p1.x + (p2.x - p0.x) / 6;
            const cp1y = p1.y + (p2.y - p0.y) / 6;
            const cp2x = p2.x - (p3.x - p1.x) / 6;
            const cp2y = p2.y - (p3.y - p1.y) / 6;
            ctx.bezierCurveTo(cp1x, cp1y, cp2x, cp2y, p2.x, p2.y);
        }
    }

    function drawOscilloscope(history) {
        const { w, h } = setupCanvas(scopeCanvas, sCtx);
        const padL = 44, padR = 14, padT = 28, padB = 26;
        const plotW = w - padL - padR, plotH = h - padT - padB;
        sCtx.clearRect(0, 0, w, h);

        let maxData = 10;
        if (history.length > 0) {
            maxData = Math.max(10, Math.ceil(Math.max(...history.map(d => Math.max(d.wave, d.threshold)), peakValue) * 1.25));
        }
        document.getElementById('scope-scale').textContent = `Skala Y: ${maxData.toFixed(1)}`;

        // Grid halus, hanya garis dasar yang tegas
        for (let r = 0; r <= 5; r++) {
            const y = padT + (plotH / 5) * r;
            sCtx.strokeStyle = r === 5 ? '#D4D4D8' : '#EEEEF0';
            sCtx.lineWidth = 1;
            sCtx.beginPath(); sCtx.moveTo(padL, y); sCtx.lineTo(padL + plotW, y); sCtx.stroke();
            sCtx.fillStyle = '#8A8A92'; sCtx.font = '10px "JetBrains Mono", monospace'; sCtx.textAlign = 'right';
            sCtx.fillText((maxData - (maxData / 5) * r).toFixed(1), padL - 8, y + 3);
        }

        if (history.length < 2) return;
        const getY = v => padT + plotH - (Math.min(v, maxData) / maxData) * plotH;
        const stepX = plotW / (history.length - 1);
        const points = history.map((pt, i) => ({ x: padL + i * stepX, y: getY(pt.wave) }));

        // Label waktu di sumbu X (beberapa titik saja agar tidak penuh)
        const labelEvery = Math.max(1, Math.ceil(history.length / 6));
        sCtx.fillStyle = '#8A8A92'; sCtx.font = '10px "JetBrains Mono", monospace'; sCtx.textAlign = 'center';
        history.forEach((pt, i) => {
            if (i % labelEvery === 0 || i === history.length - 1) {
                sCtx.fillText(pt.time || '', padL + i * stepX, padT + plotH + 16);
            }
        });

        // Area gradasi di bawah kurva
        const grad = sCtx.createLinearGradient(0, padT, 0, padT + plotH);
        grad.addColorStop(0, 'rgba(3, 105, 161, 0.22)');
        grad.addColorStop(1, 'rgba(3, 105, 161, 0.02)');
        sCtx.save();
        drawSmoothLine(sCtx, points);
        sCtx.lineTo(points[points.length - 1].x, padT + plotH);
        sCtx.lineTo(points[0].x, padT + plotH);
        sCtx.closePath();
        sCtx.fillStyle = grad;
        sCtx.fill();
        sCtx.restore();

        // Garis ambang batas (putus-putus)
        const yThr = getY(history[history.length - 1].threshold);
        sCtx.strokeStyle = '#D97706'; sCtx.lineWidth = 1.5; sCtx.setLineDash([5, 4]);
        sCtx.beginPath(); sCtx.moveTo(padL, yThr); sCtx.lineTo(padL + plotW, yThr); sCtx.stroke();
        sCtx.setLineDash([]);

        // Kurva utama, halus dengan sudut membulat
        sCtx.lineJoin = 'round'; sCtx.lineCap = 'round';
        sCtx.strokeStyle = '#0369A1'; sCtx.lineWidth = 2.5;
        drawSmoothLine(sCtx, points);
        sCtx.stroke();

        // Titik data: bulat halus, merah + highlight saat gerakan terdeteksi
        points.forEach((p, i) => {
            const isDetected = history[i].detected;
            sCtx.beginPath();
            sCtx.arc(p.x, p.y, isDetected ? 4 : 2, 0, Math.PI * 2);
            sCtx.fillStyle = isDetected ? '#DC2626' : '#0369A1';
            if (isDetected) {
                sCtx.shadowColor = 'rgba(220,38,38,0.35)';
                sCtx.shadowBlur = 6;
            }
            sCtx.fill();
            sCtx.shadowBlur = 0;
        });

        // Legenda
        const legend = [
            { color: '#0369A1', label: 'CSI (ΔA)', dash: false },
            { color: '#D97706', label: 'Ambang batas', dash: true },
            { color: '#DC2626', label: 'Gerakan terdeteksi', dot: true },
        ];
        let lx = padL;
        const ly = 8;
        sCtx.font = '11px Inter, sans-serif'; sCtx.textAlign = 'left'; sCtx.textBaseline = 'middle';
        legend.forEach(item => {
            if (item.dot) {
                sCtx.beginPath(); sCtx.arc(lx + 5, ly, 4, 0, Math.PI * 2);
                sCtx.fillStyle = item.color; sCtx.fill();
            } else {
                sCtx.strokeStyle = item.color; sCtx.lineWidth = 2;
                if (item.dash) sCtx.setLineDash([4, 3]); else sCtx.setLineDash([]);
                sCtx.beginPath(); sCtx.moveTo(lx, ly); sCtx.lineTo(lx + 16, ly); sCtx.stroke();
                sCtx.setLineDash([]);
            }
            sCtx.fillStyle = '#52525B';
            sCtx.fillText(item.label, lx + 20, ly + 1);
            lx += 20 + sCtx.measureText(item.label).width + 18;
        });
    }

    function drawWaterfall() {
        const { w, h } = setupCanvas(wfCanvas, wfCtx);
        wfCtx.clearRect(0, 0, w, h);
        if (wfBuffer.length === 0) return;
        const rowH = h / 65, cols = wfBuffer[0].length, colW = w / cols;
        wfBuffer.forEach((row, r) => {
            row.forEach((v, c) => {
                wfCtx.fillStyle = v < 0.3 ? '#E4E4E7' : (v < 0.6 ? '#38BDF8' : (v < 0.85 ? '#F59E0B' : '#B91C1C'));
                wfCtx.fillRect(c * colW, r * rowH, colW + 0.5, rowH + 0.5);
            });
        });
    }

    async function pollStream() {
        const res = await fetch('/api/wifi-sensing/stream');
        const json = await res.json();
        if (!json.online || !json.latest) {
            setLive('Offline', 'badge-mute');
            drawOscilloscope([]);
            return;
        }
        const { wave, threshold, detected, pps, time } = json.latest;
        document.getElementById('val-wave').textContent = wave.toFixed(2);
        document.getElementById('val-threshold').textContent = threshold.toFixed(2);
        document.getElementById('val-pps').textContent = `${pps} pkt/s`;
        setLive(detected ? 'Gerakan terdeteksi' : 'Online, stabil', detected ? 'badge-crit' : 'badge-ok');
        renderAnomaly(json.latest.anomaly_score, json.anomalies || []);

        if (wave > peakValue) {
            peakValue = wave;
            document.getElementById('val-peak').textContent = peakValue.toFixed(2);
            document.getElementById('sub-peak').textContent = `Pukul ${time}`;
        }
        drawOscilloscope(json.history);
        if (time !== lastTimestamp) {
            const ratio = threshold > 0 ? wave / threshold : 0;
            wfBuffer.unshift(Array.from({ length: 24 }, (_, b) => Math.min(1, ratio * 0.8 + Math.sin(b + Date.now() * 0.01) * 0.06)));
            if (wfBuffer.length > 65) wfBuffer.pop();
            drawWaterfall();
            lastTimestamp = time;
        }
    }

    setInterval(pollStream, 400);
</script>
@endpush
