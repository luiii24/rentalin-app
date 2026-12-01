<?php

use App\Http\Controllers\Api\AdminApiController;
use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\FleetApiController;
use App\Http\Controllers\Api\PublicApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// ================= ENDPOINT PUBLIK =================
Route::get('/vehicles', [PublicApiController::class, 'catalog']);
Route::post('/bookings', [PublicApiController::class, 'storeBooking']);
Route::get('/bookings/{query}', [PublicApiController::class, 'showBooking']);
Route::post('/bookings/{code}/payment-proof', [PublicApiController::class, 'uploadPaymentProof']);

// ================= AUTENTIKASI ADMIN =================
Route::post('/admin/login', [AuthApiController::class, 'login']);

// ================= ENDPOINT ADMIN (SESSION WEB ATAU BEARER TOKEN) =================
Route::middleware('auth:sanctum')->prefix('admin')->group(function () {
    Route::get('/me', fn (Request $request) => $request->user());
    Route::post('/logout', [AuthApiController::class, 'logout']);

    // Dashboard & QRIS Toko
    Route::get('/dashboard', [AdminApiController::class, 'dashboard']);
    Route::post('/qris/upload', [AdminApiController::class, 'uploadQris']);
    Route::post('/qris/reset', [AdminApiController::class, 'resetQris']);

    // Transaksi & Scan QR
    Route::get('/transactions', [AdminApiController::class, 'transactions']);
    Route::post('/transactions/{code}/confirm-payment', [AdminApiController::class, 'confirmPayment']);
    Route::post('/transactions/{code}/reject-payment', [AdminApiController::class, 'rejectPayment']);
    Route::post('/transactions/{code}/confirm-pickup', [AdminApiController::class, 'confirmPickup']);
    Route::post('/transactions/{code}/confirm-return', [AdminApiController::class, 'confirmReturn']);
    
    // Kelola Armada & Kategori
    Route::get('/vehicles', [FleetApiController::class, 'index']);
    Route::post('/vehicles', [FleetApiController::class, 'storeVehicle']);
    Route::delete('/vehicles/{id}', [FleetApiController::class, 'destroyVehicle']);

    Route::post('/categories', [FleetApiController::class, 'storeCategory']);
    Route::put('/categories/{category}', [FleetApiController::class, 'updateCategory']);
    Route::delete('/categories/{category}', [FleetApiController::class, 'destroyCategory']);
});