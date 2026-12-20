<?php

namespace App\Policies;

use App\Models\TrainingTranscriptItem;
use App\Models\User;
use App\Support\AccessScope;

class TrainingTranscriptItemPolicy
{
    public function viewAny(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function view(User $user, TrainingTranscriptItem $trainingTranscriptItem): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function update(User $user, TrainingTranscriptItem $trainingTranscriptItem): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function delete(User $user, TrainingTranscriptItem $trainingTranscriptItem): bool
    {
        return $user->isRole('admin');
    }
}
