<?php

namespace Tests\Feature;

use App\Filament\Resources\NurseLicenses\Pages\CreateNurseLicense;
use App\Filament\Resources\NurseLicenses\Pages\EditNurseLicense;
use App\Models\Facility;
use App\Models\LicenseAlertLog;
use App\Models\LicenseType;
use App\Models\Nurse;
use App\Models\NurseLicense;
use App\Models\RegistrationApplication;
use App\Models\User;
use App\Support\CancelNurseDeath;
use App\Support\LicenseRules;
use App\Support\NavigationBadges;
use App\Support\NurseCard;
use App\Support\NurseProfile;
use App\Support\RecordNurseDeath;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LicenseRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_next_years_apc_does_not_replace_the_current_one_before_it_starts(): void
    {
        $this->travelTo('2027-11-10');
        $nurse = Nurse::factory()->create();
        $current = NurseLicense::factory()->for($nurse)->apc(2027)->create();
        $next = NurseLicense::factory()->for($nurse)->apc(2028)->create();

        $this->assertTrue(LicenseRules::currentLicense($nurse->fresh())->is($current));
        $this->assertTrue($nurse->fresh()->canPractice());
        $this->assertSame('APC aktif', LicenseRules::statusLabel($nurse->fresh()));

        $this->travelTo('2028-01-01');
        $this->assertTrue(LicenseRules::currentLicense($nurse->fresh())->is($next));
        $this->assertTrue($nurse->fresh()->canPractice());
    }

    public function test_an_upcoming_or_cancelled_apc_alone_does_not_allow_practice(): void
    {
        $this->travelTo('2027-11-10');
        $upcoming = Nurse::factory()->create();
        NurseLicense::factory()->for($upcoming)->apc(2028)->create();
        $cancelled = Nurse::factory()->create();
        NurseLicense::factory()->for($cancelled)->apc(2027)->create(['status' => 'dibatalkan']);

        $this->assertSame([false, 'APC belum bermula'], [$upcoming->canPractice(), LicenseRules::statusLabel($upcoming)]);
        $this->assertSame([false, 'APC tiada'], [$cancelled->canPractice(), LicenseRules::statusLabel($cancelled)]);
    }

    public function test_the_nurse_card_says_when_an_upcoming_apc_starts(): void
    {
        $this->travelTo('2027-11-10');
        $nurse = Nurse::factory()->create();
        NurseLicense::factory()->for($nurse)->apc(2028)->create();

        $card = NurseCard::present($nurse);

        $this->assertSame(['APC bermula pada 01/01/2028', 'danger'], [$card['statusDetail'], $card['statusTone']]);
    }

    public function test_a_nurse_retained_on_the_register_is_shown_as_such_instead_of_without_an_apc(): void
    {
        $this->travelTo('2027-08-02');
        $nurse = Nurse::factory()->create();
        NurseLicense::factory()->for($nurse)->apc(2026)->create(['status' => 'luput']);
        $ron = NurseLicense::factory()->for($nurse)->ron(2027, 3)->create(['license_no' => 'RON-2027-0001']);
        $nurse->refresh();

        $profile = NurseProfile::present($nurse, null);
        $this->assertSame(['RON aktif', 'RON RON-2027-0001 · 31/12/2029', 'Memegang RON hingga 31/12/2029.', false], [
            $profile['licenseLabel'], $profile['licenseDetail'], $profile['practiceReason'], $profile['canPractice'],
        ]);
        $this->assertSame([], preg_grep('/^APC/', array_column(LicenseRules::alerts($nurse), 'message')));
        $this->assertSame('Memegang RON hingga 31/12/2029', NurseCard::present($nurse)['statusDetail']);

        $ron->update(['expires_at' => '2027-08-01']);
        $this->assertSame('APC luput', LicenseRules::statusLabel($nurse->fresh()));
    }

    public function test_a_valid_apc_counts_before_a_ron(): void
    {
        $this->travelTo('2027-08-02');
        $nurse = Nurse::factory()->create();
        NurseLicense::factory()->for($nurse)->apc(2027)->create();
        NurseLicense::factory()->for($nurse)->ron(2027, 3)->create();

        $this->assertSame(['APC aktif', true], [LicenseRules::statusLabel($nurse), $nurse->canPractice()]);
    }

    public function test_an_expiring_licence_raises_an_alert_until_it_is_replaced(): void
    {
        $this->travelTo('2027-11-10');
        $hr = User::factory()->create(['role' => 'hr']);
        $nurse = Nurse::factory()->create();
        NurseLicense::factory()->for($nurse)->apc(2027)->create();

        $this->assertSame('1', NavigationBadges::licensesNeedingAttention($hr));
        $this->assertSame('APC hampir luput', LicenseRules::statusLabel($nurse->fresh()));

        NurseLicense::factory()->for($nurse)->apc(2028)->create();

        $this->assertNull(NavigationBadges::licensesNeedingAttention($hr));
        $this->artisan('licenses:notify-expiry')->assertSuccessful();
        $this->assertSame(0, LicenseAlertLog::query()->count());
    }

    public function test_a_ron_silences_the_alert_of_the_apc_it_followed_and_the_other_way_round(): void
    {
        $this->travelTo('2028-02-10');
        $hr = User::factory()->create(['role' => 'hr']);
        $retained = Nurse::factory()->create();
        NurseLicense::factory()->for($retained)->apc(2027)->create();
        NurseLicense::factory()->for($retained)->ron(2028, 2)->create();
        $returned = Nurse::factory()->create();
        NurseLicense::factory()->for($returned)->ron(2027)->create();
        NurseLicense::factory()->for($returned)->apc(2028)->create();

        $this->assertNull(NavigationBadges::licensesNeedingAttention($hr));

        foreach ([$retained, $returned] as $nurse) {
            $this->assertNull(LicenseRules::expiryBucket(LicenseRules::currentLicense($nurse->fresh())));
        }

        $this->artisan('licenses:notify-expiry')->assertSuccessful();
        $this->assertSame(0, LicenseAlertLog::query()->count());
    }

    public function test_an_issued_certificate_can_only_be_suspended_and_released(): void
    {
        $this->travelTo('2027-08-02');
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $admin = User::factory()->create(['role' => 'admin']);
        $issued = NurseLicense::factory()->apc(2027)->create([
            'license_no' => '1/2027',
            'registration_application_id' => RegistrationApplication::factory()->withStatus('selesai'),
        ]);
        $this->actingAs($admin);

        Livewire::test(EditNurseLicense::class, ['record' => $issued->id])
            ->assertActionHidden('delete')
            ->assertFormFieldDisabled('license_no')
            ->assertFormFieldDisabled('expires_at')
            ->fillForm(['status' => 'digantung', 'license_no' => '9/2027', 'expires_at' => '2030-12-31'])
            ->call('save')
            ->assertHasNoFormErrors()
            ->fillForm(['status' => 'dibatalkan'])
            ->call('save')
            ->assertHasFormErrors(['status']);

        $issued->refresh();
        $this->assertSame(['digantung', '1/2027', '2027-12-31'], [$issued->status, $issued->license_no, $issued->expires_at->toDateString()]);

        $issued->update(['status' => 'dibatalkan']);
        $this->assertSame([false, false], [$admin->can('update', $issued), $admin->can('delete', $issued)]);
        $recorded = NurseLicense::factory()->apc(2027)->create();
        $this->assertSame([true, true], [$admin->can('update', $recorded), $admin->can('delete', $recorded)]);
    }

    public function test_a_cancelled_renewal_does_not_silence_the_alert(): void
    {
        $this->travelTo('2027-11-10');
        $nurse = Nurse::factory()->create();
        $current = NurseLicense::factory()->for($nurse)->apc(2027)->create();
        NurseLicense::factory()->for($nurse)->apc(2028)->create(['status' => 'dibatalkan']);

        $this->artisan('licenses:notify-expiry')->assertSuccessful();

        $this->assertSame([$current->id], LicenseAlertLog::query()->pluck('nurse_license_id')->all());
    }

    /**
     * @param  Closure(): NurseLicense  $license
     */
    #[DataProvider('coveredYears')]
    public function test_covers_year(Closure $license, int $year, bool $isCovered): void
    {
        $this->assertSame($isCovered, $license()->coversYear($year));
    }

    /**
     * @return array<string, array{0: Closure(): NurseLicense, 1: int, 2: bool}>
     */
    public static function coveredYears(): array
    {
        $apc = fn (): NurseLicense => NurseLicense::factory()->apc(2027)->create();
        $ron = fn (): NurseLicense => NurseLicense::factory()->ron(2027, 3)->create();
        $older = fn (): NurseLicense => NurseLicense::factory()->apc(2026)->create(['starts_at' => null, 'expires_at' => '2027-07-16']);

        return [
            'year before an APC' => [$apc, 2026, false],
            'year of an APC' => [$apc, 2027, true],
            'year after an APC' => [$apc, 2028, false],
            'first year of a RON' => [$ron, 2027, true],
            'last year of a RON' => [$ron, 2029, true],
            'year after a RON' => [$ron, 2030, false],
            'recorded year of an older licence' => [$older, 2026, true],
            'last year of an older licence' => [$older, 2027, true],
        ];
    }

    public function test_a_death_expires_the_ron_and_cancelling_it_restores_the_ron(): void
    {
        $this->travelTo('2027-05-01');
        $admin = User::factory()->create(['role' => 'admin']);
        $ron = NurseLicense::factory()->ron(2027, 3)->create();

        RecordNurseDeath::handle($ron->nurse, '2027-04-30', 'Sijil kematian diterima');
        $this->assertSame('luput', $ron->fresh()->status);

        CancelNurseDeath::handle($ron->nurse->fresh(), $admin, 'Tersilap rekod');
        $this->assertSame('aktif', $ron->fresh()->status);
    }

    public function test_hr_may_record_next_years_apc_with_its_start_and_facility(): void
    {
        $this->travelTo('2027-11-10');
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->create(['role' => 'hr']));
        $nurse = Nurse::factory()->create();
        $facility = Facility::factory()->create();

        Livewire::test(CreateNurseLicense::class)
            ->fillForm([
                'nurse_id' => $nurse->id,
                'license_type_id' => LicenseType::query()->firstOrCreate(['code' => 'APC'], ['name' => 'APC'])->id,
                'license_no' => 'APC-9001',
                'starts_at' => '2028-01-01',
                'expires_at' => '2028-12-31',
                'facility_id' => $facility->id,
                'status' => 'aktif',
                'year' => 2028,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $license = $nurse->licenses()->sole();
        $this->assertSame([2028, '2028-01-01', $facility->id], [$license->year, $license->starts_at->toDateString(), $license->facility_id]);
    }
}
