<?php

namespace App\Actions\Transport;

use App\Models\Departure;
use App\Models\TransportRoute;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ManageCatalog
{
    public function saveVehicle(
        ?int $vehicleId,
        string $code,
        string $brand,
        string $model,
        int $capacity,
        ?string $driverName = null,
        ?string $driverDocumentNumber = null,
        ?string $driverPhone = null,
    ): Vehicle
    {
        return DB::transaction(function () use (
            $vehicleId,
            $code,
            $brand,
            $model,
            $capacity,
            $driverName,
            $driverDocumentNumber,
            $driverPhone,
        ): Vehicle {
            $vehicle = $vehicleId ? Vehicle::query()->lockForUpdate()->findOrFail($vehicleId) : null;
            $hasDepartures = $vehicle && Departure::query()->where('vehicle_id', $vehicle->id)->exists();
            if ($hasDepartures && $capacity !== (int) $vehicle->passenger_capacity) {
                throw ValidationException::withMessages([
                    'passengerCapacity' => 'Este vehículo ya tiene salidas. Su capacidad se conserva para proteger el historial de asientos.',
                ]);
            }

            $prefix = $vehicle?->seat_prefix ?? $this->uniqueSeatPrefix($brand, $model);
            $vehicle ??= new Vehicle;
            $vehicle->fill([
                'code' => trim($code), 'brand' => trim($brand), 'model' => trim($model),
                'passenger_capacity' => $capacity, 'seat_prefix' => $prefix,
                'driver_name' => filled($driverName) ? trim($driverName) : null,
                'driver_document_number' => filled($driverDocumentNumber) ? trim($driverDocumentNumber) : null,
                'driver_phone' => filled($driverPhone) ? trim($driverPhone) : null,
            ])->save();

            if (! $hasDepartures) {
                $vehicle->seats()->delete();
                foreach (range(1, $capacity) as $seatNumber) {
                    $vehicle->seats()->create([
                        'code' => $prefix.'-'.str_pad((string) $seatNumber, 2, '0', STR_PAD_LEFT),
                        'is_sellable' => true,
                    ]);
                }
            }

            return $vehicle;
        }, 3);
    }

    public function schedule(int $routeId, int $vehicleId, string $localDate, int $fareMinor): Departure
    {
        $departsAt = Carbon::parse($localDate, 'America/La_Paz')->utc();

        return DB::transaction(function () use ($routeId, $vehicleId, $departsAt, $fareMinor): Departure {
            $route = TransportRoute::query()->with(['origin', 'destination'])->lockForUpdate()->findOrFail($routeId);
            $vehicle = Vehicle::query()->lockForUpdate()->findOrFail($vehicleId);
            $seats = $vehicle->seats()->where('is_sellable', true)->orderBy('id')->get();

            if (! $route->is_active || ! $route->origin->is_active || ! $route->destination->is_active
                || ! $vehicle->is_active || $seats->count() !== $vehicle->passenger_capacity
                || ! $departsAt->isFuture() || $fareMinor < 1) {
                throw ValidationException::withMessages(['booking' => 'Usa una ruta y un vehículo activos con todos sus asientos configurados, una fecha futura y una tarifa válida.']);
            }

            if (Departure::query()->where('vehicle_id', $vehicleId)->where('departs_at', $departsAt)->exists()) {
                throw ValidationException::withMessages(['booking' => 'El vehículo ya tiene una salida a esa hora.']);
            }

            $departure = Departure::create([
                'route_id' => $routeId, 'vehicle_id' => $vehicleId, 'departs_at' => $departsAt,
                'fare_minor' => $fareMinor, 'status' => 'scheduled',
            ]);
            DB::table('departure_seats')->insert($seats->map(fn ($seat): array => [
                'departure_id' => $departure->id, 'vehicle_id' => $vehicleId, 'seat_id' => $seat->id,
                'created_at' => now(), 'updated_at' => now(),
            ])->all());

            return $departure;
        }, 3);
    }

    private function uniqueSeatPrefix(string $brand, string $model): string
    {
        $brandPart = Str::upper(Str::substr(preg_replace('/[^A-Za-z0-9]/', '', Str::ascii($brand)) ?: 'VH', 0, 2));
        $modelPart = Str::upper(Str::substr(preg_replace('/[^A-Za-z0-9]/', '', Str::ascii($model)) ?: 'UN', 0, 2));
        $base = str_pad($brandPart, 2, 'X').str_pad($modelPart, 2, 'X');

        for ($number = 1; $number <= 1295; $number++) {
            $prefix = $base.str_pad(Str::upper(base_convert((string) $number, 10, 36)), 2, '0', STR_PAD_LEFT);
            if (! Vehicle::query()->where('seat_prefix', $prefix)->exists()) {
                return $prefix;
            }
        }

        throw ValidationException::withMessages(['brand' => 'No se pudo generar otro prefijo corto para esta marca y modelo.']);
    }
}
