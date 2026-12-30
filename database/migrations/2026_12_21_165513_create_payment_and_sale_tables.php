<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained()->restrictOnDelete();
            $table->string('reference', 36)->unique();
            $table->string('provider', 32);
            $table->string('status', 32)->default('pending');
            $table->unsignedInteger('amount_minor');
            $table->char('currency', 3)->default('BOB');
            $table->dateTime('expires_at');
            $table->unique(['id', 'reservation_id']);
            $table->timestamps();
        });

        Schema::create('payment_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_order_id')->constrained()->restrictOnDelete();
            $table->string('provider', 32);
            $table->string('provider_event_id');
            $table->string('reported_status', 32);
            $table->string('processing_status', 32)->default('pending');
            $table->dateTime('processed_at')->nullable();
            $table->unique(['provider', 'provider_event_id']);
            $table->timestamps();
        });

        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('payment_order_id')->nullable()->unique();
            $table->foreignId('sold_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('reference', 36)->unique();
            $table->string('receipt_reference', 36)->unique();
            $table->string('payment_method', 32);
            $table->string('status', 32)->default('completed');
            $table->unsignedInteger('total_minor');
            $table->char('currency', 3)->default('BOB');
            $table->foreign(['payment_order_id', 'reservation_id'], 'sales_payment_reservation_fk')
                ->references(['id', 'reservation_id'])->on('payment_orders')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales');
        Schema::dropIfExists('payment_events');
        Schema::dropIfExists('payment_orders');
    }
};
