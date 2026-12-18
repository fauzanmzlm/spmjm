<style>
    .senarai-laporan .list-group-item {
        border-left: 0;
        border-right: 0;
        border-radius: 0;
        color: #1b1b28;
        font-weight: 500;
        padding: .85rem 1rem;
    }
    .senarai-laporan .list-group-item:first-child {
        border-top: 0;
    }
    .senarai-laporan .list-group-item.active {
        background: #1e88e5;
        border-color: #1e88e5;
        color: #fff;
    }
    .reten-nota {
        border-left: 3px solid #ffaf00;
        background: #fff8e8;
    }
</style>

<div class="dashboard-header d-flex flex-column grid-margin">
    <div class="d-flex align-items-center flex-wrap border-bottom pb-3">
        <h4 class="mb-0 font-weight-bold">Statistik</h4>
        <span class="badge badge-warning ml-2" style="letter-spacing:.06em;text-transform:uppercase;font-size:11px;">Bayangan</span>
        <div class="d-none d-md-flex ml-3">
            <p class="text-muted mb-0 tx-13">Profiling</p>
            <i class="mdi mdi-chevron-right text-muted"></i>
            <p class="text-muted mb-0 tx-13">Statistik</p>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-4 grid-margin">
        <div class="card">
            <div class="card-body">
                <p class="text-muted mb-2">Laporan</p>
                <div class="list-group list-group-flush senarai-laporan" id="senarai-laporan">
                    <button type="button" class="list-group-item list-group-item-action" data-laporan="tamat">Tamat perkhidmatan</button>
                    <button type="button" class="list-group-item list-group-item-action active" data-laporan="jantina">Jantina, bangsa dan umur</button>
                    <button type="button" class="list-group-item list-group-item-action" data-laporan="kelayakan">Senarai kelayakan</button>
                    <button type="button" class="list-group-item list-group-item-action" data-laporan="kursus">Bilangan kursus pengkhususan</button>
                    <button type="button" class="list-group-item list-group-item-action" data-laporan="ijazah">Bilangan ijazah, sarjana dan PhD</button>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-8 grid-margin">
        <div class="card d-none" data-panel="tamat">
            <div class="card-body">
                <div class="d-flex align-items-start justify-content-between flex-wrap mb-3">
                    <div>
                        <h6 class="card-title mb-1">Reten Jururawat Yang Tamat Perkhidmatan</h6>
                        <p class="text-muted mb-0">Bersara, letak jawatan, dibuang kerja dan meninggal dunia. Contoh JKN Kedah, Oktober 2026. Kad pengenalan, telefon dan alamat tidak dipaparkan.</p>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary js-eksport-excel mt-2"
                        data-jadual="jadual-ahk1"
                        data-fail="AHK1-keluar-oktober-2026.xlsx"
                        data-tajuk="AHK 1 · Jururawat yang tamat perkhidmatan"
                        data-tempoh="JKN Kedah · Oktober 2026">
                        <i class="mdi mdi-file-excel"></i> Eksport Excel
                    </button>
                </div>
                <div class="reten-nota rounded px-3 py-2 mb-3 tx-13">
                    Matriks gred pada borang yang sama hanya mengira 1 orang (bersara wajib, U9). Senarai nama merekod 9 orang. Bayangan ini memakai senarai nama.
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="jadual-ahk1">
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
            </div>
        </div>

        <div class="card" data-panel="jantina">
            <div class="card-body">
                @include('modul.separa.laporan-luput', [
                    'tajuk' => 'Kedudukan Anggota Kejururawatan Mengikut Jantina, Bangsa Dan Umur',
                    'ringkas' => 'Kedudukan jururawat mengikut jantina, bangsa, dan lingkungan umur.',
                    'jadual' => 'jadual-ahk5',
                    'fail' => 'AHK5-jantina-bangsa-umur.xlsx',
                    'borang' => 'AHK 5',
                ])
            </div>
        </div>

        <div class="card d-none" data-panel="kelayakan">
            <div class="card-body">
                @include('modul.separa.laporan-luput', [
                    'tajuk' => 'Senarai Jururawat Yang Mempunyai Sijil Pengkhususan',
                    'ringkas' => 'Pos basik, diploma lanjutan, sarjana muda, sarjana dan PhD.',
                    'jadual' => 'jadual-ahk6',
                    'fail' => 'AHK6-senarai-kelayakan.xlsx',
                    'borang' => 'AHK 6',
                ])
            </div>
        </div>

        <div class="card d-none" data-panel="kursus">
            <div class="card-body">
                @include('modul.separa.laporan-luput', [
                    'tajuk' => 'Bilangan Jururawat Yang Mempunyai Kursus Pengkhususan',
                    'ringkas' => 'Kiraan jururawat mengikut kursus pengkhususan.',
                    'jadual' => 'jadual-ahk7',
                    'fail' => 'AHK7-kursus-pengkhususan.xlsx',
                    'borang' => 'AHK 7',
                ])
            </div>
        </div>

        <div class="card d-none" data-panel="ijazah">
            <div class="card-body">
                @include('modul.separa.laporan-luput', [
                    'tajuk' => 'Bilangan Jururawat Yang Berijazah, Sarjana dan PhD',
                    'ringkas' => 'Kiraan ijazah, sarjana dan PhD mengikut gred.',
                    'jadual' => 'jadual-ahk13',
                    'fail' => 'AHK13-ijazah-sarjana-phd.xlsx',
                    'borang' => 'AHK 13',
                ])
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script src="{{ asset('js/xlsx.full.min.js') }}"></script>
    <script src="{{ asset('js/reten-eksport.js') }}"></script>
    <script>
        document.getElementById('senarai-laporan').addEventListener('click', function (acara) {
            var butang = acara.target.closest('[data-laporan]');
            if (!butang) {
                return;
            }
            var kod = butang.getAttribute('data-laporan');
            this.querySelectorAll('[data-laporan]').forEach(function (item) {
                item.classList.toggle('active', item === butang);
            });
            document.querySelectorAll('[data-panel]').forEach(function (panel) {
                panel.classList.toggle('d-none', panel.getAttribute('data-panel') !== kod);
            });
        });
    </script>
@endpush
