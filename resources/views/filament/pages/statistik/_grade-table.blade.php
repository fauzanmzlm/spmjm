{{--
    Grade-by-column table in the layout of the AHK returns.
    $result: array{groups: list<array{label, rows: list<array{label, indent?: bool, cells}>, total}>, total}
    $columnGroups: list<array{label: string|null, columns: array<string, string>}>
    $rowHeader: optional first column heading; $emptyMessage: optional text when there are no groups.
    A null cell is left blank; a negative cell (more filled than posts) is shown in red.
--}}
@php
    $rowHeader ??= 'Jawatan / Gred';
    $emptyMessage ??= 'Tiada gred dalam katalog.';
    $cellClasses = fn (?int $value): array => [
        'text-gray-300 dark:text-gray-600' => $value === 0,
        'text-danger-600 dark:text-danger-400' => $value !== null && $value < 0,
    ];
    $columnCount = collect($columnGroups)->sum(fn (array $group): int => count($group['columns']));
@endphp

<div class="overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
    <table class="w-full text-sm whitespace-nowrap tabular-nums">
        <thead class="bg-gray-50 text-gray-600 dark:bg-white/5 dark:text-gray-300">
            <tr>
                <th rowspan="2" class="sticky start-0 bg-gray-50 px-3 py-2 text-start font-medium dark:bg-gray-800">{{ $rowHeader }}</th>
                @foreach ($columnGroups as $group)
                    @if ($group['label'] === null)
                        @foreach ($group['columns'] as $label)
                            <th rowspan="2" class="border-s border-gray-200 px-3 py-2 text-end font-medium dark:border-white/10">{{ $label }}</th>
                        @endforeach
                    @else
                        <th colspan="{{ count($group['columns']) }}" class="border-s border-gray-200 px-3 py-2 text-center font-medium dark:border-white/10">{{ $group['label'] }}</th>
                    @endif
                @endforeach
            </tr>
            <tr>
                @foreach ($columnGroups as $group)
                    @if ($group['label'] !== null)
                        @foreach ($group['columns'] as $label)
                            <th @class([
                                'px-3 py-2 text-end text-xs font-medium',
                                'border-s border-gray-200 dark:border-white/10' => $loop->first,
                            ])>{{ $label }}</th>
                        @endforeach
                    @endif
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($result['groups'] as $group)
                <tr class="bg-gray-50/60 dark:bg-white/5">
                    <td colspan="{{ $columnCount + 1 }}" class="px-3 py-2 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ $group['label'] }}</td>
                </tr>
                @foreach ($group['rows'] as $row)
                    <tr class="border-t border-gray-100 dark:border-white/5">
                        <td @class([
                            'sticky start-0 bg-white py-1.5 dark:bg-gray-900',
                            'ps-8 pe-3 text-xs text-gray-500 dark:text-gray-400' => $row['indent'] ?? false,
                            'px-3 text-gray-950 dark:text-white' => ! ($row['indent'] ?? false),
                        ])>{{ $row['label'] }}</td>
                        @foreach ($columnGroups as $columnGroup)
                            @foreach ($columnGroup['columns'] as $key => $label)
                                <td @class([
                                    'px-3 py-1.5 text-end',
                                    'border-s border-gray-200 dark:border-white/10' => $loop->first,
                                    'text-xs' => $row['indent'] ?? false,
                                    ...$cellClasses($row['cells'][$key]),
                                ])>{{ $row['cells'][$key] }}</td>
                            @endforeach
                        @endforeach
                    </tr>
                @endforeach
                <tr class="border-t border-gray-200 font-medium dark:border-white/10">
                    <td class="sticky start-0 bg-white px-3 py-1.5 dark:bg-gray-900">Jumlah {{ $group['label'] }}</td>
                    @foreach ($columnGroups as $columnGroup)
                        @foreach ($columnGroup['columns'] as $key => $label)
                            <td @class(['px-3 py-1.5 text-end', 'border-s border-gray-200 dark:border-white/10' => $loop->first, 'text-danger-600 dark:text-danger-400' => $group['total'][$key] < 0])>{{ $group['total'][$key] }}</td>
                        @endforeach
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $columnCount + 1 }}" class="px-3 py-4 text-gray-500">{{ $emptyMessage }}</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="border-t-2 border-gray-300 bg-gray-50 font-semibold dark:border-white/20 dark:bg-white/5">
                <td class="sticky start-0 bg-gray-50 px-3 py-2 dark:bg-gray-800">Jumlah keseluruhan</td>
                @foreach ($columnGroups as $columnGroup)
                    @foreach ($columnGroup['columns'] as $key => $label)
                        <td @class(['px-3 py-2 text-end', 'border-s border-gray-200 dark:border-white/10' => $loop->first, 'text-danger-600 dark:text-danger-400' => $result['total'][$key] < 0])>{{ $result['total'][$key] }}</td>
                    @endforeach
                @endforeach
            </tr>
        </tfoot>
    </table>
</div>
