<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $products = Product::latest()->paginate(10);
        return view('products.index', compact('products'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('products.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $isAirMinum = str_starts_with($request->name, 'Air');
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'unit' => $isAirMinum ? 'nullable|string|max:50' : 'required|string|max:50',
            'refill_price' => $isAirMinum ? 'required|numeric|min:1' : 'nullable|numeric|min:0',
            'new_gallon_price' => $isAirMinum ? 'required|numeric|min:1' : 'nullable|numeric|min:0',
            'cost_price' => $isAirMinum ? 'required|numeric|min:1' : 'nullable|numeric|min:0',
            'current_stock_isi' => 'required|integer|min:0',
            'current_stock_kosong' => $isAirMinum ? 'required|integer|min:0' : 'nullable|integer|min:0',
        ]);

        $validated['refill_price'] = $validated['refill_price'] ?? 0;
        $validated['new_gallon_price'] = $validated['new_gallon_price'] ?? 0;
        $validated['cost_price'] = $validated['cost_price'] ?? 0;
        $validated['current_stock_kosong'] = $validated['current_stock_kosong'] ?? 0;

        Product::create($validated);

        return redirect()->route('products.index')->with('success', 'Produk berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Product $product)
    {
        return view('products.edit', compact('product'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Product $product)
    {
        $isAirMinum = str_starts_with($request->name, 'Air');
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'unit' => $isAirMinum ? 'nullable|string|max:50' : 'required|string|max:50',
            'refill_price' => $isAirMinum ? 'required|numeric|min:1' : 'nullable|numeric|min:0',
            'new_gallon_price' => $isAirMinum ? 'required|numeric|min:1' : 'nullable|numeric|min:0',
            'cost_price' => $isAirMinum ? 'required|numeric|min:1' : 'nullable|numeric|min:0',
            'current_stock_isi' => 'required|integer|min:0',
            'current_stock_kosong' => $isAirMinum ? 'required|integer|min:0' : 'nullable|integer|min:0',
        ]);

        $validated['refill_price'] = $validated['refill_price'] ?? 0;
        $validated['new_gallon_price'] = $validated['new_gallon_price'] ?? 0;
        $validated['cost_price'] = $validated['cost_price'] ?? 0;
        $validated['current_stock_kosong'] = $validated['current_stock_kosong'] ?? 0;

        $product->update($validated);

        return redirect()->route('products.index')->with('success', 'Produk berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product)
    {
        $product->delete();

        return redirect()->route('products.index')->with('success', 'Produk berhasil dihapus.');
    }
}
