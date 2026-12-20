<?php

declare(strict_types=1);

return [

    'column_manager' => [

        'heading' => 'Lajur',

        'position' => 'Kedudukan :position daripada :count.',

        'position_in_group' => 'Kedudukan :position daripada :count dalam :group.',

        'reordered' => ':column dipindahkan ke kedudukan :position daripada :count.',

        'reordered_deferred' => ':column dipindahkan ke kedudukan :position daripada :count. Gunakan lajur untuk menyimpan perubahan anda.',

        'reordered_in_group' => ':column dipindahkan ke kedudukan :position daripada :count dalam :group.',

        'reordered_in_group_deferred' => ':column dipindahkan ke kedudukan :position daripada :count dalam :group. Gunakan lajur untuk menyimpan perubahan anda.',

        'actions' => [

            'apply' => [
                'label' => 'Gunakan Lajur',
            ],

            'move_up' => [
                'label' => 'Naikkan :column',
            ],

            'move_down' => [
                'label' => 'Turunkan :column',
            ],

            'reorder' => [
                'label' => 'Susun Semula Lajur',
            ],

            'reset' => [
                'label' => 'Tetapkan Semula',
            ],

        ],

    ],

    'columns' => [

        'actions' => [
            'label' => 'Tindakan|Tindakan',
        ],

        'icon' => [

            'boolean' => [
                'true' => 'Ya',
                'false' => 'Tidak',
            ],

        ],

        'text' => [

            'actions' => [
                'collapse_list' => 'Tunjukkan kurang :count',
                'expand_list' => 'Tunjukkan :count lagi',
            ],

            'more_list_items' => 'dan :count lagi',
        ],

    ],

    'fields' => [

        'bulk_select_page' => [
            'label' => 'Pilih/nyahpilih semua item untuk tindakan pukal.',
        ],

        'bulk_select_record' => [
            'label' => 'Pilih/nyahpilih item :key untuk tindakan pukal.',
        ],

        'bulk_select_group' => [
            'label' => 'Pilih/nyahpilih kumpulan :title untuk tindakan pukal.',
        ],

        'search' => [
            'label' => 'Cari',
            'placeholder' => 'Carian',
            'indicator' => 'Carian',
        ],

    ],

    'summary' => [

        'heading' => 'Ringkasan',

        'subheadings' => [
            'all' => 'Semua :label',
            'group' => ':group ringkasan',
            'page' => 'Muka surat ini',
        ],

        'summarizers' => [

            'average' => [
                'label' => 'Purata',
            ],

            'count' => [
                'label' => 'Bilangan',
            ],

            'sum' => [
                'label' => 'Jumlah',
            ],

        ],

    ],

    'actions' => [

        'disable_reordering' => [
            'label' => 'Selesai menyusun semula rekod',
        ],

        'enable_reordering' => [
            'label' => 'Menyusun semula rekod',
        ],

        'filter' => [
            'label' => 'Tapisan',
        ],

        'group' => [
            'label' => 'Kumpulan',
        ],

        'open_bulk_actions' => [
            'label' => 'Tindakan Terbuka',
        ],

        'column_manager' => [
            'label' => 'Togol Lajur',
        ],

    ],

    'empty' => [

        'heading' => 'Tiada rekod dijumpai',

        'description' => 'Cipta :model untuk bermula.',

    ],

    'filters' => [

        'actions' => [

            'apply' => [
                'label' => 'Gunakan Tapisan',
            ],

            'remove' => [
                'label' => 'Buang Tapisan',
            ],

            'remove_all' => [
                'label' => 'Buang Semua Tapisan',
                'tooltip' => 'Buang Semua Tapisan',
            ],

            'reset' => [
                'label' => 'Tetapkan Semula Tapisan',
            ],

        ],

        'heading' => 'Tapisan',

        'indicator' => 'Tapisan aktif',

        'multi_select' => [
            'placeholder' => 'Semua',
        ],

        'select' => [
            'placeholder' => 'Semua',

            'relationship' => [
                'empty_option_label' => 'Tiada',
            ],
        ],

        'trashed' => [

            'label' => 'Rekod telah dipadamkan',

            'only_trashed' => 'Hanya rekod yang dipadamkan',

            'with_trashed' => 'Dengan rekod yang dipadam',

            'without_trashed' => 'Tanpa rekod yang dipadam',

        ],

    ],

    'grouping' => [

        'fields' => [

            'group' => [
                'label' => 'Kumpulan mengikut',
                'placeholder' => 'Kumpulan mengikut',
            ],

            'direction' => [

                'label' => 'Arah kumpulan',

                'options' => [
                    'asc' => 'Menaik',
                    'desc' => 'Menurun',
                ],

            ],

        ],

    ],

    'loading' => 'Memuatkan...',

    'reorder_indicator' => 'Seret dan lepaskan rekod mengikut susunan.',

    'result_count' => '{0} Tiada hasil|{1} :count hasil|[2,*] :count hasil',

    'selection_indicator' => [

        'selected_count' => '{1} 1 rekod dipilih|[2,*] :count rekod yang dipilih',

        'actions' => [

            'select_all' => [
                'label' => 'Pilih Semua :count',
            ],

            'deselect_all' => [
                'label' => 'Nyahpilih Semua',
            ],

        ],

    ],

    'sorting' => [

        'fields' => [

            'column' => [
                'label' => 'Disusun mengikut',
            ],

            'direction' => [

                'label' => 'Arah susunan',

                'options' => [
                    'asc' => 'Menaik',
                    'desc' => 'Menurun',
                ],

            ],

        ],

    ],

    'default_model_label' => 'rekod',

];
