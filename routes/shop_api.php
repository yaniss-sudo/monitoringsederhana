<?php

use App\Http\Controllers\ShopApiController;
use App\Http\Middleware\AuthenticateShop;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API untuk wids-shop (di-require dari routes/api.php, otomatis berawalan /api)
|--------------------------------------------------------------------------
*/
Route::middleware(['throttle:300,1', AuthenticateShop::class])->prefix('shop')->group(function () {
    Route::get('/nodes', [ShopApiController::class, 'nodes']);
    Route::post('/vouchers', [ShopApiController::class, 'issue']);
    Route::get('/vouchers/{code}', [ShopApiController::class, 'show'])->where('code', '[A-Za-z0-9]{4,16}');

    // Verifikasi login Admin Pengelola wids-shop (akun dibuat oleh Admin Master WIDS)
    Route::post('/admins/login', [ShopApiController::class, 'loginShopAdmin']);

    // Pencatatan Semua Nota dari wids-shop ke Buku Besar WIDS Master
    Route::post('/invoices', [ShopApiController::class, 'recordInvoice']);

    // Sinkronisasi pendaftaran kasir baru dari wids-shop
    Route::post('/cashiers/sync', [ShopApiController::class, 'syncCashier']);
});
