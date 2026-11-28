<?php

use App\Http\Controllers\AttackMonitorController;
use App\Http\Controllers\ConfigurationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\NetworkSearchController;
use App\Http\Controllers\SpeedTestController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'home'])->name('home');

// Search (WiFi AP Scanner & Target CRUD)
Route::get('/search', [NetworkSearchController::class, 'index'])->name('search.index');
Route::post('/search', [NetworkSearchController::class, 'store'])->name('search.store');
Route::patch('/search/{network}/select', [NetworkSearchController::class, 'select'])->name('search.select');
Route::delete('/search/{network}', [NetworkSearchController::class, 'destroy'])->name('search.destroy');

// Monitoring (CSI Real-time Oscilloscope)
Route::get('/monitoring', [MonitoringController::class, 'index'])->name('monitoring.index');

// Test Speed (Diagnostics & Benchmark CRUD)
Route::get('/test-speed', [SpeedTestController::class, 'index'])->name('speed.index');
Route::post('/test-speed', [SpeedTestController::class, 'store'])->name('speed.store');
Route::post('/test-speed/wan-probe', [SpeedTestController::class, 'wanProbe'])->name('speed.wan');

// Checking Attack (WIDS Layer-2 DoS)
Route::get('/checking-attack', [AttackMonitorController::class, 'index'])->name('attack.index');
Route::post('/checking-attack', [AttackMonitorController::class, 'storeManualTest'])->name('attack.store');
Route::patch('/checking-attack/{log}/resolve', [AttackMonitorController::class, 'resolve'])->name('attack.resolve');

// Logs (Audit & Incident CRUD)
Route::get('/logs', [LogController::class, 'index'])->name('logs.index');
Route::get('/logs/export', [LogController::class, 'export'])->name('logs.export');
Route::patch('/logs/{log}/toggle', [LogController::class, 'toggleStatus'])->name('logs.toggle');
Route::delete('/logs/{log}', [LogController::class, 'destroy'])->name('logs.destroy');
Route::delete('/logs', [LogController::class, 'purge'])->name('logs.purge');

// Edit Configuration (Profile CRUD)
Route::get('/configuration', [ConfigurationController::class, 'index'])->name('configuration.index');
Route::post('/configuration', [ConfigurationController::class, 'store'])->name('configuration.store');
Route::put('/configuration/{configuration}', [ConfigurationController::class, 'update'])->name('configuration.update');
Route::patch('/configuration/{configuration}/activate', [ConfigurationController::class, 'activate'])->name('configuration.activate');
Route::delete('/configuration/{configuration}', [ConfigurationController::class, 'destroy'])->name('configuration.destroy');
