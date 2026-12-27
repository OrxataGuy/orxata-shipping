<?php

namespace App\Http\Controllers;

use App\Actions\Shipments\CancelShipment;
use App\Actions\Shipments\CreateShipment;
use App\Actions\Shipments\GetLabel;
use App\Actions\Shipments\QuoteShipment;
use App\Actions\Shipments\RefreshShipment;
use App\Actions\Shipments\RequestPickup;
use App\Actions\Shipments\SimulateProgress;
use App\Carriers\CarrierRegistry;
use App\Carriers\Data\Address;
use App\Enums\ShipmentStatus;
use App\Http\Requests\Shipments\QuoteShipmentRequest;
use App\Http\Requests\Shipments\RequestPickupRequest;
use App\Http\Requests\Shipments\StoreShipmentRequest;
use App\Models\CarrierConnection;
use App\Models\Shipment;
use App\Models\ShipmentEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShipmentController extends Controller
{
    public function index(Request $request): Response
    {
        $shipments = $request->user()->shipments()->with('carrier')->latest('id')->cursorPaginate(20);

        return Inertia::render('shipments/Index', [
            'shipments' => $shipments->through(fn (Shipment $shipment) => $shipment->summary())->items(),
            'previousPage' => $shipments->previousPageUrl(),
            'nextPage' => $shipments->nextPageUrl(),
        ]);
    }

    public function create(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('shipments/Create', [
            'carriers' => $user->carrierConnections()->usable()->with('carrier')->get()
                ->map(fn (CarrierConnection $connection) => [
                    'code' => $connection->carrier_code,
                    'name' => $connection->carrier->name,
                    'description' => __("carriers.{$connection->carrier_code}.description"),
                ])->sortBy('name')->values(),
            'countries' => Address::COUNTRIES,
            // Most people always send from the same place.
            'lastSender' => $user->shipments()->latest('id')->first(['sender'])?->sender,
        ]);
    }

    public function quote(QuoteShipmentRequest $request, QuoteShipment $quote): JsonResponse
    {
        return new JsonResponse([
            'price_cents' => $quote->handle($request->user(), $request->string('carrier')->value(), $request->details()),
        ]);
    }

    public function store(StoreShipmentRequest $request, CreateShipment $createShipment): RedirectResponse
    {
        $shipment = $createShipment->handle(
            $request->user(),
            $request->string('carrier')->value(),
            $request->details(),
            $request->validated('reference'),
        );

        if ($shipment->status === ShipmentStatus::Created) {
            Inertia::flash('toast', ['type' => 'success', 'message' => __('Shipment created.')]);
        }

        return to_route('shipments.show', $shipment);
    }

    public function show(Shipment $shipment, CarrierRegistry $carriers): Response
    {
        $isActive = $shipment->user->carrierConnections()->usable()->where('carrier_code', $shipment->carrier_code)->exists();

        return Inertia::render('shipments/Show', [
            'shipment' => [
                ...$shipment->summary(),
                ...$shipment->only(['sender', 'recipient', 'parcels', 'weight_grams']),
                'pickup' => $shipment->pickup_reference ? [
                    'date' => $shipment->pickup_date,
                    'from' => substr((string) $shipment->pickup_from, 0, 5),
                    'until' => substr((string) $shipment->pickup_until, 0, 5),
                    'reference' => $shipment->pickup_reference,
                ] : null,
                'events' => $shipment->events->map(fn (ShipmentEvent $event) => [
                    'status' => $event->status->value,
                    'occurred_at' => $event->occurred_at->toIso8601String(),
                ]),
            ],
            'carrierIsActive' => $isActive,
            'can' => [
                'label' => $shipment->hasLabel(),
                'refresh' => $isActive && ! $shipment->status->isFinal(),
                'cancel' => $isActive && $carriers->canCancel($shipment->carrier_code, $shipment->status),
                'requestPickup' => $isActive && $shipment->canRequestPickup(),
                'simulate' => $isActive && $shipment->tracking_number !== null && ! $shipment->status->isFinal()
                    && $carriers->simulatesProgress($shipment->carrier_code),
            ],
        ]);
    }

    public function label(Shipment $shipment, GetLabel $getLabel): StreamedResponse
    {
        $pdf = $getLabel->handle($shipment);

        return response()->streamDownload(
            fn () => print ($pdf),
            __('carriers.label.filename', ['number' => $shipment->tracking_number]),
            ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store'],
        );
    }

    public function refresh(Shipment $shipment, RefreshShipment $refresh): RedirectResponse
    {
        $refresh->handle($shipment);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The shipment is up to date.')]);

        return back();
    }

    public function cancel(Shipment $shipment, CancelShipment $cancel): RedirectResponse
    {
        $cancel->handle($shipment);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Shipment cancelled.')]);

        return back();
    }

    public function requestPickup(RequestPickupRequest $request, Shipment $shipment, RequestPickup $requestPickup): RedirectResponse
    {
        $requestPickup->handle($shipment, $request->window());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Pickup requested.')]);

        return back();
    }

    public function simulate(Shipment $shipment, SimulateProgress $simulate): RedirectResponse
    {
        $simulate->handle($shipment);

        return back();
    }
}
