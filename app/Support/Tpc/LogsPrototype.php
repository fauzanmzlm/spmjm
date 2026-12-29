<?php

namespace App\Support\Tpc;

/**
 * Letter of Good Standing for a foreign nurse who leaves to work elsewhere. The fields follow form BKJ-BOR-TPC/GLO-8.
 *
 * @phpstan-import-type PrototypeField from Prototype
 * @phpstan-import-type PrototypeScreen from Prototype
 */
class LogsPrototype
{
    /**
     * @var array<string, string>
     */
    public const STEPS = [
        '01' => 'Hantar permohonan',
        '02' => 'Semakan Unit TPC',
        '04' => 'Sedia surat',
        '05' => 'Pengesahan Pendaftar',
        '06' => 'Selesai',
    ];

    private const REFERENCE = 'LOGS-2026-0004 · Lourdes Magsino · Hospital Seri Damai';

    private const ATTACHMENTS = [
        'Salinan TPC' => 'salinan-tpc.pdf',
        'Surat pengesahan majikan sekarang' => 'surat-pengesahan-majikan.pdf',
    ];

    private const APPLICATION = [
        'Jururawat' => 'Lourdes Magsino',
        'No. TPC' => 'T0021',
        'Fasiliti' => 'Hospital Seri Damai',
        'Dihantar' => '09/12/2026',
    ];

    /**
     * @return array<string, PrototypeScreen>
     */
    public static function screens(): array
    {
        return [
            'senarai' => [
                'title' => 'Permohonan LOGS',
                'role' => 'Fasiliti',
                'code' => '01',
                'listNote' => 'Setiap baris membuka permohonan contoh yang sama, LOGS-2026-0004, pada langkah statusnya.',
                'columns' => ['nama' => 'Jururawat', 'pengenalan' => 'No. pasport', 'negara' => 'Negara dituju'],
                'rows' => [
                    self::row('LOGS-2026-0004', 'Lourdes Magsino', 'P7100031C', 'United Kingdom', 'Menunggu semakan', 'info', '09/12/2026', 'semakan'),
                    self::row('LOGS-2026-0003', 'Kavya Pillai', 'Z2100032', 'Australia', 'Tidak lengkap', 'warning', '07/12/2026', 'kemas-kini'),
                    self::row('LOGS-2026-0002', 'Wayan Sukma Dewi', 'B3100033', 'Singapura', 'Menunggu pengesahan', 'info', '02/12/2026', 'pengesahan'),
                    self::row('LOGS-2026-0001', 'Nirmala Tamang', 'N5100034', 'Ireland', 'Selesai', 'success', '12/11/2026', 'selesai'),
                ],
                'next' => ['label' => 'Mohon LOGS', 'screen' => 'borang'],
                'questions' => ['S-32', 'S-34'],
            ],
            'borang' => [
                'title' => 'Borang Permohonan LOGS',
                'role' => 'Fasiliti',
                'code' => '01',
                'reference' => 'Hospital Seri Damai · Draf',
                'fields' => self::fields(),
                'attachments' => self::ATTACHMENTS,
                'next' => ['label' => 'Hantar permohonan', 'screen' => 'semakan', 'saves' => true],
                'questions' => ['S-32', 'S-35', 'S-42'],
            ],
            'semakan' => [
                'title' => 'Semakan Permohonan LOGS',
                'role' => 'Unit TPC',
                'code' => '02',
                'reference' => self::REFERENCE,
                'step' => '02',
                'hint' => ['title' => 'Layak memohon', 'note' => 'TPC terakhir dikeluarkan pada 12/02/2026, dalam tempoh 10 tahun yang ditetapkan.'],
                'facts' => [
                    'Ringkasan' => ['Status' => 'Menunggu semakan', ...self::APPLICATION],
                    'Maklumat Permohonan' => self::submittedFacts(),
                ],
                'statusColor' => 'info',
                'attachments' => self::ATTACHMENTS,
                'fields' => [
                    'Semakan Unit TPC' => [
                        ['label' => 'Salinan TPC', 'value' => 'Lengkap', 'type' => 'select', 'options' => ['Lengkap', 'Tidak lengkap']],
                        ['label' => 'Surat pengesahan majikan', 'value' => 'Lengkap', 'type' => 'select', 'options' => ['Lengkap', 'Tidak lengkap']],
                        ['label' => 'Rekod tatatertib', 'value' => 'Tiada rekod', 'type' => 'select', 'options' => ['Tiada rekod', 'Ada rekod'], 'helperText' => 'Diisi secara manual sehingga modul Aduan Tatatertib dibina. Contoh pada skrin seterusnya kekal "Tiada rekod".'],
                        ['label' => 'Tarikh rekod disemak', 'value' => '2026-12-10', 'type' => 'date'],
                        ['label' => 'Catatan', 'value' => null, 'type' => 'textarea', 'isOptional' => true],
                    ],
                ],
                'next' => ['label' => 'Lengkap, sedia surat', 'screen' => 'draf-surat', 'saves' => true],
                'return' => [
                    'label' => 'Tidak lengkap',
                    'heading' => 'Pulangkan permohonan kepada fasiliti?',
                    'helperText' => 'Alasan ini akan dilihat oleh fasiliti.',
                    'screen' => 'kemas-kini',
                ],
                'questions' => ['S-33', 'S-42', 'S-44'],
            ],
            'kemas-kini' => [
                'title' => 'Kemas Kini Permohonan LOGS',
                'role' => 'Fasiliti',
                'code' => '03',
                'reference' => 'LOGS-2026-0004 · Hospital Seri Damai · Tidak lengkap',
                'returned' => ['title' => 'Dipulangkan 10/12/2026', 'note' => 'Surat pengesahan majikan belum ditandatangani. Muat naik surat yang lengkap.'],
                'fields' => self::fields(),
                'attachments' => ['Salinan TPC' => 'salinan-tpc.pdf', 'Surat pengesahan majikan sekarang' => null],
                'next' => ['label' => 'Hantar semula', 'screen' => 'semakan', 'saves' => true],
                'questions' => ['S-41'],
            ],
            'draf-surat' => [
                'title' => 'Draf Surat LOGS',
                'role' => 'Unit TPC',
                'code' => '04',
                'reference' => self::REFERENCE,
                'step' => '04',
                'facts' => ['Ringkasan' => ['Status' => 'Surat disediakan', ...self::APPLICATION, 'Rekod tatatertib' => 'Tiada rekod', 'Semakan selesai' => '10/12/2026']],
                'statusColor' => 'info',
                'document' => self::letter('DRAF'),
                'next' => ['label' => 'Hantar kepada Pendaftar', 'screen' => 'pengesahan', 'saves' => true],
                'questions' => ['S-43', 'S-44'],
            ],
            'pengesahan' => [
                'title' => 'Pengesahan Surat LOGS',
                'role' => 'Pendaftar',
                'code' => '05',
                'reference' => self::REFERENCE,
                'step' => '05',
                'facts' => ['Ringkasan' => ['Status' => 'Menunggu pengesahan', ...self::APPLICATION, 'Rekod tatatertib' => 'Tiada rekod', 'Disemak oleh' => 'Unit TPC, 10/12/2026']],
                'statusColor' => 'info',
                'document' => self::letter('DRAF'),
                'next' => ['label' => 'Sahkan surat', 'screen' => 'selesai', 'saves' => true],
                'return' => [
                    'label' => 'Kembalikan',
                    'heading' => 'Kembalikan surat kepada Unit TPC?',
                    'helperText' => 'Alasan ini akan dilihat oleh Unit TPC.',
                    'screen' => 'draf-surat',
                ],
                'questions' => ['S-43', 'S-44', 'S-48'],
            ],
            'selesai' => [
                'title' => 'Status Permohonan LOGS',
                'role' => 'Fasiliti',
                'code' => '06',
                'reference' => self::REFERENCE,
                'step' => null,
                'hint' => ['title' => 'Surat LOGS telah disahkan', 'note' => 'Notifikasi dihantar kepada pemohon. Surat boleh dilihat di sini.'],
                'facts' => ['Ringkasan' => ['Status' => 'Selesai', ...self::APPLICATION, 'Surat disahkan' => '14/12/2026', 'Negara dituju' => 'United Kingdom']],
                'statusColor' => 'success',
                'next' => ['label' => 'Lihat surat LOGS', 'screen' => 'surat'],
                'questions' => ['S-32', 'S-43'],
            ],
            'surat' => [
                'title' => 'Surat LOGS',
                'role' => 'Fasiliti',
                'code' => '06',
                'reference' => self::REFERENCE,
                'document' => self::letter('CONTOH'),
                'next' => ['label' => 'Kembali ke senarai', 'screen' => 'senarai'],
                'questions' => ['S-34', 'S-43'],
            ],
        ];
    }

    /**
     * Every field of form GLO-8, filled in.
     *
     * @return array<string, list<PrototypeField>>
     */
    private static function fields(): array
    {
        return [
            'Maklumat Jururawat' => [
                ['label' => 'Nama', 'value' => 'Lourdes Magsino'],
                ['label' => 'No. TPC', 'value' => 'T0021'],
                ['label' => 'No. pasport', 'value' => 'P7100031C'],
                ['label' => 'Warganegara', 'value' => 'Filipina'],
                ['label' => 'Telefon bimbit', 'value' => '012-3000000'],
                ['label' => 'E-mel', 'value' => 'jururawat@contoh.test'],
                ['label' => 'Alamat surat-menyurat', 'value' => "Asrama Jururawat, No. 1, Jalan Damai\n50450 Kuala Lumpur", 'type' => 'textarea'],
            ],
            'Perkhidmatan di Malaysia' => [
                ['label' => 'Fasiliti terakhir di Malaysia', 'value' => 'Hospital Seri Damai'],
                ['label' => 'Tempoh dan tahun berkhidmat', 'value' => '3 tahun (2023 hingga 2026)'],
            ],
            'Tempat Pendaftaran Baharu' => [
                ['label' => 'Alamat penuh lembaga atau majlis kejururawatan yang dituju', 'value' => "Example Nursing Council\n1 Example Street, London\nUnited Kingdom", 'type' => 'textarea'],
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function submittedFacts(): array
    {
        $facts = [];

        foreach (array_merge(...array_values(self::fields())) as $field) {
            $facts[$field['label']] = $field['value'];
        }

        return $facts;
    }

    /**
     * @return array{view: string, stamp: string, date: string, rows: array<string, string>}
     */
    private static function letter(string $stamp): array
    {
        return [
            'view' => 'filament.tpc.prototype.logs-letter',
            'stamp' => $stamp,
            'date' => $stamp === 'DRAF' ? 'Upon confirmation' : '14/12/2026',
            'rows' => [
                'Name' => 'LOURDES MAGSINO',
                'Passport No.' => 'P7100031C',
                'Nationality' => 'Filipino',
                'TPC No.' => 'T0021',
                'Place of practice' => 'Hospital Seri Damai',
                'Period of practice' => '2023 to 2026',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function row(string $reference, string $name, string $passport, string $country, string $status, string $color, string $submitted, string $screen): array
    {
        return [
            'rujukan' => $reference,
            'nama' => $name,
            'pengenalan' => $passport,
            'negara' => $country,
            'status' => $status,
            'warna' => $color,
            'dihantar' => $submitted,
            'skrin' => $screen,
        ];
    }
}
