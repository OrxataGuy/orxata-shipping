<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

abstract class TestCase extends BaseTestCase
{
    /** The only password that the fake leak checker knows about. */
    public const string LEAKED_PASSWORD = 'a-leaked-password';

    protected function setUp(): void
    {
        parent::setUp();

        Sleep::fake();

        // No test may reach a real service.
        Http::preventStrayRequests();
        Http::fake([
            'api.pwnedpasswords.com/*' => Http::response(
                substr(strtoupper(sha1(self::LEAKED_PASSWORD)), 5).':10',
            ),
        ]);
    }
}
