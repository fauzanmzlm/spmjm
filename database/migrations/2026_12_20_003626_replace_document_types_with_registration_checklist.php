<?php

use App\Models\Nurse;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $types = $this->documentTypes();
        $codes = array_column($types, 'code');

        DB::table('document_checklists')->delete();
        DB::table('nurse_documents')->delete();
        DB::table('document_types')->delete();

        foreach ($types as $type) {
            DB::table('document_types')->insert([
                'code' => $type['code'],
                'name' => $type['name'],
                'is_sensitive' => $type['is_sensitive'],
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $typeIds = DB::table('document_types')->whereIn('code', $codes)->pluck('id', 'code');

        foreach ($codes as $code) {
            DB::table('document_checklists')->insert([
                'document_type_id' => $typeIds[$code],
                'grade_id' => null,
                'category' => null,
                'license_type_id' => null,
                'is_required' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $this->seedDemoDocuments($typeIds, $now);

        Nurse::query()->each(fn (Nurse $nurse) => $nurse->refreshCompleteness());
    }

    public function down(): void
    {
        $now = now();
        $legacyTypes = [
            ['code' => 'IC', 'name' => 'Kad Pengenalan', 'is_sensitive' => true],
            ['code' => 'LJM', 'name' => 'Sijil LJM', 'is_sensitive' => false],
            ['code' => 'APC', 'name' => 'Salinan APC', 'is_sensitive' => false],
            ['code' => 'TPC', 'name' => 'Salinan TPC', 'is_sensitive' => false],
            ['code' => 'BLS', 'name' => 'Sijil BLS', 'is_sensitive' => false],
        ];
        $legacyCodes = array_column($legacyTypes, 'code');

        DB::table('document_checklists')->delete();
        DB::table('nurse_documents')->delete();
        DB::table('document_types')->whereNotIn('code', $legacyCodes)->delete();

        foreach ($legacyTypes as $type) {
            $existingId = DB::table('document_types')->where('code', $type['code'])->value('id');

            if ($existingId) {
                DB::table('document_types')->where('id', $existingId)->update([
                    'name' => $type['name'],
                    'is_sensitive' => $type['is_sensitive'],
                    'is_active' => true,
                    'updated_at' => $now,
                ]);

                continue;
            }

            DB::table('document_types')->insert([
                'code' => $type['code'],
                'name' => $type['name'],
                'is_sensitive' => $type['is_sensitive'],
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $typeIds = DB::table('document_types')->whereIn('code', $legacyCodes)->pluck('id', 'code');
        $licenseTypeIds = DB::table('license_types')->pluck('id', 'code');

        foreach (['IC', 'LJM', 'BLS'] as $code) {
            DB::table('document_checklists')->insert([
                'document_type_id' => $typeIds[$code],
                'grade_id' => null,
                'category' => null,
                'license_type_id' => null,
                'is_required' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('document_checklists')->insert([
            [
                'document_type_id' => $typeIds['APC'],
                'grade_id' => null,
                'category' => null,
                'license_type_id' => $licenseTypeIds['APC'] ?? null,
                'is_required' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'document_type_id' => $typeIds['TPC'],
                'grade_id' => null,
                'category' => null,
                'license_type_id' => $licenseTypeIds['TPC'] ?? null,
                'is_required' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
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

    /**
     * @param  Collection<string, int>  $typeIds
     */
    private function seedDemoDocuments($typeIds, $now): void
    {
        $nurses = DB::table('nurses')->whereIn('staff_no', ['N001', 'N002', 'N003', 'N004', 'N005', 'N006'])->get(['id', 'staff_no']);

        if ($nurses->isEmpty()) {
            return;
        }

        $completeStaff = ['N001', 'N002', 'N005', 'N006'];
        $partialDocuments = [
            'N003' => [
                'verified' => ['KAHWIN', 'PASPORT', 'LAHIR', 'FOTO'],
                'pending' => ['AMALAN'],
            ],
            'N004' => [
                'verified' => ['PASPORT', 'FOTO'],
                'pending' => [],
            ],
        ];
        $typeNames = collect($this->documentTypes())->pluck('name', 'code');

        foreach ($nurses as $nurse) {
            $documents = [];

            if (in_array($nurse->staff_no, $completeStaff, true)) {
                foreach ($typeIds as $code => $typeId) {
                    $documents[] = ['code' => $code, 'status' => 'verified'];
                }
            } else {
                foreach ($partialDocuments[$nurse->staff_no]['verified'] ?? [] as $code) {
                    $documents[] = ['code' => $code, 'status' => 'verified'];
                }

                foreach ($partialDocuments[$nurse->staff_no]['pending'] ?? [] as $code) {
                    $documents[] = ['code' => $code, 'status' => 'pending'];
                }
            }

            foreach ($documents as $document) {
                $code = $document['code'];
                $path = 'dokumen/'.$nurse->staff_no.'-'.$code.'.pdf';
                Storage::disk('public')->put($path, 'Demo '.$typeNames[$code].' '.$nurse->staff_no);

                DB::table('nurse_documents')->insert([
                    'nurse_id' => $nurse->id,
                    'document_type_id' => $typeIds[$code],
                    'title' => $typeNames[$code],
                    'file_path' => $path,
                    'original_name' => $code.'.pdf',
                    'version' => 1,
                    'issued_at' => $now->copy()->subYear()->toDateString(),
                    'expires_at' => null,
                    'verification_status' => $document['status'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
};
