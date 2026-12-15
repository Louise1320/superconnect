<?php

namespace App\Http\Controllers;

use App\Enums\Station;
use App\Enums\VisitStatus;
use App\Models\Visit;
use App\Models\VisitStationLog;
use App\Services\AbacService;
use App\Services\AuditLogService;
use App\Services\VisitWorkflowService;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminWaitMonitorController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly VisitWorkflowService $workflowService,
    ) {}

    public function index(Request $request): View
    {
        $this->workflowService->closeExpiredVisits();

        $stationFilter = trim((string) $request->query('station', ''));
        if (! in_array($stationFilter, array_map(fn (Station $s): string => $s->value, Station::workflowStations()), true)) {
            $stationFilter = '';
        }

        $this->auditLogService->log(
            user: $request->user(),
            action: 'view_wait_monitor',
            decision: 'allow',
            reason: 'Administrator viewed station wait-time monitoring.',
            request: $request,
            recordTypeOverride: 'WaitTimeMonitor',
        );

        $snapshot = $this->buildSnapshot($stationFilter);

        $recentTurnarounds = VisitStationLog::query()
            ->with('visit:id,visit_no')
            ->whereNotNull('received_at')
            ->whereNotNull('completed_at')
            ->when($stationFilter !== '', fn ($q) => $q->where('station', $stationFilter))
            ->latest('completed_at')
            ->limit(20)
            ->get()
            ->map(function (VisitStationLog $log): array {
                $minutes = $this->diffMinutes($log->received_at, $log->completed_at);
                $stationEnum = Station::tryFrom($log->station);

                return [
                    'visit_no' => $log->visit !== null ? $log->visit->visit_no : '#'.$log->visit_id,
                    'station_label' => $stationEnum !== null ? $stationEnum->label() : ucfirst($log->station),
                    'station_variant' => $stationEnum !== null ? $stationEnum->badgeVariant() : 'neutral',
                    'received_at' => $log->received_at?->format('M d, h:i A') ?? '-',
                    'completed_at' => $log->completed_at?->format('M d, h:i A') ?? '-',
                    'duration_minutes' => $minutes,
                    'duration_label' => $this->formatDuration($minutes),
                ];
            });

        return view('admin.wait-monitor', [
            'stationFilter' => $stationFilter,
            'workflowStations' => Station::workflowStations(),
            'kpis' => $snapshot['kpis'],
            'activeVisits' => $snapshot['active_visits'],
            'recentTurnarounds' => $recentTurnarounds,
        ]);
    }

    /**
     * 5-second AJAX polling endpoint for Admin Wait-Time Monitor (non-clinical operational metrics only).
     */
    public function poll(Request $request, AbacService $abac): JsonResponse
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

        $this->workflowService->closeExpiredVisits();

        $stationFilter = trim((string) $request->query('station', ''));
        if (! in_array($stationFilter, array_map(fn (Station $s): string => $s->value, Station::workflowStations()), true)) {
            $stationFilter = '';
        }

        $snapshot = $this->buildSnapshot($stationFilter);

        return response()->json([
            'authorized' => true,
            'kpis' => $snapshot['kpis'],
            'active_visits' => $snapshot['active_visits'],
            'polled_at' => now()->format('h:i:s A'),
        ]);
    }

    /**
     * @return array{
     *     kpis: array{active_visits: int, longest_wait: string, over_30m: int, avg_station_wait: string},
     *     active_visits: array<int, array<string, mixed>>
     * }
     */
    private function buildSnapshot(string $stationFilter): array
    {
        $visits = Visit::query()
            ->with([
                'patient:id,patient_no',
                'stationLogs' => fn ($q) => $q->orderBy('id'),
            ])
            ->where('current_station', '!=', Station::Completed->value)
            ->whereIn('status', VisitStatus::activeValues())
            ->when($stationFilter !== '', fn ($q) => $q->where('current_station', $stationFilter))
            ->orderBy('queue_started_at')
            ->get();

        $now = now();
        $waitMinutesList = [];

        $formattedVisits = $visits->map(function (Visit $visit) use ($now, &$waitMinutesList): array {
            $station = $visit->currentStationEnum();

            /** @var VisitStationLog|null $openLog */
            $openLog = $visit->stationLogs
                ->where('station', $station->value)
                ->whereNull('completed_at')
                ->last();

            $stationEnteredAt = ($openLog !== null ? $openLog->received_at : null)
                ?? $visit->queue_started_at
                ?? $visit->created_at;

            $stationWaitMinutes = $this->diffMinutes($stationEnteredAt, $now);
            $totalVisitStart = $visit->queue_started_at ?? $visit->created_at;
            $totalWaitMinutes = $this->diffMinutes($totalVisitStart, $now);

            $waitMinutesList[] = $stationWaitMinutes;

            $completedSteps = $visit->stationLogs
                ->filter(fn (VisitStationLog $log): bool => $log->received_at !== null && $log->completed_at !== null)
                ->map(function (VisitStationLog $log): string {
                    $stLabel = Station::tryFrom($log->station)?->label() ?? ucfirst($log->station);
                    $mins = $this->diffMinutes($log->received_at, $log->completed_at);

                    return "{$stLabel}: ".$this->formatDuration($mins);
                })
                ->values()
                ->all();

            return [
                'visit_no' => $visit->visit_no,
                'patient_no' => $visit->patient !== null ? $visit->patient->patient_no : '-',
                'station_label' => $station->label(),
                'station_variant' => $station->badgeVariant(),
                'status' => $visit->status,
                'status_label' => $visit->statusEnum()->label(),
                'entered_at' => $stationEnteredAt !== null ? $stationEnteredAt->format('h:i A') : '-',
                'station_wait_minutes' => $stationWaitMinutes,
                'station_wait_label' => $this->formatDuration($stationWaitMinutes),
                'total_wait_label' => $this->formatDuration($totalWaitMinutes),
                'completed_steps' => $completedSteps,
                'is_delayed' => $stationWaitMinutes >= 30,
            ];
        })->sortByDesc('station_wait_minutes')->values();

        $maxWait = count($waitMinutesList) > 0 ? max($waitMinutesList) : 0;
        $over30m = count(array_filter($waitMinutesList, fn (int $m): bool => $m >= 30));
        $avgWait = count($waitMinutesList) > 0 ? (int) round(array_sum($waitMinutesList) / count($waitMinutesList)) : 0;

        return [
            'kpis' => [
                'active_visits' => $formattedVisits->count(),
                'longest_wait' => $this->formatDuration($maxWait),
                'over_30m' => $over30m,
                'avg_station_wait' => $this->formatDuration($avgWait),
            ],
            'active_visits' => $formattedVisits->all(),
        ];
    }

    private function diffMinutes(?CarbonInterface $from, ?CarbonInterface $to): int
    {
        if ($from === null || $to === null) {
            return 0;
        }

        return max(0, (int) floor($from->diffInSeconds($to, false) / 60));
    }

    private function formatDuration(int $minutes): string
    {
        if ($minutes >= 60) {
            $hours = intdiv($minutes, 60);
            $rem = $minutes % 60;

            return $rem > 0 ? "{$hours}h {$rem}m" : "{$hours}h";
        }

        return "{$minutes}m";
    }
}
