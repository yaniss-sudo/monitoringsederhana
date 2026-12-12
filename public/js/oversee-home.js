(function () {
    const $ = id => document.getElementById(id);

    // 1. Animasi lingkaran donat kategori insiden
    function initDonut() {
        const donut = document.querySelector('.ax-donut');
        const circle = donut?.querySelector('.ax-donut-progress');
        if (!donut || !circle) return;

        const ratio = Math.max(0, Math.min(1, Number(donut.dataset.donutRatio || 0)));
        const circumference = 283;
        requestAnimationFrame(() => {
            circle.style.strokeDashoffset = String(Math.round(circumference * (1 - ratio)));
        });
    }

    // 2. Polling status node real-time dari /api/nodes/overview
    async function refreshNodeStatus() {
        try {
            const res = await fetch('/api/nodes/overview', {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin'
            });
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

            const total = list.length;
            const pct = total ? Math.round(online * 100 / total) : 0;

            if ($('home-online-count')) $('home-online-count').textContent = online;
            if ($('home-offline-count')) $('home-offline-count').textContent = total - online;
            if ($('home-online-count2')) $('home-online-count2').textContent = online;
            if ($('home-active-pct')) $('home-active-pct').textContent = pct + '%';
            if ($('home-active-bar')) $('home-active-bar').style.width = pct + '%';

            // Beri tahu visualisasi 3D agar status & warna node ikut sinkron
            window.dispatchEvent(new CustomEvent('oversee:nodes-updated', { detail: list }));
        } catch (e) {
            // Coba lagi pada putaran berikutnya
        }
    }

    initDonut();
    refreshNodeStatus();
    setInterval(refreshNodeStatus, 4000);
})();
