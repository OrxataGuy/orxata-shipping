<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array STATUSES = [
        'unconfirmed', 'created', 'picked_up', 'in_transit', 'delivered', 'cancelled', 'failed',
    ];

    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('carrier_code', 40);
            $table->string('reference', 60)->nullable();
            $table->enum('status', self::STATUSES)->default('unconfirmed');
            $table->string('tracking_number', 60)->nullable();
            $table->jsonb('sender');
            $table->jsonb('recipient');
            $table->unsignedSmallInteger('parcels');
            $table->unsignedInteger('weight_grams');
            $table->unsignedInteger('price_cents')->nullable();
            // Local date and time at the sender's address, as the carrier asks for them.
            $table->date('pickup_date')->nullable();
            $table->time('pickup_from')->nullable();
            $table->time('pickup_until')->nullable();
            $table->string('pickup_reference', 60)->nullable();
            $table->timestamps();

            $table->foreign('carrier_code')->references('code')->on('carriers');
            $table->unique(['carrier_code', 'tracking_number']);
            // Ids are ordered by date, so this index also serves the paginated list.
            $table->index(['user_id', 'id']);
        });

        DB::statement('ALTER TABLE shipments ADD CONSTRAINT shipments_positive_amounts CHECK (parcels > 0 AND weight_grams > 0 AND price_cents >= 0)');
        DB::statement("ALTER TABLE shipments ADD CONSTRAINT shipments_tracking_once_created CHECK (tracking_number IS NOT NULL OR status IN ('unconfirmed', 'failed'))");

        Schema::create('shipment_events', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('shipment_id')->constrained()->cascadeOnDelete();
            $table->enum('status', self::STATUSES);
            $table->timestamp('occurred_at');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['shipment_id', 'id']);
        });

        // The history can only grow. Deleting is allowed because it follows the user's account.
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION forbid_shipment_event_update() RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'Shipment events cannot be edited';
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER shipment_events_append_only
                BEFORE UPDATE ON shipment_events
                FOR EACH ROW EXECUTE FUNCTION forbid_shipment_event_update();
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_events');
        Schema::dropIfExists('shipments');
        DB::unprepared('DROP FUNCTION IF EXISTS forbid_shipment_event_update()');
    }
};
