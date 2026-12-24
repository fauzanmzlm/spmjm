<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var list<string>
     */
    private array $academicKinds = ['akademik', 'pendidikan'];

    /**
     * @var list<string>
     */
    private array $professionalKinds = ['ikhtisas', 'pos_basik'];

    public function up(): void
    {
        Schema::create('nurse_academic_qualifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nurse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_qualification_id')->nullable()->constrained('academic_qualifications')->nullOnDelete();
            $table->string('name');
            $table->string('institution')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->date('qualified_at')->nullable();
            $table->string('certificate_no')->nullable();
            $table->timestamps();
        });

        Schema::create('nurse_professional_qualifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nurse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('qualification_level_id')->nullable()->constrained('qualification_levels')->nullOnDelete();
            $table->foreignId('specialization_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('field')->nullable();
            $table->string('institution')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->date('qualified_at')->nullable();
            $table->string('certificate_no')->nullable();
            $table->timestamps();
        });

        $unknownKinds = DB::table('nurse_qualifications')
            ->where(function ($query): void {
                $query->whereNull('kind')
                    ->orWhereNotIn('kind', [...$this->academicKinds, ...$this->professionalKinds]);
            })
            ->exists();

        if ($unknownKinds) {
            throw new RuntimeException('Tidak dapat mengasingkan nurse_qualifications kerana terdapat nilai kind yang tidak dikenali.');
        }

        foreach (DB::table('nurse_qualifications')->whereIn('kind', $this->academicKinds)->orderBy('id')->cursor() as $row) {
            DB::table('nurse_academic_qualifications')->insert([
                'id' => $row->id,
                'nurse_id' => $row->nurse_id,
                'academic_qualification_id' => $row->academic_qualification_id,
                'name' => $row->name,
                'institution' => $row->institution,
                'year' => $row->year,
                'qualified_at' => $row->qualified_at,
                'certificate_no' => $row->certificate_no,
                'created_at' => $row->created_at,
                'updated_at' => $row->updated_at,
            ]);
        }

        foreach (DB::table('nurse_qualifications')->whereIn('kind', $this->professionalKinds)->orderBy('id')->cursor() as $row) {
            DB::table('nurse_professional_qualifications')->insert([
                'id' => $row->id,
                'nurse_id' => $row->nurse_id,
                'qualification_level_id' => $row->qualification_level_id,
                'specialization_id' => $row->specialization_id,
                'name' => $row->name,
                'field' => $row->field,
                'institution' => $row->institution,
                'year' => $row->year,
                'qualified_at' => $row->qualified_at,
                'certificate_no' => $row->certificate_no,
                'created_at' => $row->created_at,
                'updated_at' => $row->updated_at,
            ]);
        }

        $academicIds = DB::table('nurse_academic_qualifications')->pluck('id');
        $professionalIds = DB::table('nurse_professional_qualifications')->pluck('id');

        if ($academicIds->isNotEmpty()) {
            DB::table('audit_logs')
                ->where('target_type', 'App\\Models\\NurseQualification')
                ->whereIn('target_id', $academicIds)
                ->update(['target_type' => 'App\\Models\\NurseAcademicQualification']);
        }

        if ($professionalIds->isNotEmpty()) {
            DB::table('audit_logs')
                ->where('target_type', 'App\\Models\\NurseQualification')
                ->whereIn('target_id', $professionalIds)
                ->update(['target_type' => 'App\\Models\\NurseProfessionalQualification']);
        }

        Schema::dropIfExists('nurse_qualifications');
    }

    public function down(): void
    {
        Schema::create('nurse_qualifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nurse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('specialization_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('academic_qualification_id')->nullable()->constrained('academic_qualifications')->nullOnDelete();
            $table->foreignId('qualification_level_id')->nullable()->constrained('qualification_levels')->nullOnDelete();
            $table->string('kind')->default('pendidikan');
            $table->string('name');
            $table->string('field')->nullable();
            $table->string('institution')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->date('qualified_at')->nullable();
            $table->string('certificate_no')->nullable();
            $table->timestamps();
            $table->index(['nurse_id', 'kind']);
        });

        foreach (DB::table('nurse_academic_qualifications')->orderBy('id')->cursor() as $row) {
            DB::table('nurse_qualifications')->insert([
                'id' => $row->id,
                'nurse_id' => $row->nurse_id,
                'specialization_id' => null,
                'academic_qualification_id' => $row->academic_qualification_id,
                'qualification_level_id' => null,
                'kind' => 'akademik',
                'name' => $row->name,
                'field' => null,
                'institution' => $row->institution,
                'year' => $row->year,
                'qualified_at' => $row->qualified_at,
                'certificate_no' => $row->certificate_no,
                'created_at' => $row->created_at,
                'updated_at' => $row->updated_at,
            ]);

            DB::table('audit_logs')
                ->where('target_type', 'App\\Models\\NurseAcademicQualification')
                ->where('target_id', $row->id)
                ->update(['target_type' => 'App\\Models\\NurseQualification']);
        }

        foreach (DB::table('nurse_professional_qualifications')->orderBy('id')->cursor() as $row) {
            $payload = [
                'nurse_id' => $row->nurse_id,
                'specialization_id' => $row->specialization_id,
                'academic_qualification_id' => null,
                'qualification_level_id' => $row->qualification_level_id,
                'kind' => 'ikhtisas',
                'name' => $row->name,
                'field' => $row->field,
                'institution' => $row->institution,
                'year' => $row->year,
                'qualified_at' => $row->qualified_at,
                'certificate_no' => $row->certificate_no,
                'created_at' => $row->created_at,
                'updated_at' => $row->updated_at,
            ];

            $idTaken = DB::table('nurse_qualifications')->where('id', $row->id)->exists();
            $restoredId = $idTaken
                ? DB::table('nurse_qualifications')->insertGetId($payload)
                : tap($row->id, function (int $id) use ($payload): void {
                    DB::table('nurse_qualifications')->insert(['id' => $id, ...$payload]);
                });

            DB::table('audit_logs')
                ->where('target_type', 'App\\Models\\NurseProfessionalQualification')
                ->where('target_id', $row->id)
                ->update([
                    'target_type' => 'App\\Models\\NurseQualification',
                    'target_id' => $restoredId,
                ]);
        }

        Schema::dropIfExists('nurse_professional_qualifications');
        Schema::dropIfExists('nurse_academic_qualifications');
    }
};
