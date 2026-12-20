<?php

namespace App\Policies;

use App\Models\DocumentType;
use App\Models\User;
use App\Support\AccessScope;

class DocumentTypePolicy
{
    public function viewAny(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function view(User $user, DocumentType $documentType): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function update(User $user, DocumentType $documentType): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function delete(User $user, DocumentType $documentType): bool
    {
        return $user->isRole('admin');
    }
}
