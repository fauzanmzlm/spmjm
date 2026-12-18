<?php

namespace App\Support;

class RekodStatusKesihatan
{
    /**
     * @return list<string>
     */
    public static function gred(): array
    {
        return ['U2 (KUP/TBK1)', 'U5', 'U6 (KUP/TBK1)', 'U7', 'U7 (TBK2)', 'U9 (U42)'];
    }

    /**
     * @return list<string>
     */
    public static function jenisPendaftaran(): array
    {
        return ['Jururawat', 'Jururawat Masyarakat', 'Penolong Jururawat'];
    }

    /**
     * @return list<array<string, string>>
     */
    public static function cuti(): array
    {
        return [
            [
                'id' => 'cs-1',
                'nama' => 'Nur Aisyah Binti Rahman',
                'no_kp' => '900101-14-0001',
                'jenis' => 'Jururawat',
                'gred' => 'U5',
                'keterangan' => 'Demam dan jangkitan tekak. Cuti berehat di rumah.',
                'tempoh' => '5',
                'mula' => '02.11.2026',
                'tamat' => '06.11.2026',
            ],
            [
                'id' => 'cs-2',
                'nama' => 'Lim Wei Jian',
                'no_kp' => '880512-07-0002',
                'jenis' => 'Jururawat',
                'gred' => 'U6 (KUP/TBK1)',
                'keterangan' => 'Pembedahan kecil. Rehat selepas prosedur.',
                'tempoh' => '14',
                'mula' => '10.10.2026',
                'tamat' => '23.10.2026',
            ],
            [
                'id' => 'cs-3',
                'nama' => 'Siti Rahimah Binti Omar',
                'no_kp' => '920303-02-0003',
                'jenis' => 'Jururawat Masyarakat',
                'gred' => 'U7',
                'keterangan' => 'Migrain yang berulang. Pemerhatian di rumah.',
                'tempoh' => '3',
                'mula' => '01.12.2026',
                'tamat' => '03.12.2026',
            ],
        ];
    }

    /**
     * @return list<array<string, string>>
     */
    public static function meninggal(): array
    {
        return [
            [
                'id' => 'md-1',
                'nama' => 'Farah Nabila Binti Yusof',
                'no_kp' => '850707-03-0004',
                'jenis' => 'Jururawat',
                'gred' => 'U6 (KUP/TBK1)',
                'keterangan' => 'Meninggal dunia di hospital selepas sakit yang berpanjangan.',
                'tarikh' => '12.09.2026',
            ],
            [
                'id' => 'md-2',
                'nama' => 'Ahmad Firdaus Bin Ali',
                'no_kp' => '910818-08-0005',
                'jenis' => 'Penolong Jururawat',
                'gred' => 'U5',
                'keterangan' => 'Meninggal dunia di kediaman. Keluarga telah dimaklumkan.',
                'tarikh' => '28.10.2026',
            ],
            [
                'id' => 'md-3',
                'nama' => 'Kavitha A/P Rajan',
                'no_kp' => '870404-10-0006',
                'jenis' => 'Jururawat',
                'gred' => 'U9 (U42)',
                'keterangan' => 'Meninggal dunia selepas komplikasi penyakit kronik.',
                'tarikh' => '04.11.2026',
            ],
        ];
    }

    /**
     * @return array<string, string>|null
     */
    public static function cutiSatu(string $id): ?array
    {
        foreach (self::cuti() as $rekod) {
            if ($rekod['id'] === $id) {
                return $rekod;
            }
        }

        return null;
    }

    /**
     * @return array<string, string>|null
     */
    public static function meninggalSatu(string $id): ?array
    {
        foreach (self::meninggal() as $rekod) {
            if ($rekod['id'] === $id) {
                return $rekod;
            }
        }

        return null;
    }
}
