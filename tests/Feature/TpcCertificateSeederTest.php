<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\Payment;
use App\Models\TpcCertificate;
use App\Models\TpcCertificateApplication;
use App\Support\Tpc\CertificateCriteria;
use App\Support\Tpc\CertificateSlots;
use Database\Seeders\TpcCertificateSeeder;
use Database\Seeders\TpcQuotaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TpcCertificateSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_covers_the_main_states_and_can_run_twice(): void
    {
        Storage::fake('local');
        $this->travelTo('2027-01-04 09:00:00');

        foreach (range(1, 2) as $run) {
            $this->seed([TpcQuotaSeeder::class, TpcCertificateSeeder::class]);
        }

        $hospital = Facility::query()->where('name', 'Hospital Seri Damai')->sole();
        $applications = TpcCertificateApplication::query()->whereBelongsTo($hospital)->orderBy('id')->get();

        $this->assertSame(
            ['selesai', 'selesai', 'menunggu_pengesahan', 'menunggu_semakan', 'menunggu_bayaran_proses', 'menunggu_semakan'],
            $applications->pluck('status')->all(),
        );
        $this->assertSame(6, TpcCertificateApplication::query()->count());
        $this->assertSame('Kuota 10 · digunakan 5 · baki 5', CertificateSlots::for($hospital)->summary());

        [$ending, $valid] = TpcCertificate::query()->orderBy('expires_on')->get()->all();
        $this->assertSame(['2027-02-15', 'Hampir tamat'], [$ending->expires_on->toDateString(), $ending->statusLabel()]);
        $this->assertSame(['2028-01-03', 'Sah'], [$valid->expires_on->toDateString(), $valid->statusLabel()]);

        // The one that is ending looks a year old everywhere, not only on the certificate.
        $this->assertSame('2026-02-16', $ending->starts_on->toDateString());
        $this->assertSame('2026-02-16', $ending->application->submitted_at->toDateString());
        $this->assertSame('2026-02-16', $ending->nurse->first_certified_on->toDateString());
        $this->assertSame(['2026-02-16'], $ending->application->events()->pluck('created_at')->map->toDateString()->unique()->values()->all());
        $this->assertSame(['2026-02-16'], $ending->application->payments()->pluck('paid_at')->map->toDateString()->unique()->values()->all());

        $this->assertSame(9, Payment::query()->count());
        $this->assertNotSame([], CertificateCriteria::warnings($applications[3]));

        foreach ($applications as $application) {
            Storage::disk('local')->assertExists(array_merge(...array_values($application->attachments)));
        }

        Storage::disk('local')->assertExists([$ending->card_path, $ending->letter_path, $valid->card_path, $valid->letter_path]);
    }
}
