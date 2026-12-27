<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

test('the suite runs on its own PostgreSQL database', function () {
    expect(DB::connection()->getDriverName())->toBe('pgsql')
        ->and(DB::connection()->getDatabaseName())->toBe('shipping_test');
});

test('users get ordered UUIDs, because the id travels in the verification link', function () {
    $user = User::factory()->create();

    expect(Str::isUuid($user->id, version: 7))->toBeTrue();
});
