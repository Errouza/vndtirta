<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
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

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-200">
                <div class="p-6 text-gray-900">
                    <div class="flex items-center space-x-4 mb-6 pb-6 border-b border-gray-100">
                        <div class="h-12 w-12 rounded bg-blue-100 text-blue-600 flex items-center justify-center font-bold text-xl">
                            {{ substr(Auth::user()->name, 0, 1) }}
                        </div>
                        <div>
                            <h3 class="text-xl font-bold">Selamat datang, {{ Auth::user()->name }}</h3>
                            <p class="text-sm text-gray-500">Role: <span class="uppercase font-semibold">{{ Auth::user()->role }}</span></p>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="border border-gray-200 rounded-lg p-4 bg-gray-50">
                            <h4 class="font-semibold text-gray-700 mb-2">Akses Cepat</h4>
                            <div class="flex flex-wrap gap-2">
                                <a href="{{ route('transactions.index') }}" class="inline-flex items-center justify-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 focus:bg-blue-700 active:bg-blue-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                    Buka Transaksi
                                </a>
                                @if(in_array(Auth::user()->role, ['pemilik', 'superadmin']))
                                    <a href="{{ route('stock-productions.index') }}" class="inline-flex items-center justify-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition">
                                        Pengadaan Stok
                                    </a>
                                @endif
                            </div>
                        </div>
                        <div class="border border-gray-200 rounded-lg p-4 bg-gray-50">
                            <h4 class="font-semibold text-gray-700 mb-2">Informasi Akun</h4>
                            <p class="text-sm text-gray-600">Email: {{ Auth::user()->email }}</p>
                            <p class="text-sm text-gray-600">Status: Aktif</p>
                        </div>
                    </div>
                </div>
            </div>

            @if(in_array(Auth::user()->role, ['pemilik', 'superadmin']))
                @include('transactions.partials.pending-transfers', ['pendingTransfers' => $pendingTransfers ?? collect()])
            @endif

        </div>
    </div>
</x-app-layout>
