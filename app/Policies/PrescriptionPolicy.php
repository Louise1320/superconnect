<?php

namespace App\Policies;

use App\Models\Prescription;
use App\Models\User;
use App\Services\AbacService;
use Illuminate\Auth\Access\Response;

class PrescriptionPolicy
{
    public function __construct(
        private readonly AbacService $abac,
    ) {}

    public function view(User $user, Prescription $prescription): Response
    {
        $decision = $this->abac->evaluate($user, 'view', $prescription);

        return $decision->allowed ? Response::allow() : Response::deny($decision->reason);
    }

    public function create(User $user, Prescription $prescription): Response
    {
        $decision = $this->abac->evaluate($user, 'create', $prescription);

        return $decision->allowed ? Response::allow() : Response::deny($decision->reason);
    }

    public function dispense(User $user, Prescription $prescription): Response
    {
        $decision = $this->abac->evaluate($user, 'dispense', $prescription);

        return $decision->allowed ? Response::allow() : Response::deny($decision->reason);
    }
}
