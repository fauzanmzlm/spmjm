<?php

namespace Tests\Feature;

use App\Filament\Pages\Laporan;
use App\Filament\Resources\ApprovalRequests\Pages\ViewApprovalRequest;
use App\Filament\Resources\Grades\Pages\EditGrade;
use App\Filament\Resources\Grades\Pages\ListGrades;
use App\Filament\Resources\Nurses\Pages\EditNurse;
use App\Filament\Resources\Nurses\Pages\ListNurses;
use App\Filament\Resources\Nurses\Pages\ViewNurse;
use App\Filament\Widgets\IncompleteProfiles;
use App\Models\ApprovalRequest;
use App\Models\Grade;
use App\Models\Nurse;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ButtonIconsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_nurse_profile_header_actions_have_icons(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        Livewire::actingAs($admin)
            ->test(ViewNurse::class, ['record' => $nurse->getRouteKey()])
            ->assertSee('Kemaskini')
            ->assertSee('Kelengkapan')
            ->assertSee('Cetak PDF')
            ->assertActionHasIcon('edit', Heroicon::OutlinedPencilSquare)
            ->assertActionHasIcon('kelengkapan', Heroicon::OutlinedClipboardDocumentCheck)
            ->assertActionHasIcon('cetak', Heroicon::OutlinedPrinter)
            ->assertActionHasColor('edit', 'warning')
            ->assertActionHasColor('kelengkapan', 'info')
            ->assertActionHasColor('cetak', 'gray');
    }

    public function test_report_header_actions_have_icons(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();

        Livewire::actingAs($admin)
            ->test(Laporan::class)
            ->assertSee('Muat Turun Pek PDF')
            ->assertSee('Eksport CSV')
            ->assertActionHasIcon('pdf', Heroicon::OutlinedPrinter)
            ->assertActionHasIcon('csv', Heroicon::OutlinedArrowDownTray)
            ->assertActionHasColor('pdf', 'gray')
            ->assertActionHasColor('csv', 'gray');
    }

    public function test_approval_header_actions_have_icons(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $request = ApprovalRequest::query()->where('status', 'pending')->first();

        Livewire::actingAs($admin)
            ->test(ViewApprovalRequest::class, ['record' => $request->getRouteKey()])
            ->assertSee('Lulus')
            ->assertSee('Tolak')
            ->assertActionHasIcon('lulus', Heroicon::OutlinedCheckCircle)
            ->assertActionHasIcon('tolak', Heroicon::OutlinedXCircle)
            ->assertActionHasColor('lulus', 'success')
            ->assertActionHasColor('tolak', 'danger');
    }

    public function test_incomplete_profile_widget_view_action_has_icon(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N004')->first();

        Livewire::actingAs($admin)
            ->test(IncompleteProfiles::class)
            ->assertSee('Lihat')
            ->assertActionHasIcon(
                TestAction::make('lihat')->table($nurse),
                Heroicon::OutlinedEye,
            )
            ->assertActionHasLabel(TestAction::make('lihat')->table($nurse), 'Lihat')
            ->assertActionHasColor(TestAction::make('lihat')->table($nurse), 'gray')
            ->assertSeeHtml('fi-btn');
    }

    public function test_nurse_edit_form_actions_have_icons(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        Livewire::actingAs($hr)
            ->test(EditNurse::class, ['record' => $nurse->getRouteKey()])
            ->assertSee('Simpan')
            ->assertSee('Batal')
            ->assertActionHasIcon(
                TestAction::make('save')->schemaComponent('form-actions', 'content'),
                Heroicon::OutlinedCheck,
            )
            ->assertActionHasIcon(
                TestAction::make('cancel')->schemaComponent('form-actions', 'content'),
                Heroicon::OutlinedXMark,
            )
            ->assertActionHasColor(
                TestAction::make('save')->schemaComponent('form-actions', 'content'),
                'primary',
            )
            ->assertActionHasColor(
                TestAction::make('cancel')->schemaComponent('form-actions', 'content'),
                'gray',
            );
    }

    public function test_grade_list_and_edit_header_actions_have_icons(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $grade = Grade::query()->first();

        Livewire::actingAs($admin)
            ->test(ListGrades::class)
            ->assertActionHasIcon('create', Heroicon::OutlinedPlus)
            ->assertActionHasColor('create', 'primary')
            ->assertActionHasLabel(TestAction::make('edit')->table($grade), 'Kemaskini')
            ->assertActionHasColor(TestAction::make('edit')->table($grade), 'warning')
            ->assertSeeHtml('fi-btn');

        Livewire::actingAs($admin)
            ->test(EditGrade::class, ['record' => $grade->getRouteKey()])
            ->assertActionHasIcon('delete', Heroicon::OutlinedTrash)
            ->assertActionHasColor('delete', 'danger');
    }

    public function test_completeness_page_filter_and_profile_buttons_keep_labels(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();

        $this->actingAs($admin)
            ->get('/admin/kelengkapan')
            ->assertOk()
            ->assertSee('Semua')
            ->assertSee('Tidak Lengkap')
            ->assertSee('Lengkap')
            ->assertSee('Buka Profil')
            ->assertSee('fi-icon', false);
    }

    public function test_nurse_list_view_action_is_a_gray_button_with_icon_and_label(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        Livewire::actingAs($admin)
            ->test(ListNurses::class)
            ->assertSee('Lihat')
            ->assertSee('Daftar Jururawat')
            ->assertActionHasLabel(TestAction::make('view')->table($nurse), 'Lihat')
            ->assertActionHasIcon(TestAction::make('view')->table($nurse), Heroicon::OutlinedEye)
            ->assertActionHasColor(TestAction::make('view')->table($nurse), 'gray')
            ->assertSeeHtml('fi-btn');
    }

    public function test_login_button_uses_title_case_label(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Log Masuk');
    }
}
