<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('route_id')->constrained()->restrictOnDelete();
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->dateTime('departs_at');
            $table->string('status', 32)->default('draft');
            $table->unsignedInteger('fare_minor');
            $table->char('currency', 3)->default('BOB');
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('cancellation_reason')->nullable();
            $table->unique(['vehicle_id', 'departs_at']);
            $table->unique(['id', 'vehicle_id']);
            $table->index(['route_id', 'status', 'departs_at']);
            $table->timestamps();
        });

        Schema::create('departure_seats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('departure_id');
            $table->foreignId('seat_id');
            $table->foreignId('vehicle_id');
            $table->unique(['departure_id', 'seat_id']);
            $table->unique(['id', 'departure_id']);
            $table->foreign(['departure_id', 'vehicle_id'], 'departure_seats_departure_vehicle_fk')
                ->references(['id', 'vehicle_id'])->on('departures')->restrictOnDelete();
            $table->foreign(['seat_id', 'vehicle_id'], 'departure_seats_seat_vehicle_fk')
                ->references(['id', 'vehicle_id'])->on('seats')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('departure_seats');
        Schema::dropIfExists('departures');
    }
};
