<?php

namespace Database\Seeders;

use App\Models\ApcType;
use App\Models\LicenseType;
use App\Models\Nurse;
use App\Models\NurseLicense;
use App\Models\Payment;
use App\Models\RegistrationApplication;
use App\Models\User;
use App\Models\Ward;
use App\Support\NursingGradeCatalog;
use App\Support\RecordNurseSeparation;
use App\Support\Registration\ApplicationKind;
use App\Support\Registration\CpdPoints;
use App\Support\Registration\RegistrationWorkflow;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Fictional ICU nurses at different stages of the APC and RON workflows. Needs the hospital, accounts and lookups of
 * DatabaseSeeder. Safe to run again.
 */
class RegistrationSeeder extends Seeder
{
    /**
     * A RON can only be submitted from January to September, so later in the year the demo ones are dated back to this day.
     */
    private const RON_FALLBACK = [9, 15];

    public function run(): void
    {
        ['unit_apc' => $unitApc, 'pendaftar' => $registrar] = self::accounts();

        if (Nurse::query()->where('staff_no', 'D001')->exists()) {
            return;
        }

        $matron = User::query()->where('email', 'matron@profiling.demo')->sole();
        $hr = User::query()->where('email', 'hr@profiling.demo')->sole();

        $this->endFirstApcWithTheYear();
        $this->seedApcs($matron, $registrar);

        $now = now();
        [$month, $day] = self::RON_FALLBACK;
        Carbon::withTestNow(
            $now->month <= $month ? $now : $now->copy()->setDate($now->year, $month, $day),
            fn () => $this->seedRons($unitApc, $registrar, $hr),
        );
    }

    /**
     * @return array{unit_apc: User, pendaftar: User}
     */
    public static function accounts(): array
    {
        return [
            'unit_apc' => TpcQuotaSeeder::account('unit.apc@profiling.demo', 'Pegawai Unit APC', 'unit_apc'),
            'pendaftar' => TpcQuotaSeeder::accounts()['pendaftar'],
        ];
    }

    private function seedApcs(User $matron, User $registrar): void
    {
        $lastYear = now()->year - 1;

        $this->submitted($this->nurse('D001', 'Lim Siew Ling', '870312145012', $lastYear), 'NA');

        $returned = $this->submitted($this->nurse('D002', 'Hasnah Yusof', '900721035128', $lastYear), 'NA');
        RegistrationWorkflow::returnForCorrection($matron, $returned, 'Borang CPD-LB tidak ditandatangani.');

        $this->confirmed($matron, $this->submitted($this->nurse('D003', 'Rohana Ismail', '850914115346', $lastYear), 'NA'));

        // Never held an APC, so there is no fine to pay.
        $this->paid($this->confirmed($matron, $this->submitted($this->nurse('D004', 'Priya Nair', '010518106728'), 'NA')));

        $approved = $this->paid($this->confirmed($matron, $this->submitted($this->nurse('D005', 'Zaleha Omar', '830205085934', $lastYear), 'NA')));
        RegistrationWorkflow::approve($registrar, $approved);

        $rejected = $this->paid($this->confirmed($matron, $this->submitted($this->nurse('D006', 'Faridah Hamid', '881130065270', $lastYear), 'NA')));
        RegistrationWorkflow::reject($registrar, $rejected, 'Maklumat dalam borang tidak sepadan dengan daftar LJM.');
    }

    private function seedRons(User $unitApc, User $registrar, User $hr): void
    {
        $lastYear = now()->year - 1;

        $this->submitted($this->nurse('D007', 'Grace Wong', '920408135516', $lastYear), 'NR', [
            'form_data' => ['sebab' => 'belajar_luar_negara', 'butiran_sebab' => 'Australia'],
        ]);

        $this->confirmed($unitApc, $this->submitted($this->nurse('D008', 'Normala Bakar', '860627025742', $lastYear), 'NR', [
            'form_data' => ['sebab' => 'tidak_bekerja'],
        ]));

        $this->paid($this->confirmed($unitApc, $this->submitted($this->nurse('D009', 'Kavitha Raman', '891216105884', $lastYear), 'NR', [
            'years' => 2,
            'form_data' => ['sebab' => 'kerja_luar_negara', 'butiran_sebab' => 'Arab Saudi'],
        ])));

        $retired = $this->nurse('D010', 'Salmah Daud', '670203015096', now()->year);
        RecordNurseSeparation::handle($retired, $hr, 'bersara_wajib', today()->toDateString());
        $approved = $this->paid($this->confirmed($unitApc, $this->submitted($retired->fresh(), 'NR', [
            'years' => 3,
            'form_data' => ['sebab' => 'pesara'],
        ])));
        RegistrationWorkflow::approve($registrar, $approved);
    }

    /**
     * Real APCs end with their year. The demo one runs into the next, which would keep jururawat@profiling.demo from
     * applying for it.
     */
    private function endFirstApcWithTheYear(): void
    {
        NurseLicense::query()->where('license_no', 'APC-1001')->update([
            'year' => now()->year,
            'starts_at' => now()->startOfYear()->toDateString(),
            'expires_at' => now()->endOfYear()->toDateString(),
        ]);
    }

    private function nurse(string $staffNo, string $name, string $icNo, ?int $lastApcYear = null): Nurse
    {
        $ward = Ward::query()->where('code', 'ICU')->whereRelation('facility', 'code', 'HKL')->sole();
        $slug = str($name)->slug('.');

        $nurse = Nurse::query()->create([
            'staff_no' => $staffNo,
            'name' => $name,
            'ic_no' => $icNo,
            'gender' => 'Perempuan',
            'nationality' => 'Malaysia',
            'phone' => '012-3000000',
            'email' => "{$slug}@hospital.demo",
            'mailing_address' => 'No. 1, Jalan Damai, 50450 Kuala Lumpur',
            'grade_id' => NursingGradeCatalog::grade('JURURAWAT', 'U5')->id,
            'category' => 'Jururawat',
            'employment_status' => 'tetap',
            'current_status' => 'aktif',
            'ljm_no' => "LJM-{$staffNo}",
            'facility_id' => $ward->facility_id,
            'ward_id' => $ward->id,
        ]);

        if ($lastApcYear !== null) {
            $nurse->licenses()->create([
                'license_type_id' => LicenseType::query()->where('code', 'APC')->sole()->id,
                'apc_type_id' => ApcType::query()->where('code', 'JB')->value('id'),
                'license_no' => str($staffNo)->after('D')->toInteger().'00/'.$lastApcYear,
                'issued_at' => ($lastApcYear - 1).'-08-15',
                'starts_at' => "{$lastApcYear}-01-01",
                'expires_at' => "{$lastApcYear}-12-31",
                'year' => $lastApcYear,
                'status' => $lastApcYear < now()->year ? 'luput' : NurseLicense::STATUS_ACTIVE,
                'facility_id' => $ward->facility_id,
                'practice_place' => $ward->facility->name,
            ]);
        }

        TpcQuotaSeeder::account("{$slug}@profiling.demo", $name, 'nurse')->update(['nurse_id' => $nurse->id]);
        $nurse->refreshCompleteness();

        return $nurse;
    }

    /**
     * @param  array<string, mixed>  $answers
     */
    private function submitted(Nurse $nurse, string $kind, array $answers = []): RegistrationApplication
    {
        $applicant = $this->applicant($nurse);
        $application = RegistrationWorkflow::start($applicant, $kind);

        RegistrationWorkflow::saveDraft($applicant, $application, [
            ...$answers,
            'apc_type_id' => ApcType::query()->where('code', 'JB')->value('id'),
            'form_data' => [
                ...$application->form_data,
                ...($kind === 'NA' ? ['jawatan' => 'Jururawat U5'] : []),
                ...($kind === 'NA' && CpdPoints::isRequired($application) ? ['mata_tambahan' => 24] : []),
                'pernah_tatatertib' => 'tidak',
                ...($answers['form_data'] ?? []),
            ],
            'declaration_accepted' => true,
        ]);
        RegistrationWorkflow::saveDraft($applicant, $application, $this->attachments($application));
        RegistrationWorkflow::submit($applicant, $application);

        return $application;
    }

    private function confirmed(User $reviewer, RegistrationApplication $application): RegistrationApplication
    {
        $checks = ApplicationKind::for($application->kind)->reviewChecks($application);
        RegistrationWorkflow::confirm($reviewer, $application, array_fill_keys(array_keys($checks), true));

        return $application;
    }

    private function paid(RegistrationApplication $application): RegistrationApplication
    {
        if (RegistrationWorkflow::duePayment($application) !== null) {
            RegistrationWorkflow::confirmPayment($this->applicant($application->nurse), $application, Payment::CHANNEL_SIMULATION);
        }

        return $application;
    }

    private function applicant(Nurse $nurse): User
    {
        return User::query()->where('nurse_id', $nurse->id)->sole();
    }

    /**
     * Everything the answers call for.
     *
     * @return array{attachments: array<string, list<string>>, attachment_names: array<string, array<string, string>>}
     */
    private function attachments(RegistrationApplication $application): array
    {
        $attachments = [];
        $names = [];

        foreach (ApplicationKind::for($application->kind)->attachments($application) as $name => ['label' => $label, 'isRequired' => $isRequired]) {
            if (! $isRequired) {
                continue;
            }

            $path = "{$application->storageDirectory()}/{$name}.pdf";
            Storage::disk('local')->put($path, once(fn (): string => Pdf::loadHTML('<h2>Contoh lampiran demo</h2><p>'.e($label).'</p>')->output()));
            $attachments[$name] = [$path];
            $names[$name] = [$path => "{$label}.pdf"];
        }

        return ['attachments' => $attachments, 'attachment_names' => $names];
    }
}
