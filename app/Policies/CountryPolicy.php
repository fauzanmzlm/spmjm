<?php

namespace App\Policies;

use App\Models\Country;
use App\Models\User;
use App\Support\AccessScope;

class CountryPolicy
{
    public function viewAny(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function view(User $user, Country $country): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function update(User $user, Country $country): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function delete(User $user, Country $country): bool
    {
        return $user->isRole('admin');
    }
}
