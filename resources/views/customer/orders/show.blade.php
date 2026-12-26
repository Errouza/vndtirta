<x-customer-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Detail Tagihan & Pesanan — {{ $transaction->invoice_number }}</h1>
                <p class="text-sm text-slate-500">Dibuat pada {{ \Carbon\Carbon::parse($transaction->date)->format('d M Y') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if($transaction->status === 'dikirim')
                    <a href="{{ route('customer.orders.tracking', $transaction->id) }}" class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold uppercase tracking-wider shadow-sm transition">
                        🛵 Live Tracking Kurir
                    </a>
                @endif
                <a href="{{ route('customer.orders.index') }}" class="inline-flex items-center px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold uppercase tracking-wider transition">
                    &larr; Kembali ke Pesanan Saya
                </a>
            </div>
        </div>
    </x-slot>

    <!-- Leaflet CSS & JS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <!-- Kolom Kiri: Rincian Tagihan & Lokasi (7 Kolom) -->
        <div class="lg:col-span-7 space-y-6">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-slate-100">
                    <div>
                        <span class="text-xs text-slate-500 uppercase font-semibold">Nomor Invoice</span>
                        <h2 class="text-xl font-extrabold text-slate-900">{{ $transaction->invoice_number }}</h2>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-3 py-1 rounded-full text-xs font-bold
                            {{ $transaction->status === 'selesai' ? 'bg-emerald-100 text-emerald-800' :
                               ($transaction->status === 'batal' ? 'bg-red-100 text-red-800' :
                               ($transaction->status === 'dikirim' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800')) }}">
                            Status: {{ str_replace('_', ' ', ucfirst($transaction->status)) }}
                        </span>

                        <span class="px-3 py-1 rounded-full text-xs font-bold
                            {{ $transaction->payment_status === 'lunas' ? 'bg-emerald-100 text-emerald-800' :
                               ($transaction->payment_status === 'ditolak' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800') }}">
                            Bayar: {{ ucfirst($transaction->payment_status) }}
                        </span>
                    </div>
                </div>

                <!-- Rincian Item -->
                <div>
                    <h3 class="text-sm font-bold text-slate-800 mb-3">Rincian Produk Dipesan</h3>
                    <div class="divide-y divide-slate-100 border border-slate-200 rounded-xl overflow-hidden">
                        @foreach($transaction->transactionDetails as $detail)
                            <div class="p-3.5 bg-white flex items-center justify-between text-sm">
                                <div>
                                    <div class="font-bold text-slate-900">{{ $detail->product->name ?? 'Produk' }}</div>
                                    <div class="text-xs text-slate-500">Jumlah: {{ $detail->qty_kirim_isi }} galon isi</div>
                                </div>
                                <div class="font-bold text-slate-900">
                                    Rp {{ number_format($detail->subtotal, 0, ',', '.') }}
                                </div>
                            </div>
                        @endforeach
                        <div class="p-4 bg-slate-50 flex items-center justify-between">
                            <span class="font-bold text-slate-700 text-sm">Total Tagihan</span>
                            <span class="text-xl font-extrabold text-blue-700">Rp {{ number_format($transaction->total_price, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                <!-- Info Pengiriman & Kurir -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                    <div class="bg-slate-50 rounded-xl p-4 border border-slate-200/70">
                        <span class="text-xs text-slate-500 font-semibold uppercase block mb-1">Metode Pembayaran</span>
                        <span class="text-sm font-bold text-slate-900 uppercase">
                            {{ $transaction->payment_method === 'cash' ? 'Cash (COD)' : 'Transfer Bank' }}
                        </span>
                    </div>

                    <div class="bg-slate-50 rounded-xl p-4 border border-slate-200/70">
                        <span class="text-xs text-slate-500 font-semibold uppercase block mb-1">Kurir Pengantar</span>
                        <span class="text-sm font-bold text-blue-700">
                            {{ $transaction->courier->name ?? 'Menunggu Penugasan Kurir' }}
                        </span>
                    </div>
                </div>

                <div>
                    <span class="text-xs text-slate-500 font-semibold uppercase block mb-1">Alamat Pengiriman</span>
                    <p class="text-sm text-slate-800 bg-slate-50 p-3.5 rounded-xl border border-slate-200/70">
                        {{ $transaction->delivery_address ?: ($transaction->customer->address ?? '-') }}
                    </p>
                </div>

                @if($transaction->dest_latitude && $transaction->dest_longitude)
                    <div>
                        <span class="text-xs text-slate-500 font-semibold uppercase block mb-2">Titik Lokasi Pengantaran</span>
                        <div id="order-detail-map" class="w-full h-56 rounded-xl border border-slate-300 z-10"></div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Kolom Kanan: Instruksi Pembayaran & Upload Bukti Transfer (5 Kolom) -->
        <div class="lg:col-span-5 space-y-6">
            @if($transaction->payment_method === 'transfer')
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 space-y-5">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Pembayaran Transfer Bank</h3>
                        <p class="text-xs text-slate-500">Silakan transfer sesuai nominal tagihan ke rekening resmi VND Tirta berikut:</p>
                    </div>

                    <div class="bg-gradient-to-br from-blue-600 to-cyan-600 text-white rounded-xl p-4 shadow-sm space-y-2">
                        <div class="flex items-center justify-between text-xs text-cyan-100">
                            <span>Bank Tujuan</span>
                            <span class="font-bold text-white">BCA / Mandiri — VND Tirta</span>
                        </div>
                        <div class="text-lg font-extrabold tracking-wider">123-456-7890</div>
                        <div class="text-xs text-cyan-100">a.n. <strong class="text-white">PT VND Tirta Distribusi</strong></div>
                        <div class="pt-2 border-t border-white/20 flex items-center justify-between">
                            <span class="text-xs">Nominal Transfer:</span>
                            <span class="text-base font-extrabold">Rp {{ number_format($transaction->total_price, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <!-- Preview Bukti Transfer yang Sudah Diunggah -->
                    @if($transaction->payment_proof)
                        @php
                            $proofUrl = \Illuminate\Support\Str::startsWith($transaction->payment_proof, ['http://', 'https://', '/'])
                                ? $transaction->payment_proof
                                : \Illuminate\Support\Facades\Storage::url($transaction->payment_proof);
                        @endphp
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-emerald-700 uppercase">Bukti Transfer Terunggah</span>
                                <a href="{{ $proofUrl }}" target="_blank" class="text-xs text-blue-600 hover:underline">Lihat Ukuran Penuh</a>
                            </div>
                            <div class="bg-slate-100 border border-slate-200 rounded-xl p-3 flex justify-center">
                                <img src="{{ $proofUrl }}" alt="Bukti Transfer" class="max-h-64 rounded-lg object-contain shadow-sm">
                            </div>
                        </div>
                    @endif

                    <!-- Form Upload Bukti Transfer (Hanya jika masih pending dan belum batal) -->
                    @if($transaction->payment_status === 'pending' && $transaction->status !== 'batal')
                        <form method="POST" action="{{ route('customer.orders.upload-proof', $transaction->id) }}" enctype="multipart/form-data" class="space-y-4 pt-2 border-t border-slate-200">
                            @csrf
                            <div>
                                <label for="payment_proof" class="block text-sm font-semibold text-slate-700 mb-1">
                                    {{ $transaction->payment_proof ? 'Unggah Ulang Bukti Transfer' : 'Unggah Gambar Bukti Transfer' }} <span class="text-red-500">*</span>
                                </label>
                                <input
                                    id="payment_proof"
                                    type="file"
                                    name="payment_proof"
                                    accept="image/jpeg,image/png,image/webp"
                                    required
                                    class="block w-full text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 border border-slate-300 rounded-xl p-1.5"
                                >
                                <p class="text-[11px] text-slate-500 mt-1">Format: JPG, PNG, atau WEBP (Maksimal 4 MB).</p>
                                <x-input-error :messages="$errors->get('payment_proof')" class="mt-1" />
                            </div>

                            <button type="submit" class="w-full py-2.5 px-4 rounded-xl font-bold text-sm text-white bg-blue-600 hover:bg-blue-700 shadow-sm transition">
                                {{ $transaction->payment_proof ? 'Perbarui Bukti Transfer' : 'Unggah Bukti Transfer' }}
                            </button>
                        </form>
                    @elseif($transaction->payment_status === 'lunas')
                        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl p-4 text-sm font-medium">
                            Pembayaran transfer Anda telah divalidasi (<strong>Lunas</strong>) dan pesanan sedang diproses oleh kurir.
                        </div>
                    @elseif($transaction->payment_status === 'ditolak')
                        <div class="bg-red-50 border border-red-200 text-red-800 rounded-xl p-4 text-sm space-y-2">
                            <div class="font-bold flex items-center gap-1.5 text-red-900">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Pembayaran Transfer Ditolak & Pesanan Dibatalkan</span>
                            </div>
                            @if($transaction->rejection_reason)
                                <div class="bg-white/80 border border-red-200 rounded-lg p-3 text-xs text-red-900">
                                    <span class="block font-bold uppercase text-[10px] text-red-600 mb-0.5">Alasan Penolakan dari Toko:</span>
                                    {{ $transaction->rejection_reason }}
                                </div>
                            @else
                                <p class="text-xs text-red-700">Maaf, pembayaran transfer untuk pesanan ini ditolak oleh toko dan pesanan telah dibatalkan.</p>
                            @endif
                            <p class="text-xs text-red-700">Silakan buat pesanan baru di halaman katalog apabila Anda masih ingin memesan.</p>
                        </div>
                    @endif
                </div>
            @else
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 space-y-3">
                    <h3 class="text-lg font-bold text-slate-900">Pembayaran Tunai di Tempat (COD)</h3>
                    <p class="text-sm text-slate-600">
                        Pesanan Anda menggunakan metode <strong>Cash (COD)</strong>. Silakan siapkan uang tunai sebesar
                        <strong class="text-slate-900">Rp {{ number_format($transaction->total_price, 0, ',', '.') }}</strong>
                        serta galon kosong (jika isi ulang) saat kurir tiba di lokasi Anda.
                    </p>
                </div>
            @endif
        </div>
    </div>

    @if($transaction->dest_latitude && $transaction->dest_longitude)
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const lat = parseFloat('{{ $transaction->dest_latitude }}');
                const lng = parseFloat('{{ $transaction->dest_longitude }}');
                const map = L.map('order-detail-map').setView([lat, lng], 15);

                L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                }).addTo(map);

                L.marker([lat, lng]).addTo(map)
                    .bindPopup('<b>Lokasi Tujuan Pengiriman</b><br>{{ addslashes($transaction->delivery_address) }}')
                    .openPopup();
            });
        </script>
    @endif
</x-customer-layout>
