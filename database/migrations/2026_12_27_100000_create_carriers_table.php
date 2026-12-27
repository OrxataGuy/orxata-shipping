<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carriers', function (Blueprint $table) {
            $table->string('code', 40)->primary();
            $table->string('name');
            $table->boolean('is_available')->default(true);
            $table->boolean('is_fictional')->default(false);
            // False until somebody has used it with real credentials.
            $table->boolean('is_tested')->default(false);
        });

        // The catalogue is part of the app, so production needs it too: not a seeder.
        DB::table('carriers')->insert([
            ['code' => 'garbi', 'name' => 'Garbí Express', 'is_fictional' => true, 'is_tested' => true],
            ['code' => 'llevant', 'name' => 'Llevant Cargo', 'is_fictional' => true, 'is_tested' => true],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('carriers');
    }
};
