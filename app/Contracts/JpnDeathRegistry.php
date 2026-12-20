<?php

namespace App\Contracts;

interface JpnDeathRegistry
{
    /**
     * @param  list<string>  $identityNumbers
     * @return list<array{ic_no: string, name: string, died_on: string, notes: string|null}>
     */
    public function lookup(array $identityNumbers): array;
}
