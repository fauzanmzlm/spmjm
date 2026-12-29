{{-- In English, because it is read by a nursing board abroad. The wording is ours until the ministry gives a sample. --}}
<div class="flex items-center gap-4 border-b-2 border-gray-800 pb-4">
    <img src="{{ asset('images/jata-negara.png') }}" alt="Jata Negara" class="w-16 shrink-0">
    <div>
        <p class="font-bold">Nursing Board Malaysia</p>
        <p>Ministry of Health Malaysia</p>
    </div>
</div>

<dl class="grid grid-cols-[6rem_1fr]">
    <dt>Reference</dt>
    <dd>LOGS-2026-0004</dd>
    <dt>Date</dt>
    <dd>{{ $date }}</dd>
</dl>

<p class="whitespace-pre-line">Example Nursing Council
1 Example Street, London
United Kingdom</p>

<p class="font-bold">LETTER OF GOOD STANDING</p>

<p>This letter confirms that the nurse named below held a Temporary Practising Certificate (TPC) issued by the Nursing Board Malaysia.</p>

<dl class="divide-y divide-gray-300 border-y border-gray-300">
    @foreach ($rows as $label => $value)
        <div class="grid gap-x-6 py-2 sm:grid-cols-[12rem_1fr]">
            <dt>{{ $label }}</dt>
            <dd class="font-medium break-words">{{ $value }}</dd>
        </div>
    @endforeach
</dl>

<p>According to our records, no disciplinary action has been taken against this nurse during the period stated above.</p>

<div class="pt-6">
    <p class="text-gray-600">[Signature]</p>
    <p class="font-medium">Registrar/Secretary</p>
    <p>Nursing Board Malaysia</p>
</div>
