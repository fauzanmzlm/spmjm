<x-filament-panels::page>
    <div class="mx-auto grid w-full max-w-xl gap-6">
        <x-filament::callout
            color="warning"
            :icon="\Filament\Support\Icons\Heroicon::OutlinedExclamationTriangle"
            heading="SIMULASI iGFMAS"
            description="Halaman ini menggantikan iGFMAS untuk tujuan tunjuk cara. Tiada wang sebenar dipotong."
        />

        <x-filament::section>
            <div class="grid gap-6">
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Jumlah Perlu Dibayar</p>
                    <p class="mt-1 text-3xl font-semibold text-gray-950 tabular-nums dark:text-white">{{ $payment->amountLabel() }}</p>
                </div>

                <dl class="grid gap-3 text-sm">
                    @foreach ($details as $label => $value)
                        <div class="flex flex-wrap justify-between gap-x-6 gap-y-1">
                            <dt class="text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase($label) }}</dt>
                            <dd class="font-medium break-words text-gray-950 dark:text-white">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>

                @isset($warning)
                    <p class="text-sm text-warning-700 dark:text-warning-400">{{ $warning }}</p>
                @endisset

                <div class="flex flex-wrap gap-3">
                    {{ $this->berjayaAction }}
                    {{ $this->gagalAction }}
                </div>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
