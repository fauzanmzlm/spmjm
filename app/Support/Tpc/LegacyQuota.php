<?php

namespace App\Support\Tpc;

use App\Models\Facility;
use App\Models\TpcCertificateApplication;
use App\Models\TpcQuota;
use App\Models\TpcQuotaApplication;
use App\Models\User;
use App\Support\AuditLogger;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Quotas approved on paper before this system existed. The TPC unit records them, so that their facilities can apply for
 * certificates straight away instead of waiting for a renewal.
 */
class LegacyQuota
{
    public const DIRECTORY = 'tpc/kuota-lama';

    public static function canRegister(?User $user): bool
    {
        return ($user?->is_active ?? false) && $user->isRole('unit_tpc');
    }

    /**
     * Facilities that may hold a quota but have none on record.
     *
     * @return Builder<Facility>
     */
    public static function facilities(): Builder
    {
        return Facility::query()->quotaApplicants()->whereNotIn('id', TpcQuota::query()->select('facility_id'));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function register(User $user, array $data): TpcQuota
    {
        abort_unless(self::canRegister($user), 403);

        $details = self::validated($data);

        return DB::transaction(function () use ($user, $details): TpcQuota {
            Facility::query()->whereKey($details['facility_id'])->lockForUpdate()->first();

            if (self::facilities()->whereKey($details['facility_id'])->doesntExist()) {
                throw ValidationException::withMessages(['facility_id' => 'Fasiliti ini tidak layak atau kuotanya sudah direkod.']);
            }

            $quota = TpcQuota::query()->create([...$details, 'is_legacy' => true, 'registered_by' => $user->id]);

            AuditLogger::log('create', $quota, meta: ['fasiliti' => $quota->facility->name, 'kuota_lama' => $quota->letter_no]);

            return $quota;
        });
    }

    /**
     * Registered quotas that no approved application has changed yet. Afterwards the count and the end date also come
     * from letters of this system, and correcting them here would undo those.
     *
     * @return Builder<TpcQuota>
     */
    public static function correctable(): Builder
    {
        return TpcQuota::query()
            ->whereNotNull('registered_by')
            ->whereNotIn('facility_id', TpcQuotaApplication::query()->where('decision', TpcQuotaApplication::DECISION_APPROVED)->select('facility_id'));
    }

    /**
     * Put right what was typed wrongly. The copy of the letter stays unless a new one is given.
     *
     * @param  array<string, mixed>  $data
     */
    public static function correct(User $user, TpcQuota $quota, array $data): void
    {
        abort_unless(self::canRegister($user), 403);

        $details = Arr::except(self::validated([
            ...$data,
            'facility_id' => $quota->facility_id,
            'letter_path' => $data['letter_path'] ?? $quota->letter_path,
        ]), ['facility_id']);

        self::change($quota, function (TpcQuota $current) use ($details): void {
            $before = $current->only(['letter_no', 'count', 'expires_on']);
            $current->fill($details);

            if ($current->isDirty('expires_on')) {
                $current->reminded_at = null;
            }

            $current->save();
            AuditLogger::log('update', $current, meta: [
                'fasiliti' => $current->facility->name,
                'sebelum' => $before,
                'selepas' => $current->only(['letter_no', 'count', 'expires_on']),
            ]);
        });

        $quota->refresh();
    }

    /**
     * Take back a quota that was registered for the wrong facility.
     */
    public static function remove(User $user, TpcQuota $quota): void
    {
        abort_unless(self::canRegister($user), 403);

        self::change($quota, function (TpcQuota $current): void {
            $isUsed = CertificateSlots::for($current->facility)->used > 0
                || TpcCertificateApplication::query()->running()->where('facility_id', $current->facility_id)->exists();

            if ($isUsed) {
                throw ValidationException::withMessages(['quota_id' => 'Fasiliti ini sudah ada sijil atau permohonan TPC. Betulkan butiran kuota sahaja.']);
            }

            AuditLogger::log('delete', $current, meta: ['fasiliti' => $current->facility->name, 'kuota_lama' => $current->letter_no, 'bilangan' => $current->count]);
            $current->delete();
        });

        Storage::disk('local')->delete($quota->letter_path);
    }

    /**
     * The facility is locked first, as when a quota is registered or raised.
     *
     * @param  Closure(TpcQuota): void  $change
     */
    private static function change(TpcQuota $quota, Closure $change): void
    {
        DB::transaction(function () use ($quota, $change): void {
            Facility::query()->whereKey($quota->facility_id)->lockForUpdate()->first();
            $current = self::correctable()->whereKey($quota->id)->lockForUpdate()->first();

            if ($current === null) {
                throw ValidationException::withMessages(['quota_id' => 'Kuota ini sudah berubah melalui permohonan yang diluluskan, jadi tidak boleh dibetulkan di sini.']);
            }

            if (self::isBeingDecided($quota->facility_id)) {
                throw ValidationException::withMessages(['quota_id' => 'Permohonan kuota fasiliti ini sedang disemak. Pulangkan permohonan itu dahulu.']);
            }

            $change($current);
        });
    }

    /**
     * An application under review was worked out from the quota on record. Once returned, it is worked out again.
     */
    private static function isBeingDecided(int $facilityId): bool
    {
        return TpcQuotaApplication::query()
            ->where('facility_id', $facilityId)
            ->whereIn('status', [TpcQuotaApplication::STATUS_REVIEW, TpcQuotaApplication::STATUS_APPROVAL])
            ->exists();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{facility_id: int, letter_no: string, count: int, expires_on: string, letter_path: string}
     */
    private static function validated(array $data): array
    {
        return Validator::make($data, [
            'facility_id' => ['required', 'integer'],
            'letter_no' => ['required', 'string', 'max:255'],
            'count' => ['required', 'integer', 'min:1', 'max:'.QuotaSubmission::MAX_COUNT],
            'expires_on' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:'.QuotaSubmission::latestDeclaredExpiry()],
            'letter_path' => ['required', 'string', function (string $attribute, mixed $value, Closure $fail): void {
                if (dirname((string) $value) !== self::DIRECTORY) {
                    $fail('Muat naik semula salinan surat.');
                }
            }],
        ], [
            'required' => 'Medan ini wajib diisi.',
            'integer' => 'Isi nombor bulat.',
            'min' => 'Nilai minimum ialah :min.',
            'max' => 'Nilai terlalu besar atau terlalu panjang.',
            'date' => 'Tarikh tidak sah.',
            'before_or_equal' => QuotaSubmission::EXPIRY_TOO_FAR,
            'after_or_equal' => 'Kuota ini telah tamat. Fasiliti perlu memohon Pembaharuan Kuota.',
        ])->validate();
    }
}
