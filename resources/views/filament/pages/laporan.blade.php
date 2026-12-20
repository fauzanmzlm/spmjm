<x-filament-panels::page>
    @php($summary = $this->getSummary())
    <div class="grid gap-4 md:grid-cols-4">
        <x-filament::section><div class="text-sm text-gray-500">{{ \App\Support\Labels::titleCase('Jumlah') }}</div><div class="text-2xl font-semibold">{{ $summary['total'] }}</div></x-filament::section>
        <x-filament::section><div class="text-sm text-gray-500">{{ \App\Support\Labels::titleCase('Aktif') }}</div><div class="text-2xl font-semibold">{{ $summary['aktif'] }}</div></x-filament::section>
        <x-filament::section><div class="text-sm text-gray-500">{{ \App\Support\Labels::titleCase('TPC') }}</div><div class="text-2xl font-semibold">{{ $summary['tpc'] }}</div></x-filament::section>
        <x-filament::section><div class="text-sm text-gray-500">{{ \App\Support\Labels::titleCase('Hampir luput') }}</div><div class="text-2xl font-semibold">{{ $summary['expiring'] }}</div></x-filament::section>
    </div>
    <x-filament::section class="mt-4">
        <x-slot name="heading">{{ \App\Support\Labels::titleCase('Pematuhan APC/TPC, CPD dan kelengkapan') }}</x-slot>
        <div class="divide-y">
            @foreach ($summary['nurses'] as $nurse)
                <div class="flex flex-col gap-1 py-2 md:flex-row md:items-center md:justify-between">
                    <span>{{ $nurse->name }} · {{ $nurse->ward?->name }}</span>
                    <span>{{ \App\Support\LicenseRules::statusLabel($nurse) }} · CPD {{ $nurse->cpdRecords->sum('hours') }} jam · {{ $nurse->completeness_score }}%</span>
                </div>
            @endforeach
        </div>
    </x-filament::section>
    <x-filament::section class="mt-4">
        <x-slot name="heading">{{ \App\Support\Labels::titleCase('Pergerakan / penempatan semasa') }}</x-slot>
        <div class="divide-y">
            @foreach ($summary['nurses'] as $nurse)
                <div class="flex justify-between py-2">
                    <span>{{ $nurse->name }}</span>
                    <span>{{ $nurse->currentPlacement?->ward?->name ?? $nurse->ward?->name }} · {{ $nurse->employment_status }}</span>
                </div>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-panels::page>
