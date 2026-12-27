<?php

namespace App\Carriers\Fedex;

use App\Carriers\Exceptions\CarrierRejected;
use App\Carriers\Exceptions\CarrierUnavailable;
use App\Carriers\Exceptions\InvalidCredentials;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * The HTTP part: signs in with the keys of one FedEx project and translates its errors.
 */
class FedexClient
{
    /** FedEx's test environment. What is created here does not exist and costs nothing. */
    private const string URL = 'https://apis-sandbox.fedex.com';

    private ?string $token = null;

    public function __construct(
        #[\SensitiveParameter] private readonly string $key,
        #[\SensitiveParameter] private readonly string $secret,
    ) {}

    /**
     * @throws InvalidCredentials|CarrierUnavailable
     */
    public function signIn(): string
    {
        return $this->token ??= $this->requestToken();
    }

    /**
     * It is never retried: the first attempt may have done what was asked.
     *
     * @param  'POST'|'PUT'  $method
     * @param  array<string, mixed>  $body
     * @return array<string, mixed> The "output" of the answer
     *
     * @throws InvalidCredentials|CarrierRejected|CarrierUnavailable
     */
    public function send(string $method, string $path, array $body): array
    {
        $request = $this->request()->withToken($this->signIn())->withHeader('x-locale', 'es_ES');

        $response = $this->answer(fn () => $request->send($method, $path, ['json' => $body]));

        if ($response->failed()) {
            throw match (true) {
                $response->status() === 401 => new InvalidCredentials,
                $response->status() === 403 => new CarrierRejected(__('carriers.fedex-test.errors.forbidden')),
                $response->status() === 429, $response->serverError() => new CarrierUnavailable,
                default => $this->rejection($response),
            };
        }

        $output = $response->json('output');

        return is_array($output) ? $output : throw new CarrierUnavailable;
    }

    private function requestToken(): string
    {
        $response = $this->answer(fn () => $this->request()->asForm()->post('/oauth/token', [
            'grant_type' => 'client_credentials',
            'client_id' => $this->key,
            'client_secret' => $this->secret,
        ]));

        if ($response->clientError() && $response->status() !== 429) {
            throw new InvalidCredentials;
        }

        $token = $response->successful() ? $response->json('access_token') : null;

        return is_string($token) && $token !== '' ? $token : throw new CarrierUnavailable;
    }

    private function request(): PendingRequest
    {
        return Http::baseUrl(self::URL)->acceptJson()->connectTimeout(5)->timeout(25);
    }

    /**
     * @param  callable(): Response  $call
     */
    private function answer(callable $call): Response
    {
        try {
            return $call();
        } catch (ConnectionException) {
            // Not chained: it could carry the request, which has the keys or an address, to the logs.
            throw new CarrierUnavailable;
        }
    }

    /**
     * FedEx explains what is wrong with the shipment, so its own words are the most useful ones.
     */
    private function rejection(Response $response): CarrierRejected
    {
        $message = $response->json('errors.0.message');

        return new CarrierRejected(is_string($message) && $message !== ''
            ? __('carriers.fedex-test.errors.rejected', ['message' => Str::limit($message, 300)])
            : __('carriers.fedex-test.errors.rejected_without_reason'));
    }
}
