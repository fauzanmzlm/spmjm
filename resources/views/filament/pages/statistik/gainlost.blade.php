@php
    $result = $movements->gainLost();
@endphp

<p class="mb-3 text-sm text-gray-500 dark:text-gray-400">
    Pertambahan dan kehilangan anggota kejururawatan pada {{ $this->monthLabel() }}. Pertukaran dikira apabila penempatan baharu merentas sempadan tapisan (fasiliti atau negeri); paparan seluruh negara tidak menunjukkan pertukaran.
</p>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-filament::section>
        <div class="text-sm text-gray-500 dark:text-gray-400">Pertambahan</div>
        <div class="mt-1 text-3xl font-semibold tracking-tight tabular-nums">{{ $result['gains'] }}</div>
        <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Baru lantik dan bertukar masuk</div>
    </x-filament::section>
    <x-filament::section>
        <div class="text-sm text-gray-500 dark:text-gray-400">Kehilangan</div>
        <div class="mt-1 text-3xl font-semibold tracking-tight tabular-nums">{{ $result['losses'] }}</div>
        <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Berhenti, meninggal, bersara dan bertukar keluar</div>
    </x-filament::section>
    <x-filament::section>
        <div class="text-sm text-gray-500 dark:text-gray-400">Bersih</div>
        <div class="mt-1 text-3xl font-semibold tracking-tight tabular-nums">{{ $result['gains'] - $result['losses'] > 0 ? '+' : '' }}{{ $result['gains'] - $result['losses'] }}</div>
        <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Kenaikan pangkat tidak mengubah bilangan</div>
    </x-filament::section>
    <x-filament::section>
        <div class="text-sm text-gray-500 dark:text-gray-400">Mengikut jenis</div>
        <div class="mt-1 grid gap-0.5 text-xs text-gray-600 dark:text-gray-300">
            @foreach (\App\Support\WorkforceMovementStatistics::MOVEMENTS as $key => $label)
                <div class="flex justify-between gap-3"><span>{{ $label }}</span><span class="tabular-nums">{{ $result['counts'][$key] }}</span></div>
            @endforeach
        </div>
    </x-filament::section>
</div>

<div class="mt-6">
    @livewire(\App\Livewire\Statistik\GainLostTable::class, [
        'stateId' => $this->stateId,
        'sector' => $this->sector,
        'facilityId' => $this->facilityId,
        'month' => $this->month,
    ], key('gainlost-table-'.$this->month.'-'.($this->stateId ?? 'all').'-'.($this->sector ?? 'all').'-'.($this->facilityId ?? 'all')))
</div>
