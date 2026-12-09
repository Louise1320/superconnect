<?php

namespace App\Http\Controllers;

use App\Enums\Station;
use App\Http\Requests\StoreLabRequestRequest;
use App\Http\Requests\StorePrescriptionRequest;
use App\Http\Requests\UpdateDoctorConsultationRequest;
use App\Models\LabRequest;
use App\Models\Prescription;
use App\Models\Visit;
use App\Services\VisitWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DoctorController extends Controller
{
    public function __construct(
        private readonly VisitWorkflowService $workflowService,
    ) {}

    public function storeLabRequest(StoreLabRequestRequest $request, Visit $visit): RedirectResponse
    {
        $probe = new LabRequest(['visit_id' => $visit->id]);
        $probe->setRelation('visit', $visit);
        Gate::authorize('create', $probe);

        $user = $request->user();
        if ($user === null) {
            return redirect()->route('login');
        }

        $this->workflowService->addLabRequest($visit, $user, $request->validated());

        return redirect()
            ->route('visits.show', $visit)
            ->with('toast', [
                'type' => 'success',
                'title' => 'Lab Request Added',
                'message' => 'Laboratory test added to this consultation.',
            ]);
    }

    public function storePrescription(StorePrescriptionRequest $request, Visit $visit): RedirectResponse
    {
        $probe = new Prescription(['visit_id' => $visit->id]);
        $probe->setRelation('visit', $visit);
        Gate::authorize('create', $probe);

        $user = $request->user();
        if ($user === null) {
            return redirect()->route('login');
        }

        $this->workflowService->addPrescription($visit, $user, $request->validated());

        return redirect()
            ->route('visits.show', $visit)
            ->with('toast', [
                'type' => 'success',
                'title' => 'Prescription Added',
                'message' => 'Medicine added to visit prescription list.',
            ]);
    }

    public function routeAction(Request $request, Visit $visit, string $destination): RedirectResponse
    {
        Gate::authorize('advance', $visit);

        $user = $request->user();
        if ($user === null) {
            return redirect()->route('login');
        }

        $target = match ($destination) {
            'laboratory' => Station::Laboratory,
            'pharmacy' => Station::Pharmacy,
            'completed' => Station::Completed,
            default => abort(404),
        };

        if ($request->filled('diagnosis') || $request->filled('treatment_notes')) {
            $validated = $request->validate((new UpdateDoctorConsultationRequest)->rules());
            $this->workflowService->updateDoctorConsultation($visit, $user, array_merge($validated, [
                'advance' => false,
                'needs_laboratory' => $target === Station::Laboratory,
            ]));
        }

        $reason = match ($target) {
            Station::Laboratory => "Doctor sent visit {$visit->visit_no} to Laboratory.",
            Station::Pharmacy => "Doctor sent visit {$visit->visit_no} to Pharmacy.",
            Station::Completed => "Doctor completed visit {$visit->visit_no} without prescription.",
        };

        $this->workflowService->forwardTo($visit, $target, $user, $reason);

        return redirect()
            ->route('station.queue')
            ->with('toast', [
                'type' => 'success',
                'title' => 'Visit Routed',
                'message' => $reason,
            ]);
    }
}
