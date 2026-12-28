<!DOCTYPE html>
<html lang="ms">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <title>Semakan APC · SPMJM</title>
        @vite('resources/css/filament/admin/theme.css')
    </head>
    <body class="fi-body">
        <div class="fi-simple-layout">
            @include('filament.login-identity')
            <div class="fi-simple-main-ctn">
                <main class="fi-simple-main fi-width-lg">
                    <div class="fi-simple-page-content">
                        <div class="fi-simple-header">
                            <h1 class="fi-simple-header-heading">{{ $license ? "APC {$license->license_no}" : 'Sijil tidak ditemui' }}</h1>
                            <p class="fi-simple-header-subheading">Semakan Perakuan Pengamalan Tahunan / Annual Practising Certificate Check</p>
                        </div>
                        <div class="fi-login-public-body flex flex-col gap-6">
                            @if ($license)
                                <p @class([
                                    'rounded-lg px-4 py-3 text-center text-lg font-bold',
                                    'bg-green-100 text-green-900 dark:bg-green-900 dark:text-green-50' => $isValid,
                                    'bg-red-100 text-red-900 dark:bg-red-900 dark:text-red-50' => ! $isValid,
                                ])>{{ $statusLabel }}</p>
                                <dl class="grid gap-4 text-sm text-gray-800 dark:text-gray-100">
                                    <div>
                                        <dt class="text-gray-600 dark:text-gray-300">Nama / Name</dt>
                                        <dd class="text-base font-semibold">{{ $license->nurse->name }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-gray-600 dark:text-gray-300">Tempat amalan / Place of practice</dt>
                                        <dd class="text-base font-semibold">{{ $license->practice_place ?? '-' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-gray-600 dark:text-gray-300">Tempoh sah / Valid period</dt>
                                        <dd class="text-base font-semibold">{{ $license->starts_at?->format('d/m/Y') }} – {{ $license->expires_at?->format('d/m/Y') }}</dd>
                                    </div>
                                </dl>
                                <div class="grid gap-2 text-sm text-gray-700 dark:text-gray-200">
                                    @if ($isValid)
                                        <p>Pemegang perakuan ini boleh mengamalkan kejururawatan di Malaysia hari ini. Pastikan nama di atas sama dengan nama pada sijil dan kad pengenalan pemegangnya.</p>
                                        <p lang="en">The holder may practise nursing in Malaysia today. Check that the name above matches the certificate and the holder’s identity card.</p>
                                    @else
                                        <p>Perakuan ini tidak sah digunakan hari ini. Untuk pertanyaan, hubungi Unit APC, Lembaga Jururawat Malaysia.</p>
                                        <p lang="en">This certificate is not valid for use today. For enquiries, contact the APC Unit, Nursing Board Malaysia.</p>
                                    @endif
                                </div>
                            @else
                                <p class="text-sm text-gray-800 dark:text-gray-100">
                                    Pautan ini tidak sepadan dengan mana-mana APC. Imbas semula kod pada sijil, atau hubungi Unit APC, Lembaga Jururawat Malaysia.
                                </p>
                                <p class="text-sm text-gray-700 dark:text-gray-200">
                                    This link does not match any annual practising certificate.
                                </p>
                            @endif
                        </div>
                    </div>
                </main>
            </div>
            @include('filament.login-footer')
        </div>
    </body>
</html>
