<?php

namespace App\Http\Controllers;

use App\Actions\Carriers\ConnectCarrier;
use App\Actions\Carriers\ReactivateCarrier;
use App\Carriers\CarrierRegistry;
use App\Carriers\Data\CredentialField;
use App\Carriers\Exceptions\InvalidCredentials;
use App\Http\Requests\Carriers\ConnectCarrierRequest;
use App\Models\Carrier;
use App\Models\CarrierConnection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Lang;
use Inertia\Inertia;
use Inertia\Response;

class CarrierConnectionController extends Controller
{
    public function __construct(private readonly CarrierRegistry $carriers) {}

    /**
     * The form with the credentials that this carrier asks for.
     */
    public function create(Carrier $carrier): Response
    {
        $hint = "carriers.{$carrier->code}.hint";

        return Inertia::render('carriers/Connect', [
            'carrier' => $carrier->only(['code', 'name', 'is_fictional', 'is_tested']),
            'fields' => $this->fields($carrier->code),
            'hint' => Lang::has($hint) ? __($hint) : null,
        ]);
    }

    public function store(ConnectCarrierRequest $request, Carrier $carrier, ConnectCarrier $connect): RedirectResponse
    {
        $connect->handle($request->user(), $carrier, $request->validated('credentials'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':carrier is now active.', ['carrier' => $carrier->name])]);

        return to_route('carriers.index');
    }

    /**
     * The saved credentials, for their owner. The route asks for the password first.
     */
    public function show(CarrierConnection $connection): Response
    {
        return Inertia::render('carriers/Credentials', [
            'carrier' => $connection->carrier->only(['code', 'name']),
            'credentials' => array_map(
                fn (array $field) => [...$field, 'value' => $connection->credentials[$field['name']] ?? ''],
                $this->fields($connection->carrier_code),
            ),
        ]);
    }

    public function activate(CarrierConnection $connection, ReactivateCarrier $reactivate): RedirectResponse
    {
        try {
            $reactivate->handle($connection);
        } catch (InvalidCredentials $exception) {
            return to_route('connections.create', $connection->carrier_code)
                ->withErrors(['carrier' => $exception->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':carrier is now active.', ['carrier' => $connection->carrier->name])]);

        return back();
    }

    /**
     * The credentials stay saved, so it can be activated again without typing them.
     */
    public function deactivate(CarrierConnection $connection): RedirectResponse
    {
        $connection->update(['is_active' => false]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':carrier is no longer active.', ['carrier' => $connection->carrier->name])]);

        return back();
    }

    /**
     * @return list<array{name: string, label: string, secret: bool}>
     */
    private function fields(string $carrierCode): array
    {
        return array_map(fn (CredentialField $field) => [
            'name' => $field->name,
            'label' => __("carriers.{$carrierCode}.fields.{$field->name}"),
            'secret' => $field->secret,
        ], $this->carriers->credentialFields($carrierCode));
    }
}
