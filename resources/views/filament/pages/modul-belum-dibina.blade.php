<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">{{ \App\Support\Labels::titleCase($this->kumpulan) }} · {{ \App\Support\Labels::titleCase($this->modulLabel) }}</x-slot>
        <p>Modul ini belum dibina. Skrin kerja akan ditambah dalam pusingan seterusnya.</p>
        <p class="mt-3">
            <a href="{{ \App\Filament\Pages\DashboardSistem::getUrl() }}" class="text-primary-600 hover:underline">Kembali ke Dashboard</a>
        </p>
    </x-filament::section>
</x-filament-panels::page>
