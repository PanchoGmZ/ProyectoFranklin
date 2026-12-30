<?php

namespace App\Http\Controllers\Transport;

use App\Actions\Transport\ManageBookings;
use App\Http\Controllers\Controller;
use App\Models\Departure;
use App\Models\TransportRoute;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use stdClass;

class BookingApiController extends Controller
{
    public function routes(): JsonResponse
    {
        $routes = TransportRoute::query()->with(['origin', 'destination'])->where('is_active', true)
            ->whereHas('origin', fn ($query) => $query->where('is_active', true))
            ->whereHas('destination', fn ($query) => $query->where('is_active', true))
            ->orderBy('id')->get();

        return response()->json(['data' => $routes->map($this->routeData(...))]);
    }

    public function departures(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'route_id' => ['sometimes', 'integer', 'min:1'],
            'date' => ['sometimes', 'date_format:Y-m-d'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:10000'],
        ]);
        $query = Departure::bookable()->with(['route.origin', 'route.destination'])
            ->when(isset($filters['route_id']), fn ($query) => $query->where('route_id', $filters['route_id']))
            ->orderBy('departs_at')->orderBy('id');

        if (isset($filters['date'])) {
            $day = CarbonImmutable::parse($filters['date'], 'America/La_Paz')->startOfDay();
            $query->where('departs_at', '>=', $day->utc())->where('departs_at', '<', $day->addDay()->utc());
        }

        $departures = $query->simplePaginate(30)->through(fn (Departure $departure): array => [
            'id' => $departure->id,
            'route' => $this->routeData($departure->route),
            'departs_at' => $departure->departs_at->setTimezone('America/La_Paz')->toIso8601String(),
            'fare_minor' => (int) $departure->fare_minor,
            'currency' => $departure->currency,
        ]);

        return response()->json(['data' => $departures->items(), 'meta' => [
            'page' => $departures->currentPage(),
            'next_page' => $departures->hasMorePages() ? $departures->currentPage() + 1 : null,
            'timezone' => 'America/La_Paz',
            'booking_mode' => app()->environment(['local', 'testing']) ? 'simulation' : 'unavailable',
        ]]);
    }

    public function seats(int $departure, ManageBookings $bookings): JsonResponse
    {
        Departure::bookable()->findOrFail($departure);
        $seats = collect($bookings->availableSeats($departure))
            ->map(fn (string $code, int $id): array => ['id' => $id, 'code' => $code])->values();

        return $this->uncached($seats->all());
    }

    public function reservations(Request $request): JsonResponse
    {
        $records = $this->ownedReservations($request)->latest('r.id')->limit(25)->get();

        return $this->uncached($records->map($this->reservationData(...))->all());
    }

    public function reservation(Request $request, string $reference): JsonResponse
    {
        return $this->uncached($this->reservationData($this->findReservation($request, $reference)));
    }

    public function store(Request $request, ManageBookings $bookings): JsonResponse
    {
        $data = $request->validate([
            'departure_id' => ['required', 'integer', 'min:1'],
            'seat_ids' => ['required', 'array', 'list', 'min:1', 'max:80'],
            'seat_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
            'request_id' => ['required', 'uuid'],
        ]);

        $reference = strtolower($data['request_id']);
        $bookings->book($request->user(), (int) $data['departure_id'], array_values(array_map(intval(...), $data['seat_ids'])), $reference);

        return $this->reservation($request, $reference);
    }

    public function simulate(Request $request, string $reference, ManageBookings $bookings): JsonResponse
    {
        abort_unless(app()->environment(['local', 'testing']), 403);
        $data = $request->validate(['outcome' => ['required', Rule::in(['approved', 'rejected', 'expired', 'late'])]]);
        $record = $this->findReservation($request, $reference);
        $bookings->simulate($request->user(), (int) $record->id, $data['outcome']);

        return $this->reservation($request, $reference);
    }

    private function ownedReservations(Request $request): Builder
    {
        return DB::table('reservations as r')
            ->join('departures as d', 'd.id', '=', 'r.departure_id')
            ->leftJoin('payment_orders as p', 'p.reservation_id', '=', 'r.id')
            ->leftJoin('sales as s', 's.reservation_id', '=', 'r.id')
            ->where('r.user_id', $request->user()->id)->where('r.channel', 'web')
            ->select('r.id', 'r.reference', 'r.status', 'r.departure_id', 'r.seat_count', 'r.total_minor',
                'r.currency', 'd.departs_at', 'p.status as payment_status', 'p.expires_at', 's.receipt_reference');
    }

    private function findReservation(Request $request, string $reference): stdClass
    {
        $record = $this->ownedReservations($request)->where('r.reference', $reference)->first();
        abort_if($record === null, 404);

        return $record;
    }

    /** @return array{id: int, origin: string, destination: string} */
    private function routeData(TransportRoute $route): array
    {
        return ['id' => $route->id, 'origin' => $route->origin->name, 'destination' => $route->destination->name];
    }

    /** @return array{reference: string, status: string, departure_id: int, departs_at: string, seat_count: int, total_minor: int, currency: string, payment_status: ?string, expires_at: ?string, receipt_reference: ?string} */
    private function reservationData(stdClass $reservation): array
    {
        return [
            'reference' => $reservation->reference,
            'status' => $reservation->status,
            'departure_id' => (int) $reservation->departure_id,
            'departs_at' => CarbonImmutable::parse($reservation->departs_at, 'UTC')->setTimezone('America/La_Paz')->toIso8601String(),
            'seat_count' => (int) $reservation->seat_count,
            'total_minor' => (int) $reservation->total_minor,
            'currency' => $reservation->currency,
            'payment_status' => $reservation->payment_status,
            'expires_at' => $reservation->expires_at ? CarbonImmutable::parse($reservation->expires_at, 'UTC')->toIso8601String() : null,
            'receipt_reference' => $reservation->receipt_reference,
        ];
    }

    /** @param array<array-key, mixed> $data */
    private function uncached(array $data): JsonResponse
    {
        return response()->json(['data' => $data])->header('Cache-Control', 'private, no-store');
    }
}
