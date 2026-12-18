@extends('layouts.app')

@php
    $jumlah = \App\Support\RekodJururawat::jumlahTranskrip();
@endphp

@section('title', $rekod['nama'].' · SPMJM')

@section('content')
    @include('modul.separa.gaya-jururawat')
    <div class="halaman-jururawat">
        <div class="dashboard-header d-flex align-items-start justify-content-between flex-wrap grid-margin border-bottom pb-3">
            <div>
                <a class="d-inline-flex align-items-center text-muted mb-2" href="{{ route('modul.tunjuk', 'maklumat-jururawat') }}">
                    <i class="mdi mdi-arrow-left mr-1"></i> Maklumat Jururawat
                </a>
                <h4 class="mb-1 font-weight-bold">{{ $rekod['nama'] }}</h4>
                <p class="text-muted mb-2">{{ $rekod['no_pendaftaran'] }} · {{ $rekod['gred'] }}</p>
                <div class="d-none d-md-flex">
                    <p class="text-muted mb-0 tx-13">Profiling</p>
                    <i class="mdi mdi-chevron-right text-muted"></i>
                    <a class="text-muted mb-0 tx-13" href="{{ route('modul.tunjuk', 'maklumat-jururawat') }}">Maklumat Jururawat</a>
                    <i class="mdi mdi-chevron-right text-muted"></i>
                    <p class="text-muted mb-0 tx-13">Butiran</p>
                </div>
            </div>
            <a class="btn btn-primary mt-3 mt-md-0" href="{{ route('modul.jururawat.kemaskini', $rekod['id']) }}">
                <i class="mdi mdi-pencil mr-1"></i> Kemas Kini
            </a>
        </div>

        <div class="row">
            <div class="col-lg-6 grid-margin">
                <div class="card h-100">
                    <div class="card-body">
                        <h6 class="card-title">Peribadi</h6>
                        @include('modul.separa.pasangan-jururawat', ['pasangan' => [
                            'No. Pendaftaran' => $rekod['no_pendaftaran'],
                            'Tarikh Pendaftaran' => $rekod['tarikh_pendaftaran'],
                            'No. KP / Tentera / Pasport' => $rekod['no_kp'],
                            'Nama' => $rekod['nama'],
                            'Warganegara' => $rekod['warganegara'],
                            'Penduduk Tetap' => $rekod['penduduk_tetap'] ? 'Ya' : 'Tidak',
                            'Tarikh Lahir' => $rekod['tarikh_lahir'],
                            'Tempat Lahir' => $rekod['tempat_lahir'],
                            'Umur' => $rekod['umur'],
                            'Jantina' => $rekod['jantina'],
                            'Bangsa' => $rekod['bangsa'],
                            'Etnik' => $rekod['etnik'],
                            'Agama' => $rekod['agama'],
                            'Taraf Perkahwinan' => $rekod['taraf'],
                        ]])
                    </div>
                </div>
            </div>
            <div class="col-lg-6 grid-margin">
                <div class="card mb-3">
                    <div class="card-body">
                        <h6 class="card-title">Alamat Tetap</h6>
                        @include('modul.separa.pasangan-jururawat', ['pasangan' => [
                            'Alamat' => $rekod['alamat_tetap'],
                            'Poskod' => $rekod['poskod_tetap'],
                            'Bandar' => $rekod['bandar_tetap'],
                            'Negeri' => $rekod['negeri_tetap'],
                        ]])
                    </div>
                </div>
                <div class="card mb-3">
                    <div class="card-body">
                        <h6 class="card-title">Alamat Surat-Menyurat</h6>
                        @include('modul.separa.pasangan-jururawat', ['pasangan' => [
                            'Alamat' => $rekod['alamat_surat'],
                            'Poskod' => $rekod['poskod_surat'],
                            'Bandar' => $rekod['bandar_surat'],
                            'Negeri' => $rekod['negeri_surat'],
                        ]])
                    </div>
                </div>
                <div class="card">
                    <div class="card-body">
                        <h6 class="card-title">Perhubungan</h6>
                        @include('modul.separa.pasangan-jururawat', ['pasangan' => [
                            'No. Telefon Rumah' => $rekod['telefon_rumah'],
                            'No. Telefon Bimbit' => $rekod['telefon_bimbit'],
                            'E-mel' => $rekod['emel'],
                        ]])
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12 grid-margin">
                <div class="card">
                    <div class="card-body">
                        <h6 class="card-title">Maklumat Latihan</h6>
                        @include('modul.separa.pasangan-jururawat', ['pasangan' => [
                            'Kolej / Institusi' => $rekod['jenis_institusi'].' · '.$rekod['institusi'],
                            'Tajaan' => $rekod['tajaan'],
                            'Sesi Pengambilan' => $rekod['sesi_bulan'].' '.$rekod['sesi_tahun'],
                            'Tarikh Mula Latihan' => $rekod['tarikh_mula_latihan'],
                            'Tarikh Tamat Latihan' => $rekod['tarikh_tamat_latihan'],
                            'Tarikh Peperiksaan Lembaga' => $rekod['tarikh_peperiksaan'],
                            'Lembaga Pendaftar' => $rekod['lembaga_pendaftar'],
                            'No. Pendaftaran LP' => $rekod['no_pendaftaran_lp'],
                            'Tarikh Pengesahan Sijil LP' => $rekod['tarikh_pengesahan_lp'],
                            'No. Siri Borang Permohonan' => $rekod['no_siri_borang'],
                            'Tarikh Permohonan' => $rekod['tarikh_permohonan'],
                            'Tarikh Resit' => $rekod['tarikh_resit'],
                            'No. Resit' => $rekod['no_resit'],
                        ]])
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-6 grid-margin">
                <div class="card h-100">
                    <div class="card-body">
                        <h6 class="card-title">Kelayakan Ikhtisas</h6>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead><tr><th>Kelayakan</th><th>Bidang</th><th>Tarikh Kelayakan</th></tr></thead>
                                <tbody>
                                    @foreach ($rekod['kelayakan_ikhtisas'] as $baris)
                                        <tr><td>{{ $baris['kelayakan'] }}</td><td>{{ $baris['bidang'] }}</td><td>{{ $baris['tarikh'] }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 grid-margin">
                <div class="card mb-3">
                    <div class="card-body">
                        <h6 class="card-title">Kelayakan Akademik</h6>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead><tr><th>Kelayakan</th><th>Tarikh Kelayakan</th></tr></thead>
                                <tbody>
                                    @foreach ($rekod['kelayakan_akademik'] as $baris)
                                        <tr><td>{{ $baris['kelayakan'] }}</td><td>{{ $baris['tarikh'] }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-body">
                        <h6 class="card-title">Pengalaman Bekerja</h6>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead><tr><th>Dari</th><th>Hingga</th><th>Bidang</th><th>Sebagai</th></tr></thead>
                                <tbody>
                                    @foreach ($rekod['pengalaman'] as $baris)
                                        <tr>
                                            <td>{{ $baris['dari'] }}</td>
                                            <td>{{ $baris['hingga'] }}</td>
                                            <td>{{ $baris['bidang'] }}</td>
                                            <td>{{ $baris['sebagai'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12 grid-margin">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
                            <h6 class="card-title mb-0">Latihan Transkrip</h6>
                            <p class="text-muted mb-0 tx-13">Nursing Sciences · Jumlah Teori {{ $jumlah['teori'] }} j · Jumlah Amali {{ $jumlah['amali'] }} m</p>
                        </div>
                        <div class="table-responsive" style="max-height: 420px;">
                            <table class="table table-sm mb-0">
                                <thead><tr><th>Bil</th><th>Latihan</th><th>Masa LJM</th><th>Masa Catit</th></tr></thead>
                                <tbody>
                                    @foreach (\App\Support\RekodJururawat::transkrip() as $baris)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>{{ $baris['nama'] }}</td>
                                            <td>{{ $baris['masa'] }} {{ $baris['unit'] }}</td>
                                            <td></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-5 grid-margin">
                <div class="card h-100">
                    <div class="card-body">
                        <h6 class="card-title">Majikan</h6>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead><tr><th>Majikan</th><th>Tempoh Sah Laku</th><th>Tarikh Tamat</th></tr></thead>
                                <tbody>
                                    @foreach ($rekod['majikan'] as $baris)
                                        <tr><td>{{ $baris['nama'] }}</td><td>{{ $baris['mula'] }}</td><td>{{ $baris['tamat'] }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-7 grid-margin">
                <div class="card h-100">
                    <div class="card-body">
                        <h6 class="card-title">Senarai Semak Dokumen</h6>
                        <div class="row">
                            @foreach (\App\Support\RekodJururawat::dokumen() as $dokumen)
                                <div class="col-md-6">
                                    <p class="mb-2">
                                        <i class="mdi {{ in_array($dokumen, $rekod['dokumen'], true) ? 'mdi-checkbox-marked text-primary' : 'mdi-checkbox-blank-outline text-muted' }} mr-1"></i>
                                        {{ $dokumen }}
                                    </p>
                                </div>
                            @endforeach
                        </div>
                        @include('modul.separa.pasangan-jururawat', ['pasangan' => [
                            'Status' => $rekod['status_dokumen'],
                            'Catatan' => $rekod['catatan_dokumen'] !== '' ? $rekod['catatan_dokumen'] : '—',
                            'Keputusan Mesyuarat' => $rekod['keputusan'] !== '' ? $rekod['keputusan'] : '—',
                            'Tarikh Kelulusan' => trim($rekod['tarikh_kelulusan_mula'].' - '.$rekod['tarikh_kelulusan_tamat'], ' -') ?: '—',
                        ]])
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12 grid-margin">
                <div class="card">
                    <div class="card-body">
                        <h6 class="card-title">Maklumat APC & Perkhidmatan</h6>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Tindakan</th>
                                        <th>Bil</th>
                                        <th>Batal</th>
                                        <th>Tahun</th>
                                        <th>No. APC</th>
                                        <th>Tarikh APC</th>
                                        <th>Tempat Amalan</th>
                                        <th>Faks</th>
                                        <th>Pendaftaran</th>
                                        <th>CPD Point</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($rekod['apc'] as $baris)
                                        <tr>
                                            <td>
                                                <a class="btn btn-sm btn-info" href="{{ route('modul.jururawat.apc', [$rekod['id'], $baris['id']]) }}">Semak</a>
                                            </td>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>{{ $baris['batal'] ? 'Ya' : '' }}</td>
                                            <td>{{ $baris['tahun'] }}</td>
                                            <td>{{ $baris['no_apc'] }}</td>
                                            <td>{{ $baris['tarikh'] }}</td>
                                            <td>{{ $baris['tempat'] }}</td>
                                            <td>{{ $baris['faks'] }}</td>
                                            <td>{{ $baris['pendaftaran'] }}</td>
                                            <td>{{ $baris['cpd'] }}</td>
                                            <td>{{ $baris['status'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
