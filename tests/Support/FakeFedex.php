<?php

namespace Tests\Support;

use App\Carriers\Simulation\TestPostalCode;
use Closure;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;

/**
 * FedEx's side of the wire, with the paths, the formats and the error codes of its documentation.
 *
 * Unlike its real test environment, it remembers the shipments: this is what lets
 * FedEx pass the same tests as the other carriers. The tests never call the real one.
 */
class FakeFedex
{
    public const array CREDENTIALS = [
        'api_key' => 'ship-key',
        'secret_key' => 'ship-secret',
        'account_number' => '123456789',
        'tracking_api_key' => 'track-key',
        'tracking_secret_key' => 'track-secret',
    ];

    /** The time zone of the scans, different from ours on purpose. */
    private const string SCANS_TIMEZONE = '+05:00';

    /** @var array<string, array{reference: string, zip: string, scans: list<array{date: string, eventType: string}>}> By tracking number */
    private array $shipments = [];

    /** @var list<Request> Without the ones to sign in */
    public array $requests = [];

    /** @var array<string, Closure(Request): mixed> Answers that replace the normal ones, by path */
    public array $overrides = [];

    public function answer(Request $request): PromiseInterface
    {
        $path = (string) parse_url($request->url(), PHP_URL_PATH);

        if ($path === '/oauth/token') {
            return $this->signIn($request);
        }

        $this->requests[] = $request;

        // The tracking has its own project, and each project can only use its own APIs.
        if (! $request->hasHeader('Authorization', str_starts_with($path, '/track/') ? 'Bearer track-token' : 'Bearer ship-token')) {
            return $this->error(403, 'FORBIDDEN.ERROR', 'We could not authorize your credentials.');
        }

        if (isset($this->overrides[$path])) {
            return $this->overrides[$path]($request);
        }

        $body = $request->data();

        return match ("{$request->method()} {$path}") {
            'POST /rate/v1/rates/quotes' => $this->tooHeavy($body) ?? $this->output(['rateReplyDetails' => [['serviceType' => 'FEDEX_PRIORITY', 'ratedShipmentDetails' => [['rateType' => 'ACCOUNT', ...$this->rate()]]]]]),
            'POST /ship/v1/shipments' => $this->tooHeavy($body) ?? $this->ship($request),
            'PUT /ship/v1/shipments/cancel' => $this->cancel($body['trackingNumber']),
            'POST /track/v1/trackingnumbers' => $this->track(Arr::get($body, 'trackingInfo.0.trackingNumberInfo.trackingNumber')),
            'POST /track/v1/referencenumbers' => $this->track($this->byReference(Arr::get($body, 'referencesInformation.value'))),
            'POST /pickup/v1/pickups' => $this->output(['pickupConfirmationCode' => '3001', 'location' => 'VLCA']),
        };
    }

    /**
     * Take the shipment to its next step.
     */
    public function advance(string $trackingNumber): void
    {
        $shipment = $this->shipments[$trackingNumber];
        $next = ['OC' => 'PU', 'PU' => 'IT', 'IT' => $shipment['zip'] === TestPostalCode::DeliveryFails->value ? 'RS' : 'DL'];

        $this->scan($trackingNumber, $next[Arr::last($shipment['scans'])['eventType']]);
    }

    public function scan(string $trackingNumber, string $type): void
    {
        $this->shipments[$trackingNumber]['scans'][] = ['date' => now(self::SCANS_TIMEZONE)->toIso8601String(), 'eventType' => $type];
    }

    private function signIn(Request $request): PromiseInterface
    {
        return match ([$request['client_id'], $request['client_secret']]) {
            ['ship-key', 'ship-secret'] => Http::response(['access_token' => 'ship-token', 'token_type' => 'bearer', 'expires_in' => 3599]),
            ['track-key', 'track-secret'] => Http::response(['access_token' => 'track-token', 'token_type' => 'bearer', 'expires_in' => 3599]),
            ['down', 'down'] => $this->error(503, 'SERVICE.UNAVAILABLE.ERROR', 'The service is currently unavailable.'),
            default => $this->error(401, 'NOT.AUTHORIZED.ERROR', 'The given client credentials were not valid.'),
        };
    }

    private function ship(Request $request): PromiseInterface
    {
        $body = $request->data();
        $zip = Arr::get($body, 'requestedShipment.recipients.0.address.postalCode');

        if ($zip === TestPostalCode::ServiceDown->value) {
            return $this->error(503, 'SERVICE.UNAVAILABLE.ERROR', 'The service is currently unavailable.');
        }

        $trackingNumber = (string) (794600000000 + count($this->shipments));
        $this->shipments[$trackingNumber] = [
            'reference' => Arr::get($body, 'requestedShipment.requestedPackageLineItems.0.customerReferences.0.value'),
            'zip' => $zip,
            'scans' => [],
        ];
        $this->scan($trackingNumber, 'OC');

        return $zip === TestPostalCode::AnswerLost->value
            ? Http::failedConnection()($request)
            : $this->output(['transactionShipments' => [[
                'masterTrackingNumber' => $trackingNumber,
                'pieceResponses' => [['packageDocuments' => [['contentType' => 'LABEL', 'docType' => 'PDF', 'encodedLabel' => base64_encode('%PDF-1.4 FedEx')]]]],
                'completedShipmentDetail' => ['shipmentRating' => ['shipmentRateDetails' => [$this->rate()]]],
            ]]]);
    }

    private function cancel(string $trackingNumber): PromiseInterface
    {
        $lastScan = Arr::last($this->shipments[$trackingNumber]['scans'] ?? []);

        if (($lastScan['eventType'] ?? null) !== 'OC') {
            return $this->error(400, 'TRACKINGIDS.TRACKINGNUMBER.CLOSED', 'The shipment cannot be cancelled.');
        }

        $this->scan($trackingNumber, 'CA');

        return $this->output(['cancelledShipment' => true]);
    }

    /**
     * An unknown shipment is not an HTTP error. The newest scan comes first.
     */
    private function track(?string $trackingNumber): PromiseInterface
    {
        $shipment = $this->shipments[$trackingNumber] ?? null;

        return $this->output(['completeTrackResults' => [['trackResults' => [$shipment
            ? ['trackingNumberInfo' => ['trackingNumber' => $trackingNumber], 'scanEvents' => array_reverse($shipment['scans'])]
            : ['error' => ['code' => 'TRACKING.TRACKINGNUMBER.NOTFOUND', 'message' => 'Tracking number cannot be found.']],
        ]]]]);
    }

    private function byReference(string $reference): ?string
    {
        $found = Arr::first(array_keys($this->shipments), fn (int|string $number) => $this->shipments[$number]['reference'] === $reference);

        return $found === null ? null : (string) $found;
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function tooHeavy(array $body): ?PromiseInterface
    {
        return Arr::get($body, 'requestedShipment.requestedPackageLineItems.0.weight.value') > 68
            ? $this->error(400, 'MAXIMUMWEIGHT.ALLOWED.EXCEEDED', 'The maximum weight allowed has been exceeded.')
            : null;
    }

    /**
     * @return array{totalNetCharge: float, currency: string}
     */
    private function rate(): array
    {
        return ['totalNetCharge' => 12.35, 'currency' => 'EUR'];
    }

    /**
     * @param  array<string, mixed>  $output
     */
    private function output(array $output): PromiseInterface
    {
        return Http::response(['transactionId' => 'test', 'output' => $output]);
    }

    private function error(int $status, string $code, string $message): PromiseInterface
    {
        return Http::response(['transactionId' => 'test', 'errors' => [['code' => $code, 'message' => $message]]], $status);
    }
}
