@php
    $nurse = $profile['nurse'];
@endphp

<x-filament::section>
    <x-slot name="heading">{{ \App\Support\Labels::titleCase('Garis masa penempatan') }}</x-slot>
    @forelse ($nurse->placements as $placement)
        <div class="relative flex gap-4 {{ ! $loop->last ? 'pb-6' : '' }}">
            @if (! $loop->last)
                <div class="absolute top-3 left-[7px] h-full w-px bg-gray-200 dark:bg-white/10"></div>
            @endif
            <div @class([
                'relative mt-1.5 h-3.5 w-3.5 shrink-0 rounded-full ring-4 ring-white dark:ring-gray-900',
                'bg-primary-600' => $placement->is_current,
                'bg-gray-300 dark:bg-gray-600' => ! $placement->is_current,
            ])></div>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <p class="font-medium text-gray-950 dark:text-white">{{ $placement->ward?->name ?: 'Tiada wad' }}</p>
                    @if ($placement->is_current)
                        <x-filament::badge color="primary">Semasa</x-filament::badge>
                    @endif
                </div>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ $placement->facility?->name ?: 'Tiada fasiliti' }}
                    <span class="text-gray-300 dark:text-gray-600">/</span>
                    {{ $placement->start_date?->format('d/m/Y') ?: '-' }}
                    –
                    {{ $placement->end_date?->format('d/m/Y') ?: 'Semasa' }}
                </p>
                @if ($placement->reason)
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $placement->reason }}</p>
                @endif
                @if ($placement->skill_mix_tags)
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($placement->skill_mix_tags as $tag)
                            <x-filament::badge color="gray">{{ str_replace('_', ' ', $tag) }}</x-filament::badge>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @empty
        <p class="text-sm text-gray-500 dark:text-gray-400">Tiada sejarah penempatan.</p>
    @endforelse
</x-filament::section>
