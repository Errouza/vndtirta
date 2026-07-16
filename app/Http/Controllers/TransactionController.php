<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TransactionController extends Controller
{
    public function index()
    {
        $query = Transaction::with(['customer', 'user', 'courier', 'transactionDetails.product'])
            ->latest();

        if (auth()->user()->role === 'kurir') {
            $query->where('courier_id', auth()->id());
        }

        $transactions = $query->paginate(10);
            
        return view('transactions.index', [
            'transactions' => $transactions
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

        // Cek stok produk
        foreach ($request->details as $index => $detail) {
            $product = Product::find($detail['product_id']);
            if ($product && $detail['qty_kirim_isi'] > $product->current_stock_isi) {
                return redirect()->back()->withInput()->withErrors([
                    "details.{$index}.qty_kirim_isi" => "Stok {$product->name} tidak mencukupi. Sisa stok: {$product->current_stock_isi}"
                ]);
            }
        }

        try {
            DB::transaction(function () use ($request) {
                // Buat Transaction Header
                $transaction = Transaction::create([
                    'user_id' => auth()->id(),
                    'customer_id' => $request->customer_id,
                    'courier_id' => $request->courier_id,
                    'invoice_number' => 'INV-' . strtoupper(Str::random(6)) . '-' . time(),
                    'date' => $request->date,
                    'status' => 'menunggu', // Default status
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
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal menyimpan transaksi: ' . $e->getMessage());
        }
    }

    public function updateStatus(Request $request, Transaction $transaction)
    {
        $request->validate([
            'status' => 'required|in:menunggu,dikirim,selesai,batal',
            'actual_details' => 'nullable|array',
            'actual_details.*.qty_kirim_isi' => 'required_with:actual_details|integer|min:0',
            'actual_details.*.qty_tarik_kosong' => 'required_with:actual_details|integer|min:0',
            'payment_method' => 'nullable|in:cash,transfer,cashbon',
        ]);

        // Mencegah perubahan status jika transaksi sudah dibatalkan atau selesai sebelumnya
        if ($transaction->status === 'selesai' || $transaction->status === 'batal') {
            return redirect()->back()->with('error', 'Status transaksi tidak dapat diubah lagi.');
        }

        try {
            DB::transaction(function () use ($request, $transaction) {
                $oldStatus = $transaction->status;
                $newStatus = $request->status;
                $updateData = ['status' => $newStatus];

                if ($request->has('payment_method')) {
                    $updateData['payment_method'] = $request->payment_method;
                }

                // Jika status diubah menjadi selesai, proses update kuantitas aktual jika ada
                if ($newStatus === 'selesai' && $request->has('actual_details')) {
                    foreach ($request->actual_details as $detailId => $data) {
                        $detail = TransactionDetail::find($detailId);
                        if ($detail && $detail->transaction_id === $transaction->id) {
                            $detail->update([
                                'qty_kirim_isi' => $data['qty_kirim_isi'],
                                'qty_tarik_kosong' => $data['qty_tarik_kosong'],
                            ]);
                        }
                    }
                }

                $transaction->update($updateData);

                // Logika Manajemen Stok Otomatis
                if ($newStatus === 'selesai' && $oldStatus !== 'selesai') {
                    // Ambil detail terbaru dari database setelah potensi update di atas
                    $details = $transaction->transactionDetails()->get();

                    foreach ($details as $detail) {
                        $product = Product::find($detail->product_id);
                        
                        if ($product) {
                            // Mengurangi stok isi sebanyak qty_kirim_isi
                            $product->current_stock_isi -= $detail->qty_kirim_isi;
                            
                            // Menambah stok kosong sebanyak qty_tarik_kosong
                            $product->current_stock_kosong += $detail->qty_tarik_kosong;
                            
                            $product->save();
                        }
                    }
                }
            });

            return redirect()->back()->with('success', 'Status transaksi berhasil diperbarui.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal memperbarui status: ' . $e->getMessage());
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
            $transaction->update(['is_paid' => true]);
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
