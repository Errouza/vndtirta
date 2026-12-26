<x-customer-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Katalog Produk & Checkout Pesanan</h1>
                <p class="text-sm text-slate-500">Pilih produk air minum/gas, tentukan titik lokasi pengantaran di peta, dan pilih metode pembayaran.</p>
            </div>
            <a href="{{ route('customer.orders.index') }}" class="inline-flex items-center px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold uppercase tracking-wider transition">
                Lihat Pesanan Saya &rarr;
            </a>
        </div>
    </x-slot>

    <!-- Leaflet CSS & JS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    @php
        $catalogProducts = $products->map(function ($p) {
            return [
                'id' => $p->id,
                'name' => $p->name,
                'unit' => $p->unit ?: 'Galon',
                'refill_price' => (float) $p->refill_price,
                'new_gallon_price' => (float) $p->new_gallon_price,
                'current_stock_isi' => (int) $p->current_stock_isi,
            ];
        })->values();
    @endphp

    <div
        x-data="{
            products: @js($catalogProducts),
            cart: [],
            paymentMethod: '{{ old('payment_method', 'transfer') }}',
            deliveryAddress: @js(old('delivery_address', $customer->address ?? '')),
            lat: '{{ old('dest_latitude', '-6.200000') }}',
            lng: '{{ old('dest_longitude', '106.816666') }}',
            locating: false,
            locationStatus: '',

            addToCart(product, priceType) {
                const existingIndex = this.cart.findIndex(
                    item => item.product_id === product.id && item.price_type === priceType
                );

                const totalProductQtyInCart = this.getProductQtyInCart(product.id);
                if (totalProductQtyInCart + 1 > product.current_stock_isi) {
                    alert('Stok isi untuk ' + product.name + ' hanya tersisa ' + product.current_stock_isi + '.');
                    return;
                }

                const unitPrice = (priceType === 'new_gallon' && product.new_gallon_price > 0)
                    ? product.new_gallon_price
                    : product.refill_price;

                const priceLabel = (priceType === 'new_gallon' && product.new_gallon_price > 0)
                    ? 'Galon Baru + Isi'
                    : 'Isi Ulang / Standar';

                if (existingIndex > -1) {
                    this.cart[existingIndex].qty += 1;
                } else {
                    this.cart.push({
                        product_id: product.id,
                        name: product.name,
                        price_type: priceType,
                        price_label: priceLabel,
                        unit_price: unitPrice,
                        max_stock: product.current_stock_isi,
                        qty: 1
                    });
                }
            },

            updateQty(index, delta) {
                const item = this.cart[index];
                if (!item) return;

                if (delta > 0) {
                    const totalQty = this.getProductQtyInCart(item.product_id);
                    if (totalQty + delta > item.max_stock) {
                        alert('Melebihi batas stok isi yang tersedia (' + item.max_stock + ').');
                        return;
                    }
                }

                const newQty = item.qty + delta;
                if (newQty <= 0) {
                    this.cart.splice(index, 1);
                } else {
                    this.cart[index].qty = newQty;
                }
            },

            removeItem(index) {
                this.cart.splice(index, 1);
            },

            getProductQtyInCart(productId) {
                return this.cart
                    .filter(i => i.product_id === productId)
                    .reduce((sum, i) => sum + parseInt(i.qty || 0), 0);
            },

            get totalPrice() {
                return this.cart.reduce((sum, item) => sum + (item.unit_price * item.qty), 0);
            },

            formatRupiah(value) {
                return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
            }
        }"
        class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start"
    >
        <!-- Kolom Kiri: Daftar Katalog Produk (7 Kolom) -->
        <div class="lg:col-span-7 space-y-6">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-bold text-slate-900">1. Pilih Produk</h2>
                    <span class="text-xs font-medium text-slate-500">{{ $products->count() }} produk tersedia</span>
                </div>

                @if($errors->any())
                    <div class="mb-4 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-sm">
                        <div class="font-bold mb-1">Periksa kembali input pesanan Anda:</div>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <template x-for="product in products" :key="product.id">
                        <div class="border border-slate-200 rounded-xl p-5 flex flex-col justify-between bg-slate-50/50 hover:border-blue-300 hover:shadow-sm transition">
                            <div>
                                <div class="flex items-start justify-between gap-2 mb-3">
                                    <h3 class="font-bold text-slate-900 text-base leading-snug" x-text="product.name"></h3>
                                    <span
                                        class="shrink-0 text-xs font-semibold px-2.5 py-0.5 rounded-full"
                                        :class="(product.current_stock_isi - getProductQtyInCart(product.id)) > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800'"
                                        x-text="'Stok: ' + (product.current_stock_isi - getProductQtyInCart(product.id))"
                                    ></span>
                                </div>

                                <div class="space-y-2 mb-4">
                                    <div class="flex items-center justify-between text-sm bg-white p-2.5 rounded-lg border border-slate-200/80">
                                        <div>
                                            <span class="block text-xs text-slate-500">Harga Isi Ulang / Standar</span>
                                            <span class="font-bold text-slate-900" x-text="formatRupiah(product.refill_price)"></span>
                                        </div>
                                        <button
                                            type="button"
                                            @click="addToCart(product, 'refill')"
                                            :disabled="(product.current_stock_isi - getProductQtyInCart(product.id)) <= 0"
                                            class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-blue-600 hover:bg-blue-700 disabled:bg-slate-300 text-white transition"
                                        >
                                            + Pilih Isi Ulang
                                        </button>
                                    </div>

                                    <template x-if="product.new_gallon_price > 0">
                                        <div class="flex items-center justify-between text-sm bg-white p-2.5 rounded-lg border border-slate-200/80">
                                            <div>
                                                <span class="block text-xs text-slate-500">Harga + Galon Baru</span>
                                                <span class="font-bold text-blue-700" x-text="formatRupiah(product.new_gallon_price)"></span>
                                            </div>
                                            <button
                                                type="button"
                                                @click="addToCart(product, 'new_gallon')"
                                                :disabled="(product.current_stock_isi - getProductQtyInCart(product.id)) <= 0"
                                                class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-cyan-600 hover:bg-cyan-700 disabled:bg-slate-300 text-white transition"
                                            >
                                                + Galon Baru
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <template x-if="getProductQtyInCart(product.id) > 0">
                                <div class="text-xs font-semibold text-blue-700 bg-blue-50 border border-blue-200 rounded-lg px-3 py-1.5 text-center">
                                    <span x-text="getProductQtyInCart(product.id)"></span> item dipilih di keranjang
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Form Checkout, Peta Leaflet, & Metode Pembayaran (5 Kolom) -->
        <div class="lg:col-span-5">
            <form method="POST" action="{{ route('customer.orders.store') }}" class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 space-y-6">
                @csrf

                <div>
                    <h2 class="text-lg font-bold text-slate-900">2. Rincian Pesanan & Pengiriman</h2>
                    <p class="text-xs text-slate-500">Periksa item pilihan Anda dan lengkapi lokasi pengantaran.</p>
                </div>

                <!-- Daftar Item yang Dipilih -->
                <div class="space-y-3">
                    <template x-if="cart.length === 0">
                        <div class="border-2 border-dashed border-slate-200 rounded-xl p-6 text-center text-sm text-slate-500">
                            Belum ada produk dipilih. Silakan klik tombol <strong>+ Pilih Isi Ulang</strong> atau <strong>+ Galon Baru</strong> pada katalog di samping.
                        </div>
                    </template>

                    <template x-for="(item, index) in cart" :key="item.product_id + '-' + item.price_type">
                        <div class="border border-slate-200 rounded-xl p-3.5 bg-slate-50 flex items-center justify-between gap-3">
                            <!-- Hidden inputs untuk dikirim ke server -->
                            <input type="hidden" :name="`items[${index}][product_id]`" :value="item.product_id">
                            <input type="hidden" :name="`items[${index}][price_type]`" :value="item.price_type">
                            <input type="hidden" :name="`items[${index}][qty]`" :value="item.qty">

                            <div class="min-w-0 flex-1">
                                <div class="font-bold text-sm text-slate-900 truncate" x-text="item.name"></div>
                                <div class="text-xs text-slate-500">
                                    <span x-text="item.price_label"></span> &bull;
                                    <span class="font-semibold text-slate-700" x-text="formatRupiah(item.unit_price)"></span>
                                </div>
                                <div class="text-xs font-bold text-blue-700 mt-1" x-text="'Subtotal: ' + formatRupiah(item.unit_price * item.qty)"></div>
                            </div>

                            <div class="flex items-center space-x-1.5">
                                <button type="button" @click="updateQty(index, -1)" class="w-7 h-7 rounded-lg bg-white border border-slate-300 text-slate-700 hover:bg-slate-100 font-bold text-sm flex items-center justify-center">&minus;</button>
                                <span class="w-8 text-center font-bold text-sm text-slate-900" x-text="item.qty"></span>
                                <button type="button" @click="updateQty(index, 1)" class="w-7 h-7 rounded-lg bg-white border border-slate-300 text-slate-700 hover:bg-slate-100 font-bold text-sm flex items-center justify-center">+</button>
                                <button type="button" @click="removeItem(index)" class="p-1 text-red-500 hover:text-red-700 ml-1" title="Hapus">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Alamat Lengkap Pengiriman -->
                <div>
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <label for="delivery_address" class="block text-sm font-semibold text-slate-700">
                            Alamat Lengkap Pengiriman <span class="text-red-500">*</span>
                        </label>
                        <span id="geocode-status" class="text-[11px] font-medium text-blue-600 hidden"></span>
                    </div>
                    <textarea
                        id="delivery_address"
                        name="delivery_address"
                        rows="3"
                        x-model="deliveryAddress"
                        required
                        placeholder="Geser/klik pin pada peta di bawah agar alamat terisi otomatis, lalu tambahkan nomor rumah atau patokan..."
                        class="w-full rounded-xl border-slate-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm"
                    ></textarea>
                    <p class="text-[11px] text-slate-500 mt-1">Alamat akan terisi otomatis saat Anda menggeser pin atau memilih titik di peta (OpenStreetMap). Anda tetap bisa melengkapinya secara manual.</p>
                    <x-input-error :messages="$errors->get('delivery_address')" class="mt-1" />
                </div>

                <!-- Peta Leaflet Pinpoint Lokasi -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="block text-sm font-semibold text-slate-700">
                            Titik Lokasi Pengiriman (Peta) <span class="text-red-500">*</span>
                        </label>
                        <button
                            type="button"
                            id="btn-detect-location"
                            class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-semibold bg-blue-50 text-blue-700 hover:bg-blue-100 border border-blue-200 transition"
                        >
                            <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            Deteksi Lokasi Saya
                        </button>
                    </div>
                    <p class="text-xs text-slate-500">Geser pin marker atau klik pada peta untuk menandai titik lokasi pengantaran yang akurat.</p>

                    <div id="checkout-map" class="w-full h-64 rounded-xl border border-slate-300 z-10 shadow-inner"></div>

                    <div class="grid grid-cols-2 gap-3 pt-1">
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500">Latitude</label>
                            <input type="text" id="dest_latitude" name="dest_latitude" x-model="lat" readonly class="w-full rounded-lg border-slate-200 bg-slate-100 text-xs text-slate-700 py-1.5" required>
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500">Longitude</label>
                            <input type="text" id="dest_longitude" name="dest_longitude" x-model="lng" readonly class="w-full rounded-lg border-slate-200 bg-slate-100 text-xs text-slate-700 py-1.5" required>
                        </div>
                    </div>
                </div>

                <!-- Pilihan Metode Pembayaran -->
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                        Metode Pembayaran <span class="text-red-500">*</span>
                    </label>
                    <div class="grid grid-cols-2 gap-3">
                        <label
                            class="cursor-pointer border rounded-xl p-3.5 flex flex-col justify-between transition"
                            :class="paymentMethod === 'transfer' ? 'border-blue-600 bg-blue-50/70 ring-2 ring-blue-500/20' : 'border-slate-200 hover:bg-slate-50'"
                        >
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-sm font-bold text-slate-900">Transfer Bank</span>
                                <input type="radio" name="payment_method" value="transfer" x-model="paymentMethod" class="text-blue-600 focus:ring-blue-500">
                            </div>
                            <span class="text-xs text-slate-500">Upload bukti transfer setelah checkout.</span>
                        </label>

                        <label
                            class="cursor-pointer border rounded-xl p-3.5 flex flex-col justify-between transition"
                            :class="paymentMethod === 'cash' ? 'border-blue-600 bg-blue-50/70 ring-2 ring-blue-500/20' : 'border-slate-200 hover:bg-slate-50'"
                        >
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-sm font-bold text-slate-900">Cash (COD)</span>
                                <input type="radio" name="payment_method" value="cash" x-model="paymentMethod" class="text-blue-600 focus:ring-blue-500">
                            </div>
                            <span class="text-xs text-slate-500">Bayar tunai di tempat saat kurir tiba.</span>
                        </label>
                    </div>
                    <x-input-error :messages="$errors->get('payment_method')" class="mt-1" />
                </div>

                <!-- Ringkasan Total & Tombol Submit -->
                <div class="pt-4 border-t border-slate-200 space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-semibold text-slate-600">Total Pembayaran</span>
                        <span class="text-2xl font-extrabold text-blue-700" x-text="formatRupiah(totalPrice)"></span>
                    </div>

                    <button
                        type="submit"
                        :disabled="cart.length === 0"
                        class="w-full py-3 px-4 rounded-xl font-bold text-sm text-white bg-blue-600 hover:bg-blue-700 disabled:bg-slate-300 disabled:cursor-not-allowed shadow-md hover:shadow-lg transition"
                    >
                        Buat Pesanan Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const latInput = document.getElementById('dest_latitude');
            const lngInput = document.getElementById('dest_longitude');
            const addressInput = document.getElementById('delivery_address');
            const geocodeStatus = document.getElementById('geocode-status');
            const detectBtn = document.getElementById('btn-detect-location');
            const reverseGeocodeUrl = "{{ route('geocode.reverse') }}";
            let geocodeController = null;

            const initialLat = parseFloat(latInput.value) || -6.200000;
            const initialLng = parseFloat(lngInput.value) || 106.816666;

            const map = L.map('checkout-map').setView([initialLat, initialLng], 13);

            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);

            const marker = L.marker([initialLat, initialLng], {
                draggable: true
            }).addTo(map);

            function setGeocodeStatus(message, tone = 'info') {
                if (!geocodeStatus) return;
                if (!message) {
                    geocodeStatus.classList.add('hidden');
                    geocodeStatus.textContent = '';
                    return;
                }
                geocodeStatus.textContent = message;
                geocodeStatus.classList.remove('hidden', 'text-blue-600', 'text-emerald-600', 'text-amber-600');
                if (tone === 'success') {
                    geocodeStatus.classList.add('text-emerald-600');
                } else if (tone === 'warning') {
                    geocodeStatus.classList.add('text-amber-600');
                } else {
                    geocodeStatus.classList.add('text-blue-600');
                }
            }

            async function reverseGeocodeAndFillAddress(lat, lng) {
                if (!addressInput) return;

                if (geocodeController) {
                    geocodeController.abort();
                }
                geocodeController = new AbortController();

                setGeocodeStatus('Mengambil alamat dari peta...', 'info');

                try {
                    const url = `${reverseGeocodeUrl}?lat=${encodeURIComponent(lat)}&lng=${encodeURIComponent(lng)}`;
                    const res = await fetch(url, {
                        headers: { 'Accept': 'application/json' },
                        signal: geocodeController.signal
                    });

                    if (res.ok) {
                        const data = await res.json();
                        if (data.status === 'success' && data.address) {
                            addressInput.value = data.address;
                            addressInput.dispatchEvent(new Event('input'));
                            setGeocodeStatus('✓ Alamat terisi otomatis dari peta', 'success');
                            return;
                        }
                    }

                    // Fallback langsung ke Nominatim publik jika proxy server timeout
                    const directRes = await fetch(
                        `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lng)}&accept-language=id`,
                        { headers: { 'Accept': 'application/json' }, signal: geocodeController.signal }
                    );
                    if (directRes.ok) {
                        const directData = await directRes.json();
                        if (directData.display_name) {
                            addressInput.value = directData.display_name;
                            addressInput.dispatchEvent(new Event('input'));
                            setGeocodeStatus('✓ Alamat terisi otomatis dari peta', 'success');
                            return;
                        }
                    }

                    setGeocodeStatus('Koordinat tersimpan — silakan ketik alamat manual', 'warning');
                } catch (err) {
                    if (err.name === 'AbortError') return;
                    setGeocodeStatus('Koordinat tersimpan — silakan ketik alamat manual', 'warning');
                }
            }

            function updateCoordinates(lat, lng, shouldGeocode = true) {
                const fixedLat = parseFloat(lat).toFixed(8);
                const fixedLng = parseFloat(lng).toFixed(8);
                latInput.value = fixedLat;
                lngInput.value = fixedLng;
                latInput.dispatchEvent(new Event('input'));
                lngInput.dispatchEvent(new Event('input'));

                if (shouldGeocode) {
                    reverseGeocodeAndFillAddress(fixedLat, fixedLng);
                }
            }

            marker.on('dragend', function (e) {
                const pos = e.target.getLatLng();
                updateCoordinates(pos.lat, pos.lng, true);
            });

            map.on('click', function (e) {
                marker.setLatLng(e.latlng);
                updateCoordinates(e.latlng.lat, e.latlng.lng, true);
            });

            async function fallbackIpLocation() {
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
                            return { lat, lng };
                        }
                    } catch (e) {
                        // Lanjut ke endpoint fallback berikutnya
                    }
                }
                return null;
            }

            function applyDetectedLocation(lat, lng, zoom = 16) {
                map.setView([lat, lng], zoom);
                marker.setLatLng([lat, lng]);
                updateCoordinates(lat, lng);
            }

            detectBtn.addEventListener('click', function () {
                detectBtn.disabled = true;
                const originalText = detectBtn.innerHTML;
                detectBtn.textContent = 'Mendeteksi lokasi...';

                function finishDetect() {
                    detectBtn.disabled = false;
                    detectBtn.innerHTML = originalText;
                }

                async function handleFallbackOrError(errorMsg) {
                    const ipCoords = await fallbackIpLocation();
                    finishDetect();
                    if (ipCoords) {
                        applyDetectedLocation(ipCoords.lat, ipCoords.lng, 14);
                        alert('GPS perangkat tidak merespons (Timeout). Lokasi perkiraan jaringan/IP berhasil digunakan — silakan geser pin marker di peta agar tepat di titik alamat Anda.');
                    } else {
                        alert('Gagal mendeteksi lokasi GPS (' + errorMsg + '). Silakan klik langsung pada peta atau geser pin biru ke lokasi pengiriman Anda.');
                    }
                }

                if (!navigator.geolocation) {
                    handleFallbackOrError('Geolocation tidak didukung browser');
                    return;
                }

                // Percobaan 1: High Accuracy (GPS) dengan batas waktu 5 detik
                navigator.geolocation.getCurrentPosition(
                    function (position) {
                        applyDetectedLocation(position.coords.latitude, position.coords.longitude, 16);
                        finishDetect();
                    },
                    function (errHigh) {
                        if (errHigh.code === errHigh.PERMISSION_DENIED) {
                            finishDetect();
                            alert('Izin akses lokasi ditolak di browser. Silakan izinkan lokasi di ikon gembok/address bar browser, atau langsung klik/geser pin di peta.');
                            return;
                        }

                        // Percobaan 2: Low Accuracy (Wi-Fi / OS Location) jika GPS hardware timeout di PC/Laptop
                        navigator.geolocation.getCurrentPosition(
                            function (position) {
                                applyDetectedLocation(position.coords.latitude, position.coords.longitude, 15);
                                finishDetect();
                            },
                            function (errLow) {
                                // Percobaan 3: Fallback ke estimasi lokasi jaringan/IP agar uji coba di PC/Opera tetap berjalan lancar
                                handleFallbackOrError(errLow.message);
                            },
                            { enableHighAccuracy: false, timeout: 7000, maximumAge: 300000 }
                        );
                    },
                    { enableHighAccuracy: true, timeout: 5000, maximumAge: 60000 }
                );
            });
        });
    </script>
</x-customer-layout>
