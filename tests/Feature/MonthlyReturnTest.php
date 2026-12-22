<?php

namespace Tests\Feature;

use App\Filament\Pages\RetenBulanan;
use App\Models\Facility;
use App\Models\Nurse;
use App\Models\State;
use App\Models\StatisticsReturn;
use App\Models\User;
use App\Support\MonthlyReturnWorkbook;
use App\Support\MonthlyReturnWorkflow;
use App\Support\RecordNurseSeparation;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class MonthlyReturnTest extends TestCase
{
    use RefreshDatabase;

    private State $kedah;

    private User $preparer;

    private User $checker;

    private User $kkm;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 10, 20));
        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->kedah = State::query()->where('code', 'KDH')->firstOrFail();
        $this->preparer = $this->user('hr.kedah@profiling.demo');
        $this->checker = $this->user('penyelia.kedah@profiling.demo');
        $this->kkm = $this->user('admin@profiling.demo');
    }

    public function test_state_officer_freezes_the_month_with_identity_numbers_masked(): void
    {
        $aina = Nurse::query()->where('name', 'Aina Rahman')->firstOrFail();
        $aina->update(['facility_id' => Facility::query()->where('code', 'HSB')->value('id')]);
        RecordNurseSeparation::handle($aina, $this->kkm, 'bersara_pilihan', '2026-10-05');

        $return = MonthlyReturnWorkflow::prepare($this->preparer, $this->kedah, '2026-10');

        $this->assertSame(StatisticsReturn::STATUS_DRAFT, $return->status);
        $this->assertSame($this->preparer->id, $return->prepared_by);
        $this->assertSame($this->kedah->name, $return->snapshot['state']);
        $this->assertCount(1, $return->snapshot['ahk1_rows']);
        $this->assertSame(1, $return->snapshot['ahk1']['total']['jumlah']);

        $ic = $return->snapshot['ahk1_rows'][0]['ic'];
        $this->assertStringStartsWith('*', $ic);
        $this->assertStringEndsWith(substr(preg_replace('/\D+/', '', $aina->ic_no), -4), $ic);

        $aina->update(['facility_id' => Facility::query()->where('code', 'HKL')->value('id')]);
        $this->assertCount(1, $return->fresh()->snapshot['ahk1_rows'], 'Snapshot tidak berubah apabila rekod disunting.');
    }

    public function test_a_second_officer_must_verify_and_submission_locks_the_return(): void
    {
        $return = MonthlyReturnWorkflow::prepare($this->preparer, $this->kedah, '2026-10');

        $this->assertForbidden(fn () => MonthlyReturnWorkflow::submit($this->preparer, $return));

        MonthlyReturnWorkflow::submit($this->checker, $return);

        $this->assertSame(StatisticsReturn::STATUS_SUBMITTED, $return->fresh()->status);
        $this->assertSame($this->checker->id, $return->fresh()->submitted_by);
        $this->assertForbidden(fn () => MonthlyReturnWorkflow::prepare($this->checker, $this->kedah, '2026-10'));
    }

    public function test_kkm_sends_a_return_back_with_remarks_and_the_state_regenerates_it(): void
    {
        $return = MonthlyReturnWorkflow::prepare($this->preparer, $this->kedah, '2026-10');
        MonthlyReturnWorkflow::submit($this->checker, $return);

        $this->assertForbidden(fn () => MonthlyReturnWorkflow::sendBack($this->preparer, $return, 'Semak semula'));

        try {
            MonthlyReturnWorkflow::sendBack($this->kkm, $return, '  ');
            $this->fail('Catatan kosong sepatutnya ditolak.');
        } catch (ValidationException) {
            $this->assertSame(StatisticsReturn::STATUS_SUBMITTED, $return->fresh()->status);
        }

        MonthlyReturnWorkflow::sendBack($this->kkm, $return, 'AHK 2 tidak sepadan');
        $this->assertSame(StatisticsReturn::STATUS_RETURNED, $return->fresh()->status);

        $regenerated = MonthlyReturnWorkflow::prepare($this->checker, $this->kedah, '2026-10');

        $this->assertSame($return->id, $regenerated->id);
        $this->assertSame(StatisticsReturn::STATUS_DRAFT, $regenerated->status);
        $this->assertSame($this->checker->id, $regenerated->prepared_by);
        $this->assertNull($regenerated->submitted_by);
    }

    public function test_only_the_current_and_previous_month_can_be_generated_for_the_own_state(): void
    {
        MonthlyReturnWorkflow::prepare($this->preparer, $this->kedah, '2026-09');

        $this->assertForbidden(fn () => MonthlyReturnWorkflow::prepare($this->preparer, $this->kedah, '2026-08'));
        $this->assertForbidden(fn () => MonthlyReturnWorkflow::prepare($this->preparer, State::query()->where('code', 'KUL')->firstOrFail(), '2026-10'));
        $this->assertForbidden(fn () => MonthlyReturnWorkflow::prepare($this->kkm, $this->kedah, '2026-10'));
    }

    public function test_reten_page_shows_workflow_steps_and_highlights_the_state_officer_step(): void
    {
        Livewire::actingAs($this->preparer)
            ->test(RetenBulanan::class)
            ->assertSee('Jana')
            ->assertSee('Sahkan & Hantar')
            ->assertSee('KKM')
            ->assertSee('Pegawai HR JKN membekukan kiraan semua borang AHK bagi Oktober 2026 sebagai draf.')
            ->assertSeeHtml('data-workflow-current="1"')
            ->assertSeeHtml('aria-current="step"');

        MonthlyReturnWorkflow::prepare($this->preparer, $this->kedah, '2026-10');

        Livewire::actingAs($this->preparer)
            ->test(RetenBulanan::class)
            ->assertSeeHtml('data-workflow-current="2"');

        $return = StatisticsReturn::query()->where('state_id', $this->kedah->id)->where('period', '2026-10')->firstOrFail();
        MonthlyReturnWorkflow::submit($this->checker, $return);

        Livewire::actingAs($this->preparer)
            ->test(RetenBulanan::class)
            ->assertSeeHtml('data-workflow-current="3"');

        MonthlyReturnWorkflow::sendBack($this->kkm, $return->fresh(), 'AHK 2 tidak sepadan');

        Livewire::actingAs($this->preparer)
            ->test(RetenBulanan::class)
            ->assertSeeHtml('data-workflow-current="1"');

        Livewire::actingAs($this->kkm)
            ->test(RetenBulanan::class)
            ->assertSee('Jana')
            ->assertSee('Sahkan & Hantar')
            ->assertSee('KKM')
            ->assertSeeHtml('data-workflow-current=""')
            ->assertDontSeeHtml('aria-current="step"');
    }

    public function test_tracker_is_scoped_by_region_and_kkm_downloads_only_submitted_returns(): void
    {
        $kualaLumpur = State::query()->where('code', 'KUL')->firstOrFail();

        Livewire::actingAs($this->preparer)
            ->test(RetenBulanan::class)
            ->assertCanSeeTableRecords([$this->kedah])
            ->assertCanNotSeeTableRecords([$kualaLumpur])
            ->callTableAction('jana', $this->kedah)
            ->assertTableActionHidden('sahkan', $this->kedah)
            ->assertTableActionVisible('muatTurun', $this->kedah);

        Livewire::actingAs($this->kkm)
            ->test(RetenBulanan::class)
            ->assertCanSeeTableRecords([$this->kedah, $kualaLumpur])
            ->assertTableActionHidden('muatTurun', $this->kedah)
            ->assertTableActionHidden('jana', $this->kedah);

        Livewire::actingAs($this->checker)
            ->test(RetenBulanan::class)
            ->callTableAction('sahkan', $this->kedah);

        Livewire::actingAs($this->kkm)
            ->test(RetenBulanan::class)
            ->callTableAction('muatTurun', $this->kedah)
            ->assertFileDownloaded('Reten-AHK-KDH-2026-10.xlsx');

        $this->actingAs($this->user('matron@profiling.demo'))
            ->get('/admin/reten-bulanan')
            ->assertForbidden();
    }

    public function test_workbook_has_one_sheet_per_return_form(): void
    {
        $return = MonthlyReturnWorkflow::prepare($this->preparer, $this->kedah, '2026-10');
        $path = tempnam(sys_get_temp_dir(), 'reten').'.xlsx';

        (new MonthlyReturnWorkbook($return))->write($path);

        $reader = new Reader;
        $reader->open($path);
        $sheets = [];

        foreach ($reader->getSheetIterator() as $sheet) {
            $rows = [];

            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }

            $sheets[$sheet->getName()] = $rows;
        }

        $reader->close();
        unlink($path);

        $this->assertSame(['Ringkasan', 'AHK 1', 'AHK 2', 'AHK 3', 'AHK 4', 'AHK 5', 'AHK 6', 'AHK 7', 'AHK 13', 'Gain & Lost'], array_keys($sheets));
        $this->assertSame(['JKN', $this->kedah->name], $sheets['AHK 2'][1]);
        $this->assertSame(['BULAN', 'OKTOBER'], $sheets['AHK 2'][2]);
        $this->assertContains('Jumlah keseluruhan', array_column($sheets['AHK 5'], 0));
    }

    private function assertForbidden(callable $callback): void
    {
        try {
            $callback();
            $this->fail('Tindakan sepatutnya ditolak.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    private function user(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }
}
