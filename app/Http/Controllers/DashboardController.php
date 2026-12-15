<?php

namespace App\Http\Controllers;

use App\Enums\Station;
use App\Enums\UserRole;
use App\Enums\VisitStatus;
use App\Models\AuditLog;
use App\Models\Medicine;
use App\Models\User;
use App\Models\Visit;
use App\Services\AuditLogService;
use App\Services\DescriptiveAnalyticsService;
use App\Services\VisitWorkflowService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(
        Request $request,
        AuditLogService $auditLogService,
        DescriptiveAnalyticsService $analyticsService,
        VisitWorkflowService $workflowService,
    ): View {
        $workflowService->closeExpiredVisits();

        $user = $request->user();
        $role = $user?->roleEnum() ?? UserRole::Registration;

        if ($user !== null && $user->isAdmin()) {
            $auditLogService->log(
                user: $user,
                action: 'view_analytics',
                decision: 'allow',
                reason: 'Administrator viewed aggregated operational dashboard.',
                recordTypeOverride: 'analytics',
            );

            $stationCounts = [];
            foreach (Station::cases() as $station) {
                $stationCounts[$station->label()] = Visit::query()
                    ->where('current_station', $station->value)
                    ->count();
            }

            $statusCounts = [
                'Waiting' => Visit::query()->where('status', VisitStatus::Waiting->value)->count(),
                'In Progress' => Visit::query()->where('status', VisitStatus::InProgress->value)->count(),
                'Completed' => Visit::query()->where('status', VisitStatus::Completed->value)->count(),
            ];

            $medicines = Medicine::query()->with('batches')->get();
            $lowStockCount = $medicines->filter(fn (Medicine $m): bool => $m->isLowStock())->count();
            $outOfStockCount = $medicines->filter(fn (Medicine $m): bool => $m->isOutOfStock())->count();
            $nearExpiryCount = $medicines->filter(fn (Medicine $m): bool => $m->isNearExpiry())->count();

            $activeStaffCount = User::query()
                ->where('is_active', true)
                ->where('duty_status', 'on_duty')
                ->count();

            $recentAuditLogs = AuditLog::query()
                ->with('user')
                ->latest('created_at')
                ->limit(8)
                ->get();

            return view('admin.dashboard', [
                'role' => $role,
                'totalVisits' => Visit::query()->count(),
                'activeStaffCount' => $activeStaffCount,
                'inventoryAlertsCount' => $lowStockCount + $outOfStockCount + $nearExpiryCount,
                'auditCountToday' => AuditLog::query()->whereDate('created_at', today())->count(),
                'stationLabels' => array_keys($stationCounts),
                'stationValues' => array_values($stationCounts),
                'statusLabels' => array_keys($statusCounts),
                'statusValues' => array_values($statusCounts),
                'lowStockCount' => $lowStockCount,
                'outOfStockCount' => $outOfStockCount,
                'nearExpiryCount' => $nearExpiryCount,
                'recentAuditLogs' => $recentAuditLogs,
                'analytics' => $analyticsService->summary(),
            ]);
        }

        $station = $user?->assignedStationEnum() ?? Station::Registration;
        $isOnDuty = $user !== null && $user->isOnDuty();

        $waitingCount = Visit::query()
            ->where('current_station', $station->value)
            ->where('status', VisitStatus::Waiting->value)
            ->count();

        $inProgressCount = Visit::query()
            ->where('current_station', $station->value)
            ->where('status', VisitStatus::InProgress->value)
            ->count();

        $completedTodayCount = Visit::query()
            ->where('status', VisitStatus::Completed->value)
            ->whereDate('completed_at', today())
            ->count();

        $stationVisits = $isOnDuty
            ? Visit::query()
                ->with('patient')
                ->where('current_station', $station->value)
                ->whereIn('status', VisitStatus::activeValues())
                ->orderByRaw("CASE WHEN status = 'in_progress' THEN 0 ELSE 1 END")
                ->orderBy('queue_started_at')
                ->limit(8)
                ->get()
            : collect();

        return view('dashboard', [
            'role' => $role,
            'station' => $station,
            'isOnDuty' => $isOnDuty,
            'waitingCount' => $waitingCount,
            'inProgressCount' => $inProgressCount,
            'completedTodayCount' => $completedTodayCount,
            'stationVisits' => $stationVisits,
            'analytics' => $role === UserRole::Doctor ? $analyticsService->summary() : null,
        ]);
    }
}
