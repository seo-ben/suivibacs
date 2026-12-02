<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EmptyTubReturnController;
use App\Http\Controllers\TubOrderController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [TubOrderController::class, 'dashboard'])->name('dashboard');
    Route::get('/commandes', [TubOrderController::class, 'index'])->name('orders.index');
    Route::post('/commandes', [TubOrderController::class, 'store'])->name('orders.store');
    Route::get('/commandes/{order}', [TubOrderController::class, 'show'])->name('orders.show');
    Route::post('/commandes/{order}/livrer', [TubOrderController::class, 'deliver'])->name('orders.deliver');
    Route::put('/commandes/{order}/paiement', [TubOrderController::class, 'updatePayment'])->name('orders.payment');

    Route::get('/saveurs', [TubOrderController::class, 'flavors'])->name('orders.flavors');
    Route::get('/livraisons', [TubOrderController::class, 'deliveries'])->name('deliveries.index');
    Route::delete('/livraisons/{delivery}', [TubOrderController::class, 'destroyDelivery'])->name('deliveries.destroy');

    Route::get('/export/pdf', [TubOrderController::class, 'exportPdf'])->name('export.pdf');
    Route::get('/commandes/{order}/pdf', [TubOrderController::class, 'exportOrderPdf'])->name('orders.pdf');
    Route::get('/export/json', [TubOrderController::class, 'exportJson'])->name('export.json');

    Route::get('/bacs-rendus', [EmptyTubReturnController::class, 'index'])->name('returns.index');
    Route::post('/bacs-rendus', [EmptyTubReturnController::class, 'store'])->name('returns.store');
    Route::delete('/bacs-rendus/{tubReturn}', [EmptyTubReturnController::class, 'destroy'])->name('returns.destroy');
});
