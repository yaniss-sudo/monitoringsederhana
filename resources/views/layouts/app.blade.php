<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0a0a0f">
    <meta name="color-scheme" content="dark">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — OVERSEE</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #0a0a0f; --card: #11111a; --card-2: #141420; --line: #1f1f2e;
            --ink: #f3f4f6; --muted: #9ca3af; --purple: #8b5cf6; --purple-600: #7c3aed;
            --purple-glow: rgba(139, 92, 246, 0.14); --ok: #22c55e; --warn: #eab308;
            --crit: #f43f5e; --info: #38bdf8; --radius: 16px;
        }
        * { -webkit-font-smoothing: antialiased; box-sizing: border-box; }
        html, body { margin: 0; }
        body { font-family: 'Inter', sans-serif; background: var(--bg); color: var(--ink); min-height: 100vh; }
        .mono { font-family: 'JetBrains Mono', monospace; }
        a { color: inherit; text-decoration: none; }
        .ax-topbar { background: linear-gradient(180deg, #0e0e14 0%, #0a0a0f 100%); border-bottom: 1px solid var(--line); }
        .ax-brand { font-weight: 800; letter-spacing: -0.02em; }
        .ax-brand .mark { color: var(--purple); }
        .ax-sidebar { background: #0c0c12; border-right: 1px solid var(--line); }
        .ax-nav-group-title { font-size: 11px; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase; color: var(--muted); padding: 0 14px; }
        .ax-nav-link { display: flex; align-items: center; gap: 10px; width: 100%; padding: 9px 14px; border-radius: 10px; color: var(--muted); font-size: 13px; font-weight: 500; transition: all .18s ease; border: 1px solid transparent; }
        .ax-nav-link svg { width: 17px; height: 17px; flex-shrink: 0; opacity: 0.85; }
        .ax-nav-link:hover { background: rgba(139, 92, 246, 0.06); color: var(--ink); border-color: rgba(139, 92, 246, 0.18); }
        .ax-nav-link.active { background: linear-gradient(135deg, var(--purple), var(--purple-600)); color: #fff; box-shadow: 0 8px 20px var(--purple-glow); }
        .ax-nav-link.active svg { opacity: 1; }
        .ax-card { background: var(--card); border: 1px solid var(--line); border-radius: var(--radius); }
        .ax-card-2 { background: var(--card-2); border: 1px solid var(--line); border-radius: var(--radius); }
        .ax-panel-title { font-size: 12px; font-weight: 700; letter-spacing: -0.01em; color: var(--ink); }
        .ax-subtitle { font-size: 12.5px; color: var(--muted); }
        .ax-stat { position: relative; overflow: hidden; }
        .ax-stat-badge { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; background: rgba(139, 92, 246, 0.12); color: var(--purple); border: 1px solid rgba(139, 92, 246, 0.25); }
        .ax-stat-value { font-size: 40px; font-weight: 800; letter-spacing: -0.02em; line-height: 1.05; }
        .ax-stat-foot { font-size: 12px; color: var(--muted); margin-top: 6px; }
        .ax-stat-bg { position: absolute; right: -40px; bottom: -40px; width: 160px; height: 160px; border-radius: 50%; background: var(--purple-glow); filter: blur(40px); pointer-events: none; opacity: 0.6; }
        .ax-btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 8px 16px; border-radius: 10px; font-size: 13px; font-weight: 600; border: 1px solid transparent; transition: all .18s ease; }
        .ax-btn-primary { background: var(--purple); color: #fff; }
        .ax-btn-primary:hover { background: var(--purple-600); box-shadow: 0 8px 20px var(--purple-glow); }
        .ax-btn-ghost { background: transparent; color: var(--ink); border-color: var(--line); }
        .ax-btn-ghost:hover { background: rgba(255,255,255,0.04); border-color: rgba(139,92,246,0.35); }
        .ax-btn-danger { background: var(--crit); color: #fff; }
        .ax-btn-danger:hover { background: #e11d48; }
        .ax-badge { display: inline-flex; align-items: center; gap: 5px; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 600; white-space: nowrap; }
        .ax-badge-ok { background: rgba(34,197,94,0.12); color: #4ade80; border: 1px solid rgba(34,197,94,0.25); }
        .ax-badge-warn { background: rgba(234,179,8,0.12); color: #facc15; border: 1px solid rgba(234,179,8,0.25); }
        .ax-badge-crit { background: rgba(244,63,94,0.12); color: #fb7185; border: 1px solid rgba(244,63,94,0.25); }
        .ax-badge-info { background: rgba(56,189,248,0.12); color: #67e8f9; border: 1px solid rgba(56,189,248,0.25); }
        .ax-badge-mute { background: rgba(156,163,175,0.10); color: var(--muted); border: 1px solid var(--line); }
        .ax-table th { font-size: 11px; font-weight: 700; color: var(--muted); text-align: left; padding: 10px 12px; border-bottom: 1px solid var(--line); white-space: nowrap; }
        .ax-table td { padding: 10px 12px; vertical-align: top; border-bottom: 1px solid var(--line); }
        .ax-table tbody tr:hover { background: rgba(255,255,255,0.02); }
        .ax-label { font-size: 12px; font-weight: 600; color: var(--muted); }
        .ax-input { width: 100%; background: #0b0b12; border: 1px solid var(--line); border-radius: 10px; color: var(--ink); font-size: 13px; padding: 8px 12px; transition: border-color .18s, box-shadow .18s; }
        .ax-input:focus { border-color: var(--purple); box-shadow: 0 0 0 3px var(--purple-glow); outline: none; }
        .ax-select { background: #0b0b12; border: 1px solid var(--line); border-radius: 10px; color: var(--ink); font-size: 13px; padding: 8px 12px; width: 100%; }
        .ax-select:focus { border-color: var(--purple); outline: none; box-shadow: 0 0 0 3px var(--purple-glow); }
        .ax-flash { border-radius: 10px; padding: 10px 14px; font-size: 13px; border-left: 3px solid; }
        .ax-flash-success { background: rgba(34,197,94,0.10); color: #86efac; border-color: var(--ok); }
        .ax-flash-error { background: rgba(244,63,94,0.10); color: #fda4af; border-color: var(--crit); }
        .ax-donut { position: relative; width: 96px; height: 96px; }
        .ax-donut svg { width: 100%; height: 100%; transform: rotate(-90deg); }
        .ax-donut-circle { fill: none; stroke: #1f1f2e; stroke-width: 8; stroke-linecap: round; }
        .ax-donut-progress { fill: none; stroke: var(--purple); stroke-width: 8; stroke-linecap: round; stroke-dasharray: 283; stroke-dashoffset: 283; transition: stroke-dashoffset .6s ease; }
        .ax-donut-center { position: absolute; inset: 0; display: grid; place-items: center; }
        .ax-donut-number { font-size: 20px; font-weight: 800; }
        .ax-donut-label { font-size: 11px; color: var(--muted); }
        #alert-stack { position: fixed; top: calc(var(--topbar-h) + 12px); right: 16px; z-index: 45; display: flex; flex-direction: column; gap: 8px; width: min(340px, calc(100vw - 32px)); pointer-events: none; }
        .alert-toast { background: #0e0e14; color: #f3f4f6; border: 1px solid var(--line); border-radius: 10px; padding: 8px 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.35); pointer-events: auto; cursor: pointer; }
        body.ax-sidebar-open #alert-stack { display: none; }
        a:focus-visible, button:focus-visible, select:focus-visible, input:focus-visible { outline: 2px solid var(--purple); outline-offset: 2px; }
        @media (prefers-reduced-motion: reduce) { * { transition: none !important; } }
            .page-title { font-size: 16px; font-weight: 700; letter-spacing: -0.01em; color: var(--ink); }
        .text-muted { color: var(--muted); }

        /* ===== Responsif: topbar lengket, sidebar jadi drawer di bawah 1024px ===== */
        :root { --topbar-h: 4rem; --sidebar-w: 16rem; }
        html { -webkit-text-size-adjust: 100%; scroll-padding-top: calc(var(--topbar-h) + 8px); }
        img, svg, canvas, video { max-width: 100%; }
        .ax-topbar { position: sticky; top: 0; z-index: 40; height: var(--topbar-h); padding-top: env(safe-area-inset-top); box-sizing: content-box; }
        .ax-menu-btn { display: inline-flex; align-items: center; justify-content: center; width: 40px; height: 40px; border-radius: 10px; border: 1px solid var(--line); color: var(--ink); background: transparent; }
        .ax-menu-btn:hover { background: rgba(255,255,255,.04); border-color: rgba(139,92,246,.35); }
        .ax-sidebar-close { display: none; }
        .ax-mobile-backdrop { display: none; }
        @media (max-width: 1023.98px) {
            .ax-sidebar { position: fixed; top: 0; bottom: 0; left: 0; z-index: 60; width: min(18rem, 86vw); height: 100dvh; transform: translateX(-100%); transition: transform .22s ease; padding-top: env(safe-area-inset-top); padding-bottom: env(safe-area-inset-bottom); box-shadow: none; }
            body.ax-sidebar-open .ax-sidebar { transform: translateX(0); box-shadow: 24px 0 60px rgba(0,0,0,.55); }
            .ax-sidebar-close { display: inline-flex; }
            .ax-mobile-backdrop { display: block; position: fixed; inset: 0; z-index: 50; background: rgba(0,0,0,.6); opacity: 0; pointer-events: none; transition: opacity .22s ease; }
            body.ax-sidebar-open .ax-mobile-backdrop { opacity: 1; pointer-events: auto; }
            body.ax-sidebar-open { overflow: hidden; }
        }
        @media (min-width: 1024px) {
            .ax-menu-btn { display: none; }
            .ax-sidebar { position: sticky; top: var(--topbar-h); width: var(--sidebar-w); height: calc(100dvh - var(--topbar-h)); flex-shrink: 0; }
        }
        /* HP: kartu & teks lebih ringkas, input 16px agar iOS tidak zoom otomatis */
        @media (max-width: 639.98px) {
            .ax-stat-value { font-size: 30px; }
            .ax-card { border-radius: 14px; }
            .ax-table th, .ax-table td { padding: 8px 10px; }
            input, select, textarea, .ax-input, .ax-select { font-size: 16px; }
            /* Toast di HP: ringkas, di bawah layar, tidak menutupi header/menu */
            #alert-stack { top: auto; bottom: calc(env(safe-area-inset-bottom) + 12px); left: 8px; right: 8px; width: auto; }
            .alert-toast .text-xs { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
            /* Panel notifikasi selebar layar (sebelumnya 320px & terpotong di kiri) */
            #alert-panel { position: fixed; left: 8px; right: 8px; top: calc(var(--topbar-h) + env(safe-area-inset-top) + 8px); width: auto; max-width: none; margin-top: 0; max-height: 70dvh; }
        }
        @media (min-width: 640px) { .ax-stat-value { font-size: clamp(30px, 3.2vw, 40px); } }
        /* Layar sentuh: target tekan minimal 40px */
        @media (pointer: coarse) {
            .ax-btn, .ax-nav-link, .ax-input, .ax-select { min-height: 40px; }
            .ax-nav-link { padding-top: 10px; padding-bottom: 10px; }
        }
        .ax-table { min-width: 36rem; }
        .ax-sidebar > div { min-height: 0; }
        main > .mb-4, main > .mb-6 { margin-bottom: 0; }
        main > #alert-stack { margin-top: 0; }
        @media (prefers-reduced-motion: reduce) { .ax-sidebar, .ax-mobile-backdrop { transition: none; } }
        .ax-sidebar { overscroll-behavior: contain; }
        .label { font-size: 12px; font-weight: 500; color: var(--muted); }
        .grid > * { min-width: 0; }
    </style>
</head>
<body class="min-h-screen flex flex-col">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[100] ax-btn ax-btn-primary">Lewati ke konten</a>
    <header class="ax-topbar px-3 sm:px-5 flex items-center justify-between gap-2 sm:gap-4 shrink-0">
        <div class="flex items-center gap-2 sm:gap-3 min-w-0">
            <button id="axMenuBtn" type="button" class="ax-menu-btn" aria-label="Buka menu" aria-controls="axSidebar">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
            </button>
            <div class="ax-brand flex items-center gap-2 text-lg sm:text-xl tracking-tight">
                <span class="w-6 h-6 rounded-md bg-purple-500 flex items-center justify-center text-white text-xs font-bold">O</span>
                <span>OVERSEE</span>
            </div>
        </div>
        <div class="hidden sm:flex flex-1 justify-center min-w-0">
            <div class="relative w-full max-w-sm">
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs text-[#6b7280] pointer-events-none opacity-60">🔍</span>
                <input id="axQuickSearch" type="search" placeholder="Cari menu…  (Ctrl+K)" aria-label="Cari menu" autocomplete="off" class="ax-input pl-9 pr-4 py-2 text-sm w-full">
            </div>
        </div>
        <div class="flex items-center gap-2 sm:gap-3 shrink-0">
            <div class="relative">
            <button id="alert-bell" class="ax-btn-ghost p-2.5 relative rounded-lg" aria-label="Notifikasi" title="Notifikasi">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
                <span id="alert-badge" class="absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-red-500 text-[10px] font-bold text-white text-center leading-4 hidden"></span>
            </button>
                <div id="alert-panel" class="ax-card hidden absolute right-0 top-full mt-2 w-80 max-w-[90vw] max-h-96 overflow-y-auto z-50 shadow-2xl">
                    <div class="px-3 py-2 border-b border-[#1a1a2e] flex items-center justify-between gap-3">
                        <span class="ax-panel-title">Notifikasi</span>
                        <label class="flex items-center gap-2 text-xs text-muted cursor-pointer"><input id="toast-toggle" type="checkbox" class="accent-purple-500 w-4 h-4"> Popup kritis</label>
                    </div>
                    <ul id="alert-panel-list"><li class="p-3 text-muted text-sm">Belum ada notifikasi.</li></ul>
                </div>
            </div>
            <div class="ax-badge ax-badge-mute flex items-center gap-2 px-2 py-1" role="status">
                <span id="esp-dot" class="w-2 h-2 rounded-full bg-gray-500" title="Status node" aria-label="Status node"></span>
                <span id="esp-status-text" class="text-[11px] hidden sm:inline">Node siap</span>
            </div>
            <div class="flex items-center gap-2">
                @php $initial = mb_strtoupper(mb_substr(auth()->user()?->name ?? 'A', 0, 1)); @endphp
                <div class="w-8 h-8 shrink-0 rounded-full bg-gradient-to-br from-purple-500 to-violet-600 flex items-center justify-center text-white text-xs font-bold border border-[#2a2a3a]" title="{{ auth()->user()?->name ?? 'Admin' }}" aria-label="Profil">{{ $initial }}</div>
            </div>
        </div>
    </header>
    <div class="ax-mobile-backdrop" aria-hidden="true"></div>
    <div class="flex-1 flex flex-row min-w-0">
        <aside id="axSidebar" class="ax-sidebar surface-sidebar flex flex-col" aria-label="Navigasi utama">
            <div class="flex-1 overflow-y-auto p-5">
                <div class="flex items-center justify-between mb-4 lg:hidden">
                    <span class="ax-panel-title">Menu</span>
                    <button type="button" class="ax-menu-btn ax-sidebar-close" aria-label="Tutup menu" onclick="document.body.classList.remove('ax-sidebar-open')">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 6l12 12M18 6L6 18"></path></svg>
                    </button>
                </div>
                <div class="mb-6">
                    @php $telegramOn = $telegramOn ?? false; $globalCfg = $globalCfg ?? null; @endphp
                    @php $navNodes = \App\Models\Node::orderBy('id')->get(); $navNodeId = \App\Models\Node::currentId(); @endphp
                    @if($navNodes->count())
                        <form method="POST" action="{{ route('nodes.select') }}" class="mb-4">
                            @csrf
                            <label class="ax-label block mb-1.5">Node dipantau</label>
                            <select id="node-select" name="node_id" onchange="this.form.submit()" class="ax-select text-sm">
                                @foreach($navNodes as $n)
                                    <option value="{{ $n->id }}" @selected($n->id === $navNodeId)>{{ $n->name }}{{ $n->is_active ? '' : ' (nonaktif)' }}</option>
                                @endforeach
                            </select>
                        </form>
                    @endif
                    <nav class="space-y-1">
                        @php
                            $navGroups = [
                                'Pantau' => [
                                    ['home', 'home', 'Dashboard', 'M3 12h18l-2 4h-4l-5-5-5 5h-4l-2-4zm9-8v12m-9-4V3m9 15H3m18 0V9'],
                                    ['monitoring.index', 'monitoring.*', 'Monitoring', 'M3 12h4l3-7 4 14 3-7h4'],
                                    ['servers.index', 'servers.*', 'Servers', 'M5 4h14v6H5zM5 14h14v6H5zM8 7h.01M8 17h.01'],
                                    ['map.index', 'map.*', 'Denah', 'M9 4L3 6v14l6-2 6 2 6-2V4l-6 2-6-2zm0 0v14m6-12v14'],
                                ],
                                'Keamanan' => [
                                    ['attack.index', 'attack.*', 'Deteksi Serangan', 'M12 3l8 4v5c0 5-3.5 8.5-8 9-4.5-.5-8-4-8-9V7l8-4zm0 5v4m0 4h.01'],
                                    ['incidents.index', 'incidents.*', 'Incidents', 'M12 3l9 16H3L12 3zm0 6v4m0 3h.01'],
                                    ['devices.index', 'devices.*', 'Devices', 'M5 12.5a10 10 0 0114 0M8.5 16a5 5 0 017 0M12 19.5h.01M2 9a15 15 0 0120 0'],
                                    ['vouchers.index', 'vouchers.*', 'Vouchers', 'M12 7V3M12 7l-6 6M12 7l6 6M12 7h6M12 7v6M18 18a6 6 0 00-6-6V3m0 0H3m0 0v6a6 6 0 006 6m6-6h6a6 6 0 006-6V3m0 0V3m0 0h6a6 6 0 016 6v12a6 6 0 01-6 6H18a6 6 0 01-6-6z'],
                                    ['logs.index', 'logs.*', 'Logs', 'M4 6h16M4 12h16M4 18h10'],
                                ],
                                'Alat' => [
                                    ['search.index', 'search.*', 'Target AP', 'M20 20l-3.5-3.5M11 4a7 7 0 100 14 7 7 0 000-14z'],
                                    ['speed.index', 'speed.*', 'Test Speed', 'M12 4a8 8 0 00-8 8h2a6 6 0 0112 0h2a8 8 0 00-8-8zm0 8l4-4'],
                                    ['qr.generator', 'qr.generator', 'QR Code Generator', 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h3v3h-3zM19 14h2v2h-2zM19 19h2v2h-2z'],
                                ],
                            ];
                        @endphp
                        @foreach($navGroups as $groupLabel => $items)
                            <p class="ax-nav-group-title mb-2 mt-4 first:mt-0">{{ $groupLabel }}</p>
                            @foreach($items as [$routeName, $pattern, $label, $icon])
                                <a href="{{ route($routeName) }}" class="ax-nav-link {{ request()->routeIs($pattern) ? 'active' : '' }}" aria-current="{{ request()->routeIs($pattern) ? 'page' : 'false' }}">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icon }}"></path></svg>
                                    {{ $label }}
                                </a>
                            @endforeach
                        @endforeach
                    </nav>
                </div>
                <div class="pt-4 border-t border-[#1a1a2e] mt-6">
                    @php $me = auth()->user(); $meInitial = mb_strtoupper(mb_substr($me?->name ?? 'A', 0, 1)); @endphp
                    @if($me?->isAdmin())
                        <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 mb-4 rounded-xl p-1 -m-1 hover:bg-white/5" title="Edit profil">
                    @else
                        <div class="flex items-center gap-3 mb-4">
                    @endif
                        <div class="w-8 h-8 shrink-0 rounded-xl bg-gradient-to-br from-purple-500 to-violet-600 flex items-center justify-center text-white text-xs font-bold">{{ $meInitial }}</div>
                        <div class="min-w-0">
                            <div class="text-sm font-bold truncate">{{ $me?->name ?? 'Admin' }}</div>
                            <div class="text-[11px] text-muted truncate">{{ $me?->email ?? '' }}</div>
                        </div>
                    @if($me?->isAdmin())
                        </a>
                    @else
                        </div>
                    @endif
                    <div class="flex flex-wrap gap-2">
                        @if($me?->isAdmin())
                            <a href="{{ route('nodes.index') }}" class="ax-badge {{ $telegramOn ? 'ax-badge-ok' : 'ax-badge-mute' }}" title="{{ $telegramOn ? 'Notifikasi Telegram aktif' : 'Telegram belum diatur di .env' }}">Telegram {{ $telegramOn ? 'aktif' : 'nonaktif' }}</a>
                        @else
                            <span class="ax-badge {{ $telegramOn ? 'ax-badge-ok' : 'ax-badge-mute' }}">Telegram {{ $telegramOn ? 'aktif' : 'nonaktif' }}</span>
                        @endif
                        <span class="ax-badge {{ ($globalCfg ?? null) ? 'ax-badge-ok' : 'ax-badge-warn' }}">{{ ($globalCfg ?? null) ? 'Terkonfigurasi' : 'Menunggu konfigurasi' }}</span>
                    </div>
                    <form method="POST" action="{{ route('logout') }}" class="mt-4">
                        @csrf
                        <button type="submit" class="ax-btn ax-btn-ghost w-full text-xs">Keluar</button>
                    </form>
                </div>
            </div>
        </aside>
        <main id="main" class="flex-1 min-w-0 p-4 sm:p-5 lg:p-6 relative space-y-4">
            @if(session('success'))
                <div class="ax-flash ax-flash-success mb-4">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="ax-flash ax-flash-error mb-4">{{ $errors->first() }}</div>
            @endif
            @yield('content')
            <div id="alert-stack" aria-live="polite"></div>
        </main>
    </div>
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
            let history = []; try { history = JSON.parse(sessionStorage.getItem('wids_alert_history') || '[]'); } catch (e) {}
            const openToasts = new Map();
            function setBadge() {
                if (unread > 0) { badge.textContent = unread > 99 ? '99+' : String(unread); badge.classList.remove('hidden'); } else { badge.classList.add('hidden'); }
            }
            function labelFor(alert) {
                return (alert.node ? alert.node + ' · ' : '') + (CATEGORY_LABEL[alert.category] || alert.category) + (alert.severity === 'CRITICAL' ? ' · Kritis' : ' · Peringatan');
            }
            function renderPanel() {
                if (!history.length) { if (panelList) panelList.innerHTML = '<li class="p-3 text-muted text-sm">Belum ada notifikasi.</li>'; return; }
                if (!panelList) return;
                panelList.replaceChildren(...history.slice(0, 30).map(a => {
                    const li = document.createElement('li'); li.className = 'p-3 border-b border-[#1a1a2e] last:border-0';
                    const row = document.createElement('div'); row.className = 'flex items-center justify-between gap-2';
                    const title = document.createElement('span'); title.className = 'font-semibold text-sm ' + (a.severity === 'CRITICAL' ? 'text-red-400' : 'text-yellow-300'); title.textContent = labelFor(a);
                    const tm = document.createElement('span'); tm.className = 'text-xs text-muted'; tm.textContent = a.time;
                    row.append(title, tm);
                    const det = document.createElement('div'); det.className = 'text-muted text-sm mt-0.5'; det.textContent = a.details + (a.source_mac ? ' · ' + a.source_mac : '');
                    li.append(row, det); return li;
                }));
            }
            function pushHistory(a) {
                history.unshift(a); history = history.slice(0, 50); unread += 1; setBadge();
                try { sessionStorage.setItem('wids_alert_history', JSON.stringify(history)); } catch (e) {}
                renderPanel();
            }
            function dismiss(el) { if (el && el.parentNode) el.parentNode.removeChild(el); }
            function trimToasts() { while (stack && stack.children.length > MAX_TOASTS) { const oldest = stack.firstElementChild; for (const [key, v] of openToasts) if (v.el === oldest) openToasts.delete(key); dismiss(oldest); } }
            function showToast(alert) {
                if (!stack) return; const existing = openToasts.get(alert.category);
                if (existing) { existing.count += 1; existing.label.textContent = labelFor(alert) + (existing.count > 1 ? ` · ×${existing.count}` : ''); existing.timeEl.textContent = alert.time; existing.detailEl.textContent = alert.details + (alert.source_mac ? ' · ' + alert.source_mac : ''); clearTimeout(existing.timer); existing.timer = setTimeout(() => { openToasts.delete(alert.category); dismiss(existing.el); }, COALESCE_WINDOW_MS); return; }
                const el = document.createElement('div'); el.className = 'alert-toast ' + (alert.severity === 'CRITICAL' ? 'border-red-500/30' : 'border-yellow-500/30'); el.setAttribute('role', 'alert'); el.addEventListener('click', () => dismiss(el));
                const sev = document.createElement('span'); sev.className = 'inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-xs font-bold border ' + (alert.severity === 'CRITICAL' ? 'border-red-500 text-red-300 bg-red-500/10' : 'border-yellow-500 text-yellow-300 bg-yellow-500/10'); sev.textContent = alert.severity === 'CRITICAL' ? 'Kritis' : 'Peringatan';
                const title = document.createElement('div'); title.className = 'font-semibold text-sm mt-0.5'; title.textContent = labelFor(alert);
                const detail = document.createElement('div'); detail.className = 'text-xs text-muted mt-0.5'; detail.textContent = alert.details + (alert.source_mac ? ' · ' + alert.source_mac : '');
                const time = document.createElement('div'); time.className = 'text-[10px] text-muted mt-1'; time.textContent = alert.time;
                el.append(sev, title, detail, time); stack.appendChild(el); trimToasts();
                openToasts.set(alert.category, { el, count: 1, label: title, timeEl: time, detailEl: detail, timer: setTimeout(() => { openToasts.delete(alert.category); dismiss(el); }, COALESCE_WINDOW_MS) });
            }
            const TOAST_COOLDOWN_MS = 60000; const lastToastAt = {};
            function toastsOn() { try { return localStorage.getItem('wids_toast_off') !== '1'; } catch (e) { return true; } }
            function maybeToast(a) {
                if (!toastsOn() || a.severity !== 'CRITICAL') return;
                const now = Date.now();
                if (now - (lastToastAt[a.category] || 0) < TOAST_COOLDOWN_MS) return;
                lastToastAt[a.category] = now; showToast(a);
            }
            const toastToggle = document.getElementById('toast-toggle');
            if (toastToggle) {
                toastToggle.checked = toastsOn();
                toastToggle.addEventListener('change', () => { try { localStorage.setItem('wids_toast_off', toastToggle.checked ? '0' : '1'); } catch (e) {} if (!toastToggle.checked && stack) stack.replaceChildren(); });
            }
            function pollAlerts() {
                try { fetch('/api/alerts/latest' + (lastId ? '?after_id=' + lastId : ''), { headers: { 'Accept': 'application/json' } }).then(res => res.json()).then(json => { if (!Array.isArray(json.alerts)) return; if (!firstRun) { json.alerts.forEach(a => { if (HIDDEN_CATEGORIES.includes(a.category)) return; pushHistory(a); maybeToast(a); }); } firstRun = false; if (json.last_id) { lastId = json.last_id; sessionStorage.setItem('wids_last_alert_id', lastId); } }).catch(() => {}); } catch (e) {}
            }
            if (bell && panel) bell.addEventListener('click', () => { const isOpen = !panel.classList.contains('hidden'); panel.classList.toggle('hidden'); bell.setAttribute('aria-expanded', String(!isOpen)); if (!isOpen) { unread = 0; sessionStorage.setItem('wids_unread_count', 0); setBadge(); } });
            document.addEventListener('click', (e) => { if (panel && bell && !panel.contains(e.target) && e.target !== bell && !bell.contains(e.target)) { panel.classList.add('hidden'); bell.setAttribute('aria-expanded', 'false'); } });
            const espDot = document.getElementById('esp-dot'); const espText = document.getElementById('esp-status-text');
            function humanDuration(sec) { if (sec < 60) return Math.floor(sec) + ' detik lalu'; if (sec < 3600) return Math.floor(sec / 60) + ' menit lalu'; if (sec < 86400) return Math.floor(sec / 3600) + ' jam lalu'; return Math.floor(sec / 86400) + ' hari lalu'; }
            async function pollEspHealth() {
                try { const res = await fetch('/api/wifi-sensing/health'); const j = await res.json(); if (!j.last_seen_at) { espDot.className = 'w-2 h-2 rounded-full bg-gray-500'; espDot.title = 'Belum pernah menerima data'; if (espText) espText.textContent = 'Belum ada data masuk'; return; } if (j.online) { espDot.className = 'w-2 h-2 rounded-full bg-emerald-500'; espDot.title = 'Node online · ' + j.last_seen_text; if (espText) espText.textContent = 'Online · data langsung'; } else { espDot.className = 'w-2 h-2 rounded-full bg-red-500'; espDot.title = 'Node offline · ' + j.last_seen_text; if (espText) espText.textContent = 'Offline · ' + humanDuration(j.silent_seconds); } } catch (e) { espDot.className = 'w-2 h-2 rounded-full bg-gray-500'; if (espText) espText.textContent = 'Server tidak terjangkau'; }
            }
            renderPanel(); setBadge();
            pollEspHealth(); setInterval(pollEspHealth, 5000); pollAlerts(); setInterval(pollAlerts, 3000);
        })();
    </script>
    <script>
        (function () {
            const t = document.getElementById('axMenuBtn'); if (!t) return;
            const body = document.body;
            const setOpen = o => { body.classList.toggle('ax-sidebar-open', o); t.setAttribute('aria-expanded', String(o)); t.setAttribute('aria-label', o ? 'Tutup menu' : 'Buka menu'); };
            t.addEventListener('click', () => setOpen(!body.classList.contains('ax-sidebar-open')));
            document.querySelector('.ax-mobile-backdrop')?.addEventListener('click', () => setOpen(false));
            document.querySelectorAll('#axSidebar a').forEach(a => a.addEventListener('click', () => setOpen(false)));
            document.addEventListener('keydown', e => { if (e.key === 'Escape') setOpen(false); });
            window.matchMedia('(min-width: 1024px)').addEventListener('change', e => { if (e.matches) setOpen(false); });
            setOpen(false);
        })();
    </script>
    @stack('scripts')
    <script src="{{ asset('js/axen-ui.js') }}" defer></script>
</body>
</html>
