<script src="{{ asset('js/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('js/dataTables.bootstrap4.min.js') }}"></script>
<script src="{{ asset('js/dataTables.buttons.min.js') }}"></script>
<script src="{{ asset('js/jszip.min.js') }}"></script>
<script src="{{ asset('js/pdfmake.min.js') }}"></script>
<script src="{{ asset('js/vfs_fonts.js') }}"></script>
<script src="{{ asset('js/buttons.html5.min.js') }}"></script>
<script src="{{ asset('js/buttons.print.min.js') }}"></script>
<style>
    .dt-toolbar-main { display: flex; align-items: center; flex-wrap: nowrap; }
    .dt-toolbar-main .dataTables_length,
    .dt-toolbar-main .dataTables_length label {
        display: inline-flex; align-items: center; flex-wrap: nowrap; white-space: nowrap;
        width: auto; float: none; margin: 0;
    }
    .dt-toolbar-main .dataTables_length select { width: auto; display: inline-block; margin: 0 .35rem; }
    .dt-export-buttons { display: inline-flex; align-items: center; flex-wrap: nowrap; margin: 0 0 0 8px; gap: 6px; }
    .dt-export-buttons .btn { width: 32px; height: 32px; padding: 0; display: inline-flex; align-items: center; justify-content: center; }
    .dataTables_paginate { text-align: right; }
    .dataTables_paginate .pagination { justify-content: flex-end; margin-bottom: 0; }
    .halaman-jururawat table.jadual-borang thead > tr > th:not(:last-child) { position: relative; padding-right: 2.2em; }
    .halaman-jururawat table.jadual-borang thead > tr > th.sorting:before,
    .halaman-jururawat table.jadual-borang thead > tr > th.sorting:after,
    .halaman-jururawat table.jadual-borang thead > tr > th.sorting_asc:before,
    .halaman-jururawat table.jadual-borang thead > tr > th.sorting_asc:after,
    .halaman-jururawat table.jadual-borang thead > tr > th.sorting_desc:before,
    .halaman-jururawat table.jadual-borang thead > tr > th.sorting_desc:after {
        position: absolute; display: block; bottom: 0; top: auto; line-height: 2.5;
        font-family: "Material Design Icons"; font-size: .65rem; opacity: .3;
    }
    .halaman-jururawat table.jadual-borang thead > tr > th.sorting:before,
    .halaman-jururawat table.jadual-borang thead > tr > th.sorting_asc:before,
    .halaman-jururawat table.jadual-borang thead > tr > th.sorting_desc:before { content: "\F05D"; right: 1.2em; }
    .halaman-jururawat table.jadual-borang thead > tr > th.sorting:after,
    .halaman-jururawat table.jadual-borang thead > tr > th.sorting_asc:after,
    .halaman-jururawat table.jadual-borang thead > tr > th.sorting_desc:after { content: "\F045"; right: 0.2em; }
    .halaman-jururawat table.jadual-borang thead > tr > th.sorting_asc:before,
    .halaman-jururawat table.jadual-borang thead > tr > th.sorting_desc:after { opacity: 1; }
</style>
<script>
    jQuery(function ($) {
        var htmlTindakan = '<button type="button" class="btn btn-sm btn-warning mr-1 js-kemaskini-baris"><i class="mdi mdi-pencil mr-1"></i>Kemas Kini</button> ' +
            '<button type="button" class="btn btn-sm btn-danger js-hapus-baris"><i class="mdi mdi-delete mr-1"></i>Hapus</button>';
        var htmlKemasKini = '<button type="button" class="btn btn-sm btn-warning js-kemaskini-baris"><i class="mdi mdi-pencil mr-1"></i>Kemas Kini</button>';

        function teks(nilai) {
            return $('<div>').html(nilai == null ? '' : nilai).text();
        }
        var barisAktif = null;

        function nombor(jadual) {
            jadual.column(0, { search: 'applied', order: 'applied' }).nodes().each(function (sel, i) {
                sel.innerHTML = i + 1;
            });
        }

        function pasang(id) {
            var jadual = $('#' + id).DataTable({
                dom: "<'row align-items-center mb-2'<'col d-flex align-items-center flex-nowrap dt-toolbar-main'lB><'col-auto'f>>" +
                    "<'row'<'col-sm-12'tr>>" +
                    "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
                language: {
                    lengthMenu: 'Tunjuk _MENU_ rekod',
                    search: '',
                    searchPlaceholder: 'Cari',
                    info: 'Paparan _START_ hingga _END_ daripada _TOTAL_ rekod',
                    infoEmpty: 'Paparan 0 hingga 0 daripada 0 rekod',
                    infoFiltered: '',
                    zeroRecords: 'Tiada Rekod Bagi Carian Ini.',
                    paginate: { previous: 'Sebelum', next: 'Seterusnya' }
                },
                pageLength: id === 'jadual-transkrip' ? 10 : 5,
                lengthMenu: [[5, 10, 15, -1], [5, 10, 15, 'Semua']],
                order: [],
                columnDefs: [{ targets: [0, -1], orderable: false, searchable: false }],
                buttons: {
                    dom: {
                        container: { tag: 'div', className: 'dt-export-buttons' },
                        button: { tag: 'button', className: 'btn btn-sm' },
                        buttonLiner: { tag: 'span' }
                    },
                    buttons: [
                        { extend: 'copy', className: 'btn-secondary', text: '<i class="mdi mdi-content-copy"></i>', titleAttr: 'Salin' },
                        { extend: 'csv', className: 'btn-info', text: '<i class="mdi mdi-file-delimited"></i>', titleAttr: 'CSV' },
                        { extend: 'excel', className: 'btn-success', text: '<i class="mdi mdi-file-excel"></i>', titleAttr: 'Excel' },
                        { extend: 'pdf', className: 'btn-danger', text: '<i class="mdi mdi-file-pdf-box"></i>', titleAttr: 'PDF', orientation: 'landscape', pageSize: 'A4' },
                        { extend: 'print', className: 'btn-primary', text: '<i class="mdi mdi-printer"></i>', titleAttr: 'Cetak' }
                    ]
                }
            });
            jadual.on('order.dt search.dt', function () {
                nombor(jadual);
            });
            nombor(jadual);
            return jadual;
        }

        var ikhtisas = pasang('jadual-ikhtisas');
        var akademik = pasang('jadual-akademik');
        var pengalaman = pasang('jadual-pengalaman');
        var majikan = pasang('jadual-majikan');
        var transkrip = pasang('jadual-transkrip');

        function tutup(modal) {
            var pemalam = modal.data('bs.modal');
            if (pemalam && pemalam._isTransitioning) {
                modal.one('shown.bs.modal', function () {
                    modal.modal('hide');
                });
                return;
            }
            modal.modal('hide');
        }

        function simpanBaris(jadual, nilai, tindakan) {
            var data = [''].concat(nilai, [tindakan]);
            if (barisAktif) {
                barisAktif.data(data);
            } else {
                jadual.row.add(data);
            }
            jadual.draw();
            nombor(jadual);
            barisAktif = null;
        }

        $('.modal').on('show.bs.modal', function (acara) {
            if ($(acara.relatedTarget).data('mod') !== 'tambah') {
                return;
            }
            barisAktif = null;
            this.querySelector('form').reset();
            $(this).find('.modal-title').text('Tambah');
        });

        $('.jadual-borang').on('click', '.js-kemaskini-baris', function () {
            var jadual = $(this).closest('table').DataTable();
            var baris = jadual.row($(this).closest('tr'));
            var data = baris.data();
            barisAktif = baris;
            var id = $(this).closest('table').attr('id');
            if (id === 'jadual-ikhtisas') {
                $('#ikhtisas-kelayakan').val(teks(data[1]));
                $('#ikhtisas-bidang').val(teks(data[2]));
                $('#ikhtisas-tarikh').val(teks(data[3]));
                $('#tajuk-modal-ikhtisas').text('Kemas Kini');
                $('#modal-ikhtisas').modal('show');
            } else if (id === 'jadual-akademik') {
                $('#akademik-kelayakan').val(teks(data[1]));
                $('#akademik-tarikh').val(teks(data[2]));
                $('#tajuk-modal-akademik').text('Kemas Kini');
                $('#modal-akademik').modal('show');
            } else if (id === 'jadual-pengalaman') {
                $('#pengalaman-dari').val(teks(data[1]));
                $('#pengalaman-hingga').val(teks(data[2]));
                $('#pengalaman-bidang').val(teks(data[3]));
                $('#pengalaman-sebagai').val(teks(data[4]));
                $('#tajuk-modal-pengalaman').text('Kemas Kini');
                $('#modal-pengalaman').modal('show');
            } else if (id === 'jadual-majikan') {
                $('#majikan-nama').val(teks(data[1]));
                $('#majikan-mula').val(teks(data[2]));
                $('#majikan-tamat').val(teks(data[3]));
                $('#tajuk-modal-majikan').text('Kemas Kini');
                $('#modal-majikan').modal('show');
            } else if (id === 'jadual-transkrip') {
                $('#transkrip-subjek').text(teks(data[1]));
                $('#transkrip-ljm').val(teks(data[2]));
                $('#transkrip-catit').val(teks(data[3]));
                $('#modal-transkrip').modal('show');
            }
        });

        $('.jadual-borang').on('click', '.js-hapus-baris', function () {
            if (!window.confirm('Hapus rekod ini daripada senarai?')) {
                return;
            }
            var jadual = $(this).closest('table').DataTable();
            jadual.row($(this).closest('tr')).remove().draw();
            nombor(jadual);
        });

        $('#borang-ikhtisas').on('submit', function (acara) {
            acara.preventDefault();
            simpanBaris(ikhtisas, [$('#ikhtisas-kelayakan').val(), $('#ikhtisas-bidang').val(), $('#ikhtisas-tarikh').val()], htmlTindakan);
            tutup($('#modal-ikhtisas'));
        });
        $('#borang-akademik').on('submit', function (acara) {
            acara.preventDefault();
            simpanBaris(akademik, [$('#akademik-kelayakan').val(), $('#akademik-tarikh').val()], htmlTindakan);
            tutup($('#modal-akademik'));
        });
        $('#borang-pengalaman').on('submit', function (acara) {
            acara.preventDefault();
            simpanBaris(pengalaman, [$('#pengalaman-dari').val(), $('#pengalaman-hingga').val(), $('#pengalaman-bidang').val(), $('#pengalaman-sebagai').val()], htmlTindakan);
            tutup($('#modal-pengalaman'));
        });
        $('#borang-majikan').on('submit', function (acara) {
            acara.preventDefault();
            simpanBaris(majikan, [$('#majikan-nama').val(), $('#majikan-mula').val(), $('#majikan-tamat').val()], htmlTindakan);
            tutup($('#modal-majikan'));
        });
        $('#borang-transkrip').on('submit', function (acara) {
            acara.preventDefault();
            if (!barisAktif) {
                return;
            }
            var data = barisAktif.data();
            barisAktif.data(['', teks(data[1]), $('#transkrip-ljm').val(), $('#transkrip-catit').val(), htmlKemasKini]).draw();
            nombor(transkrip);
            barisAktif = null;
            tutup($('#modal-transkrip'));
        });

        document.getElementById('borang-jururawat').addEventListener('submit', function (acara) {
            acara.preventDefault();
            window.location = @json($kembali);
        });
        document.getElementById('semak-no-kp').addEventListener('click', function () {
            var contoh = JSON.parse(document.getElementById('contoh-jururawat').textContent || '[]');
            var nombor = document.getElementById('no_kp').value.trim();
            var padanan = contoh.find(function (rekod) { return rekod.no_kp === nombor; });
            if (!padanan) {
                return;
            }
            document.getElementById('nama').value = padanan.nama;
        });
    });
</script>
