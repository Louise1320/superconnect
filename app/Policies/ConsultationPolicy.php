<?php

namespace App\Policies;

use App\Models\Consultation;
use App\Models\User;
use App\Services\AbacService;
use Illuminate\Auth\Access\Response;

class ConsultationPolicy
{
    public function __construct(
        private readonly AbacService $abac,
    ) {}

    public function view(User $user, Consultation $consultation): Response
    {
        $decision = $this->abac->evaluate($user, 'view', $consultation);

        return $decision->allowed ? Response::allow() : Response::deny($decision->reason);
    }

    public function update(User $user, Consultation $consultation): Response
    {
        $decision = $this->abac->evaluate($user, 'update', $consultation);

        return $decision->allowed ? Response::allow() : Response::deny($decision->reason);
    }
}
