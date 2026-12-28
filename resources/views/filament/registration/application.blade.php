@php
    $steps = $presenter->steps();
    $notice = $presenter->notice();
    $paymentNotice = $presenter->paymentNotice();
    $warnings = $presenter->warnings();
@endphp

<div class="grid grid-cols-1 gap-6">
    @include('filament.tpc._steps', ['steps' => $steps, 'columns' => count($steps) === 4 ? 'sm:grid-cols-4' : 'sm:grid-cols-3 lg:grid-cols-5'])

    @if ($notice)
        <x-filament::callout color="warning" :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowUturnLeft" :heading="$notice['title']" :description="$notice['note']" />
    @endif

    @if ($paymentNotice)
        <x-filament::callout color="info" :icon="\Filament\Support\Icons\Heroicon::OutlinedCreditCard" :heading="$paymentNotice['title']" :description="$paymentNotice['note']" />
    @endif

    @if ($warnings !== [])
        <x-filament::callout color="warning" :icon="\Filament\Support\Icons\Heroicon::OutlinedExclamationTriangle" heading="Perkara untuk diberi perhatian">
            <x-slot name="description">
                <ul class="grid list-disc gap-1 pl-5">
                    @foreach ($warnings as $warning)
                        <li>{{ $warning }}</li>
                    @endforeach
                </ul>
            </x-slot>
        </x-filament::callout>
    @endif

    <x-filament::section compact heading="Ringkasan">
        @include('filament.tpc._facts', ['facts' => $presenter->summary(), 'statusColor' => $presenter->statusColor()])
    </x-filament::section>
</div>
