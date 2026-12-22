<?php

namespace App\Contracts;

interface MyCpdRegistry
{
    /**
     * @param  list<string>  $identityNumbers
     * @return list<array{ic_no: string, external_id: string, title: string, training_type: string|null, hours: float|int|string, points: int|null, completed_at: string|null, expires_at: string|null, status: string}>
     */
    public function lookup(array $identityNumbers): array;
}
