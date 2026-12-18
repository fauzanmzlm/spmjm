<div class="d-flex align-items-start justify-content-between flex-wrap mb-3">
    <div>
        <h6 class="card-title mb-1">{{ $tajuk }}</h6>
        <p class="text-muted mb-0">{{ $ringkas }}</p>
    </div>
    <button type="button" class="btn btn-sm btn-outline-primary js-eksport-excel mt-2"
        data-jadual="{{ $jadual }}"
        data-fail="{{ $fail }}"
        data-tajuk="{{ $borang }} · {{ $tajuk }}"
        data-tempoh="JKN Kedah · Bacaan terakhir Disember 2024">
        <i class="mdi mdi-file-excel"></i> Eksport Excel
    </button>
</div>
<p class="mb-2"><strong>Belum dibina</strong></p>
<p class="text-muted mb-3">Jadual dan kiraan laporan ini menyusul. Bacaan terakhir dalam contoh buku kerja masih Disember 2024, dan kitaran Jun 2025 serta Jun 2026 tiada.</p>
<div class="table-responsive">
    <table class="table mb-0" id="{{ $jadual }}">
        <thead>
            <tr>
                <th>Borang</th>
                <th>Perkara</th>
                <th>Bacaan terakhir</th>
                <th>Kitaran</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $borang }}</td>
                <td>{{ $tajuk }}</td>
                <td>Disember 2024</td>
                <td>Jun dan Disember</td>
                <td>Luput. Kitaran Jun 2025 dan Jun 2026 tiada.</td>
            </tr>
        </tbody>
    </table>
</div>
