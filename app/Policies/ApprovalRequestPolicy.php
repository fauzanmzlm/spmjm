<?php

namespace App\Policies;

use App\Models\ApprovalRequest;
use App\Models\User;
use App\Support\AccessScope;

class ApprovalRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRole('matron', 'hr', 'auditor', 'admin');
    }

    public function view(User $user, ApprovalRequest $request): bool
    {
        if ($user->isRole('nurse')) {
            return (int) $user->id === (int) $request->maker_id;
        }

        if ($user->isRole('matron')) {
            return (int) $user->ward_id === (int) $request->nurse?->ward_id;
        }

        return $user->isRole('hr', 'auditor', 'admin');
    }

    public function update(User $user, ApprovalRequest $request): bool
    {
        return AccessScope::canApprove($user) && $this->view($user, $request);
    }
}
