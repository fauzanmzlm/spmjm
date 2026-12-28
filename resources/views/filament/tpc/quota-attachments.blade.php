<x-filament::section compact>
    <ul class="divide-y divide-gray-100 dark:divide-white/5">
        @foreach ($presenter->attachments() as $attachment)
            <li class="grid gap-2 py-3 first:pt-0 last:pb-0 sm:grid-cols-2 sm:gap-6">
                <span class="text-sm font-medium text-gray-950 dark:text-white">{{ $attachment['label'] }}</span>
                <div class="grid gap-1">
                    @forelse ($attachment['files'] as $file)
                        <x-filament::link :href="$file['url']" :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowDownTray" class="justify-self-start text-left break-all">{{ $file['name'] }}</x-filament::link>
                    @empty
                        <span class="text-sm text-warning-700 dark:text-warning-400">Belum dimuat naik</span>
                    @endforelse
                </div>
            </li>
        @endforeach
    </ul>
</x-filament::section>
