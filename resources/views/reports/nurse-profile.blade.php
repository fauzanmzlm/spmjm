<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <title>Profil {{ $nurse->name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
        h1 { font-size: 18px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        td, th { border: 1px solid #ccc; padding: 6px; text-align: left; }
    </style>
</head>
<body>
    <h1>Profil Jururawat</h1>
    <p>{{ $nurse->name }} · {{ $nurse->staff_no }}</p>
    <table>
        <tr><th>{{ \App\Support\Labels::titleCase('No. KP') }}</th><td>{{ \App\Support\AccessScope::maskIc($nurse->ic_no, $user, $nurse) }}</td></tr>
        <tr><th>{{ \App\Support\Labels::titleCase('Gred') }}</th><td>{{ $nurse->grade?->name }}</td></tr>
        <tr><th>{{ \App\Support\Labels::titleCase('Wad') }}</th><td>{{ $nurse->ward?->name }}</td></tr>
        <tr><th>{{ \App\Support\Labels::titleCase('Lesen') }}</th><td>{{ \App\Support\LicenseRules::statusLabel($nurse) }}</td></tr>
        <tr><th>{{ \App\Support\Labels::titleCase('Kelengkapan') }}</th><td>{{ $nurse->completeness_score }}%</td></tr>
        <tr><th>{{ \App\Support\Labels::titleCase('Amalan') }}</th><td>{{ $nurse->practiceLabel() }}</td></tr>
    </table>
</body>
</html>
