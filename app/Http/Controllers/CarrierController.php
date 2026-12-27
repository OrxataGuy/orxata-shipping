<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CarrierController extends Controller
{
    public function index(Request $request): Response
    {
        $connections = $request->user()->carrierConnections()->get()->keyBy('carrier_code');

        return Inertia::render('carriers/Index', [
            'carriers' => Carrier::query()->offered()->orderBy('name')->get()->map(function (Carrier $carrier) use ($connections) {
                $connection = $connections->get($carrier->code);

                return [
                    'code' => $carrier->code,
                    'name' => $carrier->name,
                    'description' => __("carriers.{$carrier->code}.description"),
                    'is_fictional' => $carrier->is_fictional,
                    'is_tested' => $carrier->is_tested,
                    'connection' => $connection ? [
                        'id' => $connection->id,
                        'is_active' => $connection->is_active,
                        'verified_at' => $connection->verified_at->toIso8601String(),
                    ] : null,
                ];
            }),
        ]);
    }
}
