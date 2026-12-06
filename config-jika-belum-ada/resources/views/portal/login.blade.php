<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#10264f">
    <title>Voucher WiFi — {{ $ssid ?? 'WiFi Hotspot' }}</title>
    <style>
        :root {
            color-scheme: light;
            --navy: #10264f;
            --navy-deep: #0b1c3b;
            --blue: #2162c5;
            --blue-dark: #174d9f;
            --ink: #14264a;
            --muted: #64748b;
            --line: #d6e0ef;
            --surface: #ffffff;
            --danger: #b42336;
            --danger-bg: #fff1f2;
            --success: #16794b;
        }

        * { box-sizing: border-box; }
        html { min-height: 100%; }
        body {
            margin: 0;
            min-height: 100vh;
            min-height: 100svh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
            color: var(--ink);
            background: #f4f7fd;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        .topbar {
            position: relative;
            z-index: 1;
            min-height: 190px;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding: 38px 20px 72px;
            color: #fff;
            background:
                radial-gradient(ellipse at 8% -25%, rgba(54, 112, 207, .58) 0 24%, transparent 24.2%),
                radial-gradient(ellipse at 0% -35%, rgba(35, 76, 146, .65) 0 34%, transparent 34.2%),
                linear-gradient(115deg, var(--navy-deep), #18376e 100%);
            clip-path: ellipse(100% 100% at 50% 0%);
        }
        .brand { display: flex; align-items: center; gap: 11px; }
        .brand-mark { width: 42px; height: 42px; color: #69a5ff; }
        .brand-name { font-size: 29px; font-weight: 750; letter-spacing: -.8px; }
        .brand-name span { color: #a9c7f7; font-weight: 450; }

        main {
            position: relative;
            z-index: 2;
            width: 100%;
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 0 20px 24px;
            margin-top: -54px;
        }
        .portal-card {
            width: min(100%, 710px);
            padding: 42px 48px 38px;
            border: 1px solid rgba(255,255,255,.9);
            border-radius: 22px;
            background: rgba(255,255,255,.97);
            box-shadow: 0 22px 60px rgba(33, 68, 126, .14), 0 3px 12px rgba(33, 68, 126, .05);
            text-align: center;
        }
        .hero-icon {
            width: 86px;
            height: 86px;
            display: block;
            margin: 0 auto 17px;
            color: var(--blue);
        }
        h1 { margin: 0; color: #14264a; font-size: clamp(27px, 4vw, 39px); line-height: 1.2; letter-spacing: -1.1px; }
        .intro { max-width: 420px; margin: 12px auto 23px; color: #53627d; font-size: 17px; line-height: 1.55; }
        .rule { height: 1px; margin: 0 0 28px; border: 0; background: #dce4f0; }
        form { text-align: left; }
        .field-label { display: block; margin: 0 0 10px; color: #15284d; font-size: 16px; font-weight: 700; }
        .input-wrap {
            display: flex;
            align-items: center;
            min-height: 72px;
            overflow: hidden;
            border: 1.5px solid #c8d5e8;
            border-radius: 14px;
            background: #fff;
            transition: border-color .18s ease, box-shadow .18s ease;
        }
        .input-wrap:focus-within { border-color: #3978d2; box-shadow: 0 0 0 4px rgba(43, 105, 197, .11); }
        .ticket-icon { width: 65px; height: 34px; flex: 0 0 65px; padding: 0 17px; color: #61718c; border-right: 1px solid #dce4ef; }
        .voucher-input {
            width: 100%; min-width: 0; height: 70px; padding: 0 15px;
            border: 0; outline: 0; background: transparent; color: #14264a;
            font: inherit; font-size: 19px; font-weight: 650; letter-spacing: 1.8px;
            text-transform: uppercase;
        }
        .voucher-input::placeholder { color: #8b96a9; font-weight: 450; letter-spacing: 0; }
        .toggle-code {
            width: 52px; height: 52px; flex: 0 0 52px; margin-right: 8px;
            display: grid; place-items: center; border: 0; border-radius: 10px;
            background: transparent; color: #64748b; cursor: pointer;
        }
        .toggle-code:hover { background: #f0f5fc; color: var(--blue); }
        .toggle-code svg { width: 21px; height: 21px; }
        .submit-button {
            width: 100%; min-height: 76px; margin-top: 25px; padding: 15px 20px;
            display: flex; align-items: center; justify-content: center; gap: 13px;
            border: 0; border-radius: 14px; color: #fff;
            background: linear-gradient(110deg, #2367cb, #174c9d);
            box-shadow: 0 8px 18px rgba(31, 91, 180, .2);
            font: inherit; font-size: 19px; font-weight: 750; cursor: pointer;
            transition: transform .18s ease, box-shadow .18s ease, filter .18s ease;
        }
        .submit-button:hover { filter: brightness(1.06); box-shadow: 0 11px 22px rgba(31, 91, 180, .25); transform: translateY(-1px); }
        .submit-button:active { transform: translateY(0); }
        .submit-button:disabled { opacity: .75; cursor: wait; transform: none; }
        .submit-button svg { width: 27px; height: 27px; }
        .spinner { width: 21px; height: 21px; border: 3px solid rgba(255,255,255,.35); border-top-color: #fff; border-radius: 50%; animation: spin .7s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }

        .notice {
            display: flex; align-items: flex-start; gap: 13px;
            margin-top: 24px; padding: 17px 19px; border-radius: 14px;
            color: #31476d; background: #eff4fc; text-align: left;
            font-size: 14px; line-height: 1.55;
        }
        .notice svg { width: 23px; height: 23px; flex: 0 0 23px; margin-top: 1px; color: #3475cf; }
        .notice.error { color: var(--danger); background: var(--danger-bg); border: 1px solid #fecdd3; }
        .notice.error svg { color: var(--danger); }
        .notice[hidden] { display: none; }
        .features {
            width: min(100%, 760px); margin: 35px auto 0;
            display: grid; grid-template-columns: repeat(3, 1fr); align-items: center;
        }
        .feature { min-height: 52px; display: flex; align-items: center; justify-content: center; gap: 12px; padding: 0 13px; color: #263e70; }
        .feature + .feature { border-left: 1px solid #c5d1e3; }
        .feature svg { width: 37px; height: 37px; flex: 0 0 37px; color: #254783; }
        .feature span { font-size: 13px; line-height: 1.45; }
        .feature strong { display: block; font-size: 13px; font-weight: 750; }
        .footer { display: flex; align-items: center; justify-content: center; gap: 18px; margin: 27px 20px 0; color: #40577f; font-size: 13px; }
        .footer::before, .footer::after { content: ""; width: min(15vw, 130px); height: 1px; background: #9aabc5; }
        .bottom-wave {
            position: relative; height: 65px; flex: 0 0 65px; margin-top: 12px;
            background: linear-gradient(174deg, transparent 0 23%, #4d8ce2 24% 44%, #17376e 45% 100%);
            clip-path: polygon(0 28%, 14% 12%, 35% 42%, 57% 70%, 78% 49%, 100% 0, 100% 100%, 0 100%);
        }
        .network-name { display: block; margin-top: 13px; color: #8a98ae; font-size: 11px; }

        @media (max-width: 600px) {
            .topbar { min-height: 150px; padding-top: 29px; }
            .brand-mark { width: 34px; height: 34px; }
            .brand-name { font-size: 24px; }
            main { margin-top: -42px; padding: 0 15px 18px; }
            .portal-card { padding: 31px 22px 25px; border-radius: 18px; }
            .hero-icon { width: 70px; height: 70px; margin-bottom: 14px; }
            .intro { margin: 9px auto 20px; font-size: 15px; }
            .rule { margin-bottom: 23px; }
            .input-wrap { min-height: 64px; }
            .voucher-input { height: 62px; font-size: 17px; }
            .submit-button { min-height: 65px; margin-top: 19px; font-size: 16px; }
            .notice { margin-top: 19px; padding: 14px; font-size: 12.5px; }
            .features { gap: 0; margin-top: 27px; }
            .feature { flex-direction: column; gap: 6px; padding: 0 5px; text-align: center; }
            .feature svg { width: 29px; height: 29px; flex-basis: 29px; }
            .feature span, .feature strong { font-size: 10px; }
            .footer { margin-top: 22px; font-size: 11px; gap: 10px; }
            .bottom-wave { height: 48px; flex-basis: 48px; }
        }
        @media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation-duration: .01ms !important; transition-duration: .01ms !important; } }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="brand" aria-label="WiFi Hotspot">
            <svg class="brand-mark" viewBox="0 0 48 48" fill="none" aria-hidden="true">
                <path d="M5 17.5C16.2 7.8 31.8 7.8 43 17.5M11.5 25C19 18.5 29 18.5 36.5 25M18 32C21.5 29 26.5 29 30 32" stroke="currentColor" stroke-width="4.5" stroke-linecap="round"/>
                <circle cx="24" cy="39" r="3.5" fill="currentColor"/>
            </svg>
            <div class="brand-name">WiFi <span>Hotspot</span></div>
        </div>
    </header>

    <main>
        <section class="portal-card" aria-labelledby="page-title">
            <svg class="hero-icon" viewBox="0 0 96 96" fill="none" aria-hidden="true">
                <path d="M8 33C30 13 66 13 88 33M20 48C36 34 60 34 76 48M33 63C42 55 54 55 63 63" stroke="currentColor" stroke-width="10" stroke-linecap="round"/>
                <circle cx="48" cy="78" r="6" fill="currentColor"/>
            </svg>
            <h1 id="page-title">Selamat Datang!</h1>
            <p class="intro">Masukkan kode voucher untuk mengakses internet</p>
            <hr class="rule">

            @if ($warning)
                <div class="notice error" role="alert">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2"/><path d="M12 7v6m0 4h.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                    <span>{{ $warning }}</span>
                </div>
            @endif

            @if ($errors->has('code') || $errors->has('mac_address'))
                <div class="notice error" role="alert" style="margin: 0 0 20px;">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2"/><path d="M12 7v6m0 4h.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                    <span>{{ $errors->first('code') ?: $errors->first('mac_address') }}</span>
                </div>
            @endif

            <div class="notice error" id="clientError" role="alert" hidden>
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2"/><path d="M12 7v6m0 4h.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                <span id="clientErrorText">Masukkan kode voucher terlebih dahulu.</span>
            </div>

            <form id="voucherForm" method="POST" action="{{ route('portal.process') }}" novalidate>
                @csrf
                <input type="hidden" name="mac_address" value="{{ $mac ?? '' }}">
                <label class="field-label" for="voucherCode">Kode Voucher</label>
                <div class="input-wrap">
                    <svg class="ticket-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M3 8a2 2 0 0 0 0 4v4a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-4a2 2 0 0 0 0-4V6a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v2Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                        <path d="M9 7v2m0 3v2m0 3v1m6-11v2m0 3v2m0 3v1" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                    </svg>
                    <input
                        class="voucher-input"
                        id="voucherCode"
                        type="password"
                        name="code"
                        placeholder="Contoh: ABC12345"
                        maxlength="16"
                        minlength="1"
                        required
                        autocomplete="off"
                        autocapitalize="characters"
                        autocorrect="off"
                        spellcheck="false"
                        value="{{ old('code') }}"
                        aria-describedby="voucherHint"
                    >
                    <button class="toggle-code" id="toggleCode" type="button" aria-label="Tampilkan kode voucher" aria-pressed="false">
                        <svg id="eyeIcon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="2.7" stroke="currentColor" stroke-width="1.8"/></svg>
                    </button>
                </div>
                <span id="voucherHint" class="network-name" style="text-align:left; margin:8px 0 0;">Kode voucher tidak membedakan huruf besar dan kecil.</span>

                <button class="submit-button" id="submitButton" type="submit">
                    <svg id="submitIcon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 12a9 9 0 0 1 18 0M6.5 12a5.5 5.5 0 0 1 11 0M10 12a2 2 0 0 1 4 0" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/><circle cx="12" cy="17" r="1.5" fill="currentColor"/></svg>
                    <span id="submitText">Hubungkan Internet</span>
                </button>
            </form>

            <div class="notice" style="margin-top:24px;" id="voucherNotice">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" fill="currentColor"/><path d="M12 10.5v5m0-8h.01" stroke="#fff" stroke-width="2.2" stroke-linecap="round"/></svg>
                <span>Pastikan kode voucher yang Anda masukkan sudah benar. Gunakan satu voucher untuk satu perangkat.</span>
            </div>
            <span class="network-name">Jaringan: {{ $ssid ?? 'WiFi Hotspot' }}</span>
        </section>

        <section class="features" aria-label="Keunggulan layanan">
            <div class="feature">
                <svg viewBox="0 0 40 40" fill="none" aria-hidden="true"><path d="M20 3 33 8v10c0 8-5.5 14-13 19C12.5 32 7 26 7 18V8l13-5Z" stroke="currentColor" stroke-width="2.4" stroke-linejoin="round"/><path d="m13.5 20 4.2 4.2 8.8-9" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <span><strong>Akses Aman</strong>&amp; Terpercaya</span>
            </div>
            <div class="feature">
                <svg viewBox="0 0 40 40" fill="currentColor" aria-hidden="true"><path d="M22.5 2 8 22h10l-1 16 15-22H21l1.5-14Z"/></svg>
                <span><strong>Koneksi Stabil</strong>&amp; Cepat</span>
            </div>
            <div class="feature">
                <svg viewBox="0 0 40 40" fill="none" aria-hidden="true"><path d="M8 22v-5a12 12 0 0 1 24 0v5M8 21H6a3 3 0 0 0-3 3v4a3 3 0 0 0 3 3h4V21H8Zm24 0h2a3 3 0 0 1 3 3v4a3 3 0 0 1-3 3h-4V21h2Z" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"/><path d="M29 31c-1 3-4 4-9 4" stroke="currentColor" stroke-width="2.3" stroke-linecap="round"/></svg>
                <span><strong>Butuh Bantuan?</strong>Hubungi Admin</span>
            </div>
        </section>

        <div class="footer">Powered by WiFi Hotspot</div>
    </main>
    <div class="bottom-wave" aria-hidden="true"></div>

    <script>
        (() => {
            const form = document.getElementById('voucherForm');
            const input = document.getElementById('voucherCode');
            const toggle = document.getElementById('toggleCode');
            const eyeIcon = document.getElementById('eyeIcon');
            const submitButton = document.getElementById('submitButton');
            const submitText = document.getElementById('submitText');
            const submitIcon = document.getElementById('submitIcon');
            const errorBox = document.getElementById('clientError');
            const errorText = document.getElementById('clientErrorText');
            let submitting = false;

            const showError = (message) => {
                errorText.textContent = message;
                errorBox.hidden = false;
                input.setAttribute('aria-invalid', 'true');
                input.focus();
            };
            const clearError = () => {
                errorBox.hidden = true;
                input.removeAttribute('aria-invalid');
            };

            input.addEventListener('input', () => {
                const start = input.selectionStart;
                const end = input.selectionEnd;
                input.value = input.value.toUpperCase().replace(/\s+/g, '');
                try { input.setSelectionRange(start, end); } catch (_) {}
                if (input.value.trim()) clearError();
            });

            toggle.addEventListener('click', () => {
                const reveal = input.type === 'password';
                input.type = reveal ? 'text' : 'password';
                toggle.setAttribute('aria-pressed', String(reveal));
                toggle.setAttribute('aria-label', reveal ? 'Sembunyikan kode voucher' : 'Tampilkan kode voucher');
                eyeIcon.innerHTML = reveal
                    ? '<path d="M3 3 21 21M10.6 10.6a2 2 0 0 0 2.8 2.8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6 0 9.5 7 9.5 7a16 16 0 0 1-3.1 3.8M6.2 6.2C3.9 7.8 2.5 12 2.5 12s3.5 7 9.5 7c1.3 0 2.5-.3 3.5-.8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>'
                    : '<path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="2.7" stroke="currentColor" stroke-width="1.8"/>';
            });

            form.addEventListener('submit', (event) => {
                if (submitting) {
                    event.preventDefault();
                    return;
                }
                const code = input.value.trim();
                if (!code) {
                    event.preventDefault();
                    showError('Masukkan kode voucher terlebih dahulu.');
                    return;
                }
                if (code.length > 16) {
                    event.preventDefault();
                    showError('Kode voucher maksimal 16 karakter.');
                    return;
                }
                if (!form.querySelector('input[name="mac_address"]').value.trim()) {
                    event.preventDefault();
                    showError('Alamat perangkat tidak terdeteksi. Sambungkan kembali ke WiFi atau hubungi administrator.');
                    return;
                }

                submitting = true;
                input.value = code.toUpperCase();
                submitButton.disabled = true;
                submitIcon.hidden = true;
                const spinner = document.createElement('span');
                spinner.className = 'spinner';
                spinner.setAttribute('aria-hidden', 'true');
                submitButton.insertBefore(spinner, submitText);
                submitText.textContent = 'Memeriksa voucher...';
                submitButton.setAttribute('aria-busy', 'true');
            });
        })();
    </script>
</body>
</html>
