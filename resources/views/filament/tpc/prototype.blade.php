@php($screen = $this->screen())

<x-filament-panels::page>
    <div class="grid grid-cols-1 gap-6">
        @include('filament.tpc.prototype._banner')

        @if (array_key_exists('step', $screen))
            @php($steps = \App\Support\Tpc\Prototype::steps($this->modul, $screen['step']))
            @include('filament.tpc._steps', ['columns' => count($steps) === 5 ? 'sm:grid-cols-5' : 'sm:grid-cols-3 xl:grid-cols-6'])
        @endif

        @isset($screen['returned'])
            <x-filament::callout color="warning" :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowUturnLeft" :heading="$screen['returned']['title']" :description="$screen['returned']['note']" />
        @endisset

        @isset($screen['notice'])
            <x-filament::callout color="warning" :icon="\Filament\Support\Icons\Heroicon::OutlinedExclamationTriangle" :heading="$screen['notice']['title']" :description="$screen['notice']['note']" />
        @endisset

        @isset($screen['hint'])
            <x-filament::callout color="info" :icon="\Filament\Support\Icons\Heroicon::OutlinedInformationCircle" :heading="$screen['hint']['title']" :description="$screen['hint']['note']" />
        @endisset

        @isset($screen['payment'])
            @include('filament.tpc.prototype._payment', ['payment' => $screen['payment']])
        @endisset

        @if ($this->isApplicantForm())
            {{ $this->form }}
        @endif

        @foreach ($screen['facts'] ?? [] as $title => $facts)
            <x-filament::section compact :heading="$title">
                @include('filament.tpc._facts', ['statusColor' => $screen['statusColor'] ?? 'gray'])
            </x-filament::section>
        @endforeach

        @isset($screen['attachments'])
            @include('filament.tpc.prototype._attachments', ['attachments' => $screen['attachments']])
        @endisset

        @if (isset($screen['fields']) && ! $this->isApplicantForm())
            {{ $this->form }}
        @endif

        @isset($screen['rows'])
            {{ $this->table }}
        @endisset

        @isset($screen['document'])
            {{-- Paper stays white in dark mode. The stamp lies across it so a copy is never taken for a real document. --}}
            <div class="relative mx-auto w-full max-w-3xl overflow-hidden rounded-lg bg-white px-6 py-8 text-sm leading-6 text-gray-900 shadow-sm ring-1 ring-gray-950/10 sm:px-12 sm:py-12">
                <p class="pointer-events-none absolute inset-0 flex items-center justify-center text-6xl font-bold tracking-widest text-gray-200 select-none sm:text-8xl">
                    <span class="-rotate-[24deg]">{{ $screen['document']['stamp'] }}</span>
                </p>
                <div class="relative grid gap-6">
                    @include($screen['document']['view'], $screen['document'])
                </div>
            </div>
        @endisset

        @if ($this->isApplicantForm())
            <div>{{ $this->seterusnyaAction }}</div>
        @endif

        <x-filament::section compact heading="Soalan untuk MOH" data-questions>
            <ul class="grid gap-3 text-sm">
                @foreach ($screen['questions'] as $question)
                    <li class="flex gap-3">
                        <span class="shrink-0 font-semibold text-gray-950 tabular-nums dark:text-white">{{ $question }}</span>
                        <span class="text-gray-700 dark:text-gray-200">{{ \App\Support\Tpc\Prototype::QUESTIONS[$question] }}</span>
                    </li>
                @endforeach
            </ul>
        </x-filament::section>
    </div>

    {{-- Filament leaves these to the table on a page that can show one, but most of these screens show none. --}}
    <x-filament-actions::modals />
</x-filament-panels::page>
