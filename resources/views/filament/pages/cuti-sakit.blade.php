<x-filament-panels::page>
    @php
        $selectedNurse = $this->selectedNurse();
        $canManage = $this->canManage();
        $durationDays = $this->durationDays();
    @endphp

    <x-filament::section>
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

            @if ($canManage)
                <form wire:submit="simpan" class="mt-6 grid gap-4">
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <label for="description" class="mb-1 block text-sm font-medium text-gray-950 dark:text-white">
                                {{ \App\Support\Labels::titleCase('Keterangan') }}
                            </label>
                            <textarea
                                id="description"
                                wire:model="description"
                                rows="3"
                                class="fi-input block w-full rounded-lg border-none bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 outline-none focus:ring-2 focus:ring-primary-600 dark:bg-white/5 dark:text-white dark:ring-white/20"
                            ></textarea>
                            @error('description')
                                <p class="mt-1 text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="startedOn" class="mb-1 block text-sm font-medium text-gray-950 dark:text-white">
                                {{ \App\Support\Labels::titleCase('Tarikh Mula') }}
                            </label>
                            <input
                                id="startedOn"
                                type="date"
                                wire:model.live="startedOn"
                                class="fi-input block w-full rounded-lg border-none bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 outline-none focus:ring-2 focus:ring-primary-600 dark:bg-white/5 dark:text-white dark:ring-white/20"
                            >
                            @error('startedOn')
                                <p class="mt-1 text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="endedOn" class="mb-1 block text-sm font-medium text-gray-950 dark:text-white">
                                {{ \App\Support\Labels::titleCase('Tarikh Tamat') }}
                            </label>
                            <input
                                id="endedOn"
                                type="date"
                                wire:model.live="endedOn"
                                class="fi-input block w-full rounded-lg border-none bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 outline-none focus:ring-2 focus:ring-primary-600 dark:bg-white/5 dark:text-white dark:ring-white/20"
                            >
                            @error('endedOn')
                                <p class="mt-1 text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <p class="mb-1 block text-sm font-medium text-gray-950 dark:text-white">
                                {{ \App\Support\Labels::titleCase('Tempoh (Hari)') }}
                            </p>
                            <p class="mt-1 font-medium text-gray-950 dark:text-white">{{ $durationDays ?? '-' }}</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <x-filament::button type="submit" :icon="\Filament\Support\Icons\Heroicon::OutlinedCheck">
                            Simpan
                        </x-filament::button>
                    </div>
                </form>
            @endif
        </x-filament::section>
    @endif

    <div class="mt-6">
        {{ $this->table }}
    </div>
</x-filament-panels::page>
