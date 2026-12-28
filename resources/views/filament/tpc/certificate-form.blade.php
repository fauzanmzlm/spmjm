@php($previous = $presenter->previousCertificate())

<div class="grid grid-cols-1 gap-6">
    @if ($previous)
        <x-filament::section compact heading="Sijil Terdahulu">
            @include('filament.tpc._facts', ['facts' => $previous['facts']])
            @if ($previous['isDeclared'])
                <p class="mt-4 text-sm text-warning-700 dark:text-warning-400">Diisi oleh fasiliti. Sahkan dengan salinan kad TPC lama.</p>
            @endif
        </x-filament::section>
    @endif

    @foreach ($presenter->details() as $title => $facts)
        <x-filament::section compact :heading="$title">
            @include('filament.tpc._facts', ['facts' => $facts])
        </x-filament::section>
    @endforeach

    <x-filament::section compact heading="Pengakuan">
        @include('filament.tpc._facts', ['facts' => $presenter->declaration()])
    </x-filament::section>
</div>
