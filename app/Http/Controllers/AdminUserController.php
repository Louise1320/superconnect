<?php

namespace App\Http\Controllers;

use App\Enums\Station;
use App\Enums\UserRole;
use App\Http\Requests\StoreAdminUserRequest;
use App\Http\Requests\UpdateUserAccessRequest;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AdminUserController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('manage-users');

        $search = trim((string) $request->query('search', ''));

        $users = User::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('role', 'like', "%{$search}%");
                });
            })
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search,
            'roles' => UserRole::cases(),
            'stations' => Station::workflowStations(),
        ]);
    }

    public function store(StoreAdminUserRequest $request): RedirectResponse
    {
        Gate::authorize('manage-users');

        $validated = $request->validated();
        $role = UserRole::from($validated['role']);
        $assignedStation = $role === UserRole::Admin
            ? null
            : ($validated['assigned_station'] ?? $role->station()?->value);

        $stationLabel = ($validated['station'] ?? null) ?: ($assignedStation !== null
            ? Station::from($assignedStation)->deskLabel()
            : 'Admin Office');

        $created = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $role->value,
            'assigned_station' => $assignedStation,
            'station' => $stationLabel,
            'duty_status' => $validated['duty_status'],
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'allowed_ip' => ($validated['allowed_ip'] ?? null) ?: null,
            'email_verified_at' => now(),
        ]);

        $this->auditLogService->log(
            user: $request->user(),
            action: 'create_user',
            record: $created,
            decision: 'allow',
            reason: "Created staff user {$created->email} ({$created->role}).",
            changes: ['email' => $created->email, 'role' => $created->role, 'assigned_station' => $created->assigned_station],
            recordTypeOverride: 'User',
        );

        return redirect()
            ->route('admin.users.index')
            ->with('toast', [
                'type' => 'success',
                'title' => 'User Created',
                'message' => "{$created->name} ({$created->roleLabel()}) added successfully.",
            ]);
    }

    public function update(UpdateUserAccessRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-users');

        $validated = $request->validated();
        $role = UserRole::from($validated['role']);
        $assignedStation = $role === UserRole::Admin
            ? null
            : ($validated['assigned_station'] ?? $role->station()?->value);

        $stationLabel = ($validated['station'] ?? null) ?: ($assignedStation !== null
            ? Station::from($assignedStation)->deskLabel()
            : 'Admin Office');

        $user->fill([
            'role' => $role->value,
            'assigned_station' => $assignedStation,
            'station' => $stationLabel,
            'duty_status' => $validated['duty_status'],
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'allowed_ip' => ($validated['allowed_ip'] ?? null) ?: null,
        ]);

        $dirty = $user->getDirty();
        $user->save();

        $this->auditLogService->log(
            user: $request->user(),
            action: 'update_user_abac',
            record: $user,
            decision: 'allow',
            reason: "Updated ABAC attributes for {$user->email}.",
            changes: $dirty,
            recordTypeOverride: 'User',
        );

        return redirect()
            ->route('admin.users.index')
            ->with('toast', [
                'type' => 'success',
                'title' => 'Staff Access Updated',
                'message' => "Updated role, station, and ABAC status for {$user->name}.",
            ]);
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-users');

        if ($request->user()?->id === $user->id) {
            return back()->with('toast', [
                'type' => 'warning',
                'title' => 'Action Blocked',
                'message' => 'You cannot deactivate your own active administrator account.',
            ]);
        }

        $user->forceFill([
            'is_active' => ! $user->is_active,
        ])->save();

        $stateLabel = $user->is_active ? 'activated' : 'deactivated';

        $this->auditLogService->log(
            user: $request->user(),
            action: 'toggle_user_active',
            record: $user,
            decision: 'allow',
            reason: "Account {$stateLabel} for {$user->email}.",
            changes: ['is_active' => $user->is_active],
            recordTypeOverride: 'User',
        );

        return redirect()
            ->route('admin.users.index')
            ->with('toast', [
                'type' => $user->is_active ? 'success' : 'warning',
                'title' => 'Account Updated',
                'message' => "{$user->name} has been {$stateLabel}.",
            ]);
    }
}
