<?php

namespace Tests\Unit\Support;

use App\Support\Labels;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LabelsTitleCaseTest extends TestCase
{
    #[DataProvider('labelProvider')]
    public function test_returns_title_case_label_and_keeps_abbreviations(string $label, string $expected): void
    {
        $this->assertSame($expected, Labels::titleCase($label));
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function labelProvider(): array
    {
        return [
            'multi word malay label' => ['Tarikh lahir', 'Tarikh Lahir'],
            'staff number label' => ['No. staf', 'No. Staf'],
            'license abbreviations' => ['APC / TPC', 'APC / TPC'],
            'identity abbreviation with words' => ['No. KP / pasport', 'No. KP / Pasport'],
            'hyphenated email label' => ['E-mel', 'E-mel'],
            'parenthetical word' => ['Tempoh sah (bulan)', 'Tempoh Sah (Bulan)'],
            'training abbreviation' => ['CPD jam', 'CPD Jam'],
            'conjunction stays lowercase' => ['Peribadi dan kecemasan', 'Peribadi dan Kecemasan'],
            'alternative conjunction stays lowercase' => ['Dokumen atau lesen', 'Dokumen atau Lesen'],
            'preposition stays lowercase' => ['Naik Taraf JM ke JB', 'Naik Taraf JM ke JB'],
            'relative word stays lowercase' => ['Modul yang belum dibina', 'Modul yang Belum Dibina'],
            'small word at start is capitalized' => ['dan lain-lain', 'Dan Lain-lain'],
            'small word at end is capitalized' => ['lesen atau', 'Lesen Atau'],
            'negation stays title case' => ['Tidak lengkap', 'Tidak Lengkap'],
            'verb prefix is not a small word' => ['Dihantar', 'Dihantar'],
            'report heading keeps abbreviation and conjunction' => ['Pematuhan APC/TPC, CPD dan kelengkapan', 'Pematuhan APC/TPC, CPD dan Kelengkapan'],
        ];
    }
}
