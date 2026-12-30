<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 36)->unique();
            $table->foreignId('departure_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('channel', 24);
            $table->string('status', 32)->default('pending');
            $table->unsignedSmallInteger('seat_count');
            $table->unsignedInteger('total_minor');
            $table->char('currency', 3)->default('BOB');
            $table->unique(['id', 'departure_id']);
            $table->index(['departure_id', 'status']);
            $table->timestamps();
        });

        Schema::create('reservation_holds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained()->restrictOnDelete();
            $table->string('status', 32)->default('active');
            $table->dateTime('expires_at');
            $table->index(['status', 'expires_at']);
            $table->timestamps();
        });

        Schema::create('reservation_seats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id');
            $table->foreignId('departure_seat_id')->unique();
            $table->foreignId('departure_id');
            $table->foreign(['reservation_id', 'departure_id'], 'reservation_seats_reservation_departure_fk')
                ->references(['id', 'departure_id'])->on('reservations')->restrictOnDelete();
            $table->foreign(['departure_seat_id', 'departure_id'], 'reservation_seats_inventory_departure_fk')
                ->references(['id', 'departure_id'])->on('departure_seats')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('reservation_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('from_departure_id')->constrained('departures')->restrictOnDelete();
            $table->foreignId('to_departure_id')->nullable()->constrained('departures')->restrictOnDelete();
            $table->string('action', 32);
            $table->text('reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation_changes');
        Schema::dropIfExists('reservation_seats');
        Schema::dropIfExists('reservation_holds');
        Schema::dropIfExists('reservations');
    }
};
