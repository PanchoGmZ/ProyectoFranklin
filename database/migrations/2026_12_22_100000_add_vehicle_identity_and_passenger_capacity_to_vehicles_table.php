<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('brand', 60)->nullable();
            $table->string('model', 60)->nullable();
            $table->unsignedTinyInteger('passenger_capacity')->default(7);
            $table->string('seat_prefix', 6)->nullable()->unique();
        });

        DB::table('vehicles')->orderBy('id')->each(function (object $vehicle): void {
            $capacity = DB::table('seats')->where('vehicle_id', $vehicle->id)->where('is_sellable', true)->count();
            $prefix = 'V'.Str::upper(base_convert((string) $vehicle->id, 10, 36));

            DB::table('vehicles')->where('id', $vehicle->id)->update([
                'brand' => 'Rapidita',
                'model' => 'Unidad '.$vehicle->id,
                'passenger_capacity' => $capacity > 0 ? min($capacity, 80) : 7,
                'seat_prefix' => $prefix,
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropUnique(['seat_prefix']);
            $table->dropColumn(['brand', 'model', 'passenger_capacity', 'seat_prefix']);
        });
    }
};
