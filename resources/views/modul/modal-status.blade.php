@php
    $adalahCuti = $jenis === 'cuti';
    $praisi = $praisi ?? null;
@endphp

<style>
    #modal-status select.form-control {
        appearance: none;
        -webkit-appearance: none;
        background-image: linear-gradient(45deg, transparent 50%, #7987a1 50%), linear-gradient(135deg, #7987a1 50%, transparent 50%);
        background-position: calc(100% - 1.05rem) 50%, calc(100% - 0.7rem) 50%;
        background-size: 0.35rem 0.35rem, 0.35rem 0.35rem;
        background-repeat: no-repeat;
        padding-right: 2rem;
    }
    #modal-status .input-group {
        flex-wrap: nowrap;
        height: 2.375rem;
    }
    #modal-status .input-group > .form-control,
    #modal-status .input-group-append,
    #modal-status .input-group-append .btn {
        height: 2.375rem;
    }
    #modal-status .input-group-append .btn {
        display: inline-flex;
        align-items: center;
        padding-top: 0;
        padding-bottom: 0;
    }
    .tox-tinymce-aux,
    .tox-dialog-wrap {
        z-index: 1600 !important;
    }
</style>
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
                                <div class="input-group">
                                    <input type="text" id="no-kp" name="no_kp" class="form-control" value="{{ $praisi['no_kp'] ?? '' }}" autocomplete="off">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-primary" id="cari-no-kp"><i class="mdi mdi-magnify mr-1"></i>Cari</button>
                                    </div>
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
                    <button type="button" class="btn btn-secondary" id="set-semula">Set Semula</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script type="application/json" id="contoh-rekod">@json($rekod)</script>

@push('scripts')
    <script src="{{ asset('js/tinymce/tinymce.min.js') }}"></script>
    <script>
        (function () {
            window.isiKeterangan = function (teks) {
                var medan = document.getElementById('keterangan');
                var nilai = teks || '';
                if (medan) {
                    medan.value = nilai;
                }
                var editor = window.tinymce && window.tinymce.get('keterangan');
                if (editor) {
                    editor.setContent(nilai, { format: 'text' });
                }
            };

            document.addEventListener('focusin', function (acara) {
                if (acara.target.closest && acara.target.closest('.tox-tinymce-aux, .tox-dialog')) {
                    acara.stopPropagation();
                }
            }, true);

            var dipasang = false;
            window.jQuery('#modal-status').on('shown.bs.modal', function () {
                if (dipasang || !window.tinymce) {
                    return;
                }
                dipasang = true;
                window.tinymce.init({
                    selector: '#keterangan',
                    license_key: 'gpl',
                    language: 'ms',
                    language_url: @json(asset('js/tinymce/langs/ms.js')),
                    base_url: @json(asset('js/tinymce')),
                    suffix: '.min',
                    menubar: false,
                    branding: false,
                    promotion: false,
                    statusbar: false,
                    height: 220,
                    plugins: 'lists link',
                    toolbar: 'bold italic underline | bullist numlist | link | undo redo',
                    content_style: 'body { font-family: Roboto, sans-serif; font-size: 14px; }'
                });
            });
        })();
    </script>
@endpush
