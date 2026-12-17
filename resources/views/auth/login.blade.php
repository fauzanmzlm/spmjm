<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Log masuk · SPMJM</title>
    <link rel="stylesheet" href="{{ asset('yoraui/vendors/mdi/css/materialdesignicons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('yoraui/vendors/css/vendor.bundle.base.css') }}">
    <link rel="stylesheet" href="{{ asset('yoraui/css/vertical-layout-light/style.css') }}">
    <style>
        .auth .brand-logo img { max-width: 220px; width: 100%; height: auto; }
    </style>
    <link rel="shortcut icon" href="{{ asset('images/logo-spmjm-mini.svg') }}">
</head>
<body>
    <div class="container-scroller">
        <div class="container-fluid page-body-wrapper full-page-wrapper">
            <div class="content-wrapper d-flex align-items-center auth px-0">
                <div class="row w-100 mx-0">
                    <div class="col-lg-4 mx-auto">
                        <div class="auth-form-light text-left py-5 px-4 px-sm-5 border">
                            <div class="brand-logo">
                                <img src="{{ asset('images/logo-spmjm.svg') }}" alt="SPMJM">
                            </div>
                            <h4>SPMJM</h4>
                            <h6 class="font-weight-light">Log masuk untuk meneruskan.</h6>
                            <form class="pt-3" method="POST" action="{{ route('login') }}">
                                @csrf
                                <div class="form-group">
                                    <label for="email" class="sr-only">E-mel</label>
                                    <input type="email" name="email" id="email" value="{{ old('email') }}" class="form-control form-control-lg @error('email') is-invalid @enderror" placeholder="E-mel" required autofocus>
                                    @error('email')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="form-group">
                                    <label for="password" class="sr-only">Kata laluan</label>
                                    <input type="password" name="password" id="password" class="form-control form-control-lg @error('password') is-invalid @enderror" placeholder="Kata laluan" required>
                                    @error('password')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="my-2 d-flex justify-content-between align-items-center">
                                    <div class="form-check">
                                        <label class="form-check-label text-muted" for="remember">
                                            <input type="checkbox" name="remember" id="remember" value="1" class="form-check-input" @checked(old('remember'))>
                                            Kekalkan sesi
                                        </label>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <button type="submit" class="btn btn-block btn-primary btn-lg font-weight-medium auth-form-btn">Log masuk</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="{{ asset('yoraui/vendors/js/vendor.bundle.base.js') }}"></script>
</body>
</html>
