<?php

use App\Actions\Transport\ManageBookings;
use App\Actions\Transport\ManageCatalog;
use App\Livewire\Transport\Departures;
use App\Livewire\Transport\Office;
use App\Models\Departure;
use App\Models\TransportRoute;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Database\Seeders\PilotCatalogSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

test('booking API shares available seats and restricts reservations to their owner', function () {
    $this->seed(PilotCatalogSeeder::class);
    $departure = transportDeparture();
    $passenger = User::factory()->create();
    $reference = (string) Str::uuid();

    $this->getJson('/api/v1/routes')->assertOk()->assertJsonCount(2, 'data');
    $this->getJson('/api/v1/departures?route_id='.$departure->route_id)
        ->assertOk()->assertJsonPath('data.0.fare_minor', 15000);
    $seatsUrl = "/api/v1/departures/{$departure->id}/seats";
    $seat = $this->getJson($seatsUrl)->assertOk()->assertJsonCount(7, 'data')->json('data.0.id');
    $payload = ['departure_id' => $departure->id, 'seat_ids' => [$seat], 'request_id' => $reference];
    $url = '/api/v1/reservations';
    $this->postJson($url, $payload)->assertUnauthorized();

    $this->actingAs($passenger)->postJson($url, $payload)
        ->assertOk()->assertJsonPath('data.status', 'held')->assertJsonPath('data.total_minor', 15000);
    $this->postJson($url, $payload)->assertOk()->assertJsonPath('data.reference', $reference);
    $this->assertDatabaseCount('reservations', 1);
    $this->getJson($seatsUrl)->assertOk()->assertJsonCount(6, 'data');
    $this->getJson($url)->assertOk()->assertJsonPath('data.0.reference', $reference);

    $this->actingAs(User::factory()->create())->getJson($url.'/'.$reference)->assertNotFound();
    $this->postJson($url.'/'.$reference.'/simulate-payment', ['outcome' => 'approved'])->assertNotFound();
    $this->postJson($url, [...$payload, 'request_id' => (string) Str::uuid()])->assertUnprocessable();
    $this->actingAs($passenger)->postJson($url.'/'.$reference.'/simulate-payment', ['outcome' => 'approved'])
        ->assertOk()->assertJsonPath('data.status', 'confirmed');
});

function transportDeparture(string $code = 'R1'): Departure
{
    $vehicle = Vehicle::create(['code' => $code, 'passenger_capacity' => 7]);
    foreach (range(1, 7) as $number) {
        $vehicle->seats()->create(['code' => (string) $number, 'is_sellable' => true]);
    }

    return app(ManageCatalog::class)->schedule(
        TransportRoute::query()->firstOrFail()->id,
        $vehicle->id,
        now('America/La_Paz')->addDays(2)->format('Y-m-d\TH:i'),
        15000,
    );
}

function transportSecretary(): User
{
    $user = User::factory()->create();
    DB::table('users')->where('id', $user->id)->update(['is_transport_admin' => true]);

    return $user->refresh();
}

test('the pilot catalog seeds only both directions and can be run twice', function () {
    $this->seed(PilotCatalogSeeder::class);
    $this->seed(PilotCatalogSeeder::class);

    $this->assertDatabaseCount('localities', 2);
    $this->assertDatabaseCount('routes', 2);
    expect(TransportRoute::with(['origin', 'destination'])->get()
        ->map(fn (TransportRoute $route) => $route->origin->slug.'-'.$route->destination->slug)->sort()->values()->all())
        ->toBe(['cotagaita-tarija', 'tarija-cotagaita']);
});

test('the public page hides inactive routes and the office rejects passengers', function () {
    $this->withoutVite();
    $this->seed(PilotCatalogSeeder::class);
    $departure = transportDeparture();

    $this->get(route('transport.departures'))->assertOk()->assertSee('Tu próximo viaje, más fácil.');
    $this->actingAs(User::factory()->create())->get(route('transport.office'))->assertForbidden();
    $departure->route->update(['is_active' => false]);

    Livewire::test(Departures::class)->assertSee('No encontramos salidas con esos filtros');
});

test('the public search filters bookable departures by the selected local travel date', function () {
    $this->withoutVite();
    $this->seed(PilotCatalogSeeder::class);
    $departure = transportDeparture();
    $travelDate = $departure->departs_at->setTimezone('America/La_Paz')->format('Y-m-d');
    $otherDate = CarbonImmutable::parse($travelDate, 'America/La_Paz')->addDay()->format('Y-m-d');

    Livewire::test(Departures::class)
        ->set('travelDate', $travelDate)
        ->assertSee('Bs 150,00')
        ->assertSee('Ver asientos')
        ->set('travelDate', $otherDate)
        ->assertSee('No encontramos salidas con esos filtros')
        ->assertDontSee('Ver asientos');
});

test('a web hold and office sale use the same inventory and server price', function () {
    $this->seed(PilotCatalogSeeder::class);
    $departure = transportDeparture();
    $passenger = User::factory()->create();
    $secretary = transportSecretary();
    $bookings = app(ManageBookings::class);
    $seatId = array_key_first($bookings->availableSeats($departure->id));
    $reference = (string) Str::uuid();

    $reservationId = $bookings->book($passenger, $departure->id, [$seatId], $reference);
    expect($bookings->book($passenger, $departure->id, [$seatId], $reference))->toBe($reservationId)
        ->and(fn () => $bookings->book($secretary, $departure->id, [$seatId], (string) Str::uuid(), true))
        ->toThrow(ValidationException::class);

    $this->assertDatabaseHas('payment_orders', ['reservation_id' => $reservationId, 'amount_minor' => 15000]);
    $bookings->simulate($passenger, $reservationId, 'approved');
    $bookings->simulate($passenger, $reservationId, 'approved');
    $this->assertDatabaseCount('sales', 1);
    $this->assertDatabaseCount('payment_events', 1);
});

test('an expired web hold can be sold in cash and a late payment leaves the new sale intact', function () {
    $this->seed(PilotCatalogSeeder::class);
    $departure = transportDeparture();
    $bookings = app(ManageBookings::class);
    $seatId = array_key_first($bookings->availableSeats($departure->id));
    $passenger = User::factory()->create();
    $webId = $bookings->book($passenger, $departure->id, [$seatId], (string) Str::uuid());
    $this->travel(6)->minutes();
    $cashId = $bookings->book(transportSecretary(), $departure->id, [$seatId], (string) Str::uuid(), true);
    $bookings->simulate($passenger, $webId, 'approved');

    $this->assertDatabaseHas('reservation_seats', ['departure_seat_id' => $seatId, 'reservation_id' => $cashId]);
    $this->assertDatabaseHas('payment_orders', ['reservation_id' => $webId, 'status' => 'late']);
    $this->assertDatabaseCount('sales', 1);
});

test('the company can cancel and rebook a paid reservation while preserving the sale', function () {
    $this->seed(PilotCatalogSeeder::class);
    $original = transportDeparture();
    $replacement = transportDeparture('R2');
    $secretary = transportSecretary();
    $bookings = app(ManageBookings::class);
    $originalSeat = array_key_first($bookings->availableSeats($original->id));
    $newSeat = array_key_first($bookings->availableSeats($replacement->id));
    $reservationId = $bookings->book($secretary, $original->id, [$originalSeat], (string) Str::uuid(), true);
    $receipt = DB::table('sales')->where('reservation_id', $reservationId)->value('receipt_reference');

    $bookings->cancelDeparture($secretary, $original->id, 'Vehículo fuera de operación');
    $this->assertDatabaseHas('reservations', ['id' => $reservationId, 'status' => 'pending_reschedule']);
    $this->assertDatabaseMissing('reservation_seats', ['reservation_id' => $reservationId]);

    $bookings->reschedule($secretary, $reservationId, $replacement->id, [$newSeat]);
    $this->assertDatabaseHas('reservation_seats', ['departure_seat_id' => $newSeat, 'reservation_id' => $reservationId]);
    $this->assertDatabaseHas('reservation_changes', ['from_departure_id' => $original->id, 'to_departure_id' => $replacement->id, 'actor_id' => $secretary->id]);
    $this->assertDatabaseHas('sales', ['reservation_id' => $reservationId, 'receipt_reference' => $receipt]);
    $this->assertDatabaseCount('sales', 1);

    Livewire::actingAs($secretary)->test(Office::class, ['section' => 'reportes'])->assertSee('1 venta(s)');
});

test('a passenger cannot simulate another passenger payment', function () {
    $this->seed(PilotCatalogSeeder::class);
    $departure = transportDeparture();
    $bookings = app(ManageBookings::class);
    $seat = array_key_first($bookings->availableSeats($departure->id));
    $reservationId = $bookings->book(User::factory()->create(), $departure->id, [$seat], (string) Str::uuid());

    Livewire::actingAs(User::factory()->create())->test(Departures::class)
        ->call('simulate', $reservationId, 'approved')->assertStatus(404);
    $this->assertDatabaseCount('sales', 0);
});

test('a rejected simulated payment releases its seats without generating a sale', function () {
    $this->seed(PilotCatalogSeeder::class);
    $departure = transportDeparture();
    $bookings = app(ManageBookings::class);
    $passenger = User::factory()->create();
    $seat = array_key_first($bookings->availableSeats($departure->id));
    $reservationId = $bookings->book($passenger, $departure->id, [$seat], (string) Str::uuid());

    $bookings->simulate($passenger, $reservationId, 'rejected');

    expect($bookings->availableSeats($departure->id))->toHaveKey($seat);
    $this->assertDatabaseHas('payment_orders', ['reservation_id' => $reservationId, 'status' => 'rejected']);
    $this->assertDatabaseCount('sales', 0);
});

test('the scheduler releases a due hold before any other passenger attempts to book', function () {
    $this->seed(PilotCatalogSeeder::class);
    $departure = transportDeparture();
    $bookings = app(ManageBookings::class);
    $passenger = User::factory()->create();
    $seat = array_key_first($bookings->availableSeats($departure->id));
    $reservationId = $bookings->book($passenger, $departure->id, [$seat], (string) Str::uuid());

    $this->travel(5)->minutes();
    $this->artisan('transport:expire-holds')->assertSuccessful();

    $this->assertDatabaseHas('reservations', ['id' => $reservationId, 'status' => 'expired']);
    $this->assertDatabaseMissing('reservation_seats', ['reservation_id' => $reservationId]);
});

test('the public component can book and only the owner or office can open the receipt', function () {
    $this->withoutVite();
    $this->seed(PilotCatalogSeeder::class);
    $departure = transportDeparture();
    $passenger = User::factory()->create();
    $seat = array_key_first(app(ManageBookings::class)->availableSeats($departure->id));

    Livewire::actingAs($passenger)->test(Departures::class)
        ->set('departureId', $departure->id)
        ->set('seatIds', [(string) $seat])
        ->call('reserve')->assertHasNoErrors();

    $reservationId = DB::table('reservations')->where('user_id', $passenger->id)->value('id');
    app(ManageBookings::class)->simulate($passenger, $reservationId, 'approved');
    $receipt = DB::table('sales')->where('reservation_id', $reservationId)->value('receipt_reference');

    $this->actingAs($passenger)->get(route('transport.receipts.show', $receipt))->assertOk()->assertSee('Documento no fiscal');
    $this->actingAs(User::factory()->create())->get(route('transport.receipts.show', $receipt))->assertNotFound();
    $this->actingAs(transportSecretary())->get(route('transport.receipts.show', $receipt))->assertOk();
});

test('secretary can schedule and change a decimal fare for future sales only', function () {
    $this->seed(PilotCatalogSeeder::class);
    $departure = transportDeparture();
    $secretary = transportSecretary();
    $bookings = app(ManageBookings::class);
    $seat = array_key_first($bookings->availableSeats($departure->id));
    $originalSale = $bookings->book($secretary, $departure->id, [$seat], (string) Str::uuid(), true);

    Livewire::actingAs($secretary)->test(Office::class)
        ->set('departureId', $departure->id)->set('newFare', '155,50')
        ->call('updateFare')->assertHasNoErrors();

    $this->assertDatabaseHas('departures', ['id' => $departure->id, 'fare_minor' => 15550]);
    $this->assertDatabaseHas('sales', ['reservation_id' => $originalSale, 'total_minor' => 15000]);
});

test('an office hold can be collected in cash only once', function () {
    $this->seed(PilotCatalogSeeder::class);
    $departure = transportDeparture();
    $bookings = app(ManageBookings::class);
    $seat = array_key_first($bookings->availableSeats($departure->id));
    $secretary = transportSecretary();
    $reference = (string) Str::uuid();
    $reservationId = $bookings->book($secretary, $departure->id, [$seat], $reference, officeHold: true);
    $this->assertDatabaseCount('payment_orders', 0);
    $this->assertDatabaseCount('sales', 0);

    $receipt = $bookings->collectCash($secretary, $reference);
    expect($bookings->collectCash($secretary, $reference))->toBe($receipt);
    $this->assertDatabaseHas('sales', ['reservation_id' => $reservationId, 'payment_method' => 'cash']);
    $this->assertDatabaseCount('sales', 1);
});

test('vehicle seats are generated automatically with a short unique brand and model prefix', function () {
    $catalog = app(ManageCatalog::class);
    $first = $catalog->saveVehicle(null, 'R-101', 'Toyota', 'Hiace', 7);
    $second = $catalog->saveVehicle(null, 'R-102', 'Toyota', 'Hiace', 8);

    expect($first->seat_prefix)->toBe('TOHI01')
        ->and($second->seat_prefix)->toBe('TOHI02')
        ->and($first->seats()->count())->toBe(7)
        ->and($first->seats()->orderBy('code')->first()->code)->toBe('TOHI01-01')
        ->and($second->seats()->orderByDesc('code')->first()->code)->toBe('TOHI02-08');
});

test('vehicle identity and capacity are editable before it has departures', function () {
    $catalog = app(ManageCatalog::class);
    $vehicle = $catalog->saveVehicle(null, 'R-201', 'Toyota', 'Hiace', 7);

    $updated = $catalog->saveVehicle($vehicle->id, 'R-202', 'Nissan', 'Civilian', 9);

    expect($updated->code)->toBe('R-202')
        ->and($updated->brand)->toBe('Nissan')
        ->and($updated->passenger_capacity)->toBe(9)
        ->and($updated->seat_prefix)->toBe($vehicle->seat_prefix)
        ->and($updated->seats()->count())->toBe(9);
});

test('vehicle capacity cannot be changed after departures exist', function () {
    $this->seed(PilotCatalogSeeder::class);
    $departure = transportDeparture();
    $catalog = app(ManageCatalog::class);

    expect(fn () => $catalog->saveVehicle($departure->vehicle_id, 'R-Updated', 'Toyota', 'Hiace', 8))
        ->toThrow(ValidationException::class);

    expect($departure->vehicle->seats()->count())->toBe(7);
    $this->assertDatabaseHas('vehicles', ['id' => $departure->vehicle_id, 'code' => 'R1']);
});

test('the secretary vehicle form creates automatic seats and loads existing vehicle details for editing', function () {
    $secretary = transportSecretary();

    Livewire::actingAs($secretary)->test(Office::class)
        ->set('vehicleCode', 'R-301')
        ->set('vehicleBrand', 'Toyota')
        ->set('vehicleModel', 'Hiace')
        ->set('passengerCapacity', 7)
        ->call('saveVehicle')
        ->assertHasNoErrors()
        ->assertSee('TOHI01');

    $vehicle = Vehicle::query()->where('code', 'R-301')->firstOrFail();
    Livewire::actingAs($secretary)->test(Office::class)
        ->set('editVehicleId', $vehicle->id)
        ->assertSet('vehicleBrand', 'Toyota')
        ->assertSet('vehicleModel', 'Hiace')
        ->assertSet('passengerCapacity', 7)
        ->set('vehicleModel', 'Coaster')
        ->call('saveVehicle')
        ->assertHasNoErrors();

    expect($vehicle->fresh()->model)->toBe('Coaster')
        ->and($vehicle->fresh()->seat_prefix)->toBe('TOHI01');
});
