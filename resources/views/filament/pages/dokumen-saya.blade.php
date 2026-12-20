<x-filament-panels::page>
    <x-filament::section>
        <div class="divide-y">
            @forelse ($this->getDocuments() as $document)
                <div class="flex items-center justify-between py-3">
                    <div>
                        <div class="font-medium">{{ $document->title }}</div>
                        <div class="text-sm text-gray-500">{{ $document->documentType?->name }} · {{ \App\Support\Labels::verification($document->verification_status) }}</div>
                    </div>
                    <div class="text-sm">{{ optional($document->expires_at)?->format('d/m/Y') ?: 'Tiada luput' }}</div>
                </div>
            @empty
                <p>Tiada dokumen.</p>
            @endforelse
        </div>
    </x-filament::section>
</x-filament-panels::page>
