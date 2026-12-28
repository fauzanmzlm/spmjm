<?php

namespace Tests\Unit;

use App\Support\Tpc\QuotaRatio;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class QuotaRatioTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string, 2: array<string, mixed>, 3: int, 4: int, 5: int, 6: int, 7: int, 8: int}>
     */
    public static function applications(): array
    {
        return [
            // form, type, form data, requested, base quota, local, limit, projected, excess
            'NK dalam had' => ['GLO-1', 'NK', self::glo1(90, 45), 10, 0, 90, 60, 55, 0],
            'NK melebihi had' => ['GLO-1', 'NK', self::glo1(90, 45), 20, 0, 90, 60, 65, 5],
            'RK hanya bilangan dipohon' => ['GLO-1', 'RK', self::glo1(90, 45), 50, 10, 90, 60, 50, 0],
            'AK kuota semasa dan dipohon' => ['GLO-1', 'AK', self::glo1(90, 45), 5, 10, 90, 60, 15, 0],
            'had dibundarkan ke bawah' => ['GLO-1', 'NK', self::glo1(10, 0), 6, 0, 10, 6, 6, 0],
            'GLO-2 tolak pengajar asing' => ['GLO-2', 'NK', self::glo2(12, 3), 3, 0, 9, 6, 6, 0],
            'GLO-2 pengajar asing melebihi senarai' => ['GLO-2', 'NK', self::glo2(2, 5), 1, 0, 0, 0, 6, 6],
            'borang kosong' => ['GLO-1', 'NK', [], 0, 0, 0, 0, 0, 0],
        ];
    }

    /**
     * @param  array<string, mixed>  $formData
     */
    #[DataProvider('applications')]
    public function test_ratio_follows_the_form_and_application_type(
        string $form,
        string $type,
        array $formData,
        int $requested,
        int $baseQuota,
        int $local,
        int $limit,
        int $projected,
        int $excess,
    ): void {
        $ratio = QuotaRatio::of($form, $type, $formData, $requested, $baseQuota);

        $this->assertSame([$local, $limit, $projected, $excess], [$ratio->local, $ratio->limit, $ratio->projected, $ratio->excess()]);
        $this->assertSame($excess === 0, $ratio->isWithinLimit());
    }

    public function test_blank_text_and_negative_figures_count_as_zero(): void
    {
        $ratio = QuotaRatio::of('GLO-1', 'NK', [
            'asing_sedia_ada' => 'tiada',
            'disiplin' => [
                ['kod' => 'wad_am', 'sedia_ada_malaysia' => ''],
                ['kod' => 'icu', 'sedia_ada_malaysia' => '-5'],
                ['kod' => 'perubatan', 'sedia_ada_malaysia' => '30'],
            ],
        ], 0, 0);

        $this->assertSame([30, 20, 0], [$ratio->local, $ratio->limit, $ratio->projected]);
    }

    public function test_empty_teacher_rows_are_not_counted(): void
    {
        $formData = self::glo2(9, 0);
        $formData['tenaga_separuh_masa'] = [...$formData['tenaga_separuh_masa'], ['nama' => null], ['nama' => '  ']];

        $this->assertSame(9, QuotaRatio::of('GLO-2', 'NK', $formData, 1, 0)->local);
    }

    /**
     * @return array<string, mixed>
     */
    private static function glo1(int $local, int $foreign): array
    {
        return [
            'asing_sedia_ada' => $foreign,
            'disiplin' => [
                ['kod' => 'wad_am', 'sedia_ada_malaysia' => (string) ($local - 5)],
                ['kod' => 'icu', 'sedia_ada_malaysia' => 5],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function glo2(int $rows, int $foreign): array
    {
        $names = array_map(fn (int $number): array => ['nama' => "Pengajar {$number}"], range(1, $rows));

        return [
            'asing_sedia_ada' => $foreign,
            'tenaga_tetap' => array_slice($names, 0, 1),
            'tenaga_separuh_masa' => array_slice($names, 1, 1),
            'instruktor_klinikal' => array_slice($names, 2),
            'bukan_kejururawatan' => [['nama' => 'Pengajar Bahasa']],
        ];
    }
}
