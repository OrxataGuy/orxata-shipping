<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::get('/whoami', fn (Request $request) => [
        'ip' => $request->ip(),
        'secure' => $request->isSecure(),
        'host' => $request->getHost(),
        'login' => route('login'),
    ]);

    $this->withServerVariables([
        'REMOTE_ADDR' => '10.0.0.1',
        'HTTP_X_FORWARDED_FOR' => '203.0.113.7',
        'HTTP_X_FORWARDED_PROTO' => 'https',
        'HTTP_X_FORWARDED_HOST' => 'evil.example.com',
    ]);
});

test('behind the proxy the app sees the real IP and HTTPS, but not another host', function () {
    config(['trustedproxy.proxies' => '*']);

    $this->get('http://localhost/whoami')->assertExactJson([
        'ip' => '203.0.113.7',
        'secure' => true,
        'host' => 'localhost',
        'login' => 'https://localhost/login',
    ]);
});

test('without a proxy nobody can fake their IP', function () {
    config(['trustedproxy.proxies' => null]);

    $this->get('/whoami')->assertJson(['ip' => '10.0.0.1', 'secure' => false, 'host' => 'localhost']);
});
