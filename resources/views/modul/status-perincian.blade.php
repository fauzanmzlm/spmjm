@extends('layouts.app')

@php
    $adalahCuti = $jenis === 'cuti';
    $senarai = $adalahCuti ? 'Senarai Jururawat Cuti Sakit' : 'Senarai Jururawat Meninggal Dunia';
    $slug = $adalahCuti ? 'senarai-cuti-sakit' : 'senarai-meninggal-dunia';
@endphp

@section('title', $rekod['nama'].' · SPMJM')

@section('content')
    <div class="dashboard-header d-flex align-items-start justify-content-between flex-wrap grid-margin border-bottom pb-3">
        <div>
            <a class="d-inline-flex align-items-center text-muted mb-2" href="{{ route('modul.tunjuk', $slug) }}">
                <i class="mdi mdi-arrow-left mr-1"></i> {{ $senarai }}
            </a>
            <h4 class="mb-1 font-weight-bold">{{ $rekod['nama'] }}</h4>
            <p class="text-muted mb-2">{{ $rekod['gred'] }}</p>
            <div class="d-none d-md-flex">
                <p class="text-muted mb-0 tx-13">Profiling</p>
                <i class="mdi mdi-chevron-right text-muted"></i>
                <a class="text-muted mb-0 tx-13" href="{{ route('modul.tunjuk', $slug) }}">{{ $senarai }}</a>
                <i class="mdi mdi-chevron-right text-muted"></i>
                <p class="text-muted mb-0 tx-13">Butiran</p>
            </div>
        </div>
        <button type="button" class="btn btn-primary mt-3 mt-md-0" data-toggle="modal" data-target="#modal-status">
            <i class="mdi mdi-pencil mr-1"></i> Kemas Kini
        </button>
    </div>

    <div class="row">
        <div class="col-md-4 grid-margin">
            <div class="card h-100">
                <div class="card-body">
                    <p class="text-muted mb-1 tx-12">No. KP</p>
                    <p class="font-weight-bold mb-3">{{ $rekod['no_kp'] }}</p>
                    <p class="text-muted mb-1 tx-12">Jenis Pendaftaran</p>
                    <p class="font-weight-bold mb-3">{{ $rekod['jenis'] }}</p>
                    @if ($adalahCuti)
                        <p class="text-muted mb-1 tx-12">Tarikh Mula</p>
                        <p class="font-weight-bold mb-3">{{ $rekod['mula'] }}</p>
                        <p class="text-muted mb-1 tx-12">Tarikh Tamat</p>
                        <p class="font-weight-bold mb-3">{{ $rekod['tamat'] }}</p>
                        <p class="text-muted mb-1 tx-12">Tempoh (Hari)</p>
                        <p class="font-weight-bold mb-0">{{ $rekod['tempoh'] }}</p>
                    @else
                        <p class="text-muted mb-1 tx-12">Tarikh Meninggal</p>
                        <p class="font-weight-bold mb-0">{{ $rekod['tarikh'] }}</p>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-md-8 grid-margin">
            <div class="card h-100">
                <div class="card-body">
                    <h6 class="card-title">{{ $adalahCuti ? 'Keterangan Sakit' : 'Keterangan' }}</h6>
                    <p class="mb-0" style="line-height: 1.7;">{{ $rekod['keterangan'] }}</p>
                </div>
            </div>
        </div>
    </div>

    @include('modul.modal-status', ['jenis' => $jenis, 'rekod' => $senaraiRekod, 'praisi' => $rekod])
@endsection

@push('scripts')
    <script>
        document.getElementById('borang-status').addEventListener('submit', function (acara) {
            acara.preventDefault();
            if (window.jQuery) {
                window.jQuery('#modal-status').modal('hide');
            }
        });
        document.getElementById('set-semula').addEventListener('click', function () {
            document.getElementById('borang-status').reset();
            if (window.isiKeterangan) {
                window.isiKeterangan(document.getElementById('keterangan').value);
            }
        });
        document.getElementById('cari-no-kp').addEventListener('click', function () {
            var contoh = JSON.parse(document.getElementById('contoh-rekod').textContent || '[]');
            var nombor = document.getElementById('no-kp').value.trim();
            var padanan = contoh.find(function (rekod) { return rekod.no_kp === nombor; });
            if (!padanan) {
                return;
            }
            document.getElementById('nama-jururawat').value = padanan.nama;
            document.getElementById('gred-jawatan').value = padanan.gred;
            document.getElementById('jenis-pendaftaran').value = padanan.jenis;
        });
    </script>
@endpush
