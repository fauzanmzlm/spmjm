<div class="dashboard-header d-flex flex-column grid-margin">
    <div class="d-flex align-items-center flex-wrap border-bottom pb-3">
        <h4 class="mb-0 font-weight-bold">Statistik</h4>
        <div class="d-none d-md-flex ml-3">
            <p class="text-muted mb-0 tx-13">Profiling</p>
            <i class="mdi mdi-chevron-right text-muted"></i>
            <p class="text-muted mb-0 tx-13">Statistik</p>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12 grid-margin">
        <div class="card">
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    @foreach ($laporan as $item)
                        <a class="list-group-item list-group-item-action px-4 py-3" href="{{ route('modul.statistik.tunjuk', $item['kod']) }}">
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="pr-3">
                                    <h6 class="mb-1 font-weight-bold">{{ $item['nama'] }}</h6>
                                    <p class="mb-0 text-muted">{{ $item['borang'] }} · {{ $item['kekerapan'] }}</p>
                                </div>
                                <i class="mdi mdi-chevron-right text-muted"></i>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
