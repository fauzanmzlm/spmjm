{{-- A list of labelled values. A reason or address may be long, so it keeps its line breaks. --}}
<dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    @foreach ($facts as $label => $value)
        <div @class(['sm:col-span-2 lg:col-span-3' => $label === 'Alasan'])>
            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ \App\Support\Labels::titleCase($label) }}</dt>
            <dd class="mt-1 font-medium break-words whitespace-pre-line text-gray-950 dark:text-white">{{ $value }}</dd>
        </div>
    @endforeach
</dl>
