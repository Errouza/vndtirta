<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Edit Pelanggan') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-200">
                <div class="p-6 text-gray-900">

                    <form method="POST" action="{{ route('customers.update', $customer->id) }}">
                        @csrf
                        @method('PUT')

                        <!-- Nama -->
                        <div>
                            <label for="name" class="block font-medium text-sm text-gray-700">{{ __('Nama Pelanggan') }} <span class="text-red-500">*</span></label>
                            <input id="name" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block mt-1 w-full" type="text" name="name" value="{{ old('name', $customer->name) }}" required autofocus />
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>

                        <!-- Telepon -->
                        <div class="mt-4">
                            <label for="phone" class="block font-medium text-sm text-gray-700">{{ __('Nomor Telepon') }} <span class="text-red-500">*</span></label>
                            <input id="phone" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block mt-1 w-full" type="tel" pattern="[0-9\s\-\+\(\)]*" title="Hanya angka, spasi, atau simbol + - ( )" name="phone" value="{{ old('phone', $customer->phone) }}" required />
                            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                        </div>

                        <!-- Alamat -->
                        <div class="mt-4">
                            <label for="address" class="block font-medium text-sm text-gray-700">{{ __('Alamat') }} <span class="text-red-500">*</span></label>
                            <textarea id="address" name="address" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block mt-1 w-full" rows="3" required>{{ old('address', $customer->address) }}</textarea>
                            <x-input-error :messages="$errors->get('address')" class="mt-2" />
                        </div>

                        <!-- Maps URL -->
                        <div class="mt-4">
                            <label for="maps_url" class="block font-medium text-sm text-gray-700">{{ __('Link Google Maps') }} <span class="text-red-500">*</span></label>
                            <input id="maps_url" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block mt-1 w-full" type="url" name="maps_url" value="{{ old('maps_url', $customer->maps_url) }}" placeholder="https://maps.google.com/..." required />
                            <x-input-error :messages="$errors->get('maps_url')" class="mt-2" />
                        </div>

                        <div class="flex items-center justify-end mt-6">
                            <a href="{{ route('customers.index') }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:opacity-25 transition ease-in-out duration-150 mr-3">
                                Batal
                            </a>
                            <x-primary-button>
                                {{ __('Perbarui Pelanggan') }}
                            </x-primary-button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
