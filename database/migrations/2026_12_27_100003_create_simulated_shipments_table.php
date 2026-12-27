<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * What the fictional carriers "remember" on their side. No addresses: they are not needed.
     */
    public function up(): void
    {
        Schema::create('simulated_shipments', function (Blueprint $table) {
            $table->id();
            $table->string('carrier_code', 40);
            $table->string('reference', 60);
            $table->string('tracking_number', 60);
            $table->unsignedInteger('price_cents');
            $table->string('postal_code', 12);
            // Each carrier's own codes, oldest first: [{"state": "...", "at": "..."}]
            $table->jsonb('history');
            $table->timestamps();

            $table->unique(['carrier_code', 'reference']);
            $table->unique(['carrier_code', 'tracking_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('simulated_shipments');
    }
};
