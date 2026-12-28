<?php

namespace Tests\Feature;

use App\Filament\Resources\TpcQuotaApplications\Pages\ListTpcQuotaApplications;
use App\Models\AuditLog;
use App\Models\Facility;
use App\Models\TpcCertificateApplication;
use App\Models\TpcQuota;
use App\Models\TpcQuotaApplication;
use App\Models\User;
use App\Support\Tpc\LegacyQuota;
use App\Support\Tpc\QuotaEligibility;
use Closure;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class TpcLegacyQuotaTest extends TestCase
{
    use RefreshDatabase;

    private Facility $hospital;

    private User $unitTpc;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2027-01-04 09:00:00');
        config(['livewire.temporary_file_upload.cleanup' => false]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->hospital = Facility::factory()->privateHospital()->create(['name' => 'Hospital Seri Damai']);
        $this->unitTpc = User::factory()->unitTpc()->create();
    }

    public function test_unit_tpc_registers_a_quota_approved_before_the_system(): void
    {
        $quota = LegacyQuota::register($this->unitTpc, $this->details());

        $this->assertTrue(TpcQuota::currentFor($this->hospital->id)->is($quota));
        $this->assertTrue($quota->is_legacy);
        $this->assertNull($quota->starts_on);
        $this->assertSame([12, 'KKM/TPC/2025/88', $this->unitTpc->id], [$quota->count, $quota->letter_no, $quota->registered_by]);
        $this->assertSame(1, AuditLog::query()->where('target_type', TpcQuota::class)->where('target_id', $quota->id)->where('action', 'create')->count());
    }

    public function test_registered_quota_opens_renewal_and_addition_but_not_a_new_quota(): void
    {
        LegacyQuota::register($this->unitTpc, $this->details());

        $this->assertStringStartsWith('Kuota semasa sah hingga 30/06/2028', QuotaEligibility::blockReason($this->hospital, 'NK'));
        $this->assertNull(QuotaEligibility::blockReason($this->hospital, 'RK'));
        $this->assertNull(QuotaEligibility::blockReason($this->hospital, 'AK'));
        $this->assertFalse(QuotaEligibility::usesLegacyQuota($this->hospital, 'RK'));
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidDetails(): array
    {
        return [
            'tiada no. surat' => [['letter_no' => ' '], 'letter_no'],
            'bilangan sifar' => [['count' => 0], 'count'],
            'sudah tamat' => [['expires_on' => '2027-01-03'], 'expires_on'],
            'tahun tersilap taip' => [['expires_on' => '2207-06-30'], 'expires_on'],
            'tiada salinan surat' => [['letter_path' => null], 'letter_path'],
            'fail di luar folder kuota lama' => [['letter_path' => 'tpc/kuota/9/surat-keputusan.pdf'], 'letter_path'],
            'fail melalui folder lain' => [['letter_path' => 'tpc/kuota-lama/../kuota/9/surat.pdf'], 'letter_path'],
        ];
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    #[DataProvider('invalidDetails')]
    public function test_registration_is_refused(array $changes, string $field): void
    {
        $this->assertRefused([...$this->details(), ...$changes], $field);
    }

    public function test_facility_that_has_a_quota_or_cannot_apply_is_refused(): void
    {
        $this->assertRefused([...$this->details(), 'facility_id' => Facility::factory()->create()->id], 'facility_id');

        TpcQuota::factory()->for($this->hospital)->expiringOn('2026-12-31')->create();
        $this->assertRefused($this->details(), 'facility_id', expectedCount: 1);
    }

    public function test_only_unit_tpc_may_register(): void
    {
        foreach ([User::factory()->facilityUser($this->hospital)->create(), User::factory()->registrar()->create(), User::factory()->create(['role' => 'admin'])] as $user) {
            try {
                LegacyQuota::register($user, $this->details());
                $this->fail("{$user->role} registered a quota.");
            } catch (HttpException $exception) {
                $this->assertSame(403, $exception->getStatusCode());
            }

            Livewire::actingAs($user)->test(ListTpcQuotaApplications::class)->assertActionHidden('daftarKuotaLama');
        }
    }

    public function test_quota_is_registered_from_the_list_page(): void
    {
        TpcQuota::factory()->create();
        Facility::factory()->create();

        Livewire::actingAs($this->unitTpc)->test(ListTpcQuotaApplications::class)
            ->mountAction('daftarKuotaLama')
            ->assertFormFieldExists('facility_id', fn (Select $field): bool => $field->getOptions() === [$this->hospital->id => 'Hospital Seri Damai'])
            ->setActionData([
                ...$this->details(),
                'letter_path' => [UploadedFile::fake()->create('surat.pdf', 20, 'application/pdf')],
            ])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified('Kuota lama direkod');

        $quota = TpcQuota::currentFor($this->hospital->id);
        Storage::disk('local')->assertExists($quota->letter_path);
    }

    public function test_mistake_in_a_registered_quota_can_be_corrected(): void
    {
        $quota = LegacyQuota::register($this->unitTpc, [...$this->details(), 'count' => 120]);

        LegacyQuota::correct($this->unitTpc, $quota, ['letter_no' => 'KKM/TPC/2025/88', 'count' => 12, 'expires_on' => '2028-12-31', 'letter_path' => null]);

        $this->assertSame([12, '2028-12-31', 'tpc/kuota-lama/surat.pdf'], [$quota->count, $quota->expires_on->toDateString(), $quota->letter_path]);
        $log = AuditLog::query()->where('target_type', TpcQuota::class)->where('action', 'update')->sole();
        $this->assertSame([120, 12], [$log->meta['sebelum']['count'], $log->meta['selepas']['count']]);
    }

    public function test_quota_registered_for_the_wrong_facility_can_be_removed(): void
    {
        $quota = LegacyQuota::register($this->unitTpc, $this->details());

        LegacyQuota::remove($this->unitTpc, $quota);

        $this->assertModelMissing($quota);
        $this->assertSame(1, AuditLog::query()->where('target_type', TpcQuota::class)->where('action', 'delete')->count());
        $this->assertTrue(LegacyQuota::facilities()->whereKey($this->hospital->id)->exists());
    }

    public function test_quota_in_use_by_certificates_can_be_corrected_but_not_removed(): void
    {
        $quota = LegacyQuota::register($this->unitTpc, $this->details());
        TpcCertificateApplication::factory()->for($this->hospital)->withStatus('menunggu_semakan')->create();

        $this->assertChangeRefused(fn () => LegacyQuota::remove($this->unitTpc, $quota), 'Fasiliti ini sudah ada sijil atau permohonan TPC. Betulkan butiran kuota sahaja.');

        LegacyQuota::correct($this->unitTpc, $quota, [...$this->details(), 'count' => 15]);
        $this->assertSame(15, $quota->fresh()->count);
    }

    /**
     * An approved addition has raised the count and a renewal has built on its end date.
     */
    public function test_quota_changed_by_an_application_can_no_longer_be_corrected(): void
    {
        $quota = LegacyQuota::register($this->unitTpc, $this->details());
        TpcQuotaApplication::factory()->for($this->hospital)->addition()->ready()->done()->create();
        $message = 'Kuota ini sudah berubah melalui permohonan yang diluluskan, jadi tidak boleh dibetulkan di sini.';

        $this->assertChangeRefused(fn () => LegacyQuota::correct($this->unitTpc, $quota, $this->details()), $message);
        $this->assertChangeRefused(fn () => LegacyQuota::remove($this->unitTpc, $quota), $message);
        $this->assertChangeRefused(fn () => LegacyQuota::correct($this->unitTpc, TpcQuota::factory()->create(), $this->details()), $message);
    }

    /**
     * An addition under review was worked out from this quota, and approving it needs the quota to be there.
     */
    public function test_quota_stays_as_it_is_while_an_application_is_being_decided(): void
    {
        $quota = LegacyQuota::register($this->unitTpc, $this->details());
        $application = TpcQuotaApplication::factory()->for($this->hospital)->addition()->ready()->inReview()->create();
        $message = 'Permohonan kuota fasiliti ini sedang disemak. Pulangkan permohonan itu dahulu.';

        foreach ([TpcQuotaApplication::STATUS_REVIEW, TpcQuotaApplication::STATUS_APPROVAL] as $status) {
            $application->update(['status' => $status]);
            $this->assertChangeRefused(fn () => LegacyQuota::correct($this->unitTpc, $quota, $this->details()), $message);
            $this->assertChangeRefused(fn () => LegacyQuota::remove($this->unitTpc, $quota), $message);
        }

        $application->update(['status' => TpcQuotaApplication::STATUS_INCOMPLETE]);
        LegacyQuota::correct($this->unitTpc, $quota, [...$this->details(), 'count' => 15]);
        $this->assertSame(15, $quota->count);
    }

    public function test_only_unit_tpc_may_correct_or_remove(): void
    {
        $quota = LegacyQuota::register($this->unitTpc, $this->details());

        foreach ([User::factory()->facilityUser($this->hospital)->create(), User::factory()->registrar()->create()] as $user) {
            foreach ([fn () => LegacyQuota::correct($user, $quota, $this->details()), fn () => LegacyQuota::remove($user, $quota)] as $change) {
                try {
                    $change();
                    $this->fail("{$user->role} changed a quota.");
                } catch (HttpException $exception) {
                    $this->assertSame(403, $exception->getStatusCode());
                }
            }

            Livewire::actingAs($user)->test(ListTpcQuotaApplications::class)->assertActionHidden('betulkanKuotaLama');
        }
    }

    public function test_quota_is_corrected_and_removed_from_the_list_page(): void
    {
        Livewire::actingAs($this->unitTpc)->test(ListTpcQuotaApplications::class)->assertActionHidden('betulkanKuotaLama');
        $quota = LegacyQuota::register($this->unitTpc, [...$this->details(), 'count' => 120]);

        Livewire::actingAs($this->unitTpc)->test(ListTpcQuotaApplications::class)
            ->mountAction('betulkanKuotaLama')
            ->setActionData(['quota_id' => $quota->id])
            ->assertActionDataSet(['letter_no' => 'KKM/TPC/2025/88', 'count' => 120])
            ->setActionData(['count' => 0])
            ->callMountedAction()
            ->assertHasFormErrors(['count'])
            ->setActionData(['count' => 12])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified('Kuota lama dibetulkan');
        $this->assertSame([12, '2028-06-30'], [$quota->fresh()->count, $quota->fresh()->expires_on->toDateString()]);

        Livewire::actingAs($this->unitTpc)->test(ListTpcQuotaApplications::class)
            ->callAction('betulkanKuotaLama', ['quota_id' => $quota->id, 'change' => 'padam'])
            ->assertHasNoFormErrors()
            ->assertNotified('Rekod kuota lama dipadam');
        $this->assertModelMissing($quota);
    }

    public function test_letter_is_open_to_its_own_facility_and_the_ministry_only(): void
    {
        Storage::disk('local')->put('tpc/kuota-lama/surat.pdf', '%PDF-1.4');
        $url = route('tpc.quota.legacy-letter', LegacyQuota::register($this->unitTpc, $this->details()));

        $this->get($url)->assertRedirect('/admin/login');

        foreach ([$this->unitTpc, User::factory()->registrar()->create(), User::factory()->facilityUser($this->hospital)->create()] as $user) {
            $this->actingAs($user)->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        }

        $stranger = User::factory()->facilityUser(Facility::factory()->privateHospital()->create())->create();
        $this->actingAs($stranger)->get($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'matron']))->get($url)->assertForbidden();
    }

    private function assertChangeRefused(Closure $change, string $message): void
    {
        try {
            $change();
            $this->fail('The quota was changed.');
        } catch (ValidationException $exception) {
            $this->assertSame(['quota_id' => [$message]], $exception->errors());
        }
    }

    /**
     * @return array{facility_id: int, letter_no: string, count: int, expires_on: string, letter_path: string}
     */
    private function details(): array
    {
        return [
            'facility_id' => $this->hospital->id,
            'letter_no' => 'KKM/TPC/2025/88',
            'count' => 12,
            'expires_on' => '2028-06-30',
            'letter_path' => 'tpc/kuota-lama/surat.pdf',
        ];
    }

    /**
     * @param  array<string, mixed>  $details
     */
    private function assertRefused(array $details, string $field, int $expectedCount = 0): void
    {
        try {
            LegacyQuota::register($this->unitTpc, $details);
            $this->fail('The quota was registered.');
        } catch (ValidationException $exception) {
            $this->assertSame([$field], array_keys($exception->errors()));
        }

        $this->assertSame($expectedCount, TpcQuota::query()->count());
    }
}
