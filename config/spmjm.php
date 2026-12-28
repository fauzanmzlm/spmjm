<?php

return [
    'groups' => [
        [
            'label' => 'Penyelenggaraan',
            'icon' => 'cog-6-tooth',
            'items' => [
                ['slug' => 'pendaftaran-pengguna', 'label' => 'Pengguna & Peranan', 'screen' => 'users'],
                ['slug' => 'pendaftaran-majikan', 'label' => 'Fasiliti', 'screen' => 'facilities'],
                ['slug' => 'notifikasi', 'label' => 'Notifikasi/Mesej'],
                ['slug' => 'skim-perkhidmatan', 'label' => 'Skim Perkhidmatan', 'screen' => 'service-schemes'],
                ['slug' => 'gred', 'label' => 'Gred', 'screen' => 'grades'],
                ['slug' => 'wad', 'label' => 'Wad / Unit', 'screen' => 'wards'],
                ['slug' => 'jenis-lesen', 'label' => 'Jenis Lesen', 'screen' => 'license-types'],
                ['slug' => 'jenis-apc', 'label' => 'Jenis APC', 'screen' => 'apc-types'],
                ['slug' => 'pengkhususan', 'label' => 'Pos Basik', 'screen' => 'specializations'],
                ['slug' => 'jenis-latihan', 'label' => 'Jenis Latihan', 'screen' => 'training-types'],
                ['slug' => 'latihan-transkrip', 'label' => 'Latihan Transkrip', 'screen' => 'training-transcript-items'],
                ['slug' => 'jenis-dokumen', 'label' => 'Jenis Dokumen', 'screen' => 'document-types'],
                ['slug' => 'senarai-semak-dokumen', 'label' => 'Senarai Semak Dokumen', 'screen' => 'document-checklists'],
                ['slug' => 'tahap-kelayakan', 'label' => 'Tahap Kelayakan', 'screen' => 'qualification-levels'],
                ['slug' => 'kelayakan-akademik', 'label' => 'Kelayakan Akademik', 'screen' => 'academic-qualifications'],
                ['slug' => 'bidang-kerja', 'label' => 'Bidang Kerja', 'screen' => 'work-fields'],
                ['slug' => 'jawatan', 'label' => 'Jawatan', 'screen' => 'job-titles'],
                ['slug' => 'negara', 'label' => 'Negara', 'screen' => 'countries'],
                ['slug' => 'negeri', 'label' => 'Negeri', 'screen' => 'states'],
                ['slug' => 'taraf-perkahwinan', 'label' => 'Taraf Perkahwinan', 'screen' => 'marital-statuses'],
                ['slug' => 'status-jururawat', 'label' => 'Status Jururawat', 'screen' => 'nurse-statuses'],
                ['slug' => 'bangsa', 'label' => 'Bangsa', 'screen' => 'races'],
                ['slug' => 'agama', 'label' => 'Agama', 'screen' => 'religions'],
                ['slug' => 'kolej-institusi', 'label' => 'Kolej/Institusi', 'screen' => 'training-institutions'],
                ['slug' => 'jenis-ipt', 'label' => 'Jenis IPT', 'screen' => 'ipt-types'],
                ['slug' => 'mode-pengajian', 'label' => 'Mode Pengajian', 'screen' => 'study-modes'],
                ['slug' => 'tajaan', 'label' => 'Tajaan', 'screen' => 'sponsorships'],
                ['slug' => 'jejak-audit', 'label' => 'Jejak Audit', 'screen' => 'audit-logs'],
            ],
        ],
        [
            'label' => 'TPC',
            'icon' => 'identification',
            'items' => [
                ['slug' => 'kuota-baharu-jtwa', 'label' => 'Kuota Baharu JTWA', 'screen' => 'kuota-nk'],
                ['slug' => 'pembaharuan-kuota-jtwa', 'label' => 'Pembaharuan Kuota JTWA', 'screen' => 'kuota-rk'],
                ['slug' => 'penambahan-kuota-jtwa', 'label' => 'Penambahan Kuota JTWA', 'screen' => 'kuota-ak'],
                ['slug' => 'pendaftaran-baharu-tpc', 'label' => 'Pendaftaran Baharu TPC', 'screen' => 'sijil-nt'],
                ['slug' => 'pembaharuan-tpc', 'label' => 'Pembaharuan TPC', 'screen' => 'sijil-rt'],
                ['slug' => 'pendaftaran-elektif', 'label' => 'Pendaftaran Elektif TPC', 'screen' => 'sijil-et'],
                ['slug' => 'sijil-tpc', 'label' => 'Sijil TPC', 'screen' => 'sijil-tpc'],
                ['slug' => 'pendaftaran-ljm', 'label' => 'Pendaftaran LJM (MTO)'],
                ['slug' => 'permohonan-logs-tpc', 'label' => 'Permohonan LOGS'],
            ],
        ],
        [
            'label' => 'Pendaftaran dan APC',
            'icon' => 'clipboard-document-check',
            'items' => [
                ['slug' => 'bahagian-am-daftar', 'label' => 'Bahagian Am Daftar'],
                ['slug' => 'permohonan-apc', 'label' => 'Permohonan APC', 'screen' => 'daftar-na'],
                ['slug' => 'permohonan-ron', 'label' => 'Permohonan RON', 'screen' => 'daftar-nr'],
                ['slug' => 'rekod-lesen', 'label' => 'Rekod APC, RON & TPC', 'screen' => 'nurse-licenses'],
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
            'icon' => 'academic-cap',
            'items' => [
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
            'icon' => 'building-office-2',
            'items' => [
                ['slug' => 'permohonan-fasiliti', 'label' => 'Permohonan Fasiliti/Program'],
                ['slug' => 'perjanjian-baharu', 'label' => 'Perjanjian Baharu'],
                ['slug' => 'bayaran-penempatan', 'label' => 'Bayaran Penempatan Pelajar'],
            ],
        ],
        [
            'label' => 'Bayaran',
            'icon' => 'banknotes',
            'items' => [
                ['slug' => 'bayaran', 'label' => 'Bayaran'],
            ],
        ],
        [
            'label' => 'Peperiksaan',
            'icon' => 'document-text',
            'items' => [
                ['slug' => 'bank-soalan', 'label' => 'Bank Soalan'],
                ['slug' => 'set-soalan', 'label' => 'Set Soalan'],
                ['slug' => 'pengurusan-peperiksaan', 'label' => 'Pengurusan Peperiksaan'],
                ['slug' => 'pendaftaran-peperiksaan', 'label' => 'Pendaftaran Peperiksaan'],
                ['slug' => 'rayuan-semak-semula', 'label' => 'Rayuan Semak Semula'],
            ],
        ],
        [
            'label' => 'Credentialing dan Privileging',
            'icon' => 'academic-cap',
            'items' => [
                ['slug' => 'credentialing', 'label' => 'Credentialing', 'screen' => 'nurse-credentials'],
            ],
        ],
        [
            'label' => 'Profiling',
            'icon' => 'user-group',
            'items' => [
                ['slug' => 'profiling-dashboard', 'label' => 'Dashboard', 'screen' => 'profiling-dashboard'],
                ['slug' => 'maklumat-jururawat', 'label' => 'Jururawat', 'screen' => 'nurses'],
                ['slug' => 'kelengkapan', 'label' => 'Dokumen & Pematuhan', 'screen' => 'kelengkapan'],
                ['slug' => 'penempatan', 'label' => 'Penempatan & Pergerakan', 'screen' => 'nurse-placements'],
                ['slug' => 'meninggal-dunia', 'label' => 'Meninggal Dunia', 'screen' => 'meninggal-dunia'],
                ['slug' => 'cuti-sakit', 'label' => 'Cuti Sakit', 'screen' => 'cuti-sakit'],
                ['slug' => 'pemisahan-perkhidmatan', 'label' => 'Pemisahan Perkhidmatan', 'screen' => 'pemisahan-perkhidmatan'],
                ['slug' => 'statistik', 'label' => 'Statistik', 'screen' => 'statistik'],
                ['slug' => 'reten-bulanan', 'label' => 'Reten Bulanan', 'screen' => 'reten-bulanan'],
                ['slug' => 'perjawatan', 'label' => 'Perjawatan', 'screen' => 'perjawatan'],
                ['slug' => 'kualiti-data', 'label' => 'Kualiti Data', 'screen' => 'kualiti-data'],
            ],
        ],
        [
            'label' => 'Akta',
            'icon' => 'scale',
            'items' => [
                ['slug' => 'aduan-tatatertib', 'label' => 'Aduan Tatatertib'],
                ['slug' => 'aduan-penguatkuasaan', 'label' => 'Aduan Penguatkuasaan'],
            ],
        ],
        [
            'label' => 'Laporan',
            'icon' => 'chart-bar',
            'items' => [
                ['slug' => 'laporan', 'label' => 'Laporan & Eksport', 'screen' => 'laporan'],
            ],
        ],
    ],
    'jpn' => [
        'matches' => [
            [
                'ic_no' => '920303086543',
                'name' => 'Farah Idris',
                'died_on' => '2026-11-02',
                'notes' => 'Rekod kematian JPN',
            ],
        ],
    ],
    'mycpd' => [
        'records' => [
            [
                'ic_no' => '900101145678',
                'external_id' => 'MYCPD-N001-001',
                'title' => 'Pengurusan Infeksi 2026',
                'training_type' => 'Basic Life Support',
                'hours' => 4,
                'points' => 5,
                'completed_at' => '2026-10-01',
                'expires_at' => '2027-10-01',
                'status' => 'sah',
            ],
        ],
    ],

    'tpc' => [
        // The first TPC number this system may give out, one after the last number of the earlier records.
        'first_number' => (int) env('TPC_FIRST_NUMBER', 1),

        // Stands in for iGFMAS in demos. It never works in production, whatever is set here.
        'payment_simulation' => (bool) env('TPC_PAYMENT_SIMULATION', false),
    ],

    'registration' => [
        // Ministry nurses only pay the late fine until KKM decides that they pay the APC fee as well.
        'charge_kkm_apc_fee' => (bool) env('APC_CHARGE_KKM_FEE', false),

        // The first APC number this system may give out, one after the last number of the board, and the only year it
        // applies to. Without a year it applies to every year.
        'first_apc_number' => (int) env('APC_FIRST_NUMBER', 1),
        'first_apc_number_year' => env('APC_FIRST_NUMBER_YEAR'),
    ],
];
