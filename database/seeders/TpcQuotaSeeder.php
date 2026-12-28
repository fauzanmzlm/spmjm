<?php

namespace Database\Seeders;

use App\Models\Facility;
use App\Models\State;
use App\Models\TpcQuotaApplication;
use App\Models\User;
use App\Support\Tpc\QuotaFormCatalog;
use App\Support\Tpc\QuotaWorkflow;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

/**
 * Fictional facilities, accounts and applications for demonstrating the JTWA quota workflow. Safe to run again.
 */
class TpcQuotaSeeder extends Seeder
{
    public function run(): void
    {
        ['fasiliti' => $applicant, 'kolej' => $college, 'unit_tpc' => $unitTpc, 'pendaftar' => $registrar] = self::accounts();

        if (TpcQuotaApplication::query()->whereIn('facility_id', [$applicant->facility_id, $college->facility_id])->exists()) {
            return;
        }

        $approved = $this->submitted($applicant, 'NK', 10, $this->hospitalForm());
        QuotaWorkflow::forward($unitTpc, $approved, 10);
        QuotaWorkflow::approve($registrar, $approved);
        QuotaWorkflow::sendLetter($unitTpc, $approved);
        QuotaWorkflow::markReceived($applicant, $approved);

        $incomplete = $this->submitted($applicant, 'AK', 5, $this->hospitalForm());
        QuotaWorkflow::returnIncomplete($unitTpc, $incomplete, 'Salinan APC bagi 3 jururawat tiada.');

        $this->submitted($college, 'NK', 4, $this->collegeForm());
    }

    /**
     * One hospital, one college and an account for each part in the workflow.
     *
     * @return array{fasiliti: User, kolej: User, unit_tpc: User, pendaftar: User}
     */
    public static function accounts(): array
    {
        $hospital = Facility::query()->firstOrCreate(['code' => 'DEMO-HSD'], [
            'name' => 'Hospital Seri Damai',
            'state_id' => State::query()->where('code', 'KUL')->value('id'),
            'type' => 'hospital',
            'ownership' => 'swasta',
        ]);
        $college = Facility::query()->firstOrCreate(['code' => 'DEMO-KD'], [
            'name' => 'Kolej Damai',
            'state_id' => State::query()->where('code', 'KDH')->value('id'),
            'type' => 'institusi_pengajian',
            'ownership' => 'swasta',
        ]);

        return [
            'fasiliti' => self::account('fasiliti@profiling.demo', 'Pegawai Hospital Seri Damai', 'fasiliti', $hospital),
            'kolej' => self::account('kolej@profiling.demo', 'Pegawai Kolej Damai', 'fasiliti', $college),
            'unit_tpc' => self::account('unit.tpc@profiling.demo', 'Pegawai Unit TPC', 'unit_tpc'),
            'pendaftar' => self::account('pendaftar@profiling.demo', 'Pendaftar LJM', 'pendaftar'),
        ];
    }

    private static function account(string $email, string $name, string $role, ?Facility $facility = null): User
    {
        $user = User::query()->firstOrCreate(['email' => $email], [
            'name' => $name,
            'role' => $role,
            'facility_id' => $facility?->id,
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);
        $user->syncRoles([Role::findOrCreate($role)]);

        return $user->refresh();
    }

    /**
     * @param  array<string, mixed>  $formData
     */
    private function submitted(User $applicant, string $type, int $requestedCount, array $formData): TpcQuotaApplication
    {
        $application = QuotaWorkflow::start($applicant, $type);
        $attachments = [];
        $names = [];

        foreach (QuotaFormCatalog::requiredAttachments($application->form, $type, usesLegacyQuota: false) as $kind) {
            $label = QuotaFormCatalog::ATTACHMENTS[$kind];
            $path = $application->storageDirectory()."/{$kind}.pdf";

            Storage::disk('local')->put($path, Pdf::loadHTML('<h2>Contoh lampiran demo</h2><p>'.e($label).'</p>')->output());
            $attachments[$kind] = [$path];
            $names[$kind] = [$path => str_replace(' / ', ' atau ', $label).'.pdf'];
        }

        QuotaWorkflow::saveDraft($applicant, $application, [
            'form_data' => $formData,
            'requested_count' => $requestedCount,
            'attachments' => $attachments,
            'attachment_names' => $names,
            'declaration_name' => $applicant->name,
            'declaration_position' => 'Ketua Sumber Manusia',
            'declaration_accepted' => true,
        ]);
        QuotaWorkflow::submit($applicant, $application);

        return $application;
    }

    /**
     * 90 local and 5 foreign nurses.
     *
     * @return array<string, mixed>
     */
    private function hospitalForm(): array
    {
        $staffed = [
            'wad_am' => [40, 36, 45, 38, 2, 4, 42, 7],
            'pembedahan' => [20, 18, 22, 20, 1, 2, 22, 3],
            'icu' => [12, 12, 24, 18, 2, 2, 20, 6],
            'dewan_bedah' => [6, 5, 18, 14, 0, 0, 16, 2],
        ];

        return [
            'nama' => 'Hospital Seri Damai',
            'alamat' => "No. 1, Jalan Damai\n50450 Kuala Lumpur",
            'telefon' => '03-20000000',
            'faks' => '03-20000001',
            'lesen_no' => 'KPJKS-DEMO-001',
            'lesen_tarikh' => now()->subYear()->toDateString(),
            'katil_diluluskan' => 78,
            'katil_beroperasi' => 71,
            'bor' => 76,
            'asing_sedia_ada' => 5,
            'disiplin' => array_map(fn (string $code): array => [
                'kod' => $code,
                ...array_combine(array_keys(QuotaFormCatalog::DISCIPLINE_COLUMNS), $staffed[$code] ?? array_fill(0, 8, 0)),
            ], array_keys(QuotaFormCatalog::DISCIPLINES)),
            'senarai_asing' => [
                ['nama' => 'Maria Santos', 'pasport' => 'P1000001A', 'warganegara' => 'Filipina', 'tpc_no' => 'TPC-DEMO-01'],
                ['nama' => 'Jose Reyes', 'pasport' => 'P1000002A', 'warganegara' => 'Filipina', 'tpc_no' => 'TPC-DEMO-02'],
                ['nama' => 'Anjali Nair', 'pasport' => 'Z2000001', 'warganegara' => 'India', 'tpc_no' => 'TPC-DEMO-03'],
                ['nama' => 'Dewi Lestari', 'pasport' => 'B3000001', 'warganegara' => 'Indonesia', 'tpc_no' => 'TPC-DEMO-04'],
                ['nama' => 'Khin Thandar', 'pasport' => 'MB400001', 'warganegara' => 'Myanmar', 'tpc_no' => 'TPC-DEMO-05'],
            ],
        ];
    }

    /**
     * Seven nursing teachers, one of them foreign, so a request for four goes over the 60:40 limit and shows the warning.
     *
     * @return array<string, mixed>
     */
    private function collegeForm(): array
    {
        $teacher = fn (string $name, string $icNo, string $position, string $methodology): array => [
            'nama' => $name,
            'no_kp' => $icNo,
            'apc_tahun' => now()->year,
            'jawatan' => $position,
            'kelulusan' => 'Ijazah Sarjana Muda Kejururawatan',
            'tempoh_lulus' => '4 tahun',
            'tarikh_lulus' => '2008-07-01',
            'tempoh_mengajar' => '10 tahun',
            'tm_jenis' => $methodology,
            'tm_tempoh' => '1 tahun',
        ];

        return [
            'nama' => 'Kolej Damai',
            'alamat' => "No. 2, Jalan Ilmu\n05400 Alor Setar, Kedah",
            'telefon' => '04-7000000',
            'faks' => null,
            'nama_kolej' => 'Kolej Damai',
            'nama_program' => 'Diploma Kejururawatan',
            'asing_sedia_ada' => 1,
            'tenaga_tetap' => [
                $teacher('Rohana Ismail', '800101020001', 'Pensyarah Kanan', 'diploma'),
                $teacher('Siti Mariam Hassan', '820202020002', 'Pensyarah', 'diploma'),
                $teacher('Lim Mei Ling', '830303020003', 'Pensyarah', 'structured_module'),
            ],
            'tenaga_separuh_masa' => [
                $teacher('Kavitha Raman', '790404020004', 'Pensyarah Kontrak', 'sijil'),
            ],
            'instruktor_klinikal' => [
                $teacher('Norliza Ahmad', '850505020005', 'Instruktor Klinikal', 'sijil'),
                $teacher('Faridah Omar', '860606020006', 'Instruktor Klinikal', 'sijil'),
                $teacher('Grace Mendoza', 'P5000001A', 'Instruktor Klinikal', 'sijil'),
            ],
            'bukan_kejururawatan' => [
                ['nama' => 'Azman Yusof', 'no_kp' => '810707020007', 'subjek' => 'Bahasa Inggeris', 'kelulusan' => 'Ijazah Sarjana Muda TESL'],
            ],
        ];
    }
}
