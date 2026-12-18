<?php

namespace App\Support;

class RekodJururawat
{
    /**
     * @return list<string>
     */
    public static function negeri(): array
    {
        return [
            'Johor', 'Kedah', 'Kelantan', 'Melaka', 'Negeri Sembilan', 'Pahang', 'Perak', 'Perlis',
            'Pulau Pinang', 'Sabah', 'Sarawak', 'Selangor', 'Terengganu',
            'Wilayah Persekutuan Kuala Lumpur', 'Wilayah Persekutuan Labuan', 'Wilayah Persekutuan Putrajaya',
        ];
    }

    /**
     * @return list<string>
     */
    public static function warganegara(): array
    {
        return ['Malaysia', 'Indonesia', 'Singapura', 'Lain-lain'];
    }

    /**
     * @return list<string>
     */
    public static function jantina(): array
    {
        return ['Perempuan', 'Lelaki'];
    }

    /**
     * @return list<string>
     */
    public static function bangsa(): array
    {
        return ['Melayu', 'Cina', 'India', 'Bumiputera Sabah', 'Bumiputera Sarawak', 'Lain-lain'];
    }

    /**
     * @return list<string>
     */
    public static function etnik(): array
    {
        return ['Melayu', 'Cina', 'India', 'Kadazan', 'Iban', 'Lain-lain'];
    }

    /**
     * @return list<string>
     */
    public static function agama(): array
    {
        return ['Islam', 'Buddha', 'Hindu', 'Kristian', 'Lain-lain'];
    }

    /**
     * @return list<string>
     */
    public static function taraf(): array
    {
        return ['Berkahwin', 'Bujang', 'Janda', 'Duda'];
    }

    /**
     * @return list<string>
     */
    public static function tajaan(): array
    {
        return ['KKM', 'Sendiri', 'Negeri', 'Lain-lain'];
    }

    /**
     * @return list<string>
     */
    public static function bulan(): array
    {
        return ['Januari', 'Julai'];
    }

    /**
     * @return list<string>
     */
    public static function kelayakanIkhtisas(): array
    {
        return ['Sijil', 'Diploma', 'Diploma Lanjutan', 'Sarjana Muda', 'Sarjana', 'PhD', 'Pos Basik'];
    }

    /**
     * @return list<string>
     */
    public static function gelaran(): array
    {
        return ['JB', 'JM', 'PJ'];
    }

    /**
     * @return list<string>
     */
    public static function gred(): array
    {
        return ['U29', 'U32', 'U36', 'U41', 'U42', 'U44'];
    }

    /**
     * @return list<string>
     */
    public static function sektor(): array
    {
        return ['Kerajaan', 'Swasta', 'Luar Negara'];
    }

    /**
     * @return list<string>
     */
    public static function statusSemak(): array
    {
        return ['Lengkap', 'Tidak Lengkap', 'Dalam Semakan'];
    }

    /**
     * @return list<string>
     */
    public static function dokumen(): array
    {
        return [
            'Salinan Sijil Perkahwinan',
            'Salinan Pasport',
            'Salinan Sijil Lahir',
            'Salinan Sijil Akademik',
            'Foto',
            'Salinan Sijil Ikhtisas',
            'Salinan Sijil Pendaftaran Dengan Lembaga Jururawat',
            'Salinan Sijil Amalan Kejururawatan',
            'Letter Of Good Standing',
            'Salinan VOR',
            'Salinan VOT',
            'Transkrip Latihan',
            'Surat Perisytiharan Dari Majikan Terkini',
            'Bayaran Pendaftaran',
            'Resume',
            'Sijil Pengajar (Kolej) Teaching Methodology',
        ];
    }

    /**
     * @return list<array{nama: string, masa: string, unit: string}>
     */
    public static function transkrip(): array
    {
        return [
            ['nama' => 'HS-Anatomy, Physiology & Biochemistry', 'masa' => '104', 'unit' => 'j'],
            ['nama' => 'HS-Microbiology', 'masa' => '20', 'unit' => 'j'],
            ['nama' => 'HS-Environmental Health', 'masa' => '16', 'unit' => 'j'],
            ['nama' => 'HS-Parasitology', 'masa' => '20', 'unit' => 'j'],
            ['nama' => 'HS-Epidemiology', 'masa' => '10', 'unit' => 'j'],
            ['nama' => 'HS-Anaesthesia', 'masa' => '6', 'unit' => 'j'],
            ['nama' => 'BS-Psychology', 'masa' => '20', 'unit' => 'j'],
            ['nama' => 'BS-Sociology', 'masa' => '22', 'unit' => 'j'],
            ['nama' => 'BS-Communication', 'masa' => '10', 'unit' => 'j'],
            ['nama' => 'BS-Civics', 'masa' => '10', 'unit' => 'j'],
            ['nama' => 'BS-Human & Public Relations', 'masa' => '18', 'unit' => 'j'],
            ['nama' => 'BS-Professional Development', 'masa' => '20', 'unit' => 'j'],
            ['nama' => 'BS-Medical Legal Aspect Of Nursing', 'masa' => '10', 'unit' => 'j'],
            ['nama' => 'NS-Principle & Practice Of Nursing', 'masa' => '100', 'unit' => 'j'],
            ['nama' => 'NS-Community Health Nursing', 'masa' => '156', 'unit' => 'j'],
            ['nama' => 'NS-Fluids & Electrolytes Imbalance', 'masa' => '40', 'unit' => 'j'],
            ['nama' => 'NS-Burns And Scalds', 'masa' => '16', 'unit' => 'j'],
            ['nama' => 'NS-Infection & Inflammatory Conditions', 'masa' => '60', 'unit' => 'j'],
            ['nama' => 'NP-Respiratory System', 'masa' => '32', 'unit' => 'j'],
            ['nama' => 'NP-Haemopoietic System', 'masa' => '60', 'unit' => 'j'],
            ['nama' => 'NP-Alimentary System', 'masa' => '80', 'unit' => 'j'],
            ['nama' => 'NP-Cardiovascular System', 'masa' => '50', 'unit' => 'j'],
            ['nama' => 'NP-Reproductive System (Gynae)', 'masa' => '32', 'unit' => 'j'],
            ['nama' => 'NP-Musculoskeletal System', 'masa' => '40', 'unit' => 'j'],
            ['nama' => 'NP-Endocrine System', 'masa' => '32', 'unit' => 'j'],
            ['nama' => 'NP-Genitourinary System', 'masa' => '32', 'unit' => 'j'],
            ['nama' => 'NP-Communicable Infections', 'masa' => '32', 'unit' => 'j'],
            ['nama' => 'NP-Nervous System', 'masa' => '48', 'unit' => 'j'],
            ['nama' => 'NP-Skin', 'masa' => '16', 'unit' => 'j'],
            ['nama' => 'NP-Eye', 'masa' => '32', 'unit' => 'j'],
            ['nama' => 'NP-Ear, Nose & Throat', 'masa' => '32', 'unit' => 'j'],
            ['nama' => 'NP-Mental', 'masa' => '32', 'unit' => 'j'],
            ['nama' => 'NP-Obstetric Nursing/ Pediatrics', 'masa' => '64', 'unit' => 'j'],
            ['nama' => 'NP-Gerontological Nursing', 'masa' => '64', 'unit' => 'j'],
            ['nama' => 'NP-Emergency & Disaster Management', 'masa' => '20', 'unit' => 'j'],
            ['nama' => 'NP-Principle Of Management', 'masa' => '80', 'unit' => 'j'],
            ['nama' => 'NP-Health System Research', 'masa' => '32', 'unit' => 'j'],
            ['nama' => 'NP-Pharmacology', 'masa' => '42', 'unit' => 'j'],
            ['nama' => 'NP-Nutrition', 'masa' => '8', 'unit' => 'j'],
            ['nama' => 'Amali - Medical', 'masa' => '14', 'unit' => 'm'],
            ['nama' => 'Amali - Surgical', 'masa' => '13', 'unit' => 'm'],
            ['nama' => 'Amali - Orthopaedic', 'masa' => '1', 'unit' => 'm'],
            ['nama' => 'Amali - Paediatric', 'masa' => '5', 'unit' => 'm'],
            ['nama' => 'Amali - Gynaecological', 'masa' => '1', 'unit' => 'm'],
            ['nama' => 'Amali - Obstetrics', 'masa' => '2', 'unit' => 'm'],
            ['nama' => 'Amali - Dermatology', 'masa' => '0', 'unit' => 'm'],
            ['nama' => 'Amali - Eye', 'masa' => '1', 'unit' => 'm'],
            ['nama' => 'Amali - ENT', 'masa' => '1', 'unit' => 'm'],
            ['nama' => 'Amali - Communicable', 'masa' => '0', 'unit' => 'm'],
            ['nama' => 'Amali - Psychiatric', 'masa' => '1', 'unit' => 'm'],
            ['nama' => 'Amali - Intensive Care', 'masa' => '0', 'unit' => 'm'],
            ['nama' => 'Amali - OT Technique', 'masa' => '2', 'unit' => 'm'],
            ['nama' => 'Amali - Accident & Emergency', 'masa' => '1', 'unit' => 'm'],
            ['nama' => 'Amali - Community', 'masa' => '6', 'unit' => 'm'],
            ['nama' => 'Amali - Management', 'masa' => '2', 'unit' => 'm'],
        ];
    }

    /**
     * @return array{teori: int, amali: int}
     */
    public static function jumlahTranskrip(): array
    {
        $teori = 0;
        $amali = 0;

        foreach (self::transkrip() as $baris) {
            if ($baris['unit'] === 'j') {
                $teori += (int) $baris['masa'];
            }

            if ($baris['unit'] === 'm') {
                $amali += (int) $baris['masa'];
            }
        }

        return ['teori' => $teori, 'amali' => $amali];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function semua(): array
    {
        return [
            self::contohUtama(),
            [
                'id' => 'jr-2',
                'nama' => 'Tan Mei Ling',
                'no_pendaftaran' => 'JB-38811',
                'tarikh_pendaftaran' => '14.03.2016',
                'no_kp' => '910728-07-3341',
                'warganegara' => 'Malaysia',
                'penduduk_tetap' => false,
                'tarikh_lahir' => '28.07.1991',
                'tempat_lahir' => 'Alor Setar',
                'umur' => '35',
                'jantina' => 'Perempuan',
                'bangsa' => 'Cina',
                'etnik' => 'Cina',
                'agama' => 'Buddha',
                'taraf' => 'Bujang',
                'alamat_tetap' => 'No. 8, Lorong Kenanga 2, Taman Rakyat',
                'poskod_tetap' => '05400',
                'bandar_tetap' => 'Alor Setar',
                'negeri_tetap' => 'Kedah',
                'alamat_surat' => 'No. 8, Lorong Kenanga 2, Taman Rakyat',
                'poskod_surat' => '05400',
                'bandar_surat' => 'Alor Setar',
                'negeri_surat' => 'Kedah',
                'telefon_rumah' => '04-7314402',
                'telefon_bimbit' => '016-2201184',
                'emel' => 'mei.ling.contoh@spmjm.test',
                'jenis_institusi' => 'Kerajaan',
                'institusi' => 'ILKKM Alor Setar (Kejururawatan)',
                'tajaan' => 'KKM',
                'sesi_bulan' => 'Julai',
                'sesi_tahun' => '2012',
                'tarikh_mula_latihan' => '01.07.2012',
                'tarikh_tamat_latihan' => '30.06.2015',
                'tarikh_peperiksaan' => '01.06.2015',
                'lembaga_pendaftar' => 'Lembaga Jururawat Malaysia',
                'no_pendaftaran_lp' => 'LP-22018',
                'tarikh_pengesahan_lp' => '14.03.2016',
                'no_siri_borang' => 'TPC-2016-118',
                'tarikh_permohonan' => '02.01.2016',
                'tarikh_resit' => '02.01.2016',
                'no_resit' => 'R-44120',
                'kelayakan_ikhtisas' => [
                    ['kelayakan' => 'Diploma', 'bidang' => 'Kejururawatan', 'tarikh' => '30.06.2015'],
                ],
                'kelayakan_akademik' => [
                    ['kelayakan' => 'SPM', 'tarikh' => '2008'],
                ],
                'pengalaman' => [
                    ['dari' => '01.08.2015', 'hingga' => '31.12.2018', 'bidang' => 'Kejururawatan', 'sebagai' => 'Jururawat'],
                ],
                'majikan' => [
                    ['nama' => 'Kementerian Kesihatan Malaysia', 'mula' => '01.01.2026', 'tamat' => '31.12.2026'],
                ],
                'dokumen' => ['Foto', 'Salinan Sijil Akademik', 'Transkrip Latihan'],
                'status_dokumen' => 'Dalam Semakan',
                'catatan_dokumen' => '',
                'keputusan' => '',
                'tarikh_kelulusan_mula' => '',
                'tarikh_kelulusan_tamat' => '',
                'gred' => 'U29',
                'status' => 'Aktif',
                'apc' => [
                    self::apcContoh('apc-2016', '2026', '008812/2026', '20.02.2026', 'Klinik Kesihatan Alor Setar', '04-7332210', '26', 'Aktif', 'U29'),
                ],
            ],
            [
                'id' => 'jr-3',
                'nama' => 'Faridah Binti Osman',
                'no_pendaftaran' => 'JB-27554',
                'tarikh_pendaftaran' => '09.08.2004',
                'no_kp' => '780512-02-1184',
                'warganegara' => 'Malaysia',
                'penduduk_tetap' => false,
                'tarikh_lahir' => '12.05.1978',
                'tempat_lahir' => 'Sungai Petani',
                'umur' => '48',
                'jantina' => 'Perempuan',
                'bangsa' => 'Melayu',
                'etnik' => 'Melayu',
                'agama' => 'Islam',
                'taraf' => 'Janda',
                'alamat_tetap' => 'No. 41, Jalan Melur 7, Taman Ria',
                'poskod_tetap' => '08000',
                'bandar_tetap' => 'Sungai Petani',
                'negeri_tetap' => 'Kedah',
                'alamat_surat' => 'Pejabat Kesihatan Daerah Kuala Muda',
                'poskod_surat' => '08000',
                'bandar_surat' => 'Sungai Petani',
                'negeri_surat' => 'Kedah',
                'telefon_rumah' => '04-4213308',
                'telefon_bimbit' => '013-5502219',
                'emel' => 'faridah.osman.contoh@spmjm.test',
                'jenis_institusi' => 'Kerajaan',
                'institusi' => 'Kolej Kejururawatan Sungai Petani',
                'tajaan' => 'KKM',
                'sesi_bulan' => 'Januari',
                'sesi_tahun' => '1998',
                'tarikh_mula_latihan' => '01.01.1998',
                'tarikh_tamat_latihan' => '31.12.2000',
                'tarikh_peperiksaan' => '01.11.2000',
                'lembaga_pendaftar' => 'Lembaga Jururawat Malaysia',
                'no_pendaftaran_lp' => 'LP-10442',
                'tarikh_pengesahan_lp' => '09.08.2004',
                'no_siri_borang' => 'TPC-2004-077',
                'tarikh_permohonan' => '11.05.2004',
                'tarikh_resit' => '11.05.2004',
                'no_resit' => 'R-22091',
                'kelayakan_ikhtisas' => [
                    ['kelayakan' => 'Diploma', 'bidang' => 'Kejururawatan', 'tarikh' => '31.12.2000'],
                    ['kelayakan' => 'Pos Basik', 'bidang' => 'Kesihatan Awam', 'tarikh' => '30.06.2008'],
                ],
                'kelayakan_akademik' => [
                    ['kelayakan' => 'SPM', 'tarikh' => '1995'],
                ],
                'pengalaman' => [
                    ['dari' => '01.02.2001', 'hingga' => '31.12.2010', 'bidang' => 'Kejururawatan', 'sebagai' => 'Jururawat'],
                ],
                'majikan' => [
                    ['nama' => 'Pejabat Kesihatan Daerah Kuala Muda', 'mula' => '01.01.2024', 'tamat' => '31.12.2024'],
                ],
                'dokumen' => ['Foto', 'Salinan Sijil Lahir'],
                'status_dokumen' => 'Tidak Lengkap',
                'catatan_dokumen' => 'Transkrip latihan belum dimuat naik.',
                'keputusan' => '',
                'tarikh_kelulusan_mula' => '',
                'tarikh_kelulusan_tamat' => '',
                'gred' => 'U36',
                'status' => 'Tidak Aktif',
                'apc' => [
                    self::apcContoh('apc-2004', '2024', '004410/2024', '08.01.2024', 'Pejabat Kesihatan Daerah Kuala Muda', '04-4210091', '12', 'Tidak Aktif', 'U36'),
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function cari(string $id): ?array
    {
        foreach (self::semua() as $rekod) {
            if ($rekod['id'] === $id) {
                return $rekod;
            }
        }

        return null;
    }

    /**
     * @return array{jururawat: array<string, mixed>, apc: array<string, mixed>}|null
     */
    public static function apc(string $id, string $apc): ?array
    {
        $rekod = self::cari($id);

        if ($rekod === null) {
            return null;
        }

        foreach ($rekod['apc'] as $baris) {
            if ($baris['id'] === $apc) {
                return ['jururawat' => $rekod, 'apc' => $baris];
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private static function contohUtama(): array
    {
        return [
            'id' => 'jr-1',
            'nama' => 'Siti Mariam Binti Hassan',
            'no_pendaftaran' => 'JB-41028',
            'tarikh_pendaftaran' => '21.09.2009',
            'no_kp' => '850314-02-2218',
            'warganegara' => 'Malaysia',
            'penduduk_tetap' => false,
            'tarikh_lahir' => '14.03.1985',
            'tempat_lahir' => 'Sungai Petani',
            'umur' => '41',
            'jantina' => 'Perempuan',
            'bangsa' => 'Melayu',
            'etnik' => 'Melayu',
            'agama' => 'Islam',
            'taraf' => 'Berkahwin',
            'alamat_tetap' => 'No. 18, Jalan Cempaka 4, Taman Seri Wawasan',
            'poskod_tetap' => '08000',
            'bandar_tetap' => 'Sungai Petani',
            'negeri_tetap' => 'Kedah',
            'alamat_surat' => 'No. 18, Jalan Cempaka 4, Taman Seri Wawasan',
            'poskod_surat' => '08000',
            'bandar_surat' => 'Sungai Petani',
            'negeri_surat' => 'Kedah',
            'telefon_rumah' => '04-7712201',
            'telefon_bimbit' => '012-4401188',
            'emel' => 'siti.mariam.contoh@spmjm.test',
            'jenis_institusi' => 'Kerajaan',
            'institusi' => 'ILKKM Alor Setar (Kejururawatan)',
            'tajaan' => 'KKM',
            'sesi_bulan' => 'Julai',
            'sesi_tahun' => '2006',
            'tarikh_mula_latihan' => '01.07.2006',
            'tarikh_tamat_latihan' => '30.06.2009',
            'tarikh_peperiksaan' => '01.06.2009',
            'lembaga_pendaftar' => 'Lembaga Jururawat Malaysia',
            'no_pendaftaran_lp' => 'LP-18820',
            'tarikh_pengesahan_lp' => '21.09.2009',
            'no_siri_borang' => 'TPC-2009-310',
            'tarikh_permohonan' => '04.07.2009',
            'tarikh_resit' => '04.07.2009',
            'no_resit' => 'R-31088',
            'kelayakan_ikhtisas' => [
                ['kelayakan' => 'Diploma', 'bidang' => 'Kejururawatan', 'tarikh' => '30.06.2009'],
                ['kelayakan' => 'Pos Basik', 'bidang' => 'Kebidanan', 'tarikh' => '15.12.2014'],
            ],
            'kelayakan_akademik' => [
                ['kelayakan' => 'SPM', 'tarikh' => '2002'],
            ],
            'pengalaman' => [
                ['dari' => '01.08.2009', 'hingga' => '31.12.2016', 'bidang' => 'Kejururawatan', 'sebagai' => 'Jururawat'],
            ],
            'majikan' => [
                ['nama' => 'Kementerian Kesihatan Malaysia', 'mula' => '01.01.2026', 'tamat' => '31.12.2026'],
            ],
            'dokumen' => [
                'Foto',
                'Salinan Sijil Akademik',
                'Salinan Sijil Ikhtisas',
                'Transkrip Latihan',
                'Bayaran Pendaftaran',
            ],
            'status_dokumen' => 'Lengkap',
            'catatan_dokumen' => 'Dokumen contoh untuk semakan dalaman.',
            'keputusan' => 'Diluluskan untuk terus berdaftar.',
            'tarikh_kelulusan_mula' => '01.01.2026',
            'tarikh_kelulusan_tamat' => '31.12.2026',
            'gred' => 'U32',
            'status' => 'Aktif',
            'apc' => [
                self::apcContoh('apc-2026', '2026', '014201/2026', '12.01.2026', 'Hospital Sultanah Bahiyah', '04-7406233', '30', 'Aktif', 'U32'),
                self::apcContoh('apc-2025', '2025', '009118/2025', '04.02.2025', 'Hospital Sultanah Bahiyah', '04-7406233', '22', 'Aktif', 'U32'),
                self::apcContoh('apc-2024', '2024', '006440/2024', '18.01.2024', 'Klinik Kesihatan Pokok Sena', '04-7821100', '18', 'Aktif', 'U32'),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function apcContoh(
        string $id,
        string $tahun,
        string $nombor,
        string $tarikh,
        string $tempat,
        string $faks,
        string $cpd,
        string $status,
        string $gred,
    ): array {
        return [
            'id' => $id,
            'tahun' => $tahun,
            'no_apc' => $nombor,
            'tarikh' => $tarikh,
            'tempat' => $tempat,
            'alamat' => 'Jalan Langgar, Alor Setar',
            'poskod' => '05460',
            'bandar' => 'Alor Setar',
            'negeri' => 'Kedah',
            'telefon' => '04-7407000',
            'faks' => $faks,
            'sektor' => 'Kerajaan',
            'pendaftaran' => 'Jururawat Berdaftar',
            'cpd' => $cpd,
            'status' => $status,
            'batal' => false,
            'no_pd_kebidanan' => '0',
            'tarikh_daftar_kebidanan' => '',
            'kolej_kebidanan' => '',
            'mula_latihan_kebidanan' => '',
            'tamat_latihan_kebidanan' => '',
            'peperiksaan_kebidanan' => '',
            'pd_umum' => '0',
            'pd_jiwa' => '0',
            'pd_masyarakat' => '',
            'pd_penolong' => '',
            'tarikh_mula_berkhidmat' => '01.08.2009',
            'tarikh_sah_jawatan' => '01.08.2012',
            'markah_cpd' => $cpd,
            'gelaran' => 'JB',
            'gred' => $gred,
            'status_semak' => 'Lengkap',
            'catatan' => 'Contoh catatan semakan APC.',
        ];
    }
}
