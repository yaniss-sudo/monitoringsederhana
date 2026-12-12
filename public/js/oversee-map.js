(function () {
    const root = document.getElementById('map-root');
    if (!root) return;

    const ADMIN = root.dataset.admin === '1';
    const POS_BASE_URL = root.dataset.posBaseUrl || '/nodes';
    const STATUS_URL = root.dataset.statusUrl || '/api/map/status';
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';

    const plan = document.getElementById('plan');
    const banner = document.getElementById('corr-banner');
    const pins = {};
    let dragging = false;

    function color(n, corr) {
        if (!n.active) return '#71717A';
        if (!n.online || n.servers_down > 0 || n.open > 0 || corr) return '#B91C1C';
        return '#15803D';
    }

    function ensurePin(n) {
        if (pins[n.id]) return pins[n.id];
        const el = document.createElement('div');
        el.className = 'pin' + (ADMIN ? ' admin' : '');
        const dot = document.createElement('div');
        dot.className = 'pin-dot';
        const label = document.createElement('div');
        label.className = 'pin-label';
        label.textContent = n.name;
        const sub = document.createElement('div');
        sub.className = 'pin-sub';
        el.append(dot, label, sub);
        plan.appendChild(el);
        if (ADMIN) attachDrag(el, n.id);
        return pins[n.id] = { el, dot, sub };
    }

    function attachDrag(el, id) {
        el.addEventListener('pointerdown', e => {
            dragging = true;
            el.classList.add('drag');
            el.setPointerCapture(e.pointerId);
            e.preventDefault();
        });

        el.addEventListener('pointermove', e => {
            if (!dragging || !el.classList.contains('drag')) return;
            const r = plan.getBoundingClientRect();
            const x = Math.min(100, Math.max(0, (e.clientX - r.left) / r.width * 100));
            const y = Math.min(100, Math.max(0, (e.clientY - r.top) / r.height * 100));
            el.style.left = x + '%';
            el.style.top = y + '%';
            el.dataset.x = x;
            el.dataset.y = y;

            // Sinkronkan posisi beacon 3D secara langsung saat digeser
            window.dispatchEvent(new CustomEvent('oversee:map-pin-dragged', {
                detail: { id, x, y }
            }));
        });

        el.addEventListener('pointerup', async () => {
            dragging = false;
            el.classList.remove('drag');
            if (el.dataset.x === undefined) return;
            try {
                await fetch(POS_BASE_URL + '/' + id + '/position', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': CSRF
                    },
                    body: JSON.stringify({
                        x: Number(el.dataset.x),
                        y: Number(el.dataset.y)
                    }),
                });
            } catch (e) {
                // Abaikan error jaringan sementara
            }
        });
    }

    async function tick() {
        if (dragging) return;
        try {
            const r = await fetch(STATUS_URL, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin'
            });
            if (!r.ok) return;
            const d = await r.json();
            const corr = new Set(d.correlated_nodes || []);

            d.nodes.forEach(n => {
                const p = ensurePin(n);
                p.el.style.left = (n.x ?? 4) + '%';
                p.el.style.top = (n.y ?? 6) + '%';
                p.dot.style.background = color(n, corr.has(n.id));
                p.dot.classList.toggle('pulse', n.active && corr.has(n.id));
                p.sub.textContent = n.servers_total
                    ? 'Server ' + n.servers_up + '/' + n.servers_total + ' UP'
                    : (n.online ? 'Online' : 'Offline');
            });

            if (d.correlated_open > 0) {
                banner.hidden = false;
                banner.textContent = d.correlated_open + ' insiden terkorelasi terbuka — kejadian serupa di beberapa node sekaligus. Lihat menu Incidents.';
            } else {
                banner.hidden = true;
            }

            // Kirim pembaruan status denah ke modul 3D
            window.dispatchEvent(new CustomEvent('oversee:map-updated', { detail: d }));
        } catch (e) {
            // Coba lagi pada putaran berikutnya
        }
    }

    // Pengalih tampilan: Split (2D + 3D), 3D Saja, atau 2D Saja
    const grid = document.getElementById('map-views-grid');
    const col3d = document.getElementById('map-col-3d');
    const col2d = document.getElementById('map-col-2d');
    const modeBtns = document.querySelectorAll('[data-map-view]');

    modeBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const mode = btn.dataset.mapView;
            modeBtns.forEach(b => b.classList.toggle('is-active', b === btn));

            if (mode === '3d') {
                col3d?.classList.remove('hidden');
                col2d?.classList.add('hidden');
                grid?.classList.remove('xl:grid-cols-2');
            } else if (mode === '2d') {
                col2d?.classList.remove('hidden');
                col3d?.classList.add('hidden');
                grid?.classList.remove('xl:grid-cols-2');
            } else {
                col3d?.classList.remove('hidden');
                col2d?.classList.remove('hidden');
                grid?.classList.add('xl:grid-cols-2');
            }
            window.dispatchEvent(new Event('resize'));
        });
    });

    tick();
    setInterval(tick, 2000);
})();
