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

    function bar(cx, x, y, bw, bh, fill) {
        if (bh <= 0) return;
        cx.fillStyle = fill;
        cx.beginPath();
        cx.roundRect(x, y, bw, bh, Math.min(4, bw / 2, bh));
        cx.fill();
    }

    function hatch(cx) {
        const p = document.createElement('canvas');
        p.width = p.height = 8;
        const g = p.getContext('2d');
        g.fillStyle = '#4a4a4e';
        g.fillRect(0, 0, 8, 8);
        g.strokeStyle = '#5c5c61';
        g.lineWidth = 2;
        g.beginPath();
        g.moveTo(-2, 10);
        g.lineTo(10, -2);
        g.stroke();
        return cx.createPattern(p, 'repeat');
    }

    function drawChart(history) {
        const m = METRICS[currentMetric];
        const { w, h } = setupCanvas(canvas, ctx);
        const padL = 46, padR = 14, padT = 14, padB = 48;
        const plotW = w - padL - padR, plotH = h - padT - padB;
        ctx.clearRect(0, 0, w, h);

        const values = history.map(d => num(d[currentMetric]));
        const maxData = Math.max(m.min, Math.ceil(Math.max(0, ...values, m.ref ? m.ref * 1.2 : 0) * 1.2));
        document.getElementById('chart-scale').textContent = 'Skala Y: ' + maxData;
        const getY = v => padT + plotH - (Math.min(v, maxData) / maxData) * plotH;

        ctx.font = '10px Inter, sans-serif';
        ctx.lineWidth = 1;
        ctx.strokeStyle = '#303034';
        ctx.setLineDash([4, 5]);
        for (let r = 0; r <= 5; r++) {
            const v = (maxData / 5) * r, y = getY(v);
            ctx.beginPath();
            ctx.moveTo(padL, y);
            ctx.lineTo(padL + plotW, y);
            ctx.stroke();
            ctx.fillStyle = '#8b8b93';
            ctx.textAlign = 'right';
            ctx.fillText(v.toFixed(maxData < 10 ? 1 : 0), padL - 8, y + 3);
        }
        ctx.setLineDash([]);

        if (history.length < 2) {
            ctx.fillStyle = '#a1a1aa';
            ctx.textAlign = 'center';
            ctx.font = '600 11px Inter, sans-serif';
            ctx.fillText('Menunggu data dari node', padL + plotW / 2, padT + plotH / 2);
            return;
        }

        // Ringkas sampel jadi maksimal N kelompok; nilai = puncak, supaya lonjakan tidak hilang.
        const count = Math.min(history.length, Math.max(4, Math.min(14, Math.floor(plotW / 40))));
        const groups = Array.from({ length: count }, (_, i) => {
            const from = Math.floor(i * history.length / count);
            const to = Math.floor((i + 1) * history.length / count);
            return { v: Math.max(...values.slice(from, to)), time: history[to - 1].time || '' };
        });
        const slot = plotW / count, bw = Math.min(18, slot * 0.34), gray = hatch(ctx);
        const every = Math.max(1, Math.ceil(46 / slot));

        groups.forEach((g, i) => {
            const before = groups.slice(Math.max(0, i - 5), i);
            const avg = before.length ? before.reduce((s, o) => s + o.v, 0) / before.length : g.v;
            const mid = padL + slot * i + slot / 2, base = padT + plotH;
            bar(ctx, mid - bw - 1.5, getY(avg), bw, base - getY(avg), gray);
            bar(ctx, mid + 1.5, getY(g.v), bw, base - getY(g.v), m.ref && g.v >= m.ref ? '#ef4b5f' : '#ee7a3b');
            if ((count - 1 - i) % every === 0) {
                ctx.fillStyle = '#8b8b93';
                ctx.textAlign = 'center';
                ctx.fillText(g.time, mid, base + 16);
            }
        });

        if (m.ref) {
            ctx.strokeStyle = '#d9bd76';
            ctx.setLineDash([5, 4]);
            ctx.beginPath();
            ctx.moveTo(padL, getY(m.ref));
            ctx.lineTo(padL + plotW, getY(m.ref));
            ctx.stroke();
            ctx.setLineDash([]);
        }

        const legend = [['#5c5c61', 'Rata-rata sebelumnya'], ['#ee7a3b', m.label]];
        if (m.ref) legend.push(['#d9bd76', 'Batas ' + m.ref]);
        ctx.font = '11px Inter, sans-serif';
        ctx.textAlign = 'left';
        let lx = Math.max(8, (w - legend.reduce((s, l) => s + ctx.measureText(l[1]).width + 30, 0)) / 2);
        legend.forEach(([color, label]) => {
            bar(ctx, lx, h - 14, 9, 9, color);
            ctx.fillStyle = '#a1a1aa';
            ctx.fillText(label, lx + 14, h - 6);
            lx += ctx.measureText(label).width + 30;
        });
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
        const pad = 6, n = 24, slot = (w - 2 * pad) / n;
        const data = online ? series.slice(-n) : [];
        const max = Math.max(5, ...data);
        for (let i = 0; i < n; i++) {
            const v = data[i - (n - data.length)];
            const bh = v === undefined ? 3 : Math.max(3, (h - 2 * pad) * v / max);
            bar(cx, pad + i * slot + 1, h - pad - bh, Math.max(1, slot - 2), bh, v === undefined ? '#323236' : '#ee7a3b');
        }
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
