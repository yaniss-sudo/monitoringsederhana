<?php

use App\Http\Controllers\AttackMonitorController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ConfigurationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\NetworkSearchController;
use App\Http\Controllers\NodeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ServerController;
use App\Http\Controllers\ShopGovernanceController;
use App\Http\Controllers\SpeedTestController;
use App\Http\Controllers\TelegramController;
use App\Http\Controllers\VoucherController;
use App\Http\Controllers\CashierController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.attempt');
});

Route::controller(VoucherController::class)->group(function () {
    Route::get('/hotspot/login', 'showLogin')->name('portal.login');
    Route::post('/hotspot/login', 'processLogin')->name('portal.process');
    Route::get('/hotspot/success', 'showSuccess')->name('portal.success');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/node/select', [NodeController::class, 'select'])->name('nodes.select');

    Route::get('/', [DashboardController::class, 'home'])->name('home');
    Route::get('/search', [NetworkSearchController::class, 'index'])->name('search.index');
    Route::get('/monitoring', [MonitoringController::class, 'index'])->name('monitoring.index');
    Route::get('/test-speed', [SpeedTestController::class, 'index'])->name('speed.index');
    Route::get('/checking-attack', [AttackMonitorController::class, 'index'])->name('attack.index');
    Route::get('/logs', [LogController::class, 'index'])->name('logs.index');
    Route::get('/logs/export', [LogController::class, 'export'])->name('logs.export');
    Route::get('/configuration', [ConfigurationController::class, 'index'])->name('configuration.index');
    Route::get('/servers', [ServerController::class, 'index'])->name('servers.index');
    Route::get('/incidents', [IncidentController::class, 'index'])->name('incidents.index');
    Route::get('/devices', [DeviceController::class, 'index'])->name('devices.index');
    Route::get('/vouchers', [VoucherController::class, 'index'])->name('vouchers.index');
    Route::get('/map', [MapController::class, 'index'])->name('map.index');

    Route::post('/test-speed', [SpeedTestController::class, 'store'])->name('speed.store');
    Route::post('/test-speed/wan-probe', [SpeedTestController::class, 'wanProbe'])->name('speed.wan');

    Route::middleware('admin')->group(function () {
        Route::post('/search', [NetworkSearchController::class, 'store'])->name('search.store');
        Route::patch('/search/{network}/select', [NetworkSearchController::class, 'select'])->name('search.select');
        Route::delete('/search/{network}', [NetworkSearchController::class, 'destroy'])->name('search.destroy');

        Route::post('/checking-attack', [AttackMonitorController::class, 'storeManualTest'])->name('attack.store');
        Route::patch('/checking-attack/{log}/resolve', [AttackMonitorController::class, 'resolve'])->name('attack.resolve');

        Route::patch('/logs/{log}/toggle', [LogController::class, 'toggleStatus'])->name('logs.toggle');
        Route::delete('/logs/{log}', [LogController::class, 'destroy'])->name('logs.destroy');
        Route::delete('/logs', [LogController::class, 'purge'])->name('logs.purge');

        Route::post('/configuration', [ConfigurationController::class, 'store'])->name('configuration.store');
        Route::put('/configuration/{configuration}', [ConfigurationController::class, 'update'])->name('configuration.update');
        Route::patch('/configuration/{configuration}/activate', [ConfigurationController::class, 'activate'])->name('configuration.activate');
        Route::delete('/configuration/{configuration}', [ConfigurationController::class, 'destroy'])->name('configuration.destroy');

        Route::post('/servers', [ServerController::class, 'store'])->name('servers.store');
        Route::put('/servers/{server}', [ServerController::class, 'update'])->name('servers.update');
        Route::patch('/servers/{server}/toggle', [ServerController::class, 'toggle'])->name('servers.toggle');
        Route::delete('/servers/{server}', [ServerController::class, 'destroy'])->name('servers.destroy');

        Route::post('/devices', [DeviceController::class, 'store'])->name('devices.store');
        Route::patch('/devices/{device}/status/{status}', [DeviceController::class, 'setStatus'])->name('devices.status');
        Route::patch('/devices/{device}/name', [DeviceController::class, 'rename'])->name('devices.rename');
        Route::delete('/devices/{device}', [DeviceController::class, 'destroy'])->name('devices.destroy');
        Route::post('/nodes/{node}/approve-connected', [DeviceController::class, 'approveConnected'])->name('devices.approve');
        Route::patch('/nodes/{node}/access', [DeviceController::class, 'access'])->name('nodes.access');

        Route::post('/vouchers/generate', [VoucherController::class, 'generate'])->name('vouchers.generate');
        Route::delete('/vouchers/expired', [VoucherController::class, 'purgeExpired'])->name('vouchers.purge');
        Route::patch('/vouchers/{voucher}/revoke', [VoucherController::class, 'revoke'])->name('vouchers.revoke');
        Route::delete('/vouchers/{voucher}', [VoucherController::class, 'destroy'])->name('vouchers.destroy');

        //Tata Kelola wids-shop (Akun Admin Pengelola & Buku Besar Semua Nota)
        Route::get('/shop-admins', [ShopGovernanceController::class, 'admins'])->name('shop.admins.index');
        Route::post('/shop-admins', [ShopGovernanceController::class, 'storeAdmin'])->name('shop.admins.store');
        Route::patch('/shop-admins/{shopAdmin}/toggle', [ShopGovernanceController::class, 'toggleAdmin'])->name('shop.admins.toggle');
        Route::patch('/shop-admins/{shopAdmin}/password', [ShopGovernanceController::class, 'resetAdminPassword'])->name('shop.admins.password');
        Route::delete('/shop-admins/{shopAdmin}', [ShopGovernanceController::class, 'destroyAdmin'])->name('shop.admins.destroy');

        Route::get('/shop-invoices', [ShopGovernanceController::class, 'invoices'])->name('shop.invoices.index');
        Route::get('/cashiers', [CashierController::class, 'index'])->name('cashiers.index');
        Route::patch('/cashiers/{cashier}/approve', [CashierController::class, 'approve'])->name('cashiers.approve');
        Route::patch('/cashiers/{cashier}/reject', [CashierController::class, 'reject'])->name('cashiers.reject');
        Route::delete('/cashiers/{cashier}', [CashierController::class, 'destroy'])->name('cashiers.destroy');

        Route::patch('/incidents/{incident}/resolve', [IncidentController::class, 'resolve'])->name('incidents.resolve');

        Route::post('/map/image', [MapController::class, 'upload'])->name('map.upload');
        Route::delete('/map/image', [MapController::class, 'destroyImage'])->name('map.image.destroy');
        Route::post('/nodes/{node}/position', [MapController::class, 'position'])->name('nodes.position');

        Route::post('/telegram/test', [TelegramController::class, 'test'])->name('telegram.test');
        Route::post('/telegram/message', [TelegramController::class, 'message'])->name('telegram.message');

        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::post('/profile/update', [ProfileController::class, 'update'])->name('profile.update');

        Route::get('/nodes', [NodeController::class, 'index'])->name('nodes.index');
        Route::post('/nodes', [NodeController::class, 'store'])->name('nodes.store');
        Route::post('/nodes/{node}/rotate', [NodeController::class, 'rotate'])->name('nodes.rotate');
        Route::patch('/nodes/{node}/toggle', [NodeController::class, 'toggle'])->name('nodes.toggle');
        Route::delete('/nodes/{node}', [NodeController::class, 'destroy'])->name('nodes.destroy');

        Route::get('/qr-generator', fn () => view('qr-generator'))->name('qr.generator');
    });
});
