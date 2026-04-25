<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\LaporanController;
use App\Http\Controllers\Api\TanggapanController;
use App\Http\Controllers\Api\InformasiController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::prefix('auth')->group(function () {
    Route::middleware('auth:api')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::put('/profile', [AuthController::class, 'updateProfile']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/refresh', [AuthController::class, 'refresh']);
    });
});

Route::middleware('auth:api')->get('/user', function (Request $request) {
    return $request->user();
});

Route::get('/health', function () {
    return response()->json(['status' => 'ok']);
});

Route::middleware('auth:api')->group(function () {
    Route::middleware('role:admin')->group(function () {
        // Kelola user (admin only)
        Route::get('/users', [UserController::class, 'index']);
        Route::delete('/users/{user}', [UserController::class, 'destroy']);
    });
});

Route::middleware('auth:api')->group(function () {
    // Informasi/Pengumuman (terlihat oleh user/admin)
    Route::get('/informasis', [InformasiController::class, 'index']);
    Route::get('/informasis/{informasi}', [InformasiController::class, 'show']);

    // Feed semua laporan (untuk UI "Semua Laporan")
    Route::get('/feed/laporans', [LaporanController::class, 'feed']);
    Route::get('/feed/laporans/{laporan}', [LaporanController::class, 'feedShow']);

    // Statistik untuk grafik Home
    Route::get('/stats/laporans/monthly', [LaporanController::class, 'statsMonthly']);

    Route::get('/laporans', [LaporanController::class, 'index']);
    Route::get('/laporans/{laporan}', [LaporanController::class, 'show']);

    // Warga CRUD
    Route::post('/laporans', [LaporanController::class, 'store']);
    Route::put('/laporans/{laporan}', [LaporanController::class, 'update']);
    Route::delete('/laporans/{laporan}', [LaporanController::class, 'destroy']);

    // Admin actions
    Route::middleware('role:admin')->group(function () {
        Route::post('/informasis', [InformasiController::class, 'store']);
        Route::put('/informasis/{informasi}', [InformasiController::class, 'update']);
        Route::delete('/informasis/{informasi}', [InformasiController::class, 'destroy']);

        Route::patch('/laporans/{laporan}/status', [LaporanController::class, 'updateStatus']);
        Route::post('/laporans/{laporan}/tanggapans', [TanggapanController::class, 'store']);
    });
});
