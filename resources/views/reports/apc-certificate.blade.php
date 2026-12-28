<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <title>Perakuan Pengamalan Jururawat Tahunan</title>
    <style>
        @page { margin: 56px 78px 60px; }
        body { margin: 0; font-family: 'DejaVu Serif', serif; font-size: 11.5px; line-height: 1.45; color: #111827; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 0; vertical-align: top; }

        .stamp { position: fixed; top: 700px; left: 0; right: 0; text-align: center; font-size: 120px; font-weight: bold; color: #dbe3e6; }
        .footer { position: fixed; bottom: -30px; left: 0; right: 0; text-align: center; font-size: 8px; color: #4b5563; }

        .number { text-align: right; font-weight: bold; }
        .centre { text-align: center; }
        .schedule { margin-top: 44px; font-style: italic; }
        .title { margin-top: 26px; font-weight: bold; }
        .regulation { font-style: italic; }
        .certifies { margin-top: 36px; }
        .strong { font-weight: bold; }
        .spaced { margin-top: 16px; }

        .body { margin: 26px 0 0; line-height: 2.1; text-align: justify; }
        .signing { margin-top: 56px; }
        .signing .details td { padding: 2px 0; }
        .signing .label { width: 72px; }
        .registrar { width: 46%; text-align: center; }

        .check { margin-top: 52px; border-top: 1px dashed #9ca3af; }
        .check td { padding-top: 16px; vertical-align: middle; font-size: 9.5px; }
    </style>
</head>
<body>
    @if ($isDraft)
        <div class="stamp">DRAF</div>
    @endif

    <div class="footer">Dokumen ini dijana oleh komputer. Tandatangan tidak diperlukan.</div>

    <div class="number">No. {{ $number ?? 'diberi semasa kelulusan' }}</div>

    <div class="centre">
        <div class="schedule">JADUAL KEEMPAT</div>

        <div class="title">PERATURAN-PERATURAN PENDAFTARAN JURURAWAT 1985</div>
        <div class="regulation">(Peraturan 8)</div>
        <div class="title" style="margin-top: 10px">PERAKUAN PENGAMALAN JURURAWAT TAHUNAN</div>

        <div class="certifies">Ini adalah untuk memperakui bahawa</div>
        <div class="strong" style="margin-top: 8px">{{ $name }}</div>
        <div class="strong">(NO. KP : {{ $icNo }})</div>

        <div class="spaced">telah didaftarkan sebagai seorang</div>
        <div class="strong">{{ $title }}</div>
        <div class="spaced">dalam bahagian am bagi</div>
        <div class="strong spaced">{{ $title }}</div>
    </div>

    <p class="body">
        Daftar Jururawat yang disenggara oleh Lembaga Jururawat Malaysia dan yang Nombor Pendaftarannya ialah
        <strong>{{ $ljmNo }}</strong> adalah dengan ini diberi kuasa untuk menjalankan amalan kejururawatan di Malaysia.
    </p>
    <p class="body" style="margin-top: 12px">Tarikh habis tempoh perakuan ini ialah <strong>{{ $expiresOn }}</strong></p>

    <table class="signing">
        <tr>
            <td>
                <table class="details">
                    <tr><td class="label">Tarikh</td><td>: <strong>{{ $issuedOn ?? 'Belum diluluskan' }}</strong></td></tr>
                    @if ($receipt)
                        <tr><td class="label">No. Resit</td><td>: <strong>{{ $receipt->receipt_no }}</strong></td></tr>
                        <tr><td class="label">Amaun</td><td>: <strong>{{ $receipt->amountLabel() }}</strong></td></tr>
                    @endif
                </table>
            </td>
            <td class="registrar">
                @if ($registrarName)
                    <div>{{ mb_strtoupper($registrarName) }}</div>
                @endif
                <div>Pendaftar,</div>
                <div>Lembaga Jururawat</div>
                <div>Malaysia</div>
            </td>
        </tr>
    </table>

    @if ($qrCode)
        <table class="check">
            <tr>
                <td style="width: 92px"><img src="{{ $qrCode }}" width="78" alt="Kod QR"></td>
                <td>
                    <strong>Sah mulai {{ $startsOn }}.</strong><br>
                    Imbas kod ini untuk menyemak status terkini perakuan.
                </td>
            </tr>
        </table>
    @endif
</body>
</html>
