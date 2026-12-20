<?php

namespace App\Support\Jpn;

use App\Contracts\JpnDeathRegistry;
use App\Support\IdentityNumber;

class FakeJpnDeathRegistry implements JpnDeathRegistry
{
    /**
     * @param  list<string>  $identityNumbers
     * @return list<array{ic_no: string, name: string, died_on: string, notes: string|null}>
     */
    public function lookup(array $identityNumbers): array
    {
        $requested = [];

        foreach ($identityNumbers as $identityNumber) {
            $normalized = IdentityNumber::normalize($identityNumber);

            if ($normalized !== '') {
                $requested[$normalized] = true;
            }
        }

        $matches = [];

        foreach (config('spmjm.jpn.matches', []) as $match) {
            $icNo = IdentityNumber::normalize($match['ic_no'] ?? null);

            if ($icNo === '' || ! isset($requested[$icNo])) {
                continue;
            }

            $matches[] = [
                'ic_no' => $icNo,
                'name' => (string) ($match['name'] ?? ''),
                'died_on' => (string) ($match['died_on'] ?? ''),
                'notes' => filled($match['notes'] ?? null) ? (string) $match['notes'] : null,
            ];
        }

        return $matches;
    }
}
