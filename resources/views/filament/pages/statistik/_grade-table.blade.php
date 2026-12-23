{{--
    Grade-by-column table in the layout of the AHK returns.
    $result: array{groups: list<array{label, rows: list<array{label, indent?: bool, cells}>, total}>, total}
    $columnGroups: list<array{label: string|null, columns: array<string, string>}>
    $rowHeader: optional first column heading; $emptyMessage: optional text when there are no groups.
    $columnTones: optional map of group label, or stand-alone column label, to tone classes.
    $emphasizeRows: optional stronger scheme, subtotal, grand-total, and zero-value styling.
    A null cell is left blank; a negative cell (more filled than posts) is shown in red.
--}}
@php
    $rowHeader ??= 'Jawatan / Gred';
    $emptyMessage ??= 'Tiada gred dalam katalog.';
    $columnTones ??= [];
    $emphasizeRows ??= false;
    $cellClasses = fn (?int $value): array => [
        ($emphasizeRows ? 'text-gray-400 dark:text-gray-500' : 'text-gray-300 dark:text-gray-600') => $value === 0,
        'text-danger-600 dark:text-danger-400' => $value !== null && $value < 0,
    ];
    $columnCount = collect($columnGroups)->sum(fn (array $group): int => count($group['columns']));
    $toneFor = function (array $group) use ($columnTones): ?array {
        if ($columnTones === []) {
            return null;
        }

        if ($group['label'] !== null) {
            return $columnTones[$group['label']] ?? null;
        }

        return $columnTones[array_values($group['columns'])[0] ?? ''] ?? null;
    };
    $isEmphasizedColumn = fn (array $group, string $label): bool => $label === 'Jumlah' || $group['label'] === null;
    $defaultGroupBorder = 'border-s border-gray-200 dark:border-white/10';
@endphp

<div class="overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
    <table class="w-full text-sm whitespace-nowrap tabular-nums">
        <thead class="bg-gray-50 text-gray-600 dark:bg-white/5 dark:text-gray-300">
            <tr>
                <th rowspan="2" @class([
                    'sticky start-0 px-3 py-2 text-start font-medium',
                    'bg-slate-200 text-slate-800 dark:bg-slate-700 dark:text-slate-100' => $emphasizeRows,
                    'bg-gray-50 dark:bg-gray-800' => ! $emphasizeRows,
                ])>{{ $rowHeader }}</th>
                @foreach ($columnGroups as $group)
                    @php
                        $tone = $toneFor($group);
                    @endphp
                    @if ($group['label'] === null)
                        @foreach ($group['columns'] as $label)
                            <th rowspan="2" @class([
                                'px-3 py-2 text-end font-medium',
                                $tone['border'] ?? $defaultGroupBorder,
                                $tone['header'] ?? null,
                                'font-semibold' => $tone !== null && $isEmphasizedColumn($group, $label),
                            ])>{{ $label }}</th>
                        @endforeach
                    @else
                        <th colspan="{{ count($group['columns']) }}" @class([
                            'px-3 py-2 text-center font-medium',
                            $tone['border'] ?? $defaultGroupBorder,
                            $tone['header'] ?? null,
                        ])>{{ $group['label'] }}</th>
                    @endif
                @endforeach
            </tr>
            <tr>
                @foreach ($columnGroups as $group)
                    @php
                        $tone = $toneFor($group);
                    @endphp
                    @if ($group['label'] !== null)
                        @foreach ($group['columns'] as $label)
                            <th @class([
                                'px-3 py-2 text-end text-xs font-medium',
                                ($tone['border'] ?? $defaultGroupBorder) => $loop->first,
                                ($tone['headerTotal'] ?? $tone['header'] ?? null) => $tone !== null && $isEmphasizedColumn($group, $label),
                                ($tone['header'] ?? null) => $tone !== null && ! $isEmphasizedColumn($group, $label),
                                'font-semibold' => $tone !== null && $isEmphasizedColumn($group, $label),
                            ])>{{ $label }}</th>
                        @endforeach
                    @endif
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($result['groups'] as $group)
                <tr @class([
                    'bg-slate-200 dark:bg-white/10' => $emphasizeRows,
                    'bg-gray-50/60 dark:bg-white/5' => ! $emphasizeRows,
                ])>
                    <td @class([
                        'px-3 py-2 text-xs font-semibold uppercase tracking-wide',
                        'text-slate-700 dark:text-slate-200' => $emphasizeRows,
                        'text-gray-500 dark:text-gray-400' => ! $emphasizeRows,
                    ]) colspan="{{ $columnCount + 1 }}">{{ $group['label'] }}</td>
                </tr>
                @foreach ($group['rows'] as $row)
                    @php
                        $rowOdd = $loop->odd;
                    @endphp
                    <tr class="border-t border-gray-100 dark:border-white/5">
                        <td @class([
                            'sticky start-0 py-1.5',
                            'bg-gray-50 dark:bg-gray-800' => $emphasizeRows && $rowOdd,
                            'bg-white dark:bg-gray-900' => ! $emphasizeRows || ! $rowOdd,
                            'ps-8 pe-3 text-xs text-gray-500 dark:text-gray-400' => $row['indent'] ?? false,
                            'px-3 text-gray-950 dark:text-white' => ! ($row['indent'] ?? false),
                        ])>{{ $row['label'] }}</td>
                        @foreach ($columnGroups as $columnGroup)
                            @php
                                $tone = $toneFor($columnGroup);
                            @endphp
                            @foreach ($columnGroup['columns'] as $key => $label)
                                <td @class([
                                    'px-3 py-1.5 text-end',
                                    ($tone['border'] ?? $defaultGroupBorder) => $loop->first,
                                    'text-xs' => $row['indent'] ?? false,
                                    ($tone['total'] ?? null) => $tone !== null && $isEmphasizedColumn($columnGroup, $label),
                                    ($tone['cellAlt'] ?? null) => $tone !== null && ! $isEmphasizedColumn($columnGroup, $label) && $rowOdd,
                                    ($tone['cell'] ?? null) => $tone !== null && ! $isEmphasizedColumn($columnGroup, $label) && ! $rowOdd,
                                    ...$cellClasses($row['cells'][$key]),
                                ])>{{ $row['cells'][$key] }}</td>
                            @endforeach
                        @endforeach
                    </tr>
                @endforeach
                <tr @class([
                    'border-t font-medium',
                    'border-slate-300 bg-slate-100 dark:border-white/15 dark:bg-white/10' => $emphasizeRows,
                    'border-gray-200 dark:border-white/10' => ! $emphasizeRows,
                ])>
                    <td @class([
                        'sticky start-0 px-3 py-1.5',
                        'bg-slate-100 dark:bg-gray-800' => $emphasizeRows,
                        'bg-white dark:bg-gray-900' => ! $emphasizeRows,
                    ])>Jumlah {{ $group['label'] }}</td>
                    @foreach ($columnGroups as $columnGroup)
                        @php
                            $tone = $toneFor($columnGroup);
                        @endphp
                        @foreach ($columnGroup['columns'] as $key => $label)
                            <td @class([
                                'px-3 py-1.5 text-end',
                                ($tone['border'] ?? $defaultGroupBorder) => $loop->first,
                                'text-danger-600 dark:text-danger-400' => $group['total'][$key] < 0,
                            ])>{{ $group['total'][$key] }}</td>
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
            <tr @class([
                'border-t-2 font-semibold',
                'border-blue-200 bg-blue-50 dark:border-blue-400/30 dark:bg-blue-500/15' => $emphasizeRows,
                'border-gray-300 bg-gray-50 dark:border-white/20 dark:bg-white/5' => ! $emphasizeRows,
            ])>
                <td @class([
                    'sticky start-0 px-3 py-2',
                    'bg-blue-50 dark:bg-blue-950' => $emphasizeRows,
                    'bg-gray-50 dark:bg-gray-800' => ! $emphasizeRows,
                ])>Jumlah keseluruhan</td>
                @foreach ($columnGroups as $columnGroup)
                    @php
                        $tone = $toneFor($columnGroup);
                    @endphp
                    @foreach ($columnGroup['columns'] as $key => $label)
                        <td @class([
                            'px-3 py-2 text-end',
                            ($tone['border'] ?? $defaultGroupBorder) => $loop->first,
                            'text-danger-600 dark:text-danger-400' => $result['total'][$key] < 0,
                        ])>{{ $result['total'][$key] }}</td>
                    @endforeach
                @endforeach
            </tr>
        </tfoot>
    </table>
</div>
