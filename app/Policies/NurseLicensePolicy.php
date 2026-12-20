<?php

namespace App\Policies;

use App\Models\NurseLicense;
use App\Models\User;
use App\Support\AccessScope;

class NurseLicensePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRole('matron', 'hr', 'auditor', 'admin');
    }

    public function view(User $user, NurseLicense $license): bool
    {
        return $license->nurse && AccessScope::canViewNurse($user, $license->nurse);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageRecords($user);
    }

    public function update(User $user, NurseLicense $license): bool
    {
        return AccessScope::canManageRecords($user);
    }

    public function delete(User $user, NurseLicense $license): bool
    {
        return $user->isRole('admin');
    }
}
