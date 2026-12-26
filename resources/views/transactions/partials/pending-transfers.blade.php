@php
    $pendingTransfers = $pendingTransfers ?? collect();
@endphp

<div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-amber-200 mb-6">
    <div class="p-6 text-gray-900">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
            <div>
                <h3 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                    <span>Validasi Pembayaran Transfer</span>
                    <span class="px-2.5 py-0.5 text-xs font-bold rounded-full {{ $pendingTransfers->count() > 0 ? 'bg-amber-100 text-amber-800' : 'bg-gray-100 text-gray-600' }}">
                        {{ $pendingTransfers->count() }} Menunggu Validasi
                    </span>
                </h3>
                <p class="text-sm text-gray-500">
                    Daftar pesanan dengan metode pembayaran <strong>Transfer</strong> dan status pembayaran <strong>Pending</strong>.
                </p>
            </div>
        </div>

        @if($errors->has('rejection_reason'))
            <div class="mb-4 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg text-sm">
                <strong>Gagal menolak pembayaran:</strong> {{ $errors->first('rejection_reason') }}
            </div>
        @endif

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-amber-50/70">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Invoice</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Tanggal</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Pelanggan</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Rincian Item</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Total Transfer</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Bukti Transfer</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Aksi Validasi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($pendingTransfers as $transfer)
                        <tr class="hover:bg-amber-50/30 transition">
                            <td class="px-4 py-3 whitespace-nowrap text-sm font-semibold text-gray-900">
                                {{ $transfer->invoice_number }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-600">
                                {{ \Carbon\Carbon::parse($transfer->date)->format('d M Y') }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-800">
                                <div class="font-medium">{{ $transfer->customer->name ?? '-' }}</div>
                                @if($transfer->customer?->phone)
                                    <div class="text-xs text-gray-500">{{ $transfer->customer->phone }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600">
                                <ul class="space-y-0.5">
                                    @foreach($transfer->transactionDetails as $detail)
                                        <li class="text-xs">
                                            {{ $detail->product->name ?? 'Produk' }}:
                                            <span class="font-semibold text-gray-900">{{ $detail->qty_kirim_isi }} galon isi</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm font-bold text-gray-900">
                                Rp {{ number_format($transfer->total_price, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm">
                                <button
                                    type="button"
                                    x-data=""
                                    x-on:click.prevent="$dispatch('open-modal', 'modal-bukti-transfer-{{ $transfer->id }}')"
                                    class="inline-flex items-center px-3 py-1.5 rounded-md text-xs font-semibold border {{ $transfer->payment_proof ? 'border-blue-200 bg-blue-50 text-blue-700 hover:bg-blue-100' : 'border-gray-200 bg-gray-50 text-gray-600 hover:bg-gray-100' }} transition"
                                >
                                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    {{ $transfer->payment_proof ? 'Preview Bukti' : 'Lihat Detail / Bukti' }}
                                </button>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-right text-sm font-medium">
                                <div class="inline-flex items-center gap-2">
                                    <form action="{{ route('transactions.approve-transfer', $transfer->id) }}" method="POST" onsubmit="return confirm('Validasi & terima pembayaran transfer untuk invoice {{ $transfer->invoice_number }}? Kurir akan ditugaskan secara otomatis.');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="inline-flex items-center px-3 py-1.5 bg-green-600 hover:bg-green-700 text-white text-xs font-semibold rounded-md shadow-sm transition">
                                            Validasi / Terima
                                        </button>
                                    </form>

                                    <button
                                        type="button"
                                        x-data=""
                                        x-on:click.prevent="$dispatch('open-modal', 'modal-tolak-transfer-{{ $transfer->id }}')"
                                        class="inline-flex items-center px-3 py-1.5 bg-red-600 hover:bg-red-700 text-white text-xs font-semibold rounded-md shadow-sm transition"
                                    >
                                        Tolak
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-6 text-center text-sm text-gray-500">
                                Tidak ada pembayaran transfer yang menunggu validasi saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Modal Preview Gambar Bukti Transfer -->
        @foreach($pendingTransfers as $transfer)
            @php
                $proofUrl = null;
                if (!empty($transfer->payment_proof)) {
                    $proofUrl = \Illuminate\Support\Str::startsWith($transfer->payment_proof, ['http://', 'https://', '/'])
                        ? $transfer->payment_proof
                        : \Illuminate\Support\Facades\Storage::url($transfer->payment_proof);
                }
            @endphp
            <x-modal name="modal-bukti-transfer-{{ $transfer->id }}" :show="false" maxWidth="lg" focusable>
                <div class="p-6">
                    <div class="flex items-start justify-between border-b border-gray-200 pb-3 mb-4">
                        <div>
                            <h3 class="text-lg font-bold text-gray-900">
                                Bukti Pembayaran Transfer — {{ $transfer->invoice_number }}
                            </h3>
                            <p class="text-sm text-gray-500">
                                Pelanggan: <span class="font-semibold text-gray-700">{{ $transfer->customer->name ?? '-' }}</span>
                                | Total: <span class="font-bold text-gray-900">Rp {{ number_format($transfer->total_price, 0, ',', '.') }}</span>
                            </p>
                        </div>
                        <button type="button" x-on:click="$dispatch('close')" class="text-gray-400 hover:text-gray-600">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="mb-4">
                        @if($proofUrl)
                            <div class="bg-gray-100 border border-gray-200 rounded-lg p-3 flex flex-col items-center">
                                <img
                                    src="{{ $proofUrl }}"
                                    alt="Bukti Transfer {{ $transfer->invoice_number }}"
                                    class="max-h-96 w-auto object-contain rounded shadow-sm"
                                />
                                <a href="{{ $proofUrl }}" target="_blank" class="mt-2 text-xs text-blue-600 hover:text-blue-800 underline">
                                    Buka gambar ukuran penuh di tab baru
                                </a>
                            </div>
                        @else
                            <div class="bg-amber-50 border border-amber-200 text-amber-800 rounded-lg p-6 text-center text-sm">
                                Pelanggan belum mengunggah gambar bukti transfer untuk transaksi ini.
                            </div>
                        @endif
                    </div>

                    <div class="bg-gray-50 rounded-lg p-3 mb-5 text-xs text-gray-600 space-y-1">
                        <div><strong>Alamat Pengiriman:</strong> {{ $transfer->delivery_address ?: ($transfer->customer->address ?? '-') }}</div>
                        <div>
                            <strong>Item Pesanan:</strong>
                            @foreach($transfer->transactionDetails as $detail)
                                <span class="inline-block bg-white border border-gray-200 rounded px-2 py-0.5 mr-1">
                                    {{ $detail->product->name ?? 'Produk' }} ({{ $detail->qty_kirim_isi }} Isi)
                                </span>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2 pt-3 border-t border-gray-200">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Tutup') }}
                        </x-secondary-button>

                        <button
                            type="button"
                            x-on:click.prevent="$dispatch('close'); $dispatch('open-modal', 'modal-tolak-transfer-{{ $transfer->id }}')"
                            class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 transition"
                        >
                            {{ __('Tolak') }}
                        </button>

                        <form action="{{ route('transactions.approve-transfer', $transfer->id) }}" method="POST" onsubmit="return confirm('Validasi pembayaran transfer ini dan tugaskan kurir otomatis?');">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="inline-flex items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700 transition">
                                {{ __('Validasi / Terima') }}
                            </button>
                        </form>
                    </div>
                </div>
            </x-modal>

            <!-- Modal Input Alasan Penolakan Pembayaran Transfer -->
            <x-modal name="modal-tolak-transfer-{{ $transfer->id }}" :show="false" maxWidth="md" focusable>
                <form
                    action="{{ route('transactions.reject-transfer', $transfer->id) }}"
                    method="POST"
                    x-data="{ reason: '' }"
                    class="p-6"
                >
                    @csrf
                    @method('PATCH')

                    <div class="flex items-start justify-between border-b border-gray-200 pb-3 mb-4">
                        <div>
                            <h3 class="text-lg font-bold text-red-700">
                                Tolak Pembayaran Transfer
                            </h3>
                            <p class="text-xs text-gray-500 mt-0.5">
                                Invoice: <strong class="text-gray-800">{{ $transfer->invoice_number }}</strong> — {{ $transfer->customer->name ?? '-' }}
                            </p>
                        </div>
                        <button type="button" x-on:click="$dispatch('close')" class="text-gray-400 hover:text-gray-600">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="bg-red-50 border border-red-200 rounded-lg p-3 mb-4 text-xs text-red-800">
                        Penolakan akan mengubah status pesanan menjadi <strong>Batal</strong>, mengembalikan stok galon isi secara otomatis, dan mengirim notifikasi beserta alasan ini ke pelanggan.
                    </div>

                    <div class="mb-3">
                        <span class="block text-xs font-semibold text-gray-600 mb-1.5">Pilih Alasan Cepat:</span>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach([
                                'Foto bukti transfer buram / tidak terbaca.',
                                'Dana transfer belum masuk ke rekening toko.',
                                'Nominal transfer tidak sesuai total tagihan.',
                                'Bukti transfer tidak valid atau duplikat.'
                            ] as $presetReason)
                                <button
                                    type="button"
                                    x-on:click="reason = @js($presetReason)"
                                    class="px-2.5 py-1 text-[11px] rounded-full border border-gray-300 bg-gray-50 hover:bg-red-50 hover:border-red-300 hover:text-red-700 text-gray-700 transition"
                                >
                                    {{ $presetReason }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="mb-5">
                        <label for="rejection_reason_{{ $transfer->id }}" class="block text-sm font-semibold text-gray-700 mb-1">
                            Alasan Penolakan <span class="text-red-500">*</span>
                        </label>
                        <textarea
                            id="rejection_reason_{{ $transfer->id }}"
                            name="rejection_reason"
                            rows="3"
                            x-model="reason"
                            required
                            minlength="5"
                            maxlength="500"
                            placeholder="Tuliskan alasan penolakan yang jelas agar pelanggan mengetahui penyebabnya..."
                            class="w-full rounded-lg border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500 text-sm"
                        ></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-200">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Batal') }}
                        </x-secondary-button>
                        <button type="submit" class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 transition">
                            {{ __('Konfirmasi Tolak & Kembalikan Stok') }}
                        </button>
                    </div>
                </form>
            </x-modal>
        @endforeach
    </div>
</div>
