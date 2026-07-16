<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Live Tracking Kurir') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg backdrop-blur-md bg-opacity-80 border border-gray-200">
                <div class="p-6 text-gray-900">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Peta Posisi Kurir Terkini</h3>
                    
                    <!-- Peta Leaflet -->
                    <div id="map" class="w-full h-[600px] rounded-xl shadow-inner border border-gray-300 z-10"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <script type="module">
        document.addEventListener('DOMContentLoaded', function() {
            // Inisialisasi Peta
            // Set default view ke Jakarta (bisa diubah sesuai kebutuhan)
            const map = L.map('map').setView([-6.200000, 106.816666], 11);

            // Gunakan tile layer modern (misal CartoDB Positron) agar terlihat lebih premium
            L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors &copy; <a href="https://carto.com/attributions">CARTO</a>',
                subdomains: 'abcd',
                maxZoom: 20
            }).addTo(map);

            // Simpan marker kurir
            const markers = {};

            // Custom Icon untuk Kurir
            const courierIcon = L.icon({
                iconUrl: 'https://cdn-icons-png.flaticon.com/512/2830/2830305.png', // Ikon motor kurir
                iconSize: [38, 38],
                iconAnchor: [19, 38],
                popupAnchor: [0, -38]
            });

            // Mendengarkan Event dari Laravel Echo
            window.Echo.channel('tracking')
                .listen('.location.updated', (e) => {
                    const data = e.locationData;
                    const lat = parseFloat(data.latitude);
                    const lng = parseFloat(data.longitude);
                    const userId = data.user_id;

                    if (markers[userId]) {
                        // Update posisi marker yang sudah ada
                        markers[userId].setLatLng([lat, lng]);
                        markers[userId].getPopup().setContent(`<b>${data.name}</b><br>Diperbarui: ${data.updated_at}`);
                    } else {
                        // Buat marker baru
                        const marker = L.marker([lat, lng], {icon: courierIcon}).addTo(map);
                        marker.bindPopup(`<b>${data.name}</b><br>Diperbarui: ${data.updated_at}`);
                        markers[userId] = marker;
                    }
                });
        });
    </script>
</x-app-layout>
