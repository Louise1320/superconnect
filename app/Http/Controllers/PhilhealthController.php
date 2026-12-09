<?php

namespace App\Http\Controllers;

use App\Enums\Station;
use App\Http\Requests\StorePhilhealthTransactionRequest;
use App\Models\Patient;
use App\Models\PhilhealthTransaction;
use App\Models\Visit;
use App\Services\AuditLogService;
use App\Services\PhilhealthService;
use App\Services\QrCodeService;
use App\Services\VisitWorkflowService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PhilhealthController extends Controller
{
    public function __construct(
        private readonly PhilhealthService $philhealthService,
        private readonly VisitWorkflowService $workflowService,
        private readonly AuditLogService $auditLogService,
        private readonly QrCodeService $qrCodeService,
    ) {}

    public function storeTransaction(StorePhilhealthTransactionRequest $request, Visit $visit): RedirectResponse
    {
        Gate::authorize('update', $visit);

        $user = $request->user();
        if ($user === null) {
            return redirect()->route('login');
        }

        $tx = $this->philhealthService->recordTransaction($visit, $user, $request->validated());

        return redirect()
            ->route('visits.show', $visit)
            ->with('toast', [
                'type' => 'success',
                'title' => 'Utilization Recorded',
                'message' => 'Recorded PHP '.number_format((float) $tx->amount, 2).' utilization transaction.',
            ]);
    }

    public function forwardToNurse(Request $request, Visit $visit): RedirectResponse
    {
        Gate::authorize('advance', $visit);

        $user = $request->user();
        if ($user === null) {
            return redirect()->route('login');
        }

        $this->workflowService->forwardTo(
            $visit,
            Station::Nurse,
            $user,
            "PhilHealth/YAKAP window forwarded visit {$visit->visit_no} to Nurse Triage."
        );

        return redirect()
            ->route('station.queue')
            ->with('toast', [
                'type' => 'success',
                'title' => 'Forwarded to Nurse',
                'message' => "Visit {$visit->visit_no} has been forwarded to Nurse Triage.",
            ]);
    }

    public function photo(Visit $visit): StreamedResponse
    {
        Gate::authorize('view', $visit);

        $visit->loadMissing('philhealthRecord');
        $path = $visit->philhealthRecord?->photo_path;

        if ($path === null || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->response($path);
    }

    public function registrationSlip(Request $request, Visit $visit): View
    {
        Gate::authorize('printSlip', $visit);

        $visit->load(['patient', 'philhealthRecord.recorder']);

        $this->auditLogService->log(
            user: $request->user(),
            action: 'print_slip',
            record: $visit,
            decision: 'allow',
            reason: "Generated PhilHealth/YAKAP registration slip for {$visit->visit_no}.",
            changes: ['slip_type' => 'philhealth_registration_slip'],
        );

        return view('philhealth.registration-slip', [
            'visit' => $visit,
            'record' => $visit->philhealthRecord,
        ]);
    }

    public function authorizationSlip(Request $request, Visit $visit): View
    {
        Gate::authorize('printSlip', $visit);

        $visit->load(['patient', 'philhealthRecord']);
        $record = $visit->philhealthRecord;
        $patient = $visit->patient;

        $authCode = ($record !== null && $record->authorization_code !== null)
            ? $record->authorization_code
            : ('YAKAP-'.str_pad((string) $visit->id, 6, '0', STR_PAD_LEFT));
        $qrPayload = ($record !== null && $record->qr_payload !== null)
            ? $record->qr_payload
            : json_encode([
                'system' => 'SuperConnect-SHD',
                'visit_no' => $visit->visit_no,
                'patient_no' => $patient?->patient_no,
                'authorization_code' => $authCode,
            ], JSON_THROW_ON_ERROR);

        $qrSvg = $this->qrCodeService->svg($qrPayload, 168);

        $yearlyLimit = $this->philhealthService->yearlyLimit();
        $yearlyUtilized = $patient instanceof Patient ? $this->philhealthService->yearlyUtilized($patient) : 0.0;
        $remainingBalance = $patient instanceof Patient ? $this->philhealthService->remainingYearlyBalance($patient) : $yearlyLimit;

        $visitTransactions = PhilhealthTransaction::query()
            ->where('visit_id', $visit->id)
            ->latest('date')
            ->get();

        $this->auditLogService->log(
            user: $request->user(),
            action: 'print_slip',
            record: $visit,
            decision: 'allow',
            reason: "Generated QR-coded PhilHealth authorization slip ({$authCode}) for {$visit->visit_no}.",
            changes: ['slip_type' => 'philhealth_authorization_qr_slip', 'authorization_code' => $authCode],
        );

        return view('philhealth.authorization-slip', [
            'visit' => $visit,
            'record' => $record,
            'authCode' => $authCode,
            'qrPayload' => $qrPayload,
            'qrSvg' => $qrSvg,
            'yearlyLimit' => $yearlyLimit,
            'yearlyUtilized' => $yearlyUtilized,
            'remainingBalance' => $remainingBalance,
            'visitTransactions' => $visitTransactions,
        ]);
    }
}
