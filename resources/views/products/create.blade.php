<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Tambah Produk') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-200">
                <div class="p-6 text-gray-900">
                    <div class="mb-4">
                        <a href="{{ route('products.index') }}" class="inline-flex items-center text-sm text-gray-600 hover:text-gray-900 transition-colors">
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                            Kembali
                        </a>
                    </div>

                    <form method="POST" action="{{ route('products.store') }}" x-data="{ isAirMinum: '{{ old('name', 'Air') }}'.startsWith('Air') }">
                        @csrf

                        <!-- Kategori Produk (sebagai Nama) -->
                        <div>
                            <label for="name" class="block font-medium text-sm text-gray-700">{{ __('Nama / Kategori Produk') }} <span class="text-red-500">*</span></label>
                            <select id="name" name="name" x-on:change="isAirMinum = $event.target.value.startsWith('Air')" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block mt-1 w-full" required autofocus>
                                <option value="">-- Pilih Kategori / Nama Produk --</option>
                                <optgroup label="Air Minum">
                                    <option value="Air Minum - Oksigen" {{ old('name') == 'Air Minum - Oksigen' ? 'selected' : '' }}>Air Minum - Oksigen</option>
                                    <option value="Air Minum - Filtrasi" {{ old('name') == 'Air Minum - Filtrasi' ? 'selected' : '' }}>Air Minum - Filtrasi</option>
                                </optgroup>
                                <optgroup label="Barang">
                                    <option value="Barang - Galon" {{ old('name') == 'Barang - Galon' ? 'selected' : '' }}>Galon</option>
                                    <option value="Barang - Tutup Galon" {{ old('name') == 'Barang - Tutup Galon' ? 'selected' : '' }}>Tutup Galon</option>
                                    <option value="Barang - Plastik Galon" {{ old('name') == 'Barang - Plastik Galon' ? 'selected' : '' }}>Plastik Galon</option>
                                    <option value="Barang - Sabun Cuci Galon" {{ old('name') == 'Barang - Sabun Cuci Galon' ? 'selected' : '' }}>Sabun Cuci Galon</option>
                                </optgroup>
                            </select>
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>

                        <!-- Harga Isi Ulang -->
                        <div class="mt-4" x-show="isAirMinum">
                            <label for="refill_price" class="block font-medium text-sm text-gray-700">{{ __('Harga Isi Ulang (Rp)') }} <span class="text-red-500" x-show="isAirMinum">*</span></label>
                            <input id="refill_price" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block mt-1 w-full" type="number" name="refill_price" value="{{ old('refill_price') }}" :required="isAirMinum" />
                            <x-input-error :messages="$errors->get('refill_price')" class="mt-2" />
                        </div>

                        <!-- Harga Galon Baru -->
                        <div class="mt-4" x-show="isAirMinum">
                            <label for="new_gallon_price" class="block font-medium text-sm text-gray-700">{{ __('Harga Galon Baru (Rp)') }} <span class="text-red-500" x-show="isAirMinum">*</span></label>
                            <input id="new_gallon_price" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block mt-1 w-full" type="number" name="new_gallon_price" value="{{ old('new_gallon_price') }}" :required="isAirMinum" />
                            <x-input-error :messages="$errors->get('new_gallon_price')" class="mt-2" />
                        </div>

                        <!-- Harga Modal / Cost -->
                        <div class="mt-4" x-show="isAirMinum">
                            <label for="cost_price" class="block font-medium text-sm text-gray-700">{{ __('Harga Modal per Galon (Rp)') }} <span class="text-red-500" x-show="isAirMinum">*</span></label>
                            <input id="cost_price" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block mt-1 w-full" type="number" name="cost_price" value="{{ old('cost_price') }}" :required="isAirMinum" />
                            <x-input-error :messages="$errors->get('cost_price')" class="mt-2" />
                        </div>

                        <!-- Stok (Isi / Gudang) -->
                        <div class="mt-4">
                            <label for="current_stock_isi" class="block font-medium text-sm text-gray-700">
                                <span x-text="isAirMinum ? 'Stok Galon Isi' : 'Stok di Gudang'"></span> <span class="text-red-500">*</span>
                            </label>
                            <input id="current_stock_isi" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block mt-1 w-full" type="number" name="current_stock_isi" value="{{ old('current_stock_isi') }}" required />
                            <x-input-error :messages="$errors->get('current_stock_isi')" class="mt-2" />
                        </div>

                        <!-- Satuan (Untuk Barang) -->
                        <div class="mt-4" x-show="!isAirMinum">
                            <label for="unit" class="block font-medium text-sm text-gray-700">{{ __('Satuan') }} <span class="text-red-500" x-show="!isAirMinum">*</span></label>
                            <select id="unit" name="unit" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block mt-1 w-full" :required="!isAirMinum">
                                <option value="">-- Pilih Satuan --</option>
                                <option value="buah" {{ old('unit') == 'buah' ? 'selected' : '' }}>Buah</option>
                                <option value="karung" {{ old('unit') == 'karung' ? 'selected' : '' }}>Karung</option>
                                <option value="jerigen" {{ old('unit') == 'jerigen' ? 'selected' : '' }}>Jerigen</option>
                                <option value="dus" {{ old('unit') == 'dus' ? 'selected' : '' }}>Dus</option>
                            </select>
                            <x-input-error :messages="$errors->get('unit')" class="mt-2" />
                        </div>

                        <!-- Stok Galon Kosong -->
                        <div class="mt-4" x-show="isAirMinum">
                            <label for="current_stock_kosong" class="block font-medium text-sm text-gray-700">{{ __('Stok Galon Kosong') }} <span class="text-red-500" x-show="isAirMinum">*</span></label>
                            <input id="current_stock_kosong" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block mt-1 w-full" type="number" name="current_stock_kosong" value="{{ old('current_stock_kosong') }}" :required="isAirMinum" />
                            <x-input-error :messages="$errors->get('current_stock_kosong')" class="mt-2" />
                        </div>

                        <div class="flex items-center justify-end mt-6">
                            <a href="{{ route('products.index') }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:opacity-25 transition ease-in-out duration-150 mr-3">
                                Batal
                            </a>
                            <x-primary-button>
                                {{ __('Simpan Produk') }}
                            </x-primary-button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
