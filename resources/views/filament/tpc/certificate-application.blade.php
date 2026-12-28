@php
    $notice = $presenter->notice();
    $warnings = $presenter->warnings();
@endphp

<div class="grid grid-cols-1 gap-6">
    @include('filament.tpc._steps', ['steps' => $presenter->steps(), 'columns' => 'sm:grid-cols-4 xl:grid-cols-8'])

    @if ($notice)
        <x-filament::callout color="warning" :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowUturnLeft" :heading="$notice['title']" :description="$notice['note']" />
    @endif

    @if ($presenter->isPaymentUnavailable())
        <x-filament::callout
            color="info"
            :icon="\Filament\Support\Icons\Heroicon::OutlinedCreditCard"
            heading="Pembayaran dalam talian belum tersedia"
            description="Bil boleh dilihat di bahagian Bayaran. Permohonan akan diproses selepas bayaran direkod."
        />
    @endif

    @if ($warnings !== [])
        <x-filament::callout color="warning" :icon="\Filament\Support\Icons\Heroicon::OutlinedExclamationTriangle" heading="Perkara untuk disemak">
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
