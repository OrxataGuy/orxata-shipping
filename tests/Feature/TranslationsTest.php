<?php

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;
use Symfony\Component\Finder\Finder;

test('every framework message has a Spanish version', function (string $file) {
    $english = require base_path("vendor/laravel/framework/src/Illuminate/Translation/lang/en/{$file}.php");
    $spanish = require lang_path("es/{$file}.php");

    $missing = array_diff(
        array_keys(Arr::dot(Arr::except($english, ['custom', 'attributes']))),
        array_keys(Arr::dot($spanish)),
    );

    expect($missing)->toBeEmpty();
})->with(['auth', 'pagination', 'passwords', 'validation']);

test('every text used in the server code has a Spanish version', function () {
    $texts = [];

    foreach (Finder::create()->files()->name('*.php')->in([app_path(), base_path('bootstrap')])->exclude('cache') as $file) {
        preg_match_all("/__\('([^']+)'\)/", $file->getContents(), $found);
        array_push($texts, ...$found[1]);
    }

    expect($texts)->not->toBeEmpty()
        ->and(array_filter($texts, fn (string $text) => ! Lang::hasForLocale($text, 'es')))->toBeEmpty();
});
