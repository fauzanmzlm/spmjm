<x-filament-panels::page>
    @php
        $progress = $this->progress();
        $preparable = in_array($this->month, \App\Support\MonthlyReturnWorkflow::preparablePeriods(), true);
        $activeStep = $this->activeWorkflowStep();
        $workflowSteps = [
            [
                'number' => 1,
                'title' => \App\Support\Labels::titleCase('Jana'),
                'icon' => \Filament\Support\Icons\Heroicon::OutlinedArrowPath,
                'description' => 'Pegawai HR JKN membekukan kiraan semua borang AHK bagi '.$this->monthLabel().' sebagai draf.',
            ],
            [
                'number' => 2,
                'title' => \App\Support\Labels::titleCase('Sahkan & hantar'),
                'icon' => \Filament\Support\Icons\Heroicon::OutlinedCheckBadge,
                'description' => 'Pegawai HR JKN yang lain menyemak Excel draf, kemudian menghantarnya. Reten dikunci.',
            ],
            [
                'number' => 3,
                'title' => \App\Support\Labels::titleCase('KKM'),
                'icon' => \Filament\Support\Icons\Heroicon::OutlinedBuildingLibrary,
                'description' => 'Muat turun reten yang dihantar, atau kembalikan dengan catatan untuk dijana semula.',
            ],
        ];
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-4">
        <label class="grid gap-1 text-sm">
            <span class="font-medium text-gray-700 dark:text-gray-200">Bulan Reten</span>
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
        <ol class="grid gap-5 sm:grid-cols-3 sm:gap-0" aria-label="Aliran reten bulanan" data-workflow-current="{{ $activeStep }}">
            @foreach ($workflowSteps as $step)
                @php
                    $isActive = $activeStep === $step['number'];
                    $isComplete = $activeStep !== null && $step['number'] < $activeStep;
                @endphp
                <li
                    class="relative flex gap-3 sm:flex-col sm:gap-3 sm:pr-6"
                    data-workflow-step="{{ $step['number'] }}"
                    @if ($isActive) aria-current="step" @endif
                >
                    @unless ($loop->last)
                        <span
                            @class([
                                'absolute top-10 -bottom-5 left-5 w-px sm:hidden',
                                'bg-success-300 dark:bg-success-400/40' => $isComplete,
                                'bg-gray-200 dark:bg-white/10' => ! $isComplete,
                            ])
                            aria-hidden="true"
                        ></span>
                        <span
                            @class([
                                'absolute top-5 left-10 hidden h-px w-[calc(100%-2.5rem)] sm:block',
                                'bg-success-300 dark:bg-success-400/40' => $isComplete,
                                'bg-gray-200 dark:bg-white/10' => ! $isComplete,
                            ])
                            aria-hidden="true"
                        ></span>
                    @endunless

                    <span @class([
                        'relative z-10 flex size-10 shrink-0 items-center justify-center rounded-full ring-1',
                        'bg-primary-50 text-primary-700 ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-300 dark:ring-primary-400/30' => $isActive,
                        'bg-success-50 text-success-700 ring-success-600/20 dark:bg-success-400/10 dark:text-success-300 dark:ring-success-400/30' => $isComplete,
                        'bg-gray-50 text-gray-600 ring-gray-950/10 dark:bg-white/5 dark:text-gray-300 dark:ring-white/10' => ! $isActive && ! $isComplete,
                    ])>
                        <x-filament::icon :icon="$step['icon']" class="h-5 w-5" />
                    </span>

                    <div class="min-w-0 pb-1 sm:pb-0">
                        <p @class([
                            'text-sm font-semibold',
                            'text-primary-700 dark:text-primary-300' => $isActive,
                            'text-gray-950 dark:text-white' => ! $isActive,
                        ])>
                            {{ $step['title'] }}
                        </p>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                            {{ $step['description'] }}
                        </p>
                    </div>
                </li>
            @endforeach
        </ol>
        @unless ($preparable)
            <p class="mt-2 text-sm text-warning-600 dark:text-warning-400">Reten {{ $this->monthLabel() }} tidak lagi boleh dijana; hanya bulan semasa dan bulan sebelumnya boleh dijana atau dijana semula.</p>
        @endunless
    </x-filament::section>

    {{ $this->table }}

    <p class="text-xs text-gray-500 dark:text-gray-400">Kiraan anggota, perjawatan dan kelayakan ialah kedudukan pada tarikh reten dijana; AHK 1 dan Gain &amp; Lost meliputi pergerakan sepanjang bulan reten. No. KP dalam reten disembunyikan kecuali empat digit terakhir.</p>
</x-filament-panels::page>
