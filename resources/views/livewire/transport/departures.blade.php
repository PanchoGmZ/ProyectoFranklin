<div class="space-y-8">
    @if ($viewMode === 'search')
        <section class="grid gap-6 rounded-3xl bg-blue-900 p-6 text-white shadow-sm sm:p-8 lg:grid-cols-[1.1fr_.9fr] lg:items-center lg:p-10" aria-labelledby="booking-title">
            <div class="max-w-xl">
                <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-xs font-semibold tracking-wide text-blue-50 ring-1 ring-inset ring-white/15">
                    <span class="size-2 rounded-full bg-yellow-300" aria-hidden="true"></span>
                    TARIJA ↔ COTAGAITA
                </p>
                <h1 id="booking-title" class="mt-5 text-3xl font-bold tracking-tight sm:text-4xl">Tu próximo viaje, más fácil.</h1>
                <p class="mt-3 max-w-lg text-sm leading-6 text-blue-100 sm:text-base">Encuentra una salida, revisa los asientos disponibles y prepara tu reserva en pocos pasos.</p>
                <div class="mt-6 flex flex-wrap gap-x-5 gap-y-2 text-sm font-medium text-blue-50">
                    <span class="inline-flex items-center gap-2"><span class="size-1.5 rounded-full bg-yellow-300" aria-hidden="true"></span>Dos rutas en el piloto</span>
                    <span class="inline-flex items-center gap-2"><span class="size-1.5 rounded-full bg-yellow-300" aria-hidden="true"></span>Tarifa visible antes de reservar</span>
                </div>
            </div>

            <form id="buscar-salida" class="scroll-mt-5 rounded-2xl bg-white p-5 text-zinc-900 shadow-lg sm:p-6" aria-label="Buscar salidas">
                <div class="mb-5">
                    <h2 class="text-lg font-bold text-blue-950">Busca tu salida</h2>
                    <p class="mt-1 text-sm text-zinc-600">Filtra por ruta y fecha de viaje.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label for="routeId" class="grid gap-1.5 text-sm font-semibold text-zinc-800 sm:col-span-2">
                        Ruta
                        <select id="routeId" wire:model.live="routeId" class="min-h-12 w-full rounded-xl border border-zinc-300 bg-white px-3 text-base font-normal text-zinc-900 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-700/20">
                            <option value="">Todas las rutas</option>
                            @foreach ($routes as $route)
                                <option value="{{ $route->id }}">{{ $route->origin->name }} → {{ $route->destination->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label for="travelDate" class="grid gap-1.5 text-sm font-semibold text-zinc-800 sm:col-span-2">
                        Fecha de salida <span class="font-normal text-zinc-500">(opcional)</span>
                        <input id="travelDate" type="date" min="{{ now('America/La_Paz')->format('Y-m-d') }}" wire:model.live="travelDate" class="min-h-12 w-full rounded-xl border border-zinc-300 bg-white px-3 text-base font-normal text-zinc-900 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-700/20">
                    </label>
                </div>
                @if ($routeId || $travelDate)
                    <button type="button" wire:click="clearFilters" class="mt-4 min-h-11 rounded-lg px-2 text-sm font-semibold text-blue-800 underline decoration-blue-300 underline-offset-4 hover:text-blue-950 focus-visible:outline-2 focus-visible:outline-blue-700">Limpiar búsqueda</button>
                @endif
            </form>
        </section>

        @if (session('transport_status'))
            <div role="status" class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-900">{{ session('transport_status') }}</div>
        @endif

        <section class="space-y-4" aria-labelledby="departures-title">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-sm font-semibold text-blue-800">Próximos viajes</p>
                    <h2 id="departures-title" class="mt-1 text-2xl font-bold tracking-tight text-blue-950">Elige la salida que te conviene</h2>
                </div>
                <p class="text-sm text-zinc-600">{{ $departures->count() }} {{ $departures->count() === 1 ? 'salida encontrada' : 'salidas encontradas' }}</p>
            </div>

            @if ($departures->isEmpty())
                <div class="rounded-2xl border border-dashed border-blue-200 bg-white px-5 py-10 text-center">
                    <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-blue-50 text-blue-800" aria-hidden="true">
                        <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 0 1 1 1v14H4V6a1 1 0 0 1 1-1Z"/><path stroke-linecap="round" d="m9 16 2 2 4-4"/></svg>
                    </span>
                    <h3 class="mt-4 font-bold text-blue-950">No encontramos salidas con esos filtros</h3>
                    <p class="mx-auto mt-1 max-w-md text-sm leading-6 text-zinc-600">Prueba otra fecha o revisa todas las rutas. La empresa puede agregar vehículos cuando hay más demanda.</p>
                    <button type="button" wire:click="clearFilters" class="mt-4 inline-flex min-h-11 items-center rounded-lg bg-blue-800 px-4 text-sm font-semibold text-white hover:bg-blue-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Ver próximas salidas</button>
                </div>
            @else
                <div class="grid gap-3 lg:grid-cols-2">
                    @foreach ($departures as $departure)
                        @php($isSelected = (int) $departureId === (int) $departure->id)
                        <article wire:key="departure-{{ $departure->id }}" @class([
                            'rounded-2xl border bg-white p-4 transition-colors sm:p-5',
                            'border-blue-700 ring-2 ring-blue-700/15' => $isSelected,
                            'border-blue-100 hover:border-blue-300' => ! $isSelected,
                        ])>
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-lg font-bold text-blue-950">
                                        <span>{{ $departure->route->origin->name }}</span>
                                        <span class="text-blue-500" aria-hidden="true">→</span>
                                        <span>{{ $departure->route->destination->name }}</span>
                                    </div>
                                    <p class="mt-2 text-sm font-semibold text-zinc-800">
                                        {{ $departure->departs_at->setTimezone('America/La_Paz')->format('d/m/Y') }}
                                        <span class="mx-1 text-zinc-400" aria-hidden="true">·</span>
                                        {{ $departure->departs_at->setTimezone('America/La_Paz')->format('H:i') }}
                                    </p>
                                    <p class="mt-1 text-sm text-zinc-600">
                                        {{ trim(($departure->vehicle->brand ?? '').' '.($departure->vehicle->model ?? '')) ?: 'Vehículo de la empresa' }}
                                        @if ($departure->vehicle->code)
                                            <span class="text-zinc-400">·</span> {{ $departure->vehicle->code }}
                                        @endif
                                    </p>
                                </div>
                                <div class="flex items-center justify-between gap-4 border-t border-zinc-100 pt-3 sm:min-w-36 sm:flex-col sm:items-end sm:border-0 sm:pt-0">
                                    <p class="text-lg font-bold text-blue-950">Bs {{ number_format($departure->fare_minor / 100, 2, ',', '.') }} <span class="text-xs font-medium text-zinc-500">por persona</span></p>
                                    <button type="button" wire:click="selectDeparture({{ $departure->id }})" aria-pressed="{{ $isSelected ? 'true' : 'false' }}" class="inline-flex min-h-11 items-center justify-center rounded-xl px-4 text-sm font-bold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800 {{ $isSelected ? 'bg-blue-50 text-blue-900 ring-1 ring-blue-200' : 'bg-blue-800 text-white hover:bg-blue-900' }}">
                                        {{ $isSelected ? 'Salida elegida' : 'Ver asientos' }}
                                    </button>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        @php($selectedDeparture = $departures->firstWhere('id', $departureId))
        @if ($selectedDeparture)
            <section id="asientos" class="scroll-mt-6 rounded-3xl border border-blue-100 bg-white p-5 shadow-sm sm:p-7" aria-labelledby="seats-title">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-blue-100 pb-5">
                    <div>
                        <p class="text-sm font-semibold text-blue-800">Siguiente paso</p>
                        <h2 id="seats-title" class="mt-1 text-2xl font-bold text-blue-950">Elige tus asientos</h2>
                        <p class="mt-2 text-sm text-zinc-600">{{ $selectedDeparture->route->origin->name }} → {{ $selectedDeparture->route->destination->name }} · {{ $selectedDeparture->departs_at->setTimezone('America/La_Paz')->format('d/m/Y, H:i') }}</p>
                    </div>
                    <span class="rounded-full bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-900">{{ $selectedDeparture->vehicle->passenger_capacity }} lugares para pasajeros</span>
                </div>

                <div class="grid gap-6 pt-5 lg:grid-cols-[1fr_18rem]">
                    <div>
                        <fieldset>
                            <legend class="text-sm font-semibold text-zinc-800">Asientos disponibles <span class="font-normal text-zinc-500">(puedes elegir más de uno)</span></legend>
                            <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3 xl:grid-cols-4">
                                @forelse ($seats as $id => $code)
                                    <label wire:key="seat-{{ $id }}" class="seat-choice min-h-14 rounded-xl border border-blue-200 px-3 py-2 hover:bg-blue-50 has-checked:border-blue-700 has-checked:bg-blue-50 has-checked:text-blue-950">
                                        <input type="checkbox" wire:model.live="seatIds" value="{{ $id }}" @disabled(! $simulatorEnabled || (count($seatIds) >= (int) $selectedDeparture->vehicle->passenger_capacity && ! in_array((string) $id, array_map('strval', $seatIds), true)))>
                                        <span>{{ $code }}</span>
                                    </label>
                                @empty
                                    <p class="col-span-full rounded-xl bg-zinc-50 p-4 text-sm text-zinc-600">Ya no quedan asientos disponibles en esta salida. Elige otra fecha o salida.</p>
                                @endforelse
                            </div>
                        </fieldset>
                        @if ($simulatorEnabled && $seats)
                            <p class="mt-3 text-xs leading-5 text-zinc-500">El asiento se aparta únicamente al completar el paso siguiente. La disponibilidad puede cambiar mientras eliges.</p>
                        @endif
                    </div>

                    <aside class="h-fit rounded-2xl bg-blue-50/70 p-4 sm:p-5" aria-label="Resumen de reserva">
                        <h3 class="font-bold text-blue-950">Resumen del viaje</h3>
                        <dl class="mt-4 space-y-3 text-sm">
                            <div class="flex justify-between gap-3"><dt class="text-zinc-600">Pasajeros</dt><dd class="font-semibold text-zinc-900">{{ count($seatIds) }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-zinc-600">Precio por asiento</dt><dd class="font-semibold text-zinc-900">Bs {{ number_format($selectedDeparture->fare_minor / 100, 2, ',', '.') }}</dd></div>
                            <div class="flex items-center justify-between gap-3 border-t border-blue-200 pt-3"><dt class="font-bold text-blue-950">Total estimado</dt><dd class="text-lg font-extrabold text-blue-950">Bs {{ number_format(($selectedDeparture->fare_minor * count($seatIds)) / 100, 2, ',', '.') }}</dd></div>
                        </dl>

                        @error('seatIds') <p role="alert" class="mt-3 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
                        @error('booking') <p role="alert" class="mt-3 text-sm font-medium text-red-700">{{ $message }}</p> @enderror

                        <div class="mt-4">
                            @if (! auth()->check())
                                @if ($simulatorEnabled)
                                    <a href="{{ route('login') }}" class="inline-flex min-h-12 w-full items-center justify-center rounded-xl bg-blue-800 px-4 text-center text-sm font-bold text-white hover:bg-blue-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Inicia sesión para reservar</a>
                                    <p class="mt-2 text-center text-xs leading-5 text-zinc-600">Necesitas una cuenta para guardar tus reservas.</p>
                                @else
                                    <p class="rounded-xl border border-blue-200 bg-white p-3 text-sm leading-5 text-blue-950">Las reservas web estarán disponibles cuando se habilite el proveedor oficial de pagos.</p>
                                @endif
                            @else
                                @if (! auth()->user()->hasVerifiedEmail())
                                    <a href="{{ route('verification.notice') }}" class="inline-flex min-h-12 w-full items-center justify-center rounded-xl bg-blue-800 px-4 text-center text-sm font-bold text-white hover:bg-blue-900">Verifica tu correo para reservar</a>
                                @elseif (! $simulatorEnabled)
                                    <p class="rounded-xl border border-blue-200 bg-white p-3 text-sm leading-5 text-blue-950">Las reservas web estarán disponibles cuando se habilite el proveedor oficial de pagos.</p>
                                @elseif (count($seatIds) > 0)
                                    <button type="button" wire:click="reserve" wire:loading.attr="disabled" wire:target="reserve" class="inline-flex min-h-12 w-full items-center justify-center rounded-xl bg-blue-800 px-4 text-sm font-bold text-white hover:bg-blue-900 disabled:cursor-wait disabled:opacity-60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                                        <span wire:loading.remove wire:target="reserve">Apartar por 5 minutos</span>
                                        <span wire:loading wire:target="reserve">Apartando…</span>
                                    </button>
                                @else
                                    <button type="button" disabled class="inline-flex min-h-12 w-full items-center justify-center rounded-xl bg-blue-800 px-4 text-sm font-bold text-white opacity-50">Selecciona un asiento</button>
                                @endif
                            @endif
                        </div>

                        @if ($simulatorEnabled)
                            <p class="mt-3 text-center text-xs leading-5 text-zinc-500">Ambiente de prueba: el pago QR real todavía no está conectado.</p>
                        @endif
                    </aside>
                </div>
            </section>
        @endif

        <section class="grid gap-3 sm:grid-cols-3" aria-label="Cómo funciona">
            <article class="rounded-2xl border border-blue-100 bg-white p-4">
                <span class="flex size-9 items-center justify-center rounded-xl bg-blue-50 text-sm font-extrabold text-blue-800">1</span>
                <h2 class="mt-3 text-sm font-bold text-blue-950">Busca una salida</h2>
                <p class="mt-1 text-sm leading-5 text-zinc-600">Filtra por ruta y fecha para ver horarios y tarifas.</p>
            </article>
            <article class="rounded-2xl border border-blue-100 bg-white p-4">
                <span class="flex size-9 items-center justify-center rounded-xl bg-blue-50 text-sm font-extrabold text-blue-800">2</span>
                <h2 class="mt-3 text-sm font-bold text-blue-950">Escoge tus asientos</h2>
                <p class="mt-1 text-sm leading-5 text-zinc-600">Revisa qué lugares siguen disponibles antes de apartarlos.</p>
            </article>
            <article class="rounded-2xl border border-blue-100 bg-white p-4">
                <span class="flex size-9 items-center justify-center rounded-xl bg-yellow-300 text-sm font-extrabold text-blue-950">3</span>
                <h2 class="mt-3 text-sm font-bold text-blue-950">Sigue tu reserva</h2>
                <p class="mt-1 text-sm leading-5 text-zinc-600">Tus apartados y su estado aparecen en “Mis reservas”.</p>
            </article>
        </section>

    @else
        <section class="rounded-3xl bg-blue-900 p-6 text-white sm:p-8" aria-labelledby="reservations-title">
            <p class="text-sm font-semibold text-blue-100">Tu cuenta</p>
            <h1 id="reservations-title" class="mt-1 text-3xl font-bold tracking-tight">Mis reservas</h1>
            <p class="mt-2 max-w-xl text-sm leading-6 text-blue-100">Consulta el estado y los datos de tus viajes.</p>
        </section>

        @if (session('transport_status'))
            <div role="status" class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-900">{{ session('transport_status') }}</div>
        @endif

        @if ($reservations->isNotEmpty())
            <section class="space-y-3" aria-label="Reservas registradas">
                @foreach ($reservations as $reservation)
                    @php
                        $reservationStatus = match ($reservation->status) {
                            'held' => 'Apartada',
                            'confirmed' => 'Confirmada',
                            'pending_reschedule' => 'Pendiente de reprogramación',
                            'expired' => 'Vencida',
                            'cancelled' => 'Cancelada',
                            default => 'Pendiente',
                        };
                        $paymentStatus = match ($reservation->payment_status) {
                            'pending' => 'Pago pendiente',
                            'approved' => 'Pago aprobado',
                            'rejected' => 'Pago rechazado',
                            'expired' => 'Orden vencida',
                            'late' => 'Pago tardío en revisión',
                            default => 'Sin pago registrado',
                        };
                    @endphp
                    <article wire:key="reservation-{{ $reservation->id }}" class="rounded-2xl border border-blue-100 bg-white p-4 sm:p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="text-lg font-bold text-blue-950">{{ $reservation->origin_name }} → {{ $reservation->destination_name }}</p>
                                <p class="mt-1 text-sm text-zinc-600">Salida {{ \Carbon\CarbonImmutable::parse($reservation->departs_at, 'UTC')->setTimezone('America/La_Paz')->format('d/m/Y · H:i') }}</p>
                            </div>
                            <span class="rounded-full bg-blue-50 px-3 py-1.5 text-xs font-bold text-blue-900">{{ $reservationStatus }}</span>
                        </div>
                        <dl class="mt-4 grid gap-3 border-t border-zinc-100 pt-4 text-sm sm:grid-cols-3">
                            <div><dt class="text-zinc-500">Referencia</dt><dd class="mt-0.5 font-semibold text-zinc-900">{{ $reservation->reference }}</dd></div>
                            <div><dt class="text-zinc-500">Asientos</dt><dd class="mt-0.5 font-semibold text-zinc-900">{{ $reservation->seat_count }}</dd></div>
                            <div><dt class="text-zinc-500">Total</dt><dd class="mt-0.5 font-bold text-blue-950">Bs {{ number_format($reservation->total_minor / 100, 2, ',', '.') }}</dd></div>
                        </dl>
                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-zinc-100 pt-4">
                            <p class="text-sm text-zinc-600">{{ $paymentStatus }}</p>
                            <div class="flex flex-wrap items-center gap-3">
                                @if ($reservation->receipt_reference)
                                    <a class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-blue-800 underline decoration-blue-300 underline-offset-4 hover:text-blue-950" href="{{ route('transport.receipts.show', $reservation->receipt_reference) }}">Ver comprobante interno</a>
                                @endif
                                @if ($simulatorEnabled && in_array($reservation->payment_status, ['pending', 'expired'], true))
                                    <details class="relative">
                                        <summary class="inline-flex min-h-11 cursor-pointer list-none items-center rounded-lg border border-blue-200 px-3 text-sm font-semibold text-blue-900 hover:bg-blue-50">Herramientas de prueba</summary>
                                        <div class="absolute right-0 z-10 mt-2 grid min-w-44 gap-1 rounded-xl border border-blue-100 bg-white p-2 shadow-lg">
                                            @foreach (['approved' => 'Simular aprobación', 'rejected' => 'Simular rechazo', 'expired' => 'Simular vencimiento', 'late' => 'Simular pago tardío'] as $value => $label)
                                                <button type="button" wire:click="simulate({{ $reservation->id }}, '{{ $value }}')" wire:loading.attr="disabled" class="min-h-10 rounded-lg px-3 text-left text-sm text-zinc-700 hover:bg-blue-50">{{ $label }}</button>
                                            @endforeach
                                        </div>
                                    </details>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </section>
        @else
            <section class="rounded-2xl border border-dashed border-blue-200 bg-white px-5 py-10 text-center">
                <h2 class="font-bold text-blue-950">Todavía no tienes reservas</h2>
                <p class="mt-1 text-sm text-zinc-600">Cuando apartes un viaje, aparecerá aquí con su estado y referencia.</p>
                <a href="{{ route('transport.departures') }}#buscar-salida" class="mt-4 inline-flex min-h-11 items-center rounded-xl bg-blue-800 px-4 text-sm font-bold text-white hover:bg-blue-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Buscar una salida</a>
            </section>
        @endif
    @endif
</div>
