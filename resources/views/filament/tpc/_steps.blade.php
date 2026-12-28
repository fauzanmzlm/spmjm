{{-- The steps of an application, with the finished ones ticked and the current one marked. They are counted as shown, because the official codes skip some numbers. --}}
<x-filament::section compact>
    <ol class="grid gap-4 {{ $columns }}" aria-label="Langkah permohonan">
        @foreach ($steps as $step)
            <li
                class="flex items-center gap-3 xl:flex-col xl:items-start"
                data-step="{{ $step['code'] }}"
                @if ($step['isCurrent']) aria-current="step" @endif
            >
                <span @class([
                    'flex size-9 shrink-0 items-center justify-center rounded-full text-sm font-semibold tabular-nums ring-1',
                    'bg-primary-50 text-primary-700 ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-300 dark:ring-primary-400/30' => $step['isCurrent'],
                    'bg-success-50 text-success-700 ring-success-600/20 dark:bg-success-400/10 dark:text-success-300 dark:ring-success-400/30' => $step['isComplete'],
                    'bg-gray-50 text-gray-600 ring-gray-950/10 dark:bg-white/5 dark:text-gray-300 dark:ring-white/10' => ! $step['isCurrent'] && ! $step['isComplete'],
                ])>
                    @if ($step['isComplete'])
                        <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::Check" class="size-5" />
                        <span class="sr-only">{{ $loop->iteration }} selesai</span>
                    @else
                        {{ $loop->iteration }}
                    @endif
                </span>
                <span @class([
                    'text-sm',
                    'font-semibold text-primary-700 dark:text-primary-300' => $step['isCurrent'],
                    'text-gray-700 dark:text-gray-200' => ! $step['isCurrent'],
                ])>{{ $step['label'] }}</span>
            </li>
        @endforeach
    </ol>
</x-filament::section>
