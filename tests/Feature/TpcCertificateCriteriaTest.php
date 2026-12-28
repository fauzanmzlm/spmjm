<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\TpcCertificate;
use App\Models\TpcCertificateApplication;
use App\Models\TpcNurse;
use App\Support\Tpc\CertificateCriteria;
use App\Support\Tpc\CertificatePeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TpcCertificateCriteriaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2027-01-04 09:00:00');
    }

    /**
     * @return array<string, array{0: string, 1: array<string, mixed>, 2: list<string>}>
     */
    public static function applicants(): array
    {
        $born = fn (int $age): string => (2027 - $age).'-01-04';

        return [
            'klinikal 26 tahun' => ['GLO-1', ['tarikh_lahir' => $born(26)], ['Umur 26 tahun. Kriteria: 27 hingga 55 tahun.']],
            'klinikal 27 tahun' => ['GLO-1', ['tarikh_lahir' => $born(27)], []],
            'klinikal 55 tahun' => ['GLO-1', ['tarikh_lahir' => $born(55)], []],
            'klinikal 56 tahun' => ['GLO-1', ['tarikh_lahir' => $born(56)], ['Umur 56 tahun. Kriteria: 27 hingga 55 tahun.']],
            'pendidikan 60 tahun' => ['GLO-2', ['tarikh_lahir' => $born(60)], []],
            'pendidikan 61 tahun' => ['GLO-2', ['tarikh_lahir' => $born(61)], ['Umur 61 tahun. Kriteria: 27 hingga 60 tahun.']],
            'klinikal pengalaman 2 tahun' => ['GLO-1', ['pengalaman_tahun' => 2], ['Pengalaman klinikal 2 tahun. Kriteria: sekurang-kurangnya 3 tahun.']],
            'klinikal pengalaman 3 tahun' => ['GLO-1', ['pengalaman_tahun' => 3], []],
            'pendidikan pengalaman 4 tahun' => ['GLO-2', ['pengalaman_tahun' => 4], ['Pengalaman klinikal 4 tahun. Kriteria: sekurang-kurangnya 5 tahun.']],
            'pendidikan pengalaman 5 tahun' => ['GLO-2', ['pengalaman_tahun' => 5], []],
            'tiada pos basik' => ['GLO-1', ['pos_basik' => ' '], ['Tiada kursus pos basik. Kriteria: perlu ada.']],
        ];
    }

    /**
     * @param  array<string, mixed>  $formData
     * @param  list<string>  $warnings
     */
    #[DataProvider('applicants')]
    public function test_criteria_warnings(string $form, array $formData, array $warnings): void
    {
        $factory = TpcCertificateApplication::factory();
        $application = ($form === 'GLO-2' ? $factory->college() : $factory)->ready($formData)->create();

        $this->assertSame($warnings, CertificateCriteria::warnings($application));
    }

    public function test_service_beyond_five_years_is_flagged_by_the_end_of_the_new_certificate(): void
    {
        $nurse = TpcNurse::factory()->create(['first_certified_on' => '2023-02-01']);
        $hospital = Facility::factory()->privateHospital()->create();
        TpcCertificate::factory()->for($hospital)->for($nurse, 'nurse')->startingOn('2026-02-01')->create();
        $renewal = TpcCertificateApplication::factory()->for($hospital)->renewal($nurse)->ready()->create();

        $this->assertSame([], CertificateCriteria::warnings($renewal), 'tamat 31/01/2028, tepat 5 tahun');

        $nurse->update(['first_certified_on' => '2023-01-31']);
        $this->assertSame(['Tempoh berkhidmat akan melebihi 5 tahun. TPC pertama pada 31/01/2023.'], CertificateCriteria::warnings($renewal->fresh()));

        $legacy = TpcCertificateApplication::factory()->renewal()->ready()->create(['legacy_first_certified_on' => '2020-01-01']);
        $this->assertSame(['Tempoh berkhidmat akan melebihi 5 tahun. TPC pertama pada 01/01/2020.'], CertificateCriteria::warnings($legacy));
    }

    public function test_a_holder_with_the_same_name_and_birth_date_is_flagged(): void
    {
        TpcNurse::factory()->create(['tpc_no' => 'T0007', 'name' => 'MARIA  SANTOS', 'birth_date' => '1992-03-10']);
        TpcNurse::factory()->create(['tpc_no' => 'T0008', 'name' => 'Maria Santos', 'birth_date' => '1992-03-11']);
        $application = TpcCertificateApplication::factory()->ready(['nama' => 'Maria Santos'])->create();

        $this->assertSame(['Nama dan tarikh lahir sama dengan pemegang T0007. Pastikan ini bukan orang yang sama dengan pasport baharu.'], CertificateCriteria::warnings($application));
    }

    /**
     * @return array<string, array{0: string, 1: string|null, 2: string, 3: string, 4: string}>
     */
    public static function periods(): array
    {
        return [
            'NT' => ['NT', null, '2026-12-15', '2026-12-15', '2027-12-14'],
            'RT sebelum tamat' => ['RT', '2027-12-14', '2027-10-01', '2027-12-15', '2028-12-14'],
            'RT pada hari akhir' => ['RT', '2027-12-14', '2027-12-14', '2027-12-15', '2028-12-14'],
            'RT selepas tamat' => ['RT', '2027-12-14', '2028-01-10', '2028-01-10', '2029-01-09'],
            'mula 29 Februari' => ['NT', null, '2028-02-29', '2028-02-29', '2029-02-27'],
        ];
    }

    #[DataProvider('periods')]
    public function test_certificate_period(string $type, ?string $previousEnd, string $approvedOn, string $startsOn, string $expiresOn): void
    {
        $hospital = Facility::factory()->privateHospital()->create();
        $nurse = TpcNurse::factory()->create();
        $factory = TpcCertificateApplication::factory()->for($hospital);
        $applications = [$factory->create()];

        if ($type === 'RT') {
            TpcCertificate::factory()->for($hospital)->for($nurse, 'nurse')->create(['starts_on' => '2026-12-15', 'expires_on' => $previousEnd]);
            $applications = [$factory->renewal($nurse)->create(), $factory->renewal()->create(['legacy_expires_on' => $previousEnd])];
        }

        foreach ($applications as $application) {
            $this->assertSame(
                [$startsOn, $expiresOn],
                array_map(fn (Carbon $date): string => $date->toDateString(), CertificatePeriod::for($application, Carbon::parse("{$approvedOn} 16:45:00"))),
            );
        }
    }
}
