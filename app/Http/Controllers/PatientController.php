<?php

namespace App\Http\Controllers;

use App\Enums\RecordSensitivity;
use App\Http\Requests\StorePatientRequest;
use App\Models\Patient;
use App\Services\AuditLogService;
use App\Services\VisitWorkflowService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PatientController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly VisitWorkflowService $workflowService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Patient::class);

        $search = trim((string) $request->query('search', ''));

        $patients = Patient::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('patient_no', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('barangay', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('patients.index', [
            'patients' => $patients,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Patient::class);

        return view('patients.create');
    }

    public function store(StorePatientRequest $request): RedirectResponse
    {
        Gate::authorize('create', Patient::class);

        $user = $request->user();
        $validated = $request->validated();

        $nextNumber = (int) Patient::query()->max('id') + 1;
        $patientNo = 'SHD-'.now()->format('Y').'-'.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);

        $patient = Patient::query()->create([
            'patient_no' => $patientNo,
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'birthdate' => $validated['birthdate'],
            'sex' => $validated['sex'],
            'contact_no' => $validated['contact_no'],
            'barangay' => $validated['barangay'],
            'address' => $validated['address'],
            'philhealth_pin' => $validated['philhealth_pin'] ?? null,
            'sensitivity' => $validated['sensitivity'] ?? RecordSensitivity::Standard->value,
            'created_by' => $user?->id,
        ]);

        $this->auditLogService->log(
            user: $user,
            action: 'create',
            record: $patient,
            decision: 'allow',
            reason: "Registered patient {$patient->patient_no} ({$patient->barangay}).",
            changes: [
                'patient_no' => $patient->patient_no,
                'first_name' => $patient->first_name,
                'last_name' => $patient->last_name,
                'barangay' => $patient->barangay,
            ],
        );

        if ((bool) ($validated['create_visit'] ?? true) && $user !== null) {
            $visit = $this->workflowService->registerVisit($patient, $user, [
                'visit_type' => $validated['visit_type'] ?? 'outpatient',
                'sensitivity' => $patient->sensitivity,
                'advance_immediately' => true,
            ]);

            return redirect()
                ->route('visits.slip', $visit)
                ->with('toast', [
                    'type' => 'success',
                    'title' => 'Patient & Visit Registered',
                    'message' => "Registered {$patient->fullName()} with visit {$visit->visit_no} (routed to PhilHealth/YAKAP).",
                ]);
        }

        return redirect()
            ->route('patients.index')
            ->with('toast', [
                'type' => 'success',
                'title' => 'Patient Registered',
                'message' => "{$patient->fullName()} ({$patient->patient_no}) has been added.",
            ]);
    }

    public function show(Patient $patient): View
    {
        Gate::authorize('view', $patient);

        $patient->load(['visits' => fn ($q) => $q->latest()]);

        return view('patients.show', [
            'patient' => $patient,
        ]);
    }
}
