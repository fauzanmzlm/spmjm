<?php

namespace App\Support;

use App\Filament\Resources\Nurses\NurseResource;
use App\Models\ApprovalRequest;
use App\Models\Nurse;
use App\Models\NurseDocument;
use App\Models\User;

class ApprovalRequestReview
{
    /**
     * @var array<string, string>
     */
    private const PROFILE_FIELD_LABELS = [
        'phone' => 'No. telefon bimbit',
        'email' => 'E-mel',
        'address' => 'Alamat',
        'emergency_name' => 'Nama waris',
        'emergency_phone' => 'Telefon waris',
    ];

    /**
     * @return array{
     *     request: ApprovalRequest,
     *     nurse: Nurse|null,
     *     photoUrl: string|null,
     *     nurseStatusLabel: string,
     *     requestTypeLabel: string,
     *     approvalStatusLabel: string,
     *     approvalStatusColor: string,
     *     makerName: string,
     *     checkerName: string,
     *     submittedAt: string,
     *     decidedAt: string,
     *     remarks: string,
     *     isPending: bool,
     *     isProfile: bool,
     *     profileChanges: list<array{label: string, old: string, new: string}>,
     *     documentTitle: string|null,
     *     documentDownloadUrl: string|null,
     *     nurseUrl: string|null
     * }
     */
    public static function present(ApprovalRequest $request, ?User $user): array
    {
        $request->loadMissing(['nurse.grade', 'nurse.ward', 'nurse.facility', 'maker', 'checker']);

        $nurse = $request->nurse;
        $isProfile = $request->request_type === 'profile';
        $document = $isProfile ? null : self::documentFromPayload($request);

        return [
            'request' => $request,
            'nurse' => $nurse,
            'photoUrl' => $nurse ? NurseAvatar::url($nurse) : null,
            'nurseStatusLabel' => Labels::nurseStatus($nurse?->current_status),
            'requestTypeLabel' => Labels::requestType($request->request_type),
            'approvalStatusLabel' => Labels::approvalStatus($request->status),
            'approvalStatusColor' => self::approvalStatusColor($request->status),
            'makerName' => $request->maker?->name ?: '-',
            'checkerName' => $request->checker?->name ?: '-',
            'submittedAt' => $request->created_at?->format('d/m/Y H:i') ?: '-',
            'decidedAt' => $request->decided_at?->format('d/m/Y H:i') ?: '-',
            'remarks' => filled($request->remarks) ? (string) $request->remarks : '-',
            'isPending' => $request->status === 'pending',
            'isProfile' => $isProfile,
            'profileChanges' => $isProfile ? self::profileChanges($request, $user, $nurse) : [],
            'documentTitle' => $isProfile ? null : self::documentTitle($request, $document),
            'documentDownloadUrl' => $isProfile ? null : self::documentDownloadUrl($document, $user, $nurse),
            'nurseUrl' => $nurse && AccessScope::canViewNurse($user, $nurse)
                ? NurseResource::getUrl('view', ['record' => $nurse])
                : null,
        ];
    }

    /**
     * @return list<array{label: string, old: string, new: string}>
     */
    private static function profileChanges(ApprovalRequest $request, ?User $user, ?Nurse $nurse): array
    {
        $changes = [];

        foreach ($request->payload_diff ?? [] as $field => $change) {
            if (! is_string($field) || ! is_array($change)) {
                continue;
            }

            $changes[] = [
                'label' => Labels::titleCase(self::PROFILE_FIELD_LABELS[$field] ?? str_replace('_', ' ', $field)),
                'old' => self::displayValue($field, $change['old'] ?? null, $user, $nurse),
                'new' => self::displayValue($field, $change['new'] ?? null, $user, $nurse),
            ];
        }

        return $changes;
    }

    private static function displayValue(string $field, mixed $value, ?User $user, ?Nurse $nurse): string
    {
        $text = is_scalar($value) ? trim((string) $value) : '';

        if ($field === 'address') {
            return AccessScope::maskAddress($text !== '' ? $text : null, $user, $nurse);
        }

        return $text !== '' ? $text : '-';
    }

    private static function documentFromPayload(ApprovalRequest $request): ?NurseDocument
    {
        $documentId = $request->payload_diff['document_id'] ?? null;

        if (! is_numeric($documentId)) {
            return null;
        }

        return NurseDocument::query()->with('nurse')->find((int) $documentId);
    }

    private static function documentTitle(ApprovalRequest $request, ?NurseDocument $document): string
    {
        $title = $request->payload_diff['title'] ?? $document?->title;

        return filled($title) ? (string) $title : '-';
    }

    private static function documentDownloadUrl(?NurseDocument $document, ?User $user, ?Nurse $nurse): ?string
    {
        if (! $document || ! filled($document->file_path) || ! $nurse) {
            return null;
        }

        if (! AccessScope::canViewNurse($user, $nurse)) {
            return null;
        }

        return route('documents.download', $document);
    }

    private static function approvalStatusColor(?string $status): string
    {
        return match ($status) {
            'approved' => 'success',
            'rejected' => 'danger',
            default => 'warning',
        };
    }
}
