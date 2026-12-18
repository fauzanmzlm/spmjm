@extends('layouts.app')

@section('title', $laporan['nama'].' · SPMJM')

@section('content')
    <div class="dashboard-header d-flex flex-column grid-margin">
        <div class="d-flex align-items-start justify-content-between flex-wrap border-bottom pb-3">
            <div>
                <a class="d-inline-flex align-items-center text-muted mb-2" href="{{ route('modul.tunjuk', 'statistik') }}">
                    <i class="mdi mdi-arrow-left mr-1"></i> Semua statistik
                </a>
                <h4 class="mb-2 font-weight-bold">{{ $laporan['nama'] }}</h4>
                <div class="d-none d-md-flex align-items-center">
                    <p class="text-muted mb-0 tx-13">Profiling</p>
                    <i class="mdi mdi-chevron-right text-muted"></i>
                    <a class="text-muted mb-0 tx-13" href="{{ route('modul.tunjuk', 'statistik') }}">Statistik</a>
                    <i class="mdi mdi-chevron-right text-muted"></i>
                    <p class="text-muted mb-0 tx-13">{{ $laporan['borang'] }}</p>
                </div>
            </div>
            <button type="button" class="btn btn-sm btn-outline-primary js-eksport-excel mt-3 mt-md-0"
                data-jadual="jadual-laporan"
                data-fail="{{ $laporan['fail'] }}"
                data-tajuk="{{ $laporan['borang'] }} · {{ $laporan['nama'] }}"
                data-tempoh="JKN Kedah · {{ $laporan['tempoh'] }}">
                <i class="mdi mdi-file-excel"></i> Eksport Excel
            </button>
        </div>
    </div>

    <div class="row">
        <div class="col-md-3 grid-margin">
            <div class="card">
                <div class="card-body">
                    <p class="text-muted mb-1 tx-12">Borang</p>
                    <p class="font-weight-bold mb-3">{{ $laporan['borang'] }}</p>
                    <p class="text-muted mb-1 tx-12">Negeri</p>
                    <p class="font-weight-bold mb-3">JKN Kedah</p>
                    <p class="text-muted mb-1 tx-12">Tempoh bacaan</p>
                    <p class="font-weight-bold mb-3">{{ $laporan['tempoh'] }}</p>
                    <p class="text-muted mb-1 tx-12">Kekerapan</p>
                    <p class="font-weight-bold mb-0">{{ $laporan['kekerapan'] }}</p>
                </div>
            </div>
        </div>
        <div class="col-md-9 grid-margin">
            <div class="card">
                <div class="card-body">
                    @if ($laporan['kod'] === 'ahk-1')
                        <p class="text-muted mb-3">Matriks gred pada borang mengira 1 orang. Senarai nama merekod 9 orang. Kad pengenalan, telefon dan alamat tidak dipaparkan.</p>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0" id="jadual-laporan">
                                <thead>
                                    <tr>
                                        <th>Jenis</th>
                                        <th>Nama</th>
                                        <th class="text-right">Umur</th>
                                        <th>Jawatan</th>
                                        <th>Gred</th>
                                        <th>Tempat bertugas</th>
                                        <th>Tarikh</th>
                                        <th>Pos basik</th>
                                        <th>Sebab</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>Bersara wajib</td>
                                        <td>Norkhomisah binti Che Sa</td>
                                        <td class="text-right">56</td>
                                        <td>Penyelia Jururawat Negeri</td>
                                        <td>U9 (U42)</td>
                                        <td>Unit Kejururawatan JKN Kedah</td>
                                        <td>3.10.2026</td>
                                        <td>Kebidanan; Kejururawatan kesihatan awam</td>
                                        <td>Tidak dinyatakan</td>
                                    </tr>
                                    <tr>
                                        <td>Bersara wajib</td>
                                        <td>Noor Azizah binti Ismail</td>
                                        <td class="text-right">56</td>
                                        <td>Jururawat</td>
                                        <td>U6 (KUP/TBK1)</td>
                                        <td>Hospital Yan</td>
                                        <td>17.10.2026</td>
                                        <td>Pediatrik</td>
                                        <td>Tidak dinyatakan</td>
                                    </tr>
                                    <tr>
                                        <td>Bersara wajib</td>
                                        <td>Noriza binti Abd Hamid</td>
                                        <td class="text-right">55</td>
                                        <td>Jururawat</td>
                                        <td>U7 (TBK2)</td>
                                        <td>Hospital Yan</td>
                                        <td>20.10.2026</td>
                                        <td>Penjagaan rapi; Kebidanan</td>
                                        <td>Tidak dinyatakan</td>
                                    </tr>
                                    <tr>
                                        <td>Bersara pilihan</td>
                                        <td>Rozaini binti Salleh</td>
                                        <td class="text-right">55</td>
                                        <td>Penyelia Jururawat</td>
                                        <td>U7</td>
                                        <td>Klinik Kesihatan Bandar Alor Setar</td>
                                        <td>1.10.2026</td>
                                        <td>Kebidanan; Kejururawatan kesihatan awam</td>
                                        <td>Tidak dinyatakan</td>
                                    </tr>
                                    <tr>
                                        <td>Bersara pilihan</td>
                                        <td>Azilah binti Hassan</td>
                                        <td class="text-right">53</td>
                                        <td>Jururawat</td>
                                        <td>U6 (KUP/TBK1)</td>
                                        <td>Klinik Kesihatan Kuala Kedah</td>
                                        <td>1.10.2026</td>
                                        <td>Kecemasan</td>
                                        <td>Tidak dinyatakan</td>
                                    </tr>
                                    <tr>
                                        <td>Bersara pilihan</td>
                                        <td>Sarifah binti Jamaludin</td>
                                        <td class="text-right">53</td>
                                        <td>Jururawat</td>
                                        <td>U6 (KUP/TBK1)</td>
                                        <td>Klinik Kesihatan Lubuk Merbau</td>
                                        <td>Tidak dinyatakan</td>
                                        <td>Kebidanan; Kejururawatan kesihatan awam</td>
                                        <td>Masalah kesihatan</td>
                                    </tr>
                                    <tr>
                                        <td>Meninggal dunia</td>
                                        <td>Shuhaina binti Saad</td>
                                        <td class="text-right">45</td>
                                        <td>Jururawat masyarakat</td>
                                        <td>U2 (KUP/TBK1)</td>
                                        <td>Klinik Kesihatan Kota Sarang Semut</td>
                                        <td>10.10.2026</td>
                                        <td>Tidak dinyatakan</td>
                                        <td>Advanced pancreatic adenocarcinoma</td>
                                    </tr>
                                    <tr>
                                        <td>Meninggal dunia</td>
                                        <td>Fikriah binti Abd Hamid</td>
                                        <td class="text-right">51</td>
                                        <td>Jururawat</td>
                                        <td>U6 (KUP/TBK1)</td>
                                        <td>Klinik Kesihatan Kuala Nerang</td>
                                        <td>Tidak dinyatakan</td>
                                        <td>Kebidanan; Kejururawatan kesihatan awam</td>
                                        <td>Barah payudara</td>
                                    </tr>
                                    <tr>
                                        <td>Letak jawatan</td>
                                        <td>Nurnissa Nabila binti Azhar</td>
                                        <td class="text-right">36</td>
                                        <td>Jururawat</td>
                                        <td>U5</td>
                                        <td>KK Taman Selasih</td>
                                        <td>01.09.2026</td>
                                        <td>Kaunseling HIV/AIDS</td>
                                        <td>Masalah peribadi</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="mb-3">Bacaan terakhir {{ $laporan['tempoh'] }}. Kitaran Jun 2025 dan Jun 2026 tiada.</p>
                        <div class="table-responsive">
                            <table class="table mb-0" id="jadual-laporan">
                                <thead>
                                    <tr>
                                        <th>Borang</th>
                                        <th>Laporan</th>
                                        <th>Bacaan terakhir</th>
                                        <th>Kitaran</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>{{ $laporan['borang'] }}</td>
                                        <td>{{ $laporan['nama'] }}</td>
                                        <td>{{ $laporan['tempoh'] }}</td>
                                        <td>{{ $laporan['kekerapan'] }}</td>
                                        <td>Tiada bacaan semasa</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/xlsx.full.min.js') }}"></script>
    <script src="{{ asset('js/reten-eksport.js') }}"></script>
@endpush
