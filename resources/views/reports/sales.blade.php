<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Laporan Penjualan') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Filter Section -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-200 mb-6">
                <div class="p-6 text-gray-900">
                    <form method="GET" action="{{ route('reports.sales') }}" class="flex flex-wrap items-end gap-4">
                        <div>
                            <label for="period" class="block text-sm font-medium text-gray-700">Periode</label>
                            <select name="period" id="period" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                <option value="daily" {{ $period == 'daily' ? 'selected' : '' }}>Harian</option>
                                <option value="monthly" {{ $period == 'monthly' ? 'selected' : '' }}>Bulanan</option>
                                <option value="yearly" {{ $period == 'yearly' ? 'selected' : '' }}>Tahunan</option>
                            </select>
                        </div>
                        <div>
                            <label for="date" class="block text-sm font-medium text-gray-700">Tanggal / Bulan / Tahun</label>
                            <input type="date" name="date" id="date" value="{{ $date }}" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                        </div>
                        <div>
                            <x-primary-button>Tampilkan</x-primary-button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-200 p-6">
                    <div class="text-sm font-medium text-gray-500">Total Penjualan</div>
                    <div class="mt-1 text-2xl font-semibold text-gray-900">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</div>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-200 p-6">
                    <div class="text-sm font-medium text-gray-500">Total Modal (Cost)</div>
                    <div class="mt-1 text-2xl font-semibold text-gray-900">Rp {{ number_format($totalCost, 0, ',', '.') }}</div>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-200 p-6">
                    <div class="text-sm font-medium text-gray-500">Total Pengeluaran</div>
                    <div class="mt-1 text-2xl font-semibold text-gray-900">Rp {{ number_format($totalExpense, 0, ',', '.') }}</div>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-200 p-6 {{ $totalProfit >= 0 ? 'bg-green-50' : 'bg-red-50' }}">
                    <div class="text-sm font-medium {{ $totalProfit >= 0 ? 'text-green-600' : 'text-red-600' }}">Laba Bersih</div>
                    <div class="mt-1 text-2xl font-semibold {{ $totalProfit >= 0 ? 'text-green-900' : 'text-red-900' }}">Rp {{ number_format($totalProfit, 0, ',', '.') }}</div>
                </div>
            </div>

            <!-- Table Section -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-200">
                <div class="p-6 text-gray-900 overflow-x-auto">
                    <table class="w-full whitespace-no-wrap table-auto">
                        <thead>
                            <tr class="text-left font-semibold text-gray-600 uppercase tracking-wider border-b border-gray-200 bg-gray-50 text-xs">
                                <th class="px-4 py-3">Nama Pelanggan</th>
                                <th class="px-4 py-3">Alamat</th>
                                <th class="px-4 py-3">Tanggal</th>
                                <th class="px-4 py-3">Jenis Galon</th>
                                <th class="px-4 py-3 text-right">Harga Satuan</th>
                                <th class="px-4 py-3 text-center">Qty Isi</th>
                                <th class="px-4 py-3 text-center">Qty Kosong</th>
                                <th class="px-4 py-3 text-right">Total Harga</th>
                                <th class="px-4 py-3 text-center">Metode Pembayaran</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 text-sm text-gray-700">
                            @forelse($transactions as $transaction)
                                @foreach($transaction->transactionDetails as $index => $detail)
                                    <tr>
                                        <td class="px-4 py-3">{{ $transaction->customer->name }}</td>
                                        <td class="px-4 py-3 max-w-xs truncate" title="{{ $transaction->customer->address }}">{{ $transaction->customer->address ?? '-' }}</td>
                                        <td class="px-4 py-3">{{ \Carbon\Carbon::parse($transaction->date)->format('d/m/Y') }}</td>
                                        <td class="px-4 py-3">{{ $detail->product->name ?? '-' }}</td>
                                        <td class="px-4 py-3 text-right">Rp {{ number_format($detail->product ? $detail->product->refill_price : 0, 0, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-center">{{ $detail->qty_kirim_isi }}</td>
                                        <td class="px-4 py-3 text-center">{{ $detail->qty_tarik_kosong }}</td>
                                        <td class="px-4 py-3 text-right">Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-center capitalize">
                                            @if($index == 0)
                                                <span class="px-2 py-1 font-semibold leading-tight text-indigo-700 bg-indigo-100 rounded-full">
                                                    {{ $transaction->payment_method ?? 'Cash' }}
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            @empty
                                <tr>
                                    <td colspan="9" class="px-4 py-3 text-center text-gray-500">Tidak ada data penjualan pada periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            
        </div>
    </div>
</x-app-layout>
