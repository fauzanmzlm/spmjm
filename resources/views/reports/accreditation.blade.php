<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <title>Pek Akreditasi</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; }
        td, th { border: 1px solid #ccc; padding: 5px; text-align: left; }
    </style>
</head>
<body>
    <h1>Pek Audit / Akreditasi</h1>
    <table>
        <thead>
            <tr>
                <th>{{ \App\Support\Labels::titleCase('Nama') }}</th>
                <th>{{ \App\Support\Labels::titleCase('Wad') }}</th>
                <th>{{ \App\Support\Labels::titleCase('Lesen') }}</th>
                <th>{{ \App\Support\Labels::titleCase('Kelengkapan') }}</th>
                <th>{{ \App\Support\Labels::titleCase('CPD jam') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($nurses as $nurse)
                <tr>
                    <td>{{ $nurse->name }}</td>
                    <td>{{ $nurse->ward?->name }}</td>
                    <td>{{ \App\Support\LicenseRules::statusLabel($nurse) }}</td>
                    <td>{{ $nurse->completeness_score }}%</td>
                    <td>{{ $nurse->cpdRecords->sum('hours') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
