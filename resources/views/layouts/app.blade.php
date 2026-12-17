<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>@yield('title', 'SPMJM')</title>
    <link rel="stylesheet" href="{{ asset('yoraui/vendors/mdi/css/materialdesignicons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('yoraui/vendors/css/vendor.bundle.base.css') }}">
    <link rel="stylesheet" href="{{ asset('yoraui/css/vertical-layout-light/style.css') }}">
    <style>
        .navbar .navbar-brand-wrapper .navbar-brand.brand-logo img { width: 180px; height: auto; }
        .navbar .navbar-menu-wrapper .navbar-nav .nav-item.nav-profile img { object-fit: cover; }
        .auth .brand-logo img { max-width: 220px; height: auto; }
        .sidebar .nav .nav-item .nav-link {
            white-space: normal;
            height: auto;
            min-height: 2.5rem;
            padding-top: 0.35rem;
            padding-bottom: 0.35rem;
        }
        .sidebar .nav .nav-item .nav-link .menu-title {
            line-height: 1.25;
            min-width: 0;
            flex: 1;
        }
        .sidebar .nav.sub-menu .nav-item .nav-link {
            height: auto;
            min-height: 2rem;
            line-height: 1.3;
            white-space: normal;
        }
        .sidebar .nav.sub-menu .nav-item::before {
            top: 0;
            height: 100%;
        }
        .sidebar-icon-only .sidebar .nav .nav-item.hover-open .nav-link .menu-title {
            white-space: normal;
            height: auto;
            bottom: auto;
        }
    </style>
    <link rel="shortcut icon" href="{{ asset('images/logo-spmjm-mini.svg') }}">
</head>
<body>
    <div class="container-scroller">
        <nav class="navbar col-lg-12 col-12 p-0 fixed-top d-flex flex-row">
            <div class="text-center navbar-brand-wrapper d-flex align-items-center">
                <a class="navbar-brand brand-logo" href="{{ route('dashboard') }}">
                    <img src="{{ asset('images/logo-spmjm.svg') }}" alt="SPMJM">
                </a>
                <a class="navbar-brand brand-logo-mini" href="{{ route('dashboard') }}">
                    <img src="{{ asset('images/logo-spmjm-mini.svg') }}" alt="SPMJM">
                </a>
            </div>
            <div class="navbar-menu-wrapper d-flex align-items-center justify-content-end">
                <button class="navbar-toggler navbar-toggler align-self-center" type="button" data-toggle="minimize">
                    <span class="mdi mdi-menu"></span>
                </button>
                <ul class="navbar-nav mr-lg-2">
                    <li class="nav-item nav-search d-none d-lg-block">
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text" id="carian">
                                    <i class="mdi mdi-magnify"></i>
                                </span>
                            </div>
                            <input type="text" class="form-control" placeholder="Cari modul atau rekod..." aria-label="carian" aria-describedby="carian" readonly>
                        </div>
                    </li>
                </ul>
                <ul class="navbar-nav navbar-nav-right">
                    <li class="nav-item dropdown">
                        <a class="nav-link count-indicator dropdown-toggle d-flex justify-content-center align-items-center" id="messageDropdown" href="#" data-toggle="dropdown">
                            <i class="mdi mdi-email-outline mx-0"></i>
                        </a>
                        <div class="dropdown-menu dropdown-menu-right navbar-dropdown preview-list" aria-labelledby="messageDropdown">
                            <p class="mb-0 font-weight-normal float-left dropdown-header">Mesej</p>
                            <a class="dropdown-item preview-item" href="#">
                                <div class="preview-thumbnail">
                                    <div class="preview-icon bg-info">
                                        <i class="mdi mdi-certificate mx-0"></i>
                                    </div>
                                </div>
                                <div class="preview-item-content flex-grow">
                                    <h6 class="preview-subject ellipsis font-weight-normal">Permohonan APC</h6>
                                    <p class="font-weight-light small-text text-muted mb-0">Dokumen tambahan diperlukan</p>
                                </div>
                            </a>
                            <a class="dropdown-item preview-item" href="#">
                                <div class="preview-thumbnail">
                                    <div class="preview-icon bg-success">
                                        <i class="mdi mdi-file-document mx-0"></i>
                                    </div>
                                </div>
                                <div class="preview-item-content flex-grow">
                                    <h6 class="preview-subject ellipsis font-weight-normal">Notis peperiksaan</h6>
                                    <p class="font-weight-light small-text text-muted mb-0">Jadual sesi Disember dikeluarkan</p>
                                </div>
                            </a>
                            <a class="dropdown-item preview-item" href="#">
                                <div class="preview-thumbnail">
                                    <div class="preview-icon bg-warning">
                                        <i class="mdi mdi-account-group mx-0"></i>
                                    </div>
                                </div>
                                <div class="preview-item-content flex-grow">
                                    <h6 class="preview-subject ellipsis font-weight-normal">Pengambilan kontrak</h6>
                                    <p class="font-weight-light small-text text-muted mb-0">Senarai nama menunggu semakan</p>
                                </div>
                            </a>
                        </div>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link count-indicator dropdown-toggle d-flex align-items-center justify-content-center" id="notificationDropdown" href="#" data-toggle="dropdown">
                            <i class="mdi mdi-bell-outline mx-0"></i>
                            <span class="count"></span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-right navbar-dropdown preview-list" aria-labelledby="notificationDropdown">
                            <p class="mb-0 font-weight-normal float-left dropdown-header">Notifikasi</p>
                            <a class="dropdown-item preview-item" href="#">
                                <div class="preview-thumbnail">
                                    <div class="preview-icon bg-warning">
                                        <i class="mdi mdi-account-check mx-0"></i>
                                    </div>
                                </div>
                                <div class="preview-item-content">
                                    <h6 class="preview-subject font-weight-normal">Pengesahan menunggu</h6>
                                    <p class="font-weight-light small-text mb-0 text-muted">12 senarai untuk Pengarah</p>
                                </div>
                            </a>
                            <a class="dropdown-item preview-item" href="#">
                                <div class="preview-thumbnail">
                                    <div class="preview-icon bg-info">
                                        <i class="mdi mdi-clipboard-text mx-0"></i>
                                    </div>
                                </div>
                                <div class="preview-item-content">
                                    <h6 class="preview-subject font-weight-normal">Semakan unit</h6>
                                    <p class="font-weight-light small-text mb-0 text-muted">27 permohonan belum disemak</p>
                                </div>
                            </a>
                            <a class="dropdown-item preview-item" href="#">
                                <div class="preview-thumbnail">
                                    <div class="preview-icon bg-success">
                                        <i class="mdi mdi-account-plus mx-0"></i>
                                    </div>
                                </div>
                                <div class="preview-item-content">
                                    <h6 class="preview-subject font-weight-normal">Pendaftaran baharu</h6>
                                    <p class="font-weight-light small-text mb-0 text-muted">3 jururawat hari ini</p>
                                </div>
                            </a>
                        </div>
                    </li>
                    <li class="nav-item nav-profile dropdown">
                        <a class="nav-link" href="#" data-toggle="dropdown" id="profileDropdown">
                            <img src="{{ asset('images/avatar-navbar.jpg') }}" alt="{{ auth()->user()->name }}">
                        </a>
                        <div class="dropdown-menu dropdown-menu-right navbar-dropdown" aria-labelledby="profileDropdown">
                            <span class="dropdown-item-text font-weight-medium">{{ auth()->user()->name }}</span>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item">
                                    <i class="mdi mdi-logout"></i>
                                    Log keluar
                                </button>
                            </form>
                        </div>
                    </li>
                    <li class="nav-item nav-settings d-none d-lg-flex">
                        <a class="nav-link" href="#">
                            <i class="mdi mdi-dots-horizontal"></i>
                        </a>
                    </li>
                </ul>
                <button class="navbar-toggler navbar-toggler-right d-lg-none align-self-center" type="button" data-toggle="offcanvas">
                    <span class="mdi mdi-menu"></span>
                </button>
            </div>
        </nav>
        <div class="container-fluid page-body-wrapper">
            <div id="right-sidebar" class="settings-panel">
                <i class="settings-close mdi mdi-close"></i>
                <ul class="nav nav-tabs" id="setting-panel" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="todo-tab" data-toggle="tab" href="#todo-section" role="tab" aria-controls="todo-section" aria-expanded="true">SENARAI TUGAS</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="chats-tab" data-toggle="tab" href="#chats-section" role="tab" aria-controls="chats-section">SEMBANGAN</a>
                    </li>
                </ul>
                <div class="tab-content" id="setting-content">
                    <div class="tab-pane fade show active scroll-wrapper" id="todo-section" role="tabpanel" aria-labelledby="todo-section">
                        <div class="add-items d-flex px-3 mb-0">
                            <form class="form w-100" onsubmit="return false;">
                                <div class="form-group d-flex">
                                    <input type="text" class="form-control todo-list-input" placeholder="Tambah tugas">
                                    <button type="button" class="add btn btn-primary todo-list-add-btn" id="add-task">Tambah</button>
                                </div>
                            </form>
                        </div>
                        <div class="list-wrapper px-3">
                            <ul class="d-flex flex-column-reverse todo-list">
                                <li>
                                    <div class="form-check">
                                        <label class="form-check-label">
                                            <input class="checkbox" type="checkbox">
                                            Sahkan statistik Disember
                                        </label>
                                    </div>
                                    <i class="remove mdi mdi-close-circle-outline"></i>
                                </li>
                                <li>
                                    <div class="form-check">
                                        <label class="form-check-label">
                                            <input class="checkbox" type="checkbox">
                                            Sediakan senarai pengambilan kontrak
                                        </label>
                                    </div>
                                    <i class="remove mdi mdi-close-circle-outline"></i>
                                </li>
                                <li>
                                    <div class="form-check">
                                        <label class="form-check-label">
                                            <input class="checkbox" type="checkbox">
                                            Semak permohonan APC
                                        </label>
                                    </div>
                                    <i class="remove mdi mdi-close-circle-outline"></i>
                                </li>
                                <li class="completed">
                                    <div class="form-check">
                                        <label class="form-check-label">
                                            <input class="checkbox" type="checkbox" checked>
                                            Mesyuarat unit
                                        </label>
                                    </div>
                                    <i class="remove mdi mdi-close-circle-outline"></i>
                                </li>
                                <li class="completed">
                                    <div class="form-check">
                                        <label class="form-check-label">
                                            <input class="checkbox" type="checkbox" checked>
                                            Semakan bank soalan
                                        </label>
                                    </div>
                                    <i class="remove mdi mdi-close-circle-outline"></i>
                                </li>
                            </ul>
                        </div>
                        <div class="events py-4 border-bottom px-3">
                            <div class="wrapper d-flex mb-2">
                                <i class="mdi mdi-circle-outline text-primary mr-2"></i>
                                <span>11 Dis 2026</span>
                            </div>
                            <p class="mb-0 font-weight-thin text-gray">Takwim peperiksaan</p>
                            <p class="text-gray mb-0">Sesi Disember dimaklumkan kepada PPT</p>
                        </div>
                        <div class="events pt-4 px-3">
                            <div class="wrapper d-flex mb-2">
                                <i class="mdi mdi-circle-outline text-primary mr-2"></i>
                                <span>7 Dis 2026</span>
                            </div>
                            <p class="mb-0 font-weight-thin text-gray">Panggilan fasiliti</p>
                            <p class="text-gray mb-0">Hospital Sultanah Nur Zahirah</p>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="chats-section" role="tabpanel" aria-labelledby="chats-section">
                        <div class="d-flex align-items-center justify-content-between border-bottom">
                            <p class="settings-heading border-top-0 mb-3 pl-3 pt-0 border-bottom-0 pb-0">Rakan</p>
                            <small class="settings-heading border-top-0 mb-3 pt-0 border-bottom-0 pb-0 pr-3 font-weight-normal">Lihat semua</small>
                        </div>
                        <ul class="chat-list">
                            @foreach ([
                                ['Nur Aisyah', 'Dalam talian', '19 min', true, null],
                                ['Lim Wei Jian', 'Tiada', '23 min', false, '4'],
                                ['Siti Rahimah', 'Dalam talian', '14 min', true, null],
                                ['Ahmad Firdaus', 'Tiada', '2 min', false, null],
                                ['Kavitha Rajan', 'Dalam talian', '5 min', true, null],
                                ['Farah Nabila', 'Dalam talian', '47 min', true, null],
                            ] as [$nama, $status, $masa, $dalamTalian, $lencana])
                                <li class="list {{ $loop->first ? 'active' : '' }}">
                                    <div class="profile">
                                        <img src="{{ asset('images/avatar-profil.svg') }}" alt="{{ $nama }}">
                                        <span class="{{ $dalamTalian ? 'online' : 'offline' }}"></span>
                                    </div>
                                    <div class="info">
                                        <p>{{ $nama }}</p>
                                        <p>{{ $status }}</p>
                                    </div>
                                    @if ($lencana)
                                        <div class="badge badge-primary badge-pill my-auto mx-2">{{ $lencana }}</div>
                                    @endif
                                    <small class="text-muted my-auto">{{ $masa }}</small>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
            @include('partials.sidebar', ['menu' => $menu])
            <div class="main-panel">
                <div class="content-wrapper">
                    @yield('content')
                </div>
                <footer class="footer">
                    <div class="d-sm-flex justify-content-center justify-content-sm-between">
                        <span class="text-muted text-center text-sm-left d-block d-sm-inline-block">
                            SPMJM · Bahagian Kejururawatan · Kementerian Kesihatan Malaysia
                        </span>
                        <span class="float-none float-sm-right d-block mt-1 mt-sm-0 text-center text-muted">Data contoh</span>
                    </div>
                </footer>
            </div>
        </div>
    </div>
    <script src="{{ asset('yoraui/vendors/js/vendor.bundle.base.js') }}"></script>
    <script src="{{ asset('yoraui/js/off-canvas.js') }}"></script>
    <script src="{{ asset('yoraui/js/hoverable-collapse.js') }}"></script>
    <script src="{{ asset('yoraui/js/template.js') }}"></script>
    <script src="{{ asset('yoraui/js/settings.js') }}"></script>
    <script src="{{ asset('yoraui/js/todolist.js') }}"></script>
    @stack('scripts')
</body>
</html>
