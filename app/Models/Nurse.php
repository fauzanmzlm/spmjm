<?php

namespace App\Models;

use App\Support\Completeness;
use App\Support\Labels;
use App\Support\LicenseRules;
use App\Support\NurseProfileLookupCatalog;
use App\Support\NurseStatusCatalog;
use Database\Factories\NurseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Nurse extends Model
{
    /** @use HasFactory<NurseFactory> */
    use HasFactory;

    protected $guarded = [];

    /**
     * Record every grade change after the first grade is assigned, for promotions in Gain & Lost.
     */
    protected static function booted(): void
    {
        static::updated(function (Nurse $nurse): void {
            $previousGradeId = $nurse->getOriginal('grade_id');

            if (! $nurse->wasChanged('grade_id') || ! $previousGradeId || ! $nurse->grade_id) {
                return;
            }

            NurseGradeHistory::query()->create([
                'nurse_id' => $nurse->id,
                'from_grade_id' => $previousGradeId,
                'to_grade_id' => $nurse->grade_id,
                'effective_on' => now()->toDateString(),
                'facility_id' => $nurse->facility_id,
                'recorded_by' => auth()->id(),
            ]);
        });
    }

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'registration_date' => 'date',
            'appointed_at' => 'date',
            'training_started_on' => 'date',
            'training_ended_on' => 'date',
            'board_exam_on' => 'date',
            'intake_month' => 'integer',
            'intake_year' => 'integer',
            'training_institution_type' => 'integer',
            'requires_tpc' => 'boolean',
            'is_permanent_resident' => 'boolean',
            'disciplinary_flag' => 'boolean',
            'completeness_score' => 'integer',
            'died_on' => 'date',
            'death_snapshot' => 'array',
        ];
    }

    public function isDeceased(): bool
    {
        return $this->current_status === NurseStatusCatalog::MENINGGAL;
    }

    public function isActive(): bool
    {
        return $this->current_status === NurseStatusCatalog::AKTIF;
    }

    public function statusLabel(): string
    {
        return Labels::nurseStatus($this->current_status);
    }

    public function statusBadgeColor(): string
    {
        if ($this->isActive()) {
            return 'success';
        }

        if ($this->isDeceased()) {
            return 'danger';
        }

        return 'gray';
    }

    public function nurseStatus(): BelongsTo
    {
        return $this->belongsTo(NurseStatus::class, 'current_status', 'code');
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }

    public function hasDisciplinaryCase(): bool
    {
        return $this->disciplinary_flag
            || in_array($this->current_status, [NurseStatusCatalog::TATATERTIB, NurseStatusCatalog::DIGANTUNG, NurseStatusCatalog::DISENARAI_HITAM], true);
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    /**
     * Every account linked to this record: officers may have one for their work besides their own.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function separation(): HasOne
    {
        return $this->hasOne(NurseSeparation::class);
    }

    public function gradeHistories(): HasMany
    {
        return $this->hasMany(NurseGradeHistory::class);
    }

    public function licenses(): HasMany
    {
        return $this->hasMany(NurseLicense::class)->chaperone();
    }

    public function apcLicenses(): HasMany
    {
        return $this->hasMany(NurseLicense::class)
            ->whereHas('licenseType', fn (Builder $query): Builder => $query->where('code', 'APC'));
    }

    public function registrationApplications(): HasMany
    {
        return $this->hasMany(RegistrationApplication::class);
    }

    public function professionalQualifications(): HasMany
    {
        return $this->hasMany(NurseProfessionalQualification::class);
    }

    public function academicQualifications(): HasMany
    {
        return $this->hasMany(NurseAcademicQualification::class);
    }

    public function workExperiences(): HasMany
    {
        return $this->hasMany(NurseWorkExperience::class)->orderByDesc('started_on');
    }

    public function employers(): HasMany
    {
        return $this->hasMany(NurseEmployer::class)->orderByDesc('valid_from');
    }

    public function sickLeaves(): HasMany
    {
        return $this->hasMany(NurseSickLeave::class)->orderByDesc('started_on');
    }

    public function trainingTranscripts(): HasMany
    {
        return $this->hasMany(NurseTrainingTranscript::class);
    }

    public function nationalityCountry(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'nationality_country_id');
    }

    public function maritalStatus(): BelongsTo
    {
        return $this->belongsTo(MaritalStatus::class);
    }

    public function addressCountry(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'address_country_id');
    }

    public function mailingState(): BelongsTo
    {
        return $this->belongsTo(State::class, 'mailing_state_id');
    }

    public function race(): BelongsTo
    {
        return $this->belongsTo(Race::class);
    }

    public function religion(): BelongsTo
    {
        return $this->belongsTo(Religion::class);
    }

    public function trainingInstitution(): BelongsTo
    {
        return $this->belongsTo(TrainingInstitution::class);
    }

    public function sponsorship(): BelongsTo
    {
        return $this->belongsTo(Sponsorship::class);
    }

    public function trainingInstitutionTypeLabel(): string
    {
        return NurseProfileLookupCatalog::institutionTypes()[$this->training_institution_type] ?? '-';
    }

    public function intakeSessionLabel(): string
    {
        $month = NurseProfileLookupCatalog::months()[$this->intake_month] ?? null;

        if (! $month || ! $this->intake_year) {
            return '-';
        }

        return $month.' '.$this->intake_year;
    }

    public function age(): ?int
    {
        return $this->date_of_birth?->age;
    }

    public function credentials(): HasMany
    {
        return $this->hasMany(NurseCredential::class);
    }

    public function cpdRecords(): HasMany
    {
        return $this->hasMany(NurseCpdRecord::class);
    }

    public function placements(): HasMany
    {
        return $this->hasMany(NursePlacement::class)->orderByDesc('start_date');
    }

    public function currentPlacement(): HasOne
    {
        return $this->hasOne(NursePlacement::class)->where('is_current', true);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(NurseDocument::class);
    }

    public function currentLicense(): ?NurseLicense
    {
        return LicenseRules::currentLicense($this);
    }

    public function canPractice(): bool
    {
        return LicenseRules::canPractice($this);
    }

    public function practiceLabel(): string
    {
        return $this->canPractice() ? 'Boleh amal' : 'Tidak boleh amal';
    }

    public function refreshCompleteness(): void
    {
        $this->forceFill([
            'completeness_score' => Completeness::score($this->fresh(['documents.documentType', 'licenses.licenseType', 'grade'])),
        ])->saveQuietly();
    }
}
