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


        /* ===== WiFi Console UI refresh ===== */
        :root {
            --bg: #f3f6fc; --card: #ffffff; --well: #f7f9fd; --line: #e5eaf3;
            --ink: #14213d; --muted: #71809a; --ok: #15803d; --warn: #b7791f;
            --crit: #c2414b; --info: #2563eb; --brand: #1d4ed8; --brand-dark: #142c5c;
        }
        html { scroll-behavior: smooth; }
        body { background: var(--bg) !important; color: var(--ink) !important; font-family: Inter, ui-sans-serif, system-ui, sans-serif !important; }
        .surface-sidebar {
            background: linear-gradient(180deg,#10244b 0%,#142f63 58%,#10264f 100%) !important;
            color:#eaf1ff !important; border:0 !important; box-shadow: 8px 0 30px rgba(15,35,75,.08);
        }
        .surface-sidebar > div:first-child > div:first-child { border-color:rgba(255,255,255,.14) !important; }
        .surface-sidebar .text-zinc-900,.surface-sidebar .text-zinc-800,.surface-sidebar .text-zinc-700,
        .surface-sidebar .text-zinc-600,.surface-sidebar .text-zinc-500 { color:#d8e4fb !important; }
        .surface-sidebar .label { color:#9fb2d3 !important; }
        .surface-sidebar .border-\[\#B5B5BA\] { border-color:rgba(255,255,255,.14) !important; }
        .surface-sidebar select { background:#1b376b !important; color:#f7faff !important; border:1px solid rgba(255,255,255,.18) !important; border-radius:10px !important; }
        .surface-sidebar option { color:#14213d; }
        .nav-link { border:1px solid transparent !important; border-radius:11px !important; color:#d4e0f5 !important; transition:all .18s ease !important; }
        .nav-link:hover { background:rgba(255,255,255,.09) !important; border-color:rgba(255,255,255,.08) !important; color:#fff !important; transform:translateX(2px); }
        .nav-link.active { background:linear-gradient(110deg,#3478ee,#2458c5) !important; color:#fff !important; border-color:rgba(255,255,255,.14) !important; box-shadow:0 8px 20px rgba(4,15,45,.22); }
        .surface-sidebar .btn-quiet { color:#f2f6ff !important; border-color:rgba(255,255,255,.2) !important; background:rgba(255,255,255,.08) !important; }
        .surface-sidebar .btn-quiet:hover { background:rgba(255,255,255,.15) !important; }
        main { padding:28px clamp(16px,3vw,42px) !important; }
        main > div { max-width:1440px !important; gap:22px !important; }
        .surface-card { background:var(--card) !important; border:1px solid var(--line) !important; border-radius:18px !important; box-shadow:0 5px 22px rgba(26,48,88,.045); }
        .surface-well { background:var(--well) !important; border:1px solid var(--line) !important; border-radius:14px !important; }
        .label { color:var(--muted) !important; letter-spacing:.005em; }
        .page-title { color:var(--ink) !important; font-size:22px !important; }
        .badge { padding:5px 10px !important; border-radius:999px !important; font-size:11px !important; letter-spacing:.01em; }
        .badge-ok { background:#e8f8ef !important; color:#14723b !important; }
        .badge-warn { background:#fff6df !important; color:#98620b !important; }
        .badge-crit { background:#fff0f0 !important; color:#b52e3b !important; }
        .badge-info { background:#eaf2ff !important; color:#2458bd !important; }
        .badge-mute { background:#eef1f6 !important; color:#64748b !important; }
        .btn { padding:10px 16px !important; border-radius:10px !important; background:linear-gradient(110deg,#2869dc,#1e4fae) !important; box-shadow:0 5px 12px rgba(37,99,235,.14); font-size:12px !important; transition:transform .18s,box-shadow .18s,filter .18s !important; }
        .btn:hover { filter:brightness(1.06); transform:translateY(-1px); box-shadow:0 8px 18px rgba(37,99,235,.2); }
        .btn-danger { background:linear-gradient(110deg,#d34c56,#ae2636) !important; }
        .btn-quiet { background:#fff !important; color:#29446f !important; border:1px solid #dce5f2 !important; box-shadow:none !important; }
        .btn-quiet:hover { background:#f1f6ff !important; border-color:#b9ccef !important; }
        input:not([type=checkbox]):not([type=radio]),select,textarea { border-radius:10px !important; border-color:#dbe3ef !important; }
        input:focus,select:focus,textarea:focus { border-color:#6c9df0 !important; box-shadow:0 0 0 3px rgba(59,130,246,.12) !important; outline:0 !important; }
        .data-table { border-collapse:separate; border-spacing:0; }
        .data-table th { background:#f4f7fc !important; color:#687995 !important; border-color:#e6ebf3 !important; padding:13px 14px !important; font-size:10px !important; text-transform:uppercase; letter-spacing:.07em; }
        .data-table td { border-color:#edf0f5 !important; padding:13px 14px !important; color:#293955; }
        .data-table tbody tr:hover { background:#f8faff !important; }
        #alert-bell { border-radius:11px !important; background:#f4f7fc !important; color:#38547e !important; }
        #alert-panel { border-radius:15px !important; border:1px solid var(--line) !important; box-shadow:0 18px 48px rgba(19,39,76,.16) !important; background:#fff !important; }
        .alert-toast { border-radius:13px !important; box-shadow:0 14px 34px rgba(12,27,57,.18) !important; }
        main .surface-card h2 { color:#1a2b49 !important; }
        main .border-b { border-color:#e9eef5 !important; }
        main a:not(.btn) { color:#285db9; }
        main a:not(.btn):hover { color:#17428f; }
        @media (min-width:768px) {
            body > aside.surface-sidebar { width:258px !important; min-height:100vh !important; height:100vh; overflow-y:auto; padding:24px 16px !important; }
            body > main { min-height:100vh; }
        }
        @media (max-width:767px) {
            body { display:flex; flex-direction:column !important; }
            body > aside.surface-sidebar { padding:15px !important; }
            .nav-scroll { gap:6px !important; padding-bottom:3px; scrollbar-width:thin; }
            .nav-scroll .nav-link { padding:9px 12px !important; }
            .nav-scroll .nav-link span { font-size:12px; }
            main { padding:16px 12px 28px !important; }
            main > div { gap:14px !important; }
            #alert-panel { position:fixed !important; right:12px !important; left:12px !important; width:auto !important; top:72px !important; }
            .data-table { min-width:680px; }
            .surface-card { border-radius:15px !important; }
        }
        @media (prefers-reduced-motion:reduce) { html {scroll-behavior:auto;} *,*::before,*::after {transition:none !important;animation:none !important;} }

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
                <p class="mono text-[11px] text-zinc-600 mt-1">ESP32 · Monitoring jaringan &amp; WIDS</p>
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

            @php
                // [route, pola route aktif, label, path ikon]
                $navGroups = [
                    'Pantau' => [
                        ['home', 'home', 'Home', 'M3 10.5L12 3l9 7.5V21h-6v-6H9v6H3V10.5z'],
                        ['monitoring.index', 'monitoring.*', 'Monitoring', 'M3 12h4l3-7 4 14 3-7h4'],
                        ['servers.index', 'servers.*', 'Servers', 'M5 4h14v6H5zM5 14h14v6H5zM8 7h.01M8 17h.01'],
                        ['map.index', 'map.*', 'Denah', 'M9 4L3 6v14l6-2 6 2 6-2V4l-6 2-6-2zm0 0v14m6-12v14'],
                    ],
                    'Keamanan' => [
                        ['attack.index', 'attack.*', 'Deteksi serangan', 'M12 3l8 4v5c0 5-3.5 8.5-8 9-4.5-.5-8-4-8-9V7l8-4zm0 5v4m0 4h.01'],
                        ['incidents.index', 'incidents.*', 'Incidents', 'M12 3l9 16H3L12 3zm0 6v4m0 3h.01'],
                        ['devices.index', 'devices.*', 'Devices', 'M5 12.5a10 10 0 0114 0M8.5 16a5 5 0 017 0M12 19.5h.01M2 9a15 15 0 0120 0'],
                        ['vouchers.index', 'vouchers.*', 'Vouchers', 'M12 7V3M12 7l-6 6M12 7l6 6M12 7h6M12 7v6M18 18a6 6 0 00-6-6V3m0 0H3m0 0v6a6 6 0 006 6m6-6h6a6 6 0 006-6V3m0 0V3m0 0h6a6 6 0 016 6v12a6 6 0 01-6 6H18a6 6 0 01-6-6z'],
                        ['logs.index', 'logs.*', 'Logs', 'M4 6h16M4 12h16M4 18h10'],
                    ],
                    'Alat' => [
                        ['search.index', 'search.*', 'Target AP', 'M20 20l-3.5-3.5M11 4a7 7 0 100 14 7 7 0 000-14z'],
                        ['speed.index', 'speed.*', 'Test speed', 'M12 4a8 8 0 00-8 8h2a6 6 0 0112 0h2a8 8 0 00-8-8zm0 8l4-4'],
                    ],
                ];
            @endphp
            <nav class="nav-scroll md:block md:space-y-1">
                @foreach($navGroups as $groupLabel => $items)
                    <p class="hidden md:block label uppercase tracking-wide !text-[10px] px-3 {{ $loop->first ? 'pt-0' : 'pt-3' }} pb-1">{{ $groupLabel }}</p>
                    @foreach($items as [$routeName, $pattern, $label, $icon])
                        @php $isActive = request()->routeIs($pattern); @endphp
                        <a href="{{ route($routeName) }}" @if($isActive) aria-current="page" @endif class="nav-link {{ $isActive ? 'active' : 'text-zinc-800' }} flex items-center gap-3 px-3 py-2.5 text-[13px] font-semibold">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                            <span>{{ $label }}</span>
                        </a>
                    @endforeach
                @endforeach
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
                    <span>Nodes &amp; Telegram</span>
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
            @php
                $globalCfg = \App\Models\Configuration::active();
                $telegramOn = app(\App\Services\TelegramNotifier::class)->enabled();
            @endphp

            <!-- Top Global Status Bar -->
            <div class="surface-card px-4 py-2.5 flex flex-wrap items-center justify-between gap-2">
                <div class="text-xs text-zinc-700 flex flex-wrap gap-x-4 gap-y-1">
                    <span>Node: <strong class="text-zinc-950">{{ \App\Models\Node::current()?->name ?? 'Belum ada node' }}</strong></span>
                    <span>Profil: <strong class="text-zinc-950">{{ $globalCfg->profile_name ?? 'Belum diatur' }}</strong></span>
                    <span>Target: <strong class="text-zinc-950 mono">{{ $globalCfg ? $globalCfg->target_ssid . ' · CH ' . $globalCfg->channel : '-' }}</strong></span>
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
                    @if(auth()->user()?->isAdmin())
                        <a href="{{ route('nodes.index') }}" class="badge {{ $telegramOn ? 'badge-ok' : 'badge-mute' }}" title="{{ $telegramOn ? 'Notifikasi Telegram aktif' : 'Telegram belum diatur di .env' }}">Telegram {{ $telegramOn ? 'aktif' : 'nonaktif' }}</a>
                    @else
                        <span class="badge {{ $telegramOn ? 'badge-ok' : 'badge-mute' }}">Telegram {{ $telegramOn ? 'aktif' : 'nonaktif' }}</span>
                    @endif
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
            // Deteksi gerakan sudah dihapus dari dasbor; log lama dari backend tidak ditampilkan sebagai notifikasi.
            const HIDDEN_CATEGORIES = ['CSI_MOTION'];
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

                    const alerts = (json.alerts || []).filter(a => !HIDDEN_CATEGORIES.includes(a.category));
                    if (alerts.length) {
                        if (!firstRun) {
                            alerts.forEach(alert => {
                                pushHistory(alert);
                                unread += 1;
                                // Popup langsung hanya untuk insiden Kritis (serangan nyata).
                                // Peringatan cukup masuk lonceng notifikasi.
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
