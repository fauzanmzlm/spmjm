@php
    $notice = $presenter->notice();
    $ratio = $presenter->ratio();
    $mismatches = $presenter->mismatches();
@endphp

<div class="grid grid-cols-1 gap-6">
    <x-filament::section compact>
        <ol class="grid gap-4 sm:grid-cols-3 xl:grid-cols-6" aria-label="Langkah permohonan">
            @foreach ($presenter->steps() as $step)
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
                            <span class="sr-only">{{ $step['code'] }} selesai</span>
                        @else
                            {{ $step['code'] }}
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

    @if ($notice)
        <x-filament::callout color="warning" :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowUturnLeft" :heading="$notice['title']" :description="$notice['note']" />
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <x-filament::section compact heading="Ringkasan">
            <dl class="grid gap-4 sm:grid-cols-2">
                @foreach ($presenter->summary() as $label => $value)
                    <div @class(['sm:col-span-2' => $label === 'Alasan'])>
                        <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase($label) }}</dt>
                        <dd class="mt-1 font-medium break-words text-gray-950 dark:text-white">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-filament::section>

        <x-filament::section compact heading="Nisbah 60:40">
            <div class="grid gap-3">
                <div>
                    <x-filament::badge :color="$ratio->isWithinLimit() ? 'success' : 'warning'">{{ $ratio->verdict() }}</x-filament::badge>
                </div>
                <p class="text-sm font-medium text-gray-950 dark:text-white">{{ $ratio->summary() }}</p>
                @if ($mismatches !== [])
                    <ul class="grid list-disc gap-1 pl-5 text-sm text-warning-700 dark:text-warning-400">
                        @foreach ($mismatches as $mismatch)
                            <li>{{ $mismatch }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </x-filament::section>
    </div>
</div>
