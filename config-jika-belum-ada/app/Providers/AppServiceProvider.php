<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // ESP32 mengirim 2 kali/detik (120/menit) per node; batas dibuat longgar
        // untuk jitter, tetapi cukup rapat untuk menahan flood dari token yang bocor.
        RateLimiter::for('node-ingest', fn (Request $request) =>
            Limit::perMinute(300)->by(hash('sha1', $request->bearerToken() ?: $request->ip()))
        );

        // Batasi tebakan kata sandi per kombinasi IP + email.
        RateLimiter::for('login', fn (Request $request) =>
            Limit::perMinute(5)->by($request->ip() . '|' . strtolower((string) $request->input('email')))
        );
    }
}
