@php
    $record = $getRecord();
@endphp

<input
    type="number"
    min="0"
    wire:model="masaCatit.{{ (int) $record->getKey() }}"
    class="w-24 rounded-lg border border-gray-300 bg-white px-2 py-1 text-sm text-gray-950 dark:border-white/10 dark:bg-white/5 dark:text-white"
/>
