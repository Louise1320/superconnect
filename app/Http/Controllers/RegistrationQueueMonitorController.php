<?php

namespace App\Http\Controllers;

use App\Enums\Station;
use App\Enums\UserRole;
use App\Enums\VisitStatus;
use App\Models\Visit;
use App\Models\VisitStationLog;
use App\Services\AbacService;
use App\Services\AuditLogService;
use App\Services\VisitWorkflowService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class RegistrationQueueMonitorController extends Controller
{
    public function __construct(
        private readonly VisitWorkflowService $workflowService,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Visit::class);

        $this->workflowService->closeExpiredVisits();

        $activeVisits = $this->activeVisitsQuery()->get();

        return view('registration.queue-monitor', [
            'visits' => $activeVisits->map(fn (Visit $visit): array => $this->formatVisit($visit)),
            'stationCounts' => $this->stationCounts($activeVisits),
            'workflowStations' => Station::workflowStations(),
        ]);
    }

    /**
     * 5-second AJAX polling JSON endpoint for Registration Live Queue Monitor.
     */
    public function poll(Request $request, AbacService $abac, AuditLogService $auditLogService): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return response()->json(['authorized' => false], 401);
        }

        if ($user->roleEnum() !== UserRole::Registration) {
            $reason = 'Only Registration personnel may poll the registration queue monitor.';
            $auditLogService->log(
                user: $user,
                action: 'access_denied',
                decision: 'deny',
                reason: $reason,
                request: $request,
                recordTypeOverride: 'QueueMonitor',
            );

            return response()->json([
                'authorized' => false,
                'reason' => $reason,
            ], 403);
        }

        $decision = $abac->computeDecision($user, 'view_station_queue');
        if (! $decision->allowed) {
            $abac->evaluate($user, 'view_station_queue', null, [
                'request' => $request,
                'log' => true,
            ]);

            return response()->json([
                'authorized' => false,
                'reason' => $decision->reason,
            ], 403);
        }

        $this->workflowService->closeExpiredVisits();

        $activeVisits = $this->activeVisitsQuery()->get();

        return response()->json([
            'authorized' => true,
            'active_count' => $activeVisits->count(),
            'station_counts' => $this->stationCounts($activeVisits),
            'visits' => $activeVisits->map(fn (Visit $visit): array => $this->formatVisit($visit))->values(),
            'polled_at' => now()->format('h:i:s A'),
        ]);
    }

    /**
     * @return Builder<Visit>
     */
    private function activeVisitsQuery(): Builder
    {
        return Visit::query()
            ->with([
                'patient',
                'stationLogs' => fn ($q) => $q->whereNull('completed_at')->latest('id'),
            ])
            ->where('current_station', '!=', Station::Completed->value)
            ->whereIn('status', VisitStatus::activeValues())
            ->orderBy('queue_started_at');
    }

    /**
     * @param  Collection<int, Visit>  $visits
     * @return array<string, int>
     */
    private function stationCounts(Collection $visits): array
    {
        $counts = [];
        foreach (Station::workflowStations() as $station) {
            $counts[$station->value] = $visits->where('current_station', $station->value)->count();
        }

        return $counts;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatVisit(Visit $visit): array
    {
        $station = $visit->currentStationEnum();
        /** @var VisitStationLog|null $activeLog */
        $activeLog = $visit->stationLogs->first();
        $since = ($activeLog !== null ? $activeLog->received_at : null)
            ?? $visit->queue_started_at
            ?? $visit->created_at;
        $minutes = $since !== null ? max(0, (int) $since->diffInMinutes(now())) : 0;

        $waitingTime = $minutes >= 60
            ? intdiv($minutes, 60).'h '.($minutes % 60).'m'
            : $minutes.'m';

        return [
            'id' => $visit->id,
            'visit_no' => $visit->visit_no,
            'patient_name' => $visit->patient !== null ? $visit->patient->fullName() : 'Unknown Patient',
            'patient_no' => $visit->patient !== null ? $visit->patient->patient_no : '-',
            'barangay' => $visit->patient !== null ? $visit->patient->barangay : '-',
            'current_station' => $station->value,
            'station_label' => $station->label(),
            'station_variant' => $station->badgeVariant(),
            'status' => $visit->status,
            'status_label' => $visit->statusEnum()->label(),
            'waiting_time' => $waitingTime,
            'started_at' => $visit->queue_started_at?->format('h:i A') ?? '-',
        ];
    }
}
