<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=IBM+Plex+Mono:wght@400;600;700&display=swap" rel="stylesheet">
    <title>Akses Dibuka — AXEN</title>
    <style>
        :root { --bg:#050b18;--panel:#0c1c38;--ink:#edf5ff;--muted:#91a8c9;--line:#294365;--ok:#52dfb2;--ok-dim:#1767bf; }
        * { box-sizing: border-box; -webkit-font-smoothing: antialiased; }
        html, body { margin: 0; padding: 0; height: 100%; }
        body {
            font-family: Inter,sans-serif;
            background:radial-gradient(ellipse at 18% 14%,rgba(25,107,255,.24),transparent 38%),radial-gradient(ellipse at 86% 82%,rgba(0,190,255,.16),transparent 36%),linear-gradient(135deg,#050b18,#091a35 58%,#061127);
            color:var(--ink);display:flex;align-items:center;justify-content:center;overflow:hidden;position:relative;
        }
        .card {
            width: min(92%, 380px); padding: 28px 22px; border-radius: 14px;
            background: var(--panel); border: 1px solid var(--line);
            box-shadow:0 28px 85px rgba(0,0,0,.4);text-align:center;backdrop-filter:blur(20px);border-color:rgba(125,174,239,.2);
        }
        .logo { width: 48px; height: 48px; border-radius: 12px; background: linear-gradient(135deg,#1685ff,#154f9d);
            display: inline-flex; align-items: center; justify-content: center; margin-bottom: 14px; }
        .logo svg { width: 26px; height: 26px; fill: none; stroke: #fff; stroke-width: 2; }
        h2 { margin: 0 0 10px; font-size: 22px; letter-spacing: -0.04em; color: var(--ok);font-weight:800 }
        p.lead { margin: 0 0 22px; font-size: 13.5px; color: var(--muted); line-height: 1.5; }
        .info { margin: 0 0 18px; text-align: left; }
        .info .label { display: block; font-size: 11px; font-weight: 600; color: var(--muted);
            text-transform: uppercase; letter-spacing: 0.08em; margin-bottom: 5px; }
        .info .value { font-family: 'IBM Plex Mono',monospace; font-size: 13px;
            font-weight: 700; color: var(--ink); word-break: break-all; }
        .timer {
            font-family: 'IBM Plex Mono',monospace; font-size: 30px; font-weight: 800;
            color: var(--ink); letter-spacing: 1px; margin: 14px 0 6px;
        }
        .timer-cap { font-size: 12px; color: var(--muted); }
        .done { font-size: 13px; color: var(--muted); margin-top: 18px; line-height: 1.5; }
        .done b { color: var(--ink); }
        .axen-mark{font-size:10px;letter-spacing:.2em;color:#79baff;font-weight:800;margin-bottom:16px}
        .timer{color:#f3f8ff}
        @media (max-width: 480px) { .card { width: 88%; padding: 22px 18px; } }
    </style>
    <link rel="stylesheet" href="{{ asset('css/oversee-fx.css') }}">
    <script src="{{ asset('js/oversee-fx.js') }}" defer></script>
</head>
<body>
    <div class="card">
        <div class="axen-mark">AXEN · NETWORK ACCESS</div>
        <div class="logo"><svg viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 11-5.93-9.14M22 4H12l-4 4.5M9 17l4-4 4 4M5 6.64V7a6 6 0 1010.363 2.839V7M22 4l-4.5 4.5M12 14l-4-4z"/></svg></div>
        <h2>Akses Dibuka</h2>
        <p class="lead">Selamat! Voucher telah terverifikasi dan akses internet untuk perangkat ini telah diaktifkan.</p>

        <div class="info">
            <span class="ax-label">MAC Address</span>
            <div class="value">{{ $mac ?? '-' }}</div>
        </div>
        @if($voucher)
        <div class="info">
            <span class="ax-label">Kode Voucher</span>
            <div class="value">{{ $voucher->code }}</div>
        </div>
        @endif

        <div class="timer" id="timer">--:--:--</div>
        <div class="timer-cap">Sisa waktu akses (hitung mundur)</div>

        <p class="done">
            Anda dapat menutup halaman ini dan mulai berselancar.<br>
            <b>Catatan:</b> akses akan terpotong otomatis saat waktu di atas habis. Beli voucher baru untuk terus terhubung.
        </p>
    </div>

    <script>
    (function () {
        var remaining = {{ $remainingSeconds ?? 0 }};
        var el = document.getElementById('timer');
        var cap = document.querySelector('.timer-cap');

        function fmt(sec) {
            sec = Math.max(0, Math.floor(sec));
            var h = Math.floor(sec / 3600);
            var m = Math.floor((sec % 3600) / 60);
            var s = sec % 60;
            var parts = [];
            if (h > 0) parts.push(h + ' jam');
            if (m > 0 || h > 0) parts.push(m + ' menit');
            parts.push(s + ' detik');
            return parts.join(' ');
        }
        function tick() {
            if (remaining <= 0) {
                el.textContent = '0 detik';
                cap.textContent = 'Sesi telah berakhir';
                el.style.color = '#f43f5e';
                return;
            }
            el.textContent = fmt(remaining);
            remaining--;
        }
        tick();
        setInterval(tick, 1000);
    })();
    </script>
</body>
</html>