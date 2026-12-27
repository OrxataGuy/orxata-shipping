<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

test('the suite runs on its own PostgreSQL database', function () {
    expect(DB::connection()->getDriverName())->toBe('pgsql')
        ->and(DB::connection()->getDatabaseName())->toBe('shipping_test');
});

test('with the address of Neon, only the migrations skip its connection pooler', function (string $url, array $direct) {
    $previous = $_SERVER['DB_URL'] ?? null;
    $_SERVER['DB_URL'] = $url;
    $config = (require config_path('database.php'))['connections']['pgsql'];
    $_SERVER['DB_URL'] = $previous;

    expect($config['url'])->toBe($url)->and($config['direct'])->toBe($direct);
})->with([
    'Neon' => ['postgresql://user:pass@ep-name-123-pooler.eu-central-1.aws.neon.tech/db?sslmode=require', ['host' => 'ep-name-123.eu-central-1.aws.neon.tech']],
    'without a pooler' => ['postgresql://user:pass@127.0.0.1:35432/shipping', []],
    'a password that looks like one' => ['postgresql://user:a-pooler.b@127.0.0.1:35432/shipping', []],
]);

test('users get ordered UUIDs, because the id travels in the verification link', function () {
    $user = User::factory()->create();

    expect(Str::isUuid($user->id, version: 7))->toBeTrue();
});
