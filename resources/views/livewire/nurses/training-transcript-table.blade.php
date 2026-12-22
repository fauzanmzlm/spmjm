<div>
    {{ $this->table }}

    <div class="mt-4 flex flex-wrap items-end gap-4">
        @if ($editable)
            <x-filament::button color="primary" size="sm" wire:click="kiraTranskrip">
                {{ \App\Support\Labels::titleCase('Kira') }}
            </x-filament::button>
        @else
            <x-filament::button color="gray" size="sm" disabled>
                {{ \App\Support\Labels::titleCase('Kira') }}
            </x-filament::button>
        @endif
        <div>
            <div class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Jumlah teori') }}</div>
            <div class="font-medium text-gray-950 dark:text-white">{{ $transcript['theoryTotal'] }}</div>
        </div>
        <div>
            <div class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Jumlah amali') }}</div>
            <div class="font-medium text-gray-950 dark:text-white">{{ $transcript['practicalTotal'] }}</div>
        </div>
        <div>
            <div class="text-sm text-gray-500 dark:text-gray-400">Nursing Sciences</div>
            <div class="font-medium text-gray-950 dark:text-white">{{ $transcript['nursingSciencesTotal'] }}</div>
        </div>
    </div>
</div>
