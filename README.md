# Sistem Informasi Pencatatan Penjualan Vanadaa Tirta

Sistem ini adalah aplikasi manajemen POS (Point of Sales) khusus yang dirancang untuk UMKM Toko Air Minum (Vanadaa Tirta). Sistem ini mengatasi permasalahan selisih pencatatan manual stok galon isi maupun kosong, serta melacak status pengiriman kurir.

## Teknologi Utama
- **Backend:** Laravel 11
- **Frontend:** React.js (menggunakan Inertia.js) & Tailwind CSS
- **Database:** MySQL
- **Authentication:** Laravel Breeze (React Stack)

## Fitur & Modul Utama
Sistem ini terdiri dari beberapa entitas inti:
1. **Users & Roles**: Sistem mendukung akses berbasis peran (Role-Based Access Control) untuk:
   - `pemilik`: Akses tak terbatas ke seluruh fitur dan master data.
   - `karyawan`: Mengelola transaksi dan pelanggan (tidak punya akses master data product).
   - `kurir`: Melihat daftar transaksi, memperbarui status pengiriman (dikirim -> selesai).

2. **Manajemen Transaksi (POS)**:
   - Data header transaksi (`transactions`) dan detail (`transaction_details`) akan disimpan menggunakan fitur **Database Transaction** (`DB::transaction`) untuk menjamin semua atau tidak sama sekali (ACID properties) yang dapat menghindarkan sistem dari data yang korup atau tidak sinkron akibat terputusnya koneksi di tengah penyimpanan.

3. **Sinkronisasi Stok Otomatis (Otomatisasi Inventaris)**:
   - Ketika status sebuah transaksi diubah dari `menunggu` atau `dikirim` menjadi `selesai`, sistem secara otomatis akan memicu perubahan pada stok yang tersedia.
   - **`current_stock_isi`** akan otomatis berkurang sesuai dengan jumlah galon isi yang dikirim ke pelanggan.
   - **`current_stock_kosong`** akan otomatis bertambah sesuai dengan jumlah galon kosong yang ditarik/diambil dari pelanggan.

## Skema Database Terkait
- `users`: Disertai dengan `role` (enum).
- `customers`: Data dasar pelanggan termasuk koordinat / `maps_url`.
- `products`: Barang jualan beserta harga refill, harga baru, serta pencatatan terpisah antara stok "isi" (siap jual) dan stok "kosong" (perlu direfill dari depot besar).
- `transactions`: Menyimpan `invoice_number`, `status`, dan `total_price`.
- `transaction_details`: Merincikan `qty_kirim_isi` dan `qty_tarik_kosong` agar pergerakan stok per produk lebih jelas.

## Penjelasan Middleware
Sistem telah dilengkapi dengan `CheckRole` Middleware (di-alias-kan sebagai `role` di `bootstrap/app.php`). Middleware ini akan mengecek `auth()->user()->role` terhadap roles yang diizinkan untuk mengakses sebuah rute.

Contoh Penggunaan:
```php
Route::middleware('role:pemilik')->group(function () {
    // Hanya pemilik yang bisa mengakses ini
});

Route::middleware('role:karyawan,kurir,pemilik')->group(function () {
    // Semua peran bisa memproses dan mengubah status transaksi
});
```

## Menjalankan Proyek
1. Pastikan Anda telah mengatur kredensial database di `.env` (misal: `DB_DATABASE=vndtirta`).
2. Jalankan perintah migrasi tabel:
   ```bash
   php artisan migrate
   ```
3. (Opsional) Lakukan instalasi dependensi Frontend jika belum:
   ```bash
   npm install
   npm run dev
   ```
4. Jalankan server Laravel:
   ```bash
   php artisan serve
   ```
