<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <title>Surat Pengekalan Nama (RON)</title>
    <style>
        @page { margin: 48px 56px 70px; }
        body { margin: 0; font-family: 'DejaVu Sans', sans-serif; font-size: 11px; line-height: 1.5; color: #1f2937; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 0; text-align: left; vertical-align: top; }
        p { margin: 0 0 12px; }

        .footer { position: fixed; bottom: -40px; left: 0; right: 0; padding-top: 6px; border-top: 1px solid #d1d5db; font-size: 8px; color: #6b7280; }
        .stamp { position: fixed; top: 620px; left: 0; right: 0; text-align: center; font-size: 110px; font-weight: bold; color: #d5dbe5; }

        .letterhead { border-bottom: 2px solid #1e3a8a; }
        .letterhead td { padding-bottom: 10px; vertical-align: middle; }
        .ministry { font-size: 14px; font-weight: bold; color: #1e3a8a; }
        .system { margin-top: 2px; font-size: 9px; color: #4b5563; }

        .reference { margin: 18px 0; }
        .reference .label { width: 90px; color: #4b5563; }
        .subject { margin-bottom: 14px; font-weight: bold; text-transform: uppercase; }

        .terms { margin: 4px 0 16px; border: 1px solid #d1d5db; }
        .terms th, .terms td { padding: 8px 10px; border-bottom: 1px solid #d1d5db; }
        .terms th { width: 160px; background: #f3f4f6; font-weight: normal; color: #4b5563; }
        .terms td { font-weight: bold; }

        .signature { margin-top: 34px; }
        .signature .name { font-weight: bold; }
        .muted { color: #6b7280; }
    </style>
</head>
<body>
    @if ($isDraft)
        <div class="stamp">DRAF</div>
    @endif

    <div class="footer">Dijana oleh Sistem Pengurusan Maklumat Jururawat Malaysia (SPMJM). Dokumen ini dijana oleh komputer. Tandatangan tidak diperlukan.</div>

    <table class="letterhead">
        <tr>
            <td style="width: 74px"><img src="{{ public_path('images/jata-negara.png') }}" width="62" alt="Jata Negara"></td>
            <td>
                <div class="ministry">Lembaga Jururawat Malaysia</div>
                <div class="system">Kementerian Kesihatan Malaysia</div>
            </td>
        </tr>
    </table>

    <table class="reference">
        <tr><td class="label">No. rujukan</td><td>{{ $referenceNo }}</td></tr>
        <tr><td class="label">Tarikh</td><td>{{ $date ?? 'Belum diluluskan' }}</td></tr>
    </table>

    <p>Tuan/Puan,</p>

    <div class="subject">Pengekalan nama dalam Daftar Jururawat (Retention of Name)</div>

    <p>Dengan ini dimaklumkan bahawa nama jururawat berikut dikekalkan dalam Daftar Jururawat bagi tempoh yang dinyatakan.</p>

    <table class="terms">
        @foreach ($rows as $label => $value)
            <tr><th>{{ $label }}</th><td>{{ $value }}</td></tr>
        @endforeach
    </table>

    <p>Pemegang RON tidak dibenarkan mengamalkan kejururawatan di Malaysia tanpa APC yang sah.</p>

    <p>Sekian, terima kasih.</p>

    <div class="signature">
        @if ($isDraft)
            <div class="muted">Nama Pendaftar dipaparkan selepas permohonan diluluskan.</div>
        @else
            <div class="name">{{ $registrarName }}</div>
        @endif
        <div>Pendaftar</div>
        <div>Lembaga Jururawat Malaysia</div>
    </div>
</body>
</html>
