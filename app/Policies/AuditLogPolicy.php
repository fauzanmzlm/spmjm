<?php

namespace App\Policies;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\AccessScope;

class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return AccessScope::canViewAudit($user);
    }

    public function view(User $user, AuditLog $auditLog): bool
    {
        return AccessScope::canViewAudit($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, AuditLog $auditLog): bool
    {
        return false;
    }

    public function delete(User $user, AuditLog $auditLog): bool
    {
        return false;
    }
}
