<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akses Dibuka — Hotspot</title>
    <style>
        :root {
            --bg: #0f172a; --panel: #1e293b; --ink: #f8fafc; --muted: #94a3b8;
            --line: #334155; --ok: #34d399; --ok-dim: #059669;
        }
        * { box-sizing: border-box; -webkit-font-smoothing: antialiased; }
        html, body { margin: 0; padding: 0; height: 100%; }
        body {
            font-family: system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, sans-serif;
            background: var(--bg); color: var(--ink); display: flex; align-items: center; justify-content: center;
        }
        .card {
            width: min(92%, 380px); padding: 28px 22px; border-radius: 14px;
            background: var(--panel); border: 1px solid var(--line);
            box-shadow: 0 12px 30px rgba(0,0,0,0.45); text-align: center;
        }
        .logo { width: 48px; height: 48px; border-radius: 12px; background: var(--ok-dim);
            display: inline-flex; align-items: center; justify-content: center; margin-bottom: 14px; }
        .logo svg { width: 26px; height: 26px; fill: none; stroke: #fff; stroke-width: 2; }
        h2 { margin: 0 0 10px; font-size: 21px; letter-spacing: -0.02em; color: var(--ok); }
        p.lead { margin: 0 0 22px; font-size: 13.5px; color: var(--muted); line-height: 1.5; }
        .info { margin: 0 0 18px; text-align: left; }
        .info .label { display: block; font-size: 11px; font-weight: 600; color: var(--muted);
            text-transform: uppercase; letter-spacing: 0.08em; margin-bottom: 5px; }
        .info .value { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 14px;
            font-weight: 700; color: var(--ink); word-break: break-all; }
        .timer {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 30px; font-weight: 800;
            color: var(--ink); letter-spacing: 1px; margin: 14px 0 6px;
        }
        .timer-cap { font-size: 12px; color: var(--muted); }
        .done { font-size: 13px; color: var(--muted); margin-top: 18px; line-height: 1.5; }
        .done b { color: var(--ink); }
        @media (max-width: 480px) { .card { width: 88%; padding: 22px 18px; } }
    </style>
</head>
<body>
    <div class="card">
        <div class="logo"><svg viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 11-5.93-9.14M22 4H12l-4 4.5M9 17l4-4 4 4M5 6.64V7a6 6 0 1010.363 2.839V7M22 4l-4.5 4.5M12 14l-4-4z"/></svg></div>
        <h2>Akses Dibuka</h2>
        <p class="lead">Selamat! Voucher telah terverifikasi dan akses internet untuk perangkat ini telah diaktifkan.</p>

        <div class="info">
            <span class="label">MAC Address</span>
            <div class="value">{{ $mac ?? '-' }}</div>
        </div>
        @if($voucher)
        <div class="info">
            <span class="label">Kode Voucher</span>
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