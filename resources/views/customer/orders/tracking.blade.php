<x-customer-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-2xl font-bold text-slate-900">Live Tracking Pengiriman — {{ $transaction->invoice_number }}</h1>
                    <span class="px-3 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-800">
                        Sedang Dikirim
                    </span>
                </div>
                <p class="text-sm text-slate-500">Posisi kurir diperbarui secara otomatis setiap 5 detik.</p>
            </div>
            <a href="{{ route('customer.orders.show', $transaction->id) }}" class="inline-flex items-center px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold uppercase tracking-wider transition">
                &larr; Detail Pesanan
            </a>
        </div>
    </x-slot>

    <!-- Leaflet CSS & JS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <div class="space-y-6">
        <!-- Info Ringkas Kurir & Status Sinkronisasi -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center space-x-3.5">
                <div class="w-11 h-11 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center text-xl font-bold">
                    🛵
                </div>
                <div>
                    <div class="text-xs font-semibold text-slate-500 uppercase">Kurir Pengantar</div>
                    <div class="text-base font-bold text-slate-900">{{ $transaction->courier->name ?? 'Kurir VND Tirta' }}</div>
                    <div id="courier-last-update" class="text-xs text-blue-600 font-medium">
                        @if($transaction->courier?->courierLocation)
                            Diperbarui: {{ $transaction->courier->courierLocation->updated_at->format('d M Y, H:i:s') }}
                        @else
                            Menunggu sinyal GPS dari kurir...
                        @endif
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 text-xs">
                <span class="inline-flex items-center px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 font-semibold">
                    📍 Tujuan: {{ \Illuminate\Support\Str::limit($transaction->delivery_address ?: ($transaction->customer->address ?? '-'), 45) }}
                </span>
                <span class="inline-flex items-center px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping mr-2"></span>
                    Auto-Refresh 5 Detik
                </span>
            </div>
        </div>

        <!-- Peta Leaflet Simple View -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4">
            <div id="customer-tracking-map" class="w-full h-[520px] rounded-xl border border-slate-300 z-10"></div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const pollingUrl = @json(route('customer.orders.tracking-data', $transaction->id));
            const orderDetailUrl = @json(route('customer.orders.show', $transaction->id));

            const destLat = parseFloat(@json($transaction->dest_latitude ?? -6.200000));
            const destLng = parseFloat(@json($transaction->dest_longitude ?? 106.816666));
            const destAddress = @json($transaction->delivery_address ?: ($transaction->customer->address ?? 'Lokasi Tujuan Pelanggan'));

            const initialCourierLat = @json($transaction->courier?->courierLocation?->latitude);
            const initialCourierLng = @json($transaction->courier?->courierLocation?->longitude);
            const courierName = @json($transaction->courier?->name ?? 'Kurir VND Tirta');

            const map = L.map('customer-tracking-map').setView([destLat, destLng], 14);

            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);

            // Marker Lokasi Tujuan Pelanggan
            const destMarker = L.marker([destLat, destLng]).addTo(map);
            destMarker.bindPopup(`<b>Lokasi Tujuan Anda</b><br>${destAddress}`);

            // Custom Icon Motor Kurir
            const courierIcon = L.icon({
                iconUrl: 'https://cdn-icons-png.flaticon.com/512/2830/2830305.png',
                iconSize: [40, 40],
                iconAnchor: [20, 40],
                popupAnchor: [0, -40]
            });

            let courierMarker = null;
            let routeLine = null;
            let hasFittedBounds = false;

            function renderCourierPosition(lat, lng, updatedAt) {
                const cLat = parseFloat(lat);
                const cLng = parseFloat(lng);
                if (isNaN(cLat) || isNaN(cLng)) return;

                const popupHtml = `<b>Kurir: ${courierName}</b><br>Update: ${updatedAt || 'Baru saja'}`;

                if (courierMarker) {
                    courierMarker.setLatLng([cLat, cLng]);
                    courierMarker.getPopup().setContent(popupHtml);
                } else {
                    courierMarker = L.marker([cLat, cLng], { icon: courierIcon }).addTo(map);
                    courierMarker.bindPopup(popupHtml).openPopup();
                }

                if (routeLine) {
                    routeLine.setLatLngs([[cLat, cLng], [destLat, destLng]]);
                } else {
                    routeLine = L.polyline([[cLat, cLng], [destLat, destLng]], {
                        color: '#2563eb',
                        weight: 3,
                        dashArray: '6, 8',
                        opacity: 0.75
                    }).addTo(map);
                }

                if (!hasFittedBounds) {
                    const group = L.featureGroup([destMarker, courierMarker]);
                    map.fitBounds(group.getBounds().pad(0.25));
                    hasFittedBounds = true;
                }
            }

            if (initialCourierLat !== null && initialCourierLng !== null) {
                renderCourierPosition(initialCourierLat, initialCourierLng, @json($transaction->courier?->courierLocation?->updated_at?->format('d M Y, H:i:s')));
            }

            const lastUpdateEl = document.getElementById('courier-last-update');

            async function pollCourierLocation() {
                try {
                    const response = await fetch(pollingUrl, {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (!response.ok) return;

                    const data = await response.json();

                    if (!data.active) {
                        lastUpdateEl.textContent = 'Pesanan telah selesai atau tidak lagi berstatus dikirim. Mengalihkan...';
                        setTimeout(() => {
                            window.location.href = orderDetailUrl;
                        }, 2000);
                        return;
                    }

                    if (data.courier && data.courier.has_location) {
                        renderCourierPosition(data.courier.latitude, data.courier.longitude, data.courier.updated_at);
                        lastUpdateEl.textContent = 'Diperbarui: ' + data.courier.updated_at;
                    }
                } catch (err) {
                    console.error('Gagal memuat posisi kurir:', err);
                }
            }

            // Polling lokasi kurir setiap 5 detik
            setInterval(pollCourierLocation, 5000);
        });
    </script>
</x-customer-layout>
