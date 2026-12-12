(function () {
    const root = document.getElementById('devices-root');
    if (!root) return;

    const STATUS_URL = root.dataset.statusUrl || '/api/devices/status';
    const ST = {
        allowed: ['ax-badge-ok', 'Diizinkan'],
        blocked: ['ax-badge-crit', 'Diblokir'],
        pending: ['ax-badge-warn', 'Menunggu']
    };

    async function tick() {
        try {
            const r = await fetch(STATUS_URL, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin'
            });
            if (!r.ok) return;

            const list = await r.json();
            if (!Array.isArray(list)) return;

            list.forEach(d => {
                const row = document.querySelector('[data-device-id="' + d.id + '"]');
                if (!row) return;

                const c = row.querySelector('[data-role=conn]');
                if (c) {
                    c.className = 'ax-badge ' + (d.connected ? 'ax-badge-ok' : 'ax-badge-mute');
                    c.textContent = d.connected ? 'Terhubung' : 'Putus';
                }

                const rssiEl = row.querySelector('[data-role=rssi]');
                if (rssiEl) {
                    rssiEl.textContent = d.connected && d.rssi ? d.rssi + ' dBm' : '-';
                }

                const lastEl = row.querySelector('[data-role=last]');
                if (lastEl) {
                    lastEl.textContent = d.last || '-';
                }

                const s = row.querySelector('[data-role=status]');
                if (s && ST[d.status]) {
                    s.className = 'ax-badge ' + ST[d.status][0];
                    s.textContent = ST[d.status][1];
                }
            });

            // Kirim pembaruan status perangkat ke visualisasi 3D
            window.dispatchEvent(new CustomEvent('oversee:devices-updated', { detail: list }));
        } catch (e) {
            // Coba lagi pada putaran berikutnya
        }
    }

    tick();
    setInterval(tick, 3000);
})();
