<x-filament::section compact heading="Lampiran">
    <ul class="divide-y divide-gray-100 dark:divide-white/5">
        @foreach ($attachments as $label => $file)
            <li class="grid gap-1 py-3 text-sm first:pt-0 last:pb-0 sm:grid-cols-2 sm:gap-6">
                <span class="font-medium text-gray-950 dark:text-white">{{ $label }}</span>
                @if ($file)
                    <span class="break-all text-gray-700 dark:text-gray-200">{{ $file }}</span>
                @else
                    <span class="text-warning-700 dark:text-warning-400">Belum dimuat naik</span>
                @endif
            </li>
        @endforeach
    </ul>
</x-filament::section>
