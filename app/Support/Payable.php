<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * A record with fees to pay.
 */
interface Payable
{
    public function payments(): MorphMany;

    /**
     * What the fees are for, as printed on the bill and the receipt.
     *
     * @return array<string, string>
     */
    public function billDetails(): array;
}
