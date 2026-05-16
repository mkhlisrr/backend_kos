<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\KosController;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\KosController as AdminKosController;
use App\Http\Controllers\Api\Admin\OrderController;
use App\Http\Controllers\Api\Admin\RoomController as AdminRoomController;
use App\Http\Controllers\Api\Admin\RoomUnitController as AdminRoomUnitController;
use App\Http\Controllers\Api\Admin\BankAccountController;
use App\Http\Controllers\Api\Admin\ReportController;
use Illuminate\Support\Facades\Route;

// Auth routes
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('verify-otp', [AuthController::class, 'verifyOtp']);
    Route::post('resend-otp', [AuthController::class, 'resendOtp']);
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('check-reset-token', [AuthController::class, 'checkResetToken']);
    Route::post('reset-password', [AuthController::class, 'resetPassword']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
    });
});

// Public routes
Route::get('kos', [KosController::class, 'index']);
Route::get('kos/{slug}', [KosController::class, 'show']);
Route::get('kos/{slug}/reviews', [KosController::class, 'reviews']);
Route::get('cities', [KosController::class, 'cities']);
Route::get('rooms/{id}', [KosController::class, 'showRoom']);

// User authenticated routes
Route::middleware('auth:sanctum')->group(function () {
    Route::get('bookings', [BookingController::class, 'index']);
    Route::post('bookings', [BookingController::class, 'store']);
    Route::get('bookings/{code}', [BookingController::class, 'show']);
    Route::post('bookings/{code}/upload-payment', [BookingController::class, 'uploadPayment']);
    Route::delete('bookings/{code}/cancel', [BookingController::class, 'cancel']);
    Route::post('reviews', [BookingController::class, 'storeReview']);
    Route::put('user/profile', [BookingController::class, 'updateProfile']);
    Route::post('user/profile', [BookingController::class, 'updateProfile']); // POST + _method=PUT untuk file upload
    Route::put('user/password', [BookingController::class, 'updatePassword']);
});

// Admin routes
Route::middleware(['auth:sanctum', \App\Http\Middleware\EnsureIsAdmin::class])->prefix('admin')->group(function () {
    Route::get('dashboard/stats', [DashboardController::class, 'stats']);

    Route::get('orders', [OrderController::class, 'index']);
    Route::get('orders/{code}', [OrderController::class, 'show']);
    Route::patch('orders/{code}/confirm-payment', [OrderController::class, 'confirmPayment']);
    Route::patch('orders/{code}/reject-payment', [OrderController::class, 'rejectPayment']);

    Route::get('kos', [AdminKosController::class, 'index']);
    Route::post('kos', [AdminKosController::class, 'store']);
    Route::get('kos/{id}', [AdminKosController::class, 'show']);
    Route::put('kos/{id}', [AdminKosController::class, 'update']); // Menerima PUT dari method spoofing _method=PUT
    Route::delete('kos/{id}', [AdminKosController::class, 'destroy']);
    Route::patch('kos/{id}/toggle-active', [AdminKosController::class, 'toggleActive']);

    Route::get('rooms', [AdminRoomController::class, 'index']);
    Route::post('rooms', [AdminRoomController::class, 'store']);
    Route::get('rooms/{id}', [AdminRoomController::class, 'show']);
    Route::put('rooms/{id}', [AdminRoomController::class, 'update']);
    Route::delete('rooms/{id}', [AdminRoomController::class, 'destroy']);

    Route::get('rooms/{id}/units', [AdminRoomUnitController::class, 'index']);
    Route::post('rooms/{id}/units', [AdminRoomUnitController::class, 'store']);
    Route::put('rooms/{id}/units/{unitId}', [AdminRoomUnitController::class, 'update']); // Menerima PUT dari method spoofing _method=PUT
    Route::delete('rooms/{id}/units/{unitId}', [AdminRoomUnitController::class, 'destroy']);

    Route::get('bank-accounts', [BankAccountController::class, 'index']);
    Route::post('bank-accounts', [BankAccountController::class, 'store']);
    Route::put('bank-accounts/{id}', [BankAccountController::class, 'update']);
    Route::delete('bank-accounts/{id}', [BankAccountController::class, 'destroy']);
    Route::patch('bank-accounts/{id}/toggle-active', [BankAccountController::class, 'toggleActive']);

    Route::get('reports', [ReportController::class, 'index']);
    Route::get('reports/income', [ReportController::class, 'income']);
    Route::get('reports/bookings', [ReportController::class, 'bookings']);
    Route::get('reports/occupancy', [ReportController::class, 'occupancy']);
});
