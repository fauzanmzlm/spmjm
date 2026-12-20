@if ($profile['alerts'])
    @php
        $hasDangerAlert = collect($profile['alerts'])->contains(
            fn (array $alert): bool => $alert['tone'] === 'danger'
        );
    @endphp

    <x-filament::callout
        :color="$hasDangerAlert ? 'danger' : 'warning'"
        :icon="\Filament\Support\Icons\Heroicon::OutlinedExclamationTriangle"
        :heading="\App\Support\Labels::titleCase('Amaran')"
    >
        <x-slot name="footer">
            <ol class="list-inside list-decimal space-y-1 text-sm">
                @foreach ($profile['alerts'] as $alert)
                    <li>{{ $alert['message'] }}</li>
                @endforeach
            </ol>
        </x-slot>
    </x-filament::callout>
@endif
