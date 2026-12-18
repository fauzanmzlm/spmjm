@extends('layouts.app')

@php
    $baharu = $rekod === null;
    $tajuk = $baharu ? 'Pendaftaran Baharu' : 'Kemas Kini';
    $ikhtisas = data_get($rekod, 'kelayakan_ikhtisas', []);
    $akademik = data_get($rekod, 'kelayakan_akademik', []);
    $pengalaman = data_get($rekod, 'pengalaman', []);
    $majikan = data_get($rekod, 'majikan', []);
    $jumlah = \App\Support\RekodJururawat::jumlahTranskrip();
    $kembali = $baharu
        ? route('modul.tunjuk', 'maklumat-jururawat')
        : route('modul.jururawat.tunjuk', $rekod['id']);
    $contohKp = collect(\App\Support\RekodJururawat::semua())->map(fn (array $baris): array => [
        'no_kp' => $baris['no_kp'],
        'nama' => $baris['nama'],
    ])->values();
@endphp

@section('title', $tajuk.' · Maklumat Jururawat · SPMJM')

@section('content')
    @include('modul.separa.gaya-jururawat')
    <div class="halaman-jururawat">
        <div class="dashboard-header d-flex align-items-start justify-content-between flex-wrap grid-margin border-bottom pb-3">
            <div>
                <a class="d-inline-flex align-items-center text-muted mb-2" href="{{ route('modul.tunjuk', 'maklumat-jururawat') }}">
                    <i class="mdi mdi-arrow-left mr-1"></i> Maklumat Jururawat
                </a>
                <h4 class="mb-1 font-weight-bold">{{ $tajuk }}</h4>
                <p class="text-muted mb-0">{{ $baharu ? 'Rekod baharu jururawat.' : $rekod['nama'] }}</p>
            </div>
        </div>

        <form id="borang-jururawat" action="#" method="get">
            <div class="card grid-margin">
                <div class="card-body">
                    <h6 class="card-title">Peribadi</h6>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label for="no_pendaftaran">No. Pendaftaran</label>
                            <input type="text" id="no_pendaftaran" name="no_pendaftaran" class="form-control" value="{{ data_get($rekod, 'no_pendaftaran') }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="tarikh_pendaftaran">Tarikh Pendaftaran</label>
                            <input type="text" id="tarikh_pendaftaran" name="tarikh_pendaftaran" class="form-control" placeholder="dd/MM/yyyy" value="{{ data_get($rekod, 'tarikh_pendaftaran') }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="no_kp">No. KP / Tentera / Pasport</label>
                            <div class="input-group">
                                <input type="text" id="no_kp" name="no_kp" class="form-control" value="{{ data_get($rekod, 'no_kp') }}" autocomplete="off">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-primary" id="semak-no-kp"><i class="mdi mdi-magnify mr-1"></i>Semak</button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="nama">Nama</label>
                            <input type="text" id="nama" name="nama" class="form-control" value="{{ data_get($rekod, 'nama') }}">
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="warganegara">Warganegara</label>
                            @include('modul.separa.pilih-jururawat', ['nama' => 'warganegara', 'kunci' => 'warganegara', 'pilihan' => \App\Support\RekodJururawat::warganegara(), 'rekod' => $rekod])
                        </div>
                        <div class="col-md-3 form-group d-flex align-items-end">
                            <div class="form-check mb-2">
                                <label class="form-check-label" for="penduduk_tetap">
                                    <input type="checkbox" class="form-check-input" id="penduduk_tetap" name="penduduk_tetap" value="1" @checked(data_get($rekod, 'penduduk_tetap'))>
                                    Penduduk Tetap
                                </label>
                            </div>
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="tarikh_lahir">Tarikh Lahir</label>
                            <input type="text" id="tarikh_lahir" name="tarikh_lahir" class="form-control" placeholder="dd/MM/yyyy" value="{{ data_get($rekod, 'tarikh_lahir') }}">
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="tempat_lahir">Tempat Lahir</label>
                            <input type="text" id="tempat_lahir" name="tempat_lahir" class="form-control" value="{{ data_get($rekod, 'tempat_lahir') }}">
                        </div>
                        <div class="col-md-2 form-group">
                            <label for="umur">Umur</label>
                            <input type="text" id="umur" name="umur" class="form-control" value="{{ data_get($rekod, 'umur') }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="jantina">Jantina</label>
                            @include('modul.separa.pilih-jururawat', ['nama' => 'jantina', 'kunci' => 'jantina', 'pilihan' => \App\Support\RekodJururawat::jantina(), 'rekod' => $rekod])
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="bangsa">Bangsa</label>
                            @include('modul.separa.pilih-jururawat', ['nama' => 'bangsa', 'kunci' => 'bangsa', 'pilihan' => \App\Support\RekodJururawat::bangsa(), 'rekod' => $rekod])
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="etnik">Etnik</label>
                            @include('modul.separa.pilih-jururawat', ['nama' => 'etnik', 'kunci' => 'etnik', 'pilihan' => \App\Support\RekodJururawat::etnik(), 'rekod' => $rekod])
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="agama">Agama</label>
                            @include('modul.separa.pilih-jururawat', ['nama' => 'agama', 'kunci' => 'agama', 'pilihan' => \App\Support\RekodJururawat::agama(), 'rekod' => $rekod])
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="taraf">Taraf Perkahwinan</label>
                            @include('modul.separa.pilih-jururawat', ['nama' => 'taraf', 'kunci' => 'taraf', 'pilihan' => \App\Support\RekodJururawat::taraf(), 'rekod' => $rekod])
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                @foreach (['tetap' => 'Alamat Tetap', 'surat' => 'Alamat Surat-Menyurat'] as $kunci => $tajukAlamat)
                    <div class="col-lg-6">
                        <div class="card grid-margin">
                            <div class="card-body">
                                <h6 class="card-title">{{ $tajukAlamat }}</h6>
                                <div class="form-group">
                                    <label for="alamat_{{ $kunci }}">Alamat</label>
                                    <textarea id="alamat_{{ $kunci }}" name="alamat_{{ $kunci }}" class="form-control" rows="3">{{ data_get($rekod, 'alamat_'.$kunci) }}</textarea>
                                </div>
                                <div class="form-group">
                                    <label for="poskod_{{ $kunci }}">Poskod</label>
                                    <input type="text" id="poskod_{{ $kunci }}" name="poskod_{{ $kunci }}" class="form-control" value="{{ data_get($rekod, 'poskod_'.$kunci) }}">
                                </div>
                                <div class="form-group">
                                    <label for="bandar_{{ $kunci }}">Bandar</label>
                                    <input type="text" id="bandar_{{ $kunci }}" name="bandar_{{ $kunci }}" class="form-control" value="{{ data_get($rekod, 'bandar_'.$kunci) }}">
                                </div>
                                <div class="form-group mb-0">
                                    <label for="negeri_{{ $kunci }}">Negeri</label>
                                    @include('modul.separa.pilih-jururawat', ['nama' => 'negeri_'.$kunci, 'kunci' => 'negeri_'.$kunci, 'pilihan' => \App\Support\RekodJururawat::negeri(), 'rekod' => $rekod])
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="card grid-margin">
                <div class="card-body">
                    <h6 class="card-title">Perhubungan</h6>
                    <div class="row">
                        <div class="col-md-4 form-group mb-md-0">
                            <label for="telefon_rumah">No. Telefon Rumah</label>
                            <input type="text" id="telefon_rumah" name="telefon_rumah" class="form-control" value="{{ data_get($rekod, 'telefon_rumah') }}">
                        </div>
                        <div class="col-md-4 form-group mb-md-0">
                            <label for="telefon_bimbit">No. Telefon Bimbit</label>
                            <input type="text" id="telefon_bimbit" name="telefon_bimbit" class="form-control" value="{{ data_get($rekod, 'telefon_bimbit') }}">
                        </div>
                        <div class="col-md-4 form-group mb-0">
                            <label for="emel">E-mel</label>
                            <input type="email" id="emel" name="emel" class="form-control" value="{{ data_get($rekod, 'emel') }}">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card grid-margin">
                <div class="card-body">
                    <h6 class="card-title">Maklumat Latihan</h6>
                    <div class="form-group">
                        <label class="d-block">Kolej / Institusi</label>
                        @foreach (['Kerajaan', 'Swasta', 'Luar Negara'] as $jenis)
                            <div class="form-check form-check-inline">
                                <label class="form-check-label" for="jenis-{{ $loop->index }}">
                                    <input type="radio" class="form-check-input" name="jenis_institusi" id="jenis-{{ $loop->index }}" value="{{ $jenis }}" @checked(data_get($rekod, 'jenis_institusi', 'Kerajaan') === $jenis)>
                                    {{ $jenis }}
                                </label>
                            </div>
                        @endforeach
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="institusi">Institusi Latihan</label>
                            <input type="text" id="institusi" name="institusi" class="form-control" value="{{ data_get($rekod, 'institusi') }}">
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="tajaan">Tajaan</label>
                            @include('modul.separa.pilih-jururawat', ['nama' => 'tajaan', 'kunci' => 'tajaan', 'pilihan' => \App\Support\RekodJururawat::tajaan(), 'rekod' => $rekod])
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Sesi Pengambilan</label>
                            <div class="d-flex">
                                <select name="sesi_bulan" class="form-control mr-2">
                                    <option value="">Bulan</option>
                                    @foreach (\App\Support\RekodJururawat::bulan() as $bulan)
                                        <option value="{{ $bulan }}" @selected(data_get($rekod, 'sesi_bulan') === $bulan)>{{ $bulan }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="sesi_tahun" class="form-control" placeholder="Tahun" value="{{ data_get($rekod, 'sesi_tahun') }}">
                            </div>
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="tarikh_mula_latihan">Tarikh Mula Latihan</label>
                            <input type="text" id="tarikh_mula_latihan" name="tarikh_mula_latihan" class="form-control" value="{{ data_get($rekod, 'tarikh_mula_latihan') }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="tarikh_tamat_latihan">Tarikh Tamat Latihan</label>
                            <input type="text" id="tarikh_tamat_latihan" name="tarikh_tamat_latihan" class="form-control" value="{{ data_get($rekod, 'tarikh_tamat_latihan') }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="tarikh_peperiksaan">Tarikh Peperiksaan Lembaga</label>
                            <input type="text" id="tarikh_peperiksaan" name="tarikh_peperiksaan" class="form-control" value="{{ data_get($rekod, 'tarikh_peperiksaan') }}">
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="lembaga_pendaftar">Lembaga Pendaftar</label>
                            <input type="text" id="lembaga_pendaftar" name="lembaga_pendaftar" class="form-control" value="{{ data_get($rekod, 'lembaga_pendaftar') }}">
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="no_pendaftaran_lp">No. Pendaftaran LP</label>
                            <input type="text" id="no_pendaftaran_lp" name="no_pendaftaran_lp" class="form-control" value="{{ data_get($rekod, 'no_pendaftaran_lp') }}">
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="tarikh_pengesahan_lp">Tarikh Pengesahan Sijil LP</label>
                            <input type="text" id="tarikh_pengesahan_lp" name="tarikh_pengesahan_lp" class="form-control" value="{{ data_get($rekod, 'tarikh_pengesahan_lp') }}">
                        </div>
                        <div class="col-md-3 form-group mb-md-0">
                            <label for="no_siri_borang">No. Siri Borang Permohonan</label>
                            <input type="text" id="no_siri_borang" name="no_siri_borang" class="form-control" value="{{ data_get($rekod, 'no_siri_borang') }}">
                        </div>
                        <div class="col-md-3 form-group mb-md-0">
                            <label for="tarikh_permohonan">Tarikh Permohonan</label>
                            <input type="text" id="tarikh_permohonan" name="tarikh_permohonan" class="form-control" value="{{ data_get($rekod, 'tarikh_permohonan') }}">
                        </div>
                        <div class="col-md-3 form-group mb-0">
                            <label for="tarikh_resit">Tarikh Resit</label>
                            <input type="text" id="tarikh_resit" name="tarikh_resit" class="form-control" value="{{ data_get($rekod, 'tarikh_resit') }}">
                        </div>
                        <div class="col-md-3 form-group mb-0">
                            <label for="no_resit">No. Resit</label>
                            <input type="text" id="no_resit" name="no_resit" class="form-control" value="{{ data_get($rekod, 'no_resit') }}">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card grid-margin">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="card-title mb-0">Kelayakan Ikhtisas</h6>
                        <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#modal-ikhtisas" data-mod="tambah"><i class="mdi mdi-plus mr-1"></i>Tambah</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 jadual-borang" id="jadual-ikhtisas">
                            <thead><tr><th>Bil</th><th>Kelayakan</th><th>Bidang</th><th>Tarikh Kelayakan</th><th>Tindakan</th></tr></thead>
                            <tbody>
                                @foreach ($ikhtisas as $baris)
                                    @continue($baris['kelayakan'] === '' && $baris['bidang'] === '' && $baris['tarikh'] === '')
                                    <tr>
                                        <td></td>
                                        <td>{{ $baris['kelayakan'] }}</td>
                                        <td>{{ $baris['bidang'] }}</td>
                                        <td>{{ $baris['tarikh'] }}</td>
                                        <td class="text-nowrap">@include('modul.separa.tindakan-baris')</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-5">
                    <div class="card grid-margin">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="card-title mb-0">Kelayakan Akademik</h6>
                                <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#modal-akademik" data-mod="tambah"><i class="mdi mdi-plus mr-1"></i>Tambah</button>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0 jadual-borang" id="jadual-akademik">
                                    <thead><tr><th>Bil</th><th>Kelayakan</th><th>Tarikh Kelayakan</th><th>Tindakan</th></tr></thead>
                                    <tbody>
                                        @foreach ($akademik as $baris)
                                            @continue($baris['kelayakan'] === '' && $baris['tarikh'] === '')
                                            <tr>
                                                <td></td>
                                                <td>{{ $baris['kelayakan'] }}</td>
                                                <td>{{ $baris['tarikh'] }}</td>
                                                <td class="text-nowrap">@include('modul.separa.tindakan-baris')</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="card grid-margin">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="card-title mb-0">Pengalaman Bekerja</h6>
                                <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#modal-pengalaman" data-mod="tambah"><i class="mdi mdi-plus mr-1"></i>Tambah</button>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0 jadual-borang" id="jadual-pengalaman">
                                    <thead><tr><th>Bil</th><th>Dari</th><th>Hingga</th><th>Bidang</th><th>Sebagai</th><th>Tindakan</th></tr></thead>
                                    <tbody>
                                        @foreach ($pengalaman as $baris)
                                            @continue($baris['dari'] === '' && $baris['hingga'] === '' && $baris['bidang'] === '' && $baris['sebagai'] === '')
                                            <tr>
                                                <td></td>
                                                <td>{{ $baris['dari'] }}</td>
                                                <td>{{ $baris['hingga'] }}</td>
                                                <td>{{ $baris['bidang'] }}</td>
                                                <td>{{ $baris['sebagai'] }}</td>
                                                <td class="text-nowrap">@include('modul.separa.tindakan-baris')</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card grid-margin">
                <div class="card-body">
                    <h6 class="card-title">Latihan Transkrip</h6>
                    <div class="table-responsive">
                        <table class="table table-hover mb-3 jadual-borang" id="jadual-transkrip">
                            <thead><tr><th>Bil</th><th>Latihan</th><th>Masa LJM</th><th>Masa Catit</th><th>Tindakan</th></tr></thead>
                            <tbody>
                                @foreach (\App\Support\RekodJururawat::transkrip() as $baris)
                                    <tr>
                                        <td></td>
                                        <td>{{ $baris['nama'] }}</td>
                                        <td>{{ $baharu ? '' : $baris['masa'].' '.$baris['unit'] }}</td>
                                        <td></td>
                                        <td class="text-nowrap">@include('modul.separa.tindakan-baris', ['hapus' => false])</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="row">
                        <div class="col-md-4 form-group mb-0">
                            <label for="jumlah_teori">Jumlah Teori</label>
                            <input type="text" id="jumlah_teori" class="form-control" value="{{ $baharu ? '' : $jumlah['teori'].' j' }}">
                        </div>
                        <div class="col-md-4 form-group mb-0">
                            <label for="jumlah_amali">Jumlah Amali</label>
                            <input type="text" id="jumlah_amali" class="form-control" value="{{ $baharu ? '' : $jumlah['amali'].' m' }}">
                        </div>
                        <div class="col-md-4 form-group mb-0">
                            <label for="nursing_sciences">Nursing Sciences</label>
                            <input type="text" id="nursing_sciences" class="form-control" value="{{ $baharu ? '' : $jumlah['teori'].' j' }}">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card grid-margin">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="card-title mb-0">Majikan</h6>
                        <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#modal-majikan" data-mod="tambah"><i class="mdi mdi-plus mr-1"></i>Tambah</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 jadual-borang" id="jadual-majikan">
                            <thead><tr><th>Bil</th><th>Majikan</th><th>Tempoh Sah Laku</th><th>Tarikh Tamat</th><th>Tindakan</th></tr></thead>
                            <tbody>
                                @foreach ($majikan as $baris)
                                    @continue($baris['nama'] === '' && $baris['mula'] === '' && $baris['tamat'] === '')
                                    <tr>
                                        <td></td>
                                        <td>{{ $baris['nama'] }}</td>
                                        <td>{{ $baris['mula'] }}</td>
                                        <td>{{ $baris['tamat'] }}</td>
                                        <td class="text-nowrap">@include('modul.separa.tindakan-baris')</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card grid-margin">
                <div class="card-body">
                    <h6 class="card-title">Senarai Semak Dokumen</h6>
                    <div class="row mb-3">
                        @foreach (\App\Support\RekodJururawat::dokumen() as $dokumen)
                            <div class="col-md-6">
                                <div class="form-check mb-2">
                                    <label class="form-check-label" for="dokumen-{{ $loop->index }}">
                                        <input type="checkbox" class="form-check-input" id="dokumen-{{ $loop->index }}" name="dokumen[]" value="{{ $dokumen }}" @checked(in_array($dokumen, data_get($rekod, 'dokumen', []), true))>
                                        {{ $dokumen }}
                                    </label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label for="status_dokumen">Status</label>
                            @include('modul.separa.pilih-jururawat', ['nama' => 'status_dokumen', 'kunci' => 'status_dokumen', 'pilihan' => \App\Support\RekodJururawat::statusSemak(), 'rekod' => $rekod])
                        </div>
                        <div class="col-md-8 form-group">
                            <label for="catatan_dokumen">Catatan</label>
                            <textarea id="catatan_dokumen" name="catatan_dokumen" class="form-control" rows="2">{{ data_get($rekod, 'catatan_dokumen') }}</textarea>
                        </div>
                        <div class="col-md-8 form-group mb-md-0">
                            <label for="keputusan">Keputusan Mesyuarat Jawatankuasa Kelulusan Pengambilan Jururawat Asing</label>
                            <textarea id="keputusan" name="keputusan" class="form-control" rows="3">{{ data_get($rekod, 'keputusan') }}</textarea>
                        </div>
                        <div class="col-md-4 form-group mb-0">
                            <label>Tarikh Kelulusan</label>
                            <div class="d-flex align-items-center">
                                <input type="text" name="tarikh_kelulusan_mula" class="form-control" value="{{ data_get($rekod, 'tarikh_kelulusan_mula') }}">
                                <span class="mx-2">-</span>
                                <input type="text" name="tarikh_kelulusan_tamat" class="form-control" value="{{ data_get($rekod, 'tarikh_kelulusan_tamat') }}">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end mb-4">
                <a class="btn btn-secondary mr-2" href="{{ $kembali }}">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>

        <div class="modal fade" id="modal-ikhtisas" tabindex="-1" role="dialog" aria-labelledby="tajuk-modal-ikhtisas" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <form class="modal-content" id="borang-ikhtisas">
                    <div class="modal-header">
                        <h5 class="modal-title" id="tajuk-modal-ikhtisas">Tambah</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="ikhtisas-kelayakan">Kelayakan</label>
                            <select id="ikhtisas-kelayakan" class="form-control">
                                <option value="">Pilih</option>
                                @foreach (\App\Support\RekodJururawat::kelayakanIkhtisas() as $pilihan)
                                    <option value="{{ $pilihan }}">{{ $pilihan }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="ikhtisas-bidang">Bidang</label>
                            <input type="text" id="ikhtisas-bidang" class="form-control">
                        </div>
                        <div class="form-group mb-0">
                            <label for="ikhtisas-tarikh">Tarikh Kelayakan</label>
                            <input type="text" id="ikhtisas-tarikh" class="form-control" placeholder="dd/MM/yyyy">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="modal fade" id="modal-akademik" tabindex="-1" role="dialog" aria-labelledby="tajuk-modal-akademik" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <form class="modal-content" id="borang-akademik">
                    <div class="modal-header">
                        <h5 class="modal-title" id="tajuk-modal-akademik">Tambah</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="akademik-kelayakan">Kelayakan</label>
                            <input type="text" id="akademik-kelayakan" class="form-control">
                        </div>
                        <div class="form-group mb-0">
                            <label for="akademik-tarikh">Tarikh Kelayakan</label>
                            <input type="text" id="akademik-tarikh" class="form-control">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="modal fade" id="modal-pengalaman" tabindex="-1" role="dialog" aria-labelledby="tajuk-modal-pengalaman" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <form class="modal-content" id="borang-pengalaman">
                    <div class="modal-header">
                        <h5 class="modal-title" id="tajuk-modal-pengalaman">Tambah</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label for="pengalaman-dari">Dari</label>
                                <input type="text" id="pengalaman-dari" class="form-control" placeholder="dd/MM/yyyy">
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="pengalaman-hingga">Hingga</label>
                                <input type="text" id="pengalaman-hingga" class="form-control" placeholder="dd/MM/yyyy">
                            </div>
                            <div class="col-md-6 form-group mb-md-0">
                                <label for="pengalaman-bidang">Bidang</label>
                                <input type="text" id="pengalaman-bidang" class="form-control">
                            </div>
                            <div class="col-md-6 form-group mb-0">
                                <label for="pengalaman-sebagai">Sebagai</label>
                                <input type="text" id="pengalaman-sebagai" class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="modal fade" id="modal-majikan" tabindex="-1" role="dialog" aria-labelledby="tajuk-modal-majikan" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <form class="modal-content" id="borang-majikan">
                    <div class="modal-header">
                        <h5 class="modal-title" id="tajuk-modal-majikan">Tambah</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="majikan-nama">Majikan</label>
                            <input type="text" id="majikan-nama" class="form-control">
                        </div>
                        <div class="form-group">
                            <label for="majikan-mula">Tempoh Sah Laku</label>
                            <input type="text" id="majikan-mula" class="form-control" placeholder="dd/MM/yyyy">
                        </div>
                        <div class="form-group mb-0">
                            <label for="majikan-tamat">Tarikh Tamat</label>
                            <input type="text" id="majikan-tamat" class="form-control" placeholder="dd/MM/yyyy">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="modal fade" id="modal-transkrip" tabindex="-1" role="dialog" aria-labelledby="tajuk-modal-transkrip" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <form class="modal-content" id="borang-transkrip">
                    <div class="modal-header">
                        <h5 class="modal-title" id="tajuk-modal-transkrip">Kemas Kini</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <p class="font-weight-bold" id="transkrip-subjek"></p>
                        <div class="form-group">
                            <label for="transkrip-ljm">Masa LJM</label>
                            <input type="text" id="transkrip-ljm" class="form-control">
                        </div>
                        <div class="form-group mb-0">
                            <label for="transkrip-catit">Masa Catit</label>
                            <input type="text" id="transkrip-catit" class="form-control">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script type="application/json" id="contoh-jururawat">@json($contohKp)</script>
@endsection

@push('scripts')
    @include('modul.skrip-jadual-borang')
@endpush
