<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ __('Live Tracking Kurir (Advance View)') }}
                </h2>
                <p class="text-xs text-gray-500">Pemantauan posisi GPS seluruh kurir beserta tugas pengantaran aktif secara real-time.</p>
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping mr-2"></span>
                Auto-Sync 5 Detik &bull; <span id="last-sync-time" class="ml-1">Memuat...</span>
            </span>
        </div>
    </x-slot>

    <!-- Leaflet CSS & JS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                <!-- Panel Daftar Kurir & Tugas Aktif (4 Kolom) -->
                <div class="lg:col-span-4 bg-white overflow-hidden shadow-sm sm:rounded-xl border border-gray-200">
                    <div class="p-4 border-b border-gray-100 bg-gray-50 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-gray-900">Daftar Kurir & Pengiriman</h3>
                        <button
                            type="button"
                            id="btn-refresh-tracking"
                            class="text-xs font-semibold text-blue-600 hover:text-blue-800"
                        >
                            Segarkan
                        </button>
                    </div>
                    <div id="courier-list-container" class="divide-y divide-gray-100 max-h-[580px] overflow-y-auto p-3 space-y-2.5">
                        <div class="p-6 text-center text-xs text-gray-500">
                            Memuat data kurir aktif...
                        </div>
                    </div>
                </div>

                <!-- Peta Leaflet Advance View (8 Kolom) -->
                <div class="lg:col-span-8 bg-white overflow-hidden shadow-sm sm:rounded-xl border border-gray-200 p-4">
                    <div id="map" class="w-full h-[600px] rounded-xl shadow-inner border border-gray-300 z-10"></div>
                </div>

            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const activeCouriersUrl = @json(route('tracking.active-couriers'));
            const courierListContainer = document.getElementById('courier-list-container');
            const lastSyncTimeEl = document.getElementById('last-sync-time');
            const refreshBtn = document.getElementById('btn-refresh-tracking');

            const map = L.map('map').setView([-6.200000, 106.816666], 12);

            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);

            const courierMarkers = {};
            const destinationLayerGroup = L.layerGroup().addTo(map);
            let initialFitDone = false;

            const courierIcon = L.icon({
                iconUrl: 'https://cdn-icons-png.flaticon.com/512/2830/2830305.png',
                iconSize: [40, 40],
                iconAnchor: [20, 40],
                popupAnchor: [0, -40]
            });

            window.focusCourierOnMap = function (lat, lng, courierId) {
                if (lat && lng) {
                    map.setView([lat, lng], 16);
                    if (courierMarkers[courierId]) {
                        courierMarkers[courierId].openPopup();
                    }
                }
            };

            function renderCouriers(couriers) {
                destinationLayerGroup.clearLayers();
                const boundsPoints = [];

                if (!couriers || couriers.length === 0) {
                    courierListContainer.innerHTML = `
                        <div class="p-6 text-center text-xs text-gray-500">
                            Belum ada user dengan role kurir yang terdaftar.
                        </div>
                    `;
                    return;
                }

                let listHtml = '';

                couriers.forEach(function (courier) {
                    const isDelivering = courier.delivering_count > 0;
                    const hasGps = courier.has_location && courier.latitude !== null && courier.longitude !== null;

                    const tasksSummaryHtml = courier.active_tasks.length > 0
                        ? courier.active_tasks.map(t => `
                            <div class="text-[11px] bg-white border border-gray-200 rounded-lg p-2 mt-1.5">
                                <div class="flex items-center justify-between font-bold text-gray-800">
                                    <span>${t.invoice_number}</span>
                                    <span class="px-1.5 py-0.5 rounded text-[10px] ${t.status === 'dikirim' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800'}">${t.status.toUpperCase()}</span>
                                </div>
                                <div class="text-gray-600 truncate">Pelanggan: ${t.customer_name}</div>
                                <div class="text-gray-500 truncate">📍 ${t.delivery_address}</div>
                            </div>
                        `).join('')
                        : '<div class="text-[11px] text-gray-400 italic mt-1">Tidak ada tugas aktif saat ini</div>';

                    listHtml += `
                        <div class="border ${isDelivering ? 'border-blue-300 bg-blue-50/40' : 'border-gray-200 bg-gray-50/60'} rounded-xl p-3.5 transition">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="font-bold text-sm text-gray-900 flex items-center gap-1.5">
                                        <span>🛵 ${courier.name}</span>
                                        ${isDelivering ? '<span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-blue-600 text-white">Mengantar</span>' : ''}
                                    </div>
                                    <div class="text-[11px] text-gray-500 mt-0.5">
                                        Dikirim: <strong>${courier.delivering_count}</strong> &bull; Diproses: <strong>${courier.processing_count}</strong>
                                    </div>
                                    <div class="text-[11px] ${hasGps ? 'text-emerald-700 font-medium' : 'text-gray-400'} mt-0.5">
                                        ${hasGps ? 'GPS: ' + courier.updated_at : 'Belum ada data koordinat GPS'}
                                    </div>
                                </div>
                                ${hasGps ? `
                                    <button
                                        type="button"
                                        onclick="window.focusCourierOnMap(${courier.latitude}, ${courier.longitude}, ${courier.id})"
                                        class="px-2.5 py-1 rounded-lg text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white shadow-sm"
                                    >
                                        Fokus Peta
                                    </button>
                                ` : ''}
                            </div>
                            <div class="mt-2">
                                ${tasksSummaryHtml}
                            </div>
                        </div>
                    `;

                    if (hasGps) {
                        const lat = parseFloat(courier.latitude);
                        const lng = parseFloat(courier.longitude);
                        boundsPoints.push([lat, lng]);

                        const activeInvoices = courier.active_tasks.map(t => `${t.invoice_number} (${t.customer_name})`).join('<br>');
                        const popupContent = `
                            <div class="text-xs space-y-1">
                                <div class="font-bold text-sm">${courier.name}</div>
                                <div>Update GPS: <b>${courier.updated_at}</b></div>
                                <div>Tugas Aktif (${courier.active_tasks.length}):<br>${activeInvoices || 'Tidak ada'}</div>
                            </div>
                        `;

                        if (courierMarkers[courier.id]) {
                            courierMarkers[courier.id].setLatLng([lat, lng]);
                            courierMarkers[courier.id].getPopup().setContent(popupContent);
                        } else {
                            const marker = L.marker([lat, lng], { icon: courierIcon }).addTo(map);
                            marker.bindPopup(popupContent);
                            courierMarkers[courier.id] = marker;
                        }

                        // Tampilkan garis rute & titik tujuan untuk pesanan yang sedang dikirim oleh kurir ini
                        courier.active_tasks.forEach(function (task) {
                            if (task.dest_latitude && task.dest_longitude) {
                                const dLat = parseFloat(task.dest_latitude);
                                const dLng = parseFloat(task.dest_longitude);
                                boundsPoints.push([dLat, dLng]);

                                const destMarker = L.circleMarker([dLat, dLng], {
                                    radius: 7,
                                    fillColor: task.status === 'dikirim' ? '#2563eb' : '#d97706',
                                    color: '#ffffff',
                                    weight: 2,
                                    opacity: 1,
                                    fillOpacity: 0.9
                                }).addTo(destinationLayerGroup);

                                destMarker.bindPopup(`
                                    <div class="text-xs">
                                        <b>Tujuan: ${task.invoice_number}</b><br>
                                        Pelanggan: ${task.customer_name}<br>
                                        Kurir: ${courier.name}<br>
                                        Alamat: ${task.delivery_address}
                                    </div>
                                `);

                                if (task.status === 'dikirim') {
                                    L.polyline([[lat, lng], [dLat, dLng]], {
                                        color: '#2563eb',
                                        weight: 2.5,
                                        dashArray: '5, 7',
                                        opacity: 0.7
                                    }).addTo(destinationLayerGroup);
                                }
                            }
                        });
                    }
                });

                courierListContainer.innerHTML = listHtml;

                if (!initialFitDone && boundsPoints.length > 0) {
                    const bounds = L.latLngBounds(boundsPoints);
                    map.fitBounds(bounds.pad(0.2));
                    initialFitDone = true;
                }
            }

            async function fetchActiveCouriers() {
                try {
                    const response = await fetch(activeCouriersUrl, {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (!response.ok) return;

                    const data = await response.json();
                    renderCouriers(data.couriers || []);
                    lastSyncTimeEl.textContent = new Date().toLocaleTimeString('id-ID');
                } catch (err) {
                    console.error('Gagal mengambil data tracking kurir:', err);
                }
            }

            refreshBtn.addEventListener('click', fetchActiveCouriers);

            // Muat data awal & jalankan AJAX Polling setiap 5 detik
            fetchActiveCouriers();
            setInterval(fetchActiveCouriers, 5000);

            // Tetap dengarkan event real-time dari Laravel Echo jika tersedia
            if (window.Echo) {
                window.Echo.channel('tracking')
                    .listen('.location.updated', (e) => {
                        const data = e.locationData;
                        if (!data) return;
                        const lat = parseFloat(data.latitude);
                        const lng = parseFloat(data.longitude);
                        const userId = data.user_id;

                        if (courierMarkers[userId]) {
                            courierMarkers[userId].setLatLng([lat, lng]);
                        } else {
                            const marker = L.marker([lat, lng], { icon: courierIcon }).addTo(map);
                            marker.bindPopup(`<b>${data.name}</b><br>Diperbarui: ${data.updated_at}`);
                            courierMarkers[userId] = marker;
                        }
                    });
            }
        });
    </script>
</x-app-layout>
