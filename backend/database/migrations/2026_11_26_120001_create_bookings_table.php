<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('slot_id')->constrained()->cascadeOnDelete();
            $table->string('customer_name');
            $table->string('customer_email');
            $table->dateTime('canceled_at')->nullable();
            $table->timestamps();
        });

        // На один слот — только одна активная бронь (частичный уникальный индекс)
        DB::statement('CREATE UNIQUE INDEX bookings_active_slot_unique ON bookings (slot_id) WHERE canceled_at IS NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS bookings_active_slot_unique');

        Schema::dropIfExists('bookings');
    }
};
