<x-filament-panels::page>
    <x-filament::section>
        <div class="divide-y">
            @forelse ($this->getRequests() as $request)
                <div class="py-3">
                    <div class="font-medium">{{ \App\Support\Labels::requestType($request->request_type) }} · {{ \App\Support\Labels::approvalStatus($request->status) }}</div>
                    <div class="text-sm text-gray-500">{{ $request->created_at?->format('d/m/Y H:i') }} {{ $request->remarks }}</div>
                </div>
            @empty
                <p>Tiada permintaan.</p>
            @endforelse
        </div>
    </x-filament::section>
</x-filament-panels::page>
