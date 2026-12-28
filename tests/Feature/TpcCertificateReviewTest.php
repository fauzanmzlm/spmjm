<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\TpcCertificateApplication;
use App\Models\TpcNurse;
use App\Models\TpcQuota;
use App\Models\User;
use App\Support\PaymentLedger;
use App\Support\Tpc\CertificatePresenter;
use App\Support\Tpc\CertificateSlots;
use App\Support\Tpc\CertificateSubmission;
use App\Support\Tpc\CertificateWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class TpcCertificateReviewTest extends TestCase
{
    use RefreshDatabase;

    private Facility $hospital;

    private User $applicant;

    private User $unitTpc;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2027-01-04 09:00:00');

        $this->hospital = Facility::factory()->privateHospital()->create();
        TpcQuota::factory()->for($this->hospital)->create();
        $this->applicant = User::factory()->facilityUser($this->hospital)->create();
        $this->unitTpc = User::factory()->unitTpc()->create();
    }

    public function test_correction_after_return_does_not_charge_rm50_again(): void
    {
        $application = $this->applicationIn('menunggu_semakan');
        PaymentLedger::settle(PaymentLedger::open($application, 'TPC-PROSES'), $this->applicant, 'simulasi');

        CertificateWorkflow::returnIncomplete($this->unitTpc, $application, ' Transkrip tidak jelas. ');

        $this->assertSame(['tidak_lengkap', false], [$application->status, $application->declaration_accepted]);
        $this->assertSame('Transkrip tidak jelas.', $application->lastReturn()->note);
        $this->assertSame('Permohonan TPC tidak lengkap', $this->applicant->notifications()->sole()->data['title']);
        $this->assertStringEndsWith(': Transkrip tidak jelas.', $this->applicant->notifications()->sole()->data['body']);

        CertificateWorkflow::saveDraft($this->applicant, $application, ['declaration_accepted' => true]);
        CertificateWorkflow::submit($this->applicant, $application);

        $this->assertSame('menunggu_semakan', $application->status);
        $this->assertNull($application->lastReturn());
        $this->assertSame(1, $application->payments()->count());
        $this->assertSame(1, $this->unitTpc->notifications()->count());
    }

    public function test_new_application_cannot_be_completed_until_checks_are_recorded(): void
    {
        $application = $this->applicationIn('menunggu_semakan');

        $this->assertEqualsCanonicalizing([
            'review_data.vor_received_on', 'review_data.vot_received_on', 'review_data.good_standing_received_on', 'review_data.exam_outcome',
            'review_attachments.vor', 'review_attachments.vot', 'review_attachments.good_standing',
        ], $this->completionErrors($application));

        $checks = [
            'vor_received_on' => '2026-12-01', 'vot_received_on' => '2026-12-01', 'good_standing_received_on' => '2026-12-01',
            'tidak_dikenali' => 'x',
        ];
        $files = array_map(fn (string $kind): array => ["{$application->storageDirectory()}/semakan/{$kind}.pdf"], ['vor' => 'vor', 'vot' => 'vot', 'good_standing' => 'good_standing']);

        CertificateWorkflow::saveReview($this->unitTpc, $application, ['review_data' => [...$checks, 'exam_outcome' => 'lulus'], 'review_attachments' => $files]);
        $this->assertSame(['review_data.exam_passed_on'], $this->completionErrors($application));
        $this->assertArrayNotHasKey('tidak_dikenali', $application->review_data);

        CertificateWorkflow::saveReview($this->unitTpc, $application, ['review_data' => [...$checks, 'exam_outcome' => 'dikecualikan']]);
        $this->assertSame(['review_data.exam_exemption_reason'], $this->completionErrors($application));

        CertificateWorkflow::saveReview($this->unitTpc, $application, ['review_data' => [...$checks, 'exam_outcome' => 'dikecualikan', 'exam_exemption_reason' => 'Keputusan MOH.']]);
        CertificateWorkflow::complete($this->unitTpc, $application);

        $this->assertSame('menunggu_bayaran_sijil', $application->status);
        $this->assertSame(7000, CertificateWorkflow::duePayment($application)->amount_sen);
        $this->assertSame('Permohonan TPC lengkap, sila bayar RM70.00', $this->applicant->notifications()->sole()->data['title']);
    }

    public function test_checks_cannot_be_dated_in_the_future_or_point_at_other_files(): void
    {
        $application = $this->applicationIn('menunggu_semakan');

        foreach ([
            'review_data.vor_received_on' => ['review_data' => ['vor_received_on' => '2027-01-05']],
            'review_attachments.vor' => ['review_attachments' => ['vor' => ['tpc/sijil/999/semakan/vor.pdf']]],
            'review_attachments.pasport' => ['review_attachments' => ['pasport' => ["{$application->storageDirectory()}/pasport.pdf"]]],
        ] as $field => $data) {
            try {
                CertificateWorkflow::saveReview($this->unitTpc, $application, $data);
                $this->fail("{$field} was accepted.");
            } catch (ValidationException $exception) {
                $this->assertSame([$field], array_keys($exception->errors()));
            }
        }
    }

    public function test_renewal_completes_without_board_checks(): void
    {
        $application = TpcCertificateApplication::factory()->for($this->hospital)->renewal()->ready()->withStatus('menunggu_semakan')->create();

        $this->assertFalse(CertificateWorkflow::canReview($this->unitTpc, $application));
        CertificateWorkflow::complete($this->unitTpc, $application);

        $this->assertSame('menunggu_bayaran_sijil', $application->status);
    }

    /**
     * A mistake found after RM70 was paid can still be corrected, without paying anything twice.
     */
    public function test_application_returned_after_rm70_goes_back_to_generation_without_a_new_bill(): void
    {
        $application = TpcCertificateApplication::factory()->for($this->hospital)->ready()->reviewed()->withStatus('menunggu_sijil')->create();
        PaymentLedger::settle(PaymentLedger::open($application, 'TPC-SIJIL'), $this->applicant, 'simulasi');

        CertificateWorkflow::returnIncomplete($this->unitTpc, $application, 'Nama tidak sama dengan pasport.');
        CertificateWorkflow::saveDraft($this->applicant, $application, ['declaration_accepted' => true]);
        CertificateWorkflow::submit($this->applicant, $application);
        CertificateWorkflow::complete($this->unitTpc, $application);

        $this->assertSame('menunggu_sijil', $application->status);
        $this->assertNull(CertificateWorkflow::duePayment($application));
    }

    /**
     * The home board confirmed one person. After the form is corrected the TPC unit has to say it is still that person.
     */
    public function test_checks_must_be_confirmed_again_when_the_person_changed(): void
    {
        $application = TpcCertificateApplication::factory()->for($this->hospital)->ready()->reviewed()->withStatus('menunggu_semakan')->create();
        $checks = $application->only(['review_data', 'review_attachments']);
        CertificateWorkflow::saveReview($this->unitTpc, $application, $checks);

        $this->correct($application, ['telefon' => '019-1112222']);
        $this->assertSame([], CertificateSubmission::reviewGaps($application), 'telefon tidak mengubah orangnya');

        $before = $application->passport_no;
        $this->correct($application, ['pasport' => 'Z 999 888']);

        $this->assertSame(['review_data.identity'], $this->completionErrors($application));
        $this->assertSame(['Semakan semula butiran jururawat'], CertificateSubmission::reviewGaps($application));
        $warning = "Butiran jururawat berubah selepas semakan direkod: No. pasport {$before} → Z999888. Pastikan pengesahan dan peperiksaan masih milik orang ini, kemudian simpan semula Rekod semakan.";
        $this->assertContains($warning, (new CertificatePresenter($application, $this->unitTpc))->warnings());
        $forAuditor = implode(' ', (new CertificatePresenter($application, User::factory()->create(['role' => 'auditor'])))->warnings());
        $this->assertStringContainsString('Butiran jururawat berubah', $forAuditor);
        $this->assertStringNotContainsString('Z999888', $forAuditor);
        $this->assertStringNotContainsString($before, $forAuditor);

        CertificateWorkflow::saveReview($this->unitTpc, $application, $application->only(['review_data', 'review_attachments']));
        $this->assertNotContains($warning, (new CertificatePresenter($application, $this->unitTpc))->warnings());
        CertificateWorkflow::complete($this->unitTpc, $application);
        $this->assertSame('menunggu_bayaran_sijil', $application->status);
    }

    public function test_new_passport_on_a_renewal_is_pointed_out_until_it_is_on_record(): void
    {
        $nurse = TpcNurse::factory()->create(['passport_no' => 'P1111111A']);
        $application = TpcCertificateApplication::factory()->for($this->hospital)->renewal($nurse)->ready()->withStatus('menunggu_semakan')->create();
        $warning = 'No. pasport baharu: P1111111A → P2222222B. Semak salinan pasport.';
        $this->assertNotContains($warning, (new CertificatePresenter($application, $this->unitTpc))->warnings());

        $application->update(['passport_no' => 'P2222222B']);
        $this->assertContains($warning, (new CertificatePresenter($application, $this->unitTpc))->warnings());
        $this->assertContains('No. pasport baharu. Semak salinan pasport.', (new CertificatePresenter($application, User::factory()->create(['role' => 'auditor'])))->warnings());

        $nurse->update(['passport_no' => 'P2222222B']);
        $this->assertNotContains($warning, (new CertificatePresenter($application->fresh(), $this->unitTpc))->warnings());
    }

    /**
     * Return the application, change part of the form and submit it again.
     *
     * @param  array<string, string>  $changes
     */
    private function correct(TpcCertificateApplication $application, array $changes): void
    {
        CertificateWorkflow::returnIncomplete($this->unitTpc, $application, 'Betulkan borang.');
        CertificateWorkflow::saveDraft($this->applicant, $application, ['form_data' => [...$application->form_data, ...$changes], 'declaration_accepted' => true]);
        CertificateWorkflow::submit($this->applicant, $application);
    }

    /**
     * @return array<string, array{0: string, 1: bool}>
     */
    public static function closableStatuses(): array
    {
        return [
            'draf' => ['draf', false],
            'menunggu RM50' => ['menunggu_bayaran_proses', true],
            'semakan' => ['menunggu_semakan', true],
            'tidak lengkap' => ['tidak_lengkap', true],
            'menunggu RM70' => ['menunggu_bayaran_sijil', true],
            'menunggu sijil' => ['menunggu_sijil', true],
            'menunggu pengesahan' => ['menunggu_pengesahan', false],
            'selesai' => ['selesai', false],
        ];
    }

    #[DataProvider('closableStatuses')]
    public function test_unit_tpc_can_close_a_stalled_application_and_free_the_place(string $status, bool $canClose): void
    {
        $application = $this->applicationIn($status);
        $this->assertSame($canClose, CertificateWorkflow::canClose($this->unitTpc, $application));

        try {
            CertificateWorkflow::close($this->unitTpc, $application, 'Hospital tidak meneruskan permohonan.');
        } catch (ValidationException) {
            $this->assertFalse($canClose);
            $this->assertSame($status, $application->fresh()->status);

            return;
        }

        $this->assertTrue($canClose);
        $this->assertSame(['ditutup', 'Hospital tidak meneruskan permohonan.'], [$application->status, $application->outcome_reason]);
        $this->assertSame(0, CertificateSlots::for($this->hospital)->used);
        $this->assertSame('Permohonan TPC ditutup', $this->applicant->notifications()->sole()->data['title']);
    }

    public function test_reviewing_needs_unit_tpc_and_a_reason(): void
    {
        $application = $this->applicationIn('menunggu_semakan');

        foreach ([$this->applicant, User::factory()->registrar()->create(), User::factory()->create(['role' => 'admin'])] as $user) {
            foreach ([
                fn () => CertificateWorkflow::saveReview($user, $application, []),
                fn () => CertificateWorkflow::complete($user, $application),
                fn () => CertificateWorkflow::returnIncomplete($user, $application, 'x'),
                fn () => CertificateWorkflow::close($user, $application, 'x'),
            ] as $change) {
                try {
                    $change();
                    $this->fail("{$user->role} reviewed the application.");
                } catch (HttpException $exception) {
                    $this->assertSame(403, $exception->getStatusCode());
                }
            }
        }

        foreach (['returnIncomplete', 'close'] as $change) {
            try {
                CertificateWorkflow::{$change}($this->unitTpc, $application, '  ');
                $this->fail("{$change} went through without a reason.");
            } catch (ValidationException $exception) {
                $this->assertSame(['reason' => ['Nyatakan alasan.']], $exception->errors());
            }
        }
    }

    private function applicationIn(string $status): TpcCertificateApplication
    {
        return TpcCertificateApplication::factory()->for($this->hospital)->ready()->withStatus($status)->create()->fresh();
    }

    /**
     * @return list<string>
     */
    private function completionErrors(TpcCertificateApplication $application): array
    {
        try {
            CertificateWorkflow::complete($this->unitTpc, $application);
        } catch (ValidationException $exception) {
            return array_keys($exception->errors());
        }

        return [];
    }
}
