{{-- Explains where warrant posts come from and flags nurses that fall outside every post line. --}}
@php
    $summary = $establishment->summary();
@endphp

<div class="mb-3 flex flex-wrap items-center justify-between gap-3 text-sm text-gray-500 dark:text-gray-400">
    <p>{{ $description }} J = jawatan diwaran, I = isi (jururawat aktif), K = kosong (J − I; negatif bermaksud lebih isi).</p>
    <a href="{{ \App\Filament\Pages\Perjawatan::getUrl() }}" class="font-medium text-primary-600 underline dark:text-primary-400">Kemas kini perjawatan</a>
</div>

@if ($summary['posts'] === 0)
    <div class="mb-4 rounded-xl bg-gray-50 px-4 py-3 text-sm text-gray-600 ring-1 ring-gray-950/5 dark:bg-white/5 dark:text-gray-300 dark:ring-white/10">
        Belum ada jawatan diwaran direkodkan dalam tapisan ini, jadi kosong sama dengan negatif isi. Masukkan waran di halaman Perjawatan.
    </div>
@endif

@include('filament.pages.statistik._data-warning', [
    'message' => $summary['unmapped'] > 0
        ? $summary['unmapped'].' jururawat aktif tidak dikira kerana tiada fasiliti atau gred mereka tiada dalam mana-mana barisan jawatan.'
        : null,
])
