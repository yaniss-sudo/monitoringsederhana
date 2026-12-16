<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0f0f10">
    <meta name="color-scheme" content="dark">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — AXEN</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/oversee-layout.css') }}">
    @stack('styles')
    <script type="importmap">
    {
        "imports": {
            "three": "https://cdn.jsdelivr.net/npm/three@0.170.0/build/three.module.js",
            "three/addons/": "https://cdn.jsdelivr.net/npm/three@0.170.0/examples/jsm/"
        }
    }
    </script>
    <link rel="stylesheet" href="{{ asset('css/oversee-fx.css') }}">
    <script src="{{ asset('js/oversee-fx.js') }}" defer></script>
    <link rel="stylesheet" href="{{ asset('css/axen-motion.css') }}">
    <link rel="stylesheet" href="{{ asset('css/axen-matte.css') }}">
</head>
<body class="min-h-screen flex flex-col">
    @php
        $isAdmin = auth()->user()?->isAdmin();
        $pendingCashiers = $isAdmin
            ? \App\Models\Cashier::where('status', 'pending')->latest()->get()
            : collect();
        $pendingCashierCount = $pendingCashiers->count();
    @endphp

    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[100] ax-btn ax-btn-primary">Lewati ke konten</a>

    <header class="ax-topbar px-3 sm:px-5 flex items-center justify-between gap-2 sm:gap-4 shrink-0">
        <div class="flex items-center gap-2 sm:gap-3 min-w-0">
            <button id="axMenuBtn" type="button" class="ax-menu-btn" aria-label="Buka menu" aria-controls="axSidebar">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
            </button>
            <div class="ax-brand flex items-center gap-2 text-lg sm:text-xl tracking-tight">
                <span class="w-6 h-6 rounded-md bg-orange-500 flex items-center justify-center text-white text-xs font-bold">A</span>
                <span>AXEN</span>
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
                    <span id="alert-badge" class="absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-red-500 text-[10px] font-bold text-white text-center leading-4 {{ $pendingCashierCount > 0 ? '' : 'hidden' }}">
                        {{ $pendingCashierCount > 0 ? $pendingCashierCount : '' }}
                    </span>
                </button>
                <div id="alert-panel" class="ax-card hidden absolute right-0 top-full mt-2 w-80 max-w-[90vw] max-h-96 overflow-y-auto z-50 shadow-2xl">
                    <div class="px-3 py-2 border-b border-[#29292d] flex items-center justify-between gap-3">
                        <span class="ax-panel-title">Notifikasi</span>
                        <label class="flex items-center gap-2 text-xs text-muted cursor-pointer"><input id="toast-toggle" type="checkbox" class="accent-orange-500 w-4 h-4"> Popup kritis</label>
                    </div>

                    @if($isAdmin && $pendingCashierCount > 0)
                        <div class="border-b border-[#29292d] bg-amber-500/5">
                            <div class="px-3 py-1.5 text-[11px] font-semibold text-amber-400 uppercase tracking-wider">
                                Pendaftaran Kasir ({{ $pendingCashierCount }})
                            </div>
                            @foreach($pendingCashiers as $pc)
                                <a href="{{ route('cashiers.index', ['status' => 'pending']) }}" class="block px-3 py-2 hover:bg-white/5 transition border-t border-[#29292d]/60">
                                    <div class="text-xs font-semibold text-white">{{ $pc->name }}</div>
                                    <div class="text-[11px] text-neutral-400">Menunggu verifikasi &amp; penempatan node</div>
                                </a>
                            @endforeach
                        </div>
                    @endif

                    <ul id="alert-panel-list">
                        @if($pendingCashierCount === 0)
                            <li class="p-3 text-muted text-sm">Belum ada notifikasi.</li>
                        @endif
                    </ul>
                </div>
            </div>
            <div class="ax-badge ax-badge-mute flex items-center gap-2 px-2 py-1" role="status">
                <span id="esp-dot" class="w-2 h-2 rounded-full bg-gray-500" title="Status node" aria-label="Status node"></span>
                <span id="esp-status-text" class="text-[11px] hidden sm:inline">Node siap</span>
            </div>
            <div class="flex items-center gap-2">
                @php $initial = mb_strtoupper(mb_substr(auth()->user()?->name ?? 'A', 0, 1)); @endphp
                <div class="w-8 h-8 shrink-0 rounded-full bg-gradient-to-br from-orange-500 to-orange-600 flex items-center justify-center text-white text-xs font-bold border border-[#4a2f1e]" title="{{ auth()->user()?->name ?? 'Admin' }}" aria-label="Profil">{{ $initial }}</div>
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
                                    ['home', 'home', 'Dashboard', 'M3 12h18l-2 4h-4l-5-5-5 5h-4l-2-4zm9-8v12m-9-4V3m9 15H3m18 0V9', 0],
                                    ['monitoring.index', 'monitoring.*', 'Monitoring', 'M3 12h4l3-7 4 14 3-7h4', 0],
                                    ['servers.index', 'servers.*', 'Servers', 'M5 4h14v6H5zM5 14h14v6H5zM8 7h.01M8 17h.01', 0],
                                    ['map.index', 'map.*', 'Denah', 'M9 4L3 6v14l6-2 6 2 6-2V4l-6 2-6-2zm0 0v14m6-12v14', 0],
                                ],
                                'Keamanan' => [
                                    ['attack.index', 'attack.*', 'Deteksi Serangan', 'M12 3l8 4v5c0 5-3.5 8.5-8 9-4.5-.5-8-4-8-9V7l8-4zm0 5v4m0 4h.01', 0],
                                    ['incidents.index', 'incidents.*', 'Incidents', 'M12 3l9 16H3L12 3zm0 6v4m0 3h.01', 0],
                                    ['devices.index', 'devices.*', 'Devices', 'M5 12.5a10 10 0 0114 0M8.5 16a5 5 0 017 0M12 19.5h.01M2 9a15 15 0 0120 0', 0],
                                    ['vouchers.index', 'vouchers.*', 'Vouchers', 'M12 7V3M12 7l-6 6M12 7l6 6M12 7h6M12 7v6M18 18a6 6 0 00-6-6V3m0 0H3m0 0v6a6 6 0 006 6m6-6h6a6 6 0 006-6V3m0 0V3m0 0h6a6 6 0 016 6v12a6 6 0 01-6 6H18a6 6 0 01-6-6z', 0],
                                    ['logs.index', 'logs.*', 'Logs', 'M4 6h16M4 12h16M4 18h10', 0],
                                ],
                                'Alat' => [
                                    ['search.index', 'search.*', 'Target AP', 'M20 20l-3.5-3.5M11 4a7 7 0 100 14 7 7 0 000-14z', 0],
                                    ['speed.index', 'speed.*', 'Test Speed', 'M12 4a8 8 0 00-8 8h2a6 6 0 0112 0h2a8 8 0 00-8-8zm0 8l4-4', 0],
                                    ['qr.generator', 'qr.generator', 'QR Code Generator', 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h3v3h-3zM19 14h2v2h-2zM19 19h2v2h-2z', 0],
                                ],
                            ];

                            if ($isAdmin) {
                                $navGroups['wids-shop'] = [
                                    ['shop.admins.index', 'shop.admins.*', 'Admin Pengelola', 'M16 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2M8.5 7a4 4 0 100 8 4 4 0 000-8zM20 8v6M23 11h-6', 0],
                                    ['cashiers.index', 'cashiers.*', 'Mitra Kasir', 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z', $pendingCashierCount],
                                    ['shop.invoices.index', 'shop.invoices.*', 'Semua Nota', 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 0],
                                ];
                            }
                        @endphp
                        @foreach($navGroups as $groupLabel => $items)
                            <p class="ax-nav-group-title mb-2 mt-4 first:mt-0">{{ $groupLabel }}</p>
                            @foreach($items as [$routeName, $pattern, $label, $icon, $badgeCnt])
                                <a href="{{ route($routeName) }}" class="ax-nav-link {{ request()->routeIs($pattern) ? 'active' : '' }}" aria-current="{{ request()->routeIs($pattern) ? 'page' : 'false' }}">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icon }}"></path></svg>
                                    <span class="flex-1">{{ $label }}</span>
                                    @if(($badgeCnt ?? 0) > 0)
                                        <span class="ml-auto px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-amber-500/20 text-amber-400 border border-amber-500/40">
                                            {{ $badgeCnt }}
                                        </span>
                                    @endif
                                </a>
                            @endforeach
                        @endforeach
                    </nav>
                </div>
                <div class="pt-4 border-t border-[#29292d] mt-6">
                    @php $me = auth()->user(); $meInitial = mb_strtoupper(mb_substr($me?->name ?? 'A', 0, 1)); @endphp
                    @if($me?->isAdmin())
                        <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 mb-4 rounded-xl p-1 -m-1 hover:bg-white/5" title="Edit profil">
                    @else
                        <div class="flex items-center gap-3 mb-4">
                    @endif
                        <div class="w-8 h-8 shrink-0 rounded-xl bg-gradient-to-br from-orange-500 to-orange-600 flex items-center justify-center text-white text-xs font-bold">{{ $meInitial }}</div>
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

    <script src="{{ asset('js/oversee-layout.js') }}" defer></script>
    <script src="{{ asset('js/axen-motion.js') }}" defer></script>
    @stack('scripts')
    <script src="{{ asset('js/axen-ui.js') }}" defer></script>
</body>
</html>
