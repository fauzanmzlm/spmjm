@php
    $valueFont = $needsWideFont ? "font-family: 'DejaVu Sans', sans-serif;" : '';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Temporary Practising Certificate</title>
    <style>
        @page { margin: 0; }
        body { margin: 0; font-family: Helvetica, Arial, sans-serif; font-size: 7.5pt; line-height: 1.25; color: #111111; }
        table { border-collapse: collapse; }
        td { padding: 0; vertical-align: top; }

        /* Both faces side by side: cut along the solid line, then fold along the dashed one. */
        .caption { position: absolute; top: 19mm; width: 86mm; text-align: center; font-size: 7pt; color: #6b7280; }
        .cut { position: absolute; top: 24mm; left: 19mm; width: 172mm; height: 54mm; border: 0.2mm solid #888888; }
        .fold { position: absolute; top: 24mm; left: 105mm; width: 0; height: 54mm; border-left: 0.2mm dashed #888888; }
        .face { position: absolute; top: 24mm; width: 86mm; height: 54mm; overflow: hidden; }
        .front { left: 19mm; }
        .back { left: 105mm; }

        .stamp { position: absolute; top: 15mm; left: 0; width: 86mm; text-align: center; font-size: 46pt; font-weight: bold; letter-spacing: 3mm; color: #f6d5d5; }
        .emblem { position: absolute; top: 3.5mm; left: 5mm; width: 13.6mm; height: 20.1mm; }
        .photo { position: absolute; top: 25.2mm; left: 3.4mm; width: 17mm; height: 21.86mm; border: 0.2mm solid #777777; }
        .details { position: absolute; top: 3.6mm; left: 24mm; width: 59.5mm; }
        .board { margin-bottom: 1mm; font-size: 8.5pt; font-weight: bold; }
        .line { margin-bottom: 0.8mm; }
        .label { color: #444444; }
        .signature { position: absolute; top: 45mm; left: 41mm; width: 42mm; padding-top: 0.6mm; border-top: 0.3mm dotted #333333; text-align: center; font-size: 6.5pt; line-height: 1.2; }

        .statement { position: absolute; top: 4mm; left: 4mm; width: 78mm; font-size: 8pt; }
        .issued { margin-top: 2.5mm; }
        .scan { position: absolute; top: 46.5mm; left: 4mm; width: 54mm; font-size: 6.5pt; color: #333333; }
        .code { position: absolute; top: 32.5mm; left: 64.5mm; width: 17.5mm; height: 17.5mm; }

        .record { position: absolute; top: 90mm; left: 19mm; width: 172mm; font-size: 9pt; }
        .record td { padding-bottom: 1.6mm; }
        .record .label { width: 38mm; }
        .hint { position: absolute; top: 145mm; left: 19mm; width: 172mm; font-size: 7.5pt; color: #6b7280; }
    </style>
</head>
<body>
    <div class="caption" style="left: 19mm">Front</div>
    <div class="caption" style="left: 105mm">Back</div>

    <div class="face front">
        @if ($isDraft)
            <div class="stamp">DRAF</div>
        @endif
        <img class="emblem" src="{{ public_path('images/lambang-jururawat-berdaftar.png') }}" alt="">
        @if ($photo)
            <img class="photo" src="{{ $photo }}" alt="">
        @else
            <div class="photo"></div>
        @endif
        <div class="details">
            <div class="board">NURSING BOARD MALAYSIA<br>MINISTRY OF HEALTH MALAYSIA</div>
            <div class="line"><span class="label">Temporary Practising Certificate No:</span> <strong>{{ $number }}</strong></div>
            <div class="line" style="{{ $valueFont }} font-size: {{ $nameSize }}"><span class="label" style="font-family: Helvetica; font-size: 7.5pt">Name:</span> {{ $name }}</div>
            <div class="line"><span class="label">Passport No:</span> {{ $passportNo }}</div>
            <div class="line"><span class="label">Valid Date:</span> {{ $validFrom ? "{$validFrom} to {$validTo}" : \App\Support\Tpc\CertificateCard::TO_BE_SET }}</div>
            <div class="line"><span class="label">Position:</span> {{ $position }}@if ($isElective) <strong>(ELECTIVE)</strong>@endif</div>
        </div>
        <div class="signature">Registrar<br>Nursing Board Malaysia</div>
    </div>

    <div class="face back">
        @if ($isDraft)
            <div class="stamp">DRAF</div>
        @endif
        <div class="statement">
            This Temporary Practising Certificate is to enable the holder to practice as a "{{ $position }}" at
            <strong style="{{ $valueFont }} font-size: {{ $facilitySize }}">{{ $facility }}</strong> only{{ $isElective ? ', for an elective placement' : '' }}.
            <div class="issued"><span class="label">Date of Issue:</span> {{ $issuedOn }}</div>
        </div>
        @if ($qrCode)
            <div class="scan">Scan to check that this certificate is still valid.</div>
            <img class="code" src="{{ $qrCode }}" alt="">
        @endif
    </div>

    <div class="cut"></div>
    <div class="fold"></div>

    <table class="record">
        <tr><td class="label">TPC No:</td><td>{{ $number }}</td></tr>
        <tr><td class="label">Name:</td><td style="{{ $valueFont }}">{{ $name }}</td></tr>
        <tr><td class="label">Passport No:</td><td>{{ $passportNo }}</td></tr>
        <tr><td class="label">Place of Practice:</td><td style="{{ $valueFont }}">{{ $facility }}</td></tr>
        <tr><td class="label">Valid Date:</td><td>{{ $validFrom ? "{$validFrom} - {$validTo}" : \App\Support\Tpc\CertificateCard::TO_BE_SET }}</td></tr>
        <tr><td class="label">Position:</td><td>{{ mb_strtoupper($position) }}{{ $isElective ? ' (ELECTIVE)' : '' }}</td></tr>
        <tr><td class="label">Issue Date:</td><td>{{ $issuedOn }}</td></tr>
    </table>
    <div class="hint">Print at actual size (100%). Cut along the solid line, fold along the dashed line, then laminate. Keep this part for your records.</div>
</body>
</html>
