<?php

namespace App\Support\Tpc;

use App\Models\Facility;
use App\Models\TpcQuota;
use App\Models\User;
use App\Support\AuditLogger;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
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
     * @param  array<string, mixed>  $data
     * @return array{facility_id: int, letter_no: string, count: int, expires_on: string, letter_path: string}
     */
    private static function validated(array $data): array
    {
        return Validator::make($data, [
            'facility_id' => ['required', 'integer'],
            'letter_no' => ['required', 'string', 'max:255'],
            'count' => ['required', 'integer', 'min:1', 'max:'.QuotaSubmission::MAX_COUNT],
            'expires_on' => ['required', 'date', 'after_or_equal:today'],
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
            'after_or_equal' => 'Kuota ini telah tamat. Fasiliti perlu memohon Pembaharuan Kuota.',
        ])->validate();
    }
}
