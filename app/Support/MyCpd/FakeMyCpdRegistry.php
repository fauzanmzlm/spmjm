<?php

namespace App\Support\MyCpd;

use App\Contracts\MyCpdRegistry;
use App\Support\IdentityNumber;

class FakeMyCpdRegistry implements MyCpdRegistry
{
    /**
     * @param  list<string>  $identityNumbers
     * @return list<array{ic_no: string, external_id: string, title: string, training_type: string|null, hours: float|int|string, points: int|null, completed_at: string|null, expires_at: string|null, status: string}>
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

        foreach (config('spmjm.mycpd.records', []) as $record) {
            $icNo = IdentityNumber::normalize($record['ic_no'] ?? null);
            $externalId = trim((string) ($record['external_id'] ?? ''));
            $title = trim((string) ($record['title'] ?? ''));

            if ($icNo === '' || $externalId === '' || $title === '' || ! isset($requested[$icNo])) {
                continue;
            }

            $status = (string) ($record['status'] ?? 'sah');

            $matches[] = [
                'ic_no' => $icNo,
                'external_id' => $externalId,
                'title' => $title,
                'training_type' => filled($record['training_type'] ?? null) ? (string) $record['training_type'] : null,
                'hours' => $record['hours'] ?? 0,
                'points' => isset($record['points']) && $record['points'] !== '' ? (int) $record['points'] : null,
                'completed_at' => filled($record['completed_at'] ?? null) ? (string) $record['completed_at'] : null,
                'expires_at' => filled($record['expires_at'] ?? null) ? (string) $record['expires_at'] : null,
                'status' => in_array($status, ['sah', 'luput'], true) ? $status : 'sah',
            ];
        }

        return $matches;
    }
}
