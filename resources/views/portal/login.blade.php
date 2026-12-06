<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login Hotspot — {{ $ssid ?? 'Hotspot' }}</title>
    <style>
        :root {
            --bg: #0f172a; --panel: #1e293b; --ink: #f8fafc; --muted: #94a3b8;
            --line: #334155; --accent: #38bdf8; --accent-dim: #0284c7;
            --err: #f43f5e; --ok: #34d399;
        }
        * { box-sizing: border-box; -webkit-font-smoothing: antialiased; }
        html, body { margin: 0; padding: 0; height: 100%; }
        body {
            font-family: system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, sans-serif;
            background: var(--bg); color: var(--ink); display: flex; align-items: center; justify-content: center;
        }
        .card {
            width: min(92%, 360px); padding: 26px 22px; border-radius: 14px;
            background: var(--panel); border: 1px solid var(--line);
            box-shadow: 0 12px 30px rgba(0,0,0,0.45); text-align: center;
        }
        .logo { width: 44px; height: 44px; border-radius: 10px; background: var(--accent);
            display: inline-flex; align-items: center; justify-content: center; margin-bottom: 14px; }
        .logo svg { width: 24px; height: 24px; fill: none; stroke: #fff; stroke-width: 2; }
        h2 { margin: 0 0 8px; font-size: 20px; letter-spacing: -0.02em; }
        p.lead { margin: 0 0 20px; font-size: 13.5px; color: var(--muted); line-height: 1.5; }
        .field { margin: 0 0 14px; text-align: left; }
        .field label { display: block; font-size: 12px; font-weight: 600; color: var(--muted); margin-bottom: 6px; }
        .field input {
            width: 100%; padding: 12px 14px; border-radius: 8px; border: 1px solid var(--line);
            background: #0f172a; color: #fff; font-size: 17px; font-weight: 700; text-transform: uppercase;
            letter-spacing: 2px; text-align: center;
        }
        .field input:focus { outline: 2px solid var(--accent); border-color: transparent; }
        button {
            width: 100%; padding: 12px; border: none; border-radius: 8px; background: var(--accent);
            color: #fff; font-size: 15px; font-weight: 700; cursor: pointer;
        }
        button:hover { background: var(--accent-dim); }
        button:active { transform: scale(0.98); }
        .err { margin: 0 0 16px; padding: 10px 12px; border-radius: 8px;
            background: rgba(244,63,94,0.12); border: 1px solid rgba(244,63,94,0.35); color: #fca5a5;
            font-size: 12.5px; line-height: 1.45; display: none; }
        .err.show { display: block; }
        .mac { margin-top: 18px; padding-top: 16px; border-top: 1px solid var(--line); }
        .mac .label { font-size: 11px; color: var(--muted); text-transform: uppercase; letter-spacing: 0.08em; margin-bottom: 4px; }
        .mac .value { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 13px; font-weight: 700; color: var(--ink); }
        .note { margin-top: 16px; font-size: 11.5px; color: var(--muted); line-height: 1.5; }
        .note b { color: var(--muted); }
        @media (max-width: 480px) { .card { width: 88%; padding: 22px 18px; } }
    </style>
</head>
<body>
    <div class="card">
        <div class="logo"><svg viewBox="0 0 24 24"><path d="M2 12s3-4 10-4 10 4 10 4-3 4-10 4-10-4-10-4zm14-2v6l-4-4z"/></svg></div>
        <h2>Login Hotspot</h2>
        <p class="lead">Masukkan kode voucher untuk membuka akses internet di jaringan <b>{{ $ssid ?? 'Hotspot' }}</b>.</p>

        @if($warning)
            <div class="err show">{{ $warning }}</div>
        @else
            <div class="err" id="errBox"></div>
        @endif

        @if($errors->has('code'))
            <div class="err show">{{ $errors->first('code') }}</div>
        @endif

        <form method="POST" action="{{ route('portal.process') }}">
            @csrf
            <input type="hidden" name="mac_address" value="{{ $mac ?? '' }}">
            <div class="field">
                <label>Kode Voucher</label>
                <input type="text" name="code" placeholder="ABC123" maxlength="16" required autocomplete="off"
                       value="{{ old('code') }}" autocapitalize="characters" autocorrect="off" spellcheck="false">
            </div>
            <button type="submit">Hubungkan Internet</button>
        </form>

        <div class="mac">
            <div class="label">MAC Address Perangkat</div>
            <div class="value">{{ $mac ?? '-' }}</div>
        </div>

        <p class="note">Kode voucher di terbitkan oleh admin WIDS. Masih belum punya? Hubungi administrator jaringan.</p>
    </div>
</body>
</html>