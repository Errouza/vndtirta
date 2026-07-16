<?php

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ExpenseController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Semua role yang login bisa melihat daftar transaksi
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');

    // Rute untuk Super Admin (Manajemen User)
    Route::middleware('role:superadmin')->group(function () {
        Route::resource('users', \App\Http\Controllers\UserController::class);
    });

    // Rute untuk Pemilik
    Route::middleware('role:pemilik,superadmin')->group(function () {
        // Master Data
        Route::resource('products', ProductController::class);
        Route::resource('customers', CustomerController::class);
        // Laporan
        Route::get('/reports/sales', [ReportController::class, 'sales'])->name('reports.sales');
    });

    // Rute untuk Pemilik & Super Admin (Bisa tambah transaksi)
    Route::middleware('role:pemilik,superadmin')->group(function () {
        Route::get('/transactions/create', [TransactionController::class, 'create'])->name('transactions.create');
        Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
        Route::delete('/transactions/{transaction}', [TransactionController::class, 'destroy'])->name('transactions.destroy');
        Route::patch('/transactions/{transaction}/pay', [TransactionController::class, 'markAsPaid'])->name('transactions.pay');
        Route::get('/transactions/{transaction}/print', [TransactionController::class, 'print'])->name('transactions.print');
        
        // Pengeluaran (Expenses)
        Route::resource('expenses', ExpenseController::class)->only(['index', 'store', 'destroy']);
    });

    // Rute untuk Kurir, Pemilik, dan Super Admin (Bisa update status)
    Route::middleware('role:kurir,pemilik,superadmin')->group(function () {
        Route::patch('/transactions/{transaction}/status', [TransactionController::class, 'updateStatus'])->name('transactions.update-status');
    });
    
    // Live Tracking Map Route (Accessible by Pemilik and Super Admin)
    Route::middleware('role:pemilik,superadmin')->group(function () {
        Route::get('/tracking', [\App\Http\Controllers\TrackingController::class, 'index'])->name('tracking.index');
    });
});

require __DIR__.'/auth.php';
