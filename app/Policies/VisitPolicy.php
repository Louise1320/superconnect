<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Visit;
use App\Services\AbacService;
use Illuminate\Auth\Access\Response;

class VisitPolicy
{
    public function __construct(
        private readonly AbacService $abac,
    ) {}

    public function viewAny(User $user): Response
    {
        $decision = $this->abac->evaluate($user, 'view_station_queue');

        return $decision->allowed ? Response::allow() : Response::deny($decision->reason);
    }

    public function create(User $user): Response
    {
        $decision = $this->abac->evaluate($user, 'create_visit');

        return $decision->allowed ? Response::allow() : Response::deny($decision->reason);
    }

    public function view(User $user, Visit $visit): Response
    {
        $decision = $this->abac->evaluate($user, 'view', $visit);

        return $decision->allowed ? Response::allow() : Response::deny($decision->reason);
    }

    public function update(User $user, Visit $visit): Response
    {
        $decision = $this->abac->evaluate($user, 'update', $visit);

        return $decision->allowed ? Response::allow() : Response::deny($decision->reason);
    }

    public function advance(User $user, Visit $visit): Response
    {
        $decision = $this->abac->evaluate($user, 'advance_station', $visit);

        return $decision->allowed ? Response::allow() : Response::deny($decision->reason);
    }

    public function printSlip(User $user, Visit $visit): Response
    {
        $decision = $this->abac->evaluate($user, 'print_slip', $visit);

        return $decision->allowed ? Response::allow() : Response::deny($decision->reason);
    }

    public function viewContinuity(User $user, Visit $visit): Response
    {
        $decision = $this->abac->evaluate($user, 'view_continuity', $visit);

        return $decision->allowed ? Response::allow() : Response::deny($decision->reason);
    }
}
