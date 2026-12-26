<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Pengadaan Stok (Produksi / Restock)') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
                    {{ session('error') }}
                </div>
            @endif

            <!-- Ringkasan Stok Saat Ini -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-200">
                <div class="p-6 text-gray-900">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-4">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">Ringkasan Stok Produk Saat Ini</h3>
                            <p class="text-sm text-gray-500">Perbandingan stok siap jual (Isi) dengan stok wadah/galon kosong per produk.</p>
                        </div>
                    </div>

                    @if($products->isEmpty())
                        <p class="text-sm text-gray-500">Belum ada data produk. Silakan tambahkan produk terlebih dahulu di menu Produk.</p>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            @foreach($products as $product)
                                <div class="border border-gray-200 rounded-xl p-4 bg-gray-50/60 flex flex-col justify-between">
                                    <div class="mb-3">
                                        <span class="px-2 py-0.5 inline-flex text-xs font-semibold rounded-full bg-blue-100 text-blue-800 mb-1">
                                            {{ explode(' - ', $product->name)[0] ?? 'Produk' }}
                                        </span>
                                        <h4 class="font-bold text-gray-900 text-base">{{ $product->name }}</h4>
                                    </div>
                                    <div class="grid grid-cols-2 gap-3 pt-2 border-t border-gray-200">
                                        <div class="bg-green-50 border border-green-200 rounded-lg p-2.5 text-center">
                                            <span class="block text-xs text-green-700 font-medium">Stok Isi</span>
                                            <span class="text-xl font-bold text-green-800">{{ $product->current_stock_isi }}</span>
                                        </div>
                                        <div class="bg-amber-50 border border-amber-200 rounded-lg p-2.5 text-center">
                                            <span class="block text-xs text-amber-700 font-medium">Stok Kosong</span>
                                            <span class="text-xl font-bold text-amber-800">{{ $product->current_stock_kosong }}</span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <!-- Form Input Produksi / Pengadaan Stok -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-200">
                <div class="p-6 text-gray-900">
                    <h3 class="text-lg font-semibold text-gray-900 mb-1">Input Pengadaan Stok Baru</h3>
                    <p class="text-sm text-gray-500 mb-4">Pengadaan akan mengurangi <strong>Stok Kosong</strong> dan menambah <strong>Stok Isi</strong> sejumlah kuantitas yang diproduksi.</p>

                    <form
                        method="POST"
                        action="{{ route('stock-productions.store') }}"
                        x-data="{
                            qty: Number('{{ old('qty_produced', 0) }}') || 0,
                            unitCost: Number('{{ old('unit_cost', 0) }}') || 0,
                            recordExpense: true,
                            get totalCost() {
                                return (this.qty > 0 && this.unitCost > 0) ? (this.qty * this.unitCost) : 0;
                            }
                        }"
                        class="space-y-4"
                    >
                        @csrf

                        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-start">
                            <!-- Pilih Produk -->
                            <div class="md:col-span-4">
                                <label for="product_id" class="block font-medium text-sm text-gray-700">
                                    Pilih Produk <span class="text-red-500">*</span>
                                </label>
                                <select id="product_id" name="product_id" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block mt-1 w-full" required>
                                    <option value="" disabled {{ old('product_id') ? '' : 'selected' }}>-- Pilih Produk --</option>
                                    @foreach($products as $product)
                                        <option value="{{ $product->id }}" {{ old('product_id') == $product->id ? 'selected' : '' }}>
                                            {{ $product->name }} (Kosong: {{ $product->current_stock_kosong }} | Isi: {{ $product->current_stock_isi }})
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('product_id')" class="mt-2" />
                            </div>

                            <!-- Jumlah Produksi -->
                            <div class="md:col-span-2">
                                <label for="qty_produced" class="block font-medium text-sm text-gray-700">
                                    Jumlah (Qty) <span class="text-red-500">*</span>
                                </label>
                                <input id="qty_produced" type="number" name="qty_produced" min="1" x-model.number="qty" value="{{ old('qty_produced') }}" placeholder="Contoh: 20" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block mt-1 w-full" required>
                                <x-input-error :messages="$errors->get('qty_produced')" class="mt-2" />
                            </div>

                            <!-- Biaya Pengadaan per Unit (Opsional) -->
                            <div class="md:col-span-3">
                                <label for="unit_cost" class="block font-medium text-sm text-gray-700">
                                    Biaya / Unit (Rp, Opsional)
                                </label>
                                <input id="unit_cost" type="number" name="unit_cost" min="0" step="100" x-model.number="unitCost" value="{{ old('unit_cost') }}" placeholder="Contoh: 15000" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block mt-1 w-full">
                                <x-input-error :messages="$errors->get('unit_cost')" class="mt-2" />
                            </div>

                            <!-- Catatan Opsional -->
                            <div class="md:col-span-3">
                                <label for="notes" class="block font-medium text-sm text-gray-700">
                                    Catatan (Opsional)
                                </label>
                                <input id="notes" type="text" name="notes" value="{{ old('notes') }}" placeholder="Contoh: Restock agen pagi" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block mt-1 w-full">
                                <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-3 border-t border-gray-100">
                            <div class="flex flex-wrap items-center gap-4">
                                <label class="inline-flex items-center text-sm text-gray-700 cursor-pointer">
                                    <input type="hidden" name="record_expense" value="0">
                                    <input type="checkbox" name="record_expense" value="1" x-model="recordExpense" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500 mr-2">
                                    <span>Catat otomatis biaya ke menu <strong>Pengeluaran Operasional</strong></span>
                                </label>

                                <template x-if="totalCost > 0">
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        Total Biaya Pengadaan: Rp <span x-text="Number(totalCost).toLocaleString('id-ID')"></span>
                                    </span>
                                </template>
                            </div>

                            <x-primary-button class="justify-center py-2.5 px-6">
                                {{ __('Proses Pengadaan Stok') }}
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Tabel Riwayat Pengadaan Stok -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-200">
                <div class="p-6 text-gray-900">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Riwayat Pengadaan Stok</h3>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Waktu Pengadaan</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Produk</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Qty Diproduksi</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Biaya Pengadaan</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Catatan</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Diinput Oleh</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @forelse($productions as $production)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                            {{ $production->created_at->format('d M Y, H:i') }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                            {{ $production->product->name ?? 'Produk Dihapus' }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            <span class="px-2.5 py-1 inline-flex text-xs leading-5 font-bold rounded-full bg-green-100 text-green-800">
                                                +{{ $production->qty_produced }} Isi / -{{ $production->qty_produced }} Kosong
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            @if($production->total_cost && $production->total_cost > 0)
                                                <div class="font-bold text-gray-900">Rp {{ number_format($production->total_cost, 0, ',', '.') }}</div>
                                                <div class="text-[11px] text-gray-500">
                                                    @ Rp {{ number_format($production->unit_cost, 0, ',', '.') }}/unit
                                                    @if($production->expense_id)
                                                        <span class="ml-1 inline-flex px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 font-semibold">Tercatat di Pengeluaran</span>
                                                    @endif
                                                </div>
                                            @else
                                                <span class="text-xs text-gray-400">-</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-600">
                                            {{ $production->notes ?: '-' }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                            {{ $production->user->name ?? '-' }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-6 py-8 text-center text-gray-500 text-sm">
                                            Belum ada riwayat pengadaan stok.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $productions->links() }}
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
