<?php

namespace Database\Seeders;

use App\Models\Locality;
use App\Models\TransportRoute;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PilotCatalogSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $tarija = Locality::firstOrCreate(['slug' => 'tarija'], ['name' => 'Tarija']);
            $cotagaita = Locality::firstOrCreate(['slug' => 'cotagaita'], ['name' => 'Cotagaita']);

            foreach ([[$tarija, $cotagaita], [$cotagaita, $tarija]] as [$origin, $destination]) {
                TransportRoute::firstOrCreate([
                    'origin_locality_id' => $origin->id,
                    'destination_locality_id' => $destination->id,
                ], ['is_active' => true]);
            }
        });
    }
}
