<?php

declare(strict_types=1);

return [

    'builder' => [

        'actions' => [

            'clone' => [
                'label' => 'Klon',
            ],

            'add' => [

                'label' => 'Tambah ke :label',

                'modal' => [

                    'heading' => 'Tambah ke :label',

                    'actions' => [

                        'add' => [
                            'label' => 'Tambah',
                        ],

                    ],

                ],

            ],

            'add_between' => [

                'label' => 'Masukkan',

                'modal' => [

                    'heading' => 'Add to :label',

                    'actions' => [

                        'add' => [
                            'label' => 'Tambah',
                        ],

                    ],

                ],

            ],

            'delete' => [
                'label' => 'Padam',
            ],

            'edit' => [

                'label' => 'Kemaskini',

                'modal' => [

                    'heading' => 'Kemaskini blok',

                    'actions' => [

                        'save' => [
                            'label' => 'Simpan Perubahan',
                        ],

                    ],

                ],

            ],

            'reorder' => [
                'label' => 'Pindah',
            ],

            'move_down' => [
                'label' => 'Pindah ke Bawah',
            ],

            'move_up' => [
                'label' => 'Pindah ke Atas',
            ],

            'collapse' => [
                'label' => 'Tutup',
            ],

            'expand' => [
                'label' => 'Buka',
            ],

            'collapse_all' => [
                'label' => 'Tutup Semua',
            ],

            'expand_all' => [
                'label' => 'Buka Semua',
            ],

        ],

    ],

    'checkbox_list' => [

        'actions' => [

            'deselect_all' => [
                'label' => 'Nyahpilih Semua',
            ],

            'select_all' => [
                'label' => 'Pilih Semua',
            ],

        ],

    ],

    'file_upload' => [

        'editor' => [

            'actions' => [

                'cancel' => [
                    'label' => 'Batal',
                ],

                'drag_crop' => [
                    'label' => 'Mod Seret "crop"',
                ],

                'drag_move' => [
                    'label' => 'Mod Seret "move"',
                ],

                'flip_horizontal' => [
                    'label' => 'Balikkan Imej Mendatar',
                ],

                'flip_vertical' => [
                    'label' => 'Balikkan Imej Menegak',
                ],

                'move_down' => [
                    'label' => 'Gerakkan Imej ke Bawah',
                ],

                'move_left' => [
                    'label' => 'Alihkan Imej ke Kiri',
                ],

                'move_right' => [
                    'label' => 'Alihkan Imej ke Kanan',
                ],

                'move_up' => [
                    'label' => 'Alihkan Imej ke Atas',
                ],

                'reset' => [
                    'label' => 'Tetapkan Semula',
                ],

                'rotate_left' => [
                    'label' => 'Putar Imej ke Kiri',
                ],

                'rotate_right' => [
                    'label' => 'Putar Imej ke Kanan',
                ],

                'set_aspect_ratio' => [
                    'label' => 'Tetapkan Nisbah Bidang kepada :ratio',
                ],

                'save' => [
                    'label' => 'Simpan',
                ],

                'zoom_100' => [
                    'label' => 'Zum Imej kepada 100%',
                ],

                'zoom_in' => [
                    'label' => 'Zum Masuk',
                ],

                'zoom_out' => [
                    'label' => 'Zum Keluar',
                ],

            ],

            'fields' => [

                'height' => [
                    'label' => 'Ketinggian',
                    'unit' => 'px',
                ],

                'rotation' => [
                    'label' => 'Putaran',
                    'unit' => 'deg',
                ],

                'width' => [
                    'label' => 'Lebar',
                    'unit' => 'px',
                ],

                'x_position' => [
                    'label' => 'X',
                    'unit' => 'px',
                ],

                'y_position' => [
                    'label' => 'Y',
                    'unit' => 'px',
                ],

            ],

            'aspect_ratios' => [

                'label' => 'Nisbah aspek',

                'no_fixed' => [
                    'label' => 'Bebas',
                ],

            ],

            'svg' => [

                'messages' => [
                    'confirmation' => 'Mengedit fail SVG tidak disyorkan kerana ia boleh mengakibatkan kehilangan kualiti semasa penskalaan.\n Adakah anda pasti mahu meneruskan?',
                    'disabled' => 'Mengedit fail SVG dilumpuhkan kerana ia boleh menyebabkan kehilangan kualiti apabila penskalaan.',
                ],

            ],

        ],

    ],

    'key_value' => [

        'actions' => [

            'add' => [
                'label' => 'Tambah Baris',
            ],

            'delete' => [
                'label' => 'Padam Baris',
            ],

            'reorder' => [
                'label' => 'Susun Baris',
            ],

        ],

        'fields' => [

            'key' => [
                'label' => 'Kunci',
            ],

            'value' => [
                'label' => 'Nilai',
            ],

        ],

    ],

    'markdown_editor' => [

        'tools' => [
            'attach_files' => 'Lampirkan fail',
            'blockquote' => 'Blok petikan',
            'bold' => 'Bold',
            'bullet_list' => 'Bullet list',
            'code_block' => 'Blok kod',
            'heading' => 'Tajuk',
            'italic' => 'Italic',
            'link' => 'Pautan',
            'ordered_list' => 'Senarai bernombor',
            'redo' => 'Buat semula',
            'strike' => 'Strikethrough',
            'table' => 'Jadual',
            'undo' => 'Buat asal',
        ],

    ],

    'modal_table_select' => [

        'actions' => [

            'select' => [

                'label' => 'Pilih',

                'actions' => [

                    'select' => [
                        'label' => 'Pilih',
                    ],

                ],

            ],

        ],

    ],

    'radio' => [

        'boolean' => [
            'true' => 'Ya',
            'false' => 'Tidak',
        ],

    ],

    'repeater' => [

        'actions' => [

            'add' => [
                'label' => 'Tambah ke :label',
            ],

            'add_between' => [
                'label' => 'Masukkan Antara',
            ],

            'delete' => [
                'label' => 'Padam',
            ],

            'clone' => [
                'label' => 'Klon',
            ],

            'reorder' => [
                'label' => 'Pindah',
            ],

            'move_down' => [
                'label' => 'Pindah ke Atas',
            ],

            'move_up' => [
                'label' => 'Pindah ke Bawah',
            ],

            'collapse' => [
                'label' => 'Tutup',
            ],

            'expand' => [
                'label' => 'Buka',
            ],

            'collapse_all' => [
                'label' => 'Tutup Semua',
            ],

            'expand_all' => [
                'label' => 'Buka Semua',
            ],

        ],

    ],

    'rich_editor' => [

        'actions' => [

            'attach_files' => [

                'label' => 'Lampirkan Fail',

                'modal' => [

                    'heading' => 'Lampirkan fail',

                    'form' => [

                        'file' => [

                            'label' => [
                                'new' => 'Fail baharu',
                                'existing' => 'Fail sedia ada',
                            ],

                        ],

                        'alt' => [

                            'label' => [
                                'new' => 'Alt text baharu',
                                'existing' => 'Tukar alt text',
                            ],

                        ],

                    ],

                ],

            ],

            'custom_block' => [

                'modal' => [

                    'actions' => [

                        'insert' => [
                            'label' => 'Masukkan',
                        ],

                        'save' => [
                            'label' => 'Simpan',
                        ],

                    ],

                ],

            ],

            'link' => [

                'label' => 'Kemaskini',

                'modal' => [

                    'heading' => 'Pautan',

                    'form' => [

                        'url' => [
                            'label' => 'URL',
                        ],

                        'should_open_in_new_tab' => [
                            'label' => 'Buka pautan dalam tab baharu',
                        ],

                    ],

                ],

            ],

        ],

        'no_merge_tag_search_results_message' => 'Tiada hasil carian yang sepadan dengan tag penggabungan anda.',

        'tools' => [
            'attach_files' => 'Lampirkan fail',
            'blockquote' => 'Blockquote',
            'bold' => 'Bold',
            'bullet_list' => 'Bullet list',
            'code_block' => 'Blok kod',
            'custom_blocks' => 'Blok tersuai',
            'h1' => 'Title',
            'h2' => 'Heading',
            'h3' => 'Subheading',
            'italic' => 'Italic',
            'link' => 'Pautan',
            'merge_tags' => 'Tag penggabungan',
            'ordered_list' => 'Senarai bernombor',
            'redo' => 'Buat semula',
            'strike' => 'Strikethrough',
            'subscript' => 'Subscript',
            'superscript' => 'Superscript',
            'underline' => 'Garis bawah',
            'undo' => 'Buat asal',
        ],

    ],

    'select' => [

        'actions' => [

            'create_option' => [
                'label' => 'Cipta',

                'modal' => [

                    'heading' => 'Cipta',

                    'actions' => [

                        'create' => [
                            'label' => 'Cipta',
                        ],

                        'create_another' => [
                            'label' => 'Cipta dan Cipta yang Lain',
                        ],

                    ],

                ],

            ],

            'edit_option' => [
                'label' => 'Kemaskini',

                'modal' => [

                    'heading' => 'Kemaskini',

                    'actions' => [

                        'save' => [
                            'label' => 'Simpan',
                        ],

                    ],

                ],

            ],

        ],

        'boolean' => [
            'true' => 'Ya',
            'false' => 'Tidak',
        ],

        'loading_message' => 'Memuatkan...',

        'max_items_message' => 'Hanya :count boleh dipilih.',

        'no_search_results_message' => 'Tiada pilihan yang sepadan dengan carian anda.',

        'placeholder' => 'Pilih satu pilihan',

        'searching_message' => 'Mencari...',

        'search_prompt' => 'Mula menaip untuk mencari...',

    ],

    'tags_input' => [
        'placeholder' => 'Tag baharu',
    ],

    'text_input' => [

        'actions' => [

            'hide_password' => [
                'label' => 'Sembunyikan Kata Laluan',
            ],

            'show_password' => [
                'label' => 'Tunjukkan Kata Laluan',
            ],

        ],

    ],

    'toggle_buttons' => [

        'boolean' => [
            'true' => 'Ya',
            'false' => 'Tidak',
        ],

    ],

];
