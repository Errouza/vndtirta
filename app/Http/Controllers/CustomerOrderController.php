<?php

namespace App\Http\Controllers;

use App\Models\CourierLocation;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use App\Notifications\OrderStatusNotification;
use App\Services\CourierAssignmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerOrderController extends Controller
{
    /**
     * Ambil atau buat profil Customer yang terhubung dengan user yang sedang login.
     */
    protected function resolveCustomer(): Customer
    {
        $user = auth()->user();

        return Customer::firstOrCreate(
            ['user_id' => $user->id],
            [
                'name' => $user->name,
                'phone' => $user->phone,
            ]
        );
    }

    /**
     * Halaman Katalog Produk & Form Checkout Pelanggan.
     */
    public function catalog(): View
    {
        $customer = $this->resolveCustomer();
        $products = Product::orderBy('name')->get();

        return view('catalog.index', compact('products', 'customer'));
    }

    /**
     * Proses Checkout Pesanan Pelanggan dengan DB::transaction() + Product::lockForUpdate().
     */
    public function store(Request $request, CourierAssignmentService $courierAssignmentService): RedirectResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.price_type' => ['required', 'in:refill,new_gallon'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'delivery_address' => ['required', 'string', 'max:1000'],
            'dest_latitude' => ['required', 'numeric', 'between:-90,90'],
            'dest_longitude' => ['required', 'numeric', 'between:-180,180'],
            'payment_method' => ['required', 'in:transfer,cash'],
        ], [
            'items.required' => 'Silakan pilih minimal 1 produk untuk dipesan.',
            'items.min' => 'Silakan pilih minimal 1 produk untuk dipesan.',
            'items.*.product_id.required' => 'Produk tidak valid.',
            'items.*.product_id.exists' => 'Produk yang dipilih tidak ditemukan.',
            'items.*.price_type.required' => 'Jenis harga produk wajib dipilih.',
            'items.*.price_type.in' => 'Jenis harga produk tidak valid.',
            'items.*.qty.required' => 'Jumlah pesanan wajib diisi.',
            'items.*.qty.integer' => 'Jumlah pesanan harus berupa angka bulat.',
            'items.*.qty.min' => 'Jumlah pesanan minimal adalah 1.',
            'delivery_address.required' => 'Alamat lengkap pengiriman wajib diisi.',
            'dest_latitude.required' => 'Silakan tandai titik koordinat lokasi pengiriman pada peta.',
            'dest_longitude.required' => 'Silakan tandai titik koordinat lokasi pengiriman pada peta.',
            'payment_method.required' => 'Silakan pilih metode pembayaran.',
            'payment_method.in' => 'Metode pembayaran harus Transfer atau Cash (COD).',
        ]);

        $customer = $this->resolveCustomer();

        $transaction = DB::transaction(function () use ($validated, $customer, $courierAssignmentService) {
            // Hitung total kebutuhan stok isi per product_id
            $requiredQtyByProduct = [];
            foreach ($validated['items'] as $item) {
                $pid = (int) $item['product_id'];
                $requiredQtyByProduct[$pid] = ($requiredQtyByProduct[$pid] ?? 0) + (int) $item['qty'];
            }

            // Kunci baris produk dengan lockForUpdate() secara berurutan untuk mencegah deadlock & race condition
            ksort($requiredQtyByProduct);
            $lockedProducts = [];

            foreach ($requiredQtyByProduct as $productId => $totalQtyNeeded) {
                $product = Product::lockForUpdate()->findOrFail($productId);

                if ($product->current_stock_isi < $totalQtyNeeded) {
                    throw ValidationException::withMessages([
                        'items' => "Stok isi untuk produk {$product->name} tidak mencukupi. Tersedia: {$product->current_stock_isi}, jumlah dipesan: {$totalQtyNeeded}.",
                    ]);
                }

                // Kurangi stok isi saat checkout
                $product->current_stock_isi -= $totalQtyNeeded;
                $product->save();

                $lockedProducts[$productId] = $product;
            }

            // Siapkan rincian detail transaksi dan hitung total harga
            $grandTotal = 0;
            $preparedDetails = [];

            foreach ($validated['items'] as $item) {
                $product = $lockedProducts[(int) $item['product_id']];
                $qty = (int) $item['qty'];
                $priceType = $item['price_type'];

                if ($priceType === 'new_gallon' && $product->new_gallon_price > 0) {
                    $unitPrice = (float) $product->new_gallon_price;
                } else {
                    $unitPrice = (float) $product->refill_price;
                }

                $subtotal = $unitPrice * $qty;
                $grandTotal += $subtotal;

                $preparedDetails[] = [
                    'product_id' => $product->id,
                    'qty_kirim_isi' => $qty,
                    'qty_tarik_kosong' => 0,
                    'subtotal' => $subtotal,
                ];
            }

            // Perbarui alamat default pelanggan & URL Google Maps
            $customer->update([
                'address' => $validated['delivery_address'],
                'maps_url' => "https://www.google.com/maps?q={$validated['dest_latitude']},{$validated['dest_longitude']}",
            ]);

            $isTransfer = $validated['payment_method'] === 'transfer';

            $newTransaction = Transaction::create([
                'user_id' => auth()->id(),
                'customer_id' => $customer->id,
                'courier_id' => null,
                'invoice_number' => 'INV-' . strtoupper(Str::random(6)) . '-' . time(),
                'date' => now()->toDateString(),
                'status' => $isTransfer ? 'menunggu_bayar' : 'diproses',
                'total_price' => $grandTotal,
                'payment_method' => $validated['payment_method'],
                'is_paid' => false,
                'payment_status' => 'pending',
                'delivery_address' => $validated['delivery_address'],
                'dest_latitude' => $validated['dest_latitude'],
                'dest_longitude' => $validated['dest_longitude'],
            ]);

            foreach ($preparedDetails as $detailData) {
                TransactionDetail::create([
                    'transaction_id' => $newTransaction->id,
                    'product_id' => $detailData['product_id'],
                    'qty_kirim_isi' => $detailData['qty_kirim_isi'],
                    'qty_tarik_kosong' => $detailData['qty_tarik_kosong'],
                    'subtotal' => $detailData['subtotal'],
                ]);
            }

            // Jika metode bayar Cash (COD), langsung auto-assign kurir
            if (!$isTransfer) {
                $courierAssignmentService->assign($newTransaction);
            }

            return $newTransaction;
        });

        // Kirim notifikasi ke Pemilik & Super Admin
        $admins = User::whereIn('role', ['pemilik', 'superadmin'])->get();
        if ($transaction->payment_method === 'transfer') {
            Notification::send($admins, new OrderStatusNotification(
                title: 'Pesanan Transfer Baru',
                message: "{$customer->name} membuat pesanan {$transaction->invoice_number} (Rp " . number_format($transaction->total_price, 0, ',', '.') . '). Menunggu unggah bukti transfer.',
                level: 'info',
                url: route('transactions.index'),
                invoiceNumber: $transaction->invoice_number,
            ));

            return redirect()
                ->route('customer.orders.show', $transaction->id)
                ->with('success', 'Pesanan berhasil dibuat! Silakan lakukan transfer pembayaran dan unggah bukti transfer Anda di bawah ini.');
        }

        Notification::send($admins, new OrderStatusNotification(
            title: 'Pesanan COD Baru',
            message: "{$customer->name} membuat pesanan COD {$transaction->invoice_number} (Rp " . number_format($transaction->total_price, 0, ',', '.') . ') dan otomatis diproses.',
            level: 'info',
            url: route('transactions.index'),
            invoiceNumber: $transaction->invoice_number,
        ));

        if ($transaction->courier_id && $transaction->courier) {
            $transaction->courier->notify(new OrderStatusNotification(
                title: 'Tugas Pengantaran COD Baru',
                message: "Pesanan {$transaction->invoice_number} untuk {$customer->name} telah ditugaskan kepada Anda.",
                level: 'info',
                url: route('transactions.index'),
                invoiceNumber: $transaction->invoice_number,
            ));
        }

        return redirect()
            ->route('customer.orders.index')
            ->with('success', "Pesanan COD ({$transaction->invoice_number}) berhasil dibuat dan sedang diproses oleh kurir kami.");
    }

    /**
     * Halaman "Pesanan Saya" untuk melihat daftar & status transaksi milik pelanggan tersebut.
     */
    public function index(): View
    {
        $customer = $this->resolveCustomer();

        $transactions = Transaction::with(['courier', 'transactionDetails.product'])
            ->where(function ($query) use ($customer) {
                $query->where('customer_id', $customer->id)
                    ->orWhere('user_id', auth()->id());
            })
            ->latest()
            ->paginate(10);

        return view('customer.orders.index', compact('transactions'));
    }

    /**
     * Halaman Detail Tagihan & Form Upload Bukti Transfer milik pelanggan.
     */
    public function show(Transaction $transaction): View
    {
        $this->authorizeCustomerTransaction($transaction);

        $transaction->load(['customer', 'courier', 'transactionDetails.product']);

        return view('customer.orders.show', compact('transaction'));
    }

    /**
     * Proses Upload Gambar Bukti Transfer (payment_proof) ke storage/app/public/payment_proofs.
     */
    public function uploadProof(Request $request, Transaction $transaction): RedirectResponse
    {
        $this->authorizeCustomerTransaction($transaction);

        if ($transaction->payment_method !== 'transfer') {
            return redirect()->back()->with('error', 'Pesanan ini tidak menggunakan metode pembayaran transfer.');
        }

        if ($transaction->payment_status !== 'pending' || $transaction->status === 'batal') {
            return redirect()->back()->with('error', 'Bukti transfer tidak dapat diunggah karena status pembayaran sudah diproses atau pesanan dibatalkan.');
        }

        $request->validate([
            'payment_proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'payment_proof.required' => 'Silakan pilih file gambar bukti transfer terlebih dahulu.',
            'payment_proof.image' => 'File yang diunggah harus berupa gambar.',
            'payment_proof.mimes' => 'Format gambar bukti transfer harus JPG, JPEG, PNG, atau WEBP.',
            'payment_proof.max' => 'Ukuran gambar bukti transfer maksimal 4 MB.',
        ]);

        if ($transaction->payment_proof && Storage::disk('public')->exists($transaction->payment_proof)) {
            Storage::disk('public')->delete($transaction->payment_proof);
        }

        $path = $request->file('payment_proof')->store('payment_proofs', 'public');

        $transaction->update([
            'payment_proof' => $path,
        ]);

        // Kirim notifikasi ke Pemilik & Super Admin bahwa bukti transfer siap divalidasi
        $admins = User::whereIn('role', ['pemilik', 'superadmin'])->get();
        Notification::send($admins, new OrderStatusNotification(
            title: 'Bukti Transfer Diunggah',
            message: ($transaction->customer->name ?? auth()->user()->name) . " mengunggah bukti transfer untuk {$transaction->invoice_number}. Segera lakukan validasi.",
            level: 'warning',
            url: route('transactions.index'),
            invoiceNumber: $transaction->invoice_number,
        ));

        return redirect()
            ->route('customer.orders.show', $transaction->id)
            ->with('success', 'Bukti pembayaran transfer berhasil diunggah! Mohon tunggu validasi dari admin/pemilik.');
    }

    /**
     * Reverse Geocoding dari koordinat peta (lat, lng) ke alamat teks via OpenStreetMap Nominatim.
     */
    public function reverseGeocode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        try {
            $response = Http::withHeaders([
                'User-Agent' => 'VNDTirtaApp/1.0 (https://vndtirta.local)',
                'Accept-Language' => 'id',
            ])->timeout(6)->get('https://nominatim.openstreetmap.org/reverse', [
                'format' => 'jsonv2',
                'lat' => $validated['lat'],
                'lon' => $validated['lng'],
                'addressdetails' => 1,
                'zoom' => 18,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $displayName = $data['display_name'] ?? null;

                if ($displayName) {
                    return response()->json([
                        'status' => 'success',
                        'address' => $displayName,
                        'details' => $data['address'] ?? [],
                    ]);
                }
            }
        } catch (\Throwable $e) {
            // Fallback ditangani dengan pesan ramah pada client
        }

        return response()->json([
            'status' => 'unavailable',
            'address' => null,
            'message' => 'Alamat otomatis tidak dapat diambil saat ini. Silakan ketik alamat secara manual.',
        ]);
    }

    /**
     * Halaman Simple View Live Tracking untuk Pelanggan.
     * Hanya bisa diakses jika transaksi milik pelanggan tersebut dan status === 'dikirim'.
     */
    public function tracking(Transaction $transaction): View|RedirectResponse
    {
        $this->authorizeCustomerTransaction($transaction);

        if ($transaction->status !== 'dikirim') {
            return redirect()
                ->route('customer.orders.show', $transaction->id)
                ->with('error', 'Halaman Live Tracking hanya dapat diakses saat pesanan sedang dikirim oleh kurir.');
        }

        $transaction->load(['courier.courierLocation', 'customer', 'transactionDetails.product']);

        return view('customer.orders.tracking', compact('transaction'));
    }

    /**
     * Endpoint JSON Polling tiap 5 detik untuk mengambil lokasi terbaru kurir dari courier_locations.
     */
    public function trackingData(Transaction $transaction): JsonResponse
    {
        $this->authorizeCustomerTransaction($transaction);

        if ($transaction->status !== 'dikirim') {
            return response()->json([
                'active' => false,
                'transaction_status' => $transaction->status,
                'message' => 'Pesanan saat ini tidak dalam status dikirim.',
            ]);
        }

        $courierLocation = $transaction->courier_id
            ? CourierLocation::where('user_id', $transaction->courier_id)->first()
            : null;

        return response()->json([
            'active' => true,
            'transaction_status' => $transaction->status,
            'courier' => [
                'id' => $transaction->courier?->id,
                'name' => $transaction->courier?->name ?? 'Kurir VND Tirta',
                'phone' => $transaction->courier?->phone,
                'has_location' => $courierLocation !== null,
                'latitude' => $courierLocation ? (float) $courierLocation->latitude : null,
                'longitude' => $courierLocation ? (float) $courierLocation->longitude : null,
                'updated_at' => $courierLocation
                    ? $courierLocation->updated_at->format('d M Y, H:i:s')
                    : null,
            ],
            'destination' => [
                'latitude' => $transaction->dest_latitude ? (float) $transaction->dest_latitude : null,
                'longitude' => $transaction->dest_longitude ? (float) $transaction->dest_longitude : null,
                'address' => $transaction->delivery_address ?: ($transaction->customer->address ?? '-'),
            ],
        ]);
    }

    /**
     * Pastikan transaksi yang diakses adalah milik pelanggan yang sedang login.
     */
    protected function authorizeCustomerTransaction(Transaction $transaction): void
    {
        $customer = $this->resolveCustomer();

        if ($transaction->user_id !== auth()->id() && $transaction->customer_id !== $customer->id) {
            abort(403, 'Anda tidak memiliki akses ke pesanan ini.');
        }
    }
}
