<x-layouts::app :title="__('Panel principal')">
    @can('manage-transport')
        <livewire:transport.office />
    @else
        <div class="mx-auto max-w-3xl space-y-5 py-8">
            <h1 class="text-3xl font-semibold">Mis viajes</h1>
            <flux:button variant="primary" :href="route('transport.departures', ['vista' => 'reservas'])">Ver mis reservas</flux:button>
        </div>
    @endcan>
</x-layouts::app>
