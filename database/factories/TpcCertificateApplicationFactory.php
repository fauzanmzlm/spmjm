<?php

namespace Database\Factories;

use App\Models\Facility;
use App\Models\TpcCertificateApplication;
use App\Models\TpcNurse;
use App\Support\Tpc\CertificateFormCatalog;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * An NT draft of a private hospital for a nurse who has never held a TPC.
 *
 * @extends Factory<TpcCertificateApplication>
 */
class TpcCertificateApplicationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => 'NT',
            'quota_form' => 'GLO-1',
            'facility_id' => Facility::factory()->privateHospital(),
            'status' => TpcCertificateApplication::STATUS_DRAFT,
            'nurse_name' => 'Maria Santos '.fake()->unique()->numberBetween(1, 99999),
            'passport_no' => fake()->unique()->regexify('P[0-9]{7}[A-Z]'),
            'nationality' => 'Filipina',
        ];
    }

    /**
     * A renewal of a nurse on record, or of an older certificate when no nurse is given.
     */
    public function renewal(?TpcNurse $nurse = null): static
    {
        return $this->state(fn (): array => $nurse ? [
            'type' => 'RT',
            'tpc_nurse_id' => $nurse->id,
            'nurse_name' => $nurse->name,
            'passport_no' => $nurse->passport_no,
            'nationality' => $nurse->nationality,
        ] : [
            'type' => 'RT',
            'legacy_tpc_no' => 'T4321',
            'legacy_expires_on' => now()->addMonths(2)->toDateString(),
            'legacy_first_certified_on' => now()->subYears(2)->toDateString(),
        ]);
    }

    /**
     * An elective placement of three months.
     */
    public function elective(): static
    {
        return $this->state(fn (): array => ['type' => 'ET']);
    }

    /**
     * Every field and attachment filled in, with a real photo on the private disk because the card prints it. Tests
     * that use this state must fake that disk.
     *
     * @param  array<string, mixed>  $formData
     */
    public function ready(array $formData = []): static
    {
        return $this
            ->state(fn (): array => [
                'declaration_name' => 'Aminah binti Yusof',
                'declaration_position' => 'Ketua Sumber Manusia',
                'declaration_accepted' => true,
            ])
            ->afterCreating(function (TpcCertificateApplication $application) use ($formData): void {
                $form = array_intersect_key([
                    ...self::completeForm(),
                    'nama' => $application->nurse_name,
                    'pasport' => $application->passport_no,
                    'warganegara' => $application->nationality,
                    ...$formData,
                ], array_flip(CertificateFormCatalog::fieldsFor($application->type)));

                $paths = [];
                $names = [];

                foreach (CertificateFormCatalog::requiredAttachments($application) as $kind) {
                    $file = $kind === 'gambar' ? 'gambar.png' : "{$kind}.pdf";
                    $path = "{$application->storageDirectory()}/{$file}";
                    $paths[$kind] = [$path];
                    $names[$kind] = [$path => "Fail {$file}"];
                }

                Storage::disk('local')->put($paths['gambar'][0], UploadedFile::fake()->image('gambar.png', 35, 45)->getContent());

                $application->update([
                    'form_data' => $form,
                    'nurse_name' => $form['nama'],
                    'passport_no' => TpcNurse::passport((string) $form['pasport']),
                    'nationality' => $form['warganegara'],
                    'attachments' => $paths,
                    'attachment_names' => $names,
                ]);
            });
    }

    /**
     * The TPC unit has received everything from the home board and recorded the examination.
     */
    public function reviewed(): static
    {
        return $this
            ->state(fn (): array => ['review_data' => [
                'vor_received_on' => '2026-11-02',
                'vot_received_on' => '2026-11-03',
                'good_standing_received_on' => '2026-11-04',
                'exam_outcome' => 'lulus',
                'exam_passed_on' => '2026-10-20',
            ]])
            ->afterCreating(function (TpcCertificateApplication $application): void {
                $application->update(['review_attachments' => array_map(
                    fn (string $kind): array => ["{$application->reviewDirectory()}/{$kind}.pdf"],
                    array_combine(array_keys(CertificateFormCatalog::REVIEW_ATTACHMENTS), array_keys(CertificateFormCatalog::REVIEW_ATTACHMENTS)),
                )]);
            });
    }

    /**
     * An application of an IPTA/IPTS. Call it before ready().
     */
    public function college(?Facility $facility = null): static
    {
        return $this->state(fn (): array => [
            'quota_form' => 'GLO-2',
            'facility_id' => $facility ?? Facility::factory()->college(),
        ]);
    }

    public function withStatus(string $status): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => $status,
            ...($status === TpcCertificateApplication::STATUS_DRAFT ? [] : [
                'reference_no' => "TPC-{$attributes['type']}-2026-".fake()->unique()->numberBetween(5000, 9999),
                'submitted_at' => now(),
            ]),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function completeForm(): array
    {
        return [
            'jantina' => 'Perempuan',
            'tarikh_lahir' => '1992-03-10',
            'tempat_lahir' => 'Cebu',
            'taraf_perkahwinan' => 'Bujang',
            'nama_sebelum_kahwin' => null,
            'alamat_tetap' => '12 Mabini Street, Cebu City',
            'alamat_surat' => 'Asrama Jururawat, Jalan Damai 1, 50450 Kuala Lumpur',
            'telefon' => '012-3000000',
            'emel' => 'maria.santos@contoh.test',
            'kelayakan' => 'am',
            'institusi_latihan' => 'Cebu College of Nursing',
            'alamat_institusi' => 'Osmena Boulevard, Cebu City',
            'latihan_mula' => '2010-06-01',
            'latihan_tamat' => '2014-04-30',
            'pos_basik' => 'Perawatan Rapi',
            'pengalaman_tahun' => 8,
            'lembaga_asal' => 'Professional Regulation Commission',
            'no_daftar_asal' => 'RN-0812345',
            'tarikh_daftar_asal' => '2014-09-15',
            'tempat_penempatan' => 'Hospital Penempatan',
            'penempatan_mula' => '2027-02-01',
            'penempatan_tamat' => '2027-04-30',
        ];
    }
}
