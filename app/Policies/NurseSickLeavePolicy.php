<?php

namespace App\Policies;

use App\Models\NurseSickLeave;
use App\Models\User;
use App\Support\AccessScope;

class NurseSickLeavePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRole('matron', 'hr', 'auditor', 'admin', 'nurse');
    }

    public function view(User $user, NurseSickLeave $sickLeave): bool
    {
        return $sickLeave->nurse && AccessScope::canViewNurse($user, $sickLeave->nurse);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageRecords($user);
    }

    public function update(User $user, NurseSickLeave $sickLeave): bool
    {
        return AccessScope::canManageRecords($user);
    }

    public function delete(User $user, NurseSickLeave $sickLeave): bool
    {
        return AccessScope::canManageRecords($user);
    }
}
