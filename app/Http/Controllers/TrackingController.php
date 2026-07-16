<?php

namespace App\Http\Controllers;

use App\Events\TrackingUpdated;
use App\Models\CourierLocation;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    public function index()
    {
        return view('tracking.index');
    }

    public function updateLocation(Request $request)
    {
        $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        $user = auth()->user();

        // Update or Create the courier location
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
            'latitude' => $location->latitude,
            'longitude' => $location->longitude,
            'updated_at' => $location->updated_at->toDateTimeString(),
        ];

        // Broadcast event
        broadcast(new TrackingUpdated($locationData));

        return response()->json(['status' => 'success', 'data' => $locationData]);
    }
}
