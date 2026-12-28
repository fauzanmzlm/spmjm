<?php

namespace App\Support\Tpc;

use App\Models\TpcCertificateApplication;

/**
 * Fields and attachments of the certificate forms: GLO-3 for a new certificate (NT) and GLO-5 for a renewal (RT). An
 * elective placement (ET) uses GLO-3 as well, with the placement itself added.
 */
class CertificateFormCatalog
{
    /**
     * @var array<string, string>
     */
    public const FIELDS = [
        'nama' => 'Nama penuh seperti dalam pasport',
        'pasport' => 'No. pasport',
        'warganegara' => 'Warganegara',
        'jantina' => 'Jantina',
        'tarikh_lahir' => 'Tarikh lahir',
        'tempat_lahir' => 'Tempat lahir',
        'taraf_perkahwinan' => 'Taraf perkahwinan',
        'nama_sebelum_kahwin' => 'Nama sebelum kahwin (jika berkaitan)',
        'alamat_tetap' => 'Alamat tetap',
        'alamat_surat' => 'Alamat surat-menyurat',
        'telefon' => 'Telefon',
        'emel' => 'E-mel',
        'kelayakan' => 'Kelayakan kejururawatan',
        'institusi_latihan' => 'Institusi latihan',
        'alamat_institusi' => 'Alamat institusi latihan',
        'latihan_mula' => 'Tarikh mula latihan',
        'latihan_tamat' => 'Tarikh tamat latihan',
        'pos_basik' => 'Kursus pos basik (jika ada)',
        'pengalaman_tahun' => 'Pengalaman klinikal (tahun)',
        'lembaga_asal' => 'Lembaga kejururawatan di negara asal',
        'no_daftar_asal' => 'No. pendaftaran di negara asal',
        'tarikh_daftar_asal' => 'Tarikh pendaftaran di negara asal',
        'tempat_penempatan' => 'Tempat penempatan',
        'penempatan_mula' => 'Tarikh mula penempatan',
        'penempatan_tamat' => 'Tarikh tamat penempatan',
    ];

    /**
     * @var array<string, list<string>>
     */
    private const SECTIONS = [
        'Penempatan Elektif' => self::PLACEMENT_FIELDS,
        'Maklumat Jururawat' => [
            'nama', 'pasport', 'warganegara', 'jantina', 'tarikh_lahir', 'tempat_lahir', 'taraf_perkahwinan', 'nama_sebelum_kahwin',
            'alamat_tetap', 'alamat_surat', 'telefon', 'emel',
        ],
        'Kelayakan' => ['kelayakan', 'institusi_latihan', 'alamat_institusi', 'latihan_mula', 'latihan_tamat', 'pos_basik', 'pengalaman_tahun'],
        'Pendaftaran di Negara Asal' => ['lembaga_asal', 'no_daftar_asal', 'tarikh_daftar_asal'],
    ];

    /**
     * @var list<string>
     */
    public const OPTIONAL_FIELDS = ['nama_sebelum_kahwin', 'pos_basik'];

    /**
     * Only asked for an elective placement.
     *
     * @var list<string>
     */
    private const PLACEMENT_FIELDS = ['tempat_penempatan', 'penempatan_mula', 'penempatan_tamat'];

    /**
     * What GLO-5 asks for again when a certificate is renewed.
     *
     * @var list<string>
     */
    private const RENEWAL_FIELDS = ['nama', 'pasport', 'warganegara', 'jantina', 'tarikh_lahir', 'alamat_surat', 'telefon', 'emel'];

    /**
     * Who the nurse is. A renewal takes these from the record, where nobody but the ministry's process may change them.
     *
     * @var list<string>
     */
    public const IDENTITY_FIELDS = ['nama', 'warganegara', 'jantina', 'tarikh_lahir'];

    /**
     * @var list<string>
     */
    public const DATE_FIELDS = ['tarikh_lahir', 'latihan_mula', 'latihan_tamat', 'tarikh_daftar_asal', 'penempatan_mula', 'penempatan_tamat'];

    /**
     * @var array<string, string>
     */
    public const GENDERS = ['Perempuan' => 'Perempuan', 'Lelaki' => 'Lelaki'];

    /**
     * @var array<string, string>
     */
    public const QUALIFICATIONS = ['am' => 'Jururawat am', 'mental' => 'Jururawat mental'];

    /**
     * @var array<string, string>
     */
    public const ATTACHMENTS = [
        'gambar' => 'Gambar berwarna ukuran pasport',
        'pasport' => 'Pasport (muka hadapan)',
        'sijil_lahir' => 'Sijil lahir',
        'cv' => 'CV',
        'sijil_pendidikan' => 'Sijil pendidikan am',
        'sijil_latihan' => 'Sijil latihan kejururawatan',
        'transkrip' => 'Transkrip latihan',
        'sijil_pendaftaran' => 'Sijil pendaftaran di negara asal',
        'lesen_amalan' => 'Lesen amalan semasa di negara asal',
        'testimoni' => 'Testimoni majikan terkini',
        'sijil_mengajar' => 'Sijil mengajar',
        'kursus_tambahan' => 'Sijil kursus tambahan (jika ada)',
        'sijil_nikah' => 'Sijil nikah (jika ada)',
        'surat_tawaran' => 'Surat tawaran atau kontrak lanjutan',
        'surat_tawaran_elektif' => 'Surat tawaran penempatan elektif',
        'visa' => 'Visa Keluar-Masuk terkini',
        'laporan_prestasi' => 'Laporan penilaian prestasi',
        'kad_lama' => 'Salinan kad TPC lama',
    ];

    /**
     * Sent to the board by the nurse's home board or college, so the TPC unit uploads them, not the facility.
     *
     * @var array<string, string>
     */
    public const REVIEW_ATTACHMENTS = [
        'vor' => 'Verification of Registration (VOR)',
        'vot' => 'Verification of Training (VOT)',
        'good_standing' => 'Surat Good Standing',
    ];

    /**
     * @var array<string, string>
     */
    public const EXAM_OUTCOMES = ['lulus' => 'Lulus', 'dikecualikan' => 'Dikecualikan'];

    /**
     * What the TPC unit records while reviewing a new application.
     *
     * @var array<string, string>
     */
    public const REVIEW_FIELDS = [
        'vor_received_on' => 'Tarikh VOR diterima',
        'vot_received_on' => 'Tarikh VOT diterima',
        'good_standing_received_on' => 'Tarikh Good Standing diterima',
        'exam_outcome' => 'Peperiksaan LJM',
        'exam_passed_on' => 'Tarikh lulus peperiksaan',
        'exam_exemption_reason' => 'Sebab dikecualikan',
    ];

    /**
     * What the home board has to confirm. The ministry's elective flow only asks for the registration and the training.
     *
     * @return array<string, string>
     */
    public static function reviewAttachmentsFor(string $type): array
    {
        return $type === 'ET' ? array_diff_key(self::REVIEW_ATTACHMENTS, ['good_standing' => true]) : self::REVIEW_ATTACHMENTS;
    }

    /**
     * An elective nurse does not sit the board's examination.
     *
     * @return array<string, string>
     */
    public static function reviewFieldsFor(string $type): array
    {
        return $type === 'ET'
            ? array_intersect_key(self::REVIEW_FIELDS, ['vor_received_on' => true, 'vot_received_on' => true])
            : self::REVIEW_FIELDS;
    }

    /**
     * @return list<string>
     */
    public static function fieldsFor(string $type): array
    {
        return match ($type) {
            'RT' => self::RENEWAL_FIELDS,
            'ET' => array_keys(self::FIELDS),
            default => array_values(array_diff(array_keys(self::FIELDS), self::PLACEMENT_FIELDS)),
        };
    }

    /**
     * The same fields grouped as they are shown.
     *
     * @return array<string, list<string>>
     */
    public static function sectionsFor(string $type): array
    {
        return array_filter(array_map(
            fn (array $fields): array => array_values(array_intersect($fields, self::fieldsFor($type))),
            self::SECTIONS,
        ));
    }

    /**
     * @return list<string>
     */
    public static function requiredAttachments(TpcCertificateApplication $application): array
    {
        if ($application->type === 'RT') {
            return [
                'gambar', 'pasport', 'surat_tawaran', 'visa', 'laporan_prestasi',
                ...($application->usesLegacyCertificate() ? ['kad_lama'] : []),
            ];
        }

        return [
            'gambar', 'pasport', 'sijil_lahir', 'cv', 'sijil_pendidikan', 'sijil_latihan', 'transkrip', 'sijil_pendaftaran', 'lesen_amalan', 'testimoni',
            ...match (true) {
                $application->isElective() => ['surat_tawaran_elektif'],
                $application->quota_form === 'GLO-2' => ['sijil_mengajar'],
                default => [],
            },
        ];
    }

    /**
     * @return list<string>
     */
    public static function optionalAttachments(TpcCertificateApplication $application): array
    {
        return $application->type === 'RT' ? [] : ['kursus_tambahan', 'sijil_nikah'];
    }
}
