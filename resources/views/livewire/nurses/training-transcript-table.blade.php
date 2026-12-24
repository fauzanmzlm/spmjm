<div>
    {{ $this->table }}

    @if ($editable)
        <div class="mt-4">
            <x-filament::button color="primary" size="sm" wire:click="kiraTranskrip">
                {{ \App\Support\Labels::titleCase('Kira') }}
            </x-filament::button>
        </div>
    @endif

    @include('filament.nurses.transcript-totals', ['transcript' => $transcript])
</div>
