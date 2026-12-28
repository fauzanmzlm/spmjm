<?php

namespace App\Support\Workflow;

use Illuminate\Support\Facades\DB;

class RunningNumber
{
    /**
     * The number after the highest one that starts with this prefix, padded to four digits. Callers hold a lock on the
     * series, so two records never share a number.
     */
    public static function next(string $table, string $column, string $prefix): string
    {
        $last = DB::table($table)
            ->where($column, 'like', $prefix.'%')
            ->orderByRaw("LENGTH({$column}) DESC")
            ->orderByDesc($column)
            ->value($column);

        return $prefix.str_pad((string) ((int) substr((string) $last, strlen($prefix)) + 1), 4, '0', STR_PAD_LEFT);
    }
}
