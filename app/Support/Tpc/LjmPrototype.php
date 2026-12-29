<?php

namespace App\Support\Tpc;

use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

/**
 * Registration with the Malaysian Nursing Board for Malaysians trained as nurses overseas (MTO). The fields follow
 * Borang A of the board's MTO registration form. What the prototype leaves out is raised in question S-47.
 *
 * @phpstan-import-type PrototypeField from Prototype
 * @phpstan-import-type PrototypeScreen from Prototype
 */
class LjmPrototype
{
    /**
     * The examination result has no code of its own in the documents: it arrives between steps 06 and 07.
     *
     * @var array<string, string>
     */
    public const STEPS = [
        '01' => 'Hantar permohonan',
        '03' => 'Semakan Unit TPC',
        '06' => 'Bayar peperiksaan RM30',
        '06B' => 'Keputusan peperiksaan',
        '07' => 'Bayar pendaftaran RM25',
        '08' => 'Perakuan Pendaftaran',
    ];

    private const REFERENCE = 'LJM-2026-0005 · Aina Sofea binti Contoh';

    private const ATTACHMENTS = [
        'Surat beranak' => 'surat-beranak.pdf',
        'Kad pengenalan' => 'kad-pengenalan.pdf',
        'SPM atau setaraf' => 'sijil-spm.pdf',
        'Gambar beruniform' => 'gambar-beruniform.jpg',
        'Transkrip latihan' => 'transkrip-latihan.pdf',
    ];

    private const APPLICATION = [
        'Pemohon' => 'Aina Sofea binti Contoh',
        'No. KP' => '000000-00-0000',
        'Negara latihan' => 'Australia',
        'Dihantar' => '04/12/2026',
    ];

    /**
     * @return array<string, PrototypeScreen>
     */
    public static function screens(): array
    {
        return [
            'borang' => [
                'title' => 'Borang Pendaftaran LJM',
                'role' => 'Pemohon MTO',
                'code' => '01',
                'reference' => 'Warganegara Malaysia terlatih di luar negara (MTO) · Draf',
                'fields' => self::fields(),
                'attachments' => self::ATTACHMENTS,
                'next' => ['label' => 'Hantar permohonan', 'screen' => 'senarai', 'saves' => true],
                'questions' => ['S-39', 'S-47'],
            ],
            'senarai' => [
                'title' => 'Pendaftaran LJM (MTO)',
                'role' => 'Unit TPC',
                'code' => '02',
                'listNote' => 'Setiap baris membuka permohonan contoh yang sama, LJM-2026-0005, pada langkah statusnya.',
                'columns' => ['nama' => 'Pemohon', 'pengenalan' => 'No. KP', 'negara' => 'Negara latihan'],
                'rows' => [
                    self::row('LJM-2026-0005', 'Aina Sofea binti Contoh', 'Australia', 'Menunggu semakan', 'info', '04/12/2026', 'semakan'),
                    self::row('LJM-2026-0004', 'Lim Mei Contoh', 'United Kingdom', 'Tidak lengkap', 'warning', '01/12/2026', 'kemas-kini'),
                    self::row('LJM-2026-0003', 'Kavitha a/p Contoh', 'India', 'Menunggu bayaran RM30', 'warning', '24/11/2026', 'bayar-peperiksaan'),
                    self::row('LJM-2026-0002', 'Muhammad Irfan bin Contoh', 'Indonesia', 'Gagal peperiksaan', 'danger', '05/10/2026', 'keputusan-gagal'),
                    self::row('LJM-2026-0001', 'Grace anak Contoh', 'New Zealand', 'Selesai', 'success', '14/09/2026', 'selesai'),
                ],
                'next' => ['label' => 'Buka permohonan terbaharu', 'screen' => 'semakan'],
                'questions' => ['S-37', 'S-39'],
            ],
            'semakan' => [
                'title' => 'Semakan Permohonan MTO',
                'role' => 'Unit TPC',
                'code' => '03',
                'reference' => self::REFERENCE,
                'step' => '03',
                'facts' => [
                    'Ringkasan' => ['Status' => 'Menunggu semakan', ...self::APPLICATION],
                    'Maklumat Permohonan' => self::submittedFacts(),
                ],
                'statusColor' => 'info',
                'attachments' => self::ATTACHMENTS,
                'fields' => [
                    'Semakan Unit TPC' => [
                        ['label' => 'Tarikh VOR diterima', 'value' => '2026-12-10', 'type' => 'date', 'helperText' => 'Pengesahan pendaftaran daripada lembaga di negara latihan.'],
                        ['label' => 'Tarikh VOT diterima', 'value' => '2026-12-11', 'type' => 'date', 'helperText' => 'Pengesahan transkrip daripada tempat latihan.'],
                        ['label' => 'Maklumat pendaftaran', 'value' => 'Disahkan', 'type' => 'select', 'options' => ['Disahkan', 'Tidak sepadan']],
                        ['label' => 'Transkrip akademik', 'value' => 'Disahkan', 'type' => 'select', 'options' => ['Disahkan', 'Tidak sepadan']],
                        ['label' => 'Catatan', 'value' => null, 'type' => 'textarea', 'isOptional' => true],
                    ],
                ],
                'next' => ['label' => 'Lengkap, minta bayaran RM30', 'screen' => 'bayar-peperiksaan', 'saves' => true],
                'return' => [
                    'label' => 'Tidak lengkap',
                    'heading' => 'Pulangkan permohonan kepada pemohon?',
                    'helperText' => 'Alasan ini akan dilihat oleh pemohon.',
                    'screen' => 'kemas-kini',
                ],
                'questions' => ['S-38', 'S-45'],
            ],
            'kemas-kini' => [
                'title' => 'Kemas Kini Permohonan LJM',
                'role' => 'Pemohon MTO',
                'code' => '05',
                'reference' => 'LJM-2026-0005 · Tidak lengkap',
                'returned' => ['title' => 'Dipulangkan 08/12/2026', 'note' => 'Transkrip latihan tidak lengkap. Muat naik semua muka surat.'],
                'fields' => self::fields(),
                'attachments' => [...self::ATTACHMENTS, 'Transkrip latihan' => null],
                'next' => ['label' => 'Hantar semula', 'screen' => 'semakan', 'saves' => true],
                'questions' => ['S-41'],
            ],
            'bayar-peperiksaan' => [
                'title' => 'Bayaran Peperiksaan LJM',
                'role' => 'Pemohon MTO',
                'code' => '06',
                'reference' => self::REFERENCE,
                'step' => '06',
                'payment' => self::payment('RM30.00', 'Yuran peperiksaan LJM', 'BIL-CONTOH-0001'),
                'next' => ['label' => 'Bayar RM30.00', 'screen' => 'keputusan-lulus', 'saves' => true],
                'questions' => ['S-37', 'S-40'],
            ],
            'keputusan-lulus' => [
                'title' => 'Keputusan Peperiksaan: Lulus',
                'role' => 'Pemohon MTO',
                'code' => '06',
                'reference' => self::REFERENCE,
                'step' => '06B',
                'hint' => ['title' => 'Lulus peperiksaan', 'note' => 'Pemohon menerima notifikasi keputusan dan boleh membayar yuran pendaftaran.'],
                'facts' => ['Keputusan' => ['Status' => 'Lulus peperiksaan', ...self::APPLICATION, 'Tarikh peperiksaan' => '18/01/2027', 'Percubaan' => 'Pertama', 'Sumber keputusan' => 'Modul Peperiksaan']],
                'statusColor' => 'success',
                'next' => ['label' => 'Teruskan ke bayaran RM25.00', 'screen' => 'bayar-pendaftaran'],
                'questions' => ['S-37', 'S-38'],
            ],
            'keputusan-gagal' => [
                'title' => 'Keputusan Peperiksaan: Gagal',
                'role' => 'Pemohon MTO',
                'code' => '06',
                'reference' => self::REFERENCE,
                'step' => '06B',
                'notice' => ['title' => 'Gagal peperiksaan', 'note' => 'Pemohon boleh mengulang maksimum 3 kali. Tiada rayuan semak semula.'],
                'facts' => ['Keputusan' => ['Status' => 'Gagal peperiksaan', ...self::APPLICATION, 'Tarikh peperiksaan' => '18/01/2027', 'Percubaan' => 'Pertama', 'Baki ulangan' => '3', 'Sumber keputusan' => 'Modul Peperiksaan']],
                'statusColor' => 'danger',
                'next' => ['label' => 'Bayar untuk mengulang', 'screen' => 'bayar-peperiksaan'],
                'questions' => ['S-36', 'S-40'],
            ],
            'bayar-pendaftaran' => [
                'title' => 'Bayaran Pendaftaran LJM',
                'role' => 'Pemohon MTO',
                'code' => '07',
                'reference' => self::REFERENCE,
                'step' => '07',
                'payment' => self::payment('RM25.00', 'Yuran pendaftaran LJM', 'BIL-CONTOH-0002'),
                'next' => ['label' => 'Bayar RM25.00', 'screen' => 'selesai', 'saves' => true],
                'questions' => ['S-37'],
            ],
            'selesai' => [
                'title' => 'Status Pendaftaran LJM',
                'role' => 'Pemohon MTO',
                'code' => '08',
                'reference' => self::REFERENCE,
                'step' => null,
                'hint' => ['title' => 'Pendaftaran selesai', 'note' => 'Unit Pendaftaran dan APC telah mendaftarkan pemohon. Salinan Perakuan Pendaftaran boleh dilihat di sini.'],
                'facts' => ['Ringkasan' => ['Status' => 'Selesai', ...self::APPLICATION, 'Lulus peperiksaan' => '18/01/2027', 'No. pendaftaran' => 'CONTOH-0001', 'Tarikh pendaftaran' => '01/02/2027']],
                'statusColor' => 'success',
                'next' => ['label' => 'Lihat Perakuan Pendaftaran', 'screen' => 'perakuan'],
                'questions' => ['S-46'],
            ],
            'perakuan' => [
                'title' => 'Perakuan Pendaftaran',
                'role' => 'Pemohon MTO',
                'code' => '08',
                'reference' => self::REFERENCE,
                'document' => [
                    'view' => 'filament.tpc.prototype.registration-certificate',
                    'stamp' => 'CONTOH',
                    'date' => '01/02/2027',
                    'rows' => [
                        'No. KP' => '000000-00-0000',
                        'No. pendaftaran' => 'CONTOH-0001',
                        'Kelayakan' => 'Diploma Kejururawatan, Example College of Nursing, Australia',
                    ],
                ],
                'next' => ['label' => 'Kembali ke senarai', 'screen' => 'senarai'],
                'questions' => ['S-46'],
            ],
        ];
    }

    /**
     * The fields of Borang A, filled in. Age follows from the date of birth, and the examination details come from the
     * examination module.
     *
     * @return array<string, list<PrototypeField>>
     */
    private static function fields(): array
    {
        return [
            'Maklumat Pemohon' => [
                ['label' => 'Nama', 'value' => 'Aina Sofea binti Contoh'],
                ['label' => 'No. KP', 'value' => '000000-00-0000'],
                ['label' => 'Taraf kewarganegaraan', 'value' => 'Warganegara Malaysia'],
                ['label' => 'Jantina', 'value' => 'Perempuan', 'type' => 'select', 'options' => ['Perempuan', 'Lelaki']],
                ['label' => 'Tarikh lahir', 'value' => '1999-05-14', 'type' => 'date'],
                ['label' => 'Tempat lahir', 'value' => 'Ipoh, Perak'],
                ['label' => 'Agama', 'value' => 'Islam'],
                ['label' => 'Bangsa', 'value' => 'Melayu'],
                ['label' => 'Taraf perkahwinan', 'value' => 'Bujang', 'type' => 'select', 'options' => ['Bujang', 'Berkahwin', 'Janda', 'Duda']],
                ['label' => 'Telefon rumah', 'value' => null, 'isOptional' => true],
                ['label' => 'Telefon bimbit', 'value' => '012-3000000'],
                ['label' => 'E-mel', 'value' => 'pemohon@contoh.test'],
                ['label' => 'Alamat tetap', 'value' => "No. 12, Jalan Contoh 3, Taman Contoh\n30000 Ipoh, Perak", 'type' => 'textarea'],
            ],
            'Latihan Kejururawatan di Luar Negara' => [
                ['label' => 'Tempat latihan', 'value' => 'Example College of Nursing'],
                ['label' => 'Negara latihan', 'value' => 'Australia'],
                ['label' => 'Latihan dari', 'value' => '2018-02-05', 'type' => 'date'],
                ['label' => 'Latihan hingga', 'value' => '2021-11-26', 'type' => 'date'],
                ['label' => 'Jenis calon', 'value' => 'Calon baru', 'type' => 'select', 'options' => ['Calon baru', 'Calon ulangan', 'Calon peralihan']],
                ['label' => 'No. daftar PJ atau JM', 'value' => null, 'isOptional' => true, 'helperText' => 'Wajib bagi calon peralihan sahaja.'],
                ['label' => 'Tajaan', 'value' => 'Persendirian'],
                ['label' => 'Lembaga kejururawatan yang berdaftar sekarang', 'value' => 'Example Nursing Board, Australia'],
                ['label' => 'Alamat tempat latihan', 'value' => "5 Example Road, Perth\nAustralia", 'type' => 'textarea'],
            ],
            'Pengakuan' => [
                ['label' => 'Butir-butir yang dinyatakan dalam borang permohonan ini adalah benar, dan dokumen yang dilampirkan adalah dokumen yang sah bagi diri saya.', 'value' => true, 'type' => 'check'],
                ['label' => 'Saya tidak pernah melakukan sebarang kesalahan termasuk penipuan, keburukan akhlak atau melibatkan diri dalam kes polis. Sekiranya saya memberi maklumat palsu, saya akan dikenakan tindakan undang-undang.', 'value' => true, 'type' => 'check'],
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function submittedFacts(): array
    {
        $facts = [];

        foreach (array_merge(...array_values(Arr::except(self::fields(), 'Pengakuan'))) as $field) {
            $facts[$field['label']] = ($field['type'] ?? 'text') === 'date'
                ? Carbon::parse($field['value'])->format('d/m/Y')
                : $field['value'] ?? 'Tidak diisi';
        }

        return [...$facts, 'Pengakuan' => 'Kedua-dua pengakuan ditanda'];
    }

    /**
     * @return array{amount: string, facts: array<string, string>}
     */
    private static function payment(string $amount, string $purpose, string $billNo): array
    {
        return ['amount' => $amount, 'facts' => ['Perkara' => $purpose, 'No. bil' => $billNo, 'Pemohon' => 'Aina Sofea binti Contoh']];
    }

    /**
     * @return array<string, string>
     */
    private static function row(string $reference, string $name, string $country, string $status, string $color, string $submitted, string $screen): array
    {
        return [
            'rujukan' => $reference,
            'nama' => $name,
            'pengenalan' => '000000-00-0000',
            'negara' => $country,
            'status' => $status,
            'warna' => $color,
            'dihantar' => $submitted,
            'skrin' => $screen,
        ];
    }
}
