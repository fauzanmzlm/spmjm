<x-filament-panels::page>
    @php
        $facility = $this->facility();
        $canEdit = $this->canEdit();
        $groups = $facility ? $this->getGroups() : [];
        $hasSub = collect($groups)->flatMap(fn ($group) => $group['lines'])->sum('sub') > 0;
        $totals = ['own' => 0, 'sub' => 0, 'filled' => 0];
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
        <label class="grid min-w-80 gap-1 text-sm">
            <span class="font-medium text-gray-700 dark:text-gray-200">Fasiliti</span>
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="facilityId">
                    <option value="">Pilih fasiliti</option>
                    @foreach ($this->getFacilityOptions() as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </label>
    </div>

    @if (! $facility)
        <x-filament::section>
            <p class="text-sm text-gray-500 dark:text-gray-400">Pilih fasiliti untuk melihat atau mengemas kini bilangan jawatan diwaran.</p>
        </x-filament::section>
    @else
        <form wire:submit="save">
            <div class="overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <table class="w-full text-sm tabular-nums">
                    <thead class="bg-gray-50 text-gray-600 dark:bg-white/5 dark:text-gray-300">
                        <tr>
                            <th class="px-3 py-2 text-start font-medium">Barisan jawatan</th>
                            <th class="w-36 px-3 py-2 text-end font-medium">Jawatan (J)</th>
                            @if ($hasSub)
                                <th class="px-3 py-2 text-end font-medium">J sub-fasiliti</th>
                            @endif
                            <th class="px-3 py-2 text-end font-medium">Isi (I)</th>
                            <th class="px-3 py-2 text-end font-medium">Kosong (K)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($groups as $group)
                            <tr class="bg-gray-50/60 dark:bg-white/5">
                                <td colspan="{{ $hasSub ? 5 : 4 }}" class="px-3 py-2 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ $group['label'] }}</td>
                            </tr>
                            @foreach ($group['lines'] as $line)
                                @php
                                    $own = (int) ($this->posts[$line['id']] ?? 0);
                                    $vacant = $own + $line['sub'] - $line['filled'];
                                    $totals['own'] += $own;
                                    $totals['sub'] += $line['sub'];
                                    $totals['filled'] += $line['filled'];
                                @endphp
                                <tr class="border-t border-gray-100 dark:border-white/5" wire:key="line-{{ $line['id'] }}">
                                    <td class="px-3 py-1.5">
                                        <div class="text-gray-950 dark:text-white">{{ $line['name'] }}</div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400">Diisi oleh: {{ $line['grades'] ?: '-' }}</div>
                                    </td>
                                    <td class="px-3 py-1.5 text-end">
                                        @if ($canEdit)
                                            <x-filament::input.wrapper :valid="! $errors->has('posts.'.$line['id'])">
                                                <x-filament::input
                                                    type="number"
                                                    min="0"
                                                    max="{{ \App\Filament\Pages\Perjawatan::MAX_POSTS }}"
                                                    class="text-end"
                                                    wire:model.blur="posts.{{ $line['id'] }}"
                                                    aria-label="Jawatan {{ $line['name'] }}"
                                                />
                                            </x-filament::input.wrapper>
                                        @else
                                            {{ $own }}
                                        @endif
                                    </td>
                                    @if ($hasSub)
                                        <td class="px-3 py-1.5 text-end text-gray-500 dark:text-gray-400">{{ $line['sub'] }}</td>
                                    @endif
                                    <td class="px-3 py-1.5 text-end">{{ $line['filled'] }}</td>
                                    <td @class([
                                        'px-3 py-1.5 text-end font-medium',
                                        'text-danger-600 dark:text-danger-400' => $vacant < 0,
                                        'text-gray-300 dark:text-gray-600' => $vacant === 0,
                                    ])>{{ $vacant }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t-2 border-gray-300 bg-gray-50 font-semibold dark:border-white/20 dark:bg-white/5">
                            <td class="px-3 py-2">Jumlah</td>
                            <td class="px-3 py-2 text-end">{{ $totals['own'] }}</td>
                            @if ($hasSub)
                                <td class="px-3 py-2 text-end">{{ $totals['sub'] }}</td>
                            @endif
                            <td class="px-3 py-2 text-end">{{ $totals['filled'] }}</td>
                            <td class="px-3 py-2 text-end">{{ $totals['own'] + $totals['sub'] - $totals['filled'] }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            @error('posts.*')
                <p class="mt-2 text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
            @enderror

            <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Isi termasuk jururawat aktif di sub-fasiliti (contohnya klinik di bawah PKD). Kosong negatif bermaksud lebih isi.
                </p>
                @if ($canEdit)
                    <x-filament::button type="submit" :icon="\Filament\Support\Icons\Heroicon::OutlinedCheck">
                        Simpan perjawatan
                    </x-filament::button>
                @endif
            </div>
        </form>
    @endif
</x-filament-panels::page>
