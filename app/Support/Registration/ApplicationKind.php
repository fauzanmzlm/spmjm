<?php

namespace App\Support\Registration;

use App\Models\ApcType;
use App\Models\Nurse;
use App\Models\NurseLicense;
use App\Models\RegistrationApplication;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * What one kind of application asks for, checks, charges and issues. The workflow is the same for every kind.
 */
abstract class ApplicationKind
{
    /**
     * Labels of the form fields every kind shares.
     *
     * @var array<string, string>
     */
    protected const CONTACT_FIELDS = [
        'alamat_surat' => 'Alamat surat-menyurat',
        'telefon' => 'No. telefon',
        'emel' => 'E-mel',
    ];

    /**
     * @var array<string, string>
     */
    protected const DISCIPLINE_FIELDS = [
        'pernah_tatatertib' => 'Pernah dikenakan tindakan tatatertib atau disabitkan kesalahan jenayah?',
        'butiran_tatatertib' => 'Butiran tindakan atau kesalahan',
    ];

    /**
     * Nurse category by service scheme.
     *
     * @var array<string, string>
     */
    private const SCHEME_TYPES = [
        'JURURAWAT' => 'JB',
        'JURURAWAT_KONTRAK' => 'JB',
        'JURURAWAT_MASYARAKAT' => 'JM',
        'PENOLONG_JURURAWAT' => 'PJ',
        'BIDAN_TERLATIH' => 'BD',
    ];

    public static function for(string $code): self
    {
        return match ($code) {
            'NA' => new ApcKind,
            'NR' => new RonKind,
            default => throw new InvalidArgumentException("Unknown application kind [{$code}]."),
        };
    }

    /**
     * The steps of the BRS flow: code to label.
     *
     * @return array<string, string>
     */
    abstract public function steps(): array;

    /**
     * The BRS step of a stage of the workflow.
     *
     * @param  'submit'|'correct'|'review'|'bill'|'pay'|'decide'|'replace'|'issue'  $stage
     */
    abstract public function step(string $stage): string;

    /**
     * Code of the licence type an approval issues.
     */
    abstract public function licenseCode(): string;

    /**
     * Why the nurse cannot apply today, or null when they can. An application that is checked again is passed along, so
     * it does not block itself.
     */
    abstract public function block(Nurse $nurse, ?RegistrationApplication $current = null): ?string;

    /**
     * Years the applicant can choose from. Empty when the kind has no year to choose.
     *
     * @return list<int>
     */
    public function openYears(Nurse $nurse): array
    {
        return [];
    }

    /**
     * Columns and form_data of a new draft.
     *
     * @return array<string, mixed>
     */
    abstract public function defaults(Nurse $nurse): array;

    /**
     * What follows from the nurse's record and the answers so far, worked out again on every save.
     *
     * @return array<string, mixed>
     */
    abstract public function snapshot(RegistrationApplication $application): array;

    /**
     * Fields the applicant fills in, in the order they are shown: key to label.
     *
     * @return array<string, string>
     */
    abstract public function fields(): array;

    /**
     * An answer as it is read, not as it is stored.
     */
    public function answer(string $field, mixed $value): string
    {
        return match ($field) {
            'pernah_tatatertib' => $value === 'ya' ? 'Ya' : 'Tidak',
            default => is_scalar($value) ? (string) $value : '-',
        };
    }

    /**
     * What this application is for, in a few labelled values.
     *
     * @return array<string, string|null>
     */
    abstract public function summary(RegistrationApplication $application): array;

    /**
     * Rules of a complete form, keyed as on the application.
     *
     * @return array<string, list<mixed>>
     */
    abstract public function rules(RegistrationApplication $application): array;

    /**
     * What is wrong with a form whose fields are all valid on their own: field to message.
     *
     * @return array<string, string>
     */
    public function problems(RegistrationApplication $application): array
    {
        return [];
    }

    /**
     * @return array<string, array{label: string, isRequired: bool}>
     */
    abstract public function attachments(RegistrationApplication $application): array;

    /**
     * Every attachment that attachments() may ask for, whatever the answers are.
     *
     * @return list<string>
     */
    abstract public function attachmentNames(): array;

    /**
     * Statements the reviewer has to tick before confirming.
     *
     * @return array<string, string>
     */
    abstract public function reviewChecks(RegistrationApplication $application): array;

    /**
     * Why the reviewer has to send the application back instead of confirming it, or null. The document prints who the
     * nurse was when they submitted, so a record corrected since then has to reach the application first.
     */
    public function reviewBlock(RegistrationApplication $application): ?string
    {
        $printed = ['nurse_name', 'ic_no', 'ljm_no'];

        return Arr::only($this->identity($application->nurse), $printed) === $application->only($printed)
            ? null
            : 'Nama, No. KP atau No. Pendaftaran LJM jururawat telah berubah. Pulangkan permohonan untuk dikemas kini.';
    }

    /**
     * Figures to keep as they were when the reviewer confirmed them.
     *
     * @return array<string, int>
     */
    public function reviewFigures(RegistrationApplication $application): array
    {
        return [];
    }

    /**
     * What there is to pay: description and amount in sen, or null when nothing is due.
     *
     * @return array{0: string, 1: int}|null
     */
    abstract public function fee(RegistrationApplication $application): ?array;

    /**
     * First and last day of the licence when it is approved on the given day.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    abstract public function period(RegistrationApplication $application, CarbonInterface $approvedOn): array;

    /**
     * Whether an approval of this application cancels that licence.
     */
    abstract public function replaces(RegistrationApplication $application, NurseLicense $license): bool;

    /**
     * Columns of the issued licence that only this kind fills in.
     *
     * @return array<string, mixed>
     */
    public function licenseDetails(RegistrationApplication $application): array
    {
        return [];
    }

    /**
     * The issued document as a PDF, or its draft when there is no licence yet.
     */
    abstract public function render(RegistrationApplication $application, ?NurseLicense $license): string;

    /**
     * The conditions every kind shares.
     */
    protected function commonBlock(Nurse $nurse, ?RegistrationApplication $current): ?string
    {
        $running = $nurse->registrationApplications()->running()->whereKeyNot($current?->id)->first();
        $suspended = $this->suspendedLicense($nurse);

        return match (true) {
            $nurse->hasDisciplinaryCase() => 'Permohonan tidak dibenarkan kerana terdapat tindakan tatatertib. Hubungi Unit APC.',
            $suspended !== null => "{$suspended->licenseType->code} {$suspended->license_no} anda sedang digantung. Hubungi Unit APC.",
            $nurse->requires_tpc => 'Jururawat warga asing menggunakan TPC, bukan APC atau RON.',
            blank($nurse->ljm_no) => 'No. Pendaftaran LJM belum ada dalam profil anda. Minta HR kemas kini.',
            $running !== null => "Anda masih ada permohonan {$running->reference_no} yang sedang diproses.",
            default => null,
        };
    }

    /**
     * @return array{alamat_surat: ?string, telefon: ?string, emel: ?string}
     */
    protected function contactDefaults(Nurse $nurse): array
    {
        return ['alamat_surat' => $nurse->mailing_address, 'telefon' => $nurse->phone, 'emel' => $nurse->email];
    }

    /**
     * The nurse as they stand on the application, so it still reads the same after their record changes.
     *
     * @return array<string, mixed>
     */
    protected function identity(Nurse $nurse): array
    {
        return ['facility_id' => $nurse->facility_id, 'nurse_name' => $nurse->name, 'ic_no' => $nurse->ic_no, 'ljm_no' => $nurse->ljm_no];
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function commonRules(): array
    {
        return [
            'apc_type_id' => ['required', Rule::exists('apc_types', 'id')->where('is_active', true)],
            'form_data.alamat_surat' => ['required', 'string', 'max:500'],
            'form_data.telefon' => ['required', 'string', 'max:30'],
            'form_data.emel' => ['required', 'email', 'max:255'],
            'form_data.pernah_tatatertib' => ['required', Rule::in(['ya', 'tidak'])],
            'form_data.butiran_tatatertib' => ['nullable', 'required_if:form_data.pernah_tatatertib,ya', 'string', 'max:1000'],
        ];
    }

    /**
     * The nurse's category from their grade, or from their last APC when the grade does not tell.
     */
    protected function defaultTypeId(Nurse $nurse): ?int
    {
        $code = self::SCHEME_TYPES[$nurse->grade?->serviceScheme?->code] ?? null;

        return $code !== null
            ? ApcType::query()->where('code', $code)->where('is_active', true)->value('id')
            : $nurse->licenses()->whereNotNull('apc_type_id')->latest('expires_at')->value('apc_type_id');
    }

    /**
     * A new licence would get around the suspension of the one that still runs.
     */
    private function suspendedLicense(Nurse $nurse): ?NurseLicense
    {
        return $nurse->licenses()
            ->with('licenseType')
            ->whereRelation('licenseType', fn (Builder $type): Builder => $type->whereIn('code', NurseLicense::REGISTER_CODES))
            ->where('status', NurseLicense::STATUS_SUSPENDED)
            ->where(fn (Builder $running): Builder => $running->whereNull('expires_at')->orWhereDate('expires_at', '>=', today()))
            ->first();
    }
}
