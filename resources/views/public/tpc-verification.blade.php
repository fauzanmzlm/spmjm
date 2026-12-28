<!DOCTYPE html>
<html lang="ms">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <title>Semakan Sijil TPC · SPMJM</title>
        @vite('resources/css/filament/admin/theme.css')
    </head>
    <body class="fi-body">
        <div class="fi-simple-layout">
            @include('filament.login-identity')
            <div class="fi-simple-main-ctn">
                <main class="fi-simple-main fi-width-lg">
                    <div class="fi-simple-page-content">
                        <div class="fi-simple-header">
                            <h1 class="fi-simple-header-heading">{{ $certificate ? "Sijil TPC {$certificate->tpc_no}" : 'Sijil tidak ditemui' }}</h1>
                            <p class="fi-simple-header-subheading">Semakan Sijil TPC / Certificate Check</p>
                        </div>
                        <div class="fi-login-public-body flex flex-col gap-6">
                            @if ($certificate)
                                <p @class([
                                    'rounded-lg px-4 py-3 text-center text-lg font-bold',
                                    'bg-green-100 text-green-900 dark:bg-green-900 dark:text-green-50' => $isValid,
                                    'bg-red-100 text-red-900 dark:bg-red-900 dark:text-red-50' => ! $isValid,
                                ])>{{ $statusLabel }}</p>
                                <dl class="grid gap-4 text-sm text-gray-800 dark:text-gray-100">
                                    <div>
                                        <dt class="text-gray-600 dark:text-gray-300">Nama / Name</dt>
                                        <dd class="text-base font-semibold">{{ $certificate->nurse->name }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-gray-600 dark:text-gray-300">Tempat amalan / Place of practice</dt>
                                        <dd class="text-base font-semibold">{{ $certificate->placeOfPractice() }}</dd>
                                    </div>
                                    @if ($certificate->is_elective)
                                        <div>
                                            <dt class="text-gray-600 dark:text-gray-300">Jenis / Type</dt>
                                            <dd class="text-base font-semibold">Penempatan elektif / Elective placement</dd>
                                        </div>
                                    @endif
                                    <div>
                                        <dt class="text-gray-600 dark:text-gray-300">Tempoh sah / Valid period</dt>
                                        <dd class="text-base font-semibold">{{ $certificate->starts_on->format('d/m/Y') }} – {{ $certificate->expires_on->format('d/m/Y') }}</dd>
                                    </div>
                                </dl>
                                <div class="grid gap-2 text-sm text-gray-700 dark:text-gray-200">
                                    @if ($isValid)
                                        <p>Sijil ini hanya sah di tempat amalan di atas. Pastikan nama dan gambar pada kad sama dengan pemegangnya.</p>
                                        <p lang="en">This certificate is valid only at the place of practice above. Check that the name and photo on the card match its holder.</p>
                                    @else
                                        <p>Sijil ini tidak sah digunakan hari ini. Untuk pertanyaan, hubungi Unit TPC, Kementerian Kesihatan Malaysia.</p>
                                        <p lang="en">This certificate is not valid for use today. For enquiries, contact the TPC Unit, Ministry of Health Malaysia.</p>
                                    @endif
                                </div>
                            @else
                                <p class="text-sm text-gray-800 dark:text-gray-100">
                                    Pautan ini tidak sepadan dengan mana-mana sijil TPC. Imbas semula kod pada kad, atau hubungi Unit TPC, Kementerian Kesihatan Malaysia.
                                </p>
                                <p class="text-sm text-gray-700 dark:text-gray-200">
                                    This link does not match any TPC certificate.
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
