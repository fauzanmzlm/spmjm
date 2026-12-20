<?php

namespace App\Support;

use App\Models\ApprovalRequest;
use App\Models\Nurse;
use App\Models\NurseDocument;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ApprovalService
{
    public static function submitProfile(Nurse $nurse, User $maker, array $changes): ApprovalRequest
    {
        $pending = $nurse->approvalRequests()->where('status', 'pending')->where('request_type', 'profile')->exists();

        if ($pending) {
            throw new RuntimeException('Masih ada permintaan profil yang menunggu pengesahan.');
        }

        $diff = [];
        foreach ($changes as $field => $value) {
            $diff[$field] = [
                'old' => $nurse->getAttribute($field),
                'new' => $value,
            ];
        }

        $request = ApprovalRequest::query()->create([
            'nurse_id' => $nurse->id,
            'maker_id' => $maker->id,
            'request_type' => 'profile',
            'payload_diff' => $diff,
            'status' => 'pending',
        ]);

        AuditLogger::log('submit', $request, meta: ['type' => 'profile']);

        return $request;
    }

    public static function submitDocument(NurseDocument $document, User $maker): ApprovalRequest
    {
        $request = ApprovalRequest::query()->create([
            'nurse_id' => $document->nurse_id,
            'maker_id' => $maker->id,
            'request_type' => 'document',
            'payload_diff' => [
                'document_id' => $document->id,
                'title' => $document->title,
                'file_path' => $document->file_path,
            ],
            'status' => 'pending',
        ]);

        AuditLogger::log('submit', $request, meta: ['type' => 'document']);

        return $request;
    }

    public static function decide(ApprovalRequest $request, User $checker, string $decision, string $remarks): ApprovalRequest
    {
        if (! AccessScope::canApprove($checker)) {
            throw new RuntimeException('Anda tidak dibenarkan mengesahkan permintaan.');
        }

        if ($checker->isRole('matron') && (int) $checker->ward_id !== (int) $request->nurse?->ward_id) {
            throw new RuntimeException('Permintaan ini di luar skop wad anda.');
        }

        if ($request->status !== 'pending') {
            throw new RuntimeException('Permintaan ini telah diputuskan.');
        }

        if (! filled($remarks)) {
            throw new RuntimeException('Catatan wajib diisi.');
        }

        return DB::transaction(function () use ($request, $checker, $decision, $remarks) {
            $request->forceFill([
                'checker_id' => $checker->id,
                'status' => $decision,
                'remarks' => $remarks,
                'decided_at' => now(),
            ])->save();

            if ($decision === 'approved') {
                self::apply($request);
            }

            if ($request->request_type === 'document' && isset($request->payload_diff['document_id'])) {
                NurseDocument::query()->whereKey($request->payload_diff['document_id'])->update([
                    'verification_status' => $decision === 'approved' ? 'verified' : 'rejected',
                    'verified_by' => $checker->id,
                    'verified_at' => now(),
                    'remarks' => $remarks,
                ]);
            }

            $request->nurse?->refreshCompleteness();
            AuditLogger::log($decision, $request, meta: ['remarks' => $remarks]);

            return $request->fresh();
        });
    }

    protected static function apply(ApprovalRequest $request): void
    {
        if ($request->request_type !== 'profile') {
            return;
        }

        $updates = [];
        foreach ($request->payload_diff as $field => $change) {
            $updates[$field] = $change['new'] ?? null;
        }

        $request->nurse?->update($updates);
        AuditLogger::log('update', $request->nurse, meta: ['fields' => array_keys($updates)]);
    }
}
