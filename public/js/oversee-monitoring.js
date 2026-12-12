(function () {
    const root = document.getElementById('monitoring-root');
    const DOS_LIMIT = Number(root?.dataset.dosLimit || 15);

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
    if (!canvas) return;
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
        b.addEventListener('click', () => {
            currentMetric = key;
            paintTabs();
            drawChart(lastHistory);
        });
        tabs.appendChild(b);
    });

    function paintTabs() {
        tabs.querySelectorAll('button').forEach(b => {
            const on = b.dataset.metric === currentMetric;
            b.className = 'ax-btn !py-1 !px-2.5 ' + (on ? 'ax-btn-primary' : 'ax-btn-ghost');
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

    function smoothLine(cx, points) {
        if (points.length < 2) return;
        cx.beginPath();
        cx.moveTo(points[0].x, points[0].y);
        for (let i = 1; i < points.length; i++) {
            cx.lineTo(points[i].x, points[i].y);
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
            ctx.strokeStyle = r === 5 ? 'rgba(130,170,225,.30)' : 'rgba(130,170,225,.11)';
            ctx.lineWidth = 1;
            ctx.beginPath();
            ctx.moveTo(padL, y);
            ctx.lineTo(padL + plotW, y);
            ctx.stroke();
            ctx.fillStyle = '#829bbc';
            ctx.textAlign = 'right';
            ctx.fillText((maxData - (maxData / 5) * r).toFixed(maxData < 10 ? 1 : 0), padL - 8, y + 3);
        }

        if (history.length < 2) {
            ctx.fillStyle = '#a8bfdc';
            ctx.textAlign = 'center';
            ctx.font = '600 11px Inter, sans-serif';
            ctx.fillText('Menunggu data dari node', padL + plotW / 2, padT + plotH / 2 - 4);
            ctx.font = '10px "JetBrains Mono", monospace';
            ctx.fillStyle = '#6f89ad';
            ctx.fillText('Grafik akan muncul saat telemetri diterima', padL + plotW / 2, padT + plotH / 2 + 17);
            return;
        }

        const getY = v => padT + plotH - (Math.min(v, maxData) / maxData) * plotH;
        const stepX = plotW / (history.length - 1);
        const pts = values.map((v, i) => ({ x: padL + i * stepX, y: getY(v) }));

        const every = Math.max(1, Math.ceil(history.length / 6));
        ctx.fillStyle = '#829bbc';
        ctx.textAlign = 'center';
        history.forEach((d, i) => {
            if (i % every === 0 || i === history.length - 1) {
                ctx.fillText(d.time || '', pts[i].x, padT + plotH + 16);
            }
        });

        const grad = ctx.createLinearGradient(0, padT, 0, padT + plotH);
        grad.addColorStop(0, 'rgba(28,133,255,0.34)');
        grad.addColorStop(1, 'rgba(28,133,255,0.015)');
        ctx.save();
        smoothLine(ctx, pts);
        ctx.lineTo(pts[pts.length - 1].x, padT + plotH);
        ctx.lineTo(pts[0].x, padT + plotH);
        ctx.closePath();
        ctx.fillStyle = grad;
        ctx.fill();
        ctx.restore();

        if (m.ref) {
            const yRef = getY(m.ref);
            ctx.strokeStyle = '#D97706';
            ctx.lineWidth = 1.5;
            ctx.setLineDash([5, 4]);
            ctx.beginPath();
            ctx.moveTo(padL, yRef);
            ctx.lineTo(padL + plotW, yRef);
            ctx.stroke();
            ctx.setLineDash([]);
        }

        ctx.lineJoin = 'round';
        ctx.lineCap = 'round';
        ctx.strokeStyle = '#2697ff';
        ctx.lineWidth = 2.4;
        smoothLine(ctx, pts);
        ctx.stroke();

        pts.forEach((p, i) => {
            const over = m.ref && values[i] >= m.ref;
            ctx.beginPath();
            ctx.arc(p.x, p.y, over ? 4 : 2, 0, Math.PI * 2);
            ctx.fillStyle = over ? '#ff718e' : '#67bdff';
            ctx.fill();
        });

        let lx = padL;
        const ly = 8;
        ctx.font = '11px Inter, sans-serif';
        ctx.textAlign = 'left';
        ctx.textBaseline = 'middle';
        const legend = [{ color: '#2697ff', label: m.label, dash: false }];
        if (m.ref) legend.push({ color: '#D97706', label: m.refLabel, dash: true });
        legend.forEach(it => {
            ctx.strokeStyle = it.color;
            ctx.lineWidth = 2;
            ctx.setLineDash(it.dash ? [4, 3] : []);
            ctx.beginPath();
            ctx.moveTo(lx, ly);
            ctx.lineTo(lx + 16, ly);
            ctx.stroke();
            ctx.setLineDash([]);
            ctx.fillStyle = '#a9bfdc';
            ctx.fillText(it.label, lx + 20, ly + 1);
            lx += 20 + ctx.measureText(it.label).width + 18;
        });
        ctx.textBaseline = 'alphabetic';
    }

    /* ---------- Panel angka & anomali ---------- */
    function setLive(text, cls) {
        const box = document.getElementById('live-state');
        const el = document.createElement('span');
        el.className = 'ax-badge ' + cls;
        el.textContent = text;
        box.replaceChildren(el);
    }

    function renderAnomaly(score, items) {
        score = num(score);
        const v = document.getElementById('val-anomaly');
        v.textContent = score.toFixed(1);
        v.className = 'mono text-2xl font-bold mt-1 ' + (score >= 8 ? 'text-red-400' : score >= 4 ? 'text-amber-400' : 'text-white');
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
            b.className = 'ax-badge ' + (it.severity === 'CRITICAL' ? 'ax-badge-crit' : 'ax-badge-warn');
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
        lossEl.className = 'mono text-2xl font-bold mt-1 ' + (loss >= 25 ? 'text-red-400' : loss >= 10 ? 'text-amber-400' : 'text-white');
        document.getElementById('sub-loss').textContent = loss >= 25 ? 'Link terdegradasi / interferensi' : loss >= 10 ? 'Mulai tinggi' : 'Link normal';

        const rogue = num(d.rogue_ap_count) > 0;
        const rEl = document.getElementById('val-rogue');
        rEl.textContent = rogue ? 'TERDETEKSI' : 'BERSIH';
        rEl.className = 'mono text-2xl font-bold mt-1 ' + (rogue ? 'text-red-400' : 'text-emerald-400');
        document.getElementById('sub-rogue').textContent = rogue ? (d.rogue_bssid || 'BSSID tidak diketahui') : 'Tidak ada BSSID palsu';
    }

    async function pollStream() {
        try {
            const res = await fetch('/api/wifi-sensing/stream');
            const json = await res.json();
            if (!json.online || !json.latest) {
                setLive('Offline', 'ax-badge-crit');
                lastHistory = [];
                drawChart([]);
                window.dispatchEvent(new CustomEvent('oversee:telemetry-updated', { detail: { online: false, latest: null } }));
                return;
            }
            lastHistory = json.history || [];
            const L = json.latest;
            setLive(num(L.anomaly_score) >= 4 ? 'Online · anomali' : 'Online · stabil', num(L.anomaly_score) >= 4 ? 'ax-badge-warn' : 'ax-badge-ok');
            renderStats(L);
            renderAnomaly(L.anomaly_score, json.anomalies || []);
            drawChart(lastHistory);
            window.dispatchEvent(new CustomEvent('oversee:telemetry-updated', { detail: { online: true, latest: L } }));
        } catch (e) {
            // Coba lagi pada putaran berikutnya
        }
    }

    /* ---------- Kartu semua node: angka ringkas + grafik mini ---------- */
    const sparkBuf = {};
    function drawSpark(c, series, online) {
        const cx = c.getContext('2d');
        const { w, h } = setupCanvas(c, cx);
        cx.clearRect(0, 0, w, h);
        const pad = 4;
        if (!online || series.length < 2) {
            cx.strokeStyle = 'rgba(103,189,255,.42)';
            cx.lineWidth = 1;
            cx.beginPath();
            cx.moveTo(pad, h - pad);
            cx.lineTo(w - pad, h - pad);
            cx.stroke();
            return;
        }
        const max = Math.max(5, ...series);
        const step = (w - 2 * pad) / (series.length - 1);
        const pts = series.map((v, i) => ({ x: pad + i * step, y: pad + (h - 2 * pad) * (1 - v / max) }));

        const area = cx.createLinearGradient(0, pad, 0, h - pad);
        area.addColorStop(0, 'rgba(35,145,255,.34)');
        area.addColorStop(1, 'rgba(35,145,255,.015)');
        cx.save();
        smoothLine(cx, pts);
        cx.lineTo(pts[pts.length - 1].x, h - pad);
        cx.lineTo(pts[0].x, h - pad);
        cx.closePath();
        cx.fillStyle = area;
        cx.fill();
        cx.restore();

        cx.lineJoin = 'round';
        cx.lineCap = 'round';
        cx.strokeStyle = '#39a5ff';
        cx.lineWidth = 2;
        cx.shadowColor = 'rgba(35,145,255,.28)';
        cx.shadowBlur = 5;
        smoothLine(cx, pts);
        cx.stroke();
        cx.shadowBlur = 0;
    }

    async function pollOverview() {
        try {
            const res = await fetch('/api/nodes/overview');
            const list = await res.json();
            list.forEach(n => {
                const card = document.querySelector('[data-node-card="' + n.id + '"]');
                if (!card) return;
                const set = (f, t) => {
                    const el = card.querySelector('[data-f="' + f + '"]');
                    if (el) el.textContent = t;
                };
                const L = n.latest;
                let txt = 'Offline', cls = 'ax-badge-crit';
                if (!n.active) { txt = 'Nonaktif'; cls = 'ax-badge-mute'; }
                else if (L && num(L.anomaly_score) >= 4) { txt = 'Anomali'; cls = 'ax-badge-warn'; }
                else if (L) { txt = 'Online'; cls = 'ax-badge-ok'; }

                const badge = card.querySelector('[data-f="badge"]');
                badge.className = 'ax-badge ' + cls;
                badge.textContent = txt;

                set('pps', L ? num(L.pps) + ' pkt/s' : '-');
                set('rtt', L ? Math.round(num(L.gateway_rtt)) + ' ms' : '-');
                set('loss', L ? num(L.packet_loss).toFixed(1) + '%' : '-');
                set('anom', L ? num(L.anomaly_score).toFixed(1) : '-');
                set('seen', L ? 'Data masuk ' + L.time : (n.last_seen_text ? 'Terakhir: ' + n.last_seen_text : 'Belum ada data'));

                if (!sparkBuf[n.id]) sparkBuf[n.id] = [];
                if (L) {
                    sparkBuf[n.id].push(num(L.pps));
                    if (sparkBuf[n.id].length > 40) sparkBuf[n.id].shift();
                } else {
                    sparkBuf[n.id] = [];
                }
                drawSpark(card.querySelector('canvas'), sparkBuf[n.id], !!L);
            });
        } catch (e) {
            // Coba lagi pada putaran berikutnya
        }
    }

    /* ---------- Status server target node terpilih ---------- */
    const SRV_CLS = { UP: 'ax-badge-ok', DOWN: 'ax-badge-crit', UNKNOWN: 'ax-badge-mute', STALE: 'ax-badge-warn', DISABLED: 'ax-badge-mute' };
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
                st.className = 'ax-badge ' + (SRV_CLS[s.state] || 'ax-badge-mute');
                st.textContent = SRV_TXT[s.state] || s.state;
                row.querySelector('[data-role="latency"]').textContent = s.latency != null ? Math.round(s.latency) + ' ms' : '-';
            });
            window.dispatchEvent(new CustomEvent('oversee:servers-updated', { detail: list }));
        } catch (e) {
            // Abaikan
        }
    }

    pollStream();
    pollOverview();
    pollServers();
    setInterval(pollStream, 1000);
    setInterval(pollOverview, 1000);
    setInterval(pollServers, 3000);
    window.addEventListener('resize', () => drawChart(lastHistory));
})();
