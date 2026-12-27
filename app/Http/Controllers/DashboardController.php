<?php

namespace App\Http\Controllers;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /** The ones that need attention or are still on their way. */
    private const array SHOWN = [
        ShipmentStatus::Unconfirmed,
        ShipmentStatus::Created,
        ShipmentStatus::PickedUp,
        ShipmentStatus::InTransit,
        ShipmentStatus::Delivered,
        ShipmentStatus::Failed,
    ];

    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $counts = $user->shipments()->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return Inertia::render('Dashboard', [
            'activeCarriers' => $user->carrierConnections()->usable()->count(),
            'counts' => array_map(fn (ShipmentStatus $status) => [
                'status' => $status->value,
                'total' => (int) $counts->get($status->value, 0),
            ], self::SHOWN),
            'latest' => $user->shipments()->with('carrier')->latest('id')->limit(5)->get()
                ->map(fn (Shipment $shipment) => $shipment->summary()),
        ]);
    }
}
