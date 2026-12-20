<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\OpnameController;
use App\Http\Controllers\RecapController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Beranda & barang
    Route::get('/', [ItemController::class, 'index'])->name('dashboard');

    Route::middleware('owner')->group(function () {
        Route::get('/barang/baru', [ItemController::class, 'create'])->name('items.create');
        Route::post('/barang', [ItemController::class, 'store'])->name('items.store');
        Route::get('/barang/{item}/ubah', [ItemController::class, 'edit'])->name('items.edit');
        Route::put('/barang/{item}', [ItemController::class, 'update'])->name('items.update');
    });
    Route::get('/barang/{item}', [ItemController::class, 'show'])->name('items.show');

    // Transaksi
    Route::get('/barang-masuk', [TransactionController::class, 'createIn'])->name('transactions.in');
    Route::post('/barang-masuk', [TransactionController::class, 'storeIn'])->name('transactions.in.store');
    Route::get('/barang-keluar', [TransactionController::class, 'createOut'])->name('transactions.out');
    Route::post('/barang-keluar', [TransactionController::class, 'storeOut'])->name('transactions.out.store');
    Route::get('/riwayat', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transaksi/{transaction}/koreksi', [TransactionController::class, 'correctForm'])->name('transactions.correct');
    Route::post('/transaksi/{transaction}/koreksi', [TransactionController::class, 'correctStore'])->name('transactions.correct.store');

    // Stock opname
    Route::get('/opname', [OpnameController::class, 'index'])->name('opname');
    Route::post('/opname', [OpnameController::class, 'store'])->name('opname.store');

    // Rekap bulanan
    Route::get('/rekap', [RecapController::class, 'index'])->name('recap');
    Route::get('/rekap/unduh', [RecapController::class, 'download'])->name('recap.download');
});
