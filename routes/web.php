<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MemberController;
use Illuminate\Support\Facades\Route;

// Halaman Awal & Autentikasi (Login & Logout)
Route::get('/', [AuthController::class, 'showLogin'])->name('home');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Route Khusus Member (role = 'member')
Route::middleware(['auth', 'role:member'])
    ->prefix('member')
    ->name('member.')
    ->group(function () {
        Route::get('/dashboard', [MemberController::class, 'dashboard'])->name('dashboard');
        Route::post('/booking', [MemberController::class, 'storeBooking'])->name('booking.store');
        Route::post('/kendala', [MemberController::class, 'storeKendala'])->name('kendala.store');
    });

// Route Khusus Karyawan / Admin (role = 'admin')
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        // Monitoring Status & Kondisi PC + Data Booking + Data Selesai Bermain + Laporan Kendala
        Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::post('/sync-status', [AdminController::class, 'syncStatus'])->name('sync');
        Route::post('/pc/{no_pc}/selesai', [AdminController::class, 'selesaiBermain'])->name('pc.selesai');
        Route::post('/pc/{no_pc}/kondisi', [AdminController::class, 'toggleKondisi'])->name('pc.kondisi');
        Route::post('/booking/{id_sesi}/mulai', [AdminController::class, 'mulaiBooking'])->name('booking.mulai');
        Route::post('/booking/{id_sesi}/batal', [AdminController::class, 'batalBooking'])->name('booking.batal');
        Route::post('/kendala/{id_laporan}', [AdminController::class, 'updateKendala'])->name('kendala.update');

        // Transaksi Pelanggan Datang Langsung (Member & Non-Member)
        Route::get('/walk-in', [AdminController::class, 'showWalkIn'])->name('walkin');
        Route::post('/walk-in', [AdminController::class, 'storeWalkIn'])->name('walkin.store');

        // Pesan Makanan & Pelayanan Kantin berdasarkan Nomor PC
        Route::get('/makanan', [AdminController::class, 'showMakanan'])->name('makanan');
        Route::post('/makanan', [AdminController::class, 'storeMakanan'])->name('makanan.store');
        Route::post('/makanan/{id_pembayaran}/status', [AdminController::class, 'updateStatusMakanan'])->name('makanan.status');

        // Lihat Laporan (Riwayat Sesi & Pembayaran)
        Route::get('/laporan', [AdminController::class, 'laporan'])->name('laporan');
    });
