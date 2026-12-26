<?php

namespace App\Http\Controllers;

use App\Models\Expense;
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
        $productions = StockProduction::with(['product', 'user', 'expense'])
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
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'record_expense' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'product_id.required' => 'Silakan pilih produk terlebih dahulu.',
            'product_id.exists' => 'Produk yang dipilih tidak ditemukan.',
            'qty_produced.required' => 'Jumlah produksi wajib diisi.',
            'qty_produced.integer' => 'Jumlah produksi harus berupa angka bulat.',
            'qty_produced.min' => 'Jumlah produksi minimal adalah 1.',
            'unit_cost.numeric' => 'Biaya per unit harus berupa angka.',
            'unit_cost.min' => 'Biaya per unit tidak boleh negatif.',
            'notes.max' => 'Catatan tidak boleh lebih dari 500 karakter.',
        ]);

        $recordedExpense = false;

        DB::transaction(function () use ($validated, $request, &$recordedExpense) {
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

            $unitCost = isset($validated['unit_cost']) && $validated['unit_cost'] !== '' ? (float) $validated['unit_cost'] : null;
            $totalCost = ($unitCost !== null && $unitCost > 0) ? ($unitCost * $qty) : null;
            $expenseId = null;

            if ($totalCost !== null && $totalCost > 0 && $request->boolean('record_expense', true)) {
                $noteSuffix = !empty($validated['notes']) ? " - {$validated['notes']}" : '';
                $expense = Expense::create([
                    'date' => now()->toDateString(),
                    'description' => "Pengadaan Stok: {$product->name} ({$qty} unit @ Rp " . number_format($unitCost, 0, ',', '.') . "){$noteSuffix}",
                    'amount' => $totalCost,
                ]);
                $expenseId = $expense->id;
                $recordedExpense = true;
            }

            StockProduction::create([
                'product_id' => $product->id,
                'user_id' => auth()->id(),
                'qty_produced' => $qty,
                'unit_cost' => $unitCost,
                'total_cost' => $totalCost,
                'expense_id' => $expenseId,
                'notes' => $validated['notes'] ?? null,
            ]);
        });

        $successMessage = $recordedExpense
            ? 'Pengadaan stok berhasil disimpan dan biaya pengadaan otomatis tercatat pada Pengeluaran Operasional.'
            : 'Pengadaan stok berhasil disimpan. Stok kosong telah dikurangi dan stok isi telah ditambahkan.';

        return redirect()
            ->route('stock-productions.index')
            ->with('success', $successMessage);
    }
}
