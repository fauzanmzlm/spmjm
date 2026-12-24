<?php

namespace Database\Seeders;

use App\Models\AcademicQualification;
use App\Models\ApcType;
use App\Models\ApprovalRequest;
use App\Models\Country;
use App\Models\DocumentChecklist;
use App\Models\DocumentType;
use App\Models\Establishment;
use App\Models\EstablishmentLine;
use App\Models\Facility;
use App\Models\Grade;
use App\Models\LicenseType;
use App\Models\Nurse;
use App\Models\NurseAcademicQualification;
use App\Models\NurseCpdRecord;
use App\Models\NurseCredential;
use App\Models\NurseDocument;
use App\Models\NurseGradeHistory;
use App\Models\NurseLicense;
use App\Models\NursePlacement;
use App\Models\NurseProfessionalQualification;
use App\Models\NurseSickLeave;
use App\Models\QualificationLevel;
use App\Models\Specialization;
use App\Models\State;
use App\Models\TrainingType;
use App\Models\User;
use App\Models\Ward;
use App\Support\EstablishmentLineCatalog;
use App\Support\NurseProfileLookupCatalog;
use App\Support\NurseStatusCatalog;
use App\Support\NursingGradeCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'directory.view', 'nurse.manage', 'approval.decide', 'report.export', 'audit.view', 'settings.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission);
        }

        $roleMap = [
            'nurse' => [],
            'matron' => ['directory.view', 'approval.decide'],
            'hr' => ['directory.view', 'nurse.manage', 'approval.decide', 'report.export', 'settings.manage'],
            'auditor' => ['directory.view', 'report.export', 'audit.view'],
            'admin' => $permissions,
        ];

        foreach ($roleMap as $roleName => $rolePermissions) {
            $role = Role::findOrCreate($roleName);
            $role->syncPermissions($rolePermissions);
        }

        NursingGradeCatalog::sync();
        EstablishmentLineCatalog::sync();
        NurseProfileLookupCatalog::sync();
        NurseProfileLookupCatalog::syncIptTypes();
        NurseProfileLookupCatalog::syncStudyModes();
        NurseStatusCatalog::sync();

        $grades = collect([
            NursingGradeCatalog::grade('JURURAWAT', 'U5'),
            NursingGradeCatalog::grade('JURURAWAT', 'U6'),
            NursingGradeCatalog::grade('JURURAWAT', 'U7'),
        ]);

        $states = State::query()->get()->keyBy('code');

        $facility = Facility::query()->create([
            'code' => 'HKL',
            'name' => 'Hospital Kuala Lumpur',
            'state_id' => $states['KUL']->id,
            'type' => 'hospital',
            'sector' => 'perubatan',
            'hospital_category' => 'hospital_negeri',
        ]);

        $this->seedKedahFacilities($states['KDH']);
        $this->seedEstablishments($facility);

        $icu = Ward::query()->create(['facility_id' => $facility->id, 'code' => 'ICU', 'name' => 'Unit Rawatan Rapi']);
        $ot = Ward::query()->create(['facility_id' => $facility->id, 'code' => 'OT', 'name' => 'Dewan Bedah']);
        $ed = Ward::query()->create(['facility_id' => $facility->id, 'code' => 'ED', 'name' => 'Jabatan Kecemasan']);

        $apc = LicenseType::query()->create(['code' => 'APC', 'name' => 'Sijil Amalan Perawat', 'requires_tpc' => false]);
        $tpc = LicenseType::query()->create(['code' => 'TPC', 'name' => 'Sijil Amalan Sementara', 'requires_tpc' => true]);

        foreach ([
            ['code' => 'JB', 'name' => 'Jururawat Berdaftar'],
            ['code' => 'JM', 'name' => 'Jururawat Masyarakat'],
            ['code' => 'PJ', 'name' => 'Penolong Jururawat'],
            ['code' => 'BD', 'name' => 'Bidan'],
        ] as $apcType) {
            ApcType::query()->firstOrCreate(
                ['code' => $apcType['code']],
                ['name' => $apcType['name'], 'is_active' => true],
            );
        }

        $postBasics = $this->seedPostBasics();
        $icuSpec = $postBasics['Penjagaan Rapi'];
        $otSpec = $postBasics['Peri-Operatif'];
        $qualificationLevels = $this->seedQualificationLevels();
        $postBasicLevel = $qualificationLevels['POS_BASIK'];

        $docs = collect($this->documentTypes())
            ->mapWithKeys(fn (array $row) => [$row['code'] => DocumentType::query()->firstOrCreate(
                ['code' => $row['code']],
                $row + ['is_active' => true],
            )]);

        $bls = TrainingType::query()->create(['code' => 'BLS', 'name' => 'Basic Life Support', 'is_mandatory' => true, 'validity_months' => 24]);
        TrainingType::query()->create(['code' => 'IPC', 'name' => 'Kawalan Infeksi', 'is_mandatory' => true, 'validity_months' => 12]);

        foreach ($docs as $type) {
            DocumentChecklist::query()->firstOrCreate(
                [
                    'document_type_id' => $type->id,
                    'grade_id' => null,
                    'category' => null,
                    'license_type_id' => null,
                ],
                ['is_required' => true],
            );
        }

        $nurses = [
            $this->makeNurse('N001', 'Aina Rahman', '900101145678', $grades[0], $facility, $icu, false, 'aktif'),
            $this->makeNurse('N002', 'Siti Aminah', '880202105432', $grades[1], $facility, $icu, false, 'aktif'),
            $this->makeNurse('N003', 'Mei Ling Tan', 'P9988776', $grades[0], $facility, $ot, true, 'aktif'),
            $this->makeNurse('N004', 'Farah Idris', '920303086543', $grades[0], $facility, $ed, false, 'aktif'),
            $this->makeNurse('N005', 'Kumar A/L Devi', '850404145555', $grades[2], $facility, $icu, false, 'aktif'),
            $this->makeNurse('N006', 'Nurul Huda', '930505106666', $grades[0], $facility, $ot, false, 'aktif'),
        ];

        NurseProfileLookupCatalog::fillDemoNurses();

        NurseSickLeave::query()->create([
            'nurse_id' => $nurses[0]->id,
            'description' => 'Demam dan selesema',
            'started_on' => '2026-01-05',
            'ended_on' => '2026-01-07',
        ]);

        $this->license($nurses[0], $apc, 'APC-1001', now()->addDays(200));
        $this->license($nurses[1], $apc, 'APC-1002', now()->addDays(25));
        $this->license($nurses[2], $tpc, 'TPC-2001', now()->addMonths(8), [
            'purpose' => 'Attachment klinikal',
            'facility' => 'Hospital Kuala Lumpur',
            'ward' => 'Dewan Bedah',
            'preceptor' => 'Kumar A/L Devi',
            'supervisor' => 'Kumar A/L Devi',
        ]);
        $this->license($nurses[3], $apc, 'APC-1004', now()->subDays(5));
        $this->license($nurses[4], $apc, 'APC-1005', now()->addDays(80));
        $this->license($nurses[5], $apc, 'APC-1006', now()->addDays(50));

        foreach ($nurses as $index => $nurse) {
            NursePlacement::query()->create([
                'nurse_id' => $nurse->id,
                'facility_id' => $facility->id,
                'ward_id' => $nurse->ward_id,
                'supervisor_id' => $nurses[4]->id,
                'start_date' => now()->subYears(2)->addMonths($index),
                'end_date' => $nurse->requires_tpc ? now()->addMonths(6) : null,
                'reason' => $index === 0 ? 'Lantikan pertama' : 'Penempatan semasa',
                'skill_mix_tags' => $index === 4 ? ['team_leader', 'preceptor'] : ['staff_nurse'],
                'is_current' => true,
            ]);

            if ($index !== 0) {
                NursePlacement::query()->create([
                    'nurse_id' => $nurse->id,
                    'facility_id' => $facility->id,
                    'ward_id' => $ed->id,
                    'supervisor_id' => $nurses[4]->id,
                    'start_date' => now()->subYears(4),
                    'end_date' => now()->subYears(2)->addMonths($index),
                    'reason' => 'Pertukaran wad',
                    'skill_mix_tags' => ['staff_nurse'],
                    'is_current' => false,
                ]);
            }

            $academic = AcademicQualification::query()->firstOrCreate(
                ['code' => 'DIP'],
                ['name' => 'Diploma Kejururawatan', 'is_active' => true],
            );

            NurseAcademicQualification::query()->create([
                'nurse_id' => $nurse->id,
                'academic_qualification_id' => $academic->id,
                'name' => $academic->name,
                'year' => 2014 + $index,
                'qualified_at' => sprintf('%04d-01-01', 2014 + $index),
                'certificate_no' => 'DIP-'.$nurse->staff_no,
            ]);

            if ($nurse->ward_id === $icu->id || $nurse->ward_id === $ot->id) {
                $postBasic = $nurse->ward_id === $ot->id ? $otSpec : $icuSpec;

                NurseProfessionalQualification::query()->create([
                    'nurse_id' => $nurse->id,
                    'qualification_level_id' => $postBasicLevel->id,
                    'specialization_id' => $postBasic->id,
                    'name' => $postBasicLevel->name,
                    'field' => $postBasic->name,
                    'institution' => 'Kolej Kejururawatan',
                    'year' => 2016 + $index,
                    'qualified_at' => sprintf('%04d-01-01', 2016 + $index),
                    'certificate_no' => 'PB-'.$nurse->staff_no,
                ]);
            }

            NurseCredential::query()->create([
                'nurse_id' => $nurse->id,
                'specialization_id' => $icuSpec->id,
                'ward_id' => $nurse->ward_id,
                'procedure_name' => 'Pengurusan ventilator',
                'privilege_level' => $index === 4 ? 'independent' : 'supervised',
                'granted_at' => now()->subYear(),
                'reassessment_date' => now()->addMonths(6),
                'status' => 'aktif',
            ]);

            NurseCpdRecord::query()->create([
                'nurse_id' => $nurse->id,
                'training_type_id' => $bls->id,
                'title' => 'BLS 2026',
                'hours' => 8,
                'completed_at' => now()->subMonths(3),
                'expires_at' => now()->addMonths(21),
                'status' => 'sah',
            ]);
        }

        foreach ([$nurses[0], $nurses[1], $nurses[4], $nurses[5]] as $nurse) {
            foreach ($docs as $type) {
                $this->document($nurse, $type, 'verified');
            }
        }

        foreach (['KAHWIN', 'PASPORT', 'LAHIR', 'FOTO'] as $code) {
            $this->document($nurses[2], $docs[$code], 'verified');
        }
        $this->document($nurses[2], $docs['AMALAN'], 'pending');

        foreach (['PASPORT', 'FOTO'] as $code) {
            $this->document($nurses[3], $docs[$code], 'verified');
        }

        $users = [
            ['name' => 'Admin Sistem', 'email' => 'admin@example.com', 'role' => 'admin'],
            ['name' => 'Admin Profiling', 'email' => 'admin@profiling.demo', 'role' => 'admin'],
            ['name' => 'Aina Rahman', 'email' => 'jururawat@profiling.demo', 'role' => 'nurse', 'nurse_id' => $nurses[0]->id, 'ward_id' => $icu->id],
            ['name' => 'Matron ICU', 'email' => 'matron@profiling.demo', 'role' => 'matron', 'ward_id' => $icu->id],
            ['name' => 'Pegawai HR', 'email' => 'hr@profiling.demo', 'role' => 'hr'],
            ['name' => 'Juruaudit', 'email' => 'auditor@profiling.demo', 'role' => 'auditor'],
            ['name' => 'Pegawai HR JKN Kedah', 'email' => 'hr.kedah@profiling.demo', 'role' => 'hr', 'state_id' => $states['KDH']->id],
            ['name' => 'Penyelia HR JKN Kedah', 'email' => 'penyelia.kedah@profiling.demo', 'role' => 'hr', 'state_id' => $states['KDH']->id],
        ];

        foreach ($users as $row) {
            $user = User::query()->create($row + [
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $user->assignRole($row['role']);
        }

        ApprovalRequest::query()->create([
            'nurse_id' => $nurses[0]->id,
            'maker_id' => User::query()->where('email', 'jururawat@profiling.demo')->value('id'),
            'request_type' => 'profile',
            'payload_diff' => [
                'phone' => ['old' => $nurses[0]->phone, 'new' => '0123456789'],
            ],
            'status' => 'pending',
        ]);

        foreach ($nurses as $nurse) {
            $nurse->refreshCompleteness();
        }

        $this->seedMovements($facility);

        if (app()->isLocal()) {
            $this->call(StatisticsDataQualitySeeder::class);
        }
    }

    /**
     * Demo promotion this month for the Gain & Lost report.
     */
    private function seedMovements(Facility $facility): void
    {
        $promoted = Nurse::query()
            ->where('facility_id', $facility->id)
            ->where('grade_id', NursingGradeCatalog::grade('JURURAWAT', 'U6')->id)
            ->first();

        if ($promoted) {
            NurseGradeHistory::query()->create([
                'nurse_id' => $promoted->id,
                'from_grade_id' => NursingGradeCatalog::grade('JURURAWAT', 'U5')->id,
                'to_grade_id' => $promoted->grade_id,
                'effective_on' => now()->toDateString(),
                'facility_id' => $facility->id,
            ]);
        }
    }

    /**
     * Demo hierarchy for one state: the JKN, a hospital, and a PKD with a clinic under it.
     */
    private function seedKedahFacilities(State $kedah): void
    {
        Facility::query()->create(['code' => 'JKNKDH', 'name' => 'JKN Kedah (Pengurusan)', 'state_id' => $kedah->id, 'type' => 'jkn', 'sector' => 'pengurusan']);
        Facility::query()->create(['code' => 'HSB', 'name' => 'Hospital Sultanah Bahiyah', 'state_id' => $kedah->id, 'type' => 'hospital', 'sector' => 'perubatan', 'hospital_category' => 'pakar_major']);
        $pkd = Facility::query()->create(['code' => 'PKDKS', 'name' => 'PKD Kota Setar', 'state_id' => $kedah->id, 'type' => 'pkd', 'sector' => 'kesihatan_awam']);
        Facility::query()->create(['code' => 'KKBAS', 'name' => 'Klinik Kesihatan Bandar Alor Setar', 'state_id' => $kedah->id, 'parent_id' => $pkd->id, 'type' => 'klinik_kesihatan', 'sector' => 'kesihatan_awam']);
    }

    /**
     * Demo warrant posts for the hospital whose nurses are seeded, so the AHK 2-4 reports have data.
     */
    private function seedEstablishments(Facility $facility): void
    {
        $posts = ['U7' => 2, 'U6-U7' => 3, 'U5-U6-U7' => 12, 'U42' => 2, 'U41' => 4];

        foreach (EstablishmentLine::query()->whereIn('code', array_keys($posts))->get() as $line) {
            Establishment::query()->create([
                'facility_id' => $facility->id,
                'establishment_line_id' => $line->id,
                'posts' => $posts[$line->code],
            ]);
        }
    }

    /**
     * @return array<string, QualificationLevel>
     */
    private function seedQualificationLevels(): array
    {
        $levels = [
            ['code' => 'SIJIL', 'name' => 'SIJIL', 'sort_order' => 1],
            ['code' => 'DIPLOMA', 'name' => 'DIPLOMA', 'sort_order' => 2],
            ['code' => 'DIPLOMA_LANJUTAN', 'name' => 'DIPLOMA LANJUTAN', 'sort_order' => 3],
            ['code' => 'SARJANA_MUDA', 'name' => 'SARJANA MUDA', 'sort_order' => 4],
            ['code' => 'SARJANA', 'name' => 'SARJANA', 'sort_order' => 5],
            ['code' => 'PHD', 'name' => 'PHD', 'sort_order' => 6],
            ['code' => 'POS_BASIK', 'name' => 'POS BASIK', 'sort_order' => 7],
        ];

        $records = [];

        foreach ($levels as $level) {
            $records[$level['code']] = QualificationLevel::query()->firstOrCreate(
                ['code' => $level['code']],
                [
                    'name' => $level['name'],
                    'sort_order' => $level['sort_order'],
                    'is_active' => true,
                ],
            );
        }

        return $records;
    }

    /**
     * @return array<string, Specialization>
     */
    private function seedPostBasics(): array
    {
        $postBasics = [
            'Kebidanan' => 'KEBIDANAN',
            'PHN' => 'PHN',
            'Gerontologi' => 'GERONTOLOGI',
            'Peri-Operatif' => 'PERIOPERATIF',
            'Onkologi' => 'ONKOLOGI',
            'Paliatif' => 'PALIATIF',
            'Respiratori' => 'RESPIRATORI',
            'Pediatrik' => 'PEDIATRIK',
            'Kecemasan' => 'KECEMASAN',
            'Penjagaan Rapi' => 'PENJAGAAN_RAPI',
            'Kardiovascular' => 'KARDIOVASCULAR',
            'Diabetis' => 'DIABETIS',
            'Neurosains' => 'NEUROSAINS',
            'Pengurusan Penjagaan Kesihatan' => 'PENGURUSAN_PENJAGAAN_KESIHATAN',
            'Kesihatan Mental' => 'KESIHATAN_MENTAL',
            'Nefrologi' => 'NEFROLOGI',
            'Neonate' => 'NEONATE',
            'Orthopedik' => 'ORTHOPEDIK',
            'Forensik' => 'FORENSIK',
            'Otorinolaringologi (ORL)' => 'ORL',
            'Kesihatan Primer' => 'KESIHATAN_PRIMER',
            'Oftalmik' => 'OFTALMIK',
            'Peri-Anestesia' => 'PERIANESTESIA',
            'Kawalan Infeksi' => 'KAWALAN_INFEKSI',
            'Rehabilitasi' => 'REHABILITASI',
            'Kaunseling HIV/AIDS' => 'KAUNSELING_HIV_AIDS',
            'Gastrointestinal Endoscopy' => 'GASTROINTESTINAL_ENDOSCOPY',
            'Perubatan Sukan' => 'PERUBATAN_SUKAN',
            'Kesihatan & Keselamatan Pekerjaan' => 'KESIHATAN_KESELAMATAN_PEKERJAAN',
            'Penjagaan Luka' => 'PENJAGAAN_LUKA',
            'Dermatologi' => 'DERMATOLOGI',
            'Reumatologi' => 'REUMATOLOGI',
            'Anestesia' => 'ANESTESIA',
            'Stoma' => 'STOMA',
        ];

        $records = [];

        foreach ($postBasics as $name => $code) {
            $records[$name] = Specialization::query()->create([
                'code' => $code,
                'name' => $name,
                'is_active' => true,
            ]);
        }

        return $records;
    }

    private function makeNurse(string $staffNo, string $name, string $ic, Grade $grade, Facility $facility, Ward $ward, bool $tpc, string $status): Nurse
    {
        return Nurse::query()->create([
            'staff_no' => $staffNo,
            'name' => $name,
            'ic_no' => $ic,
            'date_of_birth' => '1990-01-01',
            'gender' => 'Perempuan',
            'nationality' => $tpc ? 'Bukan warganegara' : 'Malaysia',
            'nationality_country_id' => $tpc ? null : Country::query()->where('code', 'MY')->value('id'),
            'address_country_id' => Country::query()->where('code', 'MY')->value('id'),
            'phone' => '0112233445',
            'email' => strtolower(str_replace(' ', '.', $name)).'@hospital.demo',
            'address' => 'Kuala Lumpur',
            'emergency_name' => 'Waris '.$name,
            'emergency_relation' => 'Pasangan',
            'emergency_phone' => '0198887777',
            'grade_id' => $grade->id,
            'category' => 'Jururawat',
            'employment_status' => $tpc ? 'sementara' : 'tetap',
            'current_status' => $status,
            'ljm_no' => 'LJM-'.$staffNo,
            'registration_date' => '2015-06-01',
            'requires_tpc' => $tpc,
            'facility_id' => $facility->id,
            'ward_id' => $ward->id,
            'appointed_at' => '2016-01-15',
            'disciplinary_flag' => $staffNo === 'N004',
            'disciplinary_notes' => $staffNo === 'N004' ? 'Dalam siasatan dalaman' : null,
        ]);
    }

    private function license(Nurse $nurse, LicenseType $type, string $no, $expires, array $meta = []): void
    {
        $isApc = $type->code === 'APC';

        NurseLicense::query()->create([
            'nurse_id' => $nurse->id,
            'license_type_id' => $type->id,
            'license_no' => $no,
            'issued_at' => now()->subYear(),
            'expires_at' => $expires,
            'status' => $expires->isPast() ? 'luput' : 'aktif',
            'year' => $isApc ? 2026 : null,
            'practice_place' => $isApc ? 'Hospital Kuala Lumpur' : null,
            'fax' => $isApc ? '03-26155555' : null,
            'apc_type_id' => $isApc ? ApcType::query()->where('code', 'JB')->value('id') : null,
            'cpd_points' => $isApc ? 40 : null,
            'metadata_json' => $meta ?: null,
        ]);
    }

    private function document(Nurse $nurse, DocumentType $type, string $status): void
    {
        $path = 'dokumen/'.$nurse->staff_no.'-'.$type->code.'.pdf';
        Storage::disk('public')->put($path, 'Demo '.$type->name.' '.$nurse->staff_no);

        NurseDocument::query()->create([
            'nurse_id' => $nurse->id,
            'document_type_id' => $type->id,
            'title' => $type->name,
            'file_path' => $path,
            'original_name' => $type->code.'.pdf',
            'version' => 1,
            'issued_at' => now()->subYear(),
            'expires_at' => null,
            'verification_status' => $status,
        ]);
    }

    /**
     * @return list<array{code: string, name: string, is_sensitive: bool}>
     */
    private function documentTypes(): array
    {
        return [
            ['code' => 'KAHWIN', 'name' => 'Salinan Sijil Perkahwinan', 'is_sensitive' => true],
            ['code' => 'PASPORT', 'name' => 'Salinan Pasport', 'is_sensitive' => true],
            ['code' => 'LAHIR', 'name' => 'Salinan Sijil Lahir', 'is_sensitive' => true],
            ['code' => 'AKADEMIK', 'name' => 'Salinan Sijil Akademik', 'is_sensitive' => false],
            ['code' => 'FOTO', 'name' => 'Foto', 'is_sensitive' => true],
            ['code' => 'IKHTISAS', 'name' => 'Salinan Sijil Ikhtisas', 'is_sensitive' => false],
            ['code' => 'LJM', 'name' => 'Salinan Sijil Pendaftaran dengan Lembaga Jururawat', 'is_sensitive' => false],
            ['code' => 'AMALAN', 'name' => 'Salinan Sijil Amalan Kejururawatan', 'is_sensitive' => false],
            ['code' => 'LOGS', 'name' => 'Letter of Good Standing', 'is_sensitive' => false],
            ['code' => 'VOR', 'name' => 'Salinan VOR', 'is_sensitive' => false],
            ['code' => 'VOT', 'name' => 'Salinan VOT', 'is_sensitive' => false],
            ['code' => 'TRANSKRIP', 'name' => 'Transkrip Latihan', 'is_sensitive' => false],
            ['code' => 'MAJIKAN', 'name' => 'Surat Perisytiharan dari Majikan Terkini', 'is_sensitive' => false],
            ['code' => 'BAYARAN', 'name' => 'Bayaran Pendaftaran', 'is_sensitive' => false],
            ['code' => 'RESUME', 'name' => 'Resume', 'is_sensitive' => false],
            ['code' => 'PENGAJAR', 'name' => 'Sijil Pengajar (Kolej)/Teaching Methodology', 'is_sensitive' => false],
        ];
    }
}
