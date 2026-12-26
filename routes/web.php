<?php

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StockProductionController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ExpenseController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    if (auth()->user()->role === 'pelanggan') {
        return redirect()->route('catalog.index');
    }

    $pendingTransfers = collect();
    if (in_array(auth()->user()->role, ['pemilik', 'superadmin'])) {
        $pendingTransfers = \App\Models\Transaction::with(['customer', 'user', 'courier', 'transactionDetails.product'])
            ->where('payment_method', 'transfer')
            ->where('payment_status', 'pending')
            ->latest()
            ->get();
    }

    return view('dashboard', compact('pendingTransfers'));
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    // Halaman Katalog, Checkout, & Pesanan Saya khusus Pelanggan
    Route::get('/catalog', [CustomerOrderController::class, 'catalog'])->name('catalog.index');
    Route::post('/catalog/checkout', [CustomerOrderController::class, 'store'])->name('customer.orders.store');
    Route::get('/my-orders', [CustomerOrderController::class, 'index'])->name('customer.orders.index');
    Route::get('/my-orders/{transaction}', [CustomerOrderController::class, 'show'])->name('customer.orders.show');
    Route::post('/my-orders/{transaction}/payment-proof', [CustomerOrderController::class, 'uploadProof'])->name('customer.orders.upload-proof');
    Route::get('/my-orders/{transaction}/tracking', [CustomerOrderController::class, 'tracking'])->name('customer.orders.tracking');
    Route::get('/my-orders/{transaction}/tracking-data', [CustomerOrderController::class, 'trackingData'])->name('customer.orders.tracking-data');
    Route::get('/geocode/reverse', [CustomerOrderController::class, 'reverseGeocode'])->name('geocode.reverse');

    // Notifikasi In-App (untuk semua role yang login)
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Semua role yang login bisa melihat daftar transaksi
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');

    // Rute untuk Super Admin (Manajemen User)
    Route::middleware('role:superadmin')->group(function () {
        Route::resource('users', \App\Http\Controllers\UserController::class);
    });

    // Rute untuk Pemilik & Super Admin
    Route::middleware('role:superadmin,pemilik')->group(function () {
        // Master Data
        Route::resource('products', ProductController::class);
        Route::resource('customers', CustomerController::class);
        // Pengadaan Stok (Restock / Produksi)
        Route::resource('stock-productions', StockProductionController::class)->only(['index', 'store']);
        // Laporan
        Route::get('/reports/sales', [ReportController::class, 'sales'])->name('reports.sales');
    });

    // Rute untuk Pemilik & Super Admin (Bisa tambah transaksi & validasi pembayaran transfer)
    Route::middleware('role:pemilik,superadmin')->group(function () {
        Route::get('/transactions/create', [TransactionController::class, 'create'])->name('transactions.create');
        Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
        Route::delete('/transactions/{transaction}', [TransactionController::class, 'destroy'])->name('transactions.destroy');
        Route::patch('/transactions/{transaction}/pay', [TransactionController::class, 'markAsPaid'])->name('transactions.pay');
        Route::patch('/transactions/{transaction}/approve-transfer', [TransactionController::class, 'approveTransfer'])->name('transactions.approve-transfer');
        Route::patch('/transactions/{transaction}/reject-transfer', [TransactionController::class, 'rejectTransfer'])->name('transactions.reject-transfer');
        Route::get('/transactions/{transaction}/print', [TransactionController::class, 'print'])->name('transactions.print');
        
        // Pengeluaran (Expenses)
        Route::resource('expenses', ExpenseController::class)->only(['index', 'store', 'destroy']);
    });

    // Rute untuk Kurir, Pemilik, dan Super Admin (Bisa update status & kirim koordinat GPS kurir)
    Route::middleware('role:kurir,pemilik,superadmin')->group(function () {
        Route::patch('/transactions/{transaction}/status', [TransactionController::class, 'updateStatus'])->name('transactions.update-status');
        Route::post('/tracking/update', [\App\Http\Controllers\TrackingController::class, 'updateLocation'])->name('tracking.update');
    });
    
    // Live Tracking Map Route (Accessible by Pemilik and Super Admin)
    Route::middleware('role:pemilik,superadmin')->group(function () {
        Route::get('/tracking', [\App\Http\Controllers\TrackingController::class, 'index'])->name('tracking.index');
        Route::get('/tracking/active-couriers', [\App\Http\Controllers\TrackingController::class, 'activeCouriers'])->name('tracking.active-couriers');
    });
});

require __DIR__.'/auth.php';
