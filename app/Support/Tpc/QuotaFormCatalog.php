<?php

namespace App\Support\Tpc;

/**
 * Fields, lists and attachments of the two quota forms: GLO-1 for employers and GLO-2 for institutions.
 */
class QuotaFormCatalog
{
    /**
     * Single-value fields of each form, in the order they are filled in.
     *
     * @var array<string, array<string, string>>
     */
    public const DETAILS = [
        'GLO-1' => [
            'nama' => 'Nama hospital',
            'alamat' => 'Alamat',
            'telefon' => 'No. telefon',
            'faks' => 'No. faks',
            'lesen_no' => 'No. lesen terkini',
            'lesen_tarikh' => 'Tarikh lesen',
            'katil_diluluskan' => 'Katil diluluskan',
            'katil_beroperasi' => 'Katil beroperasi',
            'bor' => 'Bed Occupancy Rate (%)',
            'asing_sedia_ada' => 'Jururawat asing sedia ada',
        ],
        'GLO-2' => [
            'nama' => 'Nama institusi',
            'alamat' => 'Alamat',
            'telefon' => 'No. telefon',
            'faks' => 'No. faks',
            'nama_kolej' => 'Nama kolej',
            'nama_program' => 'Nama program',
            'asing_sedia_ada' => 'Pengajar asing sedia ada',
        ],
    ];

    /**
     * @var array<string, string>
     */
    public const DISCIPLINES = [
        'wad_am' => 'Wad Am',
        'perubatan' => 'Perubatan',
        'pembedahan' => 'Pembedahan',
        'ginekologi' => 'Ginekologi',
        'pediatrik' => 'Pediatrik',
        'ortopedik' => 'Ortopedik',
        'nefrologi' => 'Nefrologi',
        'icu' => 'ICU',
        'dewan_bedah' => 'Dewan Bedah',
        'kecemasan' => 'Kecemasan',
    ];

    /**
     * @var array<string, string>
     */
    public const DISCIPLINE_COLUMNS = [
        'katil_diluluskan' => 'Katil diluluskan',
        'katil_beroperasi' => 'Katil beroperasi',
        'perlu_ada' => 'Jururawat perlu ada',
        'sedia_ada_malaysia' => 'Sedia ada: Malaysia',
        'sedia_ada_asing' => 'Sedia ada: asing',
        'tambahan_katil' => 'Tambahan katil',
        'dikehendaki_malaysia' => 'Dikehendaki: Malaysia',
        'dikehendaki_asing' => 'Dikehendaki: asing',
    ];

    /**
     * @var array<string, string>
     */
    public const FOREIGN_NURSE_COLUMNS = [
        'nama' => 'Nama',
        'pasport' => 'No. pasport',
        'warganegara' => 'Warganegara',
        'tpc_no' => 'No. TPC',
    ];

    /**
     * The GLO-2 lists of nursing teachers. Together they are the institution's nursing staff in the 60:40 ratio.
     *
     * @var array<string, string>
     */
    public const TEACHER_LISTS = [
        'tenaga_tetap' => 'Tenaga akademik kejururawatan tetap',
        'tenaga_separuh_masa' => 'Tenaga akademik kejururawatan separuh masa / kontrak',
        'instruktor_klinikal' => 'Instruktor Klinikal',
    ];

    /**
     * @var array<string, string>
     */
    public const TEACHER_COLUMNS = [
        'nama' => 'Nama',
        'no_kp' => 'No. KP',
        'apc_tahun' => 'Tahun APC',
        'jawatan' => 'Jawatan',
        'kelulusan' => 'Kelulusan profesional',
        'tempoh_lulus' => 'Tempoh kursus kelulusan',
        'tarikh_lulus' => 'Tarikh lulus',
        'tempoh_mengajar' => 'Tempoh pengalaman mengajar',
        'tm_jenis' => 'Teaching Methodology',
        'tm_tempoh' => 'Tempoh kursus Teaching Methodology',
    ];

    /**
     * @var array<string, string>
     */
    public const TEACHING_METHODOLOGIES = [
        'sijil' => 'Sijil',
        'diploma' => 'Diploma',
        'structured_module' => 'Structured Module',
    ];

    /**
     * @var array<string, string>
     */
    public const OTHER_TEACHER_COLUMNS = [
        'nama' => 'Nama',
        'no_kp' => 'No. KP',
        'subjek' => 'Subjek',
        'kelulusan' => 'Kelulusan profesional',
    ];

    /**
     * @var array<string, string>
     */
    public const ATTACHMENTS = [
        'lesen' => 'Salinan lesen / sijil KPJKS',
        'iklan' => 'Salinan iklan jawatan',
        'laporan_iklan' => 'Maklum balas dan laporan iklan',
        'senarai_tempatan' => 'Senarai nama jururawat tempatan dan salinan APC terkini',
        'teaching_methodology' => 'Teaching Methodology Instruktor Klinikal',
        'teaching_permit' => 'Teaching Permit Instruktor Klinikal',
        'surat_rasmi' => 'Surat rasmi permohonan',
        'surat_terdahulu' => 'Surat kelulusan terdahulu',
    ];

    /**
     * Attachments that must be present, in form order. The previous letter is asked for only when the quota it approved
     * is not in this system.
     *
     * @return list<string>
     */
    public static function requiredAttachments(string $form, string $type, bool $usesLegacyQuota): array
    {
        $required = $form === 'GLO-2'
            ? ['iklan', 'laporan_iklan', 'senarai_tempatan', 'teaching_methodology', 'teaching_permit', 'surat_rasmi']
            : ['lesen', 'iklan', 'laporan_iklan', 'senarai_tempatan', 'surat_rasmi'];

        if ($type !== 'NK' && $usesLegacyQuota) {
            $required[] = 'surat_terdahulu';
        }

        return $required;
    }
}
