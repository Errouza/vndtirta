<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockProduction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StockProductionController extends Controller
{
    /**
     * Tampilkan halaman ringkasan stok, form input pengadaan, dan riwayat pengadaan stok.
     */
    public function index(): View
    {
        $products = Product::orderBy('name')->get();
        $productions = StockProduction::with(['product', 'user'])
            ->latest()
            ->paginate(10);

        return view('stock-productions.index', compact('products', 'productions'));
    }

    /**
     * Proses pengadaan stok (konversi stok galon kosong menjadi stok isi)
     * menggunakan DB::transaction() dan lockForUpdate().
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'qty_produced' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'product_id.required' => 'Silakan pilih produk terlebih dahulu.',
            'product_id.exists' => 'Produk yang dipilih tidak ditemukan.',
            'qty_produced.required' => 'Jumlah produksi wajib diisi.',
            'qty_produced.integer' => 'Jumlah produksi harus berupa angka bulat.',
            'qty_produced.min' => 'Jumlah produksi minimal adalah 1.',
            'notes.max' => 'Catatan tidak boleh lebih dari 500 karakter.',
        ]);

        DB::transaction(function () use ($validated) {
            $product = Product::lockForUpdate()->findOrFail($validated['product_id']);
            $qty = (int) $validated['qty_produced'];

            if ($product->current_stock_kosong < $qty) {
                throw ValidationException::withMessages([
                    'qty_produced' => "Stok kosong untuk {$product->name} tidak mencukupi. Stok kosong saat ini: {$product->current_stock_kosong}, jumlah produksi diminta: {$qty}.",
                ]);
            }

            $product->current_stock_kosong -= $qty;
            $product->current_stock_isi += $qty;
            $product->save();

            StockProduction::create([
                'product_id' => $product->id,
                'user_id' => auth()->id(),
                'qty_produced' => $qty,
                'notes' => $validated['notes'] ?? null,
            ]);
        });

        return redirect()
            ->route('stock-productions.index')
            ->with('success', 'Pengadaan stok berhasil disimpan. Stok kosong telah dikurangi dan stok isi telah ditambahkan.');
    }
}
