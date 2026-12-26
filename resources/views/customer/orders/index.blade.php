<x-customer-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Pesanan Saya</h1>
                <p class="text-sm text-slate-500">Riwayat pemesanan, status pembayaran, dan status pengiriman air minum Anda.</p>
            </div>
            <a href="{{ route('catalog.index') }}" class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold uppercase tracking-wider shadow-sm transition">
                + Buat Pesanan Baru
            </a>
        </div>
    </x-slot>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        @if($transactions->isEmpty())
            <div class="p-12 text-center">
                <div class="w-14 h-14 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center mx-auto mb-3">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-900 mb-1">Belum Ada Pesanan</h3>
                <p class="text-sm text-slate-500 mb-4">Anda belum memiliki riwayat pemesanan produk VND Tirta.</p>
                <a href="{{ route('catalog.index') }}" class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold uppercase tracking-wider transition">
                    Mulai Belanja Sekarang
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-6 py-3.5 text-left text-xs font-bold text-slate-600 uppercase tracking-wider">Invoice & Tanggal</th>
                            <th class="px-6 py-3.5 text-left text-xs font-bold text-slate-600 uppercase tracking-wider">Produk Dipesan</th>
                            <th class="px-6 py-3.5 text-left text-xs font-bold text-slate-600 uppercase tracking-wider">Total & Metode</th>
                            <th class="px-6 py-3.5 text-left text-xs font-bold text-slate-600 uppercase tracking-wider">Kurir</th>
                            <th class="px-6 py-3.5 text-left text-xs font-bold text-slate-600 uppercase tracking-wider">Status Pesanan</th>
                            <th class="px-6 py-3.5 text-right text-xs font-bold text-slate-600 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-slate-200">
                        @foreach($transactions as $order)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-bold text-slate-900">{{ $order->invoice_number }}</div>
                                    <div class="text-xs text-slate-500">{{ \Carbon\Carbon::parse($order->date)->format('d M Y') }}</div>
                                </td>
                                <td class="px-6 py-4 text-sm text-slate-700">
                                    <ul class="space-y-0.5">
                                        @foreach($order->transactionDetails as $detail)
                                            <li class="text-xs">
                                                <span class="font-semibold text-slate-900">{{ $detail->product->name ?? 'Produk' }}</span>
                                                ({{ $detail->qty_kirim_isi }} galon)
                                            </li>
                                        @endforeach
                                    </ul>
                                    @if($order->delivery_address)
                                        <div class="text-[11px] text-slate-500 mt-1 truncate max-w-xs" title="{{ $order->delivery_address }}">
                                            📍 {{ $order->delivery_address }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-extrabold text-slate-900">Rp {{ number_format($order->total_price, 0, ',', '.') }}</div>
                                    <div class="flex items-center gap-1.5 mt-0.5">
                                        <span class="text-[11px] font-semibold uppercase text-slate-500">
                                            {{ $order->payment_method === 'cash' ? 'COD' : 'Transfer' }}
                                        </span>
                                        <span class="px-2 py-0.5 text-[10px] font-bold rounded-full
                                            {{ $order->payment_status === 'lunas' ? 'bg-emerald-100 text-emerald-800' :
                                               ($order->payment_status === 'ditolak' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800') }}">
                                            {{ ucfirst($order->payment_status) }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    @if($order->courier)
                                        <span class="font-semibold text-blue-700">{{ $order->courier->name }}</span>
                                    @else
                                        <span class="text-xs text-slate-400">Belum ditugaskan</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-bold rounded-full
                                        {{ $order->status === 'selesai' ? 'bg-emerald-100 text-emerald-800' :
                                           ($order->status === 'batal' ? 'bg-red-100 text-red-800' :
                                           ($order->status === 'dikirim' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800')) }}">
                                        {{ str_replace('_', ' ', ucfirst($order->status)) }}
                                    </span>
                                    @if($order->payment_status === 'ditolak' && $order->rejection_reason)
                                        <div class="mt-1.5 text-[11px] text-red-700 bg-red-50 border border-red-200 rounded-md px-2 py-1 max-w-xs" title="{{ $order->rejection_reason }}">
                                            <strong>Alasan:</strong> {{ \Illuminate\Support\Str::limit($order->rejection_reason, 75) }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <div class="inline-flex items-center gap-2">
                                        @if($order->status === 'dikirim')
                                            <a href="{{ route('customer.orders.tracking', $order->id) }}"
                                               class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white shadow-sm transition">
                                                🛵 Lacak Kurir
                                            </a>
                                        @endif
                                        @if($order->payment_method === 'transfer' && $order->payment_status === 'pending' && $order->status !== 'batal')
                                            <a href="{{ route('customer.orders.show', $order->id) }}"
                                               class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold bg-amber-500 hover:bg-amber-600 text-white shadow-sm transition">
                                                {{ $order->payment_proof ? 'Lihat / Ganti Bukti' : 'Upload Bukti Bayar' }}
                                            </a>
                                        @else
                                            <a href="{{ route('customer.orders.show', $order->id) }}"
                                               class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition">
                                                Detail Pesanan
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="px-6 py-4 border-t border-slate-200">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>
</x-customer-layout>
