@php
    $transcript = $profile['transcript'];
    $editable = $transcriptEditable ?? false;
@endphp

<x-filament::section>
    <x-slot name="heading">{{ \App\Support\Labels::titleCase('Latihan transkrip') }}</x-slot>
    <div class="overflow-x-auto" data-transcript-table>
        <table class="w-full text-left text-sm">
            <thead>
                <tr class="border-b border-gray-200 text-gray-500 dark:border-white/10 dark:text-gray-400">
                    <th class="py-2 pr-4 font-medium">{{ \App\Support\Labels::titleCase('Bil.') }}</th>
                    <th class="py-2 pr-4 font-medium">{{ \App\Support\Labels::titleCase('Latihan') }}</th>
                    <th class="py-2 pr-4 font-medium">{{ \App\Support\Labels::titleCase('Masa LJM') }}</th>
                    <th class="py-2 font-medium">{{ \App\Support\Labels::titleCase('Masa catit') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($transcript['rows'] as $row)
                    <tr @class([
                        'border-b border-gray-100 last:border-0 dark:border-white/5',
                        'bg-amber-50 dark:bg-amber-500/10' => $row['item']->group === 'amali',
                    ])>
                        <td class="py-2 pr-4 text-gray-600 dark:text-gray-300">{{ $row['item']->sort_order }}</td>
                        <td class="py-2 pr-4 text-gray-950 dark:text-white">{{ $row['item']->name }}</td>
                        <td class="py-2 pr-4 text-gray-600 dark:text-gray-300">{{ $row['item']->ljmLabel() }}</td>
                        <td class="py-2">
                            @if ($editable)
                                <input
                                    type="number"
                                    min="0"
                                    wire:model="masaCatit.{{ $row['item']->id }}"
                                    class="w-24 rounded-lg border border-gray-300 bg-white px-2 py-1 text-sm dark:border-white/10 dark:bg-white/5"
                                >
                            @else
                                <span class="text-gray-950 dark:text-white">{{ $row['recorded'] ?? '-' }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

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
</x-filament::section>
