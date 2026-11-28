<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeskController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\RecordsController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'show'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:8,1');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::redirect('/', '/dashboard');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');

    Route::middleware('can:staff')->group(function () {
        Route::get('/desk', [DeskController::class, 'index'])->name('desk.index');
        Route::post('/desk', [DeskController::class, 'admit'])->name('desk.admit');
        Route::post('/desk/{stay}/bill', [DeskController::class, 'bill'])->name('desk.bill');
        Route::post('/desk/{stay}/close', [DeskController::class, 'close'])->name('desk.close');
        Route::post('/invoices/{invoice}/collect', [DeskController::class, 'collect'])->name('invoices.collect');
        Route::get('/reports', [DeskController::class, 'reports'])->name('reports.index');
        Route::get('/reports/unpaid-tenants', [ReportController::class, 'unpaid'])->name('reports.unpaid');
        Route::get('/records/{type}', [RecordsController::class, 'index'])->whereIn('type', ['buildings', 'rooms', 'tenants'])->name('records.index');
    });

    Route::middleware('can:manage')->group(function () {
        Route::get('/audit', [DeskController::class, 'audit'])->name('desk.audit');
        Route::post('/records/{type}/{id?}', [RecordsController::class, 'save'])->whereIn('type', ['buildings', 'rooms', 'tenants'])->whereNumber('id')->name('records.save');
        Route::delete('/records/{type}/{id}', [RecordsController::class, 'remove'])->whereIn('type', ['buildings', 'rooms', 'tenants'])->whereNumber('id')->name('records.remove');
    });
});
