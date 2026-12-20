<!DOCTYPE html>
<html lang="ms">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} · SPMJM</title>
        @vite('resources/css/filament/admin/theme.css')
    </head>
    <body class="fi-body">
        <div class="fi-simple-layout">
            <div class="fi-simple-main-ctn">
                <main class="fi-simple-main fi-width-lg">
                    <div class="fi-simple-page-content">
                        <div class="fi-simple-header">
                            @include('filament.login-brand')
                            <h1 class="fi-simple-header-heading">{{ $title }}</h1>
                            <p class="fi-simple-header-subheading">Belum dibina</p>
                        </div>
                        <div class="fi-login-public-body">
                            <p class="text-center text-sm text-gray-800 dark:text-gray-100">
                                Halaman ini belum dibina. Kandungan akan ditambah kemudian.
                            </p>
                            <p class="mt-6 text-center">
                                <a href="{{ url('/admin/login') }}" class="text-sm font-medium text-blue-800 hover:underline dark:text-blue-300">
                                    Kembali ke Log Masuk
                                </a>
                            </p>
                        </div>
                    </div>
                </main>
            </div>
            @include('filament.login-footer')
        </div>
    </body>
</html>
