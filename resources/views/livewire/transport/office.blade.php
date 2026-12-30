<div class="office mx-auto min-w-0 max-w-6xl space-y-6">
    <nav class="office-tabs lg:hidden" aria-label="Atención en secretaría">
        @foreach (['inicio' => 'Inicio', 'ventas' => 'Vender', 'reservas' => 'Cobrar', 'cambios' => 'Cambiar pasaje'] as $key => $label)
            <a href="{{ route('transport.office', ['vista' => $key]) }}" @if ($section === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <header class="office-header flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-semibold tracking-tight">{{ $this::SECTIONS[$section][0] }}</h1>
            @if ($section === 'inicio')
                <p class="mt-1 text-sm text-zinc-600">{{ now('America/La_Paz')->locale('es')->isoFormat('D [de] MMMM [de] YYYY') }}</p>
            @endif
        </div>
        @if ($section === 'inicio')
            <flux:button variant="primary" icon="ticket" :href="route('transport.office', ['vista' => 'ventas'])">Vender pasaje</flux:button>
        @endif
    </header>

    @if (session('transport_status'))
        <p class="flex items-start gap-3 rounded-lg border border-blue-200 bg-blue-50 p-4 text-blue-950" role="status">
            <flux:icon.check-circle class="size-5 shrink-0" aria-hidden="true" />
            <span>{{ session('transport_status') }}</span>
        </p>
    @endif
    @if (session('transport_receipt'))
        <a class="underline" href="{{ route('transport.receipts.show', session('transport_receipt')) }}">Abrir comprobante interno</a>
    @endif
    @if ($errors->any())
        <ul role="alert" class="list-disc space-y-1 rounded-lg border border-red-200 bg-red-50 p-4 ps-9 text-red-900">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif
    @if ($section === 'inicio')
        <div class="grid items-start gap-6 xl:grid-cols-[1fr_18rem]">
            <section class="sheet">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2>Próximas salidas</h2>
                    <a class="office-link" href="{{ route('transport.office', ['vista' => 'salidas']) }}">Programar salida</a>
                </div>
                @if ($departures->isNotEmpty())
                    <div class="overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700" role="region" aria-label="Tabla de próximas salidas" tabindex="0">
                        <table class="office-table">
                            <thead>
                                <tr>
                                    <th scope="col">Fecha y hora</th>
                                    <th scope="col">Ruta y vehículo</th>
                                    <th scope="col" class="hidden text-right sm:table-cell">Tarifa</th>
                                    <th scope="col"><span class="sr-only">Acciones</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($departures->take(10) as $trip)
                                    @php($localTime = $trip->departs_at->setTimezone('America/La_Paz'))
                                    <tr wire:key="trip-{{ $trip->id }}">
                                        <td class="whitespace-nowrap">
                                            <time datetime="{{ $localTime->toIso8601String() }}">
                                                <strong class="block tabular-nums">{{ $localTime->format('H:i') }}</strong>
                                                <span class="muted">{{ $localTime->locale('es')->isoFormat('D MMM') }}</span>
                                            </time>
                                        </td>
                                        <td class="min-w-24">
                                            <strong>{{ $trip->route->origin->name }} → {{ $trip->route->destination->name }}</strong>
                                            <p class="muted">{{ $trip->vehicle->brand }} {{ $trip->vehicle->model }} · {{ $trip->vehicle->code }}</p>
                                            <p class="muted sm:hidden">Bs {{ number_format($trip->fare_minor / 100, 2, ',', '.') }}</p>
                                        </td>
                                        <td class="hidden whitespace-nowrap text-right tabular-nums sm:table-cell">Bs {{ number_format($trip->fare_minor / 100, 2, ',', '.') }}</td>
                                        <td class="text-right">
                                            <flux:button size="sm" :href="route('transport.office', ['vista' => 'ventas', 'salida' => $trip->id])" :aria-label="'Vender pasaje para la salida '.$localTime->format('d/m H:i').' de '.$trip->route->origin->name.' a '.$trip->route->destination->name">Vender</flux:button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="muted py-4">No hay salidas próximas. Usa «Programar salida» para agregar un viaje.</p>
                @endif
            </section>
            <aside class="sheet">
                <h2>Seguimiento</h2>
                <a class="trip-summary" href="{{ route('transport.office', ['vista' => 'cambios']) }}">Por reprogramar <strong>{{ $pendingCount }}</strong></a>
                <a class="trip-summary" href="{{ route('transport.office', ['vista' => 'vehiculos']) }}">Vehículos activos <strong>{{ $vehicles->where('is_active', true)->count() }}</strong></a>
                <a class="office-link block" href="{{ route('transport.office', ['vista' => 'reservas']) }}">Cobrar una reserva</a>
            </aside>
        </div>
    @elseif ($section === 'rutas')
        <div class="office-grid">
            <section class="sheet">
                <h2>Localidades</h2>
            <form wire:submit="addLocality" class="space-y-2">
                <flux:select wire:model.live="localityId" label="Crear o editar localidad">
                    <option value="">Nueva localidad</option>
                    @foreach ($localities as $item) <option value="{{ $item->id }}">{{ $item->name }}</option> @endforeach
                </flux:select>
                <flux:input wire:model="locality" label="Localidad" required />
                <flux:button type="submit">Guardar localidad</flux:button>
            </form>
            </section>
            <section class="sheet">
                <h2>Rutas</h2>
            <form wire:submit="addRoute" class="space-y-2">
                <flux:select wire:model="originId" label="Origen" required>
                    <option value="">Elige el origen</option>
                    @foreach ($localities as $item) <option value="{{ $item->id }}">{{ $item->name }}</option> @endforeach
                </flux:select>
                <flux:select wire:model="destinationId" label="Destino" required>
                    <option value="">Elige el destino</option>
                    @foreach ($localities as $item) <option value="{{ $item->id }}">{{ $item->name }}</option> @endforeach
                </flux:select>
                <flux:button type="submit">Agregar ruta</flux:button>
            </form>
            <ul class="space-y-1">
                @foreach ($routes as $route)
                    <li class="flex flex-wrap items-center justify-between gap-2">
                        <span>{{ $route->origin->name }} → {{ $route->destination->name }}</span>
                        <flux:button size="sm" wire:click="toggleRoute({{ $route->id }})">{{ $route->is_active ? 'Desactivar' : 'Habilitar' }}</flux:button>
                    </li>
                @endforeach
            </ul>
            </section>
        </div>
    @elseif ($section === 'vehiculos')
        <div class="office-grid">
            <section class="sheet">
            <div class="office-segments" role="group" aria-label="Modo de formulario de vehículos">
                <button type="button" wire:click="startVehicleCreation" @disabled($vehicleFormMode === 'create') aria-pressed="{{ $vehicleFormMode === 'create' ? 'true' : 'false' }}">
                    Nuevo vehículo
                </button>
                <button type="button" wire:click="startVehicleEditing" @disabled($vehicleFormMode === 'edit') aria-pressed="{{ $vehicleFormMode === 'edit' ? 'true' : 'false' }}">
                    Editar vehículo
                </button>
            </div>

            <form wire:submit="saveVehicle" class="space-y-4">
                @if ($vehicleFormMode === 'edit')
                    <flux:select wire:model.live="editVehicleId" label="Vehículo" required>
                        <option value="">Selecciona un vehículo</option>
                        @foreach ($vehicles as $vehicle)
                            <option value="{{ $vehicle->id }}">{{ $vehicle->brand }} {{ $vehicle->model }} · {{ $vehicle->code }}</option>
                        @endforeach
                    </flux:select>
                @endif

                @if ($vehicleFormMode === 'create' || $editVehicleId)
                <div class="grid gap-3 sm:grid-cols-2">
                    <flux:input wire:model="vehicleCode" label="Placa o identificador" placeholder="Ej. ABC-123" required />
                    <flux:input type="number" min="1" max="80" wire:model="passengerCapacity" label="Asientos para pasajeros" :disabled="isset($editingVehicleHasDepartures[$editVehicleId])" required />
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <flux:field>
                        <flux:label>Marca</flux:label>
                        <flux:input wire:model.live.debounce.250ms="vehicleBrand" list="vehicle-make-suggestions" placeholder="Ej. Toyota" required />
                        <datalist id="vehicle-make-suggestions">
                            @foreach ($vehicleMakes as $make)
                                <option value="{{ $make }}"></option>
                            @endforeach
                        </datalist>
                        <flux:error name="vehicleBrand" />
                    </flux:field>
                    <flux:field>
                        <flux:label>Modelo</flux:label>
                        <flux:input wire:model="vehicleModel" list="vehicle-model-suggestions" placeholder="Ej. Hiace" required />
                        <datalist id="vehicle-model-suggestions">
                            @foreach ($vehicleModelSuggestions as $suggestion)
                                <option value="{{ $suggestion }}"></option>
                            @endforeach
                        </datalist>
                        <flux:error name="vehicleModel" />
                    </flux:field>
                </div>
                <details class="office-disclosure" wire:key="driver-{{ $editVehicleId ?? 'new' }}" @if ($driverName || $driverDocumentNumber || $driverPhone) open @endif>
                    <summary>Datos del conductor (opcional)</summary>
                    <div class="my-2 grid gap-3 sm:grid-cols-2">
                        <flux:input wire:model="driverName" label="Nombre del conductor" autocomplete="off" />
                        <flux:input wire:model="driverDocumentNumber" label="Carnet de identidad" autocomplete="off" />
                        <flux:input wire:model="driverPhone" label="Número de teléfono" type="tel" autocomplete="off" />
                    </div>
                </details>

                @if (isset($editingVehicleHasDepartures[$editVehicleId]))
                    <p class="muted">La cantidad de asientos queda fija porque el vehículo ya tiene salidas.</p>
                @endif

                <div class="flex flex-wrap gap-2">
                    <flux:button type="submit" variant="primary">{{ $vehicleFormMode === 'edit' ? 'Guardar cambios' : 'Crear vehículo' }}</flux:button>
                    @if ($vehicleFormMode === 'edit')
                        <flux:button type="button" wire:click="cancelVehicleEdit">Cancelar edición</flux:button>
                    @endif
                </div>
                @endif
            </form>
            </section>
            <section class="sheet">
                <h2>Flota registrada</h2>
                @forelse ($vehicles as $vehicle)
                    <article wire:key="office-vehicle-{{ $vehicle->id }}" class="flex flex-col gap-3 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-medium">{{ $vehicle->brand }} {{ $vehicle->model }}</span>
                                <flux:badge size="sm" color="{{ $vehicle->is_active ? 'green' : 'zinc' }}">{{ $vehicle->is_active ? 'Activo' : 'Inactivo' }}</flux:badge>
                            </div>
                            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $vehicle->code }} · {{ $vehicle->passenger_capacity }} asientos</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <flux:button size="sm" x-on:click="window.scrollTo(0, 0)" wire:click="editVehicle({{ $vehicle->id }})">Editar</flux:button>
                            <flux:button size="sm" wire:click="toggleVehicle({{ $vehicle->id }})">{{ $vehicle->is_active ? 'Desactivar' : 'Habilitar' }}</flux:button>
                        </div>
                    </article>
                @empty
                    <p class="rounded-xl border border-dashed border-zinc-300 px-3 py-5 text-center text-sm text-zinc-500 dark:border-zinc-700 dark:text-zinc-400">Todavía no hay vehículos registrados.</p>
                @endforelse
            </section>
        </div>
    @elseif ($section === 'reservas')
        <form wire:submit="collectCash" class="sheet max-w-xl">
            <flux:input wire:model="reservationReference" label="Código de reserva" description="Pega el código que se generó al apartar los asientos." required />
            <flux:button type="submit" variant="primary" wire:confirm="¿Recibiste el efectivo de esta reserva?">Cobrar en efectivo</flux:button>
        </form>
    @elseif ($section === 'reportes')
        <section class="sheet">
            <h2>Ventas en efectivo por salida</h2>
        <form wire:submit="applyReportFilters" class="grid items-end gap-2 sm:grid-cols-2">
            <flux:input type="date" wire:model="reportFrom" label="Desde" required />
            <flux:input type="date" wire:model="reportTo" label="Hasta" required />
            <details class="office-disclosure sm:col-span-2" @if ($reportRouteId || $reportDepartureId) open @endif>
                <summary>Filtrar por ruta o salida</summary>
                <div class="my-2 grid gap-3 sm:grid-cols-2">
                    <flux:select wire:model="reportRouteId" label="Ruta">
                        <option value="">Todas</option>
                        @foreach ($routes as $route)
                            <option value="{{ $route->id }}">{{ $route->origin->name }} → {{ $route->destination->name }}</option>
                        @endforeach
                    </flux:select>
                    <flux:select wire:model="reportDepartureId" label="Salida">
                        <option value="">Todas</option>
                        @foreach ($reportDepartures as $departure)
                            <option value="{{ $departure->id }}">{{ $departure->route->origin->name }} → {{ $departure->route->destination->name }} · {{ $departure->departs_at->setTimezone('America/La_Paz')->format('d/m/Y H:i') }}</option>
                        @endforeach
                    </flux:select>
                </div>
            </details>
            <div><flux:button type="submit" variant="primary">Ver ventas</flux:button></div>
        </form>
            <div class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($report as $row)
                    <div class="flex flex-wrap justify-between gap-3 py-4" wire:key="report-{{ $row->departure_id }}-{{ $row->currency }}">
                        <span>Salida #{{ $row->departure_id }} · {{ $row->sales_count }} venta(s)</span>
                        <strong>{{ $row->currency }} {{ number_format($row->gross_minor / 100, 2, ',', '.') }}</strong>
                    </div>
                @empty
                    <p class="muted">Sin ventas en el periodo seleccionado.</p>
                @endforelse
            </div>
        </section>
    @else
        <div class="office-grid">
            @if ($section === 'salidas')
                <section class="sheet">
                    <h2>Programar salida</h2>
            <form wire:submit="schedule" class="space-y-3">
                <flux:select wire:model="routeId" label="Ruta" required>
                    <option value="">Elige la ruta</option>
                    @foreach ($routes->where('is_active', true) as $route)
                        <option value="{{ $route->id }}">{{ $route->origin->name }} → {{ $route->destination->name }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="vehicleId" label="Vehículo" required>
                    <option value="">Elige el vehículo</option>
                    @foreach ($vehicles->where('is_active', true) as $vehicle)
                        <option value="{{ $vehicle->id }}">{{ $vehicle->brand }} {{ $vehicle->model }} · {{ $vehicle->code }}</option>
                    @endforeach
                </flux:select>
                <div class="grid gap-3 sm:grid-cols-2">
                    <flux:input type="datetime-local" wire:model="departsAt" label="Fecha y hora de Bolivia" required />
                    <flux:input inputmode="decimal" wire:model="fare" label="Precio por asiento (Bs)" required />
                </div>
                <flux:button type="submit" variant="primary">Programar salida</flux:button>
            </form>
                </section>
            @endif
            <section class="sheet">
                <h2>{{ ['ventas' => 'Viaje y asientos', 'cambios' => 'Elegir otro viaje', 'salidas' => 'Cambiar precio o cancelar'][$section] }}</h2>
        <flux:select wire:model.live="departureId" label="Salida">
            <option value="">Elige una salida</option>
            @foreach ($departures as $departure)
                <option value="{{ $departure->id }}">#{{ $departure->id }} · {{ $departure->route->origin->name }} → {{ $departure->route->destination->name }} · {{ $departure->departs_at->setTimezone('America/La_Paz')->format('d/m H:i') }} · {{ $departure->vehicle->brand }} {{ $departure->vehicle->model }} · {{ $departure->vehicle->code }}</option>
            @endforeach
        </flux:select>
                @if ($section === 'salidas')
                    @if ($departureId)
        <form wire:submit="updateFare" class="space-y-2">
            <flux:input inputmode="decimal" wire:model="newFare" label="Nueva tarifa para esta salida (Bs)" required />
            <flux:button type="submit">Actualizar tarifa</flux:button>
        </form>
                        <details class="border-t pt-4 dark:border-zinc-700">
                            <summary class="mb-3 cursor-pointer font-medium text-red-700 dark:text-red-300">Cancelar salida</summary>
        <form wire:submit="cancelDeparture" class="space-y-2">
            <flux:textarea wire:model="cancellationReason" label="Motivo de cancelación de la salida" required />
            <flux:button type="submit" variant="danger" wire:confirm="¿Cancelar esta salida? Sus pasajes quedarán pendientes de reprogramar.">Cancelar salida</flux:button>
        </form>
                        </details>
                    @endif
                @elseif ($departureId && ($chosen = $departures->firstWhere('id', $departureId)))
                    <fieldset class="space-y-3">
                        <legend class="font-medium">Elige los asientos ({{ count($seats) }} disponibles)</legend>
                        <div class="grid grid-cols-[repeat(auto-fit,minmax(7rem,1fr))] gap-2">
                            @forelse ($seats as $id => $code)
                                <label class="seat-choice" wire:key="office-seat-{{ $departureId }}-{{ $id }}">
                                    <input type="checkbox" wire:model.live="seatIds" value="{{ $id }}"> {{ $code }}
                                </label>
                            @empty
                                <p class="muted col-span-full">Sin asientos libres. Elige otra salida.</p>
                            @endforelse
                        </div>
                    </fieldset>
                @endif
            </section>
            @if ($section === 'ventas')
                <section class="sheet">
                    <h2>Resumen de venta</h2>
                    @if (isset($chosen))
                        <div class="flex items-center justify-between gap-2">
                            <span>{{ count($seatIds) }} × Bs {{ number_format($chosen->fare_minor / 100, 2, ',', '.') }}</span>
                            <strong class="text-2xl tabular-nums">Bs {{ number_format(count($seatIds) * $chosen->fare_minor / 100, 2, ',', '.') }}</strong>
                        </div>
                        <div class="flex flex-wrap gap-3">
                            <flux:button variant="primary" wire:click="sellCash" wire:confirm="¿Recibiste el importe total en efectivo?" :disabled="! $seatIds" wire:loading.attr="disabled">Vender en efectivo</flux:button>
                            <flux:button wire:click="holdOffice" :disabled="! $seatIds" wire:loading.attr="disabled">Reservar por 5 minutos</flux:button>
                        </div>
                    @else
                        <p class="muted">Elige una salida y los asientos para ver el total.</p>
                    @endif
                    @if ($reservationReference)
                        <form wire:submit="collectCash" class="space-y-3 border-t pt-4">
                            <flux:input wire:model="reservationReference" label="Referencia de la reserva" readonly />
                            <flux:button type="submit" wire:confirm="¿Recibiste el efectivo de esta reserva?">Cobrar reserva en efectivo</flux:button>
                        </form>
                    @endif
                </section>
            @elseif ($section === 'cambios')
                <section class="sheet">
                    <h2>Pasaje a reprogramar</h2>
        <form wire:submit="reschedule" class="space-y-2">
            <flux:input wire:model="reservationReference" label="Código de reserva" required />
            <flux:button type="submit" variant="primary" :disabled="! $departureId || ! $seatIds">Confirmar cambio</flux:button>
        </form>
        @if ($pending->isNotEmpty())
            <h3 class="font-medium">Pasajes pendientes de reprogramación</h3>
            <ul class="space-y-1">
                @foreach ($pending as $reservation)
                    <li class="flex flex-wrap items-center justify-between gap-2 border-t border-blue-100 py-2" wire:key="pending-{{ $reservation->id }}">
                        <span class="min-w-0 break-all text-sm">{{ $reservation->reference }} · {{ $reservation->seat_count }} asiento(s)</span>
                        <flux:button type="button" size="sm" wire:click="$set('reservationReference', '{{ $reservation->reference }}')">Usar código</flux:button>
                    </li>
                @endforeach
            </ul>
        @endif
                </section>
            @endif
        </div>
    @endif
</div>
