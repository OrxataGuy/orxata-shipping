<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carrier_connections', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('carrier_code', 40);
            // Encrypted. Kept when the carrier is deactivated.
            $table->text('credentials');
            $table->boolean('is_active');
            $table->timestamp('verified_at');
            $table->timestamps();

            $table->foreign('carrier_code')->references('code')->on('carriers');
            $table->unique(['user_id', 'carrier_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carrier_connections');
    }
};
