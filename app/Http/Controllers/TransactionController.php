<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use App\Notifications\OrderStatusNotification;
use App\Services\CourierAssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TransactionController extends Controller
{
    public function index()
    {
        if (auth()->user()->role === 'pelanggan') {
            return redirect()->route('customer.orders.index');
        }

        // Tampilan Mobile-Friendly khusus untuk Kurir
        if (auth()->user()->role === 'kurir') {
            $activeTasks = Transaction::with(['customer', 'transactionDetails.product'])
                ->where('courier_id', auth()->id())
                ->whereIn('status', ['diproses', 'dikirim'])
                ->orderByRaw("FIELD(status, 'dikirim', 'diproses')")
                ->latest()
                ->get();

            $completedTasks = Transaction::with(['customer', 'transactionDetails.product'])
                ->where('courier_id', auth()->id())
                ->where('status', 'selesai')
                ->latest()
                ->limit(10)
                ->get();

            return view('courier.tasks', compact('activeTasks', 'completedTasks'));
        }

        $query = Transaction::with(['customer', 'user', 'courier', 'transactionDetails.product'])
            ->latest();

        $transactions = $query->paginate(10);

        $pendingTransfers = collect();
        if (in_array(auth()->user()->role, ['pemilik', 'superadmin'])) {
            $pendingTransfers = Transaction::with(['customer', 'user', 'courier', 'transactionDetails.product'])
                ->where('payment_method', 'transfer')
                ->where('payment_status', 'pending')
                ->latest()
                ->get();
        }

        return view('transactions.index', [
            'transactions' => $transactions,
            'pendingTransfers' => $pendingTransfers,
        ]);
    }

    public function create()
    {
        $customers = \App\Models\Customer::orderBy('name')->get();
        $products = \App\Models\Product::orderBy('name')->get();
        $couriers = \App\Models\User::where('role', 'kurir')->get();

        return view('transactions.create', compact('customers', 'products', 'couriers'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'courier_id' => 'required|exists:users,id',
            'date' => 'required|date|after_or_equal:today',
            'details' => 'required|array|min:1',
            'details.*.product_id' => 'required|exists:products,id',
            'details.*.qty_kirim_isi' => 'required|integer|min:0',
            'details.*.qty_tarik_kosong' => 'required|integer|min:0',
            'details.*.subtotal' => 'required|numeric|min:0',
            'total_price' => 'required|numeric|min:0',
        ]);

        try {
            DB::transaction(function () use ($request) {
                // Validasi & kurangi current_stock_isi dengan lockForUpdate()
                foreach ($request->details as $index => $detail) {
                    $product = Product::lockForUpdate()->findOrFail($detail['product_id']);
                    $qtyIsi = (int) $detail['qty_kirim_isi'];

                    if ($qtyIsi > $product->current_stock_isi) {
                        throw ValidationException::withMessages([
                            "details.{$index}.qty_kirim_isi" => "Stok {$product->name} tidak mencukupi. Sisa stok: {$product->current_stock_isi}",
                        ]);
                    }

                    if ($qtyIsi > 0) {
                        $product->current_stock_isi -= $qtyIsi;
                        $product->save();
                    }
                }

                // Buat Transaction Header
                $transaction = Transaction::create([
                    'user_id' => auth()->id(),
                    'customer_id' => $request->customer_id,
                    'courier_id' => $request->courier_id,
                    'invoice_number' => 'INV-' . strtoupper(Str::random(6)) . '-' . time(),
                    'date' => $request->date,
                    'status' => 'diproses',
                    'total_price' => $request->total_price,
                ]);

                // Buat Transaction Details
                foreach ($request->details as $detail) {
                    TransactionDetail::create([
                        'transaction_id' => $transaction->id,
                        'product_id' => $detail['product_id'],
                        'qty_kirim_isi' => $detail['qty_kirim_isi'],
                        'qty_tarik_kosong' => $detail['qty_tarik_kosong'],
                        'subtotal' => $detail['subtotal'],
                    ]);
                }
            });

            return redirect()->back()->with('success', 'Transaksi berhasil disimpan.');
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan transaksi: ' . $e->getMessage());
        }
    }

    public function updateStatus(Request $request, Transaction $transaction)
    {
        $request->validate([
            'status' => 'required|in:menunggu_bayar,diproses,dikirim,selesai,batal',
            'actual_details' => 'nullable|array',
            'actual_details.*.qty_kirim_isi' => 'nullable|integer|min:0',
            'actual_details.*.qty_tarik_kosong' => 'required_with:actual_details|integer|min:0',
            'payment_method' => 'nullable|in:cash,transfer,cashbon',
            'confirm_payment' => 'nullable|boolean',
        ], [
            'actual_details.*.qty_tarik_kosong.required_with' => 'Jumlah galon kosong kembali wajib diisi.',
            'actual_details.*.qty_tarik_kosong.integer' => 'Jumlah galon kosong kembali harus berupa angka.',
            'actual_details.*.qty_tarik_kosong.min' => 'Jumlah galon kosong kembali tidak boleh minus.',
        ]);

        // Pastikan kurir hanya bisa mengubah status tugas miliknya sendiri
        if (auth()->user()->role === 'kurir' && $transaction->courier_id !== auth()->id()) {
            abort(403, 'Anda tidak berhak mengubah status transaksi ini.');
        }

        // Jika kurir menyelesaikan pengiriman, wajib centang konfirmasi pembayaran/penyerahan
        if (auth()->user()->role === 'kurir' && $request->status === 'selesai' && !$request->boolean('confirm_payment')) {
            return redirect()->back()->with('error', 'Mohon centang konfirmasi pembayaran/penyerahan pesanan terlebih dahulu.');
        }

        // Mencegah perubahan status jika transaksi sudah dibatalkan atau selesai sebelumnya
        if ($transaction->status === 'selesai' || $transaction->status === 'batal') {
            return redirect()->back()->with('error', 'Status transaksi tidak dapat diubah lagi.');
        }

        try {
            DB::transaction(function () use ($request, $transaction) {
                $lockedTransaction = Transaction::with('transactionDetails')
                    ->lockForUpdate()
                    ->findOrFail($transaction->id);

                $oldStatus = $lockedTransaction->status;
                $newStatus = $request->status;

                if ($oldStatus === 'selesai' || $oldStatus === 'batal') {
                    throw new \RuntimeException('Status transaksi sudah selesai atau dibatalkan.');
                }

                $updateData = ['status' => $newStatus];

                if ($request->filled('payment_method')) {
                    $updateData['payment_method'] = $request->payment_method;
                }

                // Jika status diubah menjadi selesai:
                // 1. Jika metode pembayaran COD ('cash') atau dicentang konfirmasi bayar, set payment_status = 'lunas' & is_paid = true
                // 2. Update qty_tarik_kosong pada transaction_details & tambahkan ke products.current_stock_kosong dengan lockForUpdate()
                if ($newStatus === 'selesai' && $oldStatus !== 'selesai') {
                    $effectivePaymentMethod = $updateData['payment_method'] ?? $lockedTransaction->payment_method;

                    if ($effectivePaymentMethod === 'cash' || $request->boolean('confirm_payment')) {
                        if ($effectivePaymentMethod !== 'cashbon') {
                            $updateData['payment_status'] = 'lunas';
                            $updateData['is_paid'] = true;
                        }
                    }

                    foreach ($lockedTransaction->transactionDetails as $detail) {
                        $inputDetail = $request->input("actual_details.{$detail->id}", []);

                        $qtyTarikKosong = isset($inputDetail['qty_tarik_kosong'])
                            ? (int) $inputDetail['qty_tarik_kosong']
                            : (int) $detail->qty_tarik_kosong;

                        $detailUpdate = [
                            'qty_tarik_kosong' => $qtyTarikKosong,
                        ];

                        if (isset($inputDetail['qty_kirim_isi'])) {
                            $detailUpdate['qty_kirim_isi'] = (int) $inputDetail['qty_kirim_isi'];
                        }

                        $detail->update($detailUpdate);

                        if ($qtyTarikKosong > 0) {
                            $product = Product::lockForUpdate()->find($detail->product_id);
                            if ($product) {
                                $product->current_stock_kosong += $qtyTarikKosong;
                                $product->save();
                            }
                        }
                    }
                }

                $lockedTransaction->update($updateData);
            });

            $transaction->refresh()->load(['user', 'customer.user', 'courier']);
            $customerUser = $transaction->customer?->user ?? ($transaction->user?->role === 'pelanggan' ? $transaction->user : null);

            if ($request->status === 'dikirim' && $customerUser) {
                $courierName = $transaction->courier->name ?? 'Kurir kami';
                $customerUser->notify(new OrderStatusNotification(
                    title: 'Pesanan Sedang Dikirim',
                    message: "Pesanan {$transaction->invoice_number} sedang diantar oleh {$courierName}. Klik untuk melacak posisi kurir.",
                    level: 'info',
                    url: route('customer.orders.tracking', $transaction->id),
                    invoiceNumber: $transaction->invoice_number,
                ));
            } elseif ($request->status === 'selesai') {
                if ($customerUser) {
                    $customerUser->notify(new OrderStatusNotification(
                        title: 'Pesanan Selesai Diantar',
                        message: "Pesanan {$transaction->invoice_number} telah selesai diantar. Terima kasih telah berbelanja di VND Tirta!",
                        level: 'success',
                        url: route('customer.orders.show', $transaction->id),
                        invoiceNumber: $transaction->invoice_number,
                    ));
                }

                $admins = User::whereIn('role', ['pemilik', 'superadmin'])->get();
                Notification::send($admins, new OrderStatusNotification(
                    title: 'Pengiriman Selesai',
                    message: "Kurir " . ($transaction->courier->name ?? '-') . " telah menyelesaikan pengiriman {$transaction->invoice_number}.",
                    level: 'success',
                    url: route('transactions.index'),
                    invoiceNumber: $transaction->invoice_number,
                ));
            }

            $message = match ($request->status) {
                'dikirim' => "Pengiriman untuk {$transaction->invoice_number} dimulai! Pelacakan lokasi GPS aktif.",
                'selesai' => "Pengiriman {$transaction->invoice_number} berhasil dikonfirmasi selesai dan stok galon kosong telah diperbarui.",
                default => 'Status transaksi berhasil diperbarui.',
            };

            return redirect()->back()->with('success', $message);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal memperbarui status: ' . $e->getMessage());
        }
    }

    /**
     * Validasi / Terima Pembayaran Transfer:
     * Ubah payment_status = 'lunas', is_paid = true, status = 'diproses',
     * lalu tugaskan kurir otomatis melalui CourierAssignmentService::assign().
     */
    public function approveTransfer(Transaction $transaction, CourierAssignmentService $courierAssignmentService): RedirectResponse
    {
        if ($transaction->payment_method !== 'transfer' || $transaction->payment_status !== 'pending') {
            return redirect()->back()->with('error', 'Transaksi ini bukan pembayaran transfer yang berstatus pending.');
        }

        try {
            $assignedCourier = DB::transaction(function () use ($transaction, $courierAssignmentService) {
                $lockedTransaction = Transaction::lockForUpdate()->findOrFail($transaction->id);

                if ($lockedTransaction->payment_status !== 'pending') {
                    throw new \RuntimeException('Status pembayaran transaksi ini sudah diproses sebelumnya.');
                }

                $lockedTransaction->update([
                    'payment_status' => 'lunas',
                    'is_paid' => true,
                    'status' => 'diproses',
                ]);

                return $courierAssignmentService->assign($lockedTransaction);
            });

            $transaction->refresh()->load(['user', 'customer.user', 'customer']);
            $customerUser = $transaction->customer?->user ?? ($transaction->user?->role === 'pelanggan' ? $transaction->user : null);
            if ($customerUser) {
                $courierText = $assignedCourier ? " dan ditugaskan ke kurir {$assignedCourier->name}" : '';
                $customerUser->notify(new OrderStatusNotification(
                    title: 'Pembayaran Transfer Disetujui',
                    message: "Pembayaran untuk {$transaction->invoice_number} telah divalidasi (Lunas). Pesanan Anda sedang diproses{$courierText}.",
                    level: 'success',
                    url: route('customer.orders.show', $transaction->id),
                    invoiceNumber: $transaction->invoice_number,
                ));
            }

            if ($assignedCourier) {
                $assignedCourier->notify(new OrderStatusNotification(
                    title: 'Tugas Pengantaran Baru',
                    message: "Pesanan {$transaction->invoice_number} untuk " . ($transaction->customer->name ?? 'Pelanggan') . " telah ditugaskan kepada Anda.",
                    level: 'info',
                    url: route('transactions.index'),
                    invoiceNumber: $transaction->invoice_number,
                ));
            }

            $courierInfo = $assignedCourier
                ? "Kurir ditugaskan otomatis ke: {$assignedCourier->name}."
                : 'Belum ada user kurir yang terdaftar untuk ditugaskan.';

            return redirect()->back()->with('success', "Pembayaran transfer {$transaction->invoice_number} berhasil divalidasi (Lunas). {$courierInfo}");
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal memvalidasi pembayaran: ' . $e->getMessage());
        }
    }

    /**
     * Tolak Pembayaran Transfer:
     * Gunakan DB::transaction() + lockForUpdate() untuk mengubah payment_status = 'ditolak',
     * status = 'batal', is_paid = false, dan kembalikan semua qty_kirim_isi ke products.current_stock_isi.
     */
    public function rejectTransfer(Request $request, Transaction $transaction): RedirectResponse
    {
        if ($transaction->payment_method !== 'transfer' || $transaction->payment_status !== 'pending') {
            return redirect()->back()->with('error', 'Transaksi ini bukan pembayaran transfer yang berstatus pending.');
        }

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan pembayaran transfer wajib diisi.',
            'rejection_reason.min' => 'Alasan penolakan minimal 5 karakter agar jelas bagi pelanggan.',
            'rejection_reason.max' => 'Alasan penolakan maksimal 500 karakter.',
        ]);

        try {
            DB::transaction(function () use ($transaction, $validated) {
                $lockedTransaction = Transaction::with('transactionDetails')
                    ->lockForUpdate()
                    ->findOrFail($transaction->id);

                if ($lockedTransaction->payment_status !== 'pending' || $lockedTransaction->status === 'batal') {
                    throw new \RuntimeException('Transaksi ini sudah ditolak atau dibatalkan sebelumnya.');
                }

                $lockedTransaction->update([
                    'payment_status' => 'ditolak',
                    'rejection_reason' => $validated['rejection_reason'],
                    'status' => 'batal',
                    'is_paid' => false,
                ]);

                foreach ($lockedTransaction->transactionDetails as $detail) {
                    if ($detail->qty_kirim_isi > 0) {
                        $product = Product::lockForUpdate()->find($detail->product_id);
                        if ($product) {
                            $product->current_stock_isi += $detail->qty_kirim_isi;
                            $product->save();
                        }
                    }
                }
            });

            $transaction->refresh()->load(['user', 'customer.user']);
            $customerUser = $transaction->customer?->user ?? ($transaction->user?->role === 'pelanggan' ? $transaction->user : null);
            if ($customerUser) {
                $customerUser->notify(new OrderStatusNotification(
                    title: 'Pembayaran Transfer Ditolak',
                    message: "Pembayaran untuk {$transaction->invoice_number} ditolak dengan alasan: {$validated['rejection_reason']}",
                    level: 'danger',
                    url: route('customer.orders.show', $transaction->id),
                    invoiceNumber: $transaction->invoice_number,
                ));
            }

            return redirect()->back()->with('success', "Pembayaran transfer {$transaction->invoice_number} telah ditolak beserta alasannya. Status pesanan diubah menjadi Batal dan stok isi telah dikembalikan.");
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal menolak pembayaran: ' . $e->getMessage());
        }
    }

    public function destroy(Transaction $transaction)
    {
        if (in_array($transaction->status, ['dikirim', 'selesai'])) {
            return redirect()->back()->with('error', 'Transaksi dengan status dikirim atau selesai tidak dapat dihapus.');
        }

        try {
            DB::transaction(function () use ($transaction) {
                $transaction->transactionDetails()->delete();
                $transaction->delete();
            });

            return redirect()->back()->with('success', 'Transaksi berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal menghapus transaksi: ' . $e->getMessage());
        }
    }

    public function markAsPaid(Transaction $transaction)
    {
        if ($transaction->payment_method === 'cashbon') {
            $transaction->update(['is_paid' => true, 'payment_status' => 'lunas']);
            return redirect()->back()->with('success', 'Kasbon berhasil ditandai lunas.');
        }
        return redirect()->back()->with('error', 'Transaksi bukan kasbon.');
    }

    public function print(Transaction $transaction)
    {
        $transaction->load(['customer', 'transactionDetails.product']);
        return view('transactions.print', compact('transaction'));
    }
}
