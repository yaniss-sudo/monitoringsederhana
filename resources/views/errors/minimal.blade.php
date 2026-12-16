@php
    $rawCode = trim((string) $__env->yieldContent('code', '404'));
    $d1 = substr($rawCode, 0, 1) ?: '4';
    $d2 = substr($rawCode, 1, 1) ?: '0';
    $d3 = substr($rawCode, 2, 1) ?: '4';

    $rawTitle = trim((string) $__env->yieldContent('title', 'Terjadi Kesalahan'));
    $words = explode(' ', $rawTitle);
    $firstWord = array_shift($words);
    $restTitle = implode(' ', $words);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $rawCode }} — {{ $rawTitle }} | AXEN</title>
    <link rel="stylesheet" href="{{ asset('css/axen-error.css') }}">
</head>
<body>
    <canvas id="particleCanvas"></canvas>

    <header class="topbar">
        <a href="{{ url('/') }}" class="brand">
            <span class="brand-dot"></span>
            <span>AXEN SYSTEM</span>
        </a>
        <span class="env-tag">WIDS &amp; VOUCHER ENGINE</span>
    </header>

    <main class="hero">
        <!-- Ilustrasi Router & Status Jaringan Gelap -->
        <div class="visual-side">
            <div class="illustration-wrap">
                <svg viewBox="0 0 420 320" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <linearGradient id="goldGrad" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0%" stop-color="#facc15"/>
                            <stop offset="100%" stop-color="#b45309"/>
                        </linearGradient>
                        <linearGradient id="darkPanel" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#18181b"/>
                            <stop offset="100%" stop-color="#0c0c0e"/>
                        </linearGradient>
                    </defs>

                    <ellipse cx="205" cy="242" rx="145" ry="38" stroke="rgba(234,179,8,0.12)" stroke-width="1.5"/>
                    <ellipse cx="205" cy="238" rx="108" ry="26" fill="#0d0d0f" stroke="url(#goldGrad)" stroke-width="1.8"/>

                    <!-- Ikon Sinyal Wi-Fi Emas -->
                    <g transform="translate(52, 56) rotate(-14)">
                        <path d="M12 36C24 25 42 25 54 36" stroke="url(#goldGrad)" stroke-width="4" stroke-linecap="round"/>
                        <path d="M4 25C22 9 44 9 62 25" stroke="url(#goldGrad)" stroke-width="4" stroke-linecap="round"/>
                        <path d="M21 46C27 41 39 41 45 46" stroke="url(#goldGrad)" stroke-width="4" stroke-linecap="round"/>
                        <circle cx="33" cy="54" r="3.5" fill="#eab308"/>
                    </g>

                    <!-- Bola Dekorasi Gelap -->
                    <circle cx="72" cy="166" r="14" fill="#121215" stroke="rgba(255,255,255,0.06)"/>
                    <circle cx="318" cy="252" r="16" fill="#121215" stroke="rgba(255,255,255,0.06)"/>

                    <!-- Awan Terputus -->
                    <g transform="translate(310, 74) rotate(8)">
                        <path d="M18 36H48C55.7 36 62 29.7 62 22C62 14.8 56.5 8.9 49.5 8.1C46.8 3.3 41.7 0 35.8 0C27.9 0 21.4 5.9 20.5 13.6C19.7 13.3 18.9 13.2 18 13.2C11.4 13.2 6 18.6 6 25.2C6 31.8 11.4 36 18 36Z" fill="#151518" stroke="rgba(255,255,255,0.07)"/>
                        <path d="M30 18L38 26M38 18L30 26" stroke="#6b7280" stroke-width="2.5" stroke-linecap="round"/>
                    </g>

                    <!-- Base Router / Gateway -->
                    <rect x="122" y="182" width="166" height="44" rx="12" fill="url(#darkPanel)" stroke="rgba(255,255,255,0.08)" stroke-width="1.5"/>
                    <rect x="136" y="198" width="14" height="10" rx="2" fill="#050506"/>
                    <circle cx="164" cy="203" r="3" fill="#eab308"/>
                    <circle cx="176" cy="203" r="3" fill="#eab308"/>
                    <circle cx="188" cy="203" r="3" fill="#22c55e"/>

                    <!-- Browser Window Error -->
                    <g transform="translate(132, 64) rotate(5)">
                        <rect x="0" y="0" width="154" height="118" rx="14" fill="url(#darkPanel)" stroke="rgba(255,255,255,0.1)" stroke-width="1.5"/>
                        <circle cx="18" cy="16" r="4" fill="#ef4444"/>
                        <circle cx="31" cy="16" r="4" fill="#eab308"/>
                        <circle cx="44" cy="16" r="4" fill="#22c55e"/>
                        <line x1="0" y1="30" x2="154" y2="30" stroke="rgba(255,255,255,0.06)"/>

                        <rect x="52" y="44" width="50" height="58" rx="8" fill="#121215" stroke="#4b5563" stroke-width="2"/>
                        <path d="M66 64L72 70M72 64L66 70" stroke="#6b7280" stroke-width="2.2" stroke-linecap="round"/>
                        <path d="M82 64L88 70M88 64L82 70" stroke="#6b7280" stroke-width="2.2" stroke-linecap="round"/>
                        <path d="M68 86C72 80 82 80 86 86" stroke="#6b7280" stroke-width="2.2" stroke-linecap="round"/>
                    </g>

                    <!-- Segitiga Peringatan Kuning -->
                    <g transform="translate(244, 146) rotate(8)">
                        <path d="M32 4L60 52C62 55.5 59.5 60 55.5 60H8.5C4.5 60 2 55.5 4 52L32 4Z" fill="url(#goldGrad)"/>
                        <rect x="29.5" y="21" width="5" height="20" rx="2.5" fill="#09090b"/>
                        <circle cx="32" cy="49" r="3" fill="#09090b"/>
                    </g>
                </svg>
            </div>
        </div>

        <!-- Konten Teks & CTA Dinamis -->
        <div class="content-side">
            <div class="code-wrap">
                <span class="digit-silver">{{ $d1 }}</span>
                <span class="digit-gold-wrap">
                    <span class="digit-gold">{{ $d2 }}</span>
                    <span class="orbit-slash"></span>
                </span>
                <span class="digit-silver">{{ $d3 }}</span>
            </div>

            <h1 class="title">
                {{ $firstWord }}
                @if($restTitle !== '')
                    <span>{{ $restTitle }}</span>
                @endif
            </h1>

            <p class="message">@yield('message')</p>

            <div class="actions">
                <a href="{{ url('/') }}" class="btn btn-gold">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                        <polyline points="9 22 9 12 15 12 15 22"/>
                    </svg>
                    <span>Kembali ke Dashboard</span>
                </a>

                <button type="button" onclick="window.location.reload()" class="btn btn-dark">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="23 4 23 10 17 10"/>
                        <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
                    </svg>
                    <span>Coba Lagi</span>
                </button>
            </div>
        </div>
    </main>

    <!-- Status Bar Bawah -->
    <footer class="status-bar">
        <div class="status-left">
            <div class="pulse-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
                </svg>
            </div>
            <div>
                <div class="status-label">Status Sistem</div>
                <div class="status-value">
                    <span class="green-dot"></span>
                    <span>Semua layanan WIDS &amp; Voucher berjalan normal</span>
                </div>
            </div>
        </div>

        <div class="status-divider"></div>

        <div class="status-right">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 18v-6a9 9 0 0 1 18 0v6"/>
                <path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/>
            </svg>
            <span>Jika masalah berlanjut, hubungi administrator AXEN.</span>
        </div>
    </footer>

    <script src="{{ asset('js/axen-error.js') }}"></script>
</body>
</html>
