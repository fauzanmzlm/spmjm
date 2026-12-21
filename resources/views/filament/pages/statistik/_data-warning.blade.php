@if ($message)
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-warning-50 px-4 py-3 text-sm text-warning-800 ring-1 ring-warning-600/20 dark:bg-warning-400/10 dark:text-warning-300 dark:ring-warning-400/30">
        <span class="flex items-center gap-2">
            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedExclamationTriangle" class="h-5 w-5" />
            {{ $message }}
        </span>
        <a href="{{ \App\Filament\Pages\KualitiData::getUrl() }}" class="font-medium underline">Lihat Kualiti Data</a>
    </div>
@endif
