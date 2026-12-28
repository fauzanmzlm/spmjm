@php($previous = $presenter->previousQuota())

<div class="grid grid-cols-1 gap-6">
    @if ($previous)
        <x-filament::section compact heading="Kuota Terdahulu">
            <dl class="grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">No. Surat Kelulusan</dt>
                    <dd class="mt-1 font-medium text-gray-950 dark:text-white">
                        @if ($previous['letterUrl'])
                            <x-filament::link :href="$previous['letterUrl']" target="_blank">{{ $previous['letterNo'] }}</x-filament::link>
                        @else
                            {{ $previous['letterNo'] }}
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Kuota</dt>
                    <dd class="mt-1 font-medium text-gray-950 dark:text-white">{{ $previous['description'] }}</dd>
                </div>
            </dl>
            @if ($previous['isDeclared'])
                <p class="mt-4 text-sm text-warning-700 dark:text-warning-400">Diisi oleh fasiliti. Sahkan dengan surat kelulusan terdahulu.</p>
            @endif
        </x-filament::section>
    @endif

    <x-filament::section compact heading="Maklumat Fasiliti">
        <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($presenter->details() as $label => $value)
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">{{ $label }}</dt>
                    <dd class="mt-1 font-medium break-words whitespace-pre-line text-gray-950 dark:text-white">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    </x-filament::section>

    @foreach ($presenter->lists() as $list)
        <x-filament::section compact :heading="$list['title']">
            @if ($list['rows'] === [])
                <p class="text-sm text-gray-500 dark:text-gray-400">Tiada rekod.</p>
            @elseif ($list['isCards'])
                <ul class="divide-y divide-gray-200 dark:divide-white/10">
                    @foreach ($list['rows'] as $row)
                        <li class="grid gap-3 py-4 first:pt-0 last:pb-0">
                            <p class="font-semibold break-words text-gray-950 dark:text-white">{{ $row[0] }}</p>
                            <dl class="grid grid-cols-2 gap-x-4 gap-y-3 lg:grid-cols-3">
                                @foreach (array_slice($row, 1) as $index => $cell)
                                    <div>
                                        <dt class="text-sm text-gray-500 dark:text-gray-400">{{ $list['columns'][$index + 1] }}</dt>
                                        <dd class="mt-0.5 text-sm font-medium break-words text-gray-950 dark:text-white">{{ $cell }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="overflow-x-auto" tabindex="0" role="region" aria-label="{{ $list['title'] }}">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-white/10">
                                @foreach ($list['columns'] as $column)
                                    <th scope="col" class="px-3 py-2 align-bottom font-medium text-gray-600 dark:text-gray-300">{{ $column }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                            @foreach ($list['rows'] as $row)
                                <tr>
                                    @foreach ($row as $cell)
                                        <td class="px-3 py-2 tabular-nums text-gray-950 dark:text-white">{{ $cell }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                        @if ($list['totals'] !== [])
                            <tfoot>
                                <tr class="border-t border-gray-200 font-semibold dark:border-white/10">
                                    @foreach ($list['totals'] as $total)
                                        <td class="px-3 py-2 tabular-nums text-gray-950 dark:text-white">{{ $total }}</td>
                                    @endforeach
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            @endif
        </x-filament::section>
    @endforeach

    <x-filament::section compact heading="Pengakuan">
        <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($presenter->declaration() as $label => $value)
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">{{ $label }}</dt>
                    <dd class="mt-1 font-medium break-words text-gray-950 dark:text-white">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    </x-filament::section>
</div>
