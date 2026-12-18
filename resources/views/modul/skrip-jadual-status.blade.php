<script src="{{ asset('js/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('js/dataTables.bootstrap4.min.js') }}"></script>
<script src="{{ asset('js/dataTables.buttons.min.js') }}"></script>
<script src="{{ asset('js/jszip.min.js') }}"></script>
<script src="{{ asset('js/pdfmake.min.js') }}"></script>
<script src="{{ asset('js/vfs_fonts.js') }}"></script>
<script src="{{ asset('js/buttons.html5.min.js') }}"></script>
<script src="{{ asset('js/buttons.print.min.js') }}"></script>
<style>
    .dt-toolbar-main {
        display: flex;
        align-items: center;
        flex-wrap: nowrap;
    }
    .dt-toolbar-main .dataTables_length,
    .dt-toolbar-main .dataTables_length label {
        display: inline-flex;
        align-items: center;
        flex-wrap: nowrap;
        white-space: nowrap;
        width: auto;
        float: none;
        margin: 0;
    }
    .dt-toolbar-main .dataTables_length select {
        width: auto;
        display: inline-block;
        margin: 0 .35rem;
    }
    .dt-export-buttons {
        display: inline-flex;
        align-items: center;
        flex-wrap: nowrap;
        width: auto;
        float: none;
        margin: 0 0 0 8px;
        gap: 6px;
    }
    .dt-export-buttons .btn {
        width: 32px;
        height: 32px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .dataTables_paginate {
        text-align: right;
    }
    .dataTables_paginate .pagination {
        justify-content: flex-end;
        margin-bottom: 0;
    }
    #jadual-status thead > tr > th:not(:last-child) { position: relative; padding-right: 2.2em; }
    #jadual-status thead > tr > th.sorting:before,
    #jadual-status thead > tr > th.sorting:after,
    #jadual-status thead > tr > th.sorting_asc:before,
    #jadual-status thead > tr > th.sorting_asc:after,
    #jadual-status thead > tr > th.sorting_desc:before,
    #jadual-status thead > tr > th.sorting_desc:after {
        position: absolute;
        display: block;
        bottom: 0;
        top: auto;
        line-height: 2.5;
        font-family: "Material Design Icons";
        font-size: .65rem;
        opacity: .3;
    }
    #jadual-status thead > tr > th.sorting:before,
    #jadual-status thead > tr > th.sorting_asc:before,
    #jadual-status thead > tr > th.sorting_desc:before { content: "\F05D"; right: 1.2em; }
    #jadual-status thead > tr > th.sorting:after,
    #jadual-status thead > tr > th.sorting_asc:after,
    #jadual-status thead > tr > th.sorting_desc:after { content: "\F045"; right: 0.2em; }
    #jadual-status thead > tr > th.sorting_asc:before,
    #jadual-status thead > tr > th.sorting_desc:after { opacity: 1; }
</style>
<script>
    jQuery(function ($) {
        var jadual = $('#jadual-status').DataTable({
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
            pageLength: 10,
            lengthMenu: [[5, 10, 15, -1], [5, 10, 15, 'Semua']],
            order: [[1, 'asc']],
            columnDefs: [{ targets: [0, -1], orderable: false, searchable: false }],
            buttons: {
                dom: {
                    container: { tag: 'div', className: 'dt-export-buttons' },
                    button: { tag: 'button', className: 'btn btn-sm' },
                    buttonLiner: { tag: 'span' }
                },
                buttons: [
                    { extend: 'copy', className: 'btn-secondary', text: '<i class="mdi mdi-content-copy"></i>', titleAttr: 'Salin', attr: { 'aria-label': 'Salin' } },
                    { extend: 'csv', className: 'btn-info', text: '<i class="mdi mdi-file-delimited"></i>', titleAttr: 'CSV', attr: { 'aria-label': 'CSV' } },
                    { extend: 'excel', className: 'btn-success', text: '<i class="mdi mdi-file-excel"></i>', titleAttr: 'Excel', attr: { 'aria-label': 'Excel' } },
                    { extend: 'pdf', className: 'btn-danger', text: '<i class="mdi mdi-file-pdf-box"></i>', titleAttr: 'PDF', attr: { 'aria-label': 'PDF' }, orientation: 'landscape', pageSize: 'A4' },
                    { extend: 'print', className: 'btn-primary', text: '<i class="mdi mdi-printer"></i>', titleAttr: 'Cetak', attr: { 'aria-label': 'Cetak' } }
                ]
            }
        });

        jadual.on('order.dt search.dt', function () {
            jadual.column(0, { search: 'applied', order: 'applied' }).nodes().each(function (sel, i) {
                sel.innerHTML = i + 1;
            });
        }).draw();

        $('#jadual-status tbody').on('click', 'tr.baris-rekod', function (acara) {
            if ($(acara.target).closest('.lajur-tindakan').length) {
                return;
            }
            window.location = $(this).data('href');
        });
        $('#jadual-status tbody').on('click', '.js-hapus', function () {
            if (!window.confirm('Hapus rekod ini daripada senarai?')) {
                return;
            }
            jadual.row($(this).closest('tr')).remove().draw();
        });
        $('#jadual-status tbody').on('click', '.js-kemaskini', function () {
            var rekod = $(this).data('rekod');
            $('#tajuk-modal-status').text('Kemas Kini');
            $('#nama-jururawat').val(rekod.nama || '');
            $('#no-kp').val(rekod.no_kp || '');
            $('#gred-jawatan').val(rekod.gred || '');
            $('#jenis-pendaftaran').val(rekod.jenis || '');
            window.isiKeterangan(rekod.keterangan || '');
            if ($('#tempoh').length) {
                $('#tempoh').val(rekod.tempoh || '');
                $('#tarikh-mula').val(rekod.mula || '');
                $('#tarikh-tamat').val(rekod.tamat || '');
            }
            if ($('#tarikh-meninggal').length) {
                $('#tarikh-meninggal').val(rekod.tarikh || '');
            }
        });

        $('#borang-status').on('submit', function (acara) {
            acara.preventDefault();
            $('#modal-status').modal('hide');
        });
        $('#set-semula').on('click', function () {
            document.getElementById('borang-status').reset();
            window.isiKeterangan(document.getElementById('keterangan').value);
        });
        $('#cari-no-kp').on('click', function () {
            var contoh = JSON.parse(document.getElementById('contoh-rekod').textContent || '[]');
            var nombor = $('#no-kp').val().trim();
            var padanan = contoh.find(function (rekod) { return rekod.no_kp === nombor; });
            if (!padanan) {
                return;
            }
            $('#nama-jururawat').val(padanan.nama);
            $('#gred-jawatan').val(padanan.gred);
            $('#jenis-pendaftaran').val(padanan.jenis);
        });
        $('#modal-status').on('show.bs.modal', function (acara) {
            if ($(acara.relatedTarget).data('mod') === 'tambah') {
                document.getElementById('borang-status').reset();
                window.isiKeterangan(document.getElementById('keterangan').value);
                $('#tajuk-modal-status').text('Tambah');
            }
        });
    });
</script>
