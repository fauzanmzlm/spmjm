<?php

namespace App\Policies;

use App\Models\NurseCredential;
use App\Models\User;
use App\Support\AccessScope;

class NurseCredentialPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRole('matron', 'hr', 'auditor', 'admin');
    }

    public function view(User $user, NurseCredential $credential): bool
    {
        return $credential->nurse && AccessScope::canViewNurse($user, $credential->nurse);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageRecords($user);
    }

    public function update(User $user, NurseCredential $credential): bool
    {
        return AccessScope::canManageRecords($user);
    }

    public function delete(User $user, NurseCredential $credential): bool
    {
        return $user->isRole('admin');
    }
}
