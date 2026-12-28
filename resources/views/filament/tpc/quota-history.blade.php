<x-filament::section compact>
    <ol class="divide-y divide-gray-100 dark:divide-white/5">
        @forelse ($presenter->history() as $event)
            <li class="grid gap-1 py-3 first:pt-0 last:pb-0 sm:grid-cols-[12rem_1fr] sm:gap-6">
                <div class="text-sm text-gray-500 tabular-nums dark:text-gray-400">
                    <p>{{ $event['time'] }}</p>
                    <p>{{ $event['code'] }}</p>
                </div>
                <div class="grid gap-1 text-sm">
                    <p class="font-medium text-gray-950 dark:text-white">{{ $event['action'] }}</p>
                    <p class="text-gray-600 dark:text-gray-300">{{ $event['actor'] }}</p>
                    @if (filled($event['note']))
                        <p class="break-words whitespace-pre-line text-gray-950 dark:text-white">{{ $event['note'] }}</p>
                    @endif
                </div>
            </li>
        @empty
            <li class="text-sm text-gray-500 dark:text-gray-400">Belum ada langkah direkod. Permohonan ini belum dihantar.</li>
        @endforelse
    </ol>
</x-filament::section>
