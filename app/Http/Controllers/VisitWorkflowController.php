<?php

namespace App\Http\Controllers;

use App\Enums\Station;
use App\Enums\UserRole;
use App\Enums\VisitStatus;
use App\Http\Requests\DispensePharmacyRequest;
use App\Http\Requests\StoreVisitRequest;
use App\Http\Requests\UpdateDoctorConsultationRequest;
use App\Http\Requests\UpdateLaboratoryRequest;
use App\Http\Requests\UpdateNurseTriageRequest;
use App\Http\Requests\UpdatePhilhealthRequest;
use App\Models\DiseaseCategory;
use App\Models\LabRequest;
use App\Models\LabService;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\PhilhealthTransaction;
use App\Models\Visit;
use App\Services\PhilhealthService;
use App\Services\VisitWorkflowService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class VisitWorkflowController extends Controller
{
    public function __construct(
        private readonly VisitWorkflowService $workflowService,
        private readonly PhilhealthService $philhealthService,
    ) {}

    public function store(StoreVisitRequest $request): RedirectResponse
    {
        Gate::authorize('create', Visit::class);

        $validated = $request->validated();
        $patient = Patient::query()->findOrFail((int) $validated['patient_id']);
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        $visit = $this->workflowService->registerVisit($patient, $user, $validated);

        return redirect()
            ->route('visits.slip', $visit)
            ->with('toast', [
                'type' => 'success',
                'title' => 'Visit Queued',
                'message' => "Created visit {$visit->visit_no} and routed to {$visit->currentStationEnum()->label()}.",
            ]);
    }

    public function show(Visit $visit): View
    {
        Gate::authorize('view', $visit);

        $visit->load([
            'patient',
            'stationLogs.handler',
            'philhealthRecord',
            'vitalSign',
            'consultation.diseaseCategory',
            'labRequests.labService',
            'labRequests.labResult',
            'prescriptions.medicine.batches',
        ]);

        $continuityVisits = collect();
        $recentLabHistory = collect();
        $user = request()->user();
        if ($user !== null && $user->roleEnum() === UserRole::Doctor) {
            $candidates = Visit::query()
                ->with([
                    'vitalSign',
                    'consultation.diseaseCategory',
                    'consultation.doctor',
                    'labRequests.labService',
                    'labRequests.labResult',
                    'prescriptions.medicine',
                ])
                ->where('patient_id', $visit->patient_id)
                ->where('id', '!=', $visit->id)
                ->where('status', VisitStatus::Completed->value)
                ->latest('visit_date')
                ->latest('id')
                ->get();

            $continuityVisits = $candidates->filter(
                fn (Visit $prev): bool => Gate::allows('viewContinuity', $prev)
            )->values();

            $recentLabHistory = LabRequest::query()
                ->with(['labService', 'labResult', 'visit'])
                ->whereHas('visit', fn ($q) => $q->where('patient_id', $visit->patient_id))
                ->where('created_at', '>=', now()->subDays(30))
                ->latest('id')
                ->get()
                ->map(fn (LabRequest $lr): array => [
                    'lab_service_id' => $lr->lab_service_id,
                    'service_name' => $lr->labService !== null ? $lr->labService->name : 'Lab Test',
                    'service_code' => $lr->labService !== null ? $lr->labService->code : '-',
                    'status' => $lr->status,
                    'type' => $lr->type,
                    'visit_no' => $lr->visit !== null ? $lr->visit->visit_no : '-',
                    'date' => $lr->created_at !== null ? $lr->created_at->format('M d, Y') : '-',
                    'has_result' => $lr->labResult !== null,
                ])
                ->values();
        }

        $patient = $visit->patient;
        $philhealthYearlyLimit = $this->philhealthService->yearlyLimit();
        $philhealthYearlyUtilized = $patient instanceof Patient
            ? $this->philhealthService->yearlyUtilized($patient)
            : 0.0;
        $philhealthRemainingBalance = $patient instanceof Patient
            ? $this->philhealthService->remainingYearlyBalance($patient)
            : $philhealthYearlyLimit;
        $philhealthTransactions = $patient instanceof Patient
            ? PhilhealthTransaction::query()
                ->where('patient_id', $patient->id)
                ->whereYear('date', (int) now()->year)
                ->latest('date')
                ->latest('id')
                ->get()
            : collect();

        return view('visits.show', [
            'visit' => $visit,
            'continuityVisits' => $continuityVisits,
            'recentLabHistory' => $recentLabHistory,
            'diseaseCategories' => DiseaseCategory::query()->orderBy('name')->get(),
            'labServices' => LabService::query()->where('is_active', true)->orderBy('name')->get(),
            'medicines' => Medicine::query()->with('batches')->orderBy('name')->get(),
            'philhealthYearlyLimit' => $philhealthYearlyLimit,
            'philhealthYearlyUtilized' => $philhealthYearlyUtilized,
            'philhealthRemainingBalance' => $philhealthRemainingBalance,
            'philhealthTransactions' => $philhealthTransactions,
        ]);
    }

    public function start(Visit $visit): RedirectResponse
    {
        Gate::authorize('update', $visit);

        $user = request()->user();
        if ($user !== null) {
            $this->workflowService->startProcessing($visit, $user);
        }

        return redirect()
            ->route('visits.show', $visit)
            ->with('toast', [
                'type' => 'info',
                'title' => 'Visit In Progress',
                'message' => "Visit {$visit->visit_no} is now in progress.",
            ]);
    }

    public function markEloped(Visit $visit): RedirectResponse
    {
        Gate::authorize('update', $visit);

        $user = request()->user();
        if ($user !== null) {
            $this->workflowService->markEloped($visit, $user);
        }

        return redirect()
            ->route('station.queue')
            ->with('toast', [
                'type' => 'warning',
                'title' => 'Visit Marked Eloped',
                'message' => "Visit {$visit->visit_no} has been closed as Eloped.",
            ]);
    }

    public function advanceFromRegistration(Visit $visit): RedirectResponse
    {
        Gate::authorize('advance', $visit);

        $user = request()->user();
        if ($user !== null) {
            $this->workflowService->advanceFromRegistration($visit, $user);
        }

        return redirect()
            ->route('station.queue')
            ->with('toast', [
                'type' => 'success',
                'title' => 'Forwarded to PhilHealth/YAKAP',
                'message' => "Visit {$visit->visit_no} moved to PhilHealth / YAKAP window.",
            ]);
    }

    public function updatePhilhealth(UpdatePhilhealthRequest $request, Visit $visit): RedirectResponse
    {
        Gate::authorize('update', $visit);

        $user = $request->user();
        if ($user === null) {
            return redirect()->route('login');
        }

        $validated = $request->validated();

        $this->philhealthService->saveVerification(
            $visit,
            $user,
            $validated,
            $request->file('photo_file'),
        );

        if (! empty($validated['transaction_amount']) && (float) $validated['transaction_amount'] > 0) {
            $this->philhealthService->recordTransaction($visit, $user, [
                'amount' => $validated['transaction_amount'],
                'description' => (string) ($validated['transaction_description'] ?? 'YAKAP / PhilHealth Encounter Benefit'),
            ]);
        }

        if ((bool) ($validated['advance'] ?? false)) {
            $this->workflowService->forwardTo(
                $visit,
                Station::Nurse,
                $user,
                "Recorded PhilHealth outcome and forwarded visit {$visit->visit_no} to Nurse Triage."
            );

            return redirect()
                ->route('station.queue')
                ->with('toast', [
                    'type' => 'success',
                    'title' => 'PhilHealth Saved & Forwarded',
                    'message' => "Visit {$visit->visit_no} has been forwarded to Nurse Triage.",
                ]);
        }

        return redirect()
            ->route('visits.show', $visit)
            ->with('toast', [
                'type' => 'success',
                'title' => 'PhilHealth / YAKAP Saved',
                'message' => "Verification outcome and photo recorded for {$visit->visit_no}.",
            ]);
    }

    public function updateNurse(UpdateNurseTriageRequest $request, Visit $visit): RedirectResponse
    {
        Gate::authorize('update', $visit);

        $user = $request->user();
        if ($user === null) {
            return redirect()->route('login');
        }

        $updated = $this->workflowService->updateNurseTriage($visit, $user, $request->validated());

        $route = $updated->current_station === 'nurse' ? 'visits.show' : 'station.queue';

        return redirect()
            ->route($route, $route === 'visits.show' ? $updated : [])
            ->with('toast', [
                'type' => 'success',
                'title' => 'Vital Signs Saved',
                'message' => "Triage vitals recorded for {$updated->visit_no}.",
            ]);
    }

    public function updateDoctor(UpdateDoctorConsultationRequest $request, Visit $visit): RedirectResponse
    {
        Gate::authorize('update', $visit);

        $user = $request->user();
        if ($user === null) {
            return redirect()->route('login');
        }

        $updated = $this->workflowService->updateDoctorConsultation($visit, $user, $request->validated());

        $route = $updated->current_station === 'doctor' ? 'visits.show' : 'station.queue';

        return redirect()
            ->route($route, $route === 'visits.show' ? $updated : [])
            ->with('toast', [
                'type' => 'success',
                'title' => 'Consultation Saved',
                'message' => "Visit {$updated->visit_no} routed to {$updated->currentStationEnum()->label()}.",
            ]);
    }

    public function updateLaboratory(UpdateLaboratoryRequest $request, Visit $visit): RedirectResponse
    {
        Gate::authorize('update', $visit);

        $user = $request->user();
        if ($user === null) {
            return redirect()->route('login');
        }

        $updated = $this->workflowService->updateLaboratory($visit, $user, $request->validated());

        $route = $updated->current_station === 'laboratory' ? 'visits.show' : 'station.queue';

        return redirect()
            ->route($route, $route === 'visits.show' ? $updated : [])
            ->with('toast', [
                'type' => 'success',
                'title' => 'Laboratory Results Saved',
                'message' => "Results recorded for {$updated->visit_no}.",
            ]);
    }

    public function dispensePharmacy(DispensePharmacyRequest $request, Visit $visit): RedirectResponse
    {
        Gate::authorize('update', $visit);

        $user = $request->user();
        if ($user === null) {
            return redirect()->route('login');
        }

        $updated = $this->workflowService->dispensePharmacy($visit, $user, $request->validated());

        $route = $updated->current_station === 'pharmacy' ? 'visits.show' : 'station.queue';

        return redirect()
            ->route($route, $route === 'visits.show' ? $updated : [])
            ->with('toast', [
                'type' => 'success',
                'title' => 'Medications Dispensed',
                'message' => "Visit {$updated->visit_no} status is now {$updated->statusEnum()->label()}.",
            ]);
    }

    public function slip(Visit $visit): View
    {
        Gate::authorize('printSlip', $visit);

        $visit->load(['patient', 'philhealthRecord', 'prescriptions.medicine', 'labRequests.labService']);

        return view('visits.slip', [
            'visit' => $visit,
        ]);
    }
}
