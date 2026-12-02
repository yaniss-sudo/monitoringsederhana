<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'System monitoring') — ESP32 WIDS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #E6E6E8; --card: #F3F3F4; --well: #FAFAFA; --line: #C9C9CE; --ink: #18181B; --muted: #5B5B63;
            --ok: #166534; --warn: #B45309; --crit: #B91C1C; --info: #0369A1;
        }
        * { -webkit-font-smoothing: antialiased; }
        body { font-family: 'Inter', sans-serif; background: var(--bg); color: var(--ink); }
        .mono { font-family: 'JetBrains Mono', monospace; }
        .surface-sidebar { background: #D4D4D8; border-right: 1px solid var(--line); }
        .surface-card { background: var(--card); border: 1px solid var(--line); border-radius: 8px; }
        .surface-well { background: var(--well); border: 1px solid var(--line); border-radius: 6px; }
        .label { font-size: 12px; color: var(--muted); font-weight: 500; }
        .page-title { font-size: 18px; font-weight: 700; letter-spacing: -0.01em; }
        .nav-link { border: 1px solid transparent; border-radius: 6px; transition: background-color .15s; }
        .nav-link:hover { background: #E4E4E7; border-color: var(--line); }
        .nav-link.active { background: var(--ink); color: #F4F4F5; border-color: var(--ink); }
        .badge { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 600; white-space: nowrap; }
        .badge-ok { background: #DCFCE7; color: #14532D; }
        .badge-warn { background: #FEF3C7; color: #78350F; }
        .badge-crit { background: #FEE2E2; color: #7F1D1D; }
        .badge-info { background: #E0F2FE; color: #0C4A6E; }
        .badge-mute { background: #E4E4E7; color: #3F3F46; }
        .btn { display: inline-flex; align-items: center; justify-content: center; padding: 7px 14px; border-radius: 6px; font-size: 12px; font-weight: 600; background: var(--ink); color: #fff; transition: background-color .15s; }
        .btn:hover { background: #3F3F46; }
        .btn-danger { background: var(--crit); } .btn-danger:hover { background: #991B1B; }
        .btn-quiet { background: transparent; color: var(--ink); border: 1px solid var(--line); } .btn-quiet:hover { background: #E4E4E7; }
        .data-table th { font-size: 12px; font-weight: 600; color: var(--muted); text-align: left; padding: 10px 12px; background: #E4E4E7; border-bottom: 1px solid var(--line); white-space: nowrap; }
        .data-table td { padding: 10px 12px; vertical-align: top; border-bottom: 1px solid #DDDDE0; }
        .data-table tbody tr:hover { background: #EDEDEF; }
        a:focus-visible, button:focus-visible, select:focus-visible, input:focus-visible { outline: 2px solid var(--info); outline-offset: 2px; }
        @media (max-width: 767px) { .nav-scroll { display: flex; gap: 4px; overflow-x: auto; } .nav-scroll .nav-link { white-space: nowrap; } }
        @media (prefers-reduced-motion: reduce) { * { transition: none !important; } }

        #alert-stack { position: fixed; top: 16px; right: 16px; z-index: 100; display: flex; flex-direction: column; gap: 8px; max-width: 360px; width: calc(100% - 32px); }
        .alert-toast { background: #1C1C1F; color: #F4F4F5; border-radius: 8px; padding: 12px 14px; box-shadow: 0 8px 24px rgba(0,0,0,.25); border-left: 4px solid var(--warn); opacity: 0; transform: translateX(12px); transition: opacity .2s ease, transform .2s ease; }
        .alert-toast.show { opacity: 1; transform: translateX(0); }
        .alert-toast.severity-critical { border-left-color: var(--crit); }
        .alert-toast .toast-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .alert-toast .toast-cat { font-size: 12px; font-weight: 700; }
        .alert-toast .toast-time { font-size: 11px; color: #A1A1AA; }
        .alert-toast .toast-detail { font-size: 12px; color: #D4D4D8; margin-top: 4px; line-height: 1.4; }
        .alert-toast .toast-close { background: none; border: none; color: #A1A1AA; cursor: pointer; font-size: 14px; line-height: 1; padding: 2px; }
        .alert-toast .toast-close:hover { color: #fff; }
        @media (prefers-reduced-motion: reduce) { .alert-toast { transition: none; } }
    </style>
</head>
<body class="min-h-screen flex flex-col md:flex-row">

    <!-- Sidebar -->
    <aside class="surface-sidebar w-full md:w-60 md:min-h-screen md:sticky md:top-0 md:self-start flex-shrink-0 flex flex-col justify-between p-4">
        <div>
            <div class="pb-4 mb-4 border-b border-[#B5B5BA]">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-bold text-zinc-900">ESP32 WIDS</span>
                    <span id="esp-dot" class="w-2.5 h-2.5 rounded-full bg-zinc-400 inline-block" title="Memeriksa status ESP32..."></span>
                </div>
                <p class="mono text-[11px] text-zinc-600 mt-1">ESP32-D0WD-V3 · CSI sensing</p>
                <p id="esp-status-text" class="text-[11px] text-zinc-500 mt-0.5">Memeriksa status...</p>
            </div>

            @php $navNodes = \App\Models\Node::orderBy('id')->get(); $navNodeId = \App\Models\Node::currentId(); @endphp
            @if($navNodes->count())
                <form method="POST" action="{{ route('nodes.select') }}" class="mb-4">
                    @csrf
                    <label for="node-select" class="label block mb-1">Node dipantau</label>
                    <select id="node-select" name="node_id" onchange="this.form.submit()" class="w-full surface-well px-2 py-1.5 text-xs font-semibold">
                        @foreach($navNodes as $n)
                            <option value="{{ $n->id }}" @selected($n->id === $navNodeId)>{{ $n->name }}{{ $n->is_active ? '' : ' (nonaktif)' }}</option>
                        @endforeach
                    </select>
                </form>
            @endif

            <nav class="nav-scroll md:block md:space-y-1">
                <a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif class="nav-link {{ request()->routeIs('home') ? 'active' : 'text-zinc-800' }} flex items-center gap-3 px-3 py-2.5 text-[13px] font-semibold">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V21h-6v-6H9v6H3V10.5z"/></svg>
                    <span>Home</span>
                </a>
                <a href="{{ route('search.index') }}" @if(request()->routeIs('search.*')) aria-current="page" @endif class="nav-link {{ request()->routeIs('search.*') ? 'active' : 'text-zinc-800' }} flex items-center gap-3 px-3 py-2.5 text-[13px] font-semibold">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 20l-3.5-3.5M11 4a7 7 0 100 14 7 7 0 000-14z"/></svg>
                    <span>Search</span>
                </a>
                <a href="{{ route('monitoring.index') }}" @if(request()->routeIs('monitoring.*')) aria-current="page" @endif class="nav-link {{ request()->routeIs('monitoring.*') ? 'active' : 'text-zinc-800' }} flex items-center gap-3 px-3 py-2.5 text-[13px] font-semibold">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12h4l3-7 4 14 3-7h4"/></svg>
                    <span>Monitoring</span>
                </a>
                <a href="{{ route('speed.index') }}" @if(request()->routeIs('speed.*')) aria-current="page" @endif class="nav-link {{ request()->routeIs('speed.*') ? 'active' : 'text-zinc-800' }} flex items-center gap-3 px-3 py-2.5 text-[13px] font-semibold">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4a8 8 0 00-8 8h2a6 6 0 0112 0h2a8 8 0 00-8-8zm0 8l4-4"/></svg>
                    <span>Test speed</span>
                </a>
                <a href="{{ route('servers.index') }}" @if(request()->routeIs('servers.*')) aria-current="page" @endif class="nav-link {{ request()->routeIs('servers.*') ? 'active' : 'text-zinc-800' }} flex items-center gap-3 px-3 py-2.5 text-[13px] font-semibold">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 4h14v6H5zM5 14h14v6H5zM8 7h.01M8 17h.01"/></svg>
                    <span>Servers</span>
                </a>
                <a href="{{ route('incidents.index') }}" @if(request()->routeIs('incidents.*')) aria-current="page" @endif class="nav-link {{ request()->routeIs('incidents.*') ? 'active' : 'text-zinc-800' }} flex items-center gap-3 px-3 py-2.5 text-[13px] font-semibold">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l9 16H3L12 3zm0 6v4m0 3h.01"/></svg>
                    <span>Incidents</span>
                </a>
                <a href="{{ route('map.index') }}" @if(request()->routeIs('map.*')) aria-current="page" @endif class="nav-link {{ request()->routeIs('map.*') ? 'active' : 'text-zinc-800' }} flex items-center gap-3 px-3 py-2.5 text-[13px] font-semibold">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 4L3 6v14l6-2 6 2 6-2V4l-6 2-6-2zm0 0v14m6-12v14"/></svg>
                    <span>Denah</span>
                </a>
                <a href="{{ route('attack.index') }}" @if(request()->routeIs('attack.*')) aria-current="page" @endif class="nav-link {{ request()->routeIs('attack.*') ? 'active' : 'text-zinc-800' }} flex items-center gap-3 px-3 py-2.5 text-[13px] font-semibold">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l8 4v5c0 5-3.5 8.5-8 9-4.5-.5-8-4-8-9V7l8-4zm0 5v4m0 4h.01"/></svg>
                    <span>Checking attack</span>
                </a>
                <a href="{{ route('logs.index') }}" @if(request()->routeIs('logs.*')) aria-current="page" @endif class="nav-link {{ request()->routeIs('logs.*') ? 'active' : 'text-zinc-800' }} flex items-center gap-3 px-3 py-2.5 text-[13px] font-semibold">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10"/></svg>
                    <span>Logs</span>
                </a>
            </nav>
        </div>

        <div class="pt-4 mt-4 md:mt-6 border-t border-[#B5B5BA]">
            <a href="{{ route('configuration.index') }}" class="nav-link {{ request()->routeIs('configuration.*') ? 'active' : 'text-zinc-800' }} flex items-center gap-3 px-3 py-2.5 rounded text-[13px] font-semibold">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="square" d="M12 15a3 3 0 100-6 3 3 0 000 6zm7.4-3a7.5 7.5 0 00-.1-1l2.1-1.6-2-3.5-2.5 1a7.5 7.5 0 00-1.7-1l-.4-2.6h-4l-.4 2.6a7.5 7.5 0 00-1.7 1l-2.5-1-2 3.5 2.1 1.6a7.5 7.5 0 000 2l-2.1 1.6 2 3.5 2.5-1a7.5 7.5 0 001.7 1l.4 2.6h4l.4-2.6a7.5 7.5 0 001.7-1l2.5 1 2-3.5-2.1-1.6c.1-.3.1-.7.1-1z"/></svg>
                <span>Configuration</span>
            </a>
            @if(auth()->user()?->isAdmin())
                <a href="{{ route('nodes.index') }}" class="nav-link {{ request()->routeIs('nodes.*') ? 'active' : 'text-zinc-800' }} flex items-center gap-3 px-3 py-2.5 rounded text-[13px] font-semibold mt-1">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 3v2m6-2v2M9 19v2m6-2v2M3 9h2m-2 6h2m14-6h2m-2 6h2M7 7h10v10H7z"/></svg>
                    <span>Nodes (ESP32)</span>
                </a>
            @endif
            @auth
                <div class="mt-3 px-1 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold text-zinc-800 truncate">{{ auth()->user()->name }}</p>
                        <p class="label">{{ auth()->user()->role }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-quiet !px-2.5 !py-1">Keluar</button>
                    </form>
                </div>
            @endauth
        </div>
    </aside>

    <!-- Main Workspace -->
    <main class="flex-1 min-w-0 p-4 md:p-6">
        <div class="max-w-6xl mx-auto space-y-5">
            @php $globalCfg = \App\Models\Configuration::active(); @endphp

            <!-- Top Global Status Bar -->
            <div class="surface-card px-4 py-2.5 flex flex-wrap items-center justify-between gap-2">
                <div class="text-xs text-zinc-700 flex flex-wrap gap-x-4 gap-y-1">
                    <span>Node: <strong class="text-zinc-950">{{ \App\Models\Node::current()?->name ?? 'Belum ada node' }}</strong></span>
                    <span>Profil: <strong class="text-zinc-950">{{ $globalCfg->profile_name ?? 'Belum diatur' }}</strong></span>
                    <span>Target: <strong class="text-zinc-950 mono">{{ $globalCfg->target_ssid ?? '5G' }} · CH {{ $globalCfg->channel ?? 6 }}</strong></span>
                </div>
                <div class="flex items-center gap-2">
                    <div class="relative">
                        <button id="alert-bell" type="button" aria-haspopup="true" aria-expanded="false"
                                class="relative w-8 h-8 inline-flex items-center justify-center rounded-md hover:bg-[#E4E4E7]" aria-label="Notifikasi">
                            <svg class="w-4.5 h-4.5" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 8a6 6 0 1112 0c0 4 1.5 5.5 2 6.5H4c.5-1 2-2.5 2-6.5z"/>
                                <path stroke-linecap="round" d="M10 19a2 2 0 004 0"/>
                            </svg>
                            <span id="alert-badge" class="hidden absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-red-700 text-white text-[10px] font-bold leading-4 text-center"></span>
                        </button>
                        <div id="alert-panel" class="hidden absolute right-0 mt-2 w-80 max-h-96 overflow-y-auto surface-card shadow-lg z-50">
                            <div class="px-3 py-2 border-b border-[#C9C9CE] flex items-center justify-between">
                                <span class="text-xs font-semibold">Riwayat notifikasi</span>
                                <span class="label">Sesi ini</span>
                            </div>
                            <ul id="alert-panel-list" class="divide-y divide-[#DDDDE0] text-xs">
                                <li class="p-3 label">Belum ada notifikasi.</li>
                            </ul>
                        </div>
                    </div>
                    <span class="badge {{ $globalCfg ? 'badge-ok' : 'badge-warn' }}">
                        {{ $globalCfg ? 'Terkonfigurasi' : 'Menunggu konfigurasi' }}
                    </span>
                </div>
            </div>

            @if(session('success'))
                <div class="surface-card border-l-4 border-l-emerald-700 px-4 py-3 text-sm text-zinc-900">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="surface-card border-l-4 border-l-red-700 px-4 py-3 text-sm text-red-900">
                    {{ $errors->first() }}
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <div id="alert-stack" aria-live="polite"></div>

    <script>
        (function () {
            const CATEGORY_LABEL = {
                AI_ANOMALY: 'Anomali adaptif (AI)',
                CSI_MOTION: 'Gerakan CSI',
                DEAUTH_FLOOD: 'Deauth / disassoc flood',
                EVIL_TWIN_AP: 'Evil twin / rogue AP',
                PROBE_FLOOD: 'Probe flood',
                LINK_DEGRADATION: 'Degradasi link',
                BEACON_FLOOD: 'Beacon flood',
                SERVER_DOWN: 'Server DOWN',
                SERVER_RECOVERED: 'Server pulih',
                NODE_OFFLINE: 'Node offline',
                NODE_ONLINE: 'Node online kembali',
            };
            const MAX_TOASTS = 3;          // paling banyak popup tampil bersamaan
            const COALESCE_WINDOW_MS = 10000; // gabung insiden kategori sama dalam 10 detik jadi satu toast

            const stack = document.getElementById('alert-stack');
            const bell = document.getElementById('alert-bell');
            const badge = document.getElementById('alert-badge');
            const panel = document.getElementById('alert-panel');
            const panelList = document.getElementById('alert-panel-list');

            let lastId = Number(sessionStorage.getItem('wids_last_alert_id') || 0);
            let firstRun = lastId === 0;
            let unread = Number(sessionStorage.getItem('wids_unread_count') || 0);
            let history = JSON.parse(sessionStorage.getItem('wids_alert_history') || '[]');
            const openToasts = new Map(); // category -> { el, count, label }

            function setBadge() {
                if (unread > 0) {
                    badge.textContent = unread > 99 ? '99+' : String(unread);
                    badge.classList.remove('hidden');
                } else {
                    badge.classList.add('hidden');
                }
            }

            function labelFor(alert) {
                return (alert.node ? alert.node + ' · ' : '') + (CATEGORY_LABEL[alert.category] || alert.category) + (alert.severity === 'CRITICAL' ? ' · Kritis' : ' · Peringatan');
            }

            function renderPanel() {
                if (!history.length) {
                    panelList.innerHTML = '<li class="p-3 label">Belum ada notifikasi.</li>';
                    return;
                }
                panelList.replaceChildren(...history.slice(0, 30).map(a => {
                    const li = document.createElement('li');
                    li.className = 'p-3';
                    // textContent (bukan innerHTML): isi alert berasal dari luar dan tidak boleh dianggap HTML.
                    const row = document.createElement('div');
                    row.className = 'flex items-center justify-between gap-2';
                    const title = document.createElement('span');
                    title.className = 'font-semibold ' + (a.severity === 'CRITICAL' ? 'text-red-700' : 'text-amber-700');
                    title.textContent = labelFor(a);
                    const tm = document.createElement('span');
                    tm.className = 'label';
                    tm.textContent = a.time;
                    row.append(title, tm);
                    const det = document.createElement('div');
                    det.className = 'text-zinc-700 mt-0.5';
                    det.textContent = a.details + (a.source_mac ? ' · ' + a.source_mac : '');
                    li.append(row, det);
                    return li;
                }));
            }

            function pushHistory(alert) {
                history.unshift(alert);
                history = history.slice(0, 30);
                sessionStorage.setItem('wids_alert_history', JSON.stringify(history));
                renderPanel();
            }

            function trimToasts() {
                while (stack.children.length > MAX_TOASTS) {
                    const oldest = stack.firstElementChild;
                    for (const [key, v] of openToasts) if (v.el === oldest) openToasts.delete(key);
                    dismiss(oldest);
                }
            }

            function showToast(alert) {
                // Gabung dengan toast kategori sama yang masih terbuka, daripada numpuk baru.
                const existing = openToasts.get(alert.category);
                if (existing) {
                    existing.count += 1;
                    existing.label.textContent = labelFor(alert) + (existing.count > 1 ? ` · ×${existing.count}` : '');
                    existing.timeEl.textContent = alert.time;
                    existing.detailEl.textContent = alert.details + (alert.source_mac ? ' · ' + alert.source_mac : '');
                    clearTimeout(existing.timer);
                    existing.timer = setTimeout(() => {
                        openToasts.delete(alert.category);
                        dismiss(existing.el);
                    }, COALESCE_WINDOW_MS);
                    return;
                }

                const el = document.createElement('div');
                el.className = 'alert-toast severity-' + alert.severity.toLowerCase();
                el.setAttribute('role', 'alert');

                const top = document.createElement('div');
                top.className = 'toast-top';

                const cat = document.createElement('span');
                cat.className = 'toast-cat';
                cat.textContent = labelFor(alert);

                const time = document.createElement('span');
                time.className = 'toast-time';
                time.textContent = alert.time;

                const close = document.createElement('button');
                close.className = 'toast-close';
                close.setAttribute('aria-label', 'Tutup notifikasi');
                close.textContent = '\u00d7';
                close.onclick = () => { openToasts.delete(alert.category); dismiss(el); };

                top.append(cat, time, close);

                const detail = document.createElement('div');
                detail.className = 'toast-detail';
                detail.textContent = alert.details + (alert.source_mac ? ' · ' + alert.source_mac : '');

                el.append(top, detail);
                stack.appendChild(el);
                trimToasts();
                requestAnimationFrame(() => el.classList.add('show'));

                const timer = setTimeout(() => {
                    openToasts.delete(alert.category);
                    dismiss(el);
                }, COALESCE_WINDOW_MS);

                openToasts.set(alert.category, { el, count: 1, label: cat, timeEl: time, detailEl: detail, timer });
            }

            function dismiss(el) {
                el.classList.remove('show');
                setTimeout(() => el.remove(), 200);
            }

            async function pollAlerts() {
                try {
                    const res = await fetch('/api/alerts/latest?after_id=' + lastId);
                    const json = await res.json();

                    if (json.alerts && json.alerts.length) {
                        if (!firstRun) {
                            json.alerts.forEach(alert => {
                                pushHistory(alert);
                                unread += 1;
                                // Popup langsung hanya untuk insiden Kritis (serangan nyata).
                                // Peringatan (mis. gerakan CSI) cukup masuk lonceng notifikasi.
                                if (alert.severity === 'CRITICAL') showToast(alert);
                            });
                            sessionStorage.setItem('wids_unread_count', unread);
                            setBadge();
                        }
                        firstRun = false;
                    }

                    if (json.last_id) {
                        lastId = json.last_id;
                        sessionStorage.setItem('wids_last_alert_id', lastId);
                    }
                } catch (e) {
                    // Diam saja saat server tidak terjangkau; coba lagi di polling berikutnya.
                }
            }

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
            document.addEventListener('click', (e) => {
                if (!panel.contains(e.target) && e.target !== bell && !bell.contains(e.target)) {
                    panel.classList.add('hidden');
                    bell.setAttribute('aria-expanded', 'false');
                }
            });

            renderPanel();
            setBadge();
            pollAlerts();
            setInterval(pollAlerts, 3000);

            // Indikator kesehatan ESP32 (titik + teks di sidebar)
            const espDot = document.getElementById('esp-dot');
            const espText = document.getElementById('esp-status-text');

            function humanDuration(sec) {
                if (sec < 60) return Math.floor(sec) + ' detik lalu';
                if (sec < 3600) return Math.floor(sec / 60) + ' menit lalu';
                if (sec < 86400) return Math.floor(sec / 3600) + ' jam lalu';
                return Math.floor(sec / 86400) + ' hari lalu';
            }

            async function pollEspHealth() {
                try {
                    const res = await fetch('/api/wifi-sensing/health');
                    const j = await res.json();
                    if (!j.last_seen_at) {
                        espDot.className = 'w-2.5 h-2.5 rounded-full bg-zinc-400 inline-block';
                        espDot.title = 'Belum pernah menerima data';
                        espText.textContent = 'Belum ada data masuk';
                        return;
                    }
                    if (j.online) {
                        espDot.className = 'w-2.5 h-2.5 rounded-full bg-emerald-600 inline-block';
                        espDot.title = 'ESP32 online, data terakhir: ' + j.last_seen_text;
                        espText.textContent = 'Online · data langsung';
                    } else {
                        espDot.className = 'w-2.5 h-2.5 rounded-full bg-red-600 inline-block';
                        espDot.title = 'ESP32 tidak mengirim data sejak ' + j.last_seen_text;
                        espText.textContent = 'Offline · ' + humanDuration(j.silent_seconds);
                    }
                } catch (e) {
                    espDot.className = 'w-2.5 h-2.5 rounded-full bg-zinc-400 inline-block';
                    espText.textContent = 'Server tidak terjangkau';
                }
            }

            pollEspHealth();
            setInterval(pollEspHealth, 5000);
        })();
    </script>

    @stack('scripts')
</body>
</html>
