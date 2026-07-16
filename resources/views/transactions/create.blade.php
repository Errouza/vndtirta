<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Tambah Pesanan') }}
        </h2>
    </x-slot>

    <div class="py-12" x-data="transactionForm">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-200">
                <div class="p-6 text-gray-900">
                    <div class="mb-4">
                        <a href="{{ route('transactions.index') }}" class="inline-flex items-center text-sm text-gray-600 hover:text-gray-900 transition-colors">
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                            Kembali
                        </a>
                    </div>

                    <form method="POST" action="{{ route('transactions.store') }}">
                        @csrf

                        @if(session('success'))
                            <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded mb-6">
                                {{ session('success') }}
                            </div>
                        @endif

                        @if(session('error'))
                            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded mb-6">
                                {{ session('error') }}
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded mb-6">
                                <ul class="list-disc list-inside">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <!-- Header Info -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                            <!-- Customer -->
                            <div>
                                <label for="customer_id" class="block font-medium text-sm text-gray-700">{{ __('Pilih Pelanggan') }} <span class="text-red-500">*</span></label>
                                <select id="customer_id" name="customer_id" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block mt-1 w-full" required autofocus>
                                    <option value="">-- Pilih Pelanggan --</option>
                                    @foreach($customers as $customer)
                                        <option value="{{ $customer->id }}" {{ old('customer_id') == $customer->id ? 'selected' : '' }}>
                                            {{ $customer->name }} - {{ $customer->phone }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('customer_id')" class="mt-2" />
                            </div>

                            <!-- Courier -->
                            <div>
                                <label for="courier_id" class="block font-medium text-sm text-gray-700">{{ __('Pilih Kurir') }} <span class="text-red-500">*</span></label>
                                <select id="courier_id" name="courier_id" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block mt-1 w-full" required>
                                    <option value="">-- Pilih Kurir --</option>
                                    @foreach($couriers as $courier)
                                        <option value="{{ $courier->id }}" {{ old('courier_id') == $courier->id ? 'selected' : '' }}>
                                            {{ $courier->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('courier_id')" class="mt-2" />
                            </div>

                            <!-- Date -->
                            <div>
                                <label for="date" class="block font-medium text-sm text-gray-700">{{ __('Tanggal Pengiriman') }} <span class="text-red-500">*</span></label>
                                <input id="date" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block mt-1 w-full" type="date" name="date" value="{{ old('date', date('Y-m-d')) }}" min="{{ date('Y-m-d') }}" required />
                                <x-input-error :messages="$errors->get('date')" class="mt-2" />
                            </div>
                        </div>

                        <hr class="mb-6">
                        
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Detail Pesanan</h3>

                        <!-- Detail Rows -->
                        <div class="space-y-4">
                            <template x-for="(detail, index) in details" :key="index">
                                <div class="p-4 border rounded-md bg-gray-50 flex flex-wrap gap-4 items-end">
                                    
                                    <!-- Product Select -->
                                    <div class="flex-1 min-w-[200px]">
                                        <label class="block font-medium text-xs text-gray-700 mb-1">Produk <span class="text-red-500">*</span></label>
                                        <select x-model="detail.product_id" x-bind:name="'details[' + index + '][product_id]'" @change="updateSubtotal(index)" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-full text-sm" required>
                                            <option value="">-- Pilih Produk --</option>
                                            <template x-for="product in products" :key="product.id">
                                                <option x-bind:value="product.id" x-text="product.name + ' (Stok: ' + product.current_stock_isi + ', Rp ' + product.refill_price.toLocaleString('id-ID') + ')'" x-bind:disabled="product.current_stock_isi <= 0"></option>
                                            </template>
                                        </select>
                                    </div>

                                    <!-- Qty Kirim Isi -->
                                    <div class="w-24">
                                        <label class="block font-medium text-xs text-gray-700 mb-1">Qty (Kirim) <span class="text-red-500">*</span></label>
                                        <input type="number" x-model="detail.qty_kirim_isi" x-bind:name="'details[' + index + '][qty_kirim_isi]'" @input="updateSubtotal(index)" min="1" x-bind:max="getMaxStock(detail.product_id)" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-full text-sm" required>
                                    </div>

                                    <!-- Qty Tarik Kosong -->
                                    <div class="w-24">
                                        <label class="block font-medium text-xs text-gray-700 mb-1" title="Galon Kosong yang Ditarik">Qty (Tarik) <span class="text-red-500">*</span></label>
                                        <input type="number" x-model="detail.qty_tarik_kosong" x-bind:name="'details[' + index + '][qty_tarik_kosong]'" min="0" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-full text-sm" required>
                                    </div>

                                    <!-- Subtotal (Readonly) -->
                                    <div class="w-32">
                                        <label class="block font-medium text-xs text-gray-700 mb-1">Subtotal (Rp)</label>
                                        <input type="number" x-model="detail.subtotal" x-bind:name="'details[' + index + '][subtotal]'" readonly class="bg-gray-100 border-gray-300 rounded-md shadow-sm block w-full text-sm cursor-not-allowed">
                                    </div>

                                    <!-- Remove Button -->
                                    <div class="w-10 text-center">
                                        <button type="button" @click="removeDetail(index)" x-show="details.length > 1" class="text-red-500 hover:text-red-700" title="Hapus Baris">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 inline-block" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>

                                </div>
                            </template>
                        </div>
                        
                        <div class="mt-4">
                            <button type="button" @click="addDetail" class="inline-flex items-center px-4 py-2 bg-gray-200 border border-transparent rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-300 focus:bg-gray-300 active:bg-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                + Tambah Produk
                            </button>
                        </div>

                        <hr class="my-6">

                        <!-- Grand Total -->
                        <div class="flex justify-end items-center text-xl font-bold mb-6">
                            <span class="mr-4">Total Tagihan: </span>
                            <span x-text="'Rp ' + totalPrice.toLocaleString('id-ID')"></span>
                            <input type="hidden" name="total_price" x-model="totalPrice">
                        </div>

                        <!-- Submit -->
                        <div class="flex items-center justify-end">
                            <a href="{{ route('transactions.index') }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:opacity-25 transition ease-in-out duration-150">
                                Batal
                            </a>
                            <x-primary-button class="ms-3">
                                {{ __('Simpan Pesanan') }}
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Alpine.js logic -->
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('transactionForm', () => ({
                products: @json($products),
                details: [
                    { product_id: '', qty_kirim_isi: '', qty_tarik_kosong: '', subtotal: '', price: 0 }
                ],
                totalPrice: 0,
                
                updateSubtotal(index) {
                    let detail = this.details[index];
                    if(detail.product_id) {
                        let product = this.products.find(p => p.id == detail.product_id);
                        if(product) {
                            detail.price = parseFloat(product.refill_price) || 0;
                            let qty = parseFloat(detail.qty_kirim_isi) || 0;
                            detail.subtotal = detail.price * qty;
                        }
                    } else {
                        detail.subtotal = '';
                    }
                    this.calculateTotal();
                },
                
                calculateTotal() {
                    this.totalPrice = this.details.reduce((sum, detail) => sum + (parseFloat(detail.subtotal) || 0), 0);
                },

                getMaxStock(productId) {
                    if (!productId) return '';
                    let product = this.products.find(p => p.id == productId);
                    return product ? product.current_stock_isi : '';
                },
                
                addDetail() {
                    this.details.push({ product_id: '', qty_kirim_isi: '', qty_tarik_kosong: '', subtotal: '', price: 0 });
                },
                
                removeDetail(index) {
                    this.details.splice(index, 1);
                    this.calculateTotal();
                }
            }));
        });
    </script>
</x-app-layout>
