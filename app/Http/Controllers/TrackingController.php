<?php

namespace App\Http\Controllers;

use App\Events\TrackingUpdated;
use App\Models\CourierLocation;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrackingController extends Controller
{
    /**
     * Halaman Advance View Live Tracking untuk Pemilik & Superadmin.
     */
    public function index(): View
    {
        return view('tracking.index');
    }

    /**
     * Endpoint JSON untuk menerima update koordinat GPS kurir tiap 5 detik
     * dan menyimpannya ke tabel courier_locations.
     */
    public function updateLocation(Request $request): JsonResponse
    {
        $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ], [
            'latitude.required' => 'Koordinat latitude wajib dikirim.',
            'longitude.required' => 'Koordinat longitude wajib dikirim.',
        ]);

        $user = auth()->user();

        $location = CourierLocation::updateOrCreate(
            ['user_id' => $user->id],
            [
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
            ]
        );

        $locationData = [
            'user_id' => $user->id,
            'name' => $user->name,
            'latitude' => (float) $location->latitude,
            'longitude' => (float) $location->longitude,
            'updated_at' => $location->updated_at->format('d M Y, H:i:s'),
        ];

        try {
            broadcast(new TrackingUpdated($locationData));
        } catch (\Throwable $e) {
            // Tetap lanjutkan response JSON meskipun WebSocket server tidak aktif (fallback ke AJAX Polling)
        }

        return response()->json([
            'status' => 'success',
            'data' => $locationData,
        ]);
    }

    /**
     * Endpoint JSON Advance View untuk Pemilik & Superadmin:
     * Mengambil seluruh kurir beserta posisi GPS terkini dari courier_locations
     * dan daftar tugas aktif (status 'dikirim' / 'diproses').
     */
    public function activeCouriers(): JsonResponse
    {
        $couriers = User::where('role', 'kurir')
            ->with([
                'courierLocation',
                'courierTransactions' => function ($query) {
                    $query->with(['customer', 'transactionDetails.product'])
                        ->whereIn('status', ['dikirim', 'diproses'])
                        ->orderByRaw("FIELD(status, 'dikirim', 'diproses')")
                        ->latest();
                },
            ])
            ->get()
            ->map(function (User $courier) {
                $deliveringTasks = $courier->courierTransactions->where('status', 'dikirim')->values();
                $processingTasks = $courier->courierTransactions->where('status', 'diproses')->values();

                return [
                    'id' => $courier->id,
                    'name' => $courier->name,
                    'phone' => $courier->phone,
                    'has_location' => $courier->courierLocation !== null,
                    'latitude' => $courier->courierLocation ? (float) $courier->courierLocation->latitude : null,
                    'longitude' => $courier->courierLocation ? (float) $courier->courierLocation->longitude : null,
                    'updated_at' => $courier->courierLocation
                        ? $courier->courierLocation->updated_at->format('d M Y, H:i:s')
                        : null,
                    'delivering_count' => $deliveringTasks->count(),
                    'processing_count' => $processingTasks->count(),
                    'active_tasks' => $courier->courierTransactions->map(function ($tx) {
                        return [
                            'id' => $tx->id,
                            'invoice_number' => $tx->invoice_number,
                            'status' => $tx->status,
                            'customer_name' => $tx->customer->name ?? '-',
                            'delivery_address' => $tx->delivery_address ?: ($tx->customer->address ?? '-'),
                            'dest_latitude' => $tx->dest_latitude ? (float) $tx->dest_latitude : null,
                            'dest_longitude' => $tx->dest_longitude ? (float) $tx->dest_longitude : null,
                            'total_price' => (float) $tx->total_price,
                            'payment_method' => $tx->payment_method,
                            'items' => $tx->transactionDetails->map(fn ($d) => [
                                'product_name' => $d->product->name ?? 'Produk',
                                'qty_kirim_isi' => $d->qty_kirim_isi,
                            ])->values(),
                        ];
                    })->values(),
                ];
            });

        return response()->json([
            'status' => 'success',
            'couriers' => $couriers,
        ]);
    }
}
