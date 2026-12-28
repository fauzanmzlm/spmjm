<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\TpcCertificate;
use App\Models\TpcCertificateApplication;
use App\Models\TpcNurse;
use App\Models\TpcQuota;
use App\Models\User;
use App\Support\Tpc\CertificateEligibility;
use App\Support\Tpc\CertificateWorkflow;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TpcCertificateEligibilityTest extends TestCase
{
    use RefreshDatabase;

    private const HELD_ELSEWHERE = 'Jururawat ini masih ada sijil TPC aktif atau permohonan yang sedang berjalan.';

    private Facility $hospital;

    private Facility $otherHospital;

    private User $applicant;

    private TpcQuota $quota;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2027-01-04 09:00:00');

        $this->hospital = Facility::factory()->privateHospital()->create();
        $this->otherHospital = Facility::factory()->privateHospital()->create(['name' => 'Hospital Lain']);
        $this->applicant = User::factory()->facilityUser($this->hospital)->create();
        $this->quota = TpcQuota::factory()->for($this->hospital)->create(['count' => 10]);
        TpcQuota::factory()->for($this->otherHospital)->create(['count' => 10]);
    }

    public function test_facility_needs_a_running_quota_with_a_free_place(): void
    {
        $this->assertNull(CertificateEligibility::facilityBlock($this->hospital, 'NT'));
        $this->assertSame('Fasiliti ini tidak layak memohon TPC.', CertificateEligibility::facilityBlock(null, 'NT'));
        $this->assertSame('Fasiliti ini tidak layak memohon TPC.', CertificateEligibility::facilityBlock(Facility::factory()->create(), 'NT'));

        $this->quota->update(['count' => 1]);
        TpcCertificate::factory()->for($this->hospital)->create();
        $this->assertSame('Kuota penuh: 1 daripada 1 digunakan. Mohon Penambahan Kuota dahulu.', CertificateEligibility::facilityBlock($this->hospital, 'NT'));
        $this->assertNull(CertificateEligibility::facilityBlock($this->hospital, 'RT'));

        $this->quota->update(['expires_on' => '2027-01-03']);
        foreach (['NT', 'RT'] as $type) {
            $this->assertSame('Tiada kuota JTWA aktif. Mohon kuota dahulu.', CertificateEligibility::facilityBlock($this->hospital, $type));
        }
    }

    /**
     * @return array<string, array{0: Closure(self, TpcNurse): mixed, 1: string|null}>
     */
    public static function renewals(): array
    {
        return [
            'empat bulan sebelum tamat' => [fn (self $test, TpcNurse $nurse) => $test->certify($nurse, $test->hospital, '2026-05-05'), null],
            'sudah lama tamat' => [fn (self $test, TpcNurse $nurse) => $test->certify($nurse, $test->hospital, '2024-01-01'), null],
            'terlalu awal' => [fn (self $test, TpcNurse $nurse) => $test->certify($nurse, $test->hospital, '2026-12-15'), 'Pembaharuan dibuka pada 14/08/2027, 4 bulan sebelum sijil tamat.'],
            'sudah diperbaharui' => [function (self $test, TpcNurse $nurse): void {
                $test->certify($nurse, $test->hospital, '2026-01-10');
                $test->certify($nurse, $test->hospital, '2027-01-10');
            }, 'Pembaharuan dibuka pada 09/09/2027, 4 bulan sebelum sijil tamat.'],
            'dibatalkan' => [fn (self $test, TpcNurse $nurse) => $test->certify($nurse, $test->hospital, '2026-03-01')->update(['cancelled_on' => '2027-01-02']), 'Sijil jururawat ini telah dibatalkan. Gunakan Pendaftaran Baharu TPC.'],
            'sijil seterusnya dibatalkan, sijil semasa masih sah' => [function (self $test, TpcNurse $nurse): void {
                $test->certify($nurse, $test->hospital, '2026-02-10');
                $test->certify($nurse, $test->hospital, '2027-02-10')->update(['cancelled_on' => '2027-01-02']);
            }, null],
            'didaftarkan semula selepas pembaharuan dibatalkan' => [function (self $test, TpcNurse $nurse): void {
                $test->certify($nurse, $test->hospital, '2025-04-01')->update(['cancelled_on' => '2026-02-01']);
                $test->certify($nurse, $test->hospital, '2026-04-01')->update(['cancelled_on' => '2026-02-01']);
                $test->certify($nurse, $test->hospital, '2026-02-10');
            }, null],
            'pembaharuan dibatalkan selepas sijil asal tamat' => [function (self $test, TpcNurse $nurse): void {
                $test->certify($nurse, $test->hospital, '2025-06-01');
                $test->certify($nurse, $test->hospital, '2026-06-01')->update(['cancelled_on' => '2026-08-01']);
            }, 'Sijil jururawat ini telah dibatalkan. Gunakan Pendaftaran Baharu TPC.'],
            'tiada sijil di sini' => [fn (self $test, TpcNurse $nurse) => $test->certify($nurse, $test->otherHospital, '2024-01-01'), 'Jururawat ini tiada sijil di fasiliti ini. Gunakan Pendaftaran Baharu TPC.'],
            'sudah berpindah' => [function (self $test, TpcNurse $nurse): void {
                $test->certify($nurse, $test->hospital, '2025-06-01');
                $test->certify($nurse, $test->otherHospital, '2026-08-01');
            }, self::HELD_ELSEWHERE],
            'pembaharuan sedang berjalan' => [function (self $test, TpcNurse $nurse): void {
                $test->certify($nurse, $test->hospital, '2026-03-01');
                TpcCertificateApplication::factory()->for($test->hospital)->renewal($nurse)->withStatus('menunggu_semakan')->create();
            }, self::HELD_ELSEWHERE],
        ];
    }

    #[DataProvider('renewals')]
    public function test_when_a_nurse_can_be_renewed(Closure $arrange, ?string $reason): void
    {
        $nurse = TpcNurse::factory()->create();
        $arrange($this, $nurse);

        $this->assertSame($reason, CertificateEligibility::renewalBlock($this->hospital, $nurse));
        $this->assertSame($reason === null ? [$nurse->id] : [], CertificateEligibility::renewableNurses($this->hospital)->pluck('id')->all());
    }

    /**
     * @return array<string, array{0: Closure(self): TpcCertificateApplication, 1: string|null}>
     */
    public static function submissions(): array
    {
        $nurse = fn (): TpcNurse => TpcNurse::factory()->create(['passport_no' => 'P1234567A', 'tpc_no' => 'T7001']);
        $form = ['pasport' => 'p 1234-567a'];

        return [
            'pasport ditaip berlainan, sijil di hospital lain' => [function (self $test) use ($nurse, $form): TpcCertificateApplication {
                $test->certify($nurse(), $test->otherHospital, '2026-06-01');

                return $test->draft($form);
            }, self::HELD_ELSEWHERE],
            'permohonan berjalan di hospital lain' => [function (self $test) use ($form): TpcCertificateApplication {
                TpcCertificateApplication::factory()->for($test->otherHospital)->withStatus('menunggu_bayaran_proses')->create(['passport_no' => 'P1234567A']);

                return $test->draft($form);
            }, self::HELD_ELSEWHERE],
            'pasport sama, warganegara lain' => [function (self $test) use ($nurse, $form): TpcCertificateApplication {
                $test->certify($nurse(), $test->otherHospital, '2026-06-01');

                return $test->draft([...$form, 'warganegara' => 'India']);
            }, null],
            'draf hospital lain tidak menghalang' => [function (self $test) use ($form): TpcCertificateApplication {
                TpcCertificateApplication::factory()->for($test->otherHospital)->create(['passport_no' => 'P1234567A']);

                return $test->draft($form);
            }, null],
            'baharu, sijil masih aktif di sini' => [function (self $test) use ($nurse, $form): TpcCertificateApplication {
                $test->certify($nurse(), $test->hospital, '2026-06-01');

                return $test->draft($form);
            }, 'Jururawat ini sudah ada sijil di fasiliti ini. Gunakan Pembaharuan TPC.'],
            'baharu, sijil di hospital lain sudah dibatalkan' => [function (self $test) use ($nurse, $form): TpcCertificateApplication {
                $test->certify($nurse(), $test->otherHospital, '2026-06-01')->update(['cancelled_on' => '2026-12-31']);

                return $test->draft($form);
            }, null],
            'pembaharuan dengan pasport orang lain' => [function (self $test) use ($nurse, $form): TpcCertificateApplication {
                $nurse();
                $renewing = TpcNurse::factory()->create();
                $test->certify($renewing, $test->hospital, '2026-03-01');

                return TpcCertificateApplication::factory()->for($test->hospital)->renewal($renewing)->ready($form)->create();
            }, 'No. pasport ini sudah direkod untuk jururawat lain.'],
            'sijil lama, jururawat sudah direkod' => [function (self $test) use ($nurse, $form): TpcCertificateApplication {
                $nurse();

                return $test->legacyRenewal($form);
            }, 'Jururawat atau no. TPC ini sudah ada dalam sistem. Jika tiada sijil untuk diperbaharui, gunakan Pendaftaran Baharu TPC.'],
            'sijil lama, no. TPC sudah direkod' => [function (self $test) use ($nurse): TpcCertificateApplication {
                $nurse();

                return $test->legacyRenewal([], ['legacy_tpc_no' => 'T7001']);
            }, 'Jururawat atau no. TPC ini sudah ada dalam sistem. Jika tiada sijil untuk diperbaharui, gunakan Pendaftaran Baharu TPC.'],
            'sijil lama, no. TPC dalam permohonan lain' => [function (self $test): TpcCertificateApplication {
                TpcCertificateApplication::factory()->for($test->otherHospital)->renewal()->withStatus('menunggu_semakan')->create();

                return $test->legacyRenewal([]);
            }, 'Jururawat atau no. TPC ini sudah ada dalam sistem. Jika tiada sijil untuk diperbaharui, gunakan Pendaftaran Baharu TPC.'],
            'sijil lama terlalu awal' => [
                fn (self $test): TpcCertificateApplication => $test->legacyRenewal([], ['legacy_expires_on' => '2027-12-14']),
                'Pembaharuan dibuka pada 14/08/2027, 4 bulan sebelum sijil tamat.',
            ],
            'sijil lama' => [fn (self $test): TpcCertificateApplication => $test->legacyRenewal([]), null],
        ];
    }

    #[DataProvider('submissions')]
    public function test_who_can_be_applied_for(Closure $arrange, ?string $reason): void
    {
        $application = $arrange($this);

        try {
            CertificateWorkflow::submit($this->applicant, $application);
            $this->assertNull($reason, 'Permohonan sepatutnya disekat.');
        } catch (ValidationException $exception) {
            $this->assertSame(['kelayakan' => [$reason]], $exception->errors());
            $this->assertStringNotContainsString('Hospital Lain', $exception->getMessage());
        }

        $this->assertSame($reason === null ? 'menunggu_bayaran_proses' : 'draf', $application->fresh()->status);
    }

    /**
     * A renewal keeps the place it already has. Once the certificate has ended, or was never counted, it needs a new one.
     */
    public function test_expired_and_older_certificates_need_a_free_place_to_renew(): void
    {
        $running = TpcNurse::factory()->create();
        $expired = TpcNurse::factory()->create();
        $this->certify($running, $this->hospital, '2026-03-01');
        $this->certify($expired, $this->hospital, '2025-11-01');
        $this->quota->update(['count' => 1]);

        $full = 'Kuota penuh: 1 daripada 1 digunakan. Mohon Penambahan Kuota dahulu.';

        $this->assertSubmits(null, TpcCertificateApplication::factory()->for($this->hospital)->renewal($running)->ready()->create());
        $this->assertSubmits($full, TpcCertificateApplication::factory()->for($this->hospital)->renewal($expired)->ready()->create());
        $this->assertSubmits($full, $this->legacyRenewal([]));
        $this->assertSubmits($full, $this->draft([]));
    }

    public function test_drafts_do_not_hold_a_place_but_unpaid_submissions_do(): void
    {
        $this->quota->update(['count' => 1]);
        $first = $this->draft([]);
        $second = $this->draft([]);

        $this->assertSubmits(null, $first);
        $this->assertSubmits('Kuota penuh: 1 daripada 1 digunakan. Mohon Penambahan Kuota dahulu.', $second);

        CertificateWorkflow::reopen($this->applicant, $first);
        $this->assertSubmits(null, $second);
    }

    public function test_nurse_is_listed_from_the_very_day_the_renewal_opens(): void
    {
        $this->travelTo('2027-02-28 09:00:00');
        $nurse = TpcNurse::factory()->create();
        $this->certify($nurse, $this->hospital, '2026-07-01');

        $this->assertNull(CertificateEligibility::renewalBlock($this->hospital, $nurse));
        $this->assertSame([$nurse->id], CertificateEligibility::renewableNurses($this->hospital)->pluck('id')->all());
    }

    /**
     * Otherwise it would only come out at the registrar's approval, after both fees were paid.
     */
    public function test_new_passport_of_a_renewal_may_not_belong_to_a_running_application(): void
    {
        $nurse = TpcNurse::factory()->create();
        $this->certify($nurse, $this->hospital, '2026-03-01');
        TpcCertificateApplication::factory()->for($this->otherHospital)->withStatus('menunggu_semakan')->create(['passport_no' => 'P7654321Z']);

        $renewal = TpcCertificateApplication::factory()->for($this->hospital)->renewal($nurse)->ready(['pasport' => 'P7654321Z'])->create();

        $this->assertSubmits(self::HELD_ELSEWHERE, $renewal);
    }

    public function test_former_facility_does_not_see_contact_details_given_to_a_later_one(): void
    {
        $nurse = TpcNurse::factory()->create(['mailing_address' => 'Jalan Lain 9', 'phone' => '019-9999999', 'email' => 'lain@contoh.test']);
        $this->certify($nurse, $this->hospital, '2024-06-01');

        $own = CertificateWorkflow::start($this->applicant, 'RT', $nurse);
        $this->assertSame('Jalan Lain 9', $own->form_data['alamat_surat']);
        $own->delete();

        $this->certify($nurse, $this->otherHospital, '2025-12-01');
        $renewal = CertificateWorkflow::start($this->applicant, 'RT', $nurse);

        $this->assertSame([null, null, null], [$renewal->form_data['alamat_surat'] ?? null, $renewal->form_data['telefon'] ?? null, $renewal->form_data['emel'] ?? null]);
        $this->assertSame($nurse->name, $renewal->form_data['nama']);
    }

    /**
     * @param  array<string, mixed>  $formData
     */
    private function draft(array $formData): TpcCertificateApplication
    {
        return TpcCertificateApplication::factory()->for($this->hospital)->ready($formData)->create();
    }

    /**
     * @param  array<string, mixed>  $formData
     * @param  array<string, mixed>  $attributes
     */
    private function legacyRenewal(array $formData, array $attributes = []): TpcCertificateApplication
    {
        return TpcCertificateApplication::factory()->for($this->hospital)->renewal()->ready($formData)->create($attributes);
    }

    private function certify(TpcNurse $nurse, Facility $facility, string $startsOn): TpcCertificate
    {
        return TpcCertificate::factory()->for($facility)->for($nurse, 'nurse')->startingOn($startsOn)->create();
    }

    private function assertSubmits(?string $reason, TpcCertificateApplication $application): void
    {
        try {
            CertificateWorkflow::submit($this->applicant, $application);
            $this->assertNull($reason, 'Permohonan sepatutnya disekat.');
        } catch (ValidationException $exception) {
            $this->assertSame($reason, $exception->getMessage());
        }
    }
}
