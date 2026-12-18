@php
    $adalahCuti = $jenis === 'cuti';
    $tajuk = $adalahCuti ? 'Senarai Jururawat Cuti Sakit' : 'Senarai Jururawat Meninggal Dunia';
    $ayat = $adalahCuti
        ? 'Rekod cuti sakit jururawat. Meninggal dunia disimpan pada senarai yang berasingan.'
        : 'Rekod kematian jururawat. Cuti sakit disimpan pada senarai yang berasingan.';
    $laluanButiran = $adalahCuti ? 'modul.cuti.tunjuk' : 'modul.meninggal.tunjuk';
@endphp

<div class="dashboard-header d-flex align-items-start justify-content-between flex-wrap grid-margin border-bottom pb-3">
    <div>
        <h4 class="mb-1 font-weight-bold">{{ $tajuk }}</h4>
        <div class="d-none d-md-flex mb-2">
            <p class="text-muted mb-0 tx-13">Profiling</p>
            <i class="mdi mdi-chevron-right text-muted"></i>
            <p class="text-muted mb-0 tx-13">{{ $tajuk }}</p>
        </div>
        <p class="text-muted mb-0">{{ $ayat }}</p>
    </div>
    <button type="button" class="btn btn-primary mt-3 mt-md-0" data-toggle="modal" data-target="#modal-status" data-mod="tambah">
        <i class="mdi mdi-plus mr-1"></i> Tambah
    </button>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="jadual-status">
                        <thead>
                            <tr>
                                <th>Bil</th>
                                <th>Nama</th>
                                <th>No. KP</th>
                                <th>Gred Jawatan</th>
                                @if ($adalahCuti)
                                    <th>Tarikh Mula</th>
                                    <th>Tarikh Tamat</th>
                                    <th>Tempoh (Hari)</th>
                                @else
                                    <th>Tarikh Meninggal</th>
                                @endif
                                <th>Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rekod as $baris)
                                <tr class="baris-rekod" data-href="{{ route($laluanButiran, $baris['id']) }}" style="cursor: pointer;">
                                    <td></td>
                                    <td class="font-weight-bold">{{ $baris['nama'] }}</td>
                                    <td>{{ $baris['no_kp'] }}</td>
                                    <td>{{ $baris['gred'] }}</td>
                                    @if ($adalahCuti)
                                        <td>{{ $baris['mula'] }}</td>
                                        <td>{{ $baris['tamat'] }}</td>
                                        <td>{{ $baris['tempoh'] }}</td>
                                    @else
                                        <td>{{ $baris['tarikh'] }}</td>
                                    @endif
                                    <td class="text-nowrap lajur-tindakan">
                                        <a class="btn btn-sm btn-info mr-1" href="{{ route($laluanButiran, $baris['id']) }}"><i class="mdi mdi-eye mr-1"></i>Lihat</a>
                                        <button type="button" class="btn btn-sm btn-warning mr-1 js-kemaskini" data-toggle="modal" data-target="#modal-status" data-rekod='@json($baris)'><i class="mdi mdi-pencil mr-1"></i>Kemas Kini</button>
                                        <button type="button" class="btn btn-sm btn-danger js-hapus"><i class="mdi mdi-delete mr-1"></i>Hapus</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@include('modul.modal-status', ['jenis' => $jenis, 'rekod' => $rekod, 'praisi' => null])

@push('scripts')
    @include('modul.skrip-jadual-status')
@endpush
