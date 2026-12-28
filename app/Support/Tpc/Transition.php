<?php

namespace App\Support\Tpc;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * One status change of an application, shared by the quota and the certificate workflows.
 */
class Transition
{
    /**
     * Run the change on a freshly locked copy, so of two people acting at once only the first succeeds.
     *
     * @template TRecord of Model
     *
     * @param  TRecord  $record
     * @param  list<string>  $from
     * @param  Closure(TRecord): void  $change
     */
    public static function run(Model $record, array $from, Closure $change): void
    {
        $current = DB::transaction(function () use ($record, $from, $change): Model {
            $current = $record->newQuery()->lockForUpdate()->find($record->getKey());

            if ($current === null || ! in_array($current->status, $from, true)) {
                throw ValidationException::withMessages(['status' => 'Permohonan ini telah dikemas kini. Muat semula halaman.']);
            }

            $change($current);

            return $current;
        });

        $record->setRawAttributes($current->getAttributes(), sync: true);
        $record->unsetRelations();
    }

    /**
     * @throws ValidationException when the reason is blank
     */
    public static function reason(string $reason): string
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Nyatakan alasan.']);
        }

        return $reason;
    }
}
