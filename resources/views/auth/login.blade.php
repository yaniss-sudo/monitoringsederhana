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
    <link rel="stylesheet" href="{{ asset('css/axen-auth.css') }}">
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
    <canvas id="axen-3d-bg" aria-hidden="true"></canvas>

    <main class="login-shell">
        <div class="brand">
            <div class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 9a12 12 0 0 1 16 0M7 12a7.5 7.5 0 0 1 10 0m-7 3a3 3 0 0 1 4 0"/>
                    <circle cx="12" cy="18" r="1" fill="currentColor"/>
                </svg>
            </div>
            <div>
                <div class="brand-name">AXEN</div>
                <div class="brand-caption">NETWORK CONTROL</div>
            </div>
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

            <div class="secure">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 3 20 6v6c0 5-3.5 8-8 10-4.5-2-8-5-8-10V6l8-3Z"/>
                    <path d="m9 12 2 2 4-4"/>
                </svg>
                SECURE ADMINISTRATOR SESSION
            </div>
        </form>
    </main>

    <script type="module" src="{{ asset('js/axen-auth-3d.js') }}"></script>
</body>
</html>
