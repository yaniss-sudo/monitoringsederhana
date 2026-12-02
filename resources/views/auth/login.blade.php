<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — ESP32 WIDS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #E6E6E8; color: #18181B; }
        .card { background: #F3F3F4; border: 1px solid #C9C9CE; border-radius: 8px; }
        .well { background: #FAFAFA; border: 1px solid #C9C9CE; border-radius: 6px; }
        .btn { background: #18181B; color: #fff; border-radius: 6px; font-weight: 600; }
        .btn:hover { background: #3F3F46; }
        input:focus-visible, button:focus-visible { outline: 2px solid #0369A1; outline-offset: 2px; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
    <form method="POST" action="{{ route('login.attempt') }}" class="card w-full max-w-sm p-6 space-y-4">
        @csrf
        <div>
            <h1 class="text-lg font-bold">ESP32 WIDS</h1>
            <p class="text-xs text-zinc-600 mt-1">Masuk untuk membuka dasbor pemantauan.</p>
        </div>

        @if($errors->any())
            <div class="well border-l-4 border-l-red-700 px-3 py-2 text-xs text-red-900">{{ $errors->first() }}</div>
        @endif

        <div>
            <label for="email" class="block text-xs font-semibold mb-1">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus class="w-full well px-3 py-2 text-sm">
        </div>
        <div>
            <label for="password" class="block text-xs font-semibold mb-1">Kata sandi</label>
            <input id="password" type="password" name="password" autocomplete="current-password" required class="w-full well px-3 py-2 text-sm">
        </div>
        <label class="flex items-center gap-2 text-xs">
            <input type="checkbox" name="remember" value="1"> Ingat saya
        </label>
        <button type="submit" class="btn w-full py-2.5 text-sm">Masuk</button>
    </form>
</body>
</html>
