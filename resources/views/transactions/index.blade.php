<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Daftar Transaksi') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if(session('success'))
                <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-6">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6">
                    {{ session('error') }}
                </div>
            @endif

            @if(in_array(auth()->user()->role, ['pemilik', 'superadmin']))
                @include('transactions.partials.pending-transfers', ['pendingTransfers' => $pendingTransfers ?? collect()])
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-200">
                <div class="p-6 text-gray-900">

                <div class="mb-4 flex justify-between items-center">
                    <h3 class="text-lg font-medium text-gray-900">Daftar Semua Pesanan</h3>
                    @if(in_array(auth()->user()->role, ['pemilik', 'superadmin']))
                    <a href="{{ route('transactions.create') }}" class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 focus:bg-blue-700 active:bg-blue-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        {{ __('+ Tambah Pesanan') }}
                    </a>
                    @endif
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 block sm:table">
                        <thead class="bg-gray-50 hidden sm:table-header-group">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Invoice</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Tgl Pengiriman</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Kasir / Pemesan</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Kurir</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Customer</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Total & Metode</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y sm:divide-y-0 divide-gray-200 block sm:table-row-group w-full">
                            @forelse($transactions as $transaction)
                            <!-- Mobile Card Layout (visible only on mobile) -->
                            <tr class="sm:hidden flex flex-col border border-gray-200 rounded-lg mb-4 shadow-sm bg-white">
                                <td class="px-4 py-2 flex justify-between items-center border-b border-gray-100">
                                    <span class="font-semibold text-xs text-gray-500 uppercase">Invoice</span>
                                    <span class="text-sm font-medium text-gray-900">{{ $transaction->invoice_number }}</span>
                                </td>
                                <td class="px-4 py-2 flex justify-between items-center border-b border-gray-100">
                                    <span class="font-semibold text-xs text-gray-500 uppercase">Tgl Pengiriman</span>
                                    <span class="text-sm text-gray-600">{{ \Carbon\Carbon::parse($transaction->date)->format('d M Y') }}</span>
                                </td>
                                <td class="px-4 py-2 flex justify-between items-center border-b border-gray-100">
                                    <span class="font-semibold text-xs text-gray-500 uppercase">Pemesan</span>
                                    <span class="text-sm text-gray-600">{{ $transaction->user->name ?? '-' }}</span>
                                </td>
                                <td class="px-4 py-2 flex justify-between items-center border-b border-gray-100">
                                    <span class="font-semibold text-xs text-gray-500 uppercase">Kurir</span>
                                    <span class="text-sm font-medium text-blue-600">{{ $transaction->courier->name ?? 'Belum Ditugaskan' }}</span>
                                </td>
                                <td class="px-4 py-2 flex justify-between items-center border-b border-gray-100">
                                    <span class="font-semibold text-xs text-gray-500 uppercase">Customer</span>
                                    <span class="text-sm text-gray-600">{{ $transaction->customer->name ?? '-' }}</span>
                                </td>
                                <td class="px-4 py-2 flex justify-between items-center border-b border-gray-100">
                                    <span class="font-semibold text-xs text-gray-500 uppercase">Total</span>
                                    <span class="text-sm font-bold text-gray-900">
                                        Rp {{ number_format($transaction->total_price, 0, ',', '.') }}
                                        <span class="text-xs font-normal text-gray-500 uppercase">({{ $transaction->payment_method }})</span>
                                    </span>
                                </td>
                                <td class="px-4 py-2 flex justify-between items-center border-b border-gray-100">
                                    <span class="font-semibold text-xs text-gray-500 uppercase">Status</span>
                                    <div class="flex flex-wrap gap-1">
                                        <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full 
                                            {{ $transaction->status == 'selesai' ? 'bg-green-100 text-green-800' : 
                                               ($transaction->status == 'batal' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') }}">
                                            {{ str_replace('_', ' ', ucfirst($transaction->status)) }}
                                        </span>
                                        @if($transaction->payment_method === 'transfer')
                                            <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full {{ $transaction->payment_status === 'lunas' ? 'bg-green-100 text-green-800' : ($transaction->payment_status === 'ditolak' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800') }}">
                                                Transfer: {{ ucfirst($transaction->payment_status) }}
                                            </span>
                                        @elseif($transaction->payment_method === 'cashbon')
                                            @if($transaction->is_paid)
                                                <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Lunas</span>
                                            @else
                                                <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Belum Lunas</span>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                                @if($transaction->payment_status === 'ditolak' && $transaction->rejection_reason)
                                    <td class="px-4 py-2 border-b border-gray-100 bg-red-50/70 text-xs text-red-700">
                                        <strong>Alasan Tolak:</strong> {{ $transaction->rejection_reason }}
                                    </td>
                                @endif
                                <td class="px-4 py-3 flex flex-wrap justify-end items-center bg-gray-50 rounded-b-lg gap-2">
                                    @if(in_array($transaction->status, ['diproses', 'dikirim']))
                                        @if($transaction->customer && $transaction->customer->maps_url)
                                            <a href="{{ $transaction->customer->maps_url }}" target="_blank" class="text-white bg-indigo-600 hover:bg-indigo-700 px-3 py-1 rounded text-sm shadow-sm transition inline-flex items-center">
                                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                                Rute
                                            </a>
                                        @elseif($transaction->customer && $transaction->customer->address)
                                            <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($transaction->customer->address) }}" target="_blank" class="text-white bg-indigo-600 hover:bg-indigo-700 px-3 py-1 rounded text-sm shadow-sm transition inline-flex items-center">
                                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                                Rute
                                            </a>
                                        @endif
                                    @endif

                                    @if(in_array(auth()->user()->role, ['pemilik', 'superadmin']))
                                        @if($transaction->payment_method === 'cashbon' && !$transaction->is_paid)
                                            <form action="{{ route('transactions.pay', $transaction->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Tandai kasbon ini sebagai lunas?');">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-white bg-green-500 hover:bg-green-600 px-3 py-1 rounded text-sm shadow-sm transition">Lunas</button>
                                            </form>
                                        @endif
                                        @if($transaction->status === 'selesai')
                                            <a href="{{ route('transactions.print', $transaction->id) }}" target="_blank" class="text-white bg-gray-600 hover:bg-gray-700 px-3 py-1 rounded text-sm shadow-sm transition">Print</a>
                                        @endif
                                    @endif

                                    @if($transaction->status == 'diproses')
                                        @if(auth()->user()->role === 'kurir')
                                        <form action="{{ route('transactions.update-status', $transaction->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Proses dan kirim pesanan ini?');">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="dikirim">
                                            <button type="submit" class="text-white bg-blue-600 hover:bg-blue-700 px-3 py-1 rounded text-sm shadow-sm transition">Kirim Pesanan</button>
                                        </form>
                                        @endif
                                    @elseif($transaction->status == 'dikirim')
                                        <button x-data="" x-on:click.prevent="$dispatch('open-modal', 'modal-selesai-{{ $transaction->id }}')" class="text-white bg-green-600 hover:bg-green-700 px-3 py-1 rounded text-sm shadow-sm transition">Selesaikan Pesanan</button>
                                    @endif

                                    @if(in_array(auth()->user()->role, ['pemilik', 'superadmin']) && !in_array($transaction->status, ['dikirim', 'selesai']))
                                        <form action="{{ route('transactions.destroy', $transaction->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pesanan ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-white bg-red-600 hover:bg-red-700 px-3 py-1 rounded text-sm shadow-sm transition">Delete Pesanan</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>

                            <!-- Desktop Table Row (visible only on sm+) -->
                            <tr class="hidden sm:table-row border-b border-gray-200 hover:bg-gray-50 transition">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-medium">{{ $transaction->invoice_number }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">{{ \Carbon\Carbon::parse($transaction->date)->format('d M Y') }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">{{ $transaction->user->name ?? '-' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-blue-600">{{ $transaction->courier->name ?? 'Belum Ditugaskan' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">{{ $transaction->customer->name ?? '-' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <div class="font-bold text-gray-900">Rp {{ number_format($transaction->total_price, 0, ',', '.') }}</div>
                                    <div class="text-xs text-gray-500 uppercase">{{ $transaction->payment_method }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        {{ $transaction->status == 'selesai' ? 'bg-green-100 text-green-800' : 
                                           ($transaction->status == 'batal' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') }}">
                                        {{ str_replace('_', ' ', ucfirst($transaction->status)) }}
                                    </span>
                                    @if($transaction->payment_method === 'transfer')
                                        <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full ml-1 {{ $transaction->payment_status === 'lunas' ? 'bg-green-100 text-green-800' : ($transaction->payment_status === 'ditolak' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800') }}">
                                            {{ ucfirst($transaction->payment_status) }}
                                        </span>
                                    @elseif($transaction->payment_method === 'cashbon')
                                        @if($transaction->is_paid)
                                            <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800 ml-1">Lunas</span>
                                        @else
                                            <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800 ml-1">Belum Lunas</span>
                                        @endif
                                    @endif
                                    @if($transaction->payment_status === 'ditolak' && $transaction->rejection_reason)
                                        <div class="mt-1 text-[11px] text-red-700 max-w-xs whitespace-normal leading-snug" title="{{ $transaction->rejection_reason }}">
                                            <strong>Alasan:</strong> {{ \Illuminate\Support\Str::limit($transaction->rejection_reason, 70) }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <div class="flex items-center gap-3">
                                        @if(in_array($transaction->status, ['diproses', 'dikirim']))
                                            @if($transaction->customer && $transaction->customer->maps_url)
                                                <a href="{{ $transaction->customer->maps_url }}" target="_blank" class="text-indigo-600 hover:text-indigo-900 underline transition inline-flex items-center">
                                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                                    Rute
                                                </a>
                                            @elseif($transaction->customer && $transaction->customer->address)
                                                <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($transaction->customer->address) }}" target="_blank" class="text-indigo-600 hover:text-indigo-900 underline transition inline-flex items-center">
                                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                                    Rute
                                                </a>
                                            @endif
                                        @endif

                                        @if(in_array(auth()->user()->role, ['pemilik', 'superadmin']))
                                            @if($transaction->payment_method === 'cashbon' && !$transaction->is_paid)
                                                <form action="{{ route('transactions.pay', $transaction->id) }}" method="POST" class="m-0 p-0 flex items-center" onsubmit="return confirm('Tandai kasbon ini sebagai lunas?');">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="text-green-600 hover:text-green-900 underline transition inline-flex items-center">Lunas</button>
                                                </form>
                                            @endif
                                            @if($transaction->status === 'selesai')
                                                <a href="{{ route('transactions.print', $transaction->id) }}" target="_blank" class="text-gray-600 hover:text-gray-900 underline transition inline-flex items-center">Print</a>
                                            @endif
                                        @endif

                                        @if($transaction->status == 'diproses')
                                            @if(auth()->user()->role === 'kurir')
                                            <form action="{{ route('transactions.update-status', $transaction->id) }}" method="POST" class="m-0 p-0 flex items-center" onsubmit="return confirm('Proses dan kirim pesanan ini?');">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="dikirim">
                                                <button type="submit" class="text-blue-600 hover:text-blue-900 underline transition inline-flex items-center">Kirim</button>
                                            </form>
                                            @endif
                                        @elseif($transaction->status == 'dikirim')
                                            <button x-data="" x-on:click.prevent="$dispatch('open-modal', 'modal-selesai-{{ $transaction->id }}')" class="text-green-600 hover:text-green-900 underline transition inline-flex items-center">Selesaikan</button>
                                        @endif

                                        @if(in_array(auth()->user()->role, ['pemilik', 'superadmin']) && !in_array($transaction->status, ['dikirim', 'selesai']))
                                            <form action="{{ route('transactions.destroy', $transaction->id) }}" method="POST" class="m-0 p-0 flex items-center" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pesanan ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:text-red-900 underline transition inline-flex items-center">Delete</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr class="hidden sm:table-row">
                                <td colspan="8" class="px-6 py-12 text-center text-gray-500 text-sm bg-gray-50 rounded-lg">
                                    <svg class="mx-auto h-12 w-12 text-gray-400 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                    </svg>
                                    Belum ada transaksi saat ini.
                                </td>
                            </tr>
                            <tr class="sm:hidden flex">
                                <td class="w-full px-6 py-12 text-center text-gray-500 text-sm bg-gray-50 border rounded-lg">
                                    <svg class="mx-auto h-10 w-10 text-gray-400 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                    </svg>
                                    Belum ada transaksi.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Modals untuk Selesaikan Transaksi -->
                @foreach($transactions as $transaction)
                    @if($transaction->status == 'dikirim')
                        <x-modal name="modal-selesai-{{ $transaction->id }}" :show="false" focusable>
                            <form method="post" action="{{ route('transactions.update-status', $transaction->id) }}" class="p-6">
                                @csrf
                                @method('patch')
                                <input type="hidden" name="status" value="selesai">
                                
                                <h2 class="text-lg font-medium text-gray-900">
                                    Selesaikan Transaksi {{ $transaction->invoice_number }}
                                </h2>
                                <p class="mt-1 text-sm text-gray-600">
                                    Sesuaikan jumlah galon aktual (real) jika berbeda dengan pesanan awal.
                                </p>
                                
                                <div class="mt-4">
                                    @foreach($transaction->transactionDetails as $detail)
                                    <div class="mb-4 border-b pb-4">
                                        <p class="font-semibold">{{ $detail->product->name }}</p>
                                        <div class="grid grid-cols-2 gap-4 mt-2">
                                            <div>
                                                <label class="block font-medium text-sm text-gray-700">{{ __('Galon Isi Diserahkan') }}</label>
                                                <input name="actual_details[{{ $detail->id }}][qty_kirim_isi]" type="number" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm mt-1 block w-full" value="{{ $detail->qty_kirim_isi }}" required />
                                            </div>
                                            <div>
                                                <label class="block font-medium text-sm text-gray-700">{{ __('Galon Kosong Ditarik') }}</label>
                                                <input name="actual_details[{{ $detail->id }}][qty_tarik_kosong]" type="number" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm mt-1 block w-full" value="{{ $detail->qty_tarik_kosong }}" required />
                                            </div>
                                        </div>
                                    </div>
                                    @endforeach
                                    
                                    <div class="mt-4 border-t pt-4">
                                        <label for="payment_method_{{ $transaction->id }}" class="block font-medium text-sm text-gray-700">{{ __('Metode Pembayaran') }}</label>
                                        <select id="payment_method_{{ $transaction->id }}" name="payment_method" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block mt-1 w-full" required>
                                            <option value="cash" {{ $transaction->payment_method == 'cash' ? 'selected' : '' }}>Cash</option>
                                            <option value="transfer" {{ $transaction->payment_method == 'transfer' ? 'selected' : '' }}>Transfer</option>
                                            <option value="cashbon" {{ $transaction->payment_method == 'cashbon' ? 'selected' : '' }}>Cashbon</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="mt-6 flex justify-end">
                                    <x-secondary-button x-on:click="$dispatch('close')">
                                        Batal
                                    </x-secondary-button>
                                    <x-primary-button class="ms-3">
                                        Simpan & Selesai
                                    </x-primary-button>
                                </div>
                            </form>
                        </x-modal>
                    @endif
                @endforeach

                <div class="mt-4">
                    {{ $transactions->links() }}
                </div>
                
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
