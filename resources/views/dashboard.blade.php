@extends('layouts.app')

@section('title', 'Papan Pemuka · SPMJM')

@section('content')
    <div class="dashboard-header d-flex flex-column grid-margin">
        <div class="d-flex align-items-center justify-content-between flex-wrap border-bottom pb-3 mb-3">
            <div class="d-flex align-items-center">
                <h4 class="mb-0 font-weight-bold">Ringkasan SPMJM</h4>
                <span class="btn btn-inverse-info tx-12 btn-sm btn-rounded mx-3">Data contoh</span>
                <div class="d-none d-md-flex">
                    <p class="text-muted mb-0 tx-13">Utama</p>
                    <i class="mdi mdi-chevron-right text-muted"></i>
                    <p class="text-muted mb-0 tx-13">Papan Pemuka</p>
                </div>
            </div>
            <div class="button-wrapper d-flex align-items-center mt-md-3 mt-xl-0">
                <button class="btn btn-sm text-muted border-0 px-0 mr-3" type="button">Tahun 2026</button>
                <button class="btn btn-sm btn-outline-secondary mr-3" type="button">Tapis</button>
                <button class="btn btn-primary btn-sm mr-3 d-none d-md-block" type="button">Muat turun laporan</button>
                <button class="btn btn-outline-primary btn-sm d-none d-md-block" type="button">Eksport data</button>
            </div>
        </div>
        <div class="d-md-flex align-items-center justify-content-between flex-wrap">
            <div class="d-flex align-items-center">
                <p class="mb-0 font-weight-medium mr-2 d-none d-md-block">Siri :</p>
                <div class="p-1 bg-danger mr-1"></div>
                <p class="mb-0 font-weight-medium mr-3">Pendaftaran</p>
                <div class="p-1 bg-success mr-1"></div>
                <p class="mb-0 font-weight-medium mr-3">APC</p>
                <div class="p-1 bg-info mr-1"></div>
                <p class="mb-0 font-weight-medium mr-3">TPC</p>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-8 grid-margin stretch-card">
            <div class="card recent-revenue-card">
                <div class="card-body">
                    <h6 class="card-title">Aliran pendaftaran, APC dan TPC</h6>
                    <p class="mb-4 text-muted">Contoh aliran bulanan. Angka ini bukan bacaan pangkalan data.</p>
                    <div class="flot-wrapper"><div id="recentRevenueChart" class="flot-chart"></div></div>
                    <div class="more-info">
                        <div><span>Pendaftaran</span><span>1,284</span></div>
                        <div><span>APC</span><span>3,902</span></div>
                        <div><span>TPC</span><span>216</span></div>
                    </div>
                </div>
                <div class="card-footer">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="d-flex align-items-center justify-content-md-center mb-2 mb-md-0">
                                <i class="mdi mdi-account-outline icon-md mr-3 text-info"></i>
                                <div>
                                    <p class="mb-1">Jururawat berdaftar</p>
                                    <h4 class="mb-0 font-weight-bold">48,216</h4>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex align-items-center justify-content-md-center mb-2 mb-md-0">
                                <i class="mdi mdi-file-document-outline icon-md mr-3 text-danger"></i>
                                <div>
                                    <p class="mb-1">Permohonan bulan ini</p>
                                    <h4 class="mb-0 font-weight-bold">326</h4>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex align-items-center justify-content-md-center">
                                <i class="mdi mdi-certificate-outline icon-md mr-3 text-success"></i>
                                <div>
                                    <p class="mb-1">APC aktif</p>
                                    <h4 class="mb-0 font-weight-bold">41,902</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 grid-margin stretch-card">
            <div class="row flex-grow w-100">
                <div class="col-md-6 col-xl-12 grid-margin-md-0 grid-margin-xl grid-margin stretch-card">
                    <div class="card dashboard-special-card">
                        <img src="{{ asset('yoraui/images/dashboard/oval.svg') }}" class="oval" alt="">
                        <img src="{{ asset('yoraui/images/dashboard/rectangle.svg') }}" class="rectangle" alt="">
                        <div class="card-body text-white">
                            <h4 class="text-white font-weight-bold mb-3">Menunggu tindakan</h4>
                            <p class="tx-13 mb-1">12 pengesahan Pengarah</p>
                            <p class="tx-13 mb-3">27 semakan Unit Pengurusan Sumber</p>
                            <span class="btn btn-sm text-white">Data contoh</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-xl-12 stretch-card">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <p class="card-title mb-0">Lawatan portal</p>
                                <p class="mb-0 tx-13">Minggu ini</p>
                            </div>
                            <div class="d-flex flex-wrap mb-2">
                                <div class="mr-4">
                                    <h4 class="mb-1 font-weight-medium">12,480</h4>
                                    <p class="text-muted mb-0 tx-11">Jumlah lawatan</p>
                                </div>
                                <div class="mr-4">
                                    <h4 class="mb-1 font-weight-medium">1,782</h4>
                                    <p class="text-muted mb-0 tx-11">Sehari</p>
                                </div>
                                <div>
                                    <h4 class="mb-1 font-weight-medium">18%</h4>
                                    <p class="text-muted mb-0 tx-11">Keluar serta-merta</p>
                                </div>
                            </div>
                            <div class="visitors-chart-wrapper">
                                <div id="visitorsFlotChart" class="visitors-flot-chart"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <h6 class="card-title">Status perkhidmatan</h6>
                    <p class="mb-3 text-muted">Pecahan contoh status jururawat dalam rekod perkhidmatan.</p>
                    <div class="row align-items-center">
                        <div class="col-sm-8 col-md-7">
                            <div id="flotPieChart" class="flot-pie-chart w-100"></div>
                        </div>
                        <div class="col-sm-4 col-md-5">
                            <ul class="list-unstyled mb-0">
                                <li class="d-flex align-items-center"><span class="d-inline-block p-1 bg-purple mr-3"></span> Bertugas (62%)</li>
                                <li class="d-flex align-items-center"><span class="d-inline-block p-1 bg-primary mr-3"></span> Cuti (14%)</li>
                                <li class="d-flex align-items-center"><span class="d-inline-block p-1 bg-teal mr-3"></span> Tamat kontrak (16%)</li>
                                <li class="d-flex align-items-center"><span class="d-inline-block p-1 bg-gray mr-3"></span> Lain-lain (8%)</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <h6 class="card-title">Pengambilan kontrak</h6>
                    <p class="mb-0 text-muted">Contoh bilangan pengambilan jururawat kontrak bagi separuh tahun kedua.</p>
                    <div class="d-flex flex-wrap mb-4">
                        <div class="mt-3">
                            <h4 class="font-weight-bold mb-1">186</h4>
                            <label class="mb-0 d-flex align-items-center"><span class="p-1 bg-primary rounded-circle mr-1"></span>Diluluskan</label>
                        </div>
                        <div class="pl-3 ml-3 mt-3 border-left">
                            <h4 class="font-weight-bold mb-1">42</h4>
                            <label class="mb-0 d-flex align-items-center"><span class="p-1 bg-info rounded-circle mr-1"></span>Dalam semakan</label>
                        </div>
                        <div class="pl-3 ml-3 mt-3 border-left">
                            <h4 class="font-weight-bold mb-1">19</h4>
                            <label class="mb-0 d-flex align-items-center"><span class="p-1 bg-danger rounded-circle mr-1"></span>Tidak berjaya</label>
                        </div>
                    </div>
                    <div class="traffic-chart-wrapper">
                        <div id="trafficFlotChart" class="traffic-flot-chart"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-4 grid-margin stretch-card">
            <div class="card w-100">
                <div class="card-body">
                    <p class="card-title">Jururawat mengikut negeri</p>
                    <p class="mb-3 text-muted">Lima negeri dengan bilangan contoh tertinggi.</p>
                    @foreach ([['Selangor', '8,420', 90, 'bg-primary'], ['Johor', '6,115', 78, 'bg-purple'], ['Sabah', '4,880', 64, ''], ['Sarawak', '4,210', 55, 'bg-danger'], ['Perak', '3,640', 48, 'bg-teal']] as [$negeri, $bilangan, $lebar, $warna])
                        <div class="d-flex justify-content-between mt-3">
                            <span>{{ $negeri }}</span>
                            <span class="tx-12 font-weight-bold">{{ $bilangan }}</span>
                        </div>
                        <div class="progress progress-sm mt-2">
                            <div class="progress-bar {{ $warna }}" role="progressbar" style="width: {{ $lebar }}%"></div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="col-xl-8 stretch-card">
            <div class="card">
                <div class="card-body">
                    <h6 class="card-title">Permohonan terkini</h6>
                    <p class="mb-2 text-muted">Contoh rekod yang masuk minggu ini. Bukan data sebenar.</p>
                    <div class="table-responsive">
                        <table class="table card-table-one">
                            <thead>
                                <tr>
                                    <th class="px-0">Jenis</th>
                                    <th>Nama</th>
                                    <th>Status</th>
                                    <th>Tarikh</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ([
                                    ['Pengambilan kontrak', 'Nur Aisyah binti Rahman', 'Menunggu pengarah', '12 Dis 2026'],
                                    ['APC', 'Lim Wei Jian', 'Semakan unit', '11 Dis 2026'],
                                    ['TPC', 'Siti Rahimah', 'Diluluskan', '10 Dis 2026'],
                                    ['RON', 'Ahmad Firdaus', 'Dihantar', '09 Dis 2026'],
                                    ['Peperiksaan', 'Kavitha Rajan', 'Semakan sistem', '08 Dis 2026'],
                                    ['Kurikulum', 'Farah Nabila', 'Dikembalikan', '07 Dis 2026'],
                                ] as [$jenis, $nama, $status, $tarikh])
                                    <tr>
                                        <td class="px-0"><strong>{{ $jenis }}</strong></td>
                                        <td>{{ $nama }}</td>
                                        <td>{{ $status }}</td>
                                        <td>{{ $tarikh }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('yoraui/vendors/jquery.flot/jquery.flot.js') }}"></script>
    <script src="{{ asset('yoraui/vendors/jquery.flot/jquery.flot.pie.js') }}"></script>
    <script src="{{ asset('yoraui/vendors/jquery.flot/jquery.flot.resize.js') }}"></script>
    <script src="{{ asset('yoraui/vendors/peity/jquery.peity.min.js') }}"></script>
    <script src="{{ asset('yoraui/js/jquery.flot.dashes.js') }}"></script>
    <script src="{{ asset('yoraui/js/dashboard.js') }}"></script>
@endpush
