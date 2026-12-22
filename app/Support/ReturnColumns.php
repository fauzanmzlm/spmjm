<?php

namespace App\Support;

use App\Models\EstablishmentLine;

/**
 * Column layout of each tabulated AHK return, shared by the Statistik page and the Excel export.
 *
 * Each method returns column groups: a group label (null for a stand-alone column) and its columns keyed by cell key.
 */
class ReturnColumns
{
    /**
     * @return list<array{label: string|null, columns: array<string, string>}>
     */
    public static function ahk1(): array
    {
        return [
            ['label' => 'Sebab', 'columns' => WorkforceMovementStatistics::AHK1_REASONS],
            ['label' => null, 'columns' => ['jumlah' => 'Jumlah']],
        ];
    }

    /**
     * @return list<array{label: string|null, columns: array<string, string>}>
     */
    public static function ahk2(): array
    {
        $sectors = ['pengurusan' => 'U', 'perubatan' => 'P', 'kesihatan_awam' => 'K', 'jumlah' => 'Jumlah'];
        $groups = [];

        foreach (['J' => 'Jawatan (J)', 'I' => 'Isi (I)', 'K' => 'Kosong (K)'] as $measure => $label) {
            $columns = [];

            foreach ($sectors as $sector => $name) {
                $columns["{$measure}_{$sector}"] = $name;
            }

            $groups[] = ['label' => $label, 'columns' => $columns];
        }

        return $groups;
    }

    /**
     * @return list<array{label: string|null, columns: array<string, string>}>
     */
    public static function ahk3(): array
    {
        $groups = [];

        foreach ([...EstablishmentLine::CATEGORIES, 'jumlah' => 'Jumlah'] as $category => $label) {
            $groups[] = ['label' => $label, 'columns' => ["{$category}_J" => 'J', "{$category}_I" => 'I', "{$category}_K" => 'K']];
        }

        return $groups;
    }

    /**
     * @return list<array{label: string|null, columns: array<string, string>}>
     */
    public static function ahk4(): array
    {
        $filled = [];

        foreach (EstablishmentStatistics::AHK4_GRADES as $code => $label) {
            $filled["I_{$code}"] = $label;
        }

        return [
            ['label' => 'Jawatan (J)', 'columns' => ['J_U42' => 'U42', 'J_U41' => 'U41', 'J_jumlah' => 'Jumlah']],
            ['label' => 'Isi (I)', 'columns' => [...$filled, 'I_jumlah' => 'Jumlah']],
            ['label' => 'Kosong (K)', 'columns' => ['K_U42' => 'U42', 'K_U41' => 'U41', 'K_jumlah' => 'Jumlah']],
        ];
    }

    /**
     * @return list<array{label: string|null, columns: array<string, string>}>
     */
    public static function ahk5(): array
    {
        $groups = [['label' => null, 'columns' => ['isian' => 'Isian']]];

        foreach (['P' => 'Perempuan', 'L' => 'Lelaki'] as $gender => $genderLabel) {
            $columns = [];

            foreach (array_keys(NursingStatistics::RACE_COLUMNS) as $race) {
                $columns["{$gender}_{$race}"] = $race;
            }

            $groups[] = ['label' => "{$genderLabel} · bangsa", 'columns' => [...$columns, "{$gender}_bangsa" => 'Jumlah']];
        }

        foreach (['P' => 'Perempuan', 'L' => 'Lelaki'] as $gender => $genderLabel) {
            $columns = [];

            foreach (array_keys(NursingStatistics::AGE_BANDS) as $band) {
                $columns["{$gender}_{$band}"] = $band;
            }

            $groups[] = ['label' => "{$genderLabel} · umur", 'columns' => [...$columns, "{$gender}_umur" => 'Jumlah']];
        }

        return $groups;
    }

    /**
     * @param  array<int|string, string>  $specializations  Specialisation names keyed by ID, as returned with AHK 7.
     * @return list<array{label: string|null, columns: array<string, string>}>
     */
    public static function ahk7(array $specializations): array
    {
        $columns = [];

        foreach ($specializations as $id => $name) {
            $columns["s{$id}"] = $name;
        }

        return [
            ['label' => null, 'columns' => ['isian' => 'Jumlah pengisian']],
            ['label' => 'Pengkhususan (Pos Basik)', 'columns' => $columns],
        ];
    }

    /**
     * @return list<array{label: string|null, columns: array<string, string>}>
     */
    public static function ahk13(): array
    {
        $sectors = ['pengurusan' => 'JKN', 'perubatan' => 'Perubatan', 'kesihatan_awam' => 'Kesihatan Awam', 'jumlah' => 'Jumlah'];
        $groups = [];

        foreach (NursingStatistics::DEGREE_LEVELS as $level => $label) {
            $columns = [];

            foreach ($sectors as $sector => $name) {
                $columns["{$level}_{$sector}"] = $name;
            }

            $groups[] = ['label' => $label, 'columns' => $columns];
        }

        return $groups;
    }
}
