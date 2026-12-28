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

    /**
     * An issued certificate has to stay what its PDF and public page say, so it can only be suspended and released.
     */
    public function update(User $user, NurseLicense $license): bool
    {
        return AccessScope::canManageRecords($user)
            && (! $license->isIssued() || array_key_exists($license->status, NurseLicense::ISSUED_STATUSES));
    }

    public function delete(User $user, NurseLicense $license): bool
    {
        return $user->isRole('admin') && ! $license->isIssued();
    }
}
