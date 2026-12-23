<?php

namespace App\Policies;

use App\Models\IptType;
use App\Models\User;
use App\Support\AccessScope;

class IptTypePolicy
{
    public function viewAny(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function view(User $user, IptType $iptType): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function update(User $user, IptType $iptType): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function delete(User $user, IptType $iptType): bool
    {
        return $user->isRole('admin');
    }
}
