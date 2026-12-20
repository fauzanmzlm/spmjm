<?php

namespace App\Policies;

use App\Models\NurseTrainingTranscript;
use App\Models\User;
use App\Support\AccessScope;

class NurseTrainingTranscriptPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRole('matron', 'hr', 'auditor', 'admin', 'nurse');
    }

    public function view(User $user, NurseTrainingTranscript $transcript): bool
    {
        return $transcript->nurse && AccessScope::canViewNurse($user, $transcript->nurse);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageRecords($user);
    }

    public function update(User $user, NurseTrainingTranscript $transcript): bool
    {
        return AccessScope::canManageRecords($user);
    }

    public function delete(User $user, NurseTrainingTranscript $transcript): bool
    {
        return AccessScope::canManageRecords($user);
    }
}
