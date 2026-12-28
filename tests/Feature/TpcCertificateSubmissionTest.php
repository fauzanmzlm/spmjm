<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\Payment;
use App\Models\TpcCertificate;
use App\Models\TpcCertificateApplication;
use App\Models\TpcNurse;
use App\Models\TpcQuota;
use App\Models\User;
use App\Support\Tpc\CertificateWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class TpcCertificateSubmissionTest extends TestCase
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
        $this->applicant = User::factory()->facilityUser($this->hospital)->create();
        $this->unitTpc = User::factory()->unitTpc()->create();
        TpcQuota::factory()->for($this->hospital)->create();
    }

    public function test_first_submission_opens_the_rm50_bill(): void
    {
        $application = $this->readyApplication();

        CertificateWorkflow::submit($this->applicant, $application);

        $this->assertSame(['menunggu_bayaran_proses', 'TPC-NT-2027-0001'], [$application->status, $application->reference_no]);
        $this->assertSame([['TPC-PROSES', 5000]], $application->payments->map(fn (Payment $payment): array => [$payment->code, $payment->amount_sen])->all());
        $this->assertSame([['01', 'Permohonan dihantar']], $application->events->map(fn ($event): array => [$event->step, $event->action])->all());
        $this->assertSame(0, $this->unitTpc->notifications()->count());

        $second = $this->readyApplication();
        CertificateWorkflow::submit($this->applicant, $second);
        $this->assertSame('TPC-NT-2027-0002', $second->reference_no);
    }

    public function test_missing_fields_and_attachments_are_listed_together(): void
    {
        $application = CertificateWorkflow::start($this->applicant, 'NT');

        $errors = $this->submissionErrors($application);

        $this->assertCount(20 + 10 + 3, $errors);
        $this->assertSame(['Medan ini wajib diisi.'], $errors['form_data.pasport']);
        $this->assertSame(['Muat naik lampiran ini.'], $errors['attachments.lesen_amalan']);
        $this->assertSame(['Tandakan pengakuan ini.'], $errors['declaration_accepted']);
        $this->assertArrayNotHasKey('form_data.nama_sebelum_kahwin', $errors);
        $this->assertArrayNotHasKey('form_data.pos_basik', $errors);
        $this->assertArrayNotHasKey('attachments.sijil_mengajar', $errors);
        $this->assertArrayNotHasKey('attachments.vor', $errors);
        $this->assertSame('draf', $application->fresh()->status);
    }

    public function test_impossible_answers_are_refused(): void
    {
        $application = $this->readyApplication([
            'tarikh_lahir' => '2027-01-05',
            'emel' => 'bukan e-mel',
            'jantina' => 'x',
            'kelayakan' => 'x',
            'latihan_mula' => '2014-05-01',
            'latihan_tamat' => '2014-04-30',
            'pengalaman_tahun' => 'lama',
            'tarikh_daftar_asal' => '2027-02-01',
        ]);

        $this->assertEqualsCanonicalizing([
            'form_data.tarikh_lahir', 'form_data.emel', 'form_data.jantina', 'form_data.kelayakan', 'form_data.latihan_tamat',
            'form_data.pengalaman_tahun', 'form_data.tarikh_daftar_asal',
        ], array_keys($this->submissionErrors($application)));
    }

    public function test_photo_must_be_one_readable_image(): void
    {
        $application = $this->readyApplication();
        $photo = $application->attachments['gambar'][0];

        Storage::disk('local')->put($photo, 'bukan gambar');
        $this->assertSame(['Gambar mesti satu fail JPG atau PNG yang boleh dibuka.'], $this->submissionErrors($application)['attachments.gambar']);

        $application->update(['attachments' => [...$application->attachments, 'gambar' => [$photo, $photo]]]);
        $this->assertSame(['attachments.gambar'], array_keys($this->submissionErrors($application)));
    }

    public function test_teaching_certificate_is_required_for_institutions_only(): void
    {
        $college = Facility::factory()->college()->create();
        TpcQuota::factory()->for($college)->create();
        $application = TpcCertificateApplication::factory()->college($college)->ready()->create();
        $attachments = $application->attachments;
        unset($attachments['sijil_mengajar']);
        $application->update(['attachments' => $attachments]);

        $this->assertSame(['attachments.sijil_mengajar'], array_keys($this->submissionErrors($application, User::factory()->facilityUser($college)->create())));
    }

    public function test_renewal_asks_for_the_older_certificate_only_when_the_nurse_is_not_on_record(): void
    {
        $legacy = CertificateWorkflow::start($this->applicant, 'RT');
        $errors = array_keys($this->submissionErrors($legacy));

        foreach (['legacy_tpc_no', 'legacy_expires_on', 'legacy_first_certified_on', 'attachments.kad_lama', 'attachments.visa', 'form_data.alamat_surat'] as $field) {
            $this->assertContains($field, $errors);
        }

        $this->assertNotContains('form_data.institusi_latihan', $errors);
        $this->assertNotContains('attachments.cv', $errors);

        $known = CertificateWorkflow::start($this->applicant, 'RT', $this->certifiedNurse());
        $errors = array_keys($this->submissionErrors($known));

        $this->assertNotContains('legacy_tpc_no', $errors);
        $this->assertNotContains('attachments.kad_lama', $errors);
        $this->assertContains('attachments.gambar', $errors);
    }

    public function test_older_tpc_number_must_look_like_one(): void
    {
        $application = TpcCertificateApplication::factory()->for($this->hospital)->renewal()->ready()->create();

        CertificateWorkflow::saveDraft($this->applicant, $application, ['legacy_tpc_no' => ' t 2468 ']);
        $this->assertSame('T2468', $application->legacy_tpc_no);

        CertificateWorkflow::saveDraft($this->applicant, $application, ['legacy_tpc_no' => '2468']);
        $this->assertSame(['legacy_tpc_no' => ['No. TPC bermula dengan T dan 4 hingga 6 digit, contohnya T1234.']], $this->submissionErrors($application));
    }

    /**
     * New numbers follow the highest one on record, so a slip of the finger here would move the numbers of every hospital.
     */
    public function test_older_tpc_number_must_be_below_the_first_one_of_this_system(): void
    {
        config(['spmjm.tpc.first_number' => 5517]);
        $application = TpcCertificateApplication::factory()->for($this->hospital)->renewal()->ready()->create();

        foreach (['T5517', 'T24680'] as $number) {
            $application->update(['legacy_tpc_no' => $number]);
            $this->assertSame(['legacy_tpc_no' => ['Sijil sebelum sistem ini bernombor T5516 ke bawah. Semak semula nombor pada kad.']], $this->submissionErrors($application));
        }

        $application->update(['legacy_tpc_no' => 'T1234567890123456789']);
        $this->assertSame(['No. TPC bermula dengan T dan 4 hingga 6 digit, contohnya T1234.'], $this->submissionErrors($application)['legacy_tpc_no']);

        $application->update(['legacy_tpc_no' => 'T5516']);
        $this->assertSame([], $this->submissionErrors($application));
    }

    public function test_renewal_starts_with_the_nurse_on_record_and_keeps_their_identity(): void
    {
        $nurse = $this->certifiedNurse();
        $application = CertificateWorkflow::start($this->applicant, 'RT', $nurse);

        $this->assertSame([$nurse->id, $nurse->name, $nurse->passport_no], [$application->tpc_nurse_id, $application->nurse_name, $application->passport_no]);
        $this->assertSame($nurse->mailing_address, $application->form_data['alamat_surat']);
        $this->assertTrue(CertificateWorkflow::start($this->applicant, 'RT', $nurse)->is($application), 'draf yang sama dibuka semula');

        CertificateWorkflow::saveDraft($this->applicant, $application, ['form_data' => [
            'nama' => 'Orang Lain', 'warganegara' => 'India', 'jantina' => 'Lelaki', 'tarikh_lahir' => '2000-01-01',
            'pasport' => 'p 7654321 b', 'telefon' => '019-1112222', 'medan_palsu' => 'x',
        ]]);

        $this->assertSame(
            [$nurse->name, 'Filipina', 'Perempuan', '1992-03-10', 'P7654321B', '019-1112222'],
            array_map(fn (string $field): mixed => $application->form_data[$field], ['nama', 'warganegara', 'jantina', 'tarikh_lahir', 'pasport', 'telefon']),
        );
        $this->assertArrayNotHasKey('medan_palsu', $application->form_data);
        $this->assertSame([$nurse->name, 'P7654321B'], [$application->nurse_name, $application->passport_no]);
    }

    /**
     * The new period follows the end of the previous certificate, so for a nurse on record nobody may type that date.
     */
    public function test_older_certificate_details_are_only_kept_for_a_nurse_who_is_not_on_record(): void
    {
        $older = ['legacy_tpc_no' => 'T2468', 'legacy_expires_on' => '2030-01-01', 'legacy_first_certified_on' => '2025-01-01'];

        foreach ([CertificateWorkflow::start($this->applicant, 'NT'), CertificateWorkflow::start($this->applicant, 'RT', $this->certifiedNurse())] as $application) {
            CertificateWorkflow::saveDraft($this->applicant, $application, $older);
            $this->assertSame([null, null, null], [$application->legacy_tpc_no, $application->legacy_expires_on, $application->legacy_first_certified_on]);
        }

        $legacy = CertificateWorkflow::start($this->applicant, 'RT');
        CertificateWorkflow::saveDraft($this->applicant, $legacy, $older);
        $this->assertSame('T2468', $legacy->legacy_tpc_no);
    }

    public function test_reopening_before_payment_returns_to_draft_and_keeps_number_and_bill(): void
    {
        $application = $this->readyApplication();
        CertificateWorkflow::submit($this->applicant, $application);
        $bill = $application->payments()->sole();

        CertificateWorkflow::reopen($this->applicant, $application);
        $this->assertSame(['draf', false], [$application->status, $application->declaration_accepted]);

        CertificateWorkflow::saveDraft($this->applicant, $application, ['declaration_accepted' => true]);
        CertificateWorkflow::submit($this->applicant, $application);

        $this->assertSame(['menunggu_bayaran_proses', 'TPC-NT-2027-0001'], [$application->status, $application->reference_no]);
        $this->assertTrue($application->payments()->sole()->is($bill));
    }

    public function test_draft_and_unpaid_application_can_be_deleted_with_bill_and_files(): void
    {
        $application = $this->readyApplication();
        CertificateWorkflow::submit($this->applicant, $application);
        $photo = $application->attachments['gambar'][0];
        Storage::disk('local')->assertExists($photo);

        CertificateWorkflow::deleteDraft($this->applicant, $application);

        $this->assertSame([0, 0], [TpcCertificateApplication::query()->count(), Payment::query()->count()]);
        Storage::disk('local')->assertMissing($photo);
    }

    public function test_paid_application_cannot_be_edited_deleted_or_reopened(): void
    {
        $application = $this->readyApplication();
        $openedInAnotherTab = TpcCertificateApplication::query()->find($application->id);
        $application->update(['status' => 'menunggu_semakan']);

        foreach (['saveDraft' => [['xpats_ref' => 'X1']], 'submit' => [], 'reopen' => [], 'deleteDraft' => []] as $change => $arguments) {
            try {
                CertificateWorkflow::{$change}($this->applicant, $openedInAnotherTab, ...$arguments);
                $this->fail("{$change} was allowed.");
            } catch (ValidationException $exception) {
                $this->assertSame('Permohonan ini telah dikemas kini. Muat semula halaman.', $exception->getMessage(), $change);
            }
        }

        $this->assertFalse(CertificateWorkflow::canEdit($this->applicant, $application));
        $this->assertFalse(CertificateWorkflow::canReopen($this->applicant, $application));
        $this->assertFalse(CertificateWorkflow::canDelete($this->applicant, $application));
    }

    public function test_attachment_of_another_application_or_of_the_tpc_unit_is_refused(): void
    {
        $application = $this->readyApplication();
        $other = $this->readyApplication();

        foreach ([
            ['pasport' => [$other->attachments['pasport'][0]]],
            ['pasport' => ["{$application->storageDirectory()}/../{$other->id}/pasport.pdf"]],
            ['vor' => ["{$application->storageDirectory()}/vor.pdf"]],
        ] as $attachments) {
            try {
                CertificateWorkflow::saveDraft($this->applicant, $application, ['attachments' => $attachments]);
                $this->fail('A foreign file was accepted.');
            } catch (ValidationException $exception) {
                $this->assertSame(['attachments.'.array_key_first($attachments)], array_keys($exception->errors()));
            }
        }
    }

    public function test_only_the_facility_itself_may_change_the_application(): void
    {
        $application = $this->readyApplication();
        $stranger = User::factory()->facilityUser(Facility::factory()->privateHospital()->create())->create();

        foreach ([$stranger, $this->unitTpc] as $user) {
            foreach ([
                fn () => CertificateWorkflow::saveDraft($user, $application, ['xpats_ref' => 'X1']),
                fn () => CertificateWorkflow::submit($user, $application),
                fn () => CertificateWorkflow::reopen($user, $application),
                fn () => CertificateWorkflow::deleteDraft($user, $application),
            ] as $change) {
                try {
                    $change();
                    $this->fail('An outsider changed the application.');
                } catch (HttpException $exception) {
                    $this->assertSame(403, $exception->getStatusCode());
                }
            }
        }
    }

    public function test_renewal_of_a_nurse_of_another_facility_cannot_be_started(): void
    {
        $nurse = TpcNurse::factory()->create();
        TpcCertificate::factory()->for($nurse, 'nurse')->startingOn('2026-03-01')->create();

        $this->expectException(ValidationException::class);
        CertificateWorkflow::start($this->applicant, 'RT', $nurse);
    }

    /**
     * @param  array<string, mixed>  $formData
     */
    private function readyApplication(array $formData = []): TpcCertificateApplication
    {
        return TpcCertificateApplication::factory()->for($this->hospital)->ready($formData)->create();
    }

    private function certifiedNurse(): TpcNurse
    {
        $nurse = TpcNurse::factory()->create();
        TpcCertificate::factory()->for($this->hospital)->for($nurse, 'nurse')->startingOn('2026-03-01')->create();

        return $nurse;
    }

    /**
     * @return array<string, list<string>>
     */
    private function submissionErrors(TpcCertificateApplication $application, ?User $user = null): array
    {
        try {
            CertificateWorkflow::submit($user ?? $this->applicant, $application);
        } catch (ValidationException $exception) {
            return $exception->errors();
        }

        return [];
    }
}
