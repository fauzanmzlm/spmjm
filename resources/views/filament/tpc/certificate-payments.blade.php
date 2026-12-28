<x-filament::section compact>
    <ul class="divide-y divide-gray-100 dark:divide-white/5">
        @forelse ($presenter->payments() as $payment)
            <li class="flex flex-wrap items-start justify-between gap-x-6 gap-y-3 py-4 first:pt-0 last:pb-0">
                <div class="grid gap-1 text-sm">
                    <p class="font-medium text-gray-950 dark:text-white">{{ $payment['description'] }}</p>
                    <p class="text-gray-600 tabular-nums dark:text-gray-300">{{ $payment['number'] }}</p>
                    <div class="flex flex-wrap gap-2">
                        <x-filament::badge :color="$payment['isPaid'] ? 'success' : 'warning'">{{ $payment['status'] }}</x-filament::badge>
                        @if ($payment['isSimulated'])
                            <x-filament::badge color="gray">Simulasi</x-filament::badge>
                        @endif
                    </div>
                </div>
                <div class="grid justify-items-end gap-1">
                    <p class="font-semibold text-gray-950 tabular-nums dark:text-white">{{ $payment['amount'] }}</p>
                    <x-filament::link :href="$payment['url']" target="_blank">{{ $payment['linkLabel'] }}</x-filament::link>
                </div>
            </li>
        @empty
            <li class="text-sm text-gray-500 dark:text-gray-400">{{ $emptyText ?? 'Belum ada bil. Bil dijana apabila permohonan dihantar.' }}</li>
        @endforelse
    </ul>
</x-filament::section>
