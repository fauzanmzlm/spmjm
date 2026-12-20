<x-filament-panels::page>
    @php
        $selectedNurse = $this->selectedNurse();
        $canManage = $this->canManage();
        $summary = $this->summary();
    @endphp

    <div class="grid gap-4 md:grid-cols-3">
        <x-filament::section>
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Menunggu pengesahan') }}</p>
            <p class="mt-2 text-2xl font-semibold text-gray-950 dark:text-white">{{ $summary['pending'] }}</p>
        </x-filament::section>
        <x-filament::section>
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Meninggal bulan ini') }}</p>
            <p class="mt-2 text-2xl font-semibold text-gray-950 dark:text-white">{{ $summary['deceasedThisMonth'] }}</p>
        </x-filament::section>
        <x-filament::section>
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Semakan JPN terakhir') }}</p>
            <p class="mt-2 text-lg font-semibold text-gray-950 dark:text-white">{{ $summary['lastSync'] }}</p>
        </x-filament::section>
    </div>

    <x-filament::section class="mt-6">
        <x-slot name="heading">{{ \App\Support\Labels::titleCase('Carian No. KP') }}</x-slot>
        <form wire:submit="cari" class="flex flex-wrap items-end gap-4">
            <div>
                <label for="icNo" class="mb-1 block text-sm font-medium text-gray-950 dark:text-white">
                    {{ \App\Support\Labels::titleCase('No. KP') }}
                </label>
                <input
                    id="icNo"
                    type="text"
                    wire:model="icNo"
                    class="fi-input block w-40 rounded-lg border-none bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 outline-none focus:ring-2 focus:ring-primary-600 dark:bg-white/5 dark:text-white dark:ring-white/20"
                    autocomplete="off"
                >
                @error('icNo')
                    <p class="mt-1 text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                @enderror
            </div>
            <x-filament::button type="submit" :icon="\Filament\Support\Icons\Heroicon::OutlinedMagnifyingGlass">
                Cari
            </x-filament::button>
            <x-filament::button type="button" color="gray" wire:click="setSemula" :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowPath">
                Set Semula
            </x-filament::button>
        </form>
    </x-filament::section>

    @if ($selectedNurse)
        <x-filament::section class="mt-6">
            <x-slot name="heading">{{ \App\Support\Labels::titleCase('Pengesahan identiti') }}</x-slot>
            <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Nama') }}</dt>
                    <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $selectedNurse->name }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('No. staf') }}</dt>
                    <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $selectedNurse->staff_no ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Gred jawatan') }}</dt>
                    <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $selectedNurse->grade?->name ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Wad') }}</dt>
                    <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $selectedNurse->ward?->name ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase('Status semasa') }}</dt>
                    <dd class="mt-1">
                        <x-filament::badge :color="$selectedNurse->current_status === 'aktif' ? 'success' : ($selectedNurse->isDeceased() ? 'danger' : 'gray')">
                            {{ $this->statusLabel($selectedNurse->current_status) }}
                        </x-filament::badge>
                    </dd>
                </div>
            </dl>

            <form wire:submit="simpan" class="mt-6 grid gap-4">
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label for="diedOn" class="mb-1 block text-sm font-medium text-gray-950 dark:text-white">
                            {{ \App\Support\Labels::titleCase('Tarikh meninggal') }}
                        </label>
                        <input
                            id="diedOn"
                            type="date"
                            wire:model="diedOn"
                            @disabled(! $canManage)
                            class="fi-input block w-full rounded-lg border-none bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 outline-none focus:ring-2 focus:ring-primary-600 disabled:bg-gray-50 disabled:text-gray-500 dark:bg-white/5 dark:text-white dark:ring-white/20"
                        >
                        @error('diedOn')
                            <p class="mt-1 text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="md:col-span-2">
                        <label for="deathNotes" class="mb-1 block text-sm font-medium text-gray-950 dark:text-white">
                            {{ \App\Support\Labels::titleCase('Keterangan') }}
                        </label>
                        <textarea
                            id="deathNotes"
                            wire:model="deathNotes"
                            rows="3"
                            @disabled(! $canManage)
                            class="fi-input block w-full rounded-lg border-none bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 outline-none focus:ring-2 focus:ring-primary-600 disabled:bg-gray-50 disabled:text-gray-500 dark:bg-white/5 dark:text-white dark:ring-white/20"
                        ></textarea>
                        @error('deathNotes')
                            <p class="mt-1 text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                @if ($canManage)
                    <div class="flex flex-wrap gap-3">
                        <x-filament::button type="submit" :icon="\Filament\Support\Icons\Heroicon::OutlinedCheck">
                            Simpan
                        </x-filament::button>
                        @if ($selectedNurse->isDeceased())
                            <x-filament::button
                                type="button"
                                color="danger"
                                wire:click="mountAction('batalkanKematian')"
                                :icon="\Filament\Support\Icons\Heroicon::OutlinedXCircle"
                            >
                                {{ \App\Support\Labels::titleCase('Batalkan kematian') }}
                            </x-filament::button>
                        @endif
                    </div>
                @endif
            </form>
        </x-filament::section>
    @endif

    <div class="mt-6 flex flex-wrap gap-2">
        <button
            type="button"
            wire:click="showTab('menunggu')"
            class="rounded-lg px-3 py-2 text-sm font-medium {{ $this->activeTab === 'menunggu' ? 'bg-primary-600 text-white' : 'bg-white text-gray-700 ring-1 ring-gray-950/10 dark:bg-white/5 dark:text-gray-200 dark:ring-white/10' }}"
        >
            {{ \App\Support\Labels::titleCase('Menunggu pengesahan') }}
            <span class="ml-1">({{ $summary['pending'] }})</span>
        </button>
        <button
            type="button"
            wire:click="showTab('disahkan')"
            class="rounded-lg px-3 py-2 text-sm font-medium {{ $this->activeTab === 'disahkan' ? 'bg-primary-600 text-white' : 'bg-white text-gray-700 ring-1 ring-gray-950/10 dark:bg-white/5 dark:text-gray-200 dark:ring-white/10' }}"
        >
            {{ \App\Support\Labels::titleCase('Rekod disahkan') }}
        </button>
    </div>

    <div class="mt-4">
        {{ $this->table }}
    </div>
</x-filament-panels::page>
