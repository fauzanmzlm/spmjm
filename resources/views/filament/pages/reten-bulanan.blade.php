<x-filament-panels::page>
    @php
        $progress = $this->progress();
        $preparable = in_array($this->month, \App\Support\MonthlyReturnWorkflow::preparablePeriods(), true);
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-4">
        <label class="grid gap-1 text-sm">
            <span class="font-medium text-gray-700 dark:text-gray-200">Bulan reten</span>
            <x-filament::input.wrapper>
                <x-filament::input type="month" wire:model.live="month" max="{{ now()->format('Y-m') }}" />
            </x-filament::input.wrapper>
        </label>

        <dl class="flex flex-wrap gap-6 text-sm">
            @if ($this->isNational())
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Dihantar ke KKM</dt>
                    <dd class="text-2xl font-semibold tabular-nums text-gray-950 dark:text-white">{{ $progress['dihantar'] }} / {{ $progress['states'] }}</dd>
                </div>
            @endif
            <div>
                <dt class="text-gray-500 dark:text-gray-400">Draf</dt>
                <dd class="text-2xl font-semibold tabular-nums text-gray-950 dark:text-white">{{ $progress['draf'] }}</dd>
            </div>
            <div>
                <dt class="text-gray-500 dark:text-gray-400">Dikembalikan</dt>
                <dd class="text-2xl font-semibold tabular-nums text-gray-950 dark:text-white">{{ $progress['dikembalikan'] }}</dd>
            </div>
            <div>
                <dt class="text-gray-500 dark:text-gray-400">Belum dijana</dt>
                <dd class="text-2xl font-semibold tabular-nums text-gray-950 dark:text-white">{{ $progress['belum'] }}</dd>
            </div>
        </dl>
    </div>

    <x-filament::section compact>
        <ol class="grid gap-1 text-sm text-gray-600 dark:text-gray-300 sm:grid-cols-3">
            <li><span class="font-semibold">1. Jana</span> · pegawai HR JKN membekukan kiraan semasa semua borang AHK bagi {{ $this->monthLabel() }} sebagai draf.</li>
            <li><span class="font-semibold">2. Sahkan &amp; hantar</span> · pegawai HR JKN yang lain menyemak Excel draf, kemudian menghantarnya. Reten dikunci.</li>
            <li><span class="font-semibold">3. KKM</span> · memuat turun reten yang dihantar, atau mengembalikannya dengan catatan untuk dijana semula.</li>
        </ol>
        @unless ($preparable)
            <p class="mt-2 text-sm text-warning-600 dark:text-warning-400">Reten {{ $this->monthLabel() }} tidak lagi boleh dijana; hanya bulan semasa dan bulan sebelumnya boleh dijana atau dijana semula.</p>
        @endunless
    </x-filament::section>

    {{ $this->table }}

    <p class="text-xs text-gray-500 dark:text-gray-400">Kiraan anggota, perjawatan dan kelayakan ialah kedudukan pada tarikh reten dijana; AHK 1 dan Gain &amp; Lost meliputi pergerakan sepanjang bulan reten. No. KP dalam reten disembunyikan kecuali empat digit terakhir.</p>
</x-filament-panels::page>
