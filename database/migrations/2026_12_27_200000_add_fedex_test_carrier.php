<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Its own code, so that these shipments never mix with the ones of the real FedEx.
        DB::table('carriers')->insert(['code' => 'fedex-test', 'name' => 'FedEx (pruebas)']);

        // The test environment repeats the same tracking numbers. For the rest they are still unique.
        Schema::table('shipments', fn (Blueprint $table) => $table->dropUnique(['carrier_code', 'tracking_number']));
        DB::statement("CREATE UNIQUE INDEX shipments_carrier_tracking_unique ON shipments (carrier_code, tracking_number) WHERE carrier_code <> 'fedex-test'");
    }

    public function down(): void
    {
        DB::table('shipments')->where('carrier_code', 'fedex-test')->delete();
        DB::table('carrier_connections')->where('carrier_code', 'fedex-test')->delete();
        DB::table('carriers')->where('code', 'fedex-test')->delete();

        DB::statement('DROP INDEX shipments_carrier_tracking_unique');
        Schema::table('shipments', fn (Blueprint $table) => $table->unique(['carrier_code', 'tracking_number']));
    }
};
