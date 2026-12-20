<?php

namespace App\Policies;

use App\Models\DocumentChecklist;
use App\Models\User;
use App\Support\AccessScope;

class DocumentChecklistPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRole('hr', 'auditor', 'admin');
    }

    public function view(User $user, DocumentChecklist $checklist): bool
    {
        return $user->isRole('hr', 'auditor', 'admin');
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function update(User $user, DocumentChecklist $checklist): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function delete(User $user, DocumentChecklist $checklist): bool
    {
        return $user->isRole('admin');
    }
}
