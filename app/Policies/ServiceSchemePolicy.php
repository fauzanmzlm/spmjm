<?php

namespace App\Policies;

use App\Models\ServiceScheme;
use App\Models\User;
use App\Support\AccessScope;

class ServiceSchemePolicy
{
    public function viewAny(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function view(User $user, ServiceScheme $serviceScheme): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function update(User $user, ServiceScheme $serviceScheme): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function delete(User $user, ServiceScheme $serviceScheme): bool
    {
        return $user->isRole('admin');
    }
}
