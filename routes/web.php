<?php

use App\Http\Controllers\CarrierConnectionController;
use App\Http\Controllers\CarrierController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\SuggestionController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('carriers', [CarrierController::class, 'index'])->name('carriers.index');

    Route::controller(CarrierConnectionController::class)->name('connections.')->group(function () {
        Route::get('carriers/{carrier}/connect', 'create')->name('create');
        Route::post('carriers/{carrier}/connect', 'store')->name('store')->middleware('throttle:carriers');
        Route::get('connections/{connection}', 'show')->name('show')->can('view', 'connection')->middleware('password.confirm');
        Route::post('connections/{connection}/activate', 'activate')->name('activate')->can('update', 'connection')->middleware('throttle:carriers');
        Route::post('connections/{connection}/deactivate', 'deactivate')->name('deactivate')->can('update', 'connection');
    });

    Route::controller(SuggestionController::class)->prefix('suggestions')->name('suggestions.')->middleware('throttle:suggestions')->group(function () {
        Route::post('contacts', 'contacts')->name('contacts');
        Route::post('addresses', 'addresses')->name('addresses');
    });

    Route::controller(ShipmentController::class)->prefix('shipments')->name('shipments.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('create', 'create')->name('create');
        Route::get('{shipment}', 'show')->name('show')->can('view', 'shipment');

        // All of these talk to the carrier.
        Route::middleware('throttle:carriers')->group(function () {
            Route::get('{shipment}/label', 'label')->name('label')->can('view', 'shipment');
            Route::post('/', 'store')->name('store');
            Route::post('quote', 'quote')->name('quote');
            Route::post('{shipment}/refresh', 'refresh')->name('refresh')->can('update', 'shipment');
            Route::post('{shipment}/cancel', 'cancel')->name('cancel')->can('update', 'shipment');
            Route::post('{shipment}/pickup', 'requestPickup')->name('pickup')->can('update', 'shipment');
            Route::post('{shipment}/simulate', 'simulate')->name('simulate')->can('update', 'shipment');
        });
    });
});

require __DIR__.'/auth.php';
require __DIR__.'/settings.php';
