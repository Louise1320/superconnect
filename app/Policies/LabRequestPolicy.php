<?php

namespace App\Policies;

use App\Models\LabRequest;
use App\Models\User;
use App\Services\AbacService;
use Illuminate\Auth\Access\Response;

class LabRequestPolicy
{
    public function __construct(
        private readonly AbacService $abac,
    ) {}

    public function view(User $user, LabRequest $labRequest): Response
    {
        $decision = $this->abac->evaluate($user, 'view', $labRequest);

        return $decision->allowed ? Response::allow() : Response::deny($decision->reason);
    }

    public function create(User $user, LabRequest $labRequest): Response
    {
        $decision = $this->abac->evaluate($user, 'create', $labRequest);

        return $decision->allowed ? Response::allow() : Response::deny($decision->reason);
    }

    public function update(User $user, LabRequest $labRequest): Response
    {
        $decision = $this->abac->evaluate($user, 'encode_result', $labRequest);

        return $decision->allowed ? Response::allow() : Response::deny($decision->reason);
    }
}
