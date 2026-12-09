<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\User;
use App\Services\AbacService;
use Illuminate\Auth\Access\Response;

class PatientPolicy
{
    public function __construct(
        private readonly AbacService $abac,
    ) {}

    public function viewAny(User $user): Response
    {
        $decision = $this->abac->evaluate($user, 'create_patient');

        return $decision->allowed ? Response::allow() : Response::deny($decision->reason);
    }

    public function view(User $user, Patient $patient): Response
    {
        $decision = $this->abac->evaluate($user, 'view', $patient);

        return $decision->allowed ? Response::allow() : Response::deny($decision->reason);
    }

    public function create(User $user): Response
    {
        $decision = $this->abac->evaluate($user, 'create_patient');

        return $decision->allowed ? Response::allow() : Response::deny($decision->reason);
    }

    public function update(User $user, Patient $patient): Response
    {
        $decision = $this->abac->evaluate($user, 'update', $patient);

        return $decision->allowed ? Response::allow() : Response::deny($decision->reason);
    }
}
