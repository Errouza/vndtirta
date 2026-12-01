# Project Context: Sistem Manajemen Distribusi & Tracking VND Tirta

## Tech Stack (Terpasang)

- **Backend**: Laravel 13 (`^13.8`, PHP `^8.3`), MySQL, Laravel Breeze (Blade Auth), Laravel Sanctum (`^4.0`), Custom Role Middleware (`role:...` via `App\Http\Middleware\CheckRole`).
- **Frontend**: Murni **Blade Component (`<x-app-layout>`) + Alpine.js + Tailwind CSS + Vanilla JS (Fetch/Axios)** via Vite. JANGAN gunakan Inertia/Vue/React.
- **Maps & Tracking**: Leaflet.js v1.9.4 (OpenStreetMap/CartoDB), HTML5 Geolocation API, AJAX Polling / Fetch API (Reverb/Echo terpasang, namun prioritaskan kesederhanaan & kestabilan sesuai instruksi tiap step).

## Arsitektur Database (Extend Eksisting — Jangan Buat Tabel Duplikat)

1. `users`: `id`, `name`, `email`, `password`, `role` (`enum: 'superadmin', 'pemilik', 'kurir', 'pelanggan'`), `phone` (nullable).
2. `customers`: `id`, `user_id` (nullable FK `users`), `name`, `phone`, `address`, `maps_url`, `timestamps`.
3. `products`: `id`, `name`, `unit`, `refill_price`, `new_gallon_price`, `cost_price`, `current_stock_isi`, `current_stock_kosong`, `timestamps`.
4. `transactions`: `id`, `user_id` (nullable/pembuat), `customer_id`, `courier_id` (nullable FK `users`), `invoice_number`, `date`, `status` (`enum: 'menunggu_bayar', 'diproses', 'dikirim', 'selesai', 'batal'`), `total_price`, `payment_method` (`enum: 'cash', 'transfer', 'cashbon'`), `payment_proof` (nullable), `payment_status` (`enum: 'pending', 'lunas', 'ditolak'`), `is_paid` (boolean), `delivery_address` (nullable), `dest_latitude` (nullable), `dest_longitude` (nullable), `timestamps`.
5. `transaction_details`: `id`, `transaction_id`, `product_id`, `qty_kirim_isi`, `qty_tarik_kosong`, `subtotal`, `timestamps`.
6. `courier_locations`: `id`, `user_id`, `latitude`, `longitude`, `timestamps`.
7. `expenses`: `id`, `date`, `description`, `amount`, `timestamps`.
8. `stock_productions` _(BARU - Modul Pengadaan Stok)_: `id`, `product_id`, `user_id`, `qty_produced`, `notes` (nullable), `timestamps`.

## Role & Batasan Fitur

1. `superadmin` & `pemilik`: Dashboard, CRUD Produk/User/Customer, Input Pengadaan Stok (Restock), Validasi Pembayaran Transfer, Rekap Laporan & Expenses, Live Tracking Kurir via Map (**Advance View**: pantau semua kurir aktif + detail pesanan).
2. `kurir`: Mobile-friendly UI, Daftar Tugas Aktif, Mulai Pengiriman (kirim koordinat ke `courier_locations`), Konfirmasi Selesai (input pelunasan COD & `qty_tarik_kosong`).
3. `pelanggan`: Register mandiri (role otomatis `pelanggan`), Katalog & Checkout (pinpoint lokasi peta, pilih Transfer/COD), Upload Bukti Transfer, Riwayat Pesanan, Live Tracking Kurir (**Simple View**: hanya lihat 1 marker kurir yang mengantar pesanannya & marker tujuan).

## Aturan Bisnis Wajib

- Semua operasi ubah `current_stock_isi` dan `current_stock_kosong` WAJIB pakai `DB::transaction()` dan `lockForUpdate()`.
- Pengadaan stok (`stock_productions`): validasi `current_stock_kosong >= qty_produced`, lalu `current_stock_kosong - qty_produced` dan `current_stock_isi + qty_produced`.
- Auto-assign kurir: pilih user role `kurir` dengan jumlah `transactions` berstatus `diproses` atau `dikirim` paling sedikit.
- Tolak transfer: ubah `payment_status = 'ditolak'`, `status = 'batal'`, `is_paid = false`, dan kembalikan `qty_kirim_isi` dari `transaction_details` ke `products.current_stock_isi`.

## Aturan Coding untuk AI

- Gunakan konvensi Laravel 13 (middleware/routing di `bootstrap/app.php`) dan Blade + Alpine.js + Tailwind CSS.
- Kerjakan HANYA instruksi di prompt saat ini. JANGAN merusak atau menimpa fitur eksisting yang sudah berjalan.
- Tulis kode lengkap tanpa menyingkat bagian penting.
- Gunakan bahasa Indonesia untuk seluruh teks UI dan pesan validasi.
