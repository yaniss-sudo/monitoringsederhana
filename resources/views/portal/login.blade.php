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
    <style>
        :root {
            color-scheme: light;
            --navy: #102b59;
            --navy-deep: #0b1d3e;
            --blue: #2161c5;
            --blue-hover: #174fa9;
            --ink: #172b50;
            --muted: #64748b;
            --line: #d7e1f0;
            --surface: #ffffff;
            --danger: #b42335;
            --danger-bg: #fff1f2;
            --success: #16834a;
        }

        * { box-sizing: border-box; }
        html { min-height: 100%; }
        body {
            min-height: 100vh;
            margin: 0;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: var(--ink);
            background: #f4f7fd;
            -webkit-font-smoothing: antialiased;
        }

        .topbar {
            position: relative;
            min-height: 178px;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding: 34px 20px 72px;
            overflow: hidden;
            color: #fff;
            background: linear-gradient(118deg, #173d7a 0%, #102b59 48%, #0b1c3b 100%);
            isolation: isolate;
        }
        .topbar::before, .topbar::after {
            content: "";
            position: absolute;
            z-index: -1;
            pointer-events: none;
            border: 1px solid rgba(142, 183, 255, .12);
            border-radius: 50%;
        }
        .topbar::before { width: 620px; height: 250px; top: -190px; left: -170px; box-shadow: 0 0 0 28px rgba(255,255,255,.025), 0 0 0 58px rgba(255,255,255,.025); }
        .topbar::after { width: 520px; height: 230px; top: -185px; right: -170px; box-shadow: 0 0 0 30px rgba(255,255,255,.025); }
        .brand { display: inline-flex; align-items: center; gap: 12px; position: relative; z-index: 1; }
        .brand-mark { width: 43px; height: 43px; color: #75aaff; }
        .brand-name { font-size: 25px; line-height: 1; font-weight: 750; letter-spacing: -.8px; }
        .brand-name span { color: #a9c9ff; font-weight: 450; }

        main {
            width: min(100% - 32px, 710px);
            margin: -28px auto 0;
            position: relative;
            z-index: 2;
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .login-card {
            width: 100%;
            max-width: 620px;
            padding: 40px 48px 34px;
            border: 1px solid rgba(255,255,255,.9);
            border-radius: 20px;
            background: rgba(255,255,255,.98);
            box-shadow: 0 22px 60px rgba(30, 64, 120, .13), 0 3px 12px rgba(30,64,120,.05);
            text-align: center;
        }
        .hero-icon {
            width: 76px;
            height: 76px;
            display: grid;
            place-items: center;
            margin: 0 auto 16px;
            color: var(--blue);
        }
        .hero-icon svg { width: 100%; height: 100%; }
        h1 { margin: 0; color: #132747; font-size: clamp(27px, 5vw, 36px); line-height: 1.2; letter-spacing: -1.15px; font-weight: 780; }
        .subtitle { max-width: 390px; margin: 11px auto 24px; color: #52627c; font-size: 16px; line-height: 1.55; }
        .rule { height: 1px; margin: 0 0 28px; background: linear-gradient(90deg, transparent, #dce5f1 12%, #dce5f1 88%, transparent); }

        .form { text-align: left; }
        .field-label { display: block; margin: 0 0 10px; color: #1c3154; font-size: 15px; font-weight: 700; }
        .input-wrap {
            min-height: 62px;
            display: flex;
            align-items: center;
            border: 1.5px solid #cbd8eb;
            border-radius: 13px;
            background: #fff;
            transition: border-color .18s ease, box-shadow .18s ease;
        }
        .input-wrap:focus-within { border-color: #3978d5; box-shadow: 0 0 0 4px rgba(45, 111, 207, .11); }
        .input-icon { width: 62px; min-width: 62px; display: grid; place-items: center; color: #63738e; border-right: 1px solid #e0e7f1; }
        .input-icon svg { width: 23px; height: 23px; }
        .voucher-input {
            width: 100%; min-width: 0; height: 59px; padding: 0 14px;
            border: 0; outline: 0; background: transparent; color: #172b50;
            font: inherit; font-size: 18px; font-weight: 650; letter-spacing: 1.5px;
            text-transform: uppercase;
        }
        .voucher-input::placeholder { color: #8b98ad; font-weight: 450; letter-spacing: 0; }
        .clear-button {
            width: 42px; height: 42px; flex: 0 0 42px; margin-right: 8px;
            display: grid; place-items: center; border: 0; border-radius: 9px;
            color: #74839a; background: transparent; cursor: pointer;
            opacity: 0; pointer-events: none; transition: background .18s, opacity .18s;
        }
        .clear-button.visible { opacity: 1; pointer-events: auto; }
        .clear-button:hover { background: #edf3fb; color: #244e8c; }
        .clear-button svg { width: 18px; height: 18px; }
        .field-meta { min-height: 21px; display: flex; justify-content: space-between; gap: 12px; margin: 7px 2px 0; color: #8995a8; font-size: 11px; }
        .field-meta .counter { font-variant-numeric: tabular-nums; }

        .submit-button {
            width: 100%; min-height: 62px; margin-top: 22px; padding: 15px 20px;
            display: flex; align-items: center; justify-content: center; gap: 13px;
            border: 0; border-radius: 12px; color: #fff;
            background: linear-gradient(105deg, #2465c9, #174caa);
            box-shadow: 0 8px 18px rgba(28, 83, 174, .2);
            font: inherit; font-size: 17px; font-weight: 750; cursor: pointer;
            transition: transform .16s ease, box-shadow .16s ease, filter .16s ease;
        }
        .submit-button:hover { filter: brightness(1.06); box-shadow: 0 11px 22px rgba(28,83,174,.25); transform: translateY(-1px); }
        .submit-button:active { transform: translateY(0); }
        .submit-button:focus-visible, .clear-button:focus-visible { outline: 3px solid rgba(45,111,207,.35); outline-offset: 3px; }
        .submit-button:disabled { cursor: wait; opacity: .82; transform: none; }
        .submit-button svg { width: 24px; height: 24px; }
        .spinner { width: 20px; height: 20px; border: 2.5px solid rgba(255,255,255,.4); border-top-color: #fff; border-radius: 50%; animation: spin .7s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }

        .notice {
            display: flex; align-items: flex-start; gap: 12px;
            margin-top: 22px; padding: 15px 17px; border-radius: 13px;
            color: #314d7d; background: #eef4fd; text-align: left;
            font-size: 13px; line-height: 1.55;
        }
        .notice svg { width: 21px; height: 21px; min-width: 21px; margin-top: 1px; color: #3476d1; }
        .feedback {
            display: flex; align-items: flex-start; gap: 11px;
            margin: 0 0 18px; padding: 13px 15px; border-radius: 11px;
            color: var(--danger); background: var(--danger-bg); border: 1px solid #fecdd3;
            font-size: 13px; line-height: 1.5; text-align: left;
        }
        .feedback svg { width: 19px; height: 19px; flex: 0 0 19px; margin-top: 1px; }
        .feedback[hidden] { display: none; }
        .features {
            width: 100%; max-width: 650px; display: grid; grid-template-columns: repeat(3, 1fr);
            margin: 32px 0 24px; color: #294574;
        }
        .feature { min-height: 52px; display: flex; align-items: center; justify-content: center; gap: 10px; padding: 0 13px; }
        .feature + .feature { border-left: 1px solid #c7d3e5; }
        .feature svg { width: 31px; height: 31px; flex: 0 0 31px; color: #244a88; }
        .feature span { font-size: 12px; line-height: 1.45; }
        .feature strong { display: block; font-size: 12px; font-weight: 700; }
        footer { width: 100%; padding: 0 20px 26px; text-align: center; color: #667895; font-size: 12px; }
        .powered { display: flex; align-items: center; justify-content: center; gap: 18px; }
        .powered::before, .powered::after { content: ""; width: min(18vw, 145px); height: 1px; background: #b9c8df; }
        .footer-brand { margin-top: 7px; color: #8492a8; font-size: 10px; letter-spacing: .25px; }

        @media (max-width: 600px) {
            .topbar { min-height: 145px; padding-top: 27px; }
            .brand-name { font-size: 22px; }
            .brand-mark { width: 38px; height: 38px; }
            main { width: min(100% - 24px, 470px); margin-top: -25px; }
            .login-card { padding: 31px 22px 24px; border-radius: 17px; }
            .hero-icon { width: 66px; height: 66px; margin-bottom: 13px; }
            .subtitle { font-size: 14px; margin: 9px auto 21px; }
            .rule { margin-bottom: 23px; }
            .input-wrap { min-height: 58px; }
            .voucher-input { height: 55px; font-size: 16px; }
            .input-icon { width: 54px; min-width: 54px; }
            .submit-button { min-height: 57px; font-size: 15px; }
            .notice { font-size: 12px; padding: 13px; }
            .features { margin: 24px 0 20px; gap: 0; }
            .feature { flex-direction: column; gap: 6px; padding: 0 7px; text-align: center; }
            .feature svg { width: 26px; height: 26px; flex-basis: 26px; }
            .feature span, .feature strong { font-size: 10px; }
            footer { padding-bottom: 20px; }
        }
        @media (max-width: 360px) {
            .login-card { padding-inline: 16px; }
            .features { grid-template-columns: 1fr; gap: 13px; }
            .feature { flex-direction: row; justify-content: flex-start; width: 190px; margin: auto; text-align: left; }
            .feature + .feature { border-left: 0; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { scroll-behavior: auto !important; animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; }
        }

        /* AXEN dark aurora portal skin */
        :root { color-scheme:dark; --navy:#07152d;--navy-deep:#050d1e;--blue:#1685ff;--blue-hover:#2d9bff;--ink:#eaf2ff;--muted:#8fa7c9;--line:rgba(130,174,238,.2);--surface:#0d1d38;--danger:#ff829b;--danger-bg:rgba(166,39,73,.16);--success:#45d6a4; }
        body {font-family:Inter,sans-serif;color:var(--ink);background:radial-gradient(ellipse at 16% 14%,rgba(25,107,255,.22),transparent 38%),radial-gradient(ellipse at 88% 82%,rgba(0,190,255,.16),transparent 36%),linear-gradient(135deg,#050b18,#091a35 58%,#061127)}
        body::before,body::after {position:fixed;z-index:-1;content:"";pointer-events:none;border-radius:50%;filter:blur(58px);opacity:.6}
        body::before {width:55vw;height:40vw;top:-18vw;left:18vw;background:radial-gradient(ellipse,rgba(22,111,255,.38),transparent 70%);animation:portalAurora 20s ease-in-out infinite alternate}
        body::after {width:48vw;height:38vw;right:-18vw;bottom:-20vw;background:radial-gradient(ellipse,rgba(0,195,255,.25),transparent 70%);animation:portalAurora2 24s ease-in-out infinite alternate}
        @keyframes portalAurora {to{transform:translate(14vw,17vw) rotate(12deg)}}
        @keyframes portalAurora2 {to{transform:translate(-14vw,-12vw) scale(1.14)}}
        .topbar {min-height:150px;font-family:Inter,sans-serif;padding:30px 20px 65px;background:linear-gradient(110deg,rgba(5,15,34,.96),rgba(10,36,76,.9),rgba(7,20,43,.96));border-bottom:1px solid rgba(104,165,255,.18)}
        .topbar::before,.topbar::after {border-color:rgba(94,164,255,.14);box-shadow:0 0 0 35px rgba(40,117,220,.035),0 0 0 75px rgba(40,117,220,.025)}
        .brand-mark {color:#64b5ff}
        .brand-name {color:#f1f7ff;font-size:27px;letter-spacing:.16em;font-weight:800}
        .brand-name span {color:#91c9ff}
        main {margin-top:-32px}
        .login-card {background:linear-gradient(145deg,rgba(13,31,61,.97),rgba(7,19,40,.98));border:1px solid rgba(125,174,239,.2);border-radius:22px;box-shadow:0 28px 85px rgba(0,0,0,.38),inset 0 1px rgba(255,255,255,.035);backdrop-filter:blur(20px)}
        .hero-icon {color:#56aaff;filter:drop-shadow(0 8px 22px rgba(34,132,255,.28))}
        h1 {color:#f1f7ff}
        .subtitle {color:#9ab0d0}
        .subtitle strong {color:#c9e2ff}
        .rule {background:linear-gradient(90deg,transparent,#29466e 12%,#29466e 88%,transparent)}
        .field-label {color:#d6e6fb}
        .input-wrap {background:#07162d;border-color:#2a466c}
        .input-wrap:focus-within {border-color:#3d9aff;box-shadow:0 0 0 4px rgba(45,137,255,.14)}
        .input-icon {color:#81a8d8;border-color:#233e63}
        .voucher-input {color:#f0f6ff}
        .voucher-input::placeholder {color:#6883a8}
        .clear-button {color:#8da8cb}
        .clear-button:hover {background:#152c4d;color:#d8eaff}
        .field-meta {color:#7892b7}
        .submit-button {background:linear-gradient(105deg,#1685ff,#155bc5);box-shadow:0 10px 28px rgba(15,105,226,.26)}
        .submit-button:hover {filter:brightness(1.1);box-shadow:0 14px 32px rgba(15,105,226,.34)}
        .notice {background:rgba(20,56,103,.38);border:1px solid rgba(94,157,236,.18);color:#b6cbe8}
        .notice svg {color:#56aaff}
        .feedback {background:var(--danger-bg);border-color:rgba(255,112,145,.24);color:#ff9eb1}
        .features {color:#a8c0e2}
        .feature svg {color:#6db5ff}
        .feature strong {color:#e1edff}
        .feature + .feature {border-color:rgba(127,169,225,.2)}
        footer {color:#8ca5c9}
        .powered::before,.powered::after {background:#29466e}
        .footer-brand {color:#607fa9;letter-spacing:.16em}
        @media(max-width:600px){.topbar{min-height:132px}.login-card{background:rgba(9,25,50,.98)}}
        @media(prefers-reduced-motion:reduce){body::before,body::after{animation:none}}

    </style>
</head>
<body>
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

    <script>
        (() => {
            const form = document.getElementById('voucherForm');
            const input = document.getElementById('voucherCode');
            const clear = document.getElementById('clearCode');
            const counter = document.getElementById('codeCounter');
            const error = document.getElementById('codeError');
            const errorText = document.getElementById('codeErrorText');
            const button = document.getElementById('submitButton');
            const submitText = document.getElementById('submitText');
            const submitIcon = document.getElementById('submitIcon');

            const updateInputState = () => {
                const length = input.value.length;
                counter.textContent = `${length}/16`;
                clear.classList.toggle('visible', length > 0);
                input.setAttribute('aria-invalid', error.hidden ? 'false' : 'true');
            };

            const showError = (message) => {
                errorText.textContent = message;
                error.hidden = false;
                input.setAttribute('aria-invalid', 'true');
                input.focus();
            };

            const hideError = () => {
                error.hidden = true;
                input.setAttribute('aria-invalid', 'false');
            };

            input.addEventListener('input', () => {
                const start = input.selectionStart;
                const before = input.value;
                input.value = before.toUpperCase().replace(/\s+/g, '');
                if (start !== null) input.setSelectionRange(start, start);
                hideError();
                updateInputState();
            });

            clear.addEventListener('click', () => {
                input.value = '';
                hideError();
                updateInputState();
                input.focus();
            });

            form.addEventListener('submit', (event) => {
                input.value = input.value.trim().toUpperCase();
                if (!input.value) {
                    event.preventDefault();
                    showError('Masukkan kode voucher terlebih dahulu.');
                    return;
                }
                if (input.value.length > 16) {
                    event.preventDefault();
                    showError('Kode voucher maksimal 16 karakter.');
                    return;
                }

                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
                submitIcon.hidden = true;
                const spinner = document.createElement('span');
                spinner.className = 'spinner';
                spinner.setAttribute('aria-hidden', 'true');
                button.insertBefore(spinner, submitText);
                submitText.textContent = 'Memeriksa voucher...';
            });

            updateInputState();
        })();
    </script>
</body>
</html>
