@php
    use App\Support\Labels;

    $completeness = $profile['completeness'];
    $completenessTone = $completeness === 100 ? 'success' : ($completeness >= 50 ? 'warning' : 'danger');
    $licenseTone = str_contains($profile['licenseLabel'], 'aktif') ? 'success' : 'warning';
    $statusTone = ['success' => 'success', 'danger' => 'danger'][$nurse->statusBadgeColor()] ?? 'muted';
@endphp
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <title>Profil {{ $nurse->name }}</title>
    <style>
        @page { margin: 34px 42px 62px; }
        body { margin: 0; font-family: Helvetica, 'DejaVu Sans', sans-serif; font-size: 11px; line-height: 1.3; color: #1f2937; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 0; text-align: left; vertical-align: top; }

        .footer { position: fixed; bottom: -36px; left: 0; right: 0; padding-top: 6px; border-top: 1px solid #d1d5db; font-size: 9px; color: #6b7280; }

        .letterhead { border-bottom: 2px solid #1e3a8a; }
        .letterhead td { padding-bottom: 10px; vertical-align: middle; }
        .letterhead .ministry { font-size: 14px; font-weight: bold; color: #1e3a8a; }
        .letterhead .system { margin-top: 2px; font-size: 10px; color: #4b5563; }
        .letterhead .title { text-align: right; font-size: 17px; font-weight: bold; color: #111827; }
        .letterhead .printed { margin-top: 2px; text-align: right; font-size: 9px; color: #6b7280; }

        .identity { margin-top: 14px; }
        .identity td { vertical-align: middle; }
        .photo { width: 76px; height: 92px; border: 1px solid #d1d5db; }
        .initials { width: 76px; height: 60px; padding-top: 32px; background: #1e3a8a; color: #ffffff; text-align: center; font-size: 24px; font-weight: bold; }
        .name { font-size: 20px; font-weight: bold; color: #111827; }
        .role { margin-top: 5px; font-size: 12px; }
        .place { margin-top: 3px; color: #4b5563; }

        .badge { padding: 2px 7px; font-size: 10px; font-weight: bold; }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-danger { background: #fee2e2; color: #991b1b; }
        .badge-muted { background: #f3f4f6; color: #374151; }
        .tone-success { color: #166534; font-weight: bold; }
        .tone-warning { color: #92400e; font-weight: bold; }
        .tone-danger { color: #991b1b; font-weight: bold; }
        .tone-muted { color: #4b5563; }

        .tiles { margin-top: 14px; border: 1px solid #d1d5db; }
        .tiles td { width: 25%; padding: 9px 10px 10px; border-left: 1px solid #d1d5db; }
        .tiles td:first-child { border-left: 0; }
        .tile-label { font-size: 9px; color: #6b7280; }
        .tile-value { margin-top: 3px; font-size: 13px; font-weight: bold; }
        .tile-note { margin-top: 3px; font-size: 9px; color: #4b5563; }

        .alerts { margin-top: 10px; padding: 8px 10px; background: #fffbeb; border: 1px solid #fcd34d; color: #78350f; }
        .alerts strong { display: block; margin-bottom: 2px; }

        .section { margin-top: 16px; }
        .keep { page-break-inside: avoid; }
        h2 { margin: 0 0 5px; font-size: 12px; color: #1e3a8a; page-break-after: avoid; }

        .fields td { padding: 5px 8px; border: 1px solid #e5e7eb; }
        .fields .label { width: 17%; background: #f8fafc; color: #4b5563; font-size: 10px; }
        .fields .value { width: 33%; color: #111827; }

        .records { table-layout: fixed; }
        .records th { padding: 5px 7px; background: #1e3a8a; color: #ffffff; font-size: 9.5px; }
        .records td { padding: 5px 7px; border-bottom: 1px solid #e5e7eb; font-size: 10px; word-wrap: break-word; }
        .records tr { page-break-inside: avoid; }
        .records .index { width: 5%; color: #6b7280; }
        .records th.index { color: #ffffff; }
        .records tbody tr.striped td { background: #f8fafc; }
        .summary { padding: 6px 7px 0; text-align: right; font-size: 10px; font-weight: bold; }
        .empty { padding: 6px 8px; border: 1px solid #e5e7eb; color: #6b7280; font-size: 10px; }

        .signatures { margin-top: 28px; page-break-inside: avoid; }
        .signatures td { width: 50%; padding-right: 40px; }
        .signature-line { margin-top: 46px; border-top: 1px solid #6b7280; padding-top: 5px; line-height: 1.7; }
    </style>
</head>
<body>
    <div class="footer">
        {{ $nurse->staff_no }} · {{ $nurse->name }} · Mengandungi maklumat peribadi, untuk kegunaan rasmi sahaja.
    </div>

    <table class="letterhead">
        <tr>
            <td style="width: 74px"><img src="{{ public_path('images/jata-negara.png') }}" width="62" alt="Jata Negara"></td>
            <td>
                <div class="ministry">Kementerian Kesihatan Malaysia</div>
                <div class="system">Sistem Pengurusan Maklumat Jururawat Malaysia (SPMJM)</div>
            </td>
            <td style="width: 200px">
                <div class="title">{{ $isBrief ? 'Profil Ringkas' : 'Profil Jururawat' }}</div>
                <div class="printed">Dicetak {{ $printedAt }}</div>
                <div class="printed">{{ $printedBy }}</div>
            </td>
        </tr>
    </table>

    <table class="identity">
        <tr>
            <td style="width: 94px">
                @if ($photo)
                    <img src="{{ $photo }}" class="photo" alt="{{ $nurse->name }}">
                @else
                    <div class="initials">{{ $profile['initials'] }}</div>
                @endif
            </td>
            <td>
                <div class="name">{{ $nurse->name }}</div>
                <div class="role">{{ $nurse->staff_no }} · {{ $nurse->grade?->name ?: 'Tiada gred' }}</div>
                <div class="place">{{ $nurse->ward?->name ?: 'Tiada wad' }}, {{ $nurse->facility?->name ?: 'Tiada fasiliti' }}</div>
            </td>
            <td style="width: 130px; text-align: right">
                <span class="badge badge-{{ $statusTone }}">{{ $profile['statusLabel'] }}</span>
            </td>
        </tr>
    </table>

    <table class="tiles">
        <tr>
            <td>
                <div class="tile-label">{{ Labels::titleCase('Status amalan') }}</div>
                <div class="tile-value tone-{{ $profile['canPractice'] ? 'success' : 'danger' }}">{{ $profile['practiceLabel'] }}</div>
                <div class="tile-note">{{ $profile['practiceReason'] }}</div>
            </td>
            <td>
                <div class="tile-label">{{ Labels::titleCase('Lesen semasa') }}</div>
                <div class="tile-value tone-{{ $licenseTone }}">{{ $profile['licenseLabel'] }}</div>
                <div class="tile-note">{{ $profile['licenseDetail'] }}</div>
            </td>
            <td>
                <div class="tile-label">{{ Labels::titleCase('Kelengkapan') }}</div>
                <div class="tile-value tone-{{ $completenessTone }}">{{ $completeness }}%</div>
                <div class="tile-note">{{ $profile['missing'] ? count($profile['missing']).' item tertunggak' : 'Dokumen wajib dan lesen sah lengkap' }}</div>
            </td>
            <td>
                <div class="tile-label">{{ Labels::titleCase('Taraf jawatan') }}</div>
                <div class="tile-value">{{ $profile['employmentLabel'] }}</div>
                <div class="tile-note">Lantikan {{ $nurse->appointed_at?->format('d/m/Y') ?: '-' }}</div>
            </td>
        </tr>
    </table>

    @if ($profile['alerts'] || $profile['missing'])
        <div class="alerts keep">
            <strong>{{ Labels::titleCase('Perlu tindakan') }}</strong>
            @foreach ($profile['alerts'] as $alert)
                <div>{{ $alert['message'] }}</div>
            @endforeach
            @if ($profile['missing'] && ! $isBrief)
                <div>Item tertunggak: {{ implode(', ', $profile['missing']) }}</div>
            @endif
        </div>
    @endif

    @foreach ($sections as $section)
        @include('reports.partials.'.$section['type'], ['section' => $section])
    @endforeach

    @unless ($isBrief)
        <table class="signatures">
            <tr>
                @foreach (['Disediakan oleh', 'Disahkan oleh'] as $signatory)
                    <td>
                        {{ $signatory }}
                        <div class="signature-line">Nama:<br>Jawatan:<br>Tarikh:</div>
                    </td>
                @endforeach
            </tr>
        </table>
    @endunless
</body>
</html>
