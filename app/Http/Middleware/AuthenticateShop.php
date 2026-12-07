<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Autentikasi web pelanggan: header "Authorization: Bearer <WIDS_SHOP_API_KEY>".
 * Bila kunci belum diatur (atau terlalu pendek), seluruh /api/shop/* ditutup.
 */
class AuthenticateShop
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = (string) config('wids_shop.api_key');

        if (strlen($key) < 32) {
            return response()->json(['message' => 'Shop API belum dikonfigurasi'], 503);
        }

        $given = (string) $request->bearerToken();

        if ($given === '' || !hash_equals($key, $given)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        return $next($request);
    }
}
