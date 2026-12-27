<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use RuntimeException;
use Tests\Support\FakeFedex;

abstract class TestCase extends BaseTestCase
{
    /** The only password that the fake leak checker knows about. */
    public const string LEAKED_PASSWORD = 'a-leaked-password';

    /**
     * The tests delete every table of the database they use. A wrong setting must
     * stop them here, before they reach the development or the production one.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $database = $app->make('db')->connection()->getConfig();

        if ($database['host'] !== '127.0.0.1' || $database['database'] !== 'shipping_test') {
            throw new RuntimeException('The tests only run against the local "shipping_test" database.');
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        Sleep::fake();
        Storage::fake();

        // It has to remember the shipments during the whole test.
        $this->app->singleton(FakeFedex::class);

        // No test may reach a real service.
        Http::preventStrayRequests();
        Http::fake([
            'api.pwnedpasswords.com/*' => Http::response(
                substr(strtoupper(sha1(self::LEAKED_PASSWORD)), 5).':10',
            ),
            'apis-sandbox.fedex.com/*' => fn (Request $request) => app(FakeFedex::class)->answer($request),
        ]);
    }
}
