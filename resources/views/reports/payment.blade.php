<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <title>{{ $payment->isPaid() ? 'Resit' : 'Bil Proforma' }}</title>
    <style>
        @page { margin: 48px 56px 70px; }
        body { margin: 0; font-family: 'DejaVu Sans', sans-serif; font-size: 11px; line-height: 1.5; color: #1f2937; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 0; text-align: left; vertical-align: top; }

        .footer { position: fixed; bottom: -40px; left: 0; right: 0; padding-top: 6px; border-top: 1px solid #d1d5db; font-size: 8px; color: #6b7280; }

        .letterhead { border-bottom: 2px solid #1e3a8a; }
        .letterhead td { padding-bottom: 10px; vertical-align: middle; }
        .ministry { font-size: 14px; font-weight: bold; color: #1e3a8a; }
        .system { margin-top: 2px; font-size: 9px; color: #4b5563; }

        .title { margin: 22px 0 4px; font-size: 18px; font-weight: bold; }
        .simulation { margin: 10px 0 0; padding: 8px 10px; border: 2px solid #b91c1c; font-size: 12px; font-weight: bold; text-align: center; color: #b91c1c; }

        .rows { margin-top: 16px; border: 1px solid #d1d5db; }
        .rows th, .rows td { padding: 8px 10px; border-bottom: 1px solid #d1d5db; }
        .rows th { width: 160px; background: #f3f4f6; font-weight: normal; color: #4b5563; }

        .amount { margin-top: 16px; }
        .amount th, .amount td { padding: 10px; border: 1px solid #d1d5db; }
        .amount th { background: #f3f4f6; font-weight: normal; color: #4b5563; }
        .amount .total { font-size: 14px; font-weight: bold; }
        .right { width: 120px; text-align: right; }
    </style>
</head>
<body>
    <div class="footer">Dijana oleh Sistem Pengurusan Maklumat Jururawat Malaysia (SPMJM). {{ $payment->receipt_no ?? $payment->bill_no }}.</div>

    <table class="letterhead">
        <tr>
            <td style="width: 74px"><img src="{{ public_path('images/jata-negara.png') }}" width="62" alt="Jata Negara"></td>
            <td>
                <div class="ministry">Kementerian Kesihatan Malaysia</div>
                <div class="system">Unit TPC · Perakuan Pengamalan Sementara</div>
            </td>
        </tr>
    </table>

    @if ($payment->isPaid())
        <div class="title">RESIT</div>
        @if ($payment->isSimulated())
            <div class="simulation">SIMULASI, BUKAN RESIT RASMI</div>
        @endif
    @else
        <div class="title">BIL PROFORMA</div>
    @endif

    <table class="rows">
        @if ($payment->isPaid())
            <tr><th>No. resit</th><td>{{ $payment->receipt_no }}</td></tr>
            <tr><th>Tarikh bayaran</th><td>{{ $payment->paid_at->format('d/m/Y H:i') }}</td></tr>
        @endif
        <tr><th>No. bil</th><td>{{ $payment->bill_no }}</td></tr>
        <tr><th>Tarikh bil</th><td>{{ $payment->created_at->format('d/m/Y') }}</td></tr>
        @foreach ($details as $label => $value)
            <tr><th>{{ $label }}</th><td>{{ $value }}</td></tr>
        @endforeach
    </table>

    <table class="amount">
        <tr><th>Perkara</th><th class="right">Jumlah</th></tr>
        <tr><td>{{ $payment->description }}</td><td class="right total">{{ $payment->amountLabel() }}</td></tr>
    </table>
</body>
</html>
