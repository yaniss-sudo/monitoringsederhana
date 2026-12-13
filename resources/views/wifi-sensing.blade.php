<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CSI RF Telemetry Analyzer — AXEN</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #09090b;
            color: #e4e4e7;
        }
        .mono {
            font-family: 'JetBrains Mono', monospace;
        }
        /* Custom subtle scrollbar */
        ::-webkit-scrollbar { width: 5px; height: 5px; }
        ::-webkit-scrollbar-track { background: #09090b; }
        ::-webkit-scrollbar-thumb { background: #27272a; }
    </style>
    <link rel="stylesheet" href="{{ asset('css/oversee-fx.css') }}">
    <script src="{{ asset('js/oversee-fx.js') }}" defer></script>
</head>
<body class="min-h-screen p-3 md:p-5 select-none">
    <div class="max-w-7xl mx-auto space-y-3">

        <!-- Top Instrument Bar -->
        <header class="bg-[#111113] border border-zinc-800 px-4 py-3 flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div id="conn-dot" class="w-2.5 h-2.5 bg-zinc-600"></div>
                <div>
                    <div class="flex items-center gap-2.5">
                        <h1 class="text-sm font-semibold tracking-wider uppercase text-zinc-100">CSI-RF SIGNAL ANALYZER</h1>
                        <span class="mono text-[11px] px-1.5 py-0.5 bg-zinc-900 border border-zinc-700 text-zinc-400">AXEN NODE</span>
                        <span class="mono text-[11px] px-1.5 py-0.5 bg-zinc-900 border border-zinc-700 text-zinc-400">2.4GHz OFDM</span>
                    </div>
                    <p class="mono text-[11px] text-[#9ca3af] mt-0.5">LINK: AP [5G] ↔ STA [10.239.38.118] | CHANNEL STATE AMPLITUDE VARIANCE</p>
                </div>
            </div>

            <div class="flex items-center gap-2.5">
                <button onclick="resetPeak()" class="mono text-xs px-3 py-1.5 bg-zinc-900 hover:bg-zinc-800 border border-zinc-700 text-zinc-300 transition">
                    RESET PEAK
                </button>
                <div id="status-badge" class="mono text-xs font-semibold px-3.5 py-1.5 bg-zinc-900 border border-zinc-700 text-zinc-400 tracking-wide">
                    OFFLINE / NO CARRIER
                </div>
            </div>
        </header>

        <!-- Telemetry Readout Strip -->
        <section class="grid grid-cols-2 lg:grid-cols-5 gap-3">
            <div class="bg-[#111113] border border-zinc-800 p-3.5">
                <div class="flex justify-between items-center">
                    <span class="mono text-[11px] text-[#9ca3af] uppercase">AMPLITUDE DELTA (ΔA)</span>
                    <span class="mono text-[10px] text-sky-400">INSTANT</span>
                </div>
                <div id="val-wave" class="mono text-2xl font-bold text-zinc-100 mt-1">0.00</div>
                <div id="sub-wave" class="mono text-[11px] text-[#9ca3af] mt-1">SNR Margin: -- dB</div>
            </div>

            <div class="bg-[#111113] border border-zinc-800 p-3.5">
                <div class="flex justify-between items-center">
                    <span class="mono text-[11px] text-[#9ca3af] uppercase">THRESHOLD (τ)</span>
                    <span class="mono text-[10px] text-amber-400">CALIBRATED</span>
                </div>
                <div id="val-threshold" class="mono text-2xl font-bold text-amber-400 mt-1">0.00</div>
                <div class="mono text-[11px] text-[#9ca3af] mt-1">Static Noise Floor Ref</div>
            </div>

            <div class="bg-[#111113] border border-zinc-800 p-3.5">
                <div class="flex justify-between items-center">
                    <span class="mono text-[11px] text-[#9ca3af] uppercase">PEAK HOLD (MAX)</span>
                    <span class="mono text-[10px] text-rose-400">SESSION</span>
                </div>
                <div id="val-peak" class="mono text-2xl font-bold text-zinc-100 mt-1">0.00</div>
                <div id="sub-peak" class="mono text-[11px] text-[#9ca3af] mt-1">At --:--:--</div>
            </div>

            <div class="bg-[#111113] border border-zinc-800 p-3.5">
                <div class="flex justify-between items-center">
                    <span class="mono text-[11px] text-[#9ca3af] uppercase">PACKET RATE</span>
                    <span class="mono text-[10px] text-emerald-400">ICMP/CSI</span>
                </div>
                <div id="val-pps" class="mono text-2xl font-bold text-emerald-400 mt-1">0 <span class="text-sm font-normal text-[#9ca3af]">pkt/s</span></div>
                <div id="sub-interval" class="mono text-[11px] text-[#9ca3af] mt-1">Period: -- ms</div>
            </div>

            <div class="bg-[#111113] border border-zinc-800 p-3.5 col-span-2 lg:col-span-1">
                <div class="flex justify-between items-center">
                    <span class="mono text-[11px] text-[#9ca3af] uppercase">TRIGGER COUNT</span>
                    <span class="mono text-[10px] text-zinc-400">EVENTS</span>
                </div>
                <div id="val-triggers" class="mono text-2xl font-bold text-zinc-100 mt-1">0</div>
                <div id="sub-last-trigger" class="mono text-[11px] text-[#9ca3af] mt-1">Last: None</div>
            </div>
        </section>

        <!-- Main Analyzer View: Time-Domain Oscilloscope + Waterfall Spectrogram -->
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-3">
            <!-- Left 8 Cols: Oscilloscope Trace -->
            <div class="lg:col-span-8 bg-[#111113] border border-zinc-800 p-3.5 flex flex-col">
                <div class="flex items-center justify-between border-b border-zinc-800/80 pb-2 mb-3">
                    <div class="flex items-center gap-4">
                        <span class="mono text-xs font-semibold text-zinc-300">CH1: CSI VARIANCE TIME-SERIES</span>
                        <div class="hidden sm:flex items-center gap-3 mono text-[11px]">
                            <span class="flex items-center gap-1.5 text-sky-400"><span class="w-3 h-0.5 bg-sky-400 inline-block"></span> ΔA Trace</span>
                            <span class="flex items-center gap-1.5 text-amber-400"><span class="w-3 h-0.5 bg-amber-400 inline-block"></span> Threshold</span>
                            <span class="flex items-center gap-1.5 text-rose-500"><span class="w-3 h-0.5 bg-rose-500 inline-block"></span> Peak Hold</span>
                        </div>
                    </div>
                    <span id="scope-scale" class="mono text-[11px] text-[#9ca3af]">Y-MAX: 10.0</span>
                </div>
                <div class="relative w-full h-[290px]">
                    <canvas id="scopeCanvas" class="w-full h-full block bg-[#09090b] border border-zinc-800/90"></canvas>
                </div>
            </div>

            <!-- Right 4 Cols: RF Waterfall Matrix -->
            <div class="lg:col-span-4 bg-[#111113] border border-zinc-800 p-3.5 flex flex-col">
                <div class="flex items-center justify-between border-b border-zinc-800/80 pb-2 mb-3">
                    <span class="mono text-xs font-semibold text-zinc-300">ENERGY WATERFALL</span>
                    <span class="mono text-[11px] text-[#9ca3af]">T-MINUS SCROLL</span>
                </div>
                <div class="relative w-full h-[290px]">
                    <canvas id="waterfallCanvas" class="w-full h-full block bg-[#09090b] border border-zinc-800/90"></canvas>
                </div>
            </div>
        </section>

        <!-- Bottom Section: Event Telemetry Log -->
        <section class="bg-[#111113] border border-zinc-800 p-3.5">
            <div class="flex items-center justify-between border-b border-zinc-800/80 pb-2 mb-2">
                <span class="mono text-xs font-semibold text-zinc-300">DETECTION EVENT LOG</span>
                <button onclick="clearLogs()" class="mono text-[11px] text-[#9ca3af] hover:text-zinc-300">CLEAR LOG</button>
            </div>
            <div id="event-log" class="mono text-xs h-32 overflow-y-auto space-y-1 text-zinc-400">
                <div class="text-[#9ca3af]">[SYSTEM] Menunggu aliran paket telemetri dari perangkat...</div>
            </div>
        </section>

    </div>

    <script>
        let peakValue = 0;
        let peakTime = '--:--:--';
        let triggerCount = 0;
        let wasDetected = false;
        let lastTimestamp = '';

        function resetPeak() {
            peakValue = 0;
            peakTime = '--:--:--';
            document.getElementById('val-peak').textContent = '0.00';
            document.getElementById('sub-peak').textContent = 'At --:--:--';
        }

        function clearLogs() {
            document.getElementById('event-log').innerHTML = '<div class="text-[#9ca3af]">[SYSTEM] Log dibersihkan.</div>';
            triggerCount = 0;
            document.getElementById('val-triggers').textContent = '0';
        }

        function appendLog(time, wave, threshold, isTrigger) {
            const logBox = document.getElementById('event-log');
            const row = document.createElement('div');
            const deltaPct = threshold > 0 ? (((wave - threshold) / threshold) * 100).toFixed(1) : '0.0';

            if (isTrigger) {
                row.className = 'text-rose-400';
                row.textContent = `[${time}] TRIGGER_HIGH  | ΔA=${wave.toFixed(2)} | THR=${threshold.toFixed(2)} | OVER=+${deltaPct}%`;
            } else {
                row.className = 'text-emerald-400/80';
                row.textContent = `[${time}] STATE_CLEAR   | ΔA=${wave.toFixed(2)} | THR=${threshold.toFixed(2)} | NOMINAL`;
            }

            logBox.prepend(row);
            if (logBox.children.length > 50) {
                logBox.removeChild(logBox.lastChild);
            }
        }

        // --- 1. OSCILLOSCOPE CANVAS ---
        const scopeCanvas = document.getElementById('scopeCanvas');
        const sCtx = scopeCanvas.getContext('2d');

        function setupHiDPICanvas(canvas, ctx) {
            const rect = canvas.getBoundingClientRect();
            const dpr = window.devicePixelRatio || 1;
            canvas.width = rect.width * dpr;
            canvas.height = rect.height * dpr;
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            return { w: rect.width, h: rect.height };
        }

        function drawOscilloscope(history) {
            const { w, h } = setupHiDPICanvas(scopeCanvas, sCtx);
            const padL = 42, padR = 14, padT = 14, padB = 24;
            const plotW = w - padL - padR;
            const plotH = h - padT - padB;

            sCtx.clearRect(0, 0, w, h);

            // Hitung skala Y dinamis agar presisi
            let maxData = 10;
            if (history && history.length > 0) {
                const maxWave = Math.max(...history.map(d => d.wave));
                const maxThr = Math.max(...history.map(d => d.threshold));
                maxData = Math.max(10, Math.ceil(Math.max(maxWave, maxThr, peakValue) * 1.25));
            }
            document.getElementById('scope-scale').textContent = `Y-MAX: ${maxData.toFixed(1)}`;

            // Grid Utama & Sub-grid
            const rows = 5;
            const cols = 8;
            sCtx.lineWidth = 1;

            for (let r = 0; r <= rows; r++) {
                const y = padT + (plotH / rows) * r;
                sCtx.strokeStyle = r === rows ? '#3f3f46' : '#18181b';
                sCtx.beginPath();
                sCtx.moveTo(padL, y);
                sCtx.lineTo(padL + plotW, y);
                sCtx.stroke();

                // Label sumbu Y
                const val = maxData - (maxData / rows) * r;
                sCtx.fillStyle = '#71717a';
                sCtx.font = '10px "JetBrains Mono", monospace';
                sCtx.textAlign = 'right';
                sCtx.fillText(val.toFixed(1), padL - 6, y + 3);
            }

            for (let c = 0; c <= cols; c++) {
                const x = padL + (plotW / cols) * c;
                sCtx.strokeStyle = c === 0 ? '#3f3f46' : '#18181b';
                sCtx.beginPath();
                sCtx.moveTo(x, padT);
                sCtx.lineTo(x, padT + plotH);
                sCtx.stroke();
            }

            if (!history || history.length < 2) {
                sCtx.fillStyle = '#52525b';
                sCtx.font = '12px "JetBrains Mono", monospace';
                sCtx.textAlign = 'center';
                sCtx.fillText('NO SIGNAL INPUT', padL + plotW / 2, padT + plotH / 2);
                return;
            }

            const getY = (v) => padT + plotH - (Math.min(v, maxData) / maxData) * plotH;
            const stepX = plotW / (history.length - 1);

            // Garis Peak Hold (Merah Tipis)
            if (peakValue > 0) {
                const yPeak = getY(peakValue);
                sCtx.strokeStyle = 'rgba(244, 63, 94, 0.45)';
                sCtx.setLineDash([2, 3]);
                sCtx.beginPath();
                sCtx.moveTo(padL, yPeak);
                sCtx.lineTo(padL + plotW, yPeak);
                sCtx.stroke();
                sCtx.setLineDash([]);
            }

            // Garis Threshold (Amber Dashed)
            const currentThr = history[history.length - 1].threshold;
            const yThr = getY(currentThr);
            sCtx.strokeStyle = '#f59e0b';
            sCtx.lineWidth = 1.2;
            sCtx.setLineDash([5, 4]);
            sCtx.beginPath();
            sCtx.moveTo(padL, yThr);
            sCtx.lineTo(padL + plotW, yThr);
            sCtx.stroke();
            sCtx.setLineDash([]);

            // Area di bawah kurva sinyal
            const areaGrad = sCtx.createLinearGradient(0, padT, 0, padT + plotH);
            areaGrad.addColorStop(0, 'rgba(56, 189, 248, 0.18)');
            areaGrad.addColorStop(1, 'rgba(56, 189, 248, 0.0)');

            sCtx.fillStyle = areaGrad;
            sCtx.beginPath();
            sCtx.moveTo(padL, padT + plotH);
            history.forEach((pt, idx) => {
                sCtx.lineTo(padL + idx * stepX, getY(pt.wave));
            });
            sCtx.lineTo(padL + plotW, padT + plotH);
            sCtx.closePath();
            sCtx.fill();

            // Kurva Utama Sinyal CSI
            sCtx.strokeStyle = '#38bdf8';
            sCtx.lineWidth = 1.8;
            sCtx.beginPath();
            history.forEach((pt, idx) => {
                const x = padL + idx * stepX;
                const y = getY(pt.wave);
                if (idx === 0) sCtx.moveTo(x, y);
                else sCtx.lineTo(x, y);
            });
            sCtx.stroke();

            // Titik highlight jika melewati threshold
            history.forEach((pt, idx) => {
                if (pt.detected) {
                    const x = padL + idx * stepX;
                    const y = getY(pt.wave);
                    sCtx.fillStyle = '#f43f5e';
                    sCtx.fillRect(x - 2, y - 2, 4, 4);
                }
            });

            // Label Waktu Sumbu X
            sCtx.fillStyle = '#71717a';
            sCtx.font = '10px "JetBrains Mono", monospace';
            sCtx.textAlign = 'center';
            const labelIndices = [0, Math.floor(history.length / 2), history.length - 1];
            labelIndices.forEach(idx => {
                if (history[idx]) {
                    const x = padL + idx * stepX;
                    sCtx.fillText(history[idx].time, x, h - 7);
                }
            });
        }

        // --- 2. WATERFALL SPECTROGRAM CANVAS ---
        const wfCanvas = document.getElementById('waterfallCanvas');
        const wfCtx = wfCanvas.getContext('2d');
        let wfBuffer = []; // Menyimpan baris intensitas terbaru di atas

        function getScientificColor(norm) {
            // Skala warna RF: Gelap -> Biru Tua -> Cyan -> Kuning -> Merah Terang
            const v = Math.max(0, Math.min(1, norm));
            if (v < 0.25) {
                const t = v / 0.25;
                return `rgb(${Math.round(9 + t * 6)}, ${Math.round(12 + t * 45)}, ${Math.round(20 + t * 90)})`;
            } else if (v < 0.55) {
                const t = (v - 0.25) / 0.30;
                return `rgb(${Math.round(15 + t * 10)}, ${Math.round(57 + t * 140)}, ${Math.round(110 + t * 100)})`;
            } else if (v < 0.85) {
                const t = (v - 0.55) / 0.30;
                return `rgb(${Math.round(25 + t * 220)}, ${Math.round(197 - t * 30)}, ${Math.round(210 - t * 180)})`;
            } else {
                const t = (v - 0.85) / 0.15;
                return `rgb(245, ${Math.round(167 - t * 120)}, ${Math.round(30 - t * 10)})`;
            }
        }

        function pushWaterfallRow(wave, threshold) {
            const ratio = threshold > 0 ? wave / threshold : 0;
            const bins = 32;
            const row = [];
            // Simulasi distribusi energi lintas subcarrier berdasarkan varians CSI terukur
            for (let b = 0; b < bins; b++) {
                const centerWeight = 1 - Math.abs((b - bins / 2) / (bins / 2)) * 0.35;
                const jitter = (Math.sin(b * 0.7 + Date.now() * 0.01) * 0.08);
                row.push(Math.min(1.2, Math.max(0, ratio * 0.75 * centerWeight + jitter)));
            }
            wfBuffer.unshift(row);
            if (wfBuffer.length > 70) wfBuffer.pop();
        }

        function drawWaterfall() {
            const { w, h } = setupHiDPICanvas(wfCanvas, wfCtx);
            wfCtx.clearRect(0, 0, w, h);

            if (wfBuffer.length === 0) {
                wfCtx.fillStyle = '#52525b';
                wfCtx.font = '11px "JetBrains Mono", monospace';
                wfCtx.textAlign = 'center';
                wfCtx.fillText('AWAITING STREAM', w / 2, h / 2);
                return;
            }

            const rowH = h / 70;
            const cols = wfBuffer[0].length;
            const colW = w / cols;

            for (let r = 0; r < wfBuffer.length; r++) {
                const row = wfBuffer[r];
                for (let c = 0; c < cols; c++) {
                    wfCtx.fillStyle = getScientificColor(row[c]);
                    wfCtx.fillRect(c * colW, r * rowH, colW + 0.5, rowH + 0.5);
                }
            }

            // Garis skala frekuensi tipis di atas
            wfCtx.fillStyle = 'rgba(9, 9, 11, 0.75)';
            wfCtx.fillRect(0, 0, w, 18);
            wfCtx.fillStyle = '#a1a1aa';
            wfCtx.font = '9px "JetBrains Mono", monospace';
            wfCtx.textAlign = 'left';
            wfCtx.fillText('-20MHz', 6, 12);
            wfCtx.textAlign = 'center';
            wfCtx.fillText('CH CENTER', w / 2, 12);
            wfCtx.textAlign = 'right';
            wfCtx.fillText('+20MHz', w - 6, 12);
        }

        // --- 3. POLLING DATA DARI LARAVEL ---
        async function fetchCSI() {
            try {
                const res = await fetch('/api/wifi-sensing/stream');
                const json = await res.json();

                const badge = document.getElementById('status-badge');
                const dot = document.getElementById('conn-dot');

                if (!json.online || !json.latest) {
                    dot.className = 'w-2.5 h-2.5 bg-zinc-600';
                    badge.textContent = 'OFFLINE / NO CARRIER';
                    badge.className = 'mono text-xs font-semibold px-3.5 py-1.5 bg-zinc-900 border border-zinc-700 text-zinc-400';

                    document.getElementById('val-wave').textContent = '0.00';
                    document.getElementById('val-threshold').textContent = '0.00';
                    document.getElementById('val-pps').innerHTML = '0 <span class="text-sm font-normal text-[#9ca3af]">pkt/s</span>';
                    document.getElementById('sub-wave').textContent = 'SNR Margin: -- dB';
                    document.getElementById('sub-interval').textContent = 'Period: -- ms';

                    drawOscilloscope([]);
                    wfBuffer = [];
                    drawWaterfall();
                    return;
                }

                const { wave, threshold, detected, pps, time } = json.latest;

                // Update indikator koneksi
                dot.className = detected ? 'w-2.5 h-2.5 bg-rose-500' : 'w-2.5 h-2.5 bg-emerald-400';

                if (detected) {
                    badge.textContent = 'ALERT: DISTURBANCE DETECTED';
                    badge.className = 'mono text-xs font-bold px-3.5 py-1.5 bg-rose-950/80 border border-rose-600 text-rose-400';
                } else {
                    badge.textContent = 'NOMINAL / FIELD STABLE';
                    badge.className = 'mono text-xs font-semibold px-3.5 py-1.5 bg-emerald-950/60 border border-emerald-700/70 text-emerald-400';
                }

                // Update angka metrik
                document.getElementById('val-wave').textContent = wave.toFixed(2);
                document.getElementById('val-wave').className = detected
                    ? 'mono text-2xl font-bold text-rose-400 mt-1'
                    : 'mono text-2xl font-bold text-sky-400 mt-1';

                document.getElementById('val-threshold').textContent = threshold.toFixed(2);
                document.getElementById('val-pps').innerHTML = `${pps} <span class="text-sm font-normal text-[#9ca3af]">pkt/s</span>`;

                const marginDb = (wave > 0 && threshold > 0) ? (10 * Math.log10(wave / threshold)).toFixed(1) : '0.0';
                document.getElementById('sub-wave').textContent = `Rel. Ratio: ${marginDb} dB`;
                document.getElementById('sub-interval').textContent = pps > 0 ? `Period: ${(1000 / pps).toFixed(1)} ms` : 'Period: -- ms';

                // Update Peak Hold
                if (wave > peakValue) {
                    peakValue = wave;
                    peakTime = time;
                    document.getElementById('val-peak').textContent = peakValue.toFixed(2);
                    document.getElementById('sub-peak').textContent = `At ${peakTime}`;
                }

                // Catat event transisi status ke log
                if (detected !== wasDetected) {
                    appendLog(time, wave, threshold, detected);
                    if (detected) {
                        triggerCount++;
                        document.getElementById('val-triggers').textContent = triggerCount;
                        document.getElementById('sub-last-trigger').textContent = `Last: ${time}`;
                    }
                    wasDetected = detected;
                }

                // Render Oscilloscope & Waterfall
                drawOscilloscope(json.history);
                if (time !== lastTimestamp || wfBuffer.length === 0) {
                    pushWaterfallRow(wave, threshold);
                    drawWaterfall();
                    lastTimestamp = time;
                }

            } catch (e) {
                console.error(e);
            }
        }

        window.addEventListener('resize', () => {
            drawOscilloscope([]);
            drawWaterfall();
        });

        drawOscilloscope([]);
        drawWaterfall();
        setInterval(fetchCSI, 400);
    </script>
</body>
</html>
