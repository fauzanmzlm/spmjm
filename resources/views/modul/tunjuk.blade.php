@extends('layouts.app')

@section('title', $halaman['label'].' · SPMJM')

@section('content')
    @if ($halaman['slug'] === 'profiling-dashboard')
        @include('modul.profiling-dashboard')
    @elseif ($halaman['slug'] === 'statistik')
        @include('modul.statistik')
    @elseif ($halaman['slug'] === 'senarai-cuti-sakit')
        @include('modul.senarai-status', ['jenis' => 'cuti', 'rekod' => $rekodStatus])
    @elseif ($halaman['slug'] === 'senarai-meninggal-dunia')
        @include('modul.senarai-status', ['jenis' => 'meninggal', 'rekod' => $rekodStatus])
    @elseif ($halaman['slug'] === 'maklumat-jururawat')
        @include('modul.senarai-jururawat', ['rekod' => $jururawat])
    @else
    <div class="dashboard-header d-flex flex-column grid-margin">
        <div class="d-flex align-items-center justify-content-between flex-wrap border-bottom pb-3">
            <div class="d-flex align-items-center">
                <h4 class="mb-0 font-weight-bold">{{ $halaman['label'] }}</h4>
                <div class="d-none d-md-flex ml-3">
                    <p class="text-muted mb-0 tx-13">{{ $halaman['kumpulan'] }}</p>
                    <i class="mdi mdi-chevron-right text-muted"></i>
                    <p class="text-muted mb-0 tx-13">{{ $halaman['label'] }}</p>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12 grid-margin">
            <div class="card">
                <div class="card-body">
                    <h6 class="card-title">Belum dibina</h6>
                    <p class="text-muted mb-0">
                        Borang dan senarai bagi {{ $halaman['label'] }} menyusul. Menu ini disediakan mengikut BRS supaya kulit sistem lengkap.
                    </p>
                </div>
            </div>
        </div>
    </div>
    @endif
@endsection
