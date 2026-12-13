(function () {
    const CATEGORY_LABEL = {
        AI_ANOMALY: 'Anomali adaptif (AI)',
        DEAUTH_FLOOD: 'Deauth / disassoc flood',
        EVIL_TWIN_AP: 'Evil twin / rogue AP',
        PROBE_FLOOD: 'Probe flood',
        LINK_DEGRADATION: 'Degradasi link',
        BEACON_FLOOD: 'Beacon flood',
        SERVER_DOWN: 'Server DOWN',
        SERVER_RECOVERED: 'Server pulih',
        NODE_OFFLINE: 'Node offline',
        NODE_ONLINE: 'Node online kembali',
        UNKNOWN_DEVICE: 'Perangkat tak dikenal',
        BLOCKED_ATTEMPT: 'Perangkat diblokir mencoba terhubung',
        AUTH_FLOOD: 'Auth/asosiasi flood ke AP',
        CLIENT_FLOOD: 'Klien membanjiri trafik',
        SPEED_TEST: 'Speed test',
    };
    const HIDDEN_CATEGORIES = ['CSI_MOTION'];
    const MAX_TOASTS = 2;
    const COALESCE_WINDOW_MS = 6000;
    const stack = document.getElementById('alert-stack');
    const bell = document.getElementById('alert-bell');
    const badge = document.getElementById('alert-badge');
    const panel = document.getElementById('alert-panel');
    const panelList = document.getElementById('alert-panel-list');
    let lastId = Number(sessionStorage.getItem('wids_last_alert_id') || 0);
    let firstRun = lastId === 0;
    let unread = Number(sessionStorage.getItem('wids_unread_count') || 0);
    let history = [];
    try { history = JSON.parse(sessionStorage.getItem('wids_alert_history') || '[]'); } catch (e) {}
    const openToasts = new Map();

    function setBadge() {
        if (!badge) return;
        if (unread > 0) {
            badge.textContent = unread > 99 ? '99+' : String(unread);
            badge.classList.remove('hidden');
        } else {
            badge.classList.add('hidden');
        }
    }

    function labelFor(alert) {
        return (alert.node ? alert.node + ' · ' : '') +
            (CATEGORY_LABEL[alert.category] || alert.category) +
            (alert.severity === 'CRITICAL' ? ' · Kritis' : ' · Peringatan');
    }

    function renderPanel() {
        if (!panelList) return;
        if (!history.length) {
            panelList.innerHTML = '<li class="p-3 text-muted text-sm">Belum ada notifikasi.</li>';
            return;
        }
        panelList.replaceChildren(...history.slice(0, 30).map(a => {
            const li = document.createElement('li');
            li.className = 'p-3 border-b border-[#29292d] last:border-0';
            const row = document.createElement('div');
            row.className = 'flex items-center justify-between gap-2';
            const title = document.createElement('span');
            title.className = 'font-semibold text-sm ' + (a.severity === 'CRITICAL' ? 'text-red-400' : 'text-yellow-300');
            title.textContent = labelFor(a);
            const tm = document.createElement('span');
            tm.className = 'text-xs text-muted';
            tm.textContent = a.time;
            row.append(title, tm);
            const det = document.createElement('div');
            det.className = 'text-muted text-sm mt-0.5';
            det.textContent = a.details + (a.source_mac ? ' · ' + a.source_mac : '');
            li.append(row, det);
            return li;
        }));
    }

    function pushHistory(a) {
        history.unshift(a);
        history = history.slice(0, 50);
        unread += 1;
        setBadge();
        try { sessionStorage.setItem('wids_alert_history', JSON.stringify(history)); } catch (e) {}
        renderPanel();
    }

    function dismiss(el, now) {
        if (!el || !el.parentNode) return;
        if (now) return el.remove();
        el.classList.add('axm-leave');
        setTimeout(() => el.remove(), 300);
    }

    function trimToasts() {
        while (stack && stack.children.length > MAX_TOASTS) {
            const oldest = stack.firstElementChild;
            for (const [key, v] of openToasts) {
                if (v.el === oldest) openToasts.delete(key);
            }
            dismiss(oldest, true);
        }
    }

    function showToast(alert) {
        if (!stack) return;
        const existing = openToasts.get(alert.category);
        if (existing) {
            existing.count += 1;
            existing.label.textContent = labelFor(alert) + (existing.count > 1 ? ` · ×${existing.count}` : '');
            existing.timeEl.textContent = alert.time;
            existing.detailEl.textContent = alert.details + (alert.source_mac ? ' · ' + alert.source_mac : '');
            clearTimeout(existing.timer);
            existing.timer = setTimeout(() => { openToasts.delete(alert.category); dismiss(existing.el); }, COALESCE_WINDOW_MS);
            return;
        }
        const el = document.createElement('div');
        el.className = 'alert-toast ' + (alert.severity === 'CRITICAL' ? 'border-red-500/30' : 'border-yellow-500/30');
        el.setAttribute('role', 'alert');
        el.addEventListener('click', () => dismiss(el));

        const sev = document.createElement('span');
        sev.className = 'inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-xs font-bold border ' +
            (alert.severity === 'CRITICAL' ? 'border-red-500 text-red-300 bg-red-500/10' : 'border-yellow-500 text-yellow-300 bg-yellow-500/10');
        sev.textContent = alert.severity === 'CRITICAL' ? 'Kritis' : 'Peringatan';

        const title = document.createElement('div');
        title.className = 'font-semibold text-sm mt-0.5';
        title.textContent = labelFor(alert);

        const detail = document.createElement('div');
        detail.className = 'text-xs text-muted mt-0.5';
        detail.textContent = alert.details + (alert.source_mac ? ' · ' + alert.source_mac : '');

        const time = document.createElement('div');
        time.className = 'text-[10px] text-muted mt-1';
        time.textContent = alert.time;

        el.append(sev, title, detail, time);
        stack.appendChild(el);
        trimToasts();
        openToasts.set(alert.category, {
            el, count: 1, label: title, timeEl: time, detailEl: detail,
            timer: setTimeout(() => { openToasts.delete(alert.category); dismiss(el); }, COALESCE_WINDOW_MS)
        });
    }

    const TOAST_COOLDOWN_MS = 60000;
    const lastToastAt = {};
    function toastsOn() {
        try { return localStorage.getItem('wids_toast_off') !== '1'; } catch (e) { return true; }
    }
    function maybeToast(a) {
        if (!toastsOn() || a.severity !== 'CRITICAL') return;
        const now = Date.now();
        if (now - (lastToastAt[a.category] || 0) < TOAST_COOLDOWN_MS) return;
        lastToastAt[a.category] = now;
        showToast(a);
    }

    const toastToggle = document.getElementById('toast-toggle');
    if (toastToggle) {
        toastToggle.checked = toastsOn();
        toastToggle.addEventListener('change', () => {
            try { localStorage.setItem('wids_toast_off', toastToggle.checked ? '0' : '1'); } catch (e) {}
            if (!toastToggle.checked && stack) stack.replaceChildren();
        });
    }

    function pollAlerts() {
        try {
            fetch('/api/alerts/latest' + (lastId ? '?after_id=' + lastId : ''), { headers: { 'Accept': 'application/json' } })
                .then(res => res.json())
                .then(json => {
                    if (!Array.isArray(json.alerts)) return;
                    if (!firstRun) {
                        json.alerts.forEach(a => {
                            if (HIDDEN_CATEGORIES.includes(a.category)) return;
                            pushHistory(a);
                            maybeToast(a);
                        });
                    }
                    firstRun = false;
                    if (json.last_id) {
                        lastId = json.last_id;
                        sessionStorage.setItem('wids_last_alert_id', lastId);
                    }
                })
                .catch(() => {});
        } catch (e) {}
    }

    if (bell && panel) {
        bell.addEventListener('click', () => {
            const isOpen = !panel.classList.contains('hidden');
            panel.classList.toggle('hidden');
            bell.setAttribute('aria-expanded', String(!isOpen));
            if (!isOpen) {
                unread = 0;
                sessionStorage.setItem('wids_unread_count', 0);
                setBadge();
            }
        });
    }

    document.addEventListener('click', (e) => {
        if (panel && bell && !panel.contains(e.target) && e.target !== bell && !bell.contains(e.target)) {
            panel.classList.add('hidden');
            bell.setAttribute('aria-expanded', 'false');
        }
    });

    const espDot = document.getElementById('esp-dot');
    const espText = document.getElementById('esp-status-text');
    function humanDuration(sec) {
        if (sec < 60) return Math.floor(sec) + ' detik lalu';
        if (sec < 3600) return Math.floor(sec / 60) + ' menit lalu';
        if (sec < 86400) return Math.floor(sec / 3600) + ' jam lalu';
        return Math.floor(sec / 86400) + ' hari lalu';
    }

    async function pollEspHealth() {
        if (!espDot) return;
        try {
            const res = await fetch('/api/wifi-sensing/health');
            const j = await res.json();
            if (!j.last_seen_at) {
                espDot.className = 'w-2 h-2 rounded-full bg-gray-500';
                espDot.title = 'Belum pernah menerima data';
                if (espText) espText.textContent = 'Belum ada data masuk';
                return;
            }
            if (j.online) {
                espDot.className = 'w-2 h-2 rounded-full bg-emerald-500';
                espDot.title = 'Node online · ' + j.last_seen_text;
                if (espText) espText.textContent = 'Online · data langsung';
            } else {
                espDot.className = 'w-2 h-2 rounded-full bg-red-500';
                espDot.title = 'Node offline · ' + j.last_seen_text;
                if (espText) espText.textContent = 'Offline · ' + humanDuration(j.silent_seconds);
            }
        } catch (e) {
            espDot.className = 'w-2 h-2 rounded-full bg-gray-500';
            if (espText) espText.textContent = 'Server tidak terjangkau';
        }
    }

    renderPanel();
    setBadge();
    pollEspHealth();
    setInterval(pollEspHealth, 5000);
    pollAlerts();
    setInterval(pollAlerts, 3000);
})();

(function () {
    const t = document.getElementById('axMenuBtn');
    if (!t) return;
    const body = document.body;
    const setOpen = o => {
        body.classList.toggle('ax-sidebar-open', o);
        t.setAttribute('aria-expanded', String(o));
        t.setAttribute('aria-label', o ? 'Tutup menu' : 'Buka menu');
    };
    t.addEventListener('click', () => setOpen(!body.classList.contains('ax-sidebar-open')));
    document.querySelector('.ax-mobile-backdrop')?.addEventListener('click', () => setOpen(false));
    document.querySelectorAll('#axSidebar a').forEach(a => a.addEventListener('click', () => setOpen(false)));
    document.addEventListener('keydown', e => { if (e.key === 'Escape') setOpen(false); });
    window.matchMedia('(min-width: 1024px)').addEventListener('change', e => { if (e.matches) setOpen(false); });
    setOpen(false);
})();
