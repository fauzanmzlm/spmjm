<?php

return [
    [
        'label' => 'Penyelenggaraan',
        'ikon' => 'mdi-settings',
        'anak' => [
            ['slug' => 'pendaftaran-pengguna', 'label' => 'Pendaftaran Pengguna Dalaman'],
            ['slug' => 'pendaftaran-majikan', 'label' => 'Pendaftaran Majikan/Fasiliti'],
            ['slug' => 'notifikasi', 'label' => 'Notifikasi/Mesej'],
        ],
    ],
    [
        'label' => 'TPC',
        'ikon' => 'mdi-account-card-details',
        'anak' => [
            ['slug' => 'kuota-baharu-jtwa', 'label' => 'Kuota Baharu JTWA'],
            ['slug' => 'pembaharuan-kuota-jtwa', 'label' => 'Pembaharuan Kuota JTWA'],
            ['slug' => 'penambahan-kuota-jtwa', 'label' => 'Penambahan Kuota JTWA'],
            ['slug' => 'pendaftaran-baharu-tpc', 'label' => 'Pendaftaran Baharu TPC'],
            ['slug' => 'pembaharuan-tpc', 'label' => 'Pembaharuan TPC'],
            ['slug' => 'pendaftaran-elektif', 'label' => 'Pendaftaran Elektif'],
            ['slug' => 'pendaftaran-ljm', 'label' => 'Pendaftaran LJM (NTO)'],
            ['slug' => 'permohonan-logs-tpc', 'label' => 'Permohonan LOGS'],
        ],
    ],
    [
        'label' => 'Pendaftaran dan APC',
        'ikon' => 'mdi-certificate',
        'anak' => [
            ['slug' => 'bahagian-am-daftar', 'label' => 'Bahagian Am Daftar'],
            ['slug' => 'permohonan-apc', 'label' => 'APC'],
            ['slug' => 'permohonan-ron', 'label' => 'RON'],
            ['slug' => 'permohonan-vor', 'label' => 'VOR'],
            ['slug' => 'permohonan-vot', 'label' => 'VOT'],
            ['slug' => 'logs-cogs', 'label' => 'LOGS/COGS'],
            ['slug' => 'notis-niat', 'label' => 'Notis Niat'],
            ['slug' => 'penggantian', 'label' => 'Penggantian'],
            ['slug' => 'bahagian-tambahan', 'label' => 'Bahagian Tambahan Daftar'],
            ['slug' => 'naik-taraf-jm-jb', 'label' => 'Naik Taraf JM ke JB'],
        ],
    ],
    [
        'label' => 'Kurikulum',
        'ikon' => 'mdi-school',
        'anak' => [
            ['slug' => 'pendaftaran-pelatih', 'label' => 'Pendaftaran Pelatih'],
            ['slug' => 'statistik-kurikulum', 'label' => 'Statistik'],
            ['slug' => 'permit-mengajar', 'label' => 'Permit Mengajar'],
            ['slug' => 'tambahan-kuota-kurikulum', 'label' => 'Tambahan Kuota'],
            ['slug' => 'pindaan-kredit', 'label' => 'Pindaan Kredit'],
            ['slug' => 'pindaan-nama-program', 'label' => 'Pindaan Nama Program'],
            ['slug' => 'fasiliti-klinikal', 'label' => 'Fasiliti Klinikal'],
            ['slug' => 'pertukaran-nama-institusi', 'label' => 'Pertukaran Nama Institusi'],
            ['slug' => 'pegawai-penyelaras', 'label' => 'Pegawai Penyelaras'],
            ['slug' => 'ahli-panel-penilai', 'label' => 'Ahli Panel Penilai'],
            ['slug' => 'laporan-panel', 'label' => 'Laporan Panel'],
            ['slug' => 'dokumen-mqa', 'label' => 'Dokumen MQA'],
            ['slug' => 'program-baharu', 'label' => 'Program Baharu'],
            ['slug' => 'pemindahan-pelajar', 'label' => 'Pemindahan Pelajar'],
        ],
    ],
    [
        'label' => 'Fasiliti',
        'ikon' => 'mdi-hospital-building',
        'anak' => [
            ['slug' => 'permohonan-fasiliti', 'label' => 'Permohonan Fasiliti/Program'],
            ['slug' => 'perjanjian-baharu', 'label' => 'Perjanjian Baharu'],
            ['slug' => 'bayaran-penempatan', 'label' => 'Bayaran Penempatan Pelajar'],
        ],
    ],
    [
        'label' => 'Bayaran',
        'ikon' => 'mdi-cash-multiple',
        'slug' => 'bayaran',
    ],
    [
        'label' => 'Peperiksaan',
        'ikon' => 'mdi-file-document-edit-outline',
        'anak' => [
            ['slug' => 'bank-soalan', 'label' => 'Bank Soalan'],
            ['slug' => 'set-soalan', 'label' => 'Set Soalan'],
            ['slug' => 'pengurusan-peperiksaan', 'label' => 'Pengurusan Peperiksaan'],
            ['slug' => 'pendaftaran-peperiksaan', 'label' => 'Pendaftaran Peperiksaan'],
            ['slug' => 'rayuan-semak-semula', 'label' => 'Rayuan Semak Semula'],
        ],
    ],
    [
        'label' => 'Credentialing dan Privileging',
        'ikon' => 'mdi-account-badge',
        'slug' => 'credentialing',
    ],
    [
        'label' => 'Profiling',
        'ikon' => 'mdi-account-group',
        'anak' => [
            ['slug' => 'profiling-dashboard', 'label' => 'Dashboard'],
            ['slug' => 'maklumat-jururawat', 'label' => 'Maklumat Jururawat'],
            ['slug' => 'senarai-cuti-sakit', 'label' => 'Senarai Jururawat Cuti Sakit'],
            ['slug' => 'senarai-meninggal-dunia', 'label' => 'Senarai Jururawat Meninggal Dunia'],
            ['slug' => 'statistik', 'label' => 'Statistik'],
        ],
    ],
    [
        'label' => 'Akta',
        'ikon' => 'mdi-gavel',
        'anak' => [
            ['slug' => 'aduan-tatatertib', 'label' => 'Aduan Tatatertib'],
            ['slug' => 'aduan-penguatkuasaan', 'label' => 'Aduan Penguatkuasaan'],
        ],
    ],
    [
        'label' => 'Laporan',
        'ikon' => 'mdi-chart-bar',
        'slug' => 'laporan',
    ],
];
