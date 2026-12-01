<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-bold text-xl text-gray-900 leading-tight">
                    {{ __('Tugas Pengiriman Kurir') }}
                </h2>
                <p class="text-xs text-gray-500 mt-0.5">Daftar pesanan aktif yang ditugaskan kepada Anda</p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800">
                {{ $activeTasks->count() }} Tugas Aktif
            </span>
        </div>
    </x-slot>

    @php
        $hasActiveDelivery = $activeTasks->contains('status', 'dikirim');
    @endphp

    <div class="py-6">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 space-y-4">

            @if(session('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm font-medium shadow-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-xl text-sm font-medium shadow-sm">
                    {{ session('error') }}
                </div>
            @endif

            <!-- Panel Status GPS Live Tracking Kurir -->
            <div id="gps-status-card" class="rounded-2xl border p-4 shadow-sm transition {{ $hasActiveDelivery ? 'bg-blue-50 border-blue-200' : 'bg-white border-gray-200' }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start space-x-3">
                        <div id="gps-pulse-dot" class="mt-1 w-3 h-3 rounded-full {{ $hasActiveDelivery ? 'bg-blue-600 animate-ping' : 'bg-gray-400' }}"></div>
                        <div>
                            <h3 id="gps-status-title" class="text-sm font-bold text-gray-900">
                                {{ $hasActiveDelivery ? 'Mengaktifkan Pelacakan GPS Live...' : 'Pelacakan GPS Siaga' }}
                            </h3>
                            <p id="gps-status-desc" class="text-xs text-gray-600 mt-0.5">
                                {{ $hasActiveDelivery
                                    ? 'Koordinat lokasi Anda dikirim otomatis setiap 5 detik selama ada pesanan berstatus Dikirim.'
                                    : 'Klik tombol "Mulai Pengiriman" pada salah satu tugas di bawah untuk mulai mengirim koordinat GPS.' }}
                            </p>
                            <p id="gps-coords-info" class="text-[11px] font-mono text-blue-700 mt-1 hidden"></p>
                        </div>
                    </div>

                    <button
                        type="button"
                        id="btn-retry-gps"
                        onclick="window.initCourierGpsTracking(true)"
                        class="shrink-0 px-3 py-1.5 rounded-lg text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white shadow-sm transition"
                    >
                        Sinkron GPS
                    </button>
                </div>

                <!-- Alert Error jika Izin GPS Ditolak -->
                <div id="gps-error-alert" class="hidden mt-3 bg-red-100 border border-red-300 text-red-800 px-3.5 py-2.5 rounded-xl text-xs font-semibold">
                    <div class="font-bold mb-0.5">⚠️ Gagal Mengakses Lokasi GPS!</div>
                    <span id="gps-error-message">Izin lokasi (GPS) ditolak. Mohon aktifkan & izinkan akses lokasi pada browser/HP Anda agar pelanggan dan pemilik dapat memantau posisi pengiriman.</span>
                </div>
            </div>

            <!-- Daftar Tugas Aktif (Status: diproses / dikirim) -->
            <div class="space-y-4">
                <h3 class="text-sm font-bold text-gray-700 uppercase tracking-wider px-1">
                    Daftar Tugas Aktif ({{ $activeTasks->count() }})
                </h3>

                @forelse($activeTasks as $task)
                    <div
                        x-data="{ showFinishForm: false }"
                        class="bg-white rounded-2xl shadow-sm border {{ $task->status === 'dikirim' ? 'border-blue-400 ring-2 ring-blue-500/10' : 'border-gray-200' }} overflow-hidden"
                    >
                        <!-- Header Card Tugas -->
                        <div class="p-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/70">
                            <div>
                                <span class="text-xs font-bold text-gray-900 block">{{ $task->invoice_number }}</span>
                                <span class="text-[11px] text-gray-500">{{ \Carbon\Carbon::parse($task->date)->format('d M Y') }}</span>
                            </div>

                            <div class="flex items-center gap-1.5">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold uppercase
                                    {{ $task->payment_method === 'cash' ? 'bg-amber-100 text-amber-800' : 'bg-indigo-100 text-indigo-800' }}">
                                    {{ $task->payment_method === 'cash' ? 'COD' : ucfirst($task->payment_method) }}
                                </span>

                                <span class="px-3 py-1 rounded-full text-xs font-bold
                                    {{ $task->status === 'dikirim' ? 'bg-blue-600 text-white' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $task->status === 'dikirim' ? 'Sedang Dikirim' : 'Siap Diantar (Diproses)' }}
                                </span>
                            </div>
                        </div>

                        <!-- Isi Card Tugas -->
                        <div class="p-4 space-y-3.5">
                            <!-- Info Pelanggan & Alamat -->
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <div class="font-bold text-base text-gray-900">{{ $task->customer->name ?? 'Pelanggan' }}</div>
                                    @if($task->customer?->phone)
                                        <a href="tel:{{ $task->customer->phone }}" class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            📞 {{ $task->customer->phone }}
                                        </a>
                                    @endif
                                </div>

                                <div class="text-xs text-gray-700 bg-gray-50 p-3 rounded-xl border border-gray-200/80">
                                    <span class="font-semibold text-gray-500 block mb-0.5">Alamat Tujuan:</span>
                                    {{ $task->delivery_address ?: ($task->customer->address ?? 'Alamat belum diisi') }}
                                </div>

                                <!-- Tombol Buka Navigasi Peta -->
                                @php
                                    $mapsLink = null;
                                    if ($task->dest_latitude && $task->dest_longitude) {
                                        $mapsLink = "https://www.google.com/maps/dir/?api=1&destination={$task->dest_latitude},{$task->dest_longitude}";
                                    } elseif ($task->customer?->maps_url) {
                                        $mapsLink = $task->customer->maps_url;
                                    } elseif ($task->delivery_address || $task->customer?->address) {
                                        $mapsLink = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($task->delivery_address ?: $task->customer->address);
                                    }
                                @endphp
                                @if($mapsLink)
                                    <a href="{{ $mapsLink }}" target="_blank" class="inline-flex items-center text-xs font-bold text-blue-600 hover:text-blue-800">
                                        📍 Buka Rute di Google Maps &rarr;
                                    </a>
                                @endif
                            </div>

                            <!-- Rincian Barang yang Diantar -->
                            <div class="border-t border-gray-100 pt-3">
                                <span class="text-xs font-bold text-gray-500 uppercase block mb-2">Barang yang Diantar:</span>
                                <div class="space-y-1.5">
                                    @foreach($task->transactionDetails as $detail)
                                        <div class="flex items-center justify-between text-sm bg-slate-50 px-3 py-2 rounded-lg border border-slate-200/70">
                                            <span class="font-semibold text-gray-800">{{ $detail->product->name ?? 'Produk' }}</span>
                                            <span class="font-extrabold text-blue-700">{{ $detail->qty_kirim_isi }} Galon Isi</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Total Tagihan -->
                            <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                                <span class="text-xs font-semibold text-gray-500">
                                    {{ $task->payment_method === 'cash' ? 'Tagihan Tunai (COD) yang Harus Diterima:' : 'Total Pembayaran (Transfer Lunas):' }}
                                </span>
                                <span class="text-lg font-extrabold {{ $task->payment_method === 'cash' ? 'text-amber-700' : 'text-gray-900' }}">
                                    Rp {{ number_format($task->total_price, 0, ',', '.') }}
                                </span>
                            </div>

                            <!-- Tombol Aksi Utama Kurir -->
                            <div class="pt-3 border-t border-gray-100">
                                @if($task->status === 'diproses')
                                    <form
                                        method="POST"
                                        action="{{ route('transactions.update-status', $task->id) }}"
                                        onsubmit="return window.handleStartDeliverySubmit(this);"
                                    >
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="dikirim">
                                        <button
                                            type="submit"
                                            class="w-full py-3 px-4 rounded-xl font-bold text-sm text-white bg-blue-600 hover:bg-blue-700 active:bg-blue-800 shadow-md transition flex items-center justify-center gap-2"
                                        >
                                            <span>🚀 Mulai Pengiriman (Aktifkan GPS)</span>
                                        </button>
                                    </form>
                                @elseif($task->status === 'dikirim')
                                    <button
                                        type="button"
                                        @click="showFinishForm = !showFinishForm"
                                        class="w-full py-3 px-4 rounded-xl font-bold text-sm text-white bg-emerald-600 hover:bg-emerald-700 shadow-md transition flex items-center justify-center gap-2"
                                    >
                                        <span x-text="showFinishForm ? 'Tutup Form Konfirmasi' : '✅ Konfirmasi Selesai Pengiriman'"></span>
                                    </button>

                                    <!-- Form Expandable Konfirmasi Selesai -->
                                    <div x-show="showFinishForm" x-transition class="mt-4 bg-emerald-50/70 border border-emerald-200 rounded-xl p-4">
                                        <form method="POST" action="{{ route('transactions.update-status', $task->id) }}" class="space-y-4">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="selesai">

                                            <div>
                                                <h4 class="text-sm font-bold text-gray-900">Form Konfirmasi Selesai</h4>
                                                <p class="text-xs text-gray-600">Masukkan jumlah galon kosong yang dikembalikan oleh pelanggan.</p>
                                            </div>

                                            <div class="space-y-3">
                                                @foreach($task->transactionDetails as $detail)
                                                    <div class="bg-white p-3 rounded-xl border border-gray-200">
                                                        <div class="flex items-center justify-between mb-2">
                                                            <span class="text-xs font-bold text-gray-900">{{ $detail->product->name ?? 'Produk' }}</span>
                                                            <span class="text-xs font-semibold text-blue-700">Diantar: {{ $detail->qty_kirim_isi }} Isi</span>
                                                        </div>
                                                        <input type="hidden" name="actual_details[{{ $detail->id }}][qty_kirim_isi]" value="{{ $detail->qty_kirim_isi }}">

                                                        <label class="block text-xs font-semibold text-gray-700 mb-1">
                                                            Jumlah Galon Kosong Kembali (`qty_tarik_kosong`) <span class="text-red-500">*</span>
                                                        </label>
                                                        <input
                                                            type="number"
                                                            name="actual_details[{{ $detail->id }}][qty_tarik_kosong]"
                                                            min="0"
                                                            value="{{ old("actual_details.{$detail->id}.qty_tarik_kosong", $detail->qty_kirim_isi) }}"
                                                            required
                                                            class="w-full rounded-lg border-gray-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                                                        >
                                                    </div>
                                                @endforeach
                                            </div>

                                            <!-- Centang Konfirmasi Pembayaran -->
                                            <div class="bg-white p-3 rounded-xl border border-gray-200">
                                                <label class="flex items-start space-x-2.5 cursor-pointer">
                                                    <input
                                                        type="checkbox"
                                                        name="confirm_payment"
                                                        value="1"
                                                        required
                                                        class="mt-0.5 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500"
                                                    >
                                                    <span class="text-xs text-gray-800 font-medium leading-snug">
                                                        @if($task->payment_method === 'cash')
                                                            Saya konfirmasi telah menerima pembayaran tunai <strong>COD sebesar Rp {{ number_format($task->total_price, 0, ',', '.') }}</strong> dari pelanggan (status bayar otomatis menjadi <strong>Lunas</strong>).
                                                        @else
                                                            Saya konfirmasi pesanan telah diserahkan dengan lengkap kepada pelanggan (Pembayaran Transfer Lunas).
                                                        @endif
                                                    </span>
                                                </label>
                                            </div>

                                            <div class="flex items-center justify-end gap-2 pt-1">
                                                <button
                                                    type="button"
                                                    @click="showFinishForm = false"
                                                    class="px-3.5 py-2 rounded-lg text-xs font-semibold bg-white border border-gray-300 text-gray-700 hover:bg-gray-50"
                                                >
                                                    Batal
                                                </button>
                                                <button
                                                    type="submit"
                                                    class="px-4 py-2 rounded-lg text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm"
                                                >
                                                    Simpan & Selesaikan Tugas
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="bg-white rounded-2xl border border-gray-200 p-8 text-center">
                        <div class="w-12 h-12 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center mx-auto mb-3 text-xl">
                            🛵
                        </div>
                        <h4 class="text-base font-bold text-gray-900 mb-1">Tidak Ada Tugas Pengiriman Aktif</h4>
                        <p class="text-xs text-gray-500">Saat ini belum ada pesanan berstatus Diproses atau Dikirim yang ditugaskan kepada Anda.</p>
                    </div>
                @endforelse
            </div>

            <!-- Riwayat Pengiriman Selesai Terakhir -->
            @if($completedTasks->isNotEmpty())
                <div class="pt-4 space-y-3">
                    <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider px-1">
                        Riwayat Tugas Selesai Terakhir
                    </h3>
                    <div class="bg-white rounded-2xl border border-gray-200 divide-y divide-gray-100 overflow-hidden">
                        @foreach($completedTasks as $done)
                            <div class="p-3.5 flex items-center justify-between text-xs">
                                <div>
                                    <div class="font-bold text-gray-900">{{ $done->invoice_number }} — {{ $done->customer->name ?? '-' }}</div>
                                    <div class="text-gray-500">
                                        {{ \Carbon\Carbon::parse($done->date)->format('d M Y') }} &bull;
                                        Rp {{ number_format($done->total_price, 0, ',', '.') }} ({{ strtoupper($done->payment_method) }})
                                    </div>
                                </div>
                                <span class="px-2.5 py-1 rounded-full font-bold bg-emerald-100 text-emerald-800">
                                    Selesai
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

        </div>
    </div>

    <script>
        (function () {
            const hasActiveDelivery = @json($hasActiveDelivery);
            const updateUrl = @json(route('tracking.update'));
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            let watchId = null;
            let intervalId = null;
            let latestCoords = null;

            const statusCard = document.getElementById('gps-status-card');
            const pulseDot = document.getElementById('gps-pulse-dot');
            const statusTitle = document.getElementById('gps-status-title');
            const statusDesc = document.getElementById('gps-status-desc');
            const coordsInfo = document.getElementById('gps-coords-info');
            const errorAlert = document.getElementById('gps-error-alert');
            const errorMessage = document.getElementById('gps-error-message');

            function showGpsError(msg) {
                errorAlert.classList.remove('hidden');
                errorMessage.textContent = msg;
                pulseDot.className = 'mt-1 w-3 h-3 rounded-full bg-red-600';
                statusTitle.textContent = 'Pelacakan GPS Bermasalah';
            }

            function hideGpsError() {
                errorAlert.classList.add('hidden');
            }

            async function sendCoordinatesToServer(lat, lng) {
                try {
                    const response = await fetch(updateUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({
                            latitude: lat,
                            longitude: lng
                        })
                    });

                    if (response.ok) {
                        const result = await response.json();
                        const timeStr = new Date().toLocaleTimeString('id-ID');
                        coordsInfo.classList.remove('hidden');
                        coordsInfo.textContent = `GPS Terkirim: ${parseFloat(lat).toFixed(6)}, ${parseFloat(lng).toFixed(6)} (${timeStr})`;
                        pulseDot.className = 'mt-1 w-3 h-3 rounded-full bg-emerald-500 animate-ping';
                        statusTitle.textContent = 'GPS Live Aktif (Interval 5 Detik)';
                        statusDesc.textContent = 'Posisi Anda sedang dipancarkan secara real-time ke peta pelacakan.';
                    }
                } catch (err) {
                    console.error('Gagal mengirim lokasi kurir:', err);
                }
            }

            async function fetchFallbackIpCoords() {
                const endpoints = [
                    'https://get.geojs.io/v1/ip/geo.json',
                    'https://ipapi.co/json/'
                ];
                for (const url of endpoints) {
                    try {
                        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                        if (!res.ok) continue;
                        const data = await res.json();
                        const lat = parseFloat(data.latitude);
                        const lng = parseFloat(data.longitude);
                        if (!isNaN(lat) && !isNaN(lng)) {
                            return { latitude: lat, longitude: lng };
                        }
                    } catch (e) {}
                }
                return null;
            }

            function startWatchPosition(useHighAccuracy = true) {
                if (watchId !== null) {
                    navigator.geolocation.clearWatch(watchId);
                }

                watchId = navigator.geolocation.watchPosition(
                    function (position) {
                        hideGpsError();
                        const isFirstFix = latestCoords === null;
                        latestCoords = {
                            latitude: position.coords.latitude,
                            longitude: position.coords.longitude
                        };

                        if (isFirstFix) {
                            sendCoordinatesToServer(latestCoords.latitude, latestCoords.longitude);
                        }
                    },
                    async function (error) {
                        if (error.code === error.PERMISSION_DENIED) {
                            showGpsError('Izin akses lokasi (GPS) ditolak! Mohon izinkan akses lokasi pada pengaturan browser Anda agar pengiriman dapat dipantau.');
                            return;
                        }

                        // Jika High Accuracy timeout di PC/Laptop, otomatis turunkan ke Low Accuracy (Wi-Fi/Network)
                        if (useHighAccuracy && (error.code === error.TIMEOUT || error.code === error.POSITION_UNAVAILABLE)) {
                            startWatchPosition(false);
                            return;
                        }

                        // Jika di PC/Browser (misal Opera GX) layanan lokasi OS timeout, gunakan fallback lokasi jaringan/IP agar uji coba tetap berjalan
                        const ipCoords = await fetchFallbackIpCoords();
                        if (ipCoords) {
                            hideGpsError();
                            latestCoords = ipCoords;
                            sendCoordinatesToServer(latestCoords.latitude, latestCoords.longitude);
                            statusDesc.textContent = 'Menggunakan lokasi jaringan/IP perangkat (mode uji coba PC/Laptop).';
                            return;
                        }

                        let msg = 'Gagal mendapatkan lokasi GPS.';
                        if (error.code === error.POSITION_UNAVAILABLE) {
                            msg = 'Sinyal lokasi GPS tidak tersedia. Pastikan Location Services di Windows/HP menyala.';
                        } else if (error.code === error.TIMEOUT) {
                            msg = 'Waktu permintaan lokasi GPS habis (timeout). Pastikan Location Services di pengaturan perangkat Anda aktif.';
                        }
                        showGpsError(msg);
                    },
                    {
                        enableHighAccuracy: useHighAccuracy,
                        maximumAge: useHighAccuracy ? 30000 : 300000,
                        timeout: useHighAccuracy ? 6000 : 10000
                    }
                );
            }

            window.initCourierGpsTracking = function (forceStart = false) {
                if (!hasActiveDelivery && !forceStart) {
                    return;
                }

                if (!navigator.geolocation) {
                    showGpsError('Browser atau perangkat Anda tidak mendukung fitur HTML5 Geolocation API.');
                    return;
                }

                hideGpsError();
                startWatchPosition(true);

                if (intervalId !== null) {
                    clearInterval(intervalId);
                }

                // Kirim koordinat setiap 5 detik via Fetch POST ke courier_locations
                intervalId = setInterval(function () {
                    if (latestCoords) {
                        sendCoordinatesToServer(latestCoords.latitude, latestCoords.longitude);
                    }
                }, 5000);
            };

            window.handleStartDeliverySubmit = function (formElement) {
                if (!navigator.geolocation) {
                    showGpsError('Browser Anda tidak mendukung fitur Geolocation GPS.');
                    return confirm('GPS tidak didukung di browser ini. Tetap lanjutkan ubah status pengiriman?');
                }

                // Aktifkan watchPosition dan kirim koordinat awal sebelum form submit
                window.initCourierGpsTracking(true);
                return true;
            };

            document.addEventListener('DOMContentLoaded', function () {
                if (hasActiveDelivery) {
                    window.initCourierGpsTracking(true);
                }
            });
        })();
    </script>
</x-app-layout>
