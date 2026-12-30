<?php

namespace App\Livewire\Transport;

use App\Actions\Transport\ManageBookings;
use App\Actions\Transport\ManageCatalog;
use App\Models\Departure;
use App\Models\Locality;
use App\Models\TransportRoute;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Office extends Component
{
    public const SECTIONS = [
        'inicio' => ['Panel principal', 'squares-2x2'],
        'ventas' => ['Venta de pasajes', 'ticket'],
        'reservas' => ['Cobrar reserva', 'banknotes'],
        'cambios' => ['Reprogramaciones', 'arrow-path'],
        'salidas' => ['Salidas y tarifas', 'calendar-days'],
        'vehiculos' => ['Vehículos', 'truck'],
        'rutas' => ['Localidades y rutas', 'map'],
        'reportes' => ['Reportes', 'chart-bar'],
    ];

    #[Locked]
    public string $section = 'inicio';

    public string $locality = '';

    public ?int $localityId = null;

    public ?int $originId = null;

    public ?int $destinationId = null;

    public string $vehicleCode = '';

    public string $vehicleBrand = '';

    public string $vehicleModel = '';

    public int $passengerCapacity = 7;

    public string $vehicleFormMode = 'create';

    public ?int $editVehicleId = null;

    public string $driverName = '';

    public string $driverDocumentNumber = '';

    public string $driverPhone = '';

    public ?int $routeId = null;

    public ?int $vehicleId = null;

    public string $departsAt = '';

    public string $fare = '150';

    public string $newFare = '';

    public ?int $departureId = null;

    /** @var list<int|string> */
    public array $seatIds = [];

    public string $cancellationReason = '';

    public string $reservationReference = '';

    public string $reportFrom = '';

    public string $reportTo = '';

    public ?int $reportRouteId = null;

    public ?int $reportDepartureId = null;

    /** @var array<int, bool> */
    public array $editingVehicleHasDepartures = [];

    #[Locked]
    public string $cashReference;

    public function mount(string $section = 'inicio'): void
    {
        Gate::authorize('manage-transport');
        abort_unless(isset(self::SECTIONS[$section]), 404);
        $this->section = $section;
        if ($section === 'ventas' && request()->integer('salida') > 0) {
            $this->departureId = Departure::bookable()->whereKey(request()->integer('salida'))->value('id');
        }
        $this->cashReference = (string) Str::uuid();
        $today = now('America/La_Paz');
        $this->reportFrom = $today->startOfMonth()->toDateString();
        $this->reportTo = $today->toDateString();
    }

    public function updatedDepartureId(): void
    {
        $this->seatIds = [];
        $this->cashReference = (string) Str::uuid();
    }

    public function updatedEditVehicleId(): void
    {
        Gate::authorize('manage-transport');

        $this->vehicleFormMode = 'edit';

        if (! $this->editVehicleId) {
            $this->resetVehicleFormFields();

            return;
        }

        $vehicle = Vehicle::query()->findOrFail($this->editVehicleId);
        $this->vehicleCode = $vehicle->code;
        $this->vehicleBrand = (string) $vehicle->brand;
        $this->vehicleModel = (string) $vehicle->model;
        $this->passengerCapacity = (int) $vehicle->passenger_capacity;
        $this->driverName = (string) $vehicle->driver_name;
        $this->driverDocumentNumber = (string) $vehicle->driver_document_number;
        $this->driverPhone = (string) $vehicle->driver_phone;
        $this->editingVehicleHasDepartures = Departure::query()->where('vehicle_id', $vehicle->id)->exists()
            ? [$vehicle->id => true] : [];
    }

    public function startVehicleCreation(): void
    {
        Gate::authorize('manage-transport');
        $this->vehicleFormMode = 'create';
        $this->editVehicleId = null;
        $this->resetVehicleFormFields();
    }

    public function startVehicleEditing(): void
    {
        Gate::authorize('manage-transport');
        $this->vehicleFormMode = 'edit';
        $this->editVehicleId = null;
        $this->resetVehicleFormFields();
    }

    public function editVehicle(int $vehicleId): void
    {
        Gate::authorize('manage-transport');
        $this->vehicleFormMode = 'edit';
        $this->editVehicleId = $vehicleId;
        $this->updatedEditVehicleId();
    }

    public function cancelVehicleEdit(): void
    {
        $this->startVehicleCreation();
    }

    private function resetVehicleFormFields(): void
    {
        $this->reset(
            'vehicleCode',
            'vehicleBrand',
            'vehicleModel',
            'driverName',
            'driverDocumentNumber',
            'driverPhone',
            'editingVehicleHasDepartures',
        );
        $this->passengerCapacity = 7;
    }

    public function updatedLocalityId(): void
    {
        Gate::authorize('manage-transport');
        $this->locality = $this->localityId ? Locality::findOrFail($this->localityId)->name : '';
    }

    public function addLocality(): void
    {
        Gate::authorize('manage-transport');
        $data = $this->validate([
            'localityId' => ['nullable', 'exists:localities,id'],
            'locality' => ['required', 'string', 'max:100'],
        ]);
        if ($this->localityId) {
            Locality::query()->findOrFail($this->localityId)->update(['name' => trim($data['locality'])]);
            $this->reset('locality', 'localityId');

            return;
        }
        $slug = Str::slug($data['locality']);
        if ($slug === '') {
            throw ValidationException::withMessages(['locality' => 'Escribe un nombre de localidad válido.']);
        }
        Locality::firstOrCreate(['slug' => $slug], ['name' => trim($data['locality'])]);
        $this->reset('locality');
    }

    public function addRoute(): void
    {
        Gate::authorize('manage-transport');
        $data = $this->validate([
            'originId' => ['required', 'exists:localities,id'],
            'destinationId' => ['required', 'different:originId', 'exists:localities,id'],
        ]);
        TransportRoute::firstOrCreate(['origin_locality_id' => $data['originId'], 'destination_locality_id' => $data['destinationId']]);
    }

    public function toggleRoute(int $routeId): void
    {
        Gate::authorize('manage-transport');
        DB::transaction(function () use ($routeId): void {
            $route = TransportRoute::query()->with(['origin', 'destination'])->lockForUpdate()->findOrFail($routeId);
            $slugs = [$route->origin->slug, $route->destination->slug];
            sort($slugs);
            if (! $route->is_active && $slugs !== ['cotagaita', 'tarija']) {
                throw ValidationException::withMessages(['booking' => 'El piloto solo permite habilitar Tarija y Cotagaita en ambos sentidos.']);
            }
            $route->update(['is_active' => ! $route->is_active]);
        });
    }

    public function saveVehicle(ManageCatalog $catalog): void
    {
        Gate::authorize('manage-transport');
        $vehicleId = $this->vehicleFormMode === 'edit' ? $this->editVehicleId : null;
        $vehicleCodeRule = Rule::unique('vehicles', 'code');
        if ($vehicleId !== null) {
            $vehicleCodeRule->ignore($vehicleId);
        }

        $data = $this->validate([
            'vehicleFormMode' => ['required', 'in:create,edit'],
            'editVehicleId' => ['exclude_unless:vehicleFormMode,edit', 'required', 'integer', 'exists:vehicles,id'],
            'vehicleCode' => ['required', 'string', 'max:60', $vehicleCodeRule],
            'vehicleBrand' => ['required', 'string', 'max:60'],
            'vehicleModel' => ['required', 'string', 'max:60'],
            'passengerCapacity' => ['required', 'integer', 'min:1', 'max:80'],
            'driverName' => ['nullable', 'string', 'max:100'],
            'driverDocumentNumber' => ['nullable', 'string', 'max:40'],
            'driverPhone' => ['nullable', 'string', 'max:30'],
        ]);
        $vehicle = $catalog->saveVehicle(
            $vehicleId,
            $data['vehicleCode'],
            $data['vehicleBrand'],
            $data['vehicleModel'],
            (int) $data['passengerCapacity'],
            $data['driverName'] ?? null,
            $data['driverDocumentNumber'] ?? null,
            $data['driverPhone'] ?? null,
        );
        $wasEditing = $this->vehicleFormMode === 'edit';
        $this->startVehicleCreation();
        $message = $wasEditing ? 'Vehículo actualizado' : 'Vehículo creado';
        session()->flash(
            'transport_status',
            $message.' con '.$vehicle->passenger_capacity.' asientos. Prefijo automático '.$vehicle->seat_prefix.'.',
        );
    }

    public function toggleVehicle(int $id): void
    {
        Gate::authorize('manage-transport');
        DB::transaction(function () use ($id): void {
            $vehicle = Vehicle::query()->lockForUpdate()->findOrFail($id);
            $vehicle->update(['is_active' => ! $vehicle->is_active]);
        });
    }

    public function schedule(ManageCatalog $catalog): void
    {
        Gate::authorize('manage-transport');
        $data = $this->validate([
            'routeId' => ['required', 'exists:routes,id'],
            'vehicleId' => ['required', 'exists:vehicles,id'],
            'departsAt' => ['required', 'date_format:Y-m-d\TH:i'],
            'fare' => ['required', 'regex:/^\d{1,6}(?:[.,]\d{1,2})?$/D'],
        ]);
        [$whole, $fraction] = array_pad(explode('.', str_replace(',', '.', $data['fare'])), 2, '');
        $fareMinor = ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
        $catalog->schedule($data['routeId'], $data['vehicleId'], $data['departsAt'], $fareMinor);
        $this->reset('departsAt');
        session()->flash('transport_status', 'Salida programada.');
    }

    public function updateFare(): void
    {
        Gate::authorize('manage-transport');
        $departureId = $this->validatedDeparture();
        $data = $this->validate(['newFare' => ['required', 'regex:/^\d{1,6}(?:[.,]\d{1,2})?$/D']]);
        [$whole, $fraction] = array_pad(explode('.', str_replace(',', '.', $data['newFare'])), 2, '');
        $fareMinor = ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');

        if ($fareMinor < 1 || ! Departure::bookable()->whereKey($departureId)->update(['fare_minor' => $fareMinor])) {
            throw ValidationException::withMessages(['newFare' => 'Elige una salida activa y una tarifa mayor a cero.']);
        }

        $this->reset('newFare');
        session()->flash('transport_status', 'Tarifa actualizada para nuevas ventas.');
    }

    public function sellCash(ManageBookings $bookings): void
    {
        Gate::authorize('manage-transport');
        $bookings->book(auth()->user(), $this->validatedDeparture(), $this->validatedSeats(), $this->cashReference, cash: true);
        $reservationId = DB::table('reservations')->where('reference', $this->cashReference)->value('id');
        $receipt = DB::table('sales')->where('reservation_id', $reservationId)->value('receipt_reference');
        $this->updatedDepartureId();
        session()->flash('transport_status', 'Venta registrada.');
        session()->flash('transport_receipt', $receipt);
    }

    public function holdOffice(ManageBookings $bookings): void
    {
        Gate::authorize('manage-transport');
        $reference = $this->cashReference;
        $bookings->book(auth()->user(), $this->validatedDeparture(), $this->validatedSeats(), $reference, officeHold: true);
        $this->updatedDepartureId();
        $this->reservationReference = $reference;
        session()->flash('transport_status', 'Reserva de secretaría apartada durante cinco minutos.');
    }

    public function collectCash(ManageBookings $bookings): void
    {
        Gate::authorize('manage-transport');
        $data = $this->validate(['reservationReference' => ['required', 'uuid', 'exists:reservations,reference']]);
        $receipt = $bookings->collectCash(auth()->user(), $data['reservationReference']);
        $this->reset('reservationReference');
        session()->flash('transport_status', 'Venta registrada.');
        session()->flash('transport_receipt', $receipt);
    }

    public function cancelDeparture(ManageBookings $bookings): void
    {
        Gate::authorize('manage-transport');
        $data = $this->validate(['cancellationReason' => ['required', 'string', 'max:500']]);
        $bookings->cancelDeparture(auth()->user(), $this->validatedDeparture(), $data['cancellationReason']);
        $this->reset('cancellationReason', 'departureId');
        $this->updatedDepartureId();
        session()->flash('transport_status', 'Salida cancelada. Los pasajes emitidos esperan una nueva fecha.');
    }

    public function reschedule(ManageBookings $bookings): void
    {
        Gate::authorize('manage-transport');
        $data = $this->validate(['reservationReference' => ['required', 'uuid', 'exists:reservations,reference']]);
        $reservationId = DB::table('reservations')->where('reference', $data['reservationReference'])->value('id');
        $bookings->reschedule(auth()->user(), $reservationId, $this->validatedDeparture(), $this->validatedSeats());
        $this->reset('reservationReference');
        $this->updatedDepartureId();
        session()->flash('transport_status', 'Pasaje reprogramado.');
    }

    public function applyReportFilters(): void
    {
        Gate::authorize('manage-transport');
        $this->validate([
            'reportFrom' => ['required', 'date_format:Y-m-d'],
            'reportTo' => ['required', 'date_format:Y-m-d', 'after_or_equal:reportFrom'],
            'reportRouteId' => ['nullable', 'exists:routes,id'],
            'reportDepartureId' => ['nullable', 'exists:departures,id'],
        ]);
    }

    public function render(ManageBookings $bookings): View
    {
        Gate::authorize('manage-transport');
        /** @var array<string, list<string>> $vehicleCatalog */
        $vehicleCatalog = config('transport_vehicles.makes', []);
        $vehicleMakes = array_keys($vehicleCatalog);
        sort($vehicleMakes, SORT_NATURAL | SORT_FLAG_CASE);
        $vehicleModelSuggestions = collect($vehicleCatalog)->first(
            fn (array $suggestions, string $make): bool => Str::lower($make) === Str::lower(trim($this->vehicleBrand)),
            [],
        );
        $departures = Departure::bookable()->with(['route.origin', 'route.destination', 'vehicle'])->orderBy('departs_at')->get();
        $reportDepartures = $this->section === 'reportes'
            ? Departure::query()->with(['route.origin', 'route.destination'])->latest('departs_at')->limit(100)->get()
            : collect();
        $report = collect();
        if ($this->section === 'reportes' && Validator::make(['from' => $this->reportFrom, 'to' => $this->reportTo], [
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ])->passes()) {
            $from = CarbonImmutable::parse($this->reportFrom, 'America/La_Paz')->startOfDay()->utc();
            $until = CarbonImmutable::parse($this->reportTo, 'America/La_Paz')->addDay()->startOfDay()->utc();
            $report = DB::table('sales')->join('reservations', 'reservations.id', '=', 'sales.reservation_id')
                ->join('departures', function ($join): void {
                    $join->whereRaw('departures.id = COALESCE((SELECT first_change.from_departure_id FROM reservation_changes AS first_change WHERE first_change.reservation_id = reservations.id ORDER BY first_change.id LIMIT 1), reservations.departure_id)');
                })
                ->where('sales.status', 'completed')->where('sales.payment_method', 'cash')
                ->where('sales.created_at', '>=', $from)->where('sales.created_at', '<', $until)
                ->when($this->reportRouteId, fn ($query, $id) => $query->where('departures.route_id', $id))
                ->when($this->reportDepartureId, fn ($query, $id) => $query->where('departures.id', $id))
                ->select('departures.id as departure_id', 'departures.departs_at', 'sales.currency')
                ->selectRaw('COUNT(*) AS sales_count, SUM(sales.total_minor) AS gross_minor')
                ->groupBy('departures.id', 'departures.departs_at', 'sales.currency')->orderBy('departures.departs_at')->get();
        }

        return view('livewire.transport.office', [
            'localities' => Locality::orderBy('name')->get(),
            'routes' => TransportRoute::with(['origin', 'destination'])->get(),
            'vehicles' => Vehicle::orderBy('code')->get(),
            'vehicleMakes' => $vehicleMakes,
            'vehicleModelSuggestions' => $vehicleModelSuggestions,
            'departures' => $departures,
            'reportDepartures' => $reportDepartures,
            'seats' => $departures->contains('id', $this->departureId) ? $bookings->availableSeats($this->departureId) : [],
            'pendingCount' => $this->section === 'inicio' ? DB::table('reservations')->where('status', 'pending_reschedule')->count() : 0,
            'pending' => $this->section === 'cambios'
                ? DB::table('reservations')->where('status', 'pending_reschedule')->latest('id')->limit(100)->get()
                : collect(),
            'report' => $report,
        ]);
    }

    private function validatedDeparture(): int
    {
        return $this->validate(['departureId' => ['required', 'integer', 'exists:departures,id']])['departureId'];
    }

    /** @return list<int> */
    private function validatedSeats(): array
    {
        $capacity = $this->departureId
            ? (int) Departure::query()->whereKey($this->departureId)
                ->join('vehicles', 'vehicles.id', '=', 'departures.vehicle_id')->value('vehicles.passenger_capacity')
            : 1;
        $data = $this->validate([
            'seatIds' => ['required', 'array', 'min:1', 'max:'.$capacity],
            'seatIds.*' => ['required', 'integer', 'distinct', 'min:1'],
        ]);

        return array_values(array_map(intval(...), $data['seatIds']));
    }
}
