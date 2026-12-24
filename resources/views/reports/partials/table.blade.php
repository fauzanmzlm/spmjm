{{-- Short tables stay on one page; long ones may break between rows and repeat their header. --}}
<div @class(['section', 'keep' => count($section['rows']) <= 8])>
    <h2>{{ $section['title'] }}</h2>
    @if ($section['rows'])
        <table class="records">
            <thead>
                <tr>
                    <th class="index">{{ \App\Support\Labels::titleCase('Bil.') }}</th>
                    @foreach ($section['columns'] as $label => $width)
                        <th style="width: {{ $width * 0.95 }}%">{{ \App\Support\Labels::titleCase($label) }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($section['rows'] as $row)
                    <tr @class(['striped' => $loop->even])>
                        <td class="index">{{ $loop->iteration }}</td>
                        @foreach ($row as $cell)
                            @if (is_array($cell))
                                <td class="tone-{{ $cell['tone'] }}">{{ $cell['text'] }}</td>
                            @else
                                <td>{{ $cell }}</td>
                            @endif
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if ($section['summary'])
            <div class="summary">{{ $section['summary'] }}</div>
        @endif
    @else
        <div class="empty">Tiada rekod.</div>
    @endif
</div>
