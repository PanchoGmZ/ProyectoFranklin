<?php

namespace App\Actions\Transport;

use App\Models\Departure;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use stdClass;

class ManageBookings
{
    public function __construct(private readonly PaymentProvider $provider) {}

    /** @return array<int, string> */
    public function availableSeats(int $departureId): array
    {
        return DB::table('departure_seats as inventory')
            ->join('seats', 'seats.id', '=', 'inventory.seat_id')
            ->leftJoin('reservation_seats as assigned', 'assigned.departure_seat_id', '=', 'inventory.id')
            ->leftJoin('reservations as reservation', 'reservation.id', '=', 'assigned.reservation_id')
            ->leftJoin('reservation_holds as hold', 'hold.reservation_id', '=', 'reservation.id')
            ->where('inventory.departure_id', $departureId)
            ->where(function ($query): void {
                $query->whereNull('assigned.id')
                    ->orWhere(fn ($expired) => $expired->where('reservation.status', 'held')
                        ->where('hold.status', 'active')->where('hold.expires_at', '<=', now()));
            })
            ->orderBy('seats.code')->pluck('seats.code', 'inventory.id')->all();
    }

    public function expireDueHolds(): int
    {
        $due = DB::table('reservation_holds as hold')
            ->join('reservations as reservation', 'reservation.id', '=', 'hold.reservation_id')
            ->where('hold.status', 'active')->where('hold.expires_at', '<=', now())
            ->select('hold.id', 'hold.reservation_id', 'reservation.departure_id')
            ->orderBy('hold.id')->limit(500)->get();
        $expired = 0;

        foreach ($due as $item) {
            $expired += DB::transaction(function () use ($item): int {
                Departure::query()->lockForUpdate()->findOrFail($item->departure_id);
                $valid = DB::table('reservations')->where('id', $item->reservation_id)
                    ->where('departure_id', $item->departure_id)->where('status', 'held')->exists();
                $stillDue = DB::table('reservation_holds')->where('id', $item->id)
                    ->where('status', 'active')->where('expires_at', '<=', now())->exists();

                if (! $valid || ! $stillDue) {
                    return 0;
                }

                $this->releaseHold($item->reservation_id, 'expired');

                return 1;
            }, 3);
        }

        return $expired;
    }

    /** @param list<int> $seatIds */
    public function book(User $actor, int $departureId, array $seatIds, string $reference, bool $cash = false, bool $officeHold = false): int
    {
        $office = $cash || $officeHold;
        if ($office) {
            Gate::forUser($actor)->authorize('manage-transport');
        } else {
            abort_unless(app()->environment(['local', 'testing']), 403);
            abort_unless($actor->hasVerifiedEmail(), 403);
        }

        return DB::transaction(function () use ($actor, $departureId, $seatIds, $reference, $cash, $office): int {
            User::query()->lockForUpdate()->findOrFail($actor->id);
            $existing = DB::table('reservations')->where('reference', $reference)->first();

            if ($existing) {
                $assigned = DB::table('reservation_seats')->where('reservation_id', $existing->id)
                    ->pluck('departure_seat_id')->map(fn ($id) => (int) $id)->sort()->values()->all();
                $expected = array_values(array_unique($seatIds));
                sort($expected);
                $this->ensure((int) ($office ? $existing->created_by : $existing->user_id) === (int) $actor->id
                    && $existing->channel === ($office ? 'office' : 'web')
                    && (int) $existing->departure_id === $departureId && $assigned === $expected,
                    'Esta solicitud ya se usó. Selecciona los asientos nuevamente.');
                $this->ensure(! $cash || DB::table('sales')->where('reservation_id', $existing->id)->exists(),
                    'Este asiento ya tiene una reserva de secretaría. Cobra usando su referencia.');

                return (int) $existing->id;
            }

            $departure = Departure::query()->lockForUpdate()->findOrFail($departureId);
            $this->ensure(Departure::bookable()->whereKey($departureId)->exists(), 'La salida ya no está disponible.');
            $this->lockAvailableSeats($departureId, $seatIds);
            $now = now();
            $total = $departure->fare_minor * count($seatIds);
            $reservationId = DB::table('reservations')->insertGetId([
                'reference' => $reference, 'departure_id' => $departureId,
                'user_id' => $office ? null : $actor->id,
                'created_by' => $office ? $actor->id : null,
                'channel' => $office ? 'office' : 'web', 'status' => $cash ? 'confirmed' : 'held',
                'seat_count' => count($seatIds), 'total_minor' => $total, 'currency' => $departure->currency,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $this->assign($reservationId, $departureId, $seatIds);

            if ($cash) {
                $this->sell($reservationId, $total, $departure->currency, null, (int) $actor->id);
            } else {
                $expiresAt = $now->copy()->addMinutes(5);
                DB::table('reservation_holds')->insert([
                    'reservation_id' => $reservationId, 'status' => 'active', 'expires_at' => $expiresAt,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                if (! $office) {
                    DB::table('payment_orders')->insert([
                        'reservation_id' => $reservationId, 'reference' => (string) Str::uuid(),
                        'provider' => $this->provider->name(), 'status' => 'pending', 'amount_minor' => $total,
                        'currency' => $departure->currency, 'expires_at' => $expiresAt,
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }

            return $reservationId;
        }, 3);
    }

    public function collectCash(User $actor, string $reservationReference): string
    {
        Gate::forUser($actor)->authorize('manage-transport');
        $before = DB::table('reservations')->where('reference', $reservationReference)->where('channel', 'office')->first();
        abort_unless($before !== null, 404);

        return DB::transaction(function () use ($actor, $before): string {
            $departure = Departure::query()->lockForUpdate()->findOrFail((int) $before->departure_id);
            $reservation = DB::table('reservations')->where('id', $before->id)->lockForUpdate()->first();
            abort_unless($reservation !== null, 404);
            $receipt = DB::table('sales')->where('reservation_id', $reservation->id)->value('receipt_reference');
            if ($receipt) {
                return $receipt;
            }

            $this->ensure($departure->status === 'scheduled' && $departure->departs_at->isFuture()
                && $reservation->status === 'held'
                && DB::table('reservation_holds')->where('reservation_id', $reservation->id)->where('status', 'active')
                    ->where('expires_at', '>', now())->exists(),
                'La retención de secretaría ya no está vigente.');

            DB::table('reservations')->where('id', $reservation->id)->update(['status' => 'confirmed', 'updated_at' => now()]);
            DB::table('reservation_holds')->where('reservation_id', $reservation->id)
                ->update(['status' => 'converted', 'updated_at' => now()]);
            $this->sell($reservation->id, $reservation->total_minor, $reservation->currency, null, (int) $actor->id);

            return DB::table('sales')->where('reservation_id', $reservation->id)->value('receipt_reference');
        }, 3);
    }

    public function simulate(User $actor, int $reservationId, string $outcome): void
    {
        abort_unless(app()->environment(['local', 'testing']) && $actor->hasVerifiedEmail(), 403);
        $reservation = DB::table('reservations')->where('user_id', $actor->id)->where('channel', 'web')
            ->where('id', $reservationId)->first();
        abort_unless($reservation !== null, 404);

        DB::transaction(function () use ($reservation, $outcome): void {
            $departure = Departure::query()->lockForUpdate()->findOrFail((int) $reservation->departure_id);
            $current = DB::table('reservations')->where('id', $reservation->id)->lockForUpdate()->first();
            $provider = $this->provider->name();
            $order = DB::table('payment_orders')->where('reservation_id', $current->id)->where('provider', $provider)
                ->lockForUpdate()->first();
            abort_unless($order !== null, 404);
            $eventId = $this->provider->eventId($order->reference, $outcome);
            if (DB::table('payment_events')->where('provider', $provider)->where('provider_event_id', $eventId)->exists()) {
                return;
            }

            $status = 'ignored';
            if ($order->status === 'pending' || ($order->status === 'expired' && in_array($outcome, ['approved', 'late'], true))) {
                $validHold = $current->status === 'held'
                    && $order->expires_at > now()->toDateTimeString()
                    && $departure->status === 'scheduled'
                    && $departure->departs_at->isFuture()
                    && DB::table('reservation_seats')->where('reservation_id', $current->id)->count() === (int) $current->seat_count;

                $status = match (true) {
                    $outcome === 'late', $outcome === 'approved' && ! $validHold => 'late',
                    ! $validHold, $outcome === 'expired' => 'expired',
                    default => $outcome,
                };

                if ($status === 'approved') {
                    DB::table('reservations')->where('id', $current->id)->update(['status' => 'confirmed', 'updated_at' => now()]);
                    DB::table('reservation_holds')->where('reservation_id', $current->id)->update(['status' => 'converted', 'updated_at' => now()]);
                    $this->sell($current->id, $order->amount_minor, $order->currency, $order->id);
                } elseif ($current->status === 'held') {
                    $this->releaseHold($current->id, $status === 'rejected' ? 'cancelled' : 'expired');
                }

                DB::table('payment_orders')->where('id', $order->id)->update(['status' => $status, 'updated_at' => now()]);
            }

            DB::table('payment_events')->insert([
                'payment_order_id' => $order->id, 'provider' => $provider,
                'provider_event_id' => $eventId, 'reported_status' => $outcome,
                'processing_status' => $status, 'processed_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }, 3);
    }

    public function cancelDeparture(User $actor, int $departureId, string $reason): void
    {
        Gate::forUser($actor)->authorize('manage-transport');
        $this->ensure(trim($reason) !== '', 'Registra el motivo de la cancelación.');

        DB::transaction(function () use ($actor, $departureId, $reason): void {
            $departure = Departure::query()->lockForUpdate()->findOrFail($departureId);
            $this->ensure($departure->status === 'scheduled' && $departure->departs_at->isFuture(), 'Solo se puede cancelar una salida futura programada.');

            foreach (DB::table('reservations')->where('departure_id', $departureId)
                ->whereIn('status', ['held', 'confirmed'])->lockForUpdate()->get() as $reservation) {
                if ($reservation->status === 'held') {
                    $this->releaseHold($reservation->id, 'cancelled');
                } else {
                    DB::table('reservation_seats')->where('reservation_id', $reservation->id)->delete();
                    DB::table('reservations')->where('id', $reservation->id)
                        ->update(['status' => 'pending_reschedule', 'updated_at' => now()]);
                    $this->recordChange($reservation, $actor, null, 'company_cancelled', $reason);
                }
            }

            DB::table('departures')->where('id', $departureId)->update([
                'status' => 'cancelled', 'cancelled_by' => $actor->id,
                'cancelled_at' => now(), 'cancellation_reason' => $reason, 'updated_at' => now(),
            ]);
        }, 3);
    }

    /** @param list<int> $seatIds */
    public function reschedule(User $actor, int $reservationId, int $destinationId, array $seatIds): void
    {
        Gate::forUser($actor)->authorize('manage-transport');
        $before = DB::table('reservations')->where('id', $reservationId)->first();
        abort_unless($before !== null, 404);

        DB::transaction(function () use ($actor, $before, $destinationId, $seatIds): void {
            $departures = Departure::query()->whereKey([$before->departure_id, $destinationId])
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $reservation = DB::table('reservations')->where('id', $before->id)->lockForUpdate()->first();
            $this->ensure((int) $reservation->departure_id === (int) $before->departure_id, 'La reserva cambió. Vuelve a seleccionarla.');
            $origin = $departures->get($before->departure_id);
            $destination = $departures->get($destinationId);
            $this->ensure($destination && $origin && $origin->id !== $destination->id
                && $origin->route_id === $destination->route_id
                && Departure::bookable()->whereKey($destinationId)->exists(), 'Elige otra salida disponible de la misma ruta.');
            $this->ensure($reservation->status === 'pending_reschedule'
                || ($reservation->status === 'confirmed' && $origin->departs_at->gt(now()->addHour())),
                'El pasaje no está dentro del plazo para reprogramar.');
            $this->ensure(count($seatIds) === (int) $reservation->seat_count, 'Selecciona la misma cantidad de asientos del pasaje.');

            $this->lockAvailableSeats($destinationId, $seatIds);
            DB::table('reservation_seats')->where('reservation_id', $reservation->id)->delete();
            DB::table('reservations')->where('id', $reservation->id)->update([
                'departure_id' => $destinationId, 'status' => 'confirmed', 'updated_at' => now(),
            ]);
            $this->assign($reservation->id, $destinationId, $seatIds);
            $this->recordChange($reservation, $actor, $destinationId, 'rescheduled');
        }, 3);
    }

    /** @param list<int> $seatIds */
    private function lockAvailableSeats(int $departureId, array $seatIds): void
    {
        $capacity = (int) Departure::query()->whereKey($departureId)->join('vehicles', 'vehicles.id', '=', 'departures.vehicle_id')
            ->value('vehicles.passenger_capacity');
        $this->ensure(count($seatIds) >= 1 && count($seatIds) <= $capacity
            && count(array_unique($seatIds)) === count($seatIds), 'Selecciona asientos distintos dentro de la capacidad de este vehículo.');
        $lockedSeats = DB::table('departure_seats')->where('departure_id', $departureId)->whereIn('id', $seatIds)
            ->orderBy('id')->lockForUpdate()->get();
        $this->ensure(count($lockedSeats) === count($seatIds), 'Uno de los asientos no pertenece a la salida.');

        $expiredIds = DB::table('reservation_seats as assigned')
            ->join('reservations as reservation', 'reservation.id', '=', 'assigned.reservation_id')
            ->join('reservation_holds as hold', 'hold.reservation_id', '=', 'reservation.id')
            ->whereIn('assigned.departure_seat_id', $seatIds)->where('reservation.status', 'held')
            ->where('hold.status', 'active')->where('hold.expires_at', '<=', now())
            ->distinct()->pluck('reservation.id');

        foreach ($expiredIds as $reservationId) {
            $this->releaseHold((int) $reservationId, 'expired');
        }

        $this->ensure(! DB::table('reservation_seats')->whereIn('departure_seat_id', $seatIds)->exists(),
            'Al menos un asiento ya está ocupado. Elige otros asientos.');
    }

    private function releaseHold(int $reservationId, string $status): void
    {
        DB::table('reservation_seats')->where('reservation_id', $reservationId)->delete();
        DB::table('reservations')->where('id', $reservationId)->update(['status' => $status, 'updated_at' => now()]);
        DB::table('reservation_holds')->where('reservation_id', $reservationId)->where('status', 'active')
            ->update(['status' => $status, 'updated_at' => now()]);
        DB::table('payment_orders')->where('reservation_id', $reservationId)->where('status', 'pending')
            ->update(['status' => 'expired', 'updated_at' => now()]);
    }

    /** @param list<int> $seatIds */
    private function assign(int $reservationId, int $departureId, array $seatIds): void
    {
        DB::table('reservation_seats')->insert(array_map(fn (int $seatId): array => [
            'reservation_id' => $reservationId, 'departure_id' => $departureId, 'departure_seat_id' => $seatId,
            'created_at' => now(), 'updated_at' => now(),
        ], $seatIds));
    }

    private function sell(int $reservationId, int $total, string $currency, ?int $orderId, ?int $actorId = null): void
    {
        DB::table('sales')->insert([
            'reservation_id' => $reservationId, 'payment_order_id' => $orderId, 'sold_by' => $actorId,
            'reference' => (string) Str::uuid(), 'receipt_reference' => (string) Str::ulid(),
            'payment_method' => $orderId ? 'simulator' : 'cash', 'total_minor' => $total, 'currency' => $currency,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function recordChange(stdClass $reservation, User $actor, ?int $destination, string $action, ?string $reason = null): void
    {
        DB::table('reservation_changes')->insert([
            'reservation_id' => $reservation->id, 'actor_id' => $actor->id,
            'from_departure_id' => $reservation->departure_id, 'to_departure_id' => $destination,
            'action' => $action, 'reason' => $reason, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function ensure(bool $condition, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages(['booking' => $message]);
        }
    }
}
