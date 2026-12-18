@php
    $adalahCuti = $jenis === 'cuti';
    $praisi = $praisi ?? null;
@endphp

<div class="modal fade" id="modal-status" tabindex="-1" role="dialog" aria-labelledby="tajuk-modal-status" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form id="borang-status" class="forms-sample" action="#" method="get">
                <div class="modal-header">
                    <h5 class="modal-title" id="tajuk-modal-status">{{ $praisi ? 'Kemas Kini' : 'Tambah' }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="jenis-pendaftaran">Jenis Pendaftaran</label>
                                <select id="jenis-pendaftaran" name="jenis" class="form-control">
                                    <option value="">Pilih</option>
                                    @foreach (\App\Support\RekodStatusKesihatan::jenisPendaftaran() as $pilihan)
                                        <option value="{{ $pilihan }}" @selected($praisi && $praisi['jenis'] === $pilihan)>{{ $pilihan }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="no-kp">No. KP</label>
                                <div class="d-flex">
                                    <input type="text" id="no-kp" name="no_kp" class="form-control" value="{{ $praisi['no_kp'] ?? '' }}" autocomplete="off">
                                    <button type="button" class="btn btn-light ml-2" id="cari-no-kp">Cari</button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="nama-jururawat">Nama</label>
                                <input type="text" id="nama-jururawat" name="nama" class="form-control" value="{{ $praisi['nama'] ?? '' }}">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="gred-jawatan">Gred Jawatan</label>
                                <select id="gred-jawatan" name="gred" class="form-control">
                                    <option value="">Pilih</option>
                                    @foreach (\App\Support\RekodStatusKesihatan::gred() as $pilihan)
                                        <option value="{{ $pilihan }}" @selected($praisi && $praisi['gred'] === $pilihan)>{{ $pilihan }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-group">
                                <label for="keterangan">{{ $adalahCuti ? 'Keterangan Sakit' : 'Keterangan' }}</label>
                                <textarea id="keterangan" name="keterangan" class="form-control" rows="3">{{ $praisi['keterangan'] ?? '' }}</textarea>
                            </div>
                        </div>
                        @if ($adalahCuti)
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="tempoh">Tempoh Cuti Sakit (Hari)</label>
                                    <input type="text" id="tempoh" name="tempoh" class="form-control" value="{{ $praisi['tempoh'] ?? '' }}">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="tarikh-mula">Tarikh Mula Cuti Sakit</label>
                                    <input type="text" id="tarikh-mula" name="mula" class="form-control" placeholder="dd/MM/yyyy" value="{{ $praisi['mula'] ?? '' }}">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="tarikh-tamat">Tarikh Tamat Cuti Sakit</label>
                                    <input type="text" id="tarikh-tamat" name="tamat" class="form-control" placeholder="dd/MM/yyyy" value="{{ $praisi['tamat'] ?? '' }}">
                                </div>
                            </div>
                        @else
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="tarikh-meninggal">Tarikh Meninggal</label>
                                    <input type="text" id="tarikh-meninggal" name="tarikh" class="form-control" placeholder="dd/MM/yyyy" value="{{ $praisi['tarikh'] ?? '' }}">
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" id="set-semula">Set Semula</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script type="application/json" id="contoh-rekod">@json($rekod)</script>
