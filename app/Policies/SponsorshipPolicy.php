<?php

namespace App\Policies;

use App\Models\Sponsorship;
use App\Models\User;
use App\Support\AccessScope;

class SponsorshipPolicy
{
    public function viewAny(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function view(User $user, Sponsorship $sponsorship): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function update(User $user, Sponsorship $sponsorship): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function delete(User $user, Sponsorship $sponsorship): bool
    {
        return $user->isRole('admin');
    }
}
