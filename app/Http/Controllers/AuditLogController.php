<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', AuditLog::class);

        $search = trim((string) $request->query('search', ''));
        $decisionFilter = trim((string) $request->query('decision', ''));
        $actionFilter = trim((string) $request->query('action', ''));
        $userFilter = trim((string) $request->query('user_id', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));

        $logs = AuditLog::query()
            ->with('user')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('action', 'like', "%{$search}%")
                        ->orWhere('model', 'like', "%{$search}%")
                        ->orWhere('ip', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%"));
                });
            })
            ->when(in_array($decisionFilter, ['allow', 'deny'], true), function ($query) use ($decisionFilter): void {
                $query->where('decision', $decisionFilter);
            })
            ->when($actionFilter !== '', function ($query) use ($actionFilter): void {
                $query->where('action', $actionFilter);
            })
            ->when($userFilter !== '' && ctype_digit($userFilter), function ($query) use ($userFilter): void {
                $query->where('user_id', (int) $userFilter);
            })
            ->when($dateFrom !== '', function ($query) use ($dateFrom): void {
                $query->whereDate('created_at', '>=', $dateFrom);
            })
            ->when($dateTo !== '', function ($query) use ($dateTo): void {
                $query->whereDate('created_at', '<=', $dateTo);
            })
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.audit-logs.index', [
            'logs' => $logs,
            'search' => $search,
            'decisionFilter' => $decisionFilter,
            'actionFilter' => $actionFilter,
            'userFilter' => $userFilter,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'role']),
            'actions' => AuditLog::query()->distinct()->orderBy('action')->pluck('action'),
        ]);
    }
}
