<div class="section keep">
    <h2>{{ $section['title'] }}</h2>
    <table class="fields">
        @foreach (array_chunk($section['fields'], 2, true) as $pair)
            <tr>
                @foreach ($pair as $label => $value)
                    <td class="label">{{ \App\Support\Labels::titleCase($label) }}</td>
                    <td class="value" @if (count($pair) === 1) colspan="3" @endif>{{ $value }}</td>
                @endforeach
            </tr>
        @endforeach
    </table>
</div>
