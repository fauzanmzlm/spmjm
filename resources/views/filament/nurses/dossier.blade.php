<div class="space-y-6">
    @include('filament.nurses.dossier-summary', ['profile' => $profile])
    @include('filament.nurses.dossier-alerts', ['profile' => $profile])
    @include('filament.nurses.dossier-info', ['profile' => $profile])
    @include('filament.nurses.qualification-cards', [
        'profile' => $profile,
        'qualificationActions' => $qualificationActions ?? false,
    ])
    @include('filament.nurses.dossier-placement-timeline', ['profile' => $profile])
</div>
