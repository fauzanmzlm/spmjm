<?php

namespace Tests\Feature;

use App\Filament\Resources\Facilities\Pages\EditFacility;
use App\Filament\Resources\NursePlacements\Pages\CreateNursePlacement;
use App\Filament\Resources\Nurses\Pages\EditNurse;
use App\Filament\Resources\Wards\Pages\CreateWard;
use App\Models\Facility;
use App\Models\Nurse;
use App\Models\State;
use App\Models\User;
use App\Support\EstablishmentStatistics;
use App\Support\MonthlyReturnSnapshot;
use App\Support\NursingStatistics;
use App\Support\StatisticsDataQuality;
use App\Support\WorkforceMovementStatistics;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FacilityOwnershipTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private State $kedah;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-28 09:00:00');
        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->admin = User::query()->where('email', 'admin@profiling.demo')->firstOrFail();
        $this->kedah = State::query()->where('code', 'KDH')->firstOrFail();
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string|null}>
     */
    public static function quotaForms(): array
    {
        return [
            'hospital swasta' => ['swasta', 'hospital', 'GLO-1'],
            'klinik swasta' => ['swasta', 'klinik_kesihatan', null],
            'IPTS' => ['swasta', 'institusi_pengajian', 'GLO-2'],
            'IPTA' => ['awam_bukan_kkm', 'institusi_pengajian', 'GLO-2'],
            'hospital universiti' => ['awam_bukan_kkm', 'hospital', null],
            'hospital KKM' => ['kkm', 'hospital', null],
        ];
    }

    #[DataProvider('quotaForms')]
    public function test_quota_form_follows_ownership_and_type(string $ownership, string $type, ?string $form): void
    {
        $facility = Facility::factory()->create(['ownership' => $ownership, 'type' => $type]);

        $this->assertSame($form, $facility->quotaForm());
        $this->assertSame($form !== null, Facility::query()->quotaApplicants()->whereKey($facility->id)->exists());
    }

    public function test_inactive_facility_is_not_a_quota_applicant(): void
    {
        $facility = Facility::factory()->privateHospital()->create(['is_active' => false]);

        $this->assertFalse(Facility::query()->quotaApplicants()->whereKey($facility->id)->exists());
    }

    public function test_facility_created_without_an_ownership_belongs_to_kkm(): void
    {
        $facility = Facility::query()->create(['code' => 'BAHARU', 'name' => 'Hospital Baharu']);

        $this->assertSame('kkm', $facility->fresh()->ownership);
        $this->assertTrue($facility->isKkm());
    }

    public function test_private_hospital_does_not_change_any_ahk_return(): void
    {
        $before = $this->returns();
        $private = Facility::factory()->privateHospital()->create(['state_id' => $this->kedah->id]);
        $nurse = $this->nurseAt($private);

        $this->assertSame($before, $this->returns());
        $this->assertFalse(StatisticsDataQuality::incompleteFacilities($this->admin)->whereKey($private->id)->exists());

        $nurse->update(['facility_id' => Facility::query()->where('code', 'HSB')->value('id')]);

        $this->assertNotSame($before, $this->returns(), 'Jururawat yang sama mesti dikira apabila berada di hospital KKM.');
    }

    public function test_nurse_without_a_facility_still_counts_in_the_national_total(): void
    {
        $before = (new NursingStatistics($this->admin))->summary()['total'];
        $this->nurseAt(null);

        $this->assertSame($before + 1, (new NursingStatistics($this->admin))->summary()['total']);
    }

    public function test_private_hospital_is_not_offered_when_placing_nurses_or_creating_wards(): void
    {
        $private = Facility::factory()->privateHospital()->create(['name' => 'Hospital Ujian Swasta']);
        $kkm = Facility::factory()->create(['name' => 'Hospital Ujian KKM']);
        $this->actingAs($this->admin);

        $offersOnlyKkm = function (Select $field) use ($private, $kkm): bool {
            $options = $field->getSearchResults('Hospital Ujian') + $field->getOptions();

            return array_key_exists($kkm->id, $options) && ! array_key_exists($private->id, $options);
        };

        Livewire::test(EditNurse::class, ['record' => Nurse::query()->value('id')])->assertFormFieldExists('facility_id', $offersOnlyKkm);
        Livewire::test(CreateNursePlacement::class)->assertFormFieldExists('facility_id', $offersOnlyKkm);
        Livewire::test(CreateWard::class)->assertFormFieldExists('facility_id', $offersOnlyKkm);
    }

    public function test_changing_a_facility_to_private_clears_its_kkm_hierarchy(): void
    {
        $parent = Facility::query()->where('code', 'JKNKDH')->firstOrFail();
        $hospital = Facility::factory()->create(['parent_id' => $parent->id]);

        Livewire::actingAs($this->admin)
            ->test(EditFacility::class, ['record' => $hospital->id])
            ->fillForm(['ownership' => 'swasta'])
            ->assertFormFieldIsHidden('sector')
            ->assertFormFieldIsHidden('parent_id')
            ->call('save')
            ->assertHasNoFormErrors();

        $hospital->refresh();
        $this->assertSame('swasta', $hospital->ownership);
        $this->assertNull($hospital->sector);
        $this->assertNull($hospital->hospital_category);
        $this->assertNull($hospital->parent_id);
    }

    public function test_kkm_facility_still_requires_a_sector(): void
    {
        $hospital = Facility::factory()->create();

        Livewire::actingAs($this->admin)
            ->test(EditFacility::class, ['record' => $hospital->id])
            ->fillForm(['sector' => null])
            ->call('save')
            ->assertHasFormErrors(['sector' => 'required']);
    }

    /**
     * Every figure sent to KKM: the state's monthly snapshot and the national statistics.
     *
     * @return array<string, mixed>
     */
    private function returns(): array
    {
        $month = now()->format('Y-m');
        $national = new NursingStatistics($this->admin);

        return [
            'kedah' => MonthlyReturnSnapshot::build($this->admin, $this->kedah, $month),
            'ringkasan' => $national->summary(),
            'pecahan' => $national->breakdown(),
            'ahk13' => $national->ahk13(),
            'perjawatan' => (new EstablishmentStatistics($this->admin))->summary(),
            'ahk2' => (new EstablishmentStatistics($this->admin))->ahk2(),
            'gainlost' => (new WorkforceMovementStatistics($this->admin, $month))->gainLost(),
            'kualiti' => StatisticsDataQuality::summary($this->admin),
        ];
    }

    private function nurseAt(?Facility $facility): Nurse
    {
        $nurse = Nurse::query()->where('staff_no', 'N006')->firstOrFail()->replicate();
        $nurse->forceFill([
            'staff_no' => 'P001',
            'ic_no' => '900101149999',
            'name' => 'Jururawat Ujian',
            'facility_id' => $facility?->id,
            'ward_id' => null,
        ])->save();

        return $nurse;
    }
}
