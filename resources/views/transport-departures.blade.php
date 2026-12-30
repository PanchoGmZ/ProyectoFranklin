<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Consulta salidas entre Tarija y Cotagaita y prepara tu reserva con Expreso 26 de Marzo.">
    <meta name="theme-color" content="#17469e">
    <title>Pasajes y salidas | Expreso 26 de Marzo</title>
    @vite('resources/css/app.css')
    @livewireStyles
</head>
<body class="expreso-shell expreso-light min-h-screen bg-zinc-50 text-zinc-900 antialiased">
    <div class="min-h-screen">
        <header class="border-b border-blue-100 bg-white">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
                <a href="{{ route('home') }}" class="flex min-h-11 items-center gap-3 rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-blue-700" aria-label="Expreso 26 de Marzo, inicio">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-blue-800 text-sm font-extrabold tracking-tight text-white shadow-sm">26</span>
                    <span class="leading-tight">
                        <span class="block text-sm font-bold text-blue-950 sm:text-base">Expreso 26 de Marzo</span>
                        <span class="block text-xs text-zinc-600">Viajes entre Tarija y Cotagaita</span>
                    </span>
                </a>

                <nav class="flex items-center gap-2 sm:gap-4" aria-label="Navegación principal">
                    <a href="{{ route('transport.departures') }}#buscar-salida" class="hidden min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-blue-900 hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-blue-700 sm:inline-flex">Buscar salida</a>
                    @auth
                        <a href="{{ route('transport.departures', ['vista' => 'reservas']) }}" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-blue-900 hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-blue-700">Mis reservas</a>
                        @can('manage-transport')
                            <a href="{{ route('transport.office') }}" class="hidden min-h-11 items-center rounded-lg border border-blue-200 px-3 text-sm font-semibold text-blue-900 hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-blue-700 sm:inline-flex">Secretaría</a>
                        @endcan
                    @else
                        <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center rounded-lg border border-blue-200 px-3 text-sm font-semibold text-blue-900 hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-blue-700">Iniciar sesión</a>
                    @endauth
                </nav>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-7 sm:px-6 sm:py-10 lg:px-8">
            <livewire:transport.departures />
        </main>

        <footer class="border-t border-blue-100 bg-white">
            <div class="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-5 text-sm text-zinc-600 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                <p class="font-medium text-blue-950">Expreso 26 de Marzo</p>
                <p>Tarija · Cotagaita</p>
            </div>
        </footer>
    </div>
    @livewireScripts
</body>
</html>
