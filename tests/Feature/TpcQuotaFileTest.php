<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Facility;
use App\Models\TpcQuotaApplication;
use App\Models\User;
use App\Support\Tpc\QuotaWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TpcQuotaFileTest extends TestCase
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
    }

    public function test_attachment_downloads_under_its_original_name_and_is_audited(): void
    {
        $application = $this->submitted();

        foreach ([
            $this->applicant,
            $this->unitTpc,
            User::factory()->registrar()->create(),
            User::factory()->create(['role' => 'admin']),
        ] as $user) {
            AuditLog::query()->delete();

            $this->actingAs($user)
                ->get($this->attachmentUrl($application))
                ->assertOk()
                ->assertDownload('Fail lesen.pdf');

            $this->assertSame(1, AuditLog::query()->where('action', 'download')->where('target_id', $application->id)->count());
        }
    }

    public function test_attachments_are_closed_to_everyone_else(): void
    {
        $application = $this->submitted();

        $this->get($this->attachmentUrl($application))->assertRedirect('/admin/login');

        foreach ([
            User::factory()->facilityUser(Facility::factory()->privateHospital()->create())->create(),
            User::factory()->facilityUser(null)->create(),
            User::factory()->create(['role' => 'hr']),
            User::factory()->create(['role' => 'nurse']),
            User::factory()->facilityUser($this->hospital)->inactive()->create(),
        ] as $user) {
            $this->actingAs($user)->get($this->attachmentUrl($application))->assertForbidden();
            $this->actingAs($user)->get(route('tpc.quota.letter', $application))->assertForbidden();
        }
    }

    public function test_draft_attachments_are_not_yet_open_to_the_unit(): void
    {
        $draft = TpcQuotaApplication::factory()->for($this->hospital)->ready()->create();

        $this->actingAs($this->unitTpc)->get($this->attachmentUrl($draft))->assertForbidden();
    }

    public function test_unknown_attachment_is_not_found(): void
    {
        $application = $this->submitted();
        $this->actingAs($this->unitTpc);

        $this->get($this->attachmentUrl($application, 'teaching_permit'))->assertNotFound();
        $this->get($this->attachmentUrl($application, 'lesen', 1))->assertNotFound();
        $this->get($this->attachmentUrl($application, 'iklan'))->assertNotFound();
    }

    public function test_an_original_name_with_slashes_can_still_be_downloaded(): void
    {
        $application = $this->submitted();
        $path = $application->attachments['lesen'][0];
        $application->update(['attachment_names' => ['lesen' => [$path => 'C:\\fail\\lesen/2027 100%.pdf']]]);

        $this->actingAs($this->unitTpc)->get($this->attachmentUrl($application))->assertOk();
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function statesBeforeTheLetterIsSent(): array
    {
        return ['menunggu kelulusan' => ['awaitingDecision'], 'diputuskan' => ['decided']];
    }

    #[DataProvider('statesBeforeTheLetterIsSent')]
    public function test_letter_is_open_to_the_ministry_but_not_the_facility_before_it_is_sent(string $state): void
    {
        $application = TpcQuotaApplication::factory()->for($this->hospital)->ready()->{$state}()->create();

        foreach ([$this->unitTpc, User::factory()->registrar()->create()] as $user) {
            $response = $this->actingAs($user)->get(route('tpc.quota.letter', $application))->assertOk();

            $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
            $this->assertStringStartsWith('%PDF', $response->getContent());
        }

        $this->actingAs($this->applicant)->get(route('tpc.quota.letter', $application))->assertForbidden();
        $this->assertNull($application->fresh()->received_at);
    }

    public function test_there_is_no_letter_before_one_is_prepared(): void
    {
        $this->actingAs($this->unitTpc)->get(route('tpc.quota.letter', $this->submitted()))->assertNotFound();
    }

    public function test_facility_opens_the_frozen_letter_and_receipt_is_recorded_once(): void
    {
        $application = $this->sent();
        Storage::disk('local')->put($application->letter_path, '%PDF salinan beku');

        $this->actingAs($this->unitTpc)->get(route('tpc.quota.letter', $application))->assertOk();
        $this->assertNull($application->fresh()->received_at);

        foreach (['2027-01-05 10:00:00', '2027-01-06 10:00:00'] as $openedAt) {
            $this->travelTo($openedAt);
            $response = $this->actingAs($this->applicant)->get(route('tpc.quota.letter', $application))->assertOk();
            $this->assertSame('%PDF salinan beku', $response->streamedContent());
        }

        $this->assertSame('2027-01-05', $application->fresh()->received_at->toDateString());
        $this->assertSame(1, $application->events()->where('step', '08')->count());
    }

    private function submitted(): TpcQuotaApplication
    {
        $application = TpcQuotaApplication::factory()->for($this->hospital)->ready()->inReview()->create();
        Storage::disk('local')->put($application->attachments['lesen'][0], 'kandungan lesen');

        return $application;
    }

    private function sent(): TpcQuotaApplication
    {
        $application = TpcQuotaApplication::factory()->for($this->hospital)->ready()->decided()->create();
        QuotaWorkflow::sendLetter($this->unitTpc, $application);

        return $application;
    }

    private function attachmentUrl(TpcQuotaApplication $application, string $kind = 'lesen', int $index = 0): string
    {
        return route('tpc.quota.attachment', ['application' => $application, 'kind' => $kind, 'index' => $index]);
    }
}
