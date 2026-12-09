<?php

namespace App\Policies;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AbacService;
use Illuminate\Auth\Access\Response;

class AuditLogPolicy
{
    public function __construct(
        private readonly AbacService $abac,
    ) {}

    public function viewAny(User $user): Response
    {
        $decision = $this->abac->evaluate($user, 'view_audit_logs');

        return $decision->allowed ? Response::allow() : Response::deny($decision->reason);
    }

    public function view(User $user, AuditLog $auditLog): Response
    {
        $decision = $this->abac->evaluate($user, 'view_audit_logs', $auditLog);

        return $decision->allowed ? Response::allow() : Response::deny($decision->reason);
    }
}
