@include('modul.separa.gaya-jururawat')

<div class="halaman-jururawat">
    <div class="dashboard-header d-flex align-items-start justify-content-between flex-wrap grid-margin border-bottom pb-3">
        <div>
            <h4 class="mb-1 font-weight-bold">Maklumat Jururawat</h4>
            <div class="d-none d-md-flex mb-2">
                <p class="text-muted mb-0 tx-13">Profiling</p>
                <i class="mdi mdi-chevron-right text-muted"></i>
                <p class="text-muted mb-0 tx-13">Maklumat Jururawat</p>
            </div>
            <p class="text-muted mb-0">Rekod pendaftaran, latihan, kelayakan, dan amalan jururawat.</p>
        </div>
        <a class="btn btn-primary mt-3 mt-md-0" href="{{ route('modul.jururawat.baharu') }}">
            <i class="mdi mdi-plus mr-1"></i> Tambah
        </a>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0" id="jadual-jururawat">
                            <thead>
                                <tr>
                                    <th>Bil</th>
                                    <th>Nama</th>
                                    <th>No. Pendaftaran</th>
                                    <th>No. KP</th>
                                    <th>Gred Jawatan</th>
                                    <th>Tempat Amalan</th>
                                    <th>Status</th>
                                    <th>Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rekod as $baris)
                                    <tr>
                                        <td></td>
                                        <td class="font-weight-bold">{{ $baris['nama'] }}</td>
                                        <td>{{ $baris['no_pendaftaran'] }}</td>
                                        <td>{{ $baris['no_kp'] }}</td>
                                        <td>{{ $baris['gred'] }}</td>
                                        <td>{{ $baris['apc'][0]['tempat'] ?? '' }}</td>
                                        <td>{{ $baris['status'] }}</td>
                                        <td class="text-nowrap">
                                            <a class="btn btn-sm btn-info mr-1" href="{{ route('modul.jururawat.tunjuk', $baris['id']) }}"><i class="mdi mdi-eye mr-1"></i>Lihat</a>
                                            <a class="btn btn-sm btn-warning mr-1" href="{{ route('modul.jururawat.kemaskini', $baris['id']) }}"><i class="mdi mdi-pencil mr-1"></i>Kemas Kini</a>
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
</div>

@push('scripts')
    @include('modul.skrip-jadual-jururawat')
@endpush
