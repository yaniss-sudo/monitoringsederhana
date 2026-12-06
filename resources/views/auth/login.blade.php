<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#060e20">
    <title>Masuk — AXEN</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box} html{min-height:100%;background:#050b18}
        body{margin:0;min-height:100vh;min-height:100dvh;display:grid;place-items:center;padding:24px;overflow-x:hidden;
            color:#eaf2ff;font-family:Inter,sans-serif;background:
            radial-gradient(ellipse at 15% 15%,rgba(22,106,255,.22),transparent 36%),
            radial-gradient(ellipse at 85% 80%,rgba(0,191,255,.16),transparent 38%),
            linear-gradient(135deg,#050b18,#091a35 55%,#061127)}
        body:before,body:after{content:"";position:fixed;z-index:0;pointer-events:none;filter:blur(65px);border-radius:50%;opacity:.6}
        body:before{width:55vw;height:38vw;top:-15vw;left:20vw;background:radial-gradient(ellipse,rgba(24,110,255,.4),transparent 70%);animation:aurora 18s ease-in-out infinite alternate}
        body:after{width:48vw;height:38vw;right:-15vw;bottom:-18vw;background:radial-gradient(ellipse,rgba(0,197,255,.26),transparent 70%);animation:aurora2 22s ease-in-out infinite alternate}
        @keyframes aurora{to{transform:translate(15vw,18vw) rotate(12deg)}}@keyframes aurora2{to{transform:translate(-15vw,-12vw) scale(1.15)}}
        .login-shell{position:relative;z-index:1;width:min(100%,430px)}
        .brand{display:flex;align-items:center;justify-content:center;gap:12px;margin-bottom:25px}
        .brand-mark{width:43px;height:43px;display:grid;place-items:center;border:1px solid rgba(112,177,255,.32);border-radius:14px;background:linear-gradient(145deg,#174e9c,#0b2448);box-shadow:0 8px 25px #001b43}
        .brand-mark svg{width:24px;height:24px;color:#7ec4ff}
        .brand-name{font-size:21px;font-weight:800;letter-spacing:.18em;color:#f2f7ff}
        .brand-caption{font-size:9px;letter-spacing:.2em;color:#7795bd;margin-top:2px}
        .card{padding:34px;border:1px solid rgba(126,174,239,.2);border-radius:22px;background:linear-gradient(145deg,rgba(13,31,61,.94),rgba(7,20,42,.97));box-shadow:0 28px 90px rgba(0,0,0,.42),inset 0 1px rgba(255,255,255,.035);backdrop-filter:blur(20px)}
        .eyebrow{font-size:10px;font-weight:800;letter-spacing:.16em;text-transform:uppercase;color:#65b5ff}
        h1{font-size:25px;letter-spacing:-.05em;margin:9px 0 7px;font-weight:800;color:#f2f7ff}
        .desc{font-size:12px;line-height:1.7;color:#91a8ca;margin:0 0 27px}
        .field{margin-top:17px}.field label{display:block;margin-bottom:8px;color:#c8d8ef;font-size:11px;font-weight:700}
        .field input{width:100%;height:48px;border:1px solid #29466d;border-radius:11px;background:#07162d;color:#eef6ff;padding:0 14px;font:500 13px Inter,sans-serif;outline:none;transition:.2s}
        .field input::placeholder{color:#637d9f}.field input:focus{border-color:#3b9bff;box-shadow:0 0 0 3px rgba(59,155,255,.14)}
        .remember{display:flex;align-items:center;gap:9px;margin:18px 0 22px;color:#a9bdd9;font-size:11px}
        .remember input{accent-color:#1685ff;width:14px;height:14px}
        .submit{width:100%;height:49px;border:0;border-radius:11px;background:linear-gradient(105deg,#1685ff,#155bc5);color:white;font:800 12px Inter,sans-serif;letter-spacing:.02em;cursor:pointer;box-shadow:0 10px 25px rgba(16,105,226,.24);transition:.2s}
        .submit:hover{filter:brightness(1.1);transform:translateY(-1px);box-shadow:0 14px 30px rgba(16,105,226,.3)}
        .error{padding:12px 13px;margin:18px 0 4px;border:1px solid rgba(255,102,135,.25);border-radius:10px;background:rgba(150,35,65,.14);color:#ff9bb0;font-size:11px;line-height:1.5}
        .secure{display:flex;align-items:center;justify-content:center;gap:7px;margin-top:22px;color:#6683a9;font-size:9px;letter-spacing:.08em}
        .secure svg{width:13px;height:13px;color:#4ba7ff}
        @media(max-width:480px){.card{padding:27px 22px;border-radius:18px}h1{font-size:23px}}
        @media(prefers-reduced-motion:reduce){*,*:before,*:after{animation:none!important;transition:none!important}}
    </style>
</head>
<body>
    <main class="login-shell">
        <div class="brand">
            <div class="brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9a12 12 0 0 1 16 0M7 12a7.5 7.5 0 0 1 10 0m-7 3a3 3 0 0 1 4 0"/><circle cx="12" cy="18" r="1" fill="currentColor"/></svg></div>
            <div><div class="brand-name">AXEN</div><div class="brand-caption">NETWORK CONTROL</div></div>
        </div>
        <form method="POST" action="{{ route('login.attempt') }}" class="card">
            @csrf
            <div class="eyebrow">Administrator access</div>
            <h1>Selamat datang kembali</h1>
            <p class="desc">Masuk ke workspace AXEN untuk mengelola jaringan, perangkat, keamanan, dan voucher.</p>
            @if($errors->any())
                <div class="error" role="alert">{{ $errors->first() }}</div>
            @endif
            <div class="field">
                <label for="email">EMAIL</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@domain.com" autocomplete="username" required autofocus>
            </div>
            <div class="field">
                <label for="password">KATA SANDI</label>
                <input id="password" type="password" name="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
            </div>
            <label class="remember"><input type="checkbox" name="remember" value="1"> Ingat sesi saya</label>
            <button type="submit" class="submit">MASUK KE AXEN <span aria-hidden="true">→</span></button>
            <div class="secure"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3 20 6v6c0 5-3.5 8-8 10-4.5-2-8-5-8-10V6l8-3Z"/><path d="m9 12 2 2 4-4"/></svg> SECURE ADMINISTRATOR SESSION</div>
        </form>
    </main>
</body>
</html>
