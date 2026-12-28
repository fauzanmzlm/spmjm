<?php

namespace Database\Factories;

use App\Models\Facility;
use App\Models\TpcQuotaApplication;
use App\Support\Tpc\QuotaFormCatalog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An empty NK draft of a private hospital. Combine with ready() for a complete form and a status state for its progress.
 *
 * @extends Factory<TpcQuotaApplication>
 */
class TpcQuotaApplicationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => 'NK',
            'form' => 'GLO-1',
            'facility_id' => Facility::factory()->privateHospital(),
            'status' => TpcQuotaApplication::STATUS_DRAFT,
        ];
    }

    /**
     * Every field and attachment filled in: 90 local and 45 foreign nurses with 10 requested, or 12 teachers of whom
     * 3 are foreign with 3 requested.
     */
    public function ready(): static
    {
        return $this
            ->state(fn (array $attributes): array => [
                'requested_count' => $attributes['form'] === 'GLO-2' ? 3 : 10,
                'form_data' => $attributes['form'] === 'GLO-2' ? $this->institutionForm() : $this->employerForm(),
                'declaration_name' => 'Aminah binti Yusof',
                'declaration_position' => 'Ketua Sumber Manusia',
                'declaration_accepted' => true,
            ])
            ->afterCreating(function (TpcQuotaApplication $application): void {
                $kinds = QuotaFormCatalog::requiredAttachments($application->form, $application->type, false);
                $paths = [];
                $names = [];

                foreach ($kinds as $kind) {
                    $paths[$kind] = ["tpc/kuota/{$application->id}/{$kind}.pdf"];
                    $names[$kind] = ["tpc/kuota/{$application->id}/{$kind}.pdf" => "Fail {$kind}.pdf"];
                }

                $application->update(['attachments' => $paths, 'attachment_names' => $names]);
            });
    }

    /**
     * An institution applying with GLO-2. Call it before ready().
     */
    public function college(?Facility $facility = null): static
    {
        return $this->state(fn (): array => [
            'form' => 'GLO-2',
            'facility_id' => $facility ?? Facility::factory()->college(),
        ]);
    }

    public function renewal(): static
    {
        return $this->state(fn (): array => ['type' => 'RK']);
    }

    public function addition(): static
    {
        return $this->state(fn (): array => ['type' => 'AK']);
    }

    public function inReview(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => TpcQuotaApplication::STATUS_REVIEW,
            'reference_no' => "TPC-{$attributes['type']}-2026-".fake()->unique()->numberBetween(5000, 9999),
            'submitted_at' => now(),
        ]);
    }

    public function incomplete(): static
    {
        return $this->inReview()->state(fn (): array => ['status' => TpcQuotaApplication::STATUS_INCOMPLETE]);
    }

    public function awaitingDecision(): static
    {
        return $this->inReview()->state(fn (array $attributes): array => [
            'status' => TpcQuotaApplication::STATUS_APPROVAL,
            'approved_count' => $attributes['requested_count'],
        ]);
    }

    public function decided(string $decision = TpcQuotaApplication::DECISION_APPROVED): static
    {
        return $this->awaitingDecision()->state(fn (): array => [
            'status' => TpcQuotaApplication::STATUS_DECIDED,
            'decision' => $decision,
            'decision_reason' => $decision === TpcQuotaApplication::DECISION_REJECTED ? 'Nisbah jururawat tempatan tidak mencukupi.' : null,
            'decided_at' => now(),
            'registrar_name' => 'Pendaftar Ujian',
        ]);
    }

    public function done(string $decision = TpcQuotaApplication::DECISION_APPROVED): static
    {
        return $this->decided($decision)->state(fn (): array => [
            'status' => TpcQuotaApplication::STATUS_DONE,
            'letter_sent_at' => now(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function employerForm(): array
    {
        $disciplines = array_map(fn (string $code): array => [
            'kod' => $code,
            ...array_fill_keys(array_keys(QuotaFormCatalog::DISCIPLINE_COLUMNS), 0),
        ], array_keys(QuotaFormCatalog::DISCIPLINES));

        $disciplines[0] = [...$disciplines[0], 'katil_diluluskan' => 80, 'katil_beroperasi' => 70, 'sedia_ada_malaysia' => 60, 'sedia_ada_asing' => 30];
        $disciplines[7] = [...$disciplines[7], 'katil_diluluskan' => 20, 'katil_beroperasi' => 20, 'sedia_ada_malaysia' => 30, 'sedia_ada_asing' => 15];

        return [
            'nama' => 'Hospital Seri Damai',
            'alamat' => 'Jalan Damai 1, 50450 Kuala Lumpur',
            'telefon' => '03-20000000',
            'faks' => null,
            'lesen_no' => 'LSN-001',
            'lesen_tarikh' => '2026-01-15',
            'katil_diluluskan' => 100,
            'katil_beroperasi' => 90,
            'bor' => 75,
            'asing_sedia_ada' => 45,
            'disiplin' => $disciplines,
            'senarai_asing' => array_map(fn (int $number): array => [
                'nama' => "Jururawat Asing {$number}",
                'pasport' => 'P'.str_pad((string) $number, 7, '0', STR_PAD_LEFT),
                'warganegara' => 'Filipina',
                'tpc_no' => null,
            ], range(1, 45)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function institutionForm(): array
    {
        $teachers = array_map(fn (int $number): array => [
            'nama' => "Pengajar {$number}",
            'no_kp' => '80010114'.str_pad((string) $number, 4, '0', STR_PAD_LEFT),
            'apc_tahun' => 2026,
            'jawatan' => 'Pensyarah',
            'kelulusan' => 'Ijazah Sarjana Muda Kejururawatan',
            'tempoh_lulus' => '4 tahun',
            'tarikh_lulus' => '2005-06-01',
            'tempoh_mengajar' => '8 tahun',
            'tm_jenis' => 'diploma',
            'tm_tempoh' => '1 tahun',
        ], range(1, 12));

        return [
            'nama' => 'Kolej Damai',
            'alamat' => 'Jalan Ilmu 2, 05400 Alor Setar',
            'telefon' => '04-7000000',
            'faks' => null,
            'nama_kolej' => 'Kolej Damai',
            'nama_program' => 'Diploma Kejururawatan',
            'asing_sedia_ada' => 3,
            'tenaga_tetap' => array_slice($teachers, 0, 6),
            'tenaga_separuh_masa' => array_slice($teachers, 6, 2),
            'instruktor_klinikal' => array_slice($teachers, 8),
            'bukan_kejururawatan' => [
                ['nama' => 'Pengajar Bahasa', 'no_kp' => '850101145555', 'subjek' => 'Bahasa Inggeris', 'kelulusan' => 'Ijazah TESL'],
            ],
        ];
    }
}
