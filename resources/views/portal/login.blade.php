<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#060e20">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <title>Login Voucher — AXEN</title>
    <link rel="stylesheet" href="{{ asset('css/portal-login.css') }}">
    <script type="importmap">
    {
        "imports": {
            "three": "https://cdn.jsdelivr.net/npm/three@0.170.0/build/three.module.js"
        }
    }
    </script>
    <link rel="stylesheet" href="{{ asset('css/oversee-fx.css') }}">
    <script src="{{ asset('js/oversee-fx.js') }}" defer></script>
</head>
<body>
    <div id="portal-3d-bg" class="portal-3d-bg" aria-hidden="true"></div>

    <header class="topbar">
        <div class="brand" aria-label="AXEN">
            <svg class="brand-mark" viewBox="0 0 48 48" fill="none" aria-hidden="true">
                <path d="M5 17.5C15.8 7.9 32.2 7.9 43 17.5M11.5 24C18.6 17.7 29.4 17.7 36.5 24M18 30.5C21.5 27.4 26.5 27.4 30 30.5" stroke="currentColor" stroke-width="4.2" stroke-linecap="round"/>
                <circle cx="24" cy="37" r="3.5" fill="currentColor"/>
            </svg>
            <div class="brand-name">AXEN</div>
        </div>
    </header>

    <main>
        <section class="login-card" aria-labelledby="page-title">
            <div class="hero-icon" aria-hidden="true">
                <svg viewBox="0 0 80 80" fill="none">
                    <path d="M7 27C25.2 10.9 54.8 10.9 73 27M17 39C30 27.5 50 27.5 63 39M27 51C34.4 44.4 45.6 44.4 53 51" stroke="currentColor" stroke-width="8" stroke-linecap="round"/>
                    <circle cx="40" cy="64" r="6" fill="currentColor"/>
                </svg>
            </div>
            <h1 id="page-title">Selamat Datang!</h1>
            <p class="subtitle">Masukkan kode voucher untuk mengakses internet melalui jaringan <strong>{{ $ssid ?? 'WiFi Hotspot' }}</strong>.</p>
            <div class="rule"></div>

            @if($warning)
                <div class="feedback" role="alert">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 8v5m0 3h.01"/></svg>
                    <span>{{ $warning }}</span>
                </div>
            @endif

            @if($errors->has('code'))
                <div class="feedback" role="alert">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 8v5m0 3h.01"/></svg>
                    <span>{{ $errors->first('code') }}</span>
                </div>
            @endif
            @if($errors->has('mac_address'))
                <div class="feedback" role="alert">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 8v5m0 3h.01"/></svg>
                    <span>{{ $errors->first('mac_address') }}</span>
                </div>
            @endif

            <form class="form" id="voucherForm" method="POST" action="{{ route('portal.process') }}" novalidate>
                @csrf
                <input type="hidden" name="mac_address" value="{{ $mac ?? '' }}">
                <label class="field-label" for="voucherCode">Kode Voucher</label>
                <div class="input-wrap" id="inputWrap">
                    <span class="input-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3.5 8.5 15 3.8l5.5 13.7-11.5 4.7L3.5 8.5Z"/><path d="m7 7.1 1.3 3.2m2.3-4.4 1.3 3.2m2.3-4.4 1.3 3.2M6.4 14.2l8.8-3.6"/><path d="M17.5 15.5h.01"/></svg>
                    </span>
                    <input
                        class="voucher-input"
                        id="voucherCode"
                        type="text"
                        name="code"
                        placeholder="Contoh: ABC12345"
                        maxlength="16"
                        minlength="1"
                        required
                        autocomplete="off"
                        autocapitalize="characters"
                        autocorrect="off"
                        spellcheck="false"
                        aria-describedby="codeHint codeError"
                        value="{{ old('code') }}"
                    >
                    <button class="clear-button" id="clearCode" type="button" aria-label="Hapus kode voucher" title="Hapus kode">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m18 6-12 12M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="field-meta">
                    <span id="codeHint">Masukkan kode sesuai voucher yang kamu miliki.</span>
                    <span class="counter" id="codeCounter">0/16</span>
                </div>
                <div class="feedback" id="codeError" role="alert" hidden>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 8v5m0 3h.01"/></svg>
                    <span id="codeErrorText">Masukkan kode voucher terlebih dahulu.</span>
                </div>

                <button class="submit-button" id="submitButton" type="submit">
                    <svg id="submitIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/><path d="M3 5v14" opacity=".0"/></svg>
                    <span id="submitText">Hubungkan Internet</span>
                </button>
            </form>

            <div class="notice" role="note">
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm.9 15.2h-1.8v-6h1.8v6Zm0-7.6h-1.8V7.8h1.8v1.8Z"/></svg>
                <span>Pastikan kode voucher yang kamu masukkan sudah benar. Setiap voucher hanya dapat digunakan sesuai ketentuan jaringan.</span>
            </div>
        </section>

        <section class="features" aria-label="Keunggulan layanan">
            <div class="feature">
                <svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 3 27 7v8c0 7-4.8 11.8-11 14-6.2-2.2-11-7-11-14V7l11-4Z"/><path d="m10.5 16 3.5 3.5 7-7"/></svg>
                <span><strong>Akses Aman</strong>&amp; Terpercaya</span>
            </div>
            <div class="feature">
                <svg viewBox="0 0 32 32" fill="currentColor" aria-hidden="true"><path d="M18.2 2 6 17h8l-1.2 13L26 13h-8l.2-11Z"/></svg>
                <span><strong>Koneksi Stabil</strong>&amp; Cepat</span>
            </div>
            <div class="feature">
                <svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 17v-3a11 11 0 0 1 22 0v3"/><rect x="3" y="15" width="5" height="9" rx="2"/><rect x="24" y="15" width="5" height="9" rx="2"/><path d="M26 24c0 3-3 4-7 4h-2"/><path d="M14 28h3"/></svg>
                <span><strong>Butuh Bantuan?</strong>Hubungi Admin</span>
            </div>
        </section>
    </main>

    <footer>
        <div class="powered">Powered by AXEN</div>
        <div class="footer-brand">SECURE NETWORK ACCESS</div>
    </footer>

    <script src="{{ asset('js/portal-login.js') }}" defer></script>
    <script type="module" src="{{ asset('js/portal-login-3d.js') }}"></script>
</body>
</html>
