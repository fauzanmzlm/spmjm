<x-filament-panels::page>
    @php
        $statistics = $this->statistics();
    @endphp

    <div class="flex flex-wrap items-end gap-4">
        <label class="grid gap-1 text-sm">
            <span class="font-medium text-gray-700 dark:text-gray-200">Negeri</span>
            <x-filament::input.wrapper :disabled="! $this->canChooseState()">
                <x-filament::input.select wire:model.live="stateId" :disabled="! $this->canChooseState()">
                    @if ($this->canChooseState())
                        <option value="">Semua negeri</option>
                    @endif
                    @foreach ($this->getStateOptions() as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </label>
        <label class="grid gap-1 text-sm">
            <span class="font-medium text-gray-700 dark:text-gray-200">Sektor</span>
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="sector">
                    <option value="">Semua sektor</option>
                    @foreach (\App\Models\Facility::SECTORS as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </label>
        @if (in_array($this->report, \App\Filament\Pages\Statistik::MONTHLY_REPORTS, true))
            <label class="grid gap-1 text-sm">
                <span class="font-medium text-gray-700 dark:text-gray-200">Bulan</span>
                <x-filament::input.wrapper>
                    <x-filament::input type="month" wire:model.live="month" max="{{ now()->format('Y-m') }}" />
                </x-filament::input.wrapper>
            </label>
        @endif
        <label class="grid min-w-64 gap-1 text-sm">
            <span class="font-medium text-gray-700 dark:text-gray-200">Fasiliti</span>
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="facilityId">
                    <option value="">Semua fasiliti</option>
                    @foreach ($this->getFacilityOptions() as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </label>
    </div>

    <div class="flex flex-wrap gap-2">
        @foreach ($this->getReports() as $key => $label)
            <x-filament::button
                wire:click="setReport('{{ $key }}')"
                :color="$this->report === $key ? 'primary' : 'gray'"
                size="sm"
            >
                {{ $label }}
            </x-filament::button>
        @endforeach
    </div>

    <div wire:loading.class="opacity-50">
        @include('filament.pages.statistik.'.$this->report, ['statistics' => $statistics, 'establishment' => $this->establishment(), 'movements' => $this->movements()])
    </div>
</x-filament-panels::page>
