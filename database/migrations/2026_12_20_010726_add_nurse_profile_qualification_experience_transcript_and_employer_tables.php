<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('professional_qualifications', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('academic_qualifications', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('work_fields', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('job_titles', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('states', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('marital_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('nurses', function (Blueprint $table) {
            $table->boolean('is_permanent_resident')->default(false)->after('nationality');
            $table->string('place_of_birth')->nullable()->after('date_of_birth');
            $table->foreignId('nationality_country_id')->nullable()->after('nationality')->constrained('countries')->nullOnDelete();
            $table->foreignId('marital_status_id')->nullable()->after('gender')->constrained('marital_statuses')->nullOnDelete();
            $table->string('address_postcode')->nullable()->after('address');
            $table->string('address_city')->nullable()->after('address_postcode');
            $table->foreignId('address_country_id')->nullable()->after('address_city')->constrained('countries')->nullOnDelete();
            $table->string('mailing_postcode')->nullable()->after('mailing_address');
            $table->string('mailing_city')->nullable()->after('mailing_postcode');
            $table->foreignId('mailing_state_id')->nullable()->after('mailing_city')->constrained('states')->nullOnDelete();
        });

        Schema::table('nurse_qualifications', function (Blueprint $table) {
            $table->foreignId('academic_qualification_id')->nullable()->after('specialization_id')->constrained('academic_qualifications')->nullOnDelete();
            $table->foreignId('professional_qualification_id')->nullable()->after('academic_qualification_id')->constrained('professional_qualifications')->nullOnDelete();
            $table->string('field')->nullable()->after('name');
            $table->date('qualified_at')->nullable()->after('year');
        });

        Schema::create('nurse_work_experiences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nurse_id')->constrained()->cascadeOnDelete();
            $table->date('started_on');
            $table->date('ended_on')->nullable();
            $table->foreignId('work_field_id')->nullable()->constrained('work_fields')->nullOnDelete();
            $table->foreignId('job_title_id')->nullable()->constrained('job_titles')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('nurse_employers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nurse_id')->constrained()->cascadeOnDelete();
            $table->string('employer_name');
            $table->date('valid_from')->nullable();
            $table->date('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('training_transcript_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('sort_order')->unique();
            $table->string('name');
            $table->unsignedSmallInteger('ljm_duration');
            $table->string('unit', 1);
            $table->string('group');
            $table->timestamps();
        });

        Schema::create('nurse_training_transcripts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nurse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('training_transcript_item_id')->constrained('training_transcript_items')->cascadeOnDelete();
            $table->unsignedSmallInteger('recorded_duration')->nullable();
            $table->timestamps();
            $table->unique(['nurse_id', 'training_transcript_item_id'], 'nurse_transcript_item_unique');
        });

        $this->seedLookups();
        $this->migrateEducationRecords();
        $this->seedTranscriptItems();
    }

    public function down(): void
    {
        Schema::dropIfExists('nurse_training_transcripts');
        Schema::dropIfExists('training_transcript_items');
        Schema::dropIfExists('nurse_employers');
        Schema::dropIfExists('nurse_work_experiences');

        Schema::table('nurse_qualifications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('academic_qualification_id');
            $table->dropConstrainedForeignId('professional_qualification_id');
            $table->dropColumn(['field', 'qualified_at']);
        });

        DB::table('nurse_qualifications')->where('kind', 'akademik')->update(['kind' => 'pendidikan']);
        DB::table('nurse_qualifications')->where('kind', 'ikhtisas')->delete();

        Schema::table('nurses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('nationality_country_id');
            $table->dropConstrainedForeignId('marital_status_id');
            $table->dropConstrainedForeignId('address_country_id');
            $table->dropConstrainedForeignId('mailing_state_id');
            $table->dropColumn([
                'is_permanent_resident',
                'place_of_birth',
                'address_postcode',
                'address_city',
                'mailing_postcode',
                'mailing_city',
            ]);
        });

        Schema::dropIfExists('marital_statuses');
        Schema::dropIfExists('states');
        Schema::dropIfExists('countries');
        Schema::dropIfExists('job_titles');
        Schema::dropIfExists('work_fields');
        Schema::dropIfExists('academic_qualifications');
        Schema::dropIfExists('professional_qualifications');
    }

    private function seedLookups(): void
    {
        $now = now();

        DB::table('academic_qualifications')->insert([
            'code' => 'DIP',
            'name' => 'Diploma Kejururawatan',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('countries')->insert([
            'code' => 'MY',
            'name' => 'Malaysia',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ([
            ['JHR', 'Johor'],
            ['KDH', 'Kedah'],
            ['KTN', 'Kelantan'],
            ['MLK', 'Melaka'],
            ['NSN', 'Negeri Sembilan'],
            ['PHG', 'Pahang'],
            ['PNG', 'Pulau Pinang'],
            ['PRK', 'Perak'],
            ['PLS', 'Perlis'],
            ['SBH', 'Sabah'],
            ['SWK', 'Sarawak'],
            ['SGR', 'Selangor'],
            ['TRG', 'Terengganu'],
            ['KUL', 'W.P. Kuala Lumpur'],
            ['LBN', 'W.P. Labuan'],
            ['PJY', 'W.P. Putrajaya'],
        ] as [$code, $name]) {
            DB::table('states')->insert([
                'code' => $code,
                'name' => $name,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach ([
            ['BUJANG', 'Bujang'],
            ['BERKAHWIN', 'Berkahwin'],
            ['BERCERAI', 'Bercerai'],
            ['BALU', 'Balu'],
            ['DUDA', 'Duda'],
        ] as [$code, $name]) {
            DB::table('marital_statuses')->insert([
                'code' => $code,
                'name' => $name,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    private function migrateEducationRecords(): void
    {
        $now = now();
        $educationRows = DB::table('nurse_qualifications')->where('kind', 'pendidikan')->get();

        foreach ($educationRows as $row) {
            $qualificationId = DB::table('academic_qualifications')->where('name', $row->name)->value('id');

            if (! $qualificationId) {
                $qualificationId = DB::table('academic_qualifications')->insertGetId([
                    'code' => 'AKD'.$row->id,
                    'name' => $row->name,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            DB::table('nurse_qualifications')->where('id', $row->id)->update([
                'kind' => 'akademik',
                'academic_qualification_id' => $qualificationId,
                'qualified_at' => $row->year ? sprintf('%04d-01-01', $row->year) : null,
            ]);
        }

        $malaysiaId = DB::table('countries')->where('code', 'MY')->value('id');

        DB::table('nurses')->where('nationality', 'Malaysia')->update([
            'nationality_country_id' => $malaysiaId,
        ]);
    }

    private function seedTranscriptItems(): void
    {
        $now = now();

        foreach ($this->transcriptItems() as $index => $item) {
            DB::table('training_transcript_items')->insert([
                'sort_order' => $index + 1,
                'name' => $item['name'],
                'ljm_duration' => $item['duration'],
                'unit' => $item['unit'],
                'group' => $item['group'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * @return list<array{name: string, duration: int, unit: string, group: string}>
     */
    private function transcriptItems(): array
    {
        return [
            ['name' => 'HS-Anatomy, Physiology & Biochemistry', 'duration' => 104, 'unit' => 'J', 'group' => 'teori'],
            ['name' => 'HS-Microbiology', 'duration' => 20, 'unit' => 'J', 'group' => 'teori'],
            ['name' => 'HS-Environmental Health', 'duration' => 16, 'unit' => 'J', 'group' => 'teori'],
            ['name' => 'HS-Parasitology', 'duration' => 20, 'unit' => 'J', 'group' => 'teori'],
            ['name' => 'HS-Epidemiology', 'duration' => 10, 'unit' => 'J', 'group' => 'teori'],
            ['name' => 'HS-Anaesthesia', 'duration' => 6, 'unit' => 'J', 'group' => 'teori'],
            ['name' => 'BS-Psychology', 'duration' => 20, 'unit' => 'J', 'group' => 'teori'],
            ['name' => 'BS-Sociology', 'duration' => 22, 'unit' => 'J', 'group' => 'teori'],
            ['name' => 'BS-Communication', 'duration' => 10, 'unit' => 'J', 'group' => 'teori'],
            ['name' => 'BS-Civics', 'duration' => 10, 'unit' => 'J', 'group' => 'teori'],
            ['name' => 'BS-Human & Public Relations', 'duration' => 18, 'unit' => 'J', 'group' => 'teori'],
            ['name' => 'BS-Professional Development', 'duration' => 20, 'unit' => 'J', 'group' => 'teori'],
            ['name' => 'BS-Medical-Legal Aspect of Nursing', 'duration' => 10, 'unit' => 'J', 'group' => 'teori'],
            ['name' => 'NS-Principle & Practice of Nursing', 'duration' => 160, 'unit' => 'J', 'group' => 'sains'],
            ['name' => 'NS-Community Health Nursing', 'duration' => 196, 'unit' => 'J', 'group' => 'sains'],
            ['name' => 'NS-Fluids & Electrolytes Imbalance', 'duration' => 40, 'unit' => 'J', 'group' => 'sains'],
            ['name' => 'NS-Burns and Scalds', 'duration' => 16, 'unit' => 'J', 'group' => 'sains'],
            ['name' => 'NS-Infection & Inflammatory Conditions', 'duration' => 60, 'unit' => 'J', 'group' => 'sains'],
            ['name' => 'NP-Respiratory System', 'duration' => 32, 'unit' => 'J', 'group' => 'sains'],
            ['name' => 'NP-Haemopoietic System', 'duration' => 50, 'unit' => 'J', 'group' => 'sains'],
            ['name' => 'NP-Alimentary System', 'duration' => 80, 'unit' => 'J', 'group' => 'sains'],
            ['name' => 'NP-Cardiovascular System', 'duration' => 50, 'unit' => 'J', 'group' => 'sains'],
            ['name' => 'NP-Reproductive System (Gynae)', 'duration' => 32, 'unit' => 'J', 'group' => 'sains'],
            ['name' => 'NP-Musculoskeletal System', 'duration' => 40, 'unit' => 'J', 'group' => 'sains'],
            ['name' => 'NP-Endocrine System', 'duration' => 32, 'unit' => 'J', 'group' => 'sains'],
            ['name' => 'NP-Genitourinary System', 'duration' => 32, 'unit' => 'J', 'group' => 'sains'],
            ['name' => 'NP-Communicable Infections', 'duration' => 32, 'unit' => 'J', 'group' => 'sains'],
            ['name' => 'NP-Nervous System', 'duration' => 40, 'unit' => 'J', 'group' => 'sains'],
            ['name' => 'NP-Skin', 'duration' => 16, 'unit' => 'J', 'group' => 'sains'],
            ['name' => 'NP-Eye', 'duration' => 32, 'unit' => 'J', 'group' => 'sains'],
            ['name' => 'NP-Ear,Nose & Throat', 'duration' => 32, 'unit' => 'J', 'group' => 'sains'],
            ['name' => 'NP-Mental', 'duration' => 64, 'unit' => 'J', 'group' => 'sains'],
            ['name' => 'NP-Obstetric Nursing/ Pediatrics', 'duration' => 64, 'unit' => 'J', 'group' => 'sains'],
            ['name' => 'NP-Gerontological Nursing', 'duration' => 20, 'unit' => 'J', 'group' => 'sains'],
            ['name' => 'NP-Emergency & Disaster Management', 'duration' => 20, 'unit' => 'J', 'group' => 'sains'],
            ['name' => 'NP-Principle of Management', 'duration' => 80, 'unit' => 'J', 'group' => 'sains'],
            ['name' => 'NP-Health System Research', 'duration' => 32, 'unit' => 'J', 'group' => 'sains'],
            ['name' => 'NP-Pharmacology', 'duration' => 42, 'unit' => 'J', 'group' => 'sains'],
            ['name' => 'NP-Nutrition', 'duration' => 8, 'unit' => 'J', 'group' => 'sains'],
            ['name' => 'Amali - Medical', 'duration' => 14, 'unit' => 'M', 'group' => 'amali'],
            ['name' => 'Amali - Surgical', 'duration' => 13, 'unit' => 'M', 'group' => 'amali'],
            ['name' => 'Amali - Orthopaedic', 'duration' => 1, 'unit' => 'M', 'group' => 'amali'],
            ['name' => 'Amali - Paediatric', 'duration' => 5, 'unit' => 'M', 'group' => 'amali'],
            ['name' => 'Amali - Gynaecological', 'duration' => 1, 'unit' => 'M', 'group' => 'amali'],
            ['name' => 'Amali - Obstetrics', 'duration' => 2, 'unit' => 'M', 'group' => 'amali'],
            ['name' => 'Amali - Dermatology', 'duration' => 0, 'unit' => 'M', 'group' => 'amali'],
            ['name' => 'Amali - Eye', 'duration' => 1, 'unit' => 'M', 'group' => 'amali'],
            ['name' => 'Amali - ENT', 'duration' => 1, 'unit' => 'M', 'group' => 'amali'],
            ['name' => 'Amali - Communicable', 'duration' => 0, 'unit' => 'M', 'group' => 'amali'],
            ['name' => 'Amali - Psychiatric', 'duration' => 1, 'unit' => 'M', 'group' => 'amali'],
            ['name' => 'Amali - Intensive Care', 'duration' => 0, 'unit' => 'M', 'group' => 'amali'],
            ['name' => 'Amali - OT Technique', 'duration' => 2, 'unit' => 'M', 'group' => 'amali'],
            ['name' => 'Amali - Accident & Emergency', 'duration' => 1, 'unit' => 'M', 'group' => 'amali'],
            ['name' => 'Amali - Community', 'duration' => 6, 'unit' => 'M', 'group' => 'amali'],
            ['name' => 'Amali - Management', 'duration' => 2, 'unit' => 'M', 'group' => 'amali'],
        ];
    }
};
