<?php

namespace App\Policies;

use App\Models\NurseEmployer;
use App\Models\User;
use App\Support\AccessScope;

class NurseEmployerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRole('matron', 'hr', 'auditor', 'admin', 'nurse');
    }

    public function view(User $user, NurseEmployer $employer): bool
    {
        return $employer->nurse && AccessScope::canViewNurse($user, $employer->nurse);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageRecords($user);
    }

    public function update(User $user, NurseEmployer $employer): bool
    {
        return AccessScope::canManageRecords($user);
    }

    public function delete(User $user, NurseEmployer $employer): bool
    {
        return AccessScope::canManageRecords($user);
    }
}
