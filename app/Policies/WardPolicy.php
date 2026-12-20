<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Ward;
use App\Support\AccessScope;

class WardPolicy
{
    public function viewAny(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function view(User $user, Ward $ward): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function update(User $user, Ward $ward): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function delete(User $user, Ward $ward): bool
    {
        return $user->isRole('admin');
    }
}
