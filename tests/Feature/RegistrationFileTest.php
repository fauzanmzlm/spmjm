<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Facility;
use App\Models\Nurse;
use App\Models\NurseLicense;
use App\Models\Payment;
use App\Models\RegistrationApplication;
use App\Models\User;
use App\Models\Ward;
use App\Support\PaymentLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistrationFileTest extends TestCase
{
    use RefreshDatabase;

    private Facility $facility;

    private Ward $ward;

    private RegistrationApplication $application;

    private NurseLicense $license;

    private Payment $payment;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->facility = Facility::factory()->create();
        $this->ward = Ward::query()->create(['facility_id' => $this->facility->id, 'code' => 'W-1', 'name' => 'Wad 1']);
        $nurse = Nurse::factory()->create(['facility_id' => $this->facility->id, 'ward_id' => $this->ward->id]);
        $this->application = RegistrationApplication::factory()->for($nurse)->withStatus('selesai')->create([
            'reference_no' => 'PA-NA-2027-0001',
            'attachments' => ['kad_pengenalan' => ['pendaftaran/1/ic.pdf']],
            'attachment_names' => ['kad_pengenalan' => ['pendaftaran/1/ic.pdf' => 'Kad Pengenalan.pdf']],
        ]);
        $this->license = NurseLicense::factory()->for($nurse)->apc(2028)->create([
            'registration_application_id' => $this->application->id,
            'license_no' => '1/2028',
            'document_path' => 'pendaftaran/1/dokumen.pdf',
        ]);
        $this->payment = PaymentLedger::open($this->application, 'APC', 'Denda', 1000);
        Storage::disk('local')->put('pendaftaran/1/ic.pdf', '%PDF-ic');
        Storage::disk('local')->put('pendaftaran/1/dokumen.pdf', '%PDF-sijil');
    }

    /**
     * @param  array{0: int, 1: int, 2: int}  $expected  attachment, document and bill
     */
    #[DataProvider('accounts')]
    public function test_each_account_downloads_only_what_its_role_covers(string $account, array $expected): void
    {
        $this->actingAs($this->account($account));

        $this->assertSame($expected, array_map(fn (string $url): int => $this->get($url)->getStatusCode(), [
            $this->attachmentUrl(),
            $this->documentUrl(),
            route('registration.payment', [$this->application, $this->payment]),
        ]));
    }

    /**
     * @return array<string, array{0: string, 1: array{0: int, 1: int, 2: int}}>
     */
    public static function accounts(): array
    {
        return [
            'applicant' => ['applicant', [200, 200, 200]],
            'matron of the ward' => ['matron', [200, 200, 200]],
            'HR of the facility' => ['hr', [200, 200, 200]],
            'APC unit' => ['unitApc', [200, 200, 200]],
            'registrar' => ['registrar', [200, 200, 200]],
            'admin' => ['admin', [403, 403, 200]],
            'national auditor' => ['auditor', [403, 403, 200]],
            'matron of another ward' => ['otherMatron', [403, 403, 403]],
            'private facility' => ['facility', [403, 403, 403]],
        ];
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get($this->documentUrl())->assertRedirect();
    }

    public function test_downloads_keep_the_original_name_and_are_audited(): void
    {
        $this->actingAs($this->account('unitApc'));

        $this->get($this->attachmentUrl())->assertDownload('Kad Pengenalan.pdf');
        $document = $this->get($this->documentUrl());

        $this->assertSame('%PDF-sijil', $document->streamedContent());
        $this->assertStringContainsString('1-2028.pdf', $document->headers->get('Content-Disposition'));
        $this->assertSame(2, AuditLog::query()->where('action', 'download')->count());
    }

    /**
     * Regional auditors read the audit log, and the name of an attachment tells why a RON was asked for.
     */
    public function test_the_audit_log_never_tells_why_a_ron_was_asked_for(): void
    {
        $ron = RegistrationApplication::factory()->for($this->application->nurse)->ron()->withStatus('menunggu_semakan')->create([
            'form_data' => ['sebab' => 'cuti_sakit', 'butiran_sebab' => 'Kanser'],
            'attachments' => ['surat_cuti_sakit' => ['pendaftaran/1/ic.pdf']],
        ]);

        $this->actingAs($this->account('unitApc'))->get(route('registration.attachment', [$ron, 'surat_cuti_sakit', 0]))->assertOk();
        $this->get($this->attachmentUrl())->assertOk();

        $this->assertSame(['lampiran', 'kad_pengenalan'], AuditLog::query()->where('action', 'download')->orderBy('id')->get()->pluck('meta.lampiran')->all());
    }

    public function test_unknown_files_and_payments_of_another_application_are_not_found(): void
    {
        $this->actingAs($this->account('applicant'));
        $other = PaymentLedger::open(RegistrationApplication::factory()->create(), 'APC', 'Denda', 1000);

        $this->get(route('registration.payment', [$this->application, $other]))->assertNotFound();
        $this->get(route('registration.attachment', [$this->application, 'kad_pengenalan', 7]))->assertNotFound();
        $this->get(route('registration.attachment', [$this->application, 'tiada', 0]))->assertNotFound();
        Storage::disk('local')->delete('pendaftaran/1/dokumen.pdf');
        $this->get($this->documentUrl())->assertNotFound();
    }

    public function test_only_the_registrar_previews_the_document_before_approval(): void
    {
        $this->license->delete();
        $this->application->update(['status' => 'menunggu_kelulusan']);

        $this->actingAs($this->account('registrar'))->get($this->documentUrl())->assertOk()->assertHeader('Content-Type', 'application/pdf');

        foreach (['applicant', 'matron', 'unitApc'] as $account) {
            $this->actingAs($this->account($account))->get($this->documentUrl())->assertForbidden();
        }

        $this->application->update(['status' => 'menunggu_semakan']);
        $this->actingAs($this->account('registrar'))->get($this->documentUrl())->assertForbidden();
    }

    public function test_a_cancelled_licence_is_kept_from_the_nurse_but_not_from_the_board(): void
    {
        $this->license->update(['status' => NurseLicense::STATUS_CANCELLED]);

        $this->actingAs($this->account('applicant'))->get($this->documentUrl())->assertForbidden();
        $this->actingAs($this->account('unitApc'))->get($this->documentUrl())->assertOk();
    }

    private function attachmentUrl(): string
    {
        return route('registration.attachment', [$this->application, 'kad_pengenalan', 0]);
    }

    private function documentUrl(): string
    {
        return route('registration.document', $this->application);
    }

    private function account(string $account): User
    {
        $elsewhere = fn (): Facility => Facility::factory()->create();

        return match ($account) {
            'applicant' => User::query()->firstWhere('nurse_id', $this->application->nurse_id) ?? User::factory()->nurseUser($this->application->nurse)->create(),
            'matron' => User::factory()->matron($this->ward)->create(),
            'otherMatron' => User::factory()->matron(Ward::query()->create(['facility_id' => $elsewhere()->id, 'code' => 'W-9', 'name' => 'Wad 9']))->create(),
            'hr' => User::factory()->hr($this->facility)->create(),
            'unitApc' => User::factory()->unitApc()->create(),
            'registrar' => User::factory()->registrar()->create(),
            'facility' => User::factory()->facilityUser($elsewhere())->create(),
            default => User::factory()->create(['role' => $account]),
        };
    }
}
