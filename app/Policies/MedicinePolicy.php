<?php

namespace App\Policies;

use App\Models\Medicine;
use App\Models\User;
use App\Services\AbacService;
use Illuminate\Auth\Access\Response;

class MedicinePolicy
{
    public function __construct(
        private readonly AbacService $abac,
    ) {}

    public function viewAny(User $user): Response
    {
        $decision = $this->abac->evaluate($user, 'view', new Medicine);

        return $decision->allowed ? Response::allow() : Response::deny($decision->reason);
    }

    public function view(User $user, Medicine $medicine): Response
    {
        $decision = $this->abac->evaluate($user, 'view', $medicine);

        return $decision->allowed ? Response::allow() : Response::deny($decision->reason);
    }

    public function create(User $user): Response
    {
        $decision = $this->abac->evaluate($user, 'create', new Medicine);

        return $decision->allowed ? Response::allow() : Response::deny($decision->reason);
    }

    public function update(User $user, Medicine $medicine): Response
    {
        $decision = $this->abac->evaluate($user, 'update', $medicine);

        return $decision->allowed ? Response::allow() : Response::deny($decision->reason);
    }
}
