{{-- The layout is ours. The real certificate comes from the registration module, which is not built yet. --}}
<div class="grid justify-items-center gap-3 text-center">
    <img src="{{ asset('images/jata-negara.png') }}" alt="Jata Negara" class="w-24">
    <div>
        <p class="font-bold">Lembaga Jururawat Malaysia</p>
        <p>Kementerian Kesihatan Malaysia</p>
    </div>
    <p class="mt-4 text-xl font-bold">PERAKUAN PENDAFTARAN</p>
</div>

<div class="grid gap-3 text-center">
    <p>Dengan ini diperakui bahawa</p>
    <p class="text-lg font-bold break-words">AINA SOFEA BINTI CONTOH</p>
    <p>telah didaftarkan sebagai Jururawat Berdaftar dengan Lembaga Jururawat Malaysia.</p>
</div>

<dl class="divide-y divide-gray-300 border-y border-gray-300">
    @foreach ([...$rows, 'Tarikh pendaftaran' => $date] as $label => $value)
        <div class="grid gap-x-6 py-2 sm:grid-cols-[12rem_1fr]">
            <dt>{{ $label }}</dt>
            <dd class="font-medium break-words">{{ $value }}</dd>
        </div>
    @endforeach
</dl>

<div class="pt-6">
    <p class="text-gray-600">[Tandatangan]</p>
    <p class="font-medium">Pendaftar/Setiausaha</p>
    <p>Lembaga Jururawat Malaysia</p>
</div>
