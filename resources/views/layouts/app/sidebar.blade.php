<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['expreso-light' => request()->routeIs('transport.office', 'dashboard')])>
    <head>
        @include('partials.head')
    </head>
    <body class="expreso-shell min-h-screen bg-zinc-50 text-zinc-950 dark:bg-zinc-950 dark:text-zinc-50">
        <flux:sidebar sticky collapsible="mobile" class="expreso-sidebar">
            <flux:sidebar.header>
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 py-2">
                    <span class="expreso-mark grid size-10 place-items-center rounded-lg bg-blue-800 text-xl font-bold tracking-tight text-white">26</span>
                    <span class="leading-tight"><strong class="block text-base">Expreso</strong>26 de Marzo</span>
                </a>
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                @can('manage-transport')
                    @foreach (['Atención' => ['inicio', 'ventas', 'reservas', 'cambios'], 'Administración' => ['salidas', 'vehiculos', 'rutas', 'reportes']] as $group => $sections)
                        <flux:sidebar.group :heading="$group" class="mb-4 grid gap-1">
                            @foreach ($sections as $key)
                                @php([$title, $icon] = \App\Livewire\Transport\Office::SECTIONS[$key])
                                <flux:sidebar.item :icon="$icon" :href="route('transport.office', ['vista' => $key])"
                                    :current="(request()->routeIs('dashboard') && $key === 'inicio') || (request()->routeIs('transport.office') && request('vista', 'inicio') === $key)">
                                    {{ $title }}
                                </flux:sidebar.item>
                            @endforeach
                        </flux:sidebar.group>
                    @endforeach
                @else
                    <flux:sidebar.item icon="home" :href="route('dashboard')">Panel principal</flux:sidebar.item>
                @endcan
                <flux:separator class="my-3" />
                <flux:sidebar.item icon="clock" :href="route('transport.departures')">Salidas públicas</flux:sidebar.item>
                <flux:sidebar.item icon="cog" :href="route('profile.edit')">Mi cuenta</flux:sidebar.item>
            </flux:sidebar.nav>

            <flux:spacer />

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <flux:header class="border-b border-blue-100 bg-white dark:border-blue-900 dark:bg-blue-950 lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" aria-label="Abrir menú" />
            <span class="text-sm font-semibold text-blue-950 dark:text-blue-100">Expreso 26 de Marzo</span>

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
