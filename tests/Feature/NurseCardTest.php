<?php

namespace Tests\Feature;

use App\Filament\Resources\Nurses\Pages\ViewNurse;
use App\Models\Nurse;
use App\Models\User;
use App\Support\NurseCard;
use App\Support\NurseStatusCatalog;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NurseCardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-06-15 10:00:00');
        Storage::fake('public');
        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_profile_button_opens_the_card_with_both_sides(): void
    {
        $this->actingAs(User::query()->where('email', 'admin@profiling.demo')->firstOrFail());

        Livewire::test(ViewNurse::class, ['record' => $this->nurse('N001')->getRouteKey()])
            ->assertActionHasIcon('kadDigital', Heroicon::OutlinedIdentification)
            ->mountAction('kadDigital')
            ->assertMountedActionModalSee([
                'Kad Digital Jururawat', 'Aina Rahman', 'Unit Rawatan Rapi', 'LJM-N001', 'Boleh Amal',
                'APC-1001', 'Penjagaan Rapi', 'Dijana pada 15/06/2026, 10:00',
            ]);
    }

    public function test_card_leaves_out_identity_and_contact_details(): void
    {
        $nurse = $this->nurse('N001');

        $this->view('filament.nurses.digital-card', ['card' => NurseCard::present($nurse)])
            ->assertSee('Aina Rahman')
            ->assertDontSee('900101145678')
            ->assertDontSee('5678')
            ->assertDontSee('0112233445')
            ->assertDontSee('Waris Aina Rahman');
    }

    public function test_nurse_name_is_escaped_on_the_card(): void
    {
        $nurse = $this->nurse('N001');
        $nurse->update(['name' => '<script>alert(1)</script>']);

        $this->view('filament.nurses.digital-card', ['card' => NurseCard::present($nurse)])
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    /**
     * @param  array<string, mixed>  $nurseChanges
     * @param  array<string, mixed>  $licenseChanges
     */
    #[DataProvider('statuses')]
    public function test_status_strip_reflects_practice_status_without_the_private_reason(array $nurseChanges, array $licenseChanges, string $label, string $detail, string $tone): void
    {
        $nurse = $this->nurse('N001');
        $nurse->update($nurseChanges);
        $nurse->licenses()->update($licenseChanges);

        $card = NurseCard::present($nurse);

        $this->assertSame([$label, $detail, $tone], [$card['statusLabel'], $card['statusDetail'], $card['statusTone']]);
    }

    /**
     * @return array<string, array{array<string, mixed>, array<string, mixed>, string, string, string}>
     */
    public static function statuses(): array
    {
        return [
            'valid licence' => [[], ['expires_at' => '2027-06-15'], 'Boleh Amal', 'APC sah hingga 15/06/2027', 'success'],
            'licence expiring soon' => [[], ['expires_at' => '2026-07-01'], 'Boleh Amal', 'APC hampir luput: 01/07/2026', 'warning'],
            'expired licence' => [[], ['expires_at' => '2026-06-14'], 'Tidak Boleh Amal', 'APC luput pada 14/06/2026', 'danger'],
            'suspended licence' => [[], ['expires_at' => '2027-06-15', 'status' => 'digantung'], 'Tidak Boleh Amal', 'APC digantung', 'danger'],
            'disciplinary flag' => [['disciplinary_flag' => true], ['expires_at' => '2027-06-15'], 'Tidak Boleh Amal', 'Rujuk profil dalam SPMJM', 'danger'],
            'blacklisted nurse' => [['current_status' => 'disenarai_hitam'], ['expires_at' => '2027-06-15'], 'Tidak Aktif', 'Rujuk profil dalam SPMJM', 'muted'],
            'deceased nurse' => [['current_status' => NurseStatusCatalog::MENINGGAL], ['expires_at' => '2027-06-15'], 'Tidak Aktif', 'Rujuk profil dalam SPMJM', 'muted'],
        ];
    }

    public function test_nurse_without_a_licence_is_marked_as_unable_to_practise(): void
    {
        $nurse = $this->nurse('N001');
        $nurse->licenses()->delete();

        $card = NurseCard::present($nurse);

        $this->assertSame('Tidak Boleh Amal', $card['statusLabel']);
        $this->assertSame('APC belum direkod', $card['statusDetail']);
        $this->assertSame('-', $card['credentials']['No. lesen']);
    }

    public function test_photo_falls_back_to_initials_when_the_file_is_missing(): void
    {
        $nurse = $this->nurse('N001');
        $nurse->update(['photo_path' => UploadedFile::fake()->image('foto.png')->store('foto', 'public')]);

        $this->assertStringEndsWith($nurse->photo_path, (string) NurseCard::present($nurse)['photoUrl']);

        Storage::disk('public')->delete($nurse->photo_path);

        $this->assertNull(NurseCard::present($nurse)['photoUrl']);
        $this->assertSame('AR', NurseCard::present($nurse)['initials']);
    }

    private function nurse(string $staffNo): Nurse
    {
        return Nurse::query()->where('staff_no', $staffNo)->firstOrFail();
    }
}
