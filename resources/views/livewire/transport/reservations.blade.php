        <section class="rounded-3xl bg-blue-900 p-6 text-white sm:p-8" aria-labelledby="reservations-title">
            <p class="text-sm font-semibold text-blue-100">Tu cuenta</p>
            <h1 id="reservations-title" class="mt-1 text-3xl font-bold tracking-tight">Mis reservas</h1>
            <p class="mt-2 max-w-xl text-sm leading-6 text-blue-100">Consulta el estado y los datos de tus viajes.</p>
        </section>

        @if (session('transport_status'))
            <div role="status" class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-900">{{ session('transport_status') }}</div>
        @endif

        @forelse ($reservations as $reservation)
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
        @empty
            <section class="rounded-2xl border border-dashed border-blue-200 bg-white px-5 py-10 text-center">
                <h2 class="font-bold text-blue-950">Todavía no tienes reservas</h2>
                <p class="mt-1 text-sm text-zinc-600">Cuando apartes un viaje, aparecerá aquí con su estado y referencia.</p>
                <a href="{{ route('transport.departures') }}#buscar-salida" class="mt-4 inline-flex min-h-11 items-center rounded-xl bg-blue-800 px-4 text-sm font-bold text-white hover:bg-blue-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Buscar una salida</a>
            </section>
        @endforelse
