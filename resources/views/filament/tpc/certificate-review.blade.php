<div class="grid grid-cols-1 gap-6">
    <x-filament::section compact heading="Pengesahan dari Negara Asal dan Peperiksaan">
        @include('filament.tpc._facts', ['facts' => $presenter->review()])
    </x-filament::section>

    @if ($presenter->reviewAttachments() !== [])
        @include('filament.tpc.certificate-attachments', ['attachments' => $presenter->reviewAttachments()])
    @endif
</div>
