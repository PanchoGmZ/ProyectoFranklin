<?php

namespace App\Livewire\Transport;

use App\Actions\Transport\ManageBookings;
use App\Models\Departure;
use App\Models\TransportRoute;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Departures extends Component
{
    public ?int $routeId = null;

    public ?int $departureId = null;

    public ?string $travelDate = null;

    /** @var list<int|string> */
    public array $seatIds = [];

    #[Locked]
    public string $requestReference;

    #[Locked]
    public string $viewMode = 'search';

    public function mount(): void
    {
        $this->requestReference = (string) Str::uuid();
        $this->viewMode = auth()->check() && request()->query('vista') === 'reservas' ? 'reservations' : 'search';
    }

    public function updatedRouteId(): void
    {
        $this->departureId = null;
        $this->updatedDepartureId();
    }

    public function updatedTravelDate(): void
    {
        $this->departureId = null;
        $this->updatedDepartureId();
    }

    public function updatedDepartureId(): void
    {
        $this->seatIds = [];
        $this->requestReference = (string) Str::uuid();
    }

    public function selectDeparture(int $departureId): void
    {
        $this->departureId = $departureId;
        $this->updatedDepartureId();
    }

    public function clearFilters(): void
    {
        $this->routeId = null;
        $this->travelDate = null;
        $this->departureId = null;
        $this->updatedDepartureId();
    }

    public function reserve(ManageBookings $bookings): void
    {
        abort_unless(auth()->check(), 403);
        $capacity = (int) Departure::query()->whereKey($this->departureId)
            ->join('vehicles', 'vehicles.id', '=', 'departures.vehicle_id')->value('vehicles.passenger_capacity');
        $input = $this->validate([
            'departureId' => ['required', 'integer', 'exists:departures,id'],
            'seatIds' => ['required', 'array', 'min:1', 'max:'.$capacity],
            'seatIds.*' => ['required', 'integer', 'distinct', 'min:1'],
        ]);
        try {
            $bookings->book(auth()->user(), $input['departureId'], array_values(array_map(intval(...), $input['seatIds'])), $this->requestReference);
        } catch (ValidationException $exception) {
            $this->addError('booking', $exception->validator->errors()->first());
            $this->seatIds = [];

            return;
        }

        $this->updatedDepartureId();
        session()->flash('transport_status', 'Asientos apartados por cinco minutos.');
        $this->redirectRoute('transport.departures', ['vista' => 'reservas']);
    }

    public function simulate(int $reservationId, string $outcome, ManageBookings $bookings): void
    {
        abort_unless(auth()->check(), 403);
        $bookings->simulate(auth()->user(), $reservationId, $outcome);
    }

    public function render(ManageBookings $bookings): View
    {
        $departureQuery = Departure::bookable()->with(['route.origin', 'route.destination', 'vehicle'])
            ->when($this->routeId, fn ($query, $id) => $query->where('route_id', $id))
            ->orderBy('departs_at');

        if ($this->travelDate && Validator::make(
            ['travelDate' => $this->travelDate],
            ['travelDate' => ['date_format:Y-m-d']],
        )->passes()) {
            $day = CarbonImmutable::parse($this->travelDate, 'America/La_Paz');
            $departureQuery->whereBetween('departs_at', [$day->startOfDay()->utc(), $day->endOfDay()->utc()]);
        }

        $departures = $departureQuery->limit(30)->get();

        return view('livewire.transport.departures', [
            'routes' => TransportRoute::query()->with(['origin', 'destination'])->where('is_active', true)
                ->whereHas('origin', fn ($query) => $query->where('is_active', true))
                ->whereHas('destination', fn ($query) => $query->where('is_active', true))->get(),
            'departures' => $departures,
            'seats' => $departures->contains('id', $this->departureId) ? $bookings->availableSeats($this->departureId) : [],
            'reservations' => auth()->check()
                ? DB::table('reservations as reservations')
                    ->join('departures', 'departures.id', '=', 'reservations.departure_id')
                    ->join('routes', 'routes.id', '=', 'departures.route_id')
                    ->join('localities as origin', 'origin.id', '=', 'routes.origin_locality_id')
                    ->join('localities as destination', 'destination.id', '=', 'routes.destination_locality_id')
                    ->leftJoin('payment_orders', 'payment_orders.reservation_id', '=', 'reservations.id')
                    ->leftJoin('sales', 'sales.reservation_id', '=', 'reservations.id')
                    ->where('reservations.user_id', auth()->id())->where('reservations.channel', 'web')
                    ->select('reservations.*', 'departures.departs_at', 'origin.name as origin_name',
                        'destination.name as destination_name', 'payment_orders.expires_at',
                        'payment_orders.status as payment_status', 'sales.receipt_reference')
                    ->latest('reservations.id')->limit(25)->get()
                : collect(),
            'simulatorEnabled' => app()->environment(['local', 'testing']),
        ]);
    }
}
