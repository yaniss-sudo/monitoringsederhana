<?php

use App\Http\Controllers\ShopApiController;
use App\Http\Middleware\AuthenticateShop;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API untuk web pelanggan (di-require dari routes/api.php, jadi berawalan /api)
|--------------------------------------------------------------------------
*/
Route::middleware(['throttle:300,1', AuthenticateShop::class])->prefix('shop')->group(function () {
    Route::post('/vouchers', [ShopApiController::class, 'issue']);
    Route::get('/vouchers/{code}', [ShopApiController::class, 'show'])->where('code', '[A-Za-z0-9]{4,16}');
});
