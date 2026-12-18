<style>
    .reten-lencana {
        letter-spacing: .06em;
        text-transform: uppercase;
        font-size: 11px;
    }
    .reten-cip {
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        margin: 0 .4rem .4rem 0;
        padding: .28rem .65rem .28rem .35rem;
        border-radius: 999px;
        background: #f5f6fa;
        font-size: 12px;
    }
    .reten-kad h2 {
        font-size: 1.7rem;
        line-height: 1.1;
    }
    .reten-ikon {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        flex: none;
    }
    .reten-tegas td:first-child {
        box-shadow: inset 3px 0 0 #ff4747;
    }
    .reten-kumpulan td {
        background: #f8f9fb;
        font-weight: 600;
    }
    .reten-nota {
        border-left: 3px solid #ffaf00;
        background: #fff8e8;
    }
</style>

<div class="dashboard-header d-flex flex-column grid-margin">
    <div class="d-flex align-items-start justify-content-between flex-wrap border-bottom pb-3 mb-3">
        <div>
            <span class="badge badge-warning reten-lencana mb-2">Bayangan</span>
            <h4 class="mb-1 font-weight-bold">Reten Anggota Kejururawatan</h4>
            <p class="text-muted mb-2">JKN Kedah · Oktober 2026</p>
            <p class="mb-0 tx-13 text-muted" style="max-width: 46rem;">
                Bayangan skrin yang akan ada pada sistem sebenar. Angka di bawah ialah contoh satu negeri dan satu tempoh, diambil daripada buku kerja reten. Ini bukan bacaan rasmi semasa.
            </p>
        </div>
        <div class="mt-3 mt-md-0 text-md-right">
            <p class="mb-1 tx-13"><span class="text-muted">Disediakan</span> Wan Shafina binti Wan Hussin</p>
            <p class="mb-1 tx-13 text-muted">Penyelia Jururawat Negeri U9</p>
            <p class="mb-1 tx-13"><span class="text-muted">Disemak</span> Zaitun binti Abdul Wahab</p>
            <p class="mb-0 tx-13 text-muted">Ketua Penyelia Jururawat Negeri U12</p>
        </div>
    </div>
    <div class="mb-3">
        <a class="btn btn-sm btn-outline-secondary mr-2 mb-2" href="#kekuatan">Kekuatan</a>
        <a class="btn btn-sm btn-outline-secondary mr-2 mb-2" href="#jururawat-kanan">Jururawat kanan</a>
        <a class="btn btn-sm btn-outline-secondary mr-2 mb-2" href="#pergerakan">Pergerakan</a>
        <a class="btn btn-sm btn-outline-secondary mb-2" href="#kompetensi">Kompetensi</a>
    </div>
    <div>
        <span class="reten-cip"><span class="badge badge-success">Semasa</span> AHK 1 · Keluar · Oktober 2026</span>
        <span class="reten-cip"><span class="badge badge-success">Semasa</span> AHK 2 · Perjawatan · Oktober 2026</span>
        <span class="reten-cip"><span class="badge badge-success">Semasa</span> AHK 4 · U41/U42/U44 · Oktober 2026</span>
        <span class="reten-cip"><span class="badge badge-danger">Kosong</span> Gain &amp; Lost · Oktober 2026</span>
        <span class="reten-cip"><span class="badge badge-info">Suku semasa</span> AHK 3 Hospital · September 2026</span>
        <span class="reten-cip"><span class="badge badge-info">Suku semasa</span> AHK 3 PKD · September 2026</span>
        <span class="reten-cip"><span class="badge badge-warning">Luput</span> AHK 5 · Disember 2024</span>
        <span class="reten-cip"><span class="badge badge-warning">Luput</span> AHK 6 · Disember 2024</span>
        <span class="reten-cip"><span class="badge badge-warning">Luput</span> AHK 7 · Disember 2024</span>
        <span class="reten-cip"><span class="badge badge-warning">Luput</span> AHK 13 · Disember 2024</span>
    </div>
</div>

<div class="d-flex align-items-center justify-content-between flex-wrap mb-3">
    <div>
        <h5 class="mb-1 font-weight-bold">Ringkasan pengisian</h5>
        <p class="text-muted mb-0 tx-13">AHK 2 · Oktober 2026 · JKN, perubatan dan kesihatan awam</p>
    </div>
    <button type="button" class="btn btn-sm btn-outline-primary js-eksport-excel mt-2"
        data-jadual="jadual-ahk2"
        data-fail="AHK2-pengisian-oktober-2026.xlsx"
        data-tajuk="AHK 2 · Penyata perjawatan kejururawatan"
        data-tempoh="JKN Kedah · Oktober 2026">
        <i class="mdi mdi-file-excel"></i> Eksport Excel
    </button>
</div>

<div class="row">
    <div class="col-md-6 col-xl-3 grid-margin stretch-card">
        <div class="card reten-kad">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <p class="text-muted mb-2">Pengisian</p>
                    <div class="reten-ikon bg-success text-white"><i class="mdi mdi-account-check"></i></div>
                </div>
                <h2 class="font-weight-bold mb-2">89.4%</h2>
                <p class="mb-0 text-muted">6,392 isi daripada 7,149 jawatan</p>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3 grid-margin stretch-card">
        <div class="card reten-kad">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <p class="text-muted mb-2">Kekosongan</p>
                    <div class="reten-ikon bg-danger text-white"><i class="mdi mdi-account-off"></i></div>
                </div>
                <h2 class="font-weight-bold mb-2">757</h2>
                <p class="mb-0 text-muted">Perubatan 524 · Kesihatan awam 232 · JKN 1</p>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3 grid-margin stretch-card">
        <div class="card reten-kad">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <p class="text-muted mb-2">Keluar bulan ini</p>
                    <div class="reten-ikon bg-warning text-white"><i class="mdi mdi-account-arrow-right"></i></div>
                </div>
                <h2 class="font-weight-bold mb-2">9</h2>
                <p class="mb-0 text-muted">3 wajib · 3 pilihan · 2 meninggal · 1 letak jawatan</p>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3 grid-margin stretch-card">
        <div class="card reten-kad">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <p class="text-muted mb-2">Jururawat kanan</p>
                    <div class="reten-ikon bg-primary text-white"><i class="mdi mdi-account-star"></i></div>
                </div>
                <h2 class="font-weight-bold mb-2">51<span class="tx-14 text-muted"> / 68</span></h2>
                <p class="mb-0 text-muted">17 kosong. 13 daripadanya di PKD.</p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12 grid-margin">
        <div class="card">
            <div class="card-body">
                <h6 class="card-title mb-3">Pecahan kategori</h6>
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="jadual-ahk2">
                        <thead>
                            <tr>
                                <th>Kategori</th>
                                <th class="text-right">Jawatan</th>
                                <th class="text-right">Isi</th>
                                <th class="text-right">Kosong</th>
                                <th>Kadar pengisian</th>
                                <th class="text-right">Kosong perubatan</th>
                                <th class="text-right">Kosong kesihatan awam</th>
                                <th class="text-right">Kosong JKN</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Jururawat</td>
                                <td class="text-right">5,602</td>
                                <td class="text-right">5,025</td>
                                <td class="text-right">577</td>
                                <td>
                                    <div>89.7%</div>
                                    <div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-success" style="width: 89.7%"></div></div>
                                </td>
                                <td class="text-right">443</td>
                                <td class="text-right">133</td>
                                <td class="text-right">1</td>
                            </tr>
                            <tr>
                                <td>Jururawat masyarakat</td>
                                <td class="text-right">1,542</td>
                                <td class="text-right">1,364</td>
                                <td class="text-right">178</td>
                                <td>
                                    <div>88.5%</div>
                                    <div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-success" style="width: 88.5%"></div></div>
                                </td>
                                <td class="text-right">80</td>
                                <td class="text-right">98</td>
                                <td class="text-right">0</td>
                            </tr>
                            <tr>
                                <td>Penolong jururawat dan bidan</td>
                                <td class="text-right">5</td>
                                <td class="text-right">3</td>
                                <td class="text-right">2</td>
                                <td>
                                    <div>60.0%</div>
                                    <div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-warning" style="width: 60%"></div></div>
                                </td>
                                <td class="text-right">1</td>
                                <td class="text-right">1</td>
                                <td class="text-right">0</td>
                            </tr>
                            <tr class="reten-kumpulan">
                                <td>Keseluruhan</td>
                                <td class="text-right">7,149</td>
                                <td class="text-right">6,392</td>
                                <td class="text-right">757</td>
                                <td>
                                    <div>89.4%</div>
                                    <div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-primary" style="width: 89.4%"></div></div>
                                </td>
                                <td class="text-right">524</td>
                                <td class="text-right">232</td>
                                <td class="text-right">1</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="d-flex align-items-center justify-content-between flex-wrap mb-3" id="kekuatan">
    <div>
        <h5 class="mb-1 font-weight-bold">Kekuatan mengikut fasiliti</h5>
        <p class="text-muted mb-0 tx-13">AHK 3 · September 2026 · suku terkini sebelum Oktober, bukan serahan lewat</p>
    </div>
</div>

<div class="row">
    <div class="col-12 grid-margin">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-start justify-content-between flex-wrap mb-3">
                    <div>
                        <h6 class="card-title mb-1">Hospital</h6>
                        <p class="text-muted mb-0 tx-13">Disusun mengikut jawatan jururawat yang kosong. Penolong jururawat tidak diisi pada helaian ini.</p>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary js-eksport-excel mt-2"
                        data-jadual="jadual-ahk3-hospital"
                        data-fail="AHK3-hospital-september-2026.xlsx"
                        data-tajuk="AHK 3 · Kedudukan anggota kejururawatan hospital"
                        data-tempoh="JKN Kedah · September 2026">
                        <i class="mdi mdi-file-excel"></i> Eksport Excel
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="jadual-ahk3-hospital">
                        <thead>
                            <tr>
                                <th>Hospital</th>
                                <th>Kategori</th>
                                <th class="text-right">Jawatan jururawat</th>
                                <th class="text-right">Isi</th>
                                <th class="text-right">Kosong</th>
                                <th>Kadar kosong</th>
                                <th class="text-right">Jawatan JM</th>
                                <th class="text-right">Isi JM</th>
                                <th class="text-right">Kosong JM</th>
                                <th>Penolong jururawat</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="reten-tegas">
                                <td>Hospital Pendang</td><td>Pakar minor</td>
                                <td class="text-right">396</td><td class="text-right">245</td><td class="text-right">151</td>
                                <td><div>38.1%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-danger" style="width: 38.1%"></div></div></td>
                                <td class="text-right">0</td><td class="text-right">0</td><td class="text-right">0</td><td>Tidak diisi</td>
                            </tr>
                            <tr class="reten-tegas">
                                <td>Hospital Baling</td><td>Tiada pakar</td>
                                <td class="text-right">403</td><td class="text-right">269</td><td class="text-right">134</td>
                                <td><div>33.3%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-danger" style="width: 33.3%"></div></div></td>
                                <td class="text-right">22</td><td class="text-right">19</td><td class="text-right">3</td><td>Tidak diisi</td>
                            </tr>
                            <tr>
                                <td>Hospital Sultanah Bahiyah</td><td>Pakar major</td>
                                <td class="text-right">1,497</td><td class="text-right">1,450</td><td class="text-right">47</td>
                                <td><div>3.1%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-success" style="width: 3.1%"></div></div></td>
                                <td class="text-right">182</td><td class="text-right">156</td><td class="text-right">26</td><td>Tidak diisi</td>
                            </tr>
                            <tr>
                                <td>Hospital Sultan Abdul Halim</td><td>Pakar major</td>
                                <td class="text-right">1,028</td><td class="text-right">996</td><td class="text-right">32</td>
                                <td><div>3.1%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-success" style="width: 3.1%"></div></div></td>
                                <td class="text-right">148</td><td class="text-right">138</td><td class="text-right">10</td><td>Tidak diisi</td>
                            </tr>
                            <tr>
                                <td>Hospital Sultanah Maliha, Langkawi</td><td>Pakar minor</td>
                                <td class="text-right">198</td><td class="text-right">182</td><td class="text-right">16</td>
                                <td><div>8.1%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-warning" style="width: 8.1%"></div></div></td>
                                <td class="text-right">28</td><td class="text-right">18</td><td class="text-right">10</td><td>Tidak diisi</td>
                            </tr>
                            <tr>
                                <td>Hospital Kulim</td><td>Pakar minor</td>
                                <td class="text-right">471</td><td class="text-right">457</td><td class="text-right">14</td>
                                <td><div>3.0%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-success" style="width: 3%"></div></div></td>
                                <td class="text-right">42</td><td class="text-right">37</td><td class="text-right">5</td><td>Tidak diisi</td>
                            </tr>
                            <tr>
                                <td>Hospital Jitra</td><td>Tiada pakar</td>
                                <td class="text-right">123</td><td class="text-right">109</td><td class="text-right">14</td>
                                <td><div>11.4%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-warning" style="width: 11.4%"></div></div></td>
                                <td class="text-right">27</td><td class="text-right">22</td><td class="text-right">5</td><td>Tidak diisi</td>
                            </tr>
                            <tr>
                                <td>Hospital Sik</td><td>Tiada pakar</td>
                                <td class="text-right">120</td><td class="text-right">106</td><td class="text-right">14</td>
                                <td><div>11.7%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-warning" style="width: 11.7%"></div></div></td>
                                <td class="text-right">16</td><td class="text-right">12</td><td class="text-right">4</td><td>Tidak diisi</td>
                            </tr>
                            <tr>
                                <td>Hospital Yan</td><td>Tiada pakar</td>
                                <td class="text-right">104</td><td class="text-right">92</td><td class="text-right">12</td>
                                <td><div>11.5%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-warning" style="width: 11.5%"></div></div></td>
                                <td class="text-right">19</td><td class="text-right">17</td><td class="text-right">2</td><td>Tidak diisi</td>
                            </tr>
                            <tr>
                                <td>Hospital Kuala Nerang</td><td>Tiada pakar</td>
                                <td class="text-right">104</td><td class="text-right">99</td><td class="text-right">5</td>
                                <td><div>4.8%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-success" style="width: 4.8%"></div></div></td>
                                <td class="text-right">27</td><td class="text-right">12</td><td class="text-right">15</td><td>Tidak diisi</td>
                            </tr>
                            <tr>
                                <td>JKN Pengurusan</td><td>Institusi</td>
                                <td class="text-right">6</td><td class="text-right">4</td><td class="text-right">2</td>
                                <td><div>33.3%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-danger" style="width: 33.3%"></div></div></td>
                                <td class="text-right">Tidak diisi</td><td class="text-right">Tidak diisi</td><td class="text-right">Tidak diisi</td><td>Tidak diisi</td>
                            </tr>
                            <tr>
                                <td>JKN Perubatan</td><td>Institusi</td>
                                <td class="text-right">3</td><td class="text-right">3</td><td class="text-right">0</td>
                                <td><div>0%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-success" style="width: 0%"></div></div></td>
                                <td class="text-right">Tidak diisi</td><td class="text-right">Tidak diisi</td><td class="text-right">Tidak diisi</td><td>Tidak diisi</td>
                            </tr>
                            <tr class="reten-kumpulan">
                                <td>Jumlah hospital</td><td></td>
                                <td class="text-right">4,453</td><td class="text-right">4,012</td><td class="text-right">441</td>
                                <td>9.9%</td>
                                <td class="text-right">511</td><td class="text-right">431</td><td class="text-right">80</td><td>Tidak diisi</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 grid-margin">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-start justify-content-between flex-wrap mb-3">
                    <div>
                        <h6 class="card-title mb-1">Pejabat kesihatan daerah</h6>
                        <p class="text-muted mb-0 tx-13">Disusun mengikut jawatan jururawat yang kosong.</p>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary js-eksport-excel mt-2"
                        data-jadual="jadual-ahk3-pkd"
                        data-fail="AHK3-pkd-september-2026.xlsx"
                        data-tajuk="AHK 3 · Kedudukan anggota kejururawatan PKD"
                        data-tempoh="JKN Kedah · September 2026">
                        <i class="mdi mdi-file-excel"></i> Eksport Excel
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="jadual-ahk3-pkd">
                        <thead>
                            <tr>
                                <th>Daerah</th>
                                <th class="text-right">Jawatan jururawat</th>
                                <th class="text-right">Isi</th>
                                <th class="text-right">Kosong</th>
                                <th>Kadar kosong</th>
                                <th class="text-right">Jawatan JM</th>
                                <th class="text-right">Isi JM</th>
                                <th class="text-right">Kosong JM</th>
                                <th class="text-right">Jawatan penolong</th>
                                <th class="text-right">Isi penolong</th>
                                <th class="text-right">Kosong penolong</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="reten-tegas">
                                <td>PKD Kota Setar</td>
                                <td class="text-right">244</td><td class="text-right">192</td><td class="text-right">52</td>
                                <td><div>21.3%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-danger" style="width: 21.3%"></div></div></td>
                                <td class="text-right">168</td><td class="text-right">157</td><td class="text-right">11</td>
                                <td class="text-right">1</td><td class="text-right">1</td><td class="text-right">0</td>
                            </tr>
                            <tr class="reten-tegas">
                                <td>PKD Kuala Muda</td>
                                <td class="text-right">230</td><td class="text-right">197</td><td class="text-right">33</td>
                                <td><div>14.3%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-warning" style="width: 14.3%"></div></div></td>
                                <td class="text-right">178</td><td class="text-right">168</td><td class="text-right">10</td>
                                <td class="text-right">2</td><td class="text-right">2</td><td class="text-right">0</td>
                            </tr>
                            <tr>
                                <td>PKD Langkawi</td>
                                <td class="text-right">73</td><td class="text-right">64</td><td class="text-right">9</td>
                                <td><div>12.3%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-warning" style="width: 12.3%"></div></div></td>
                                <td class="text-right">62</td><td class="text-right">45</td><td class="text-right">17</td>
                                <td class="text-right">0</td><td class="text-right">0</td><td class="text-right">0</td>
                            </tr>
                            <tr>
                                <td>PKD Padang Terap</td>
                                <td class="text-right">51</td><td class="text-right">43</td><td class="text-right">8</td>
                                <td><div>15.7%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-warning" style="width: 15.7%"></div></div></td>
                                <td class="text-right">63</td><td class="text-right">59</td><td class="text-right">4</td>
                                <td class="text-right">0</td><td class="text-right">0</td><td class="text-right">0</td>
                            </tr>
                            <tr>
                                <td>PKD Kulim</td>
                                <td class="text-right">125</td><td class="text-right">118</td><td class="text-right">7</td>
                                <td><div>5.6%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-success" style="width: 5.6%"></div></div></td>
                                <td class="text-right">110</td><td class="text-right">96</td><td class="text-right">14</td>
                                <td class="text-right">0</td><td class="text-right">0</td><td class="text-right">0</td>
                            </tr>
                            <tr>
                                <td>PKD Kubang Pasu</td>
                                <td class="text-right">130</td><td class="text-right">125</td><td class="text-right">5</td>
                                <td><div>3.8%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-success" style="width: 3.8%"></div></div></td>
                                <td class="text-right">112</td><td class="text-right">95</td><td class="text-right">17</td>
                                <td class="text-right">0</td><td class="text-right">0</td><td class="text-right">0</td>
                            </tr>
                            <tr>
                                <td>PKD Bandar Baharu</td>
                                <td class="text-right">47</td><td class="text-right">42</td><td class="text-right">5</td>
                                <td><div>10.6%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-warning" style="width: 10.6%"></div></div></td>
                                <td class="text-right">57</td><td class="text-right">47</td><td class="text-right">10</td>
                                <td class="text-right">0</td><td class="text-right">0</td><td class="text-right">0</td>
                            </tr>
                            <tr>
                                <td>PKD Sik</td>
                                <td class="text-right">50</td><td class="text-right">47</td><td class="text-right">3</td>
                                <td><div>6.0%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-success" style="width: 6%"></div></div></td>
                                <td class="text-right">63</td><td class="text-right">61</td><td class="text-right">2</td>
                                <td class="text-right">0</td><td class="text-right">0</td><td class="text-right">0</td>
                            </tr>
                            <tr>
                                <td>PKD Pendang</td>
                                <td class="text-right">43</td><td class="text-right">41</td><td class="text-right">2</td>
                                <td><div>4.7%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-success" style="width: 4.7%"></div></div></td>
                                <td class="text-right">57</td><td class="text-right">53</td><td class="text-right">4</td>
                                <td class="text-right">1</td><td class="text-right">0</td><td class="text-right">1</td>
                            </tr>
                            <tr>
                                <td>PKD Baling</td>
                                <td class="text-right">94</td><td class="text-right">93</td><td class="text-right">1</td>
                                <td><div>1.1%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-success" style="width: 1.1%"></div></div></td>
                                <td class="text-right">106</td><td class="text-right">98</td><td class="text-right">8</td>
                                <td class="text-right">0</td><td class="text-right">0</td><td class="text-right">0</td>
                            </tr>
                            <tr>
                                <td>PKD Yan</td>
                                <td class="text-right">45</td><td class="text-right">44</td><td class="text-right">1</td>
                                <td><div>2.2%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-success" style="width: 2.2%"></div></div></td>
                                <td class="text-right">55</td><td class="text-right">54</td><td class="text-right">1</td>
                                <td class="text-right">0</td><td class="text-right">0</td><td class="text-right">0</td>
                            </tr>
                            <tr>
                                <td>JKN Kesihatan Awam</td>
                                <td class="text-right">17</td><td class="text-right">16</td><td class="text-right">1</td>
                                <td><div>5.9%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-success" style="width: 5.9%"></div></div></td>
                                <td class="text-right">0</td><td class="text-right">0</td><td class="text-right">0</td>
                                <td class="text-right">0</td><td class="text-right">0</td><td class="text-right">0</td>
                            </tr>
                            <tr class="reten-kumpulan">
                                <td>Jumlah PKD</td>
                                <td class="text-right">1,149</td><td class="text-right">1,022</td><td class="text-right">127</td>
                                <td>11.1%</td>
                                <td class="text-right">1,031</td><td class="text-right">933</td><td class="text-right">98</td>
                                <td class="text-right">4</td><td class="text-right">3</td><td class="text-right">1</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row" id="jururawat-kanan">
    <div class="col-12 grid-margin">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-start justify-content-between flex-wrap mb-3">
                    <div>
                        <h6 class="card-title mb-1">Jururawat kanan U41, U42 dan U44</h6>
                        <p class="text-muted mb-0 tx-13">AHK 4 · Oktober 2026. Disusun mengikut kadar kosong, bukan saiz hospital. Jumlah negeri: 17 kosong.</p>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary js-eksport-excel mt-2"
                        data-jadual="jadual-ahk4"
                        data-fail="AHK4-jururawat-kanan-oktober-2026.xlsx"
                        data-tajuk="AHK 4 · Perjawatan jururawat U41/U42/U44"
                        data-tempoh="JKN Kedah · Oktober 2026">
                        <i class="mdi mdi-file-excel"></i> Eksport Excel
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-3" id="jadual-ahk4">
                        <thead>
                            <tr>
                                <th>Fasiliti</th>
                                <th class="text-right">Jawatan</th>
                                <th class="text-right">Isi</th>
                                <th class="text-right">Kosong</th>
                                <th>Kadar kosong</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="reten-tegas">
                                <td>PKD Kuala Muda</td><td class="text-right">11</td><td class="text-right">5</td><td class="text-right">6</td>
                                <td><div>54.5%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-danger" style="width: 54.5%"></div></div></td>
                            </tr>
                            <tr class="reten-tegas">
                                <td>PKD Kota Setar</td><td class="text-right">8</td><td class="text-right">4</td><td class="text-right">4</td>
                                <td><div>50.0%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-danger" style="width: 50%"></div></div></td>
                            </tr>
                            <tr>
                                <td>JKN Pengurusan</td><td class="text-right">2</td><td class="text-right">1</td><td class="text-right">1</td>
                                <td><div>50.0%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-danger" style="width: 50%"></div></div></td>
                            </tr>
                            <tr>
                                <td>PKD Langkawi</td><td class="text-right">2</td><td class="text-right">1</td><td class="text-right">1</td>
                                <td><div>50.0%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-danger" style="width: 50%"></div></div></td>
                            </tr>
                            <tr>
                                <td>PKD Sik</td><td class="text-right">2</td><td class="text-right">1</td><td class="text-right">1</td>
                                <td><div>50.0%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-danger" style="width: 50%"></div></div></td>
                            </tr>
                            <tr>
                                <td>Hospital Pendang</td><td class="text-right">4</td><td class="text-right">3</td><td class="text-right">1</td>
                                <td><div>25.0%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-warning" style="width: 25%"></div></div></td>
                            </tr>
                            <tr>
                                <td>PKD Kubang Pasu</td><td class="text-right">4</td><td class="text-right">3</td><td class="text-right">1</td>
                                <td><div>25.0%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-warning" style="width: 25%"></div></div></td>
                            </tr>
                            <tr>
                                <td>Hospital Sultan Abdul Halim</td><td class="text-right">7</td><td class="text-right">6</td><td class="text-right">1</td>
                                <td><div>14.3%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-warning" style="width: 14.3%"></div></div></td>
                            </tr>
                            <tr>
                                <td>Hospital Sultanah Bahiyah</td><td class="text-right">11</td><td class="text-right">10</td><td class="text-right">1</td>
                                <td><div>9.1%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-success" style="width: 9.1%"></div></div></td>
                            </tr>
                            <tr>
                                <td>Hospital Kulim</td><td class="text-right">6</td><td class="text-right">6</td><td class="text-right">0</td>
                                <td><div>0%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-success" style="width: 0%"></div></div></td>
                            </tr>
                            <tr>
                                <td>Hospital Sultanah Maliha, Langkawi</td><td class="text-right">3</td><td class="text-right">3</td><td class="text-right">0</td>
                                <td><div>0%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-success" style="width: 0%"></div></div></td>
                            </tr>
                            <tr>
                                <td>Hospital Baling</td><td class="text-right">2</td><td class="text-right">2</td><td class="text-right">0</td>
                                <td><div>0%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-success" style="width: 0%"></div></div></td>
                            </tr>
                            <tr>
                                <td>PKD Kulim</td><td class="text-right">2</td><td class="text-right">2</td><td class="text-right">0</td>
                                <td><div>0%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-success" style="width: 0%"></div></div></td>
                            </tr>
                            <tr>
                                <td>JKN Perubatan</td><td class="text-right">1</td><td class="text-right">1</td><td class="text-right">0</td>
                                <td><div>0%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-success" style="width: 0%"></div></div></td>
                            </tr>
                            <tr>
                                <td>JKN Kesihatan Awam</td><td class="text-right">1</td><td class="text-right">1</td><td class="text-right">0</td>
                                <td><div>0%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-success" style="width: 0%"></div></div></td>
                            </tr>
                            <tr>
                                <td>PKD Baling</td><td class="text-right">1</td><td class="text-right">1</td><td class="text-right">0</td>
                                <td><div>0%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-success" style="width: 0%"></div></div></td>
                            </tr>
                            <tr>
                                <td>PKD Pendang</td><td class="text-right">1</td><td class="text-right">1</td><td class="text-right">0</td>
                                <td><div>0%</div><div class="progress progress-sm mt-1" aria-hidden="true"><div class="progress-bar bg-success" style="width: 0%"></div></div></td>
                            </tr>
                            <tr class="reten-kumpulan">
                                <td>Jumlah negeri</td><td class="text-right">68</td><td class="text-right">51</td><td class="text-right">17</td>
                                <td>25.0%</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p class="text-muted mb-0 tx-13">Tiada jawatan U41/U42/U44 dalam contoh ini bagi Hospital Jitra, Hospital Sik, Hospital Yan, Hospital Kuala Nerang, PKD Padang Terap, PKD Bandar Baharu dan PKD Yan.</p>
            </div>
        </div>
    </div>
</div>

<div class="row" id="pergerakan">
    <div class="col-lg-8 grid-margin">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-start justify-content-between flex-wrap mb-3">
                    <div>
                        <h6 class="card-title mb-1">Keluar pada Oktober</h6>
                        <p class="text-muted mb-0 tx-13">AHK 1. Senarai nama ialah sumber. Kad pengenalan, telefon dan alamat tidak dipaparkan.</p>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary js-eksport-excel mt-2"
                        data-jadual="jadual-ahk1"
                        data-fail="AHK1-keluar-oktober-2026.xlsx"
                        data-tajuk="AHK 1 · Jururawat yang keluar"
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
    </div>
    <div class="col-lg-4 grid-margin">
        <div class="card h-100">
            <div class="card-body d-flex flex-column">
                <div class="d-flex align-items-start justify-content-between flex-wrap mb-3">
                    <div>
                        <h6 class="card-title mb-1">Gain &amp; Lost</h6>
                        <p class="text-muted mb-0 tx-13">Seharusnya bulanan. Helaian Oktober kosong, jadi tiada carta bersih.</p>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary js-eksport-excel mt-2"
                        data-jadual="jadual-gain-lost"
                        data-fail="Gain-Lost-oktober-2026.xlsx"
                        data-tajuk="Gain dan Lost · Pertambahan dan kehilangan"
                        data-tempoh="JKN Kedah · Oktober 2026">
                        <i class="mdi mdi-file-excel"></i> Eksport Excel
                    </button>
                </div>
                <div class="reten-nota rounded px-3 py-3 mb-3">
                    <p class="mb-1 font-weight-bold">Tiada rekod pertambahan</p>
                    <p class="mb-0 tx-13">Tanpa nama yang masuk, naik pangkat atau bertukar, baki bersih bulan ini tidak boleh dikira.</p>
                </div>
                <div class="table-responsive mt-auto">
                    <table class="table mb-0" id="jadual-gain-lost">
                        <thead>
                            <tr>
                                <th>Bil</th>
                                <th>Nama</th>
                                <th>Jawatan / gred</th>
                                <th>Pergerakan</th>
                                <th>Tarikh</th>
                                <th>Tempat</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="6">Tiada rekod. Helaian Gain &amp; Lost bagi Oktober 2026 kosong.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row" id="kompetensi">
    <div class="col-12 grid-margin">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-start justify-content-between flex-wrap mb-3">
                    <div>
                        <h6 class="card-title mb-1">Kompetensi</h6>
                        <p class="text-muted mb-0 tx-13">AHK 5, 6, 7 dan 13 diserah pada Jun dan Disember. Oktober bukan bulan serahan, tetapi bacaan terakhir masih Disember 2024. Kitaran Jun 2025 dan Jun 2026 tiada dalam contoh ini.</p>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary js-eksport-excel mt-2"
                        data-jadual="jadual-kompetensi"
                        data-fail="AHK5-6-7-13-status-kompetensi.xlsx"
                        data-tajuk="AHK 5, 6, 7 dan 13 · Status kompetensi"
                        data-tempoh="JKN Kedah · Bacaan terakhir Disember 2024">
                        <i class="mdi mdi-file-excel"></i> Eksport Excel
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="jadual-kompetensi">
                        <thead>
                            <tr>
                                <th>Borang</th>
                                <th>Perkara</th>
                                <th>Bacaan terakhir</th>
                                <th>Kitaran</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>AHK 5</td>
                                <td>Jantina, bangsa dan umur</td>
                                <td>Disember 2024</td>
                                <td>Jun dan Disember</td>
                                <td>Luput. Kitaran Jun 2025 dan Jun 2026 tiada.</td>
                            </tr>
                            <tr>
                                <td>AHK 6</td>
                                <td>Senarai sijil pengkhususan dan pos basik</td>
                                <td>Disember 2024</td>
                                <td>Jun dan Disember</td>
                                <td>Luput. Kitaran Jun 2025 dan Jun 2026 tiada.</td>
                            </tr>
                            <tr>
                                <td>AHK 7</td>
                                <td>Bilangan jururawat berpengkhususan</td>
                                <td>Disember 2024</td>
                                <td>Jun dan Disember</td>
                                <td>Luput. Kitaran Jun 2025 dan Jun 2026 tiada.</td>
                            </tr>
                            <tr>
                                <td>AHK 13</td>
                                <td>Ijazah, sarjana dan PhD</td>
                                <td>Disember 2024</td>
                                <td>Jun dan Disember</td>
                                <td>Luput. Kitaran Jun 2025 dan Jun 2026 tiada.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script src="{{ asset('js/xlsx.full.min.js') }}"></script>
    <script src="{{ asset('js/reten-eksport.js') }}"></script>
@endpush
