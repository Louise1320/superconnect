<?php

namespace App\Http\Controllers;

use App\Enums\Station;
use App\Http\Requests\UpdateLabRequestItemRequest;
use App\Models\LabRequest;
use App\Models\Visit;
use App\Services\VisitWorkflowService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class LaboratoryController extends Controller
{
    public function __construct(
        private readonly VisitWorkflowService $workflowService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Visit::class);

        $type = trim((string) $request->query('type', ''));
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('search', ''));

        $labRequests = LabRequest::query()
            ->with(['visit.patient', 'labService', 'requester', 'labResult'])
            ->whereHas('visit', function ($vq) use ($search): void {
                $vq->where('current_station', Station::Laboratory->value);

                if ($search !== '') {
                    $vq->where(function ($q) use ($search): void {
                        $q->where('visit_no', 'like', "%{$search}%")
                            ->orWhereHas('patient', function ($pq) use ($search): void {
                                $pq->where('patient_no', 'like', "%{$search}%")
                                    ->orWhere('first_name', 'like', "%{$search}%")
                                    ->orWhere('last_name', 'like', "%{$search}%");
                            });
                    });
                }
            })
            ->when(in_array($type, ['onsite', 'external'], true), fn ($q) => $q->where('type', $type))
            ->when(in_array($status, ['pending', 'in_progress', 'completed'], true), fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $allActive = LabRequest::query()
            ->whereHas('visit', fn ($q) => $q->where('current_station', Station::Laboratory->value))
            ->get();

        return view('laboratory.requests', [
            'labRequests' => $labRequests,
            'type' => $type,
            'status' => $status,
            'search' => $search,
            'counts' => [
                'total' => $allActive->count(),
                'onsite' => $allActive->where('type', 'onsite')->count(),
                'external' => $allActive->where('type', 'external')->count(),
                'pending' => $allActive->where('status', 'pending')->count(),
                'in_progress' => $allActive->where('status', 'in_progress')->count(),
                'completed' => $allActive->where('status', 'completed')->count(),
            ],
        ]);
    }

    public function updateRequest(UpdateLabRequestItemRequest $request, LabRequest $labRequest): RedirectResponse
    {
        Gate::authorize('update', $labRequest);

        $user = $request->user();
        if ($user === null) {
            return redirect()->route('login');
        }

        $visit = $this->workflowService->updateLabRequestItem($labRequest, $user, $request->validated());

        $returnedToDoctor = $visit->currentStationEnum() === Station::Doctor;

        return redirect()
            ->route($returnedToDoctor ? 'laboratory.requests.index' : ($request->input('redirect_to') === 'visit' ? 'visits.show' : 'laboratory.requests.index'), $returnedToDoctor || $request->input('redirect_to') !== 'visit' ? [] : $visit)
            ->with('toast', [
                'type' => 'success',
                'title' => $returnedToDoctor ? 'All Lab Requests Completed' : 'Lab Request Updated',
                'message' => $returnedToDoctor
                    ? "All tests completed — Visit {$visit->visit_no} returned to Doctor for review."
                    : "Updated lab request for Visit {$visit->visit_no}.",
            ]);
    }
}
