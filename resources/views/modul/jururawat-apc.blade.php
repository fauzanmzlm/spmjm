@extends('layouts.app')

@php
    $kembali = route('modul.jururawat.tunjuk', $jururawat['id']);
@endphp

@section('title', 'Semak APC · '.$jururawat['nama'].' · SPMJM')

@section('content')
    @include('modul.separa.gaya-jururawat')
    <div class="halaman-jururawat">
        <div class="dashboard-header d-flex align-items-start justify-content-between flex-wrap grid-margin border-bottom pb-3">
            <div>
                <a class="d-inline-flex align-items-center text-muted mb-2" href="{{ $kembali }}">
                    <i class="mdi mdi-arrow-left mr-1"></i> {{ $jururawat['nama'] }}
                </a>
                <h4 class="mb-1 font-weight-bold">Semak APC {{ $apc['tahun'] }}</h4>
                <p class="text-muted mb-0">{{ $apc['no_apc'] }} · {{ $jururawat['no_pendaftaran'] }}</p>
            </div>
            @if ($apc['batal'])
                <span class="btn btn-danger mt-3 mt-md-0 disabled">Pembatalan APC / Ret Terpilih</span>
            @endif
        </div>

        <form id="borang-apc" action="#" method="get">
            <div class="card grid-margin">
                <div class="card-body">
                    <h6 class="card-title">Tempat Amalan</h6>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label for="no_apc">No. APC</label>
                            <input type="text" id="no_apc" class="form-control" value="{{ $apc['no_apc'] }}">
                        </div>
                        <div class="col-md-8 form-group">
                            <label for="tempat">Tempat Amalan</label>
                            <input type="text" id="tempat" class="form-control" value="{{ $apc['tempat'] }}">
                        </div>
                        <div class="col-12 form-group">
                            <label for="alamat">Alamat Amalan</label>
                            <textarea id="alamat" class="form-control" rows="3">{{ $apc['alamat'] }}</textarea>
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="poskod">Poskod</label>
                            <input type="text" id="poskod" class="form-control" value="{{ $apc['poskod'] }}">
                        </div>
                        <div class="col-md-5 form-group">
                            <label for="bandar">Bandar</label>
                            <input type="text" id="bandar" class="form-control" value="{{ $apc['bandar'] }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="negeri">Negeri</label>
                            <select id="negeri" class="form-control">
                                @foreach (\App\Support\RekodJururawat::negeri() as $negeri)
                                    <option value="{{ $negeri }}" @selected($apc['negeri'] === $negeri)>{{ $negeri }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 form-group mb-md-0">
                            <label for="telefon">No. Telefon</label>
                            <input type="text" id="telefon" class="form-control" value="{{ $apc['telefon'] }}">
                        </div>
                        <div class="col-md-4 form-group mb-md-0">
                            <label for="faks">No. Faks</label>
                            <input type="text" id="faks" class="form-control" value="{{ $apc['faks'] }}">
                        </div>
                        <div class="col-md-4 form-group mb-0">
                            <label for="sektor">Sektor</label>
                            <select id="sektor" class="form-control">
                                @foreach (\App\Support\RekodJururawat::sektor() as $sektor)
                                    <option value="{{ $sektor }}" @selected($apc['sektor'] === $sektor)>{{ $sektor }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card grid-margin">
                <div class="card-body">
                    <h6 class="card-title">Kebidanan I</h6>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label for="no_pd_kebidanan">No. PD Kebidanan I</label>
                            <input type="text" id="no_pd_kebidanan" class="form-control" value="{{ $apc['no_pd_kebidanan'] }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="tarikh_daftar_kebidanan">Tarikh Daftar Kbdn. I</label>
                            <input type="text" id="tarikh_daftar_kebidanan" class="form-control" value="{{ $apc['tarikh_daftar_kebidanan'] }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="kolej_kebidanan">Kolej / Institusi</label>
                            <input type="text" id="kolej_kebidanan" class="form-control" value="{{ $apc['kolej_kebidanan'] }}">
                        </div>
                        <div class="col-md-4 form-group mb-md-0">
                            <label for="mula_latihan_kebidanan">Tarikh Mula Latihan</label>
                            <input type="text" id="mula_latihan_kebidanan" class="form-control" value="{{ $apc['mula_latihan_kebidanan'] }}">
                        </div>
                        <div class="col-md-4 form-group mb-md-0">
                            <label for="tamat_latihan_kebidanan">Tarikh Tamat Latihan</label>
                            <input type="text" id="tamat_latihan_kebidanan" class="form-control" value="{{ $apc['tamat_latihan_kebidanan'] }}">
                        </div>
                        <div class="col-md-4 form-group mb-0">
                            <label for="peperiksaan_kebidanan">Tarikh Peperiksaan Lembaga</label>
                            <input type="text" id="peperiksaan_kebidanan" class="form-control" value="{{ $apc['peperiksaan_kebidanan'] }}">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card grid-margin">
                <div class="card-body">
                    <h6 class="card-title">Perkhidmatan</h6>
                    <div class="row">
                        <div class="col-md-3 form-group">
                            <label for="pd_umum">No. PD Kesihatan Umum</label>
                            <input type="text" id="pd_umum" class="form-control" value="{{ $apc['pd_umum'] }}">
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="pd_jiwa">No. PD Kesihatan Jiwa</label>
                            <input type="text" id="pd_jiwa" class="form-control" value="{{ $apc['pd_jiwa'] }}">
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="pd_masyarakat">No. PD Jururawat Masy.</label>
                            <input type="text" id="pd_masyarakat" class="form-control" value="{{ $apc['pd_masyarakat'] }}">
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="pd_penolong">No. PD Pen. Jururawat</label>
                            <input type="text" id="pd_penolong" class="form-control" value="{{ $apc['pd_penolong'] }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="tarikh_mula_berkhidmat">Tarikh Mula Berkhidmat</label>
                            <input type="text" id="tarikh_mula_berkhidmat" class="form-control" value="{{ $apc['tarikh_mula_berkhidmat'] }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="tarikh_sah_jawatan">Tarikh Sah Jawatan</label>
                            <input type="text" id="tarikh_sah_jawatan" class="form-control" value="{{ $apc['tarikh_sah_jawatan'] }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="markah_cpd">Markah CPD</label>
                            <input type="text" id="markah_cpd" class="form-control" value="{{ $apc['markah_cpd'] }}">
                        </div>
                        <div class="col-md-4 form-group mb-md-0">
                            <label for="gelaran">Gelaran Jawatan</label>
                            <select id="gelaran" class="form-control">
                                @foreach (\App\Support\RekodJururawat::gelaran() as $gelaran)
                                    <option value="{{ $gelaran }}" @selected($apc['gelaran'] === $gelaran)>{{ $gelaran }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 form-group mb-md-0">
                            <label for="gred">Gred Jawatan</label>
                            <select id="gred" class="form-control">
                                @foreach (\App\Support\RekodJururawat::gred() as $gred)
                                    <option value="{{ $gred }}" @selected($apc['gred'] === $gred)>{{ $gred }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 form-group mb-0">
                            <label for="status_semak">Status</label>
                            <select id="status_semak" class="form-control">
                                @foreach (\App\Support\RekodJururawat::statusSemak() as $status)
                                    <option value="{{ $status }}" @selected($apc['status_semak'] === $status)>{{ $status }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 form-group mb-0 mt-3">
                            <label for="catatan">Catatan</label>
                            <textarea id="catatan" class="form-control" rows="4">{{ $apc['catatan'] }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end mb-4">
                <a class="btn btn-secondary mr-2" href="{{ $kembali }}">Batal</a>
                <button type="submit" class="btn btn-outline-primary mr-2" name="mod" value="pilih">Simpan & Pilih</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        document.getElementById('borang-apc').addEventListener('submit', function (acara) {
            acara.preventDefault();
            window.location = @json($kembali);
        });
    </script>
@endpush
