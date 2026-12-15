<?php

namespace App\Http\Controllers;

use App\Enums\Station;
use App\Enums\VisitStatus;
use App\Models\Patient;
use App\Models\Visit;
use App\Services\AbacService;
use App\Services\VisitWorkflowService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StationQueueController extends Controller
{
    public function __construct(
        private readonly VisitWorkflowService $workflowService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Visit::class);

        $this->workflowService->closeExpiredVisits();

        $user = $request->user();
        $station = $user?->assignedStationEnum() ?? Station::Registration;
        $search = trim((string) $request->query('search', ''));

        $visits = Visit::query()
            ->with('patient')
            ->where('current_station', $station->value)
            ->whereIn('status', VisitStatus::activeValues())
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('visit_no', 'like', "%{$search}%")
                        ->orWhereHas('patient', function ($pq) use ($search): void {
                            $pq->where('patient_no', 'like', "%{$search}%")
                                ->orWhere('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%")
                                ->orWhere('barangay', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByRaw("CASE WHEN status = 'in_progress' THEN 0 ELSE 1 END")
            ->orderBy('queue_started_at')
            ->paginate(10)
            ->withQueryString();

        $patientsForRegistration = $station === Station::Registration
            ? Patient::query()->orderBy('last_name')->limit(50)->get()
            : collect();

        return view('stations.queue', [
            'station' => $station,
            'visits' => $visits,
            'search' => $search,
            'patientsForRegistration' => $patientsForRegistration,
        ]);
    }

    /**
     * AJAX polling endpoint (every 5-10 seconds) for real-time station queue updates.
     */
    public function poll(Request $request, AbacService $abac): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return response()->json(['authorized' => false], 401);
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

        $station = $user->assignedStationEnum() ?? Station::Registration;

        $visits = Visit::query()
            ->with('patient')
            ->where('current_station', $station->value)
            ->whereIn('status', VisitStatus::activeValues())
            ->orderByRaw("CASE WHEN status = 'in_progress' THEN 0 ELSE 1 END")
            ->orderBy('queue_started_at')
            ->limit(25)
            ->get();

        return response()->json([
            'authorized' => true,
            'station' => $station->value,
            'station_label' => $station->label(),
            'counts' => [
                'waiting' => $visits->where('status', VisitStatus::Waiting->value)->count(),
                'in_progress' => $visits->where('status', VisitStatus::InProgress->value)->count(),
                'total' => $visits->count(),
            ],
            'visits' => $visits->map(fn (Visit $visit): array => [
                'id' => $visit->id,
                'queue_number' => $visit->visit_no,
                'patient_name' => $visit->patient !== null ? $visit->patient->fullName() : 'Unknown Patient',
                'patient_code' => $visit->patient !== null ? $visit->patient->patient_no : '-',
                'visit_type' => ucfirst(str_replace('_', ' ', $visit->visit_type)),
                'status' => $visit->status,
                'status_label' => $visit->statusEnum()->label(),
                'sensitivity' => $visit->sensitivity,
                'registered_at' => $visit->queue_started_at?->format('h:i A') ?? '-',
                'show_url' => route('visits.show', $visit),
                'slip_url' => route('visits.slip', $visit),
            ])->values(),
            'polled_at' => now()->format('h:i:s A'),
        ]);
    }
}
