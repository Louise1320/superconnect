<?php

namespace App\Http\Controllers;

use App\Enums\Station;
use App\Enums\VisitStatus;
use App\Models\AuditLog;
use App\Models\Medicine;
use App\Models\User;
use App\Models\Visit;
use App\Services\AbacService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminMetricsPollController extends Controller
{
    public function __invoke(Request $request, AbacService $abac): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return response()->json(['authorized' => false], 401);
        }

        $decision = $abac->computeDecision($user, 'view_admin_analytics');
        if (! $decision->allowed) {
            $abac->evaluate($user, 'view_admin_analytics', null, [
                'request' => $request,
                'log' => true,
            ]);

            return response()->json([
                'authorized' => false,
                'reason' => $decision->reason,
            ], 403);
        }

        $stationValues = [];
        foreach (Station::cases() as $station) {
            $stationValues[] = Visit::query()
                ->where('current_station', $station->value)
                ->count();
        }

        $statusValues = [
            Visit::query()->where('status', VisitStatus::Waiting->value)->count(),
            Visit::query()->where('status', VisitStatus::InProgress->value)->count(),
            Visit::query()->where('status', VisitStatus::Completed->value)->count(),
        ];

        $medicines = Medicine::query()->with('batches')->get();
        $inventoryAlertsCount = $medicines->filter(
            fn (Medicine $m): bool => $m->isOutOfStock() || $m->isLowStock() || $m->isNearExpiry()
        )->count();

        return response()->json([
            'authorized' => true,
            'kpis' => [
                'total_visits' => Visit::query()->count(),
                'active_staff' => User::query()->where('is_active', true)->where('duty_status', 'on_duty')->count(),
                'inventory_alerts' => $inventoryAlertsCount,
                'audit_today' => AuditLog::query()->whereDate('created_at', today())->count(),
            ],
            'station_values' => $stationValues,
            'status_values' => $statusValues,
            'polled_at' => now()->format('h:i:s A'),
        ]);
    }
}
