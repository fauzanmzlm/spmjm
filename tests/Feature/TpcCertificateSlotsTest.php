<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\TpcCertificate;
use App\Models\TpcCertificateApplication;
use App\Models\TpcNurse;
use App\Models\TpcQuota;
use App\Support\Tpc\CertificateSlots;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TpcCertificateSlotsTest extends TestCase
{
    use RefreshDatabase;

    private Facility $hospital;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-04 09:00:00');
        $this->hospital = Facility::factory()->privateHospital()->create();
    }

    public function test_each_nurse_uses_one_place(): void
    {
        TpcQuota::factory()->for($this->hospital)->create(['count' => 10]);

        $renewing = TpcNurse::factory()->create(['passport_no' => 'P0000001']);
        TpcCertificate::factory()->for($this->hospital)->for($renewing, 'nurse')->startingOn('2026-02-01')->create();
        TpcCertificate::factory()->for($this->hospital)->for($renewing, 'nurse')->startingOn('2027-02-01')->create();
        TpcCertificateApplication::factory()->for($this->hospital)->renewal($renewing)
            ->withStatus('menunggu_semakan')->create(['passport_no' => 'P9999999']);

        $new = TpcCertificateApplication::factory()->for($this->hospital)->withStatus('menunggu_bayaran_proses')->create();

        $slots = CertificateSlots::for($this->hospital);
        $this->assertSame([10, 2, 8], [$slots->quota, $slots->used, $slots->remaining()]);
        $this->assertSame('Kuota 10 · digunakan 2 · baki 8', $slots->summary());
        $this->assertSame(1, CertificateSlots::for($this->hospital, except: $new)->used);
    }

    public function test_drafts_finished_applications_and_ended_certificates_leave_their_place(): void
    {
        TpcQuota::factory()->for($this->hospital)->create(['count' => 10]);

        foreach (['draf', 'selesai', 'tidak_disahkan', 'ditutup'] as $status) {
            TpcCertificateApplication::factory()->for($this->hospital)->withStatus($status)->create();
        }

        TpcCertificate::factory()->for($this->hospital)->startingOn('2026-01-04')->create();
        TpcCertificate::factory()->for($this->hospital)->startingOn('2026-06-01')->cancelled()->create();
        TpcCertificate::factory()->startingOn('2026-06-01')->create();
        $this->assertSame(0, CertificateSlots::for($this->hospital)->used);

        TpcCertificate::factory()->for($this->hospital)->startingOn('2026-01-05')->create();
        $this->assertSame(1, CertificateSlots::for($this->hospital)->used, 'masih sah pada hari terakhir');
    }

    public function test_a_quota_that_has_ended_leaves_no_places(): void
    {
        TpcQuota::factory()->for($this->hospital)->expiringOn('2027-01-03')->create();
        TpcCertificate::factory()->for($this->hospital)->startingOn('2026-06-01')->create();

        $slots = CertificateSlots::for($this->hospital);
        $this->assertSame([0, 1, 0], [$slots->quota, $slots->used, $slots->remaining()]);
    }
}
