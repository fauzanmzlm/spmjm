<?php

namespace App\Policies;

use App\Models\JobTitle;
use App\Models\User;
use App\Support\AccessScope;

class JobTitlePolicy
{
    public function viewAny(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function view(User $user, JobTitle $jobTitle): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function update(User $user, JobTitle $jobTitle): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function delete(User $user, JobTitle $jobTitle): bool
    {
        return $user->isRole('admin');
    }
}
