<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\TpcQuota;
use App\Models\TpcQuotaApplication;
use App\Support\Tpc\QuotaLetter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TpcQuotaLetterTest extends TestCase
{
    use RefreshDatabase;

    private Facility $hospital;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-28 09:00:00');
        $this->hospital = Facility::factory()->privateHospital()->create(['name' => 'Hospital Seri Damai']);
    }

    public function test_approval_letter_states_the_count_the_period_and_who_decided(): void
    {
        $application = TpcQuotaApplication::factory()->for($this->hospital)->ready()->decided()->create(['registrar_name' => 'Puan Pendaftar']);
        $quota = TpcQuota::factory()->for($this->hospital)->create(['count' => 10, 'starts_on' => '2026-12-28', 'expires_on' => '2029-12-27']);

        $html = $this->letter($application, $quota);

        foreach ([
            $application->reference_no, 'Hospital Seri Damai', 'Jalan Damai 1, 50450 Kuala Lumpur', 'Kuota Baharu JTWA',
            'DILULUSKAN', '10 orang', '28/12/2026 hingga 27/12/2029', 'Puan Pendaftar', '28/12/2026',
        ] as $text) {
            $this->assertStringContainsString($text, $html);
        }

        $this->assertStringNotContainsString('DRAF', $html);
        $this->assertStringNotContainsString('TIDAK DILULUSKAN', $html);
    }

    public function test_draft_letter_is_marked_and_names_no_registrar(): void
    {
        $application = TpcQuotaApplication::factory()->for($this->hospital)->ready()->awaitingDecision()->create();

        $html = $this->letter($application, null, isDraft: true);

        $this->assertStringContainsString('DRAF', $html);
        $this->assertStringContainsString('10 orang', $html);
        $this->assertStringContainsString('berkuat kuasa dari tarikh keputusan', $html);
        $this->assertStringContainsString('Belum diputuskan', $html);
    }

    public function test_draft_renewal_and_addition_state_which_period_applies(): void
    {
        $renewal = TpcQuotaApplication::factory()->for($this->hospital)->renewal()->ready()->awaitingDecision()->create();
        $addition = TpcQuotaApplication::factory()->for($this->hospital)->addition()->ready()->awaitingDecision()->create(['base_quota_count' => 7]);

        $this->assertStringContainsString('bersambung dari tarikh tamat kuota semasa', $this->letter($renewal, null, isDraft: true));

        $html = $this->letter($addition, null, isDraft: true);
        $this->assertStringContainsString('Tambahan 10 orang', $html);
        $this->assertStringContainsString('Jumlah kuota 17 orang', $html);
        $this->assertStringContainsString('Tarikh tamat kuota semasa dikekalkan', $html);
    }

    public function test_addition_letter_states_the_addition_and_the_new_total(): void
    {
        $application = TpcQuotaApplication::factory()->for($this->hospital)->addition()->ready()->decided()->create(['approved_count' => 5]);
        $quota = TpcQuota::factory()->for($this->hospital)->expiringOn('2027-06-30')->create(['count' => 15]);

        $html = $this->letter($application, $quota);

        $this->assertStringContainsString('Tambahan 5 orang', $html);
        $this->assertStringContainsString('Jumlah kuota 15 orang', $html);
        $this->assertStringContainsString('30/06/2027', $html);
    }

    public function test_rejection_letter_gives_the_reason_and_no_quota(): void
    {
        $application = TpcQuotaApplication::factory()->for($this->hospital)->ready()->decided('tidak_lulus')
            ->create(['decision_reason' => 'Laporan iklan tidak mencukupi.']);

        $html = $this->letter($application, null);

        $this->assertStringContainsString('TIDAK DILULUSKAN', $html);
        $this->assertStringContainsString('Laporan iklan tidak mencukupi.', $html);
        $this->assertStringNotContainsString(' orang', $html);
        $this->assertStringNotContainsString('hingga', $html);
    }

    public function test_facility_details_are_escaped(): void
    {
        $application = TpcQuotaApplication::factory()->for($this->hospital)->ready()->decided()->create();
        $application->facility->update(['name' => '<b>X</b>']);
        $application->update(['form_data' => [...$application->form_data, 'alamat' => "Baris 1\n<script>1</script>"]]);

        $html = $this->letter($application, null);

        $this->assertStringContainsString('&lt;b&gt;X&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    public function test_letter_is_addressed_to_the_registered_facility_not_the_name_typed_in_the_form(): void
    {
        $application = TpcQuotaApplication::factory()->for($this->hospital)->ready()->decided()->create();
        $application->update(['form_data' => [...$application->form_data, 'nama' => 'Hospital Lain']]);

        $html = $this->letter($application, null);

        $this->assertStringContainsString('Hospital Seri Damai', $html);
        $this->assertStringNotContainsString('Hospital Lain', $html);
    }

    public function test_letter_is_stored_as_a_pdf_on_the_private_disk(): void
    {
        Storage::fake('local');
        $application = TpcQuotaApplication::factory()->for($this->hospital)->ready()->decided()->create();

        $path = QuotaLetter::store($application, null);

        $this->assertSame("tpc/kuota/{$application->id}/surat-keputusan.pdf", $path);
        $this->assertStringStartsWith('%PDF', Storage::disk('local')->get($path));
    }

    private function letter(TpcQuotaApplication $application, ?TpcQuota $quota, bool $isDraft = false): string
    {
        return view('reports.tpc-quota-letter', QuotaLetter::data($application, $quota, $isDraft))->render();
    }
}
