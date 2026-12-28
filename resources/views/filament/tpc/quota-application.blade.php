@php
    $notice = $presenter->notice();
    $ratio = $presenter->ratio();
    $mismatches = $presenter->mismatches();
@endphp

<div class="grid grid-cols-1 gap-6">
    @include('filament.tpc._steps', ['steps' => $presenter->steps(), 'columns' => 'sm:grid-cols-3 xl:grid-cols-6'])

    @if ($notice)
        <x-filament::callout color="warning" :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowUturnLeft" :heading="$notice['title']" :description="$notice['note']" />
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <x-filament::section compact heading="Ringkasan">
            <dl class="grid gap-4 sm:grid-cols-2">
                @foreach ($presenter->summary() as $label => $value)
                    <div @class(['sm:col-span-2' => $label === 'Alasan'])>
                        <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase($label) }}</dt>
                        @if ($label === 'Status')
                            <dd class="mt-1"><x-filament::badge :color="$presenter->statusColor()" class="w-fit">{{ $value }}</x-filament::badge></dd>
                        @else
                            <dd class="mt-1 font-medium break-words text-gray-950 dark:text-white">{{ $value }}</dd>
                        @endif
                    </div>
                @endforeach
            </dl>
        </x-filament::section>

        <x-filament::section compact heading="Had 40%">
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
