<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MemberController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'showLogin'])->name('home');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware(['auth', 'role:member'])
    ->prefix('member')
    ->name('member.')
    ->group(function () {
        Route::get('/dashboard', [MemberController::class, 'dashboard'])->name('dashboard');
        Route::post('/booking', [MemberController::class, 'storeBooking'])->name('booking.store');
        Route::get('/riwayat', [MemberController::class, 'riwayat'])->name('riwayat');
    });

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::post('/pc/{no_pc}/selesai', [AdminController::class, 'selesaiBermain'])->name('pc.selesai');
        Route::post('/pc/{no_pc}/kondisi', [AdminController::class, 'toggleKondisi'])->name('pc.kondisi');

        Route::get('/walk-in', [AdminController::class, 'showWalkIn'])->name('walkin');
        Route::post('/walk-in', [AdminController::class, 'storeWalkIn'])->name('walkin.store');

        Route::get('/makanan', [AdminController::class, 'showMakanan'])->name('makanan');
        Route::post('/makanan', [AdminController::class, 'storeMakanan'])->name('makanan.store');

        Route::get('/laporan', [AdminController::class, 'laporan'])->name('laporan');

        Route::get('/master', [AdminController::class, 'master'])->name('master');
        Route::post('/master/ruangan', [AdminController::class, 'storeRuangan'])->name('master.ruangan.store');
        Route::put('/master/ruangan/{nama_ruangan}', [AdminController::class, 'updateRuangan'])->name('master.ruangan.update');
        Route::post('/master/komputer', [AdminController::class, 'storeKomputer'])->name('master.komputer.store');
        Route::post('/master/menu', [AdminController::class, 'storeMenu'])->name('master.menu.store');
        Route::post('/master/user', [AdminController::class, 'storeUser'])->name('master.user.store');
        Route::delete('/master/user/{id_user}', [AdminController::class, 'destroyUser'])->name('master.user.destroy');
    });