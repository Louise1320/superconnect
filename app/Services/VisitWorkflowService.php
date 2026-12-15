<?php

namespace App\Services;

use App\Enums\RecordSensitivity;
use App\Enums\Station;
use App\Enums\VisitStatus;
use App\Models\Consultation;
use App\Models\DispensingRecord;
use App\Models\LabRequest;
use App\Models\LabResult;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\PhilhealthRecord;
use App\Models\PhilhealthTransaction;
use App\Models\Prescription;
use App\Models\User;
use App\Models\Visit;
use App\Models\VisitStationLog;
use App\Models\VitalSign;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class VisitWorkflowService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Allowed workflow transitions:
     * registration -> philhealth -> nurse -> doctor -> (laboratory optional) -> pharmacy -> completed
     * (plus doctor -> completed when completing without prescription).
     *
     * @return array<string, array<int, string>>
     */
    public static function allowedTransitions(): array
    {
        return [
            Station::Registration->value => [Station::Philhealth->value],
            Station::Philhealth->value => [Station::Nurse->value],
            Station::Nurse->value => [Station::Doctor->value],
            Station::Doctor->value => [
                Station::Laboratory->value,
                Station::Pharmacy->value,
                Station::Completed->value,
            ],
            Station::Laboratory->value => [Station::Pharmacy->value, Station::Doctor->value],
            Station::Pharmacy->value => [Station::Completed->value],
            Station::Completed->value => [],
        ];
    }

    public function canTransition(Station $from, Station $to): bool
    {
        $allowed = self::allowedTransitions()[$from->value] ?? [];

        return in_array($to->value, $allowed, true);
    }

    public function generateVisitNo(): string
    {
        $prefix = 'V-'.now()->format('Ymd').'-';
        $latest = Visit::query()
            ->where('visit_no', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('visit_no');

        $nextNumber = 1;
        if (is_string($latest) && preg_match('/(\d+)$/', $latest, $matches) === 1) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        return $prefix.str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Forward a Visit to the next allowed station, closing the current visit_station_logs row,
     * opening the next one, updating visits.current_station, and writing an audit log.
     */
    public function forwardTo(
        Visit $visit,
        Station|string $nextStation,
        ?User $actor = null,
        ?string $reason = null,
    ): Visit {
        $from = $visit->currentStationEnum();
        $to = $nextStation instanceof Station ? $nextStation : Station::from($nextStation);

        if (! $this->canTransition($from, $to)) {
            throw new InvalidArgumentException(
                "Invalid workflow transition from '{$from->value}' to '{$to->value}'."
            );
        }

        return DB::transaction(function () use ($visit, $from, $to, $actor, $reason): Visit {
            $now = now();

            $openLog = VisitStationLog::query()
                ->where('visit_id', $visit->id)
                ->where('station', $from->value)
                ->whereNull('completed_at')
                ->latest('id')
                ->first();

            if ($openLog instanceof VisitStationLog) {
                $openLog->forceFill([
                    'completed_at' => $now,
                    'handled_by' => $actor?->id,
                ])->save();
            } else {
                VisitStationLog::query()->create([
                    'visit_id' => $visit->id,
                    'station' => $from->value,
                    'received_at' => $visit->queue_started_at ?? $now,
                    'completed_at' => $now,
                    'handled_by' => $actor?->id,
                ]);
            }

            if ($to !== Station::Completed) {
                VisitStationLog::query()->create([
                    'visit_id' => $visit->id,
                    'station' => $to->value,
                    'received_at' => $now,
                ]);
            }

            $visit->fill([
                'current_station' => $to->value,
                'status' => $to === Station::Completed ? VisitStatus::Completed->value : VisitStatus::Waiting->value,
                'completed_at' => $to === Station::Completed ? $now : null,
            ]);
            $dirty = $visit->getDirty();
            $visit->save();

            $this->auditLogService->log(
                user: $actor,
                action: 'forward',
                record: $visit,
                decision: 'allow',
                reason: $reason ?? "Forwarded visit {$visit->visit_no} from {$from->value} to {$to->value}.",
                changes: array_merge($dirty, [
                    'from_station' => $from->value,
                    'to_station' => $to->value,
                ]),
            );

            return $visit;
        });
    }

    /**
     * Open a shared Visit record from Registration (defaults to routing directly to 'philhealth').
     *
     * @param  array<string, mixed>  $data
     */
    public function registerVisit(Patient $patient, User $actor, array $data): Visit
    {
        return DB::transaction(function () use ($patient, $actor, $data): Visit {
            $advance = (bool) ($data['advance_immediately'] ?? true);
            $now = now();

            $visit = Visit::query()->create([
                'patient_id' => $patient->id,
                'visit_no' => $this->generateVisitNo(),
                'visit_date' => $now->toDateString(),
                'current_station' => Station::Registration->value,
                'status' => VisitStatus::Waiting->value,
                'visit_type' => (string) ($data['visit_type'] ?? 'outpatient'),
                'sensitivity' => (string) ($data['sensitivity'] ?? $patient->sensitivity ?? RecordSensitivity::Standard->value),
                'opened_by' => $actor->id,
                'queue_started_at' => $now,
            ]);

            VisitStationLog::query()->create([
                'visit_id' => $visit->id,
                'station' => Station::Registration->value,
                'received_at' => $now,
            ]);

            $this->auditLogService->log(
                user: $actor,
                action: 'create',
                record: $visit,
                decision: 'allow',
                reason: "Opened visit {$visit->visit_no} at registration.",
                changes: [
                    'visit_no' => $visit->visit_no,
                    'current_station' => $visit->current_station,
                    'visit_type' => $visit->visit_type,
                ],
            );

            if ($advance) {
                $this->forwardTo(
                    $visit,
                    Station::Philhealth,
                    $actor,
                    "Opened visit {$visit->visit_no} and forwarded to PhilHealth/YAKAP window."
                );
            }

            return $visit->fresh() ?? $visit;
        });
    }

    public function startProcessing(Visit $visit, User $actor): Visit
    {
        $visit->forceFill([
            'status' => VisitStatus::InProgress->value,
        ]);

        $dirty = $visit->getDirty();
        $visit->save();

        $this->auditLogService->log(
            user: $actor,
            action: 'update',
            record: $visit,
            decision: 'allow',
            reason: "Marked visit {$visit->visit_no} as in_progress at {$visit->current_station}.",
            changes: $dirty,
        );

        return $visit;
    }

    /**
     * Mark an active visit as Eloped (manual staff action or 24-hour expiration) and close open station logs.
     */
    public function markEloped(
        Visit $visit,
        ?User $actor = null,
        ?string $reason = null,
        ?CarbonInterface $closedAt = null,
        string $auditAction = 'eloped',
    ): Visit {
        return DB::transaction(function () use ($visit, $actor, $reason, $closedAt, $auditAction): Visit {
            $now = $closedAt ?? now();

            $openLogs = VisitStationLog::query()
                ->where('visit_id', $visit->id)
                ->whereNull('completed_at')
                ->get();

            foreach ($openLogs as $openLog) {
                $openLog->forceFill([
                    'completed_at' => $now,
                    'handled_by' => $actor?->id,
                ])->save();
            }

            $visit->forceFill([
                'status' => VisitStatus::Eloped->value,
                'completed_at' => $now,
            ]);
            $dirty = $visit->getDirty();
            $visit->save();

            $this->auditLogService->log(
                user: $actor,
                action: $auditAction,
                record: $visit,
                decision: 'allow',
                reason: $reason ?? "Visit {$visit->visit_no} marked as eloped at {$visit->current_station}.",
                changes: $dirty,
            );

            return $visit;
        });
    }

    /**
     * Automatically stop and mark any active visit waiting beyond the 24-hour clinic limit as Eloped.
     */
    public function closeExpiredVisits(int $maxHours = 24): int
    {
        $cutoff = now()->subHours($maxHours);

        $candidates = Visit::query()
            ->with(['stationLogs' => fn ($q) => $q->whereNull('completed_at')->latest('id')])
            ->whereIn('status', VisitStatus::activeValues())
            ->where('current_station', '!=', Station::Completed->value)
            ->where(function ($q) use ($cutoff): void {
                $q->where('queue_started_at', '<=', $cutoff)
                    ->orWhere(function ($q2) use ($cutoff): void {
                        $q2->whereNull('queue_started_at')
                            ->where('created_at', '<=', $cutoff);
                    })
                    ->orWhereHas('stationLogs', fn ($lq) => $lq->whereNull('completed_at')->where('received_at', '<=', $cutoff));
            })
            ->get();

        $closedCount = 0;

        foreach ($candidates as $visit) {
            /** @var VisitStationLog|null $openLog */
            $openLog = $visit->stationLogs->first();
            $startedAt = ($openLog !== null ? $openLog->received_at : null)
                ?? $visit->queue_started_at
                ?? $visit->created_at;

            if ($startedAt === null || $startedAt->gt($cutoff)) {
                continue;
            }

            $cappedAt = $startedAt->copy()->addHours($maxHours);
            if ($cappedAt->gt(now())) {
                $cappedAt = now();
            }

            $this->markEloped(
                visit: $visit,
                actor: null,
                reason: "Visit {$visit->visit_no} exceeded {$maxHours}-hour active limit and stopped automatically as eloped.",
                closedAt: $cappedAt,
                auditAction: 'auto_eloped',
            );

            $closedCount++;
        }

        return $closedCount;
    }

    public function advanceFromRegistration(Visit $visit, User $actor): Visit
    {
        return $this->forwardTo(
            $visit,
            Station::Philhealth,
            $actor,
            "Forwarded visit {$visit->visit_no} from registration to philhealth."
        );
    }

    /**
     * Record PhilHealth / YAKAP window outcome internally (never connects externally) and optionally forward to Nurse.
     *
     * @param  array<string, mixed>  $data
     */
    public function updatePhilhealth(Visit $visit, User $actor, array $data): Visit
    {
        return DB::transaction(function () use ($visit, $actor, $data): Visit {
            $advance = (bool) ($data['advance'] ?? true);
            $outcome = (string) ($data['verification_outcome'] ?? 'not_verified');
            $slipNo = ($data['registration_slip_no'] ?? null) ?: ('PH-'.now()->format('Ymd').'-'.str_pad((string) $visit->id, 4, '0', STR_PAD_LEFT));
            $authCode = ($data['authorization_code'] ?? null) ?: ('YAKAP-'.Str::upper(Str::random(6)));

            $record = PhilhealthRecord::query()->updateOrCreate(
                ['visit_id' => $visit->id],
                [
                    'verification_outcome' => $outcome,
                    'photo_path' => $data['photo_path'] ?? null,
                    'registration_slip_no' => $slipNo,
                    'authorization_code' => $authCode,
                    'qr_payload' => json_encode([
                        'visit_no' => $visit->visit_no,
                        'slip_no' => $slipNo,
                        'outcome' => $outcome,
                    ]),
                    'remaining_balance' => $data['remaining_balance'] ?? 0,
                    'recorded_by' => $actor->id,
                ],
            );

            if (! empty($data['transaction_amount']) && (float) $data['transaction_amount'] > 0) {
                PhilhealthTransaction::query()->create([
                    'patient_id' => $visit->patient_id,
                    'visit_id' => $visit->id,
                    'amount' => (float) $data['transaction_amount'],
                    'description' => (string) ($data['transaction_description'] ?? 'YAKAP / PhilHealth Encounter Benefit'),
                    'date' => now()->toDateString(),
                ]);
            }

            $this->auditLogService->log(
                user: $actor,
                action: 'update',
                record: $visit,
                decision: 'allow',
                reason: "Updated PhilHealth record ({$record->verification_outcome}).",
                changes: [
                    'verification_outcome' => $record->verification_outcome,
                    'registration_slip_no' => $record->registration_slip_no,
                ],
            );

            if ($advance) {
                return $this->forwardTo(
                    $visit,
                    Station::Nurse,
                    $actor,
                    "Recorded PhilHealth outcome '{$record->verification_outcome}' and forwarded to nurse."
                );
            }

            $visit->forceFill(['status' => VisitStatus::InProgress->value])->save();

            return $visit;
        });
    }

    /**
     * Record Nurse vital signs & assessment and optionally forward to Doctor.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateNurseTriage(Visit $visit, User $actor, array $data): Visit
    {
        return DB::transaction(function () use ($visit, $actor, $data): Visit {
            $advance = (bool) ($data['advance'] ?? true);

            $vital = VitalSign::query()->updateOrCreate(
                ['visit_id' => $visit->id],
                [
                    'recorded_by' => $actor->id,
                    'bp' => (string) $data['bp'],
                    'temp' => (string) $data['temp'],
                    'pulse' => (string) $data['pulse'],
                    'resp_rate' => $data['resp_rate'] ?? null,
                    'weight' => $data['weight'] ?? null,
                    'height' => $data['height'] ?? null,
                    'chief_complaint' => (string) $data['chief_complaint'],
                    'assessment' => $data['assessment'] ?? null,
                ],
            );

            $this->auditLogService->log(
                user: $actor,
                action: 'update',
                record: $visit,
                decision: 'allow',
                reason: 'Updated Nurse vital signs & assessment.',
                changes: [
                    'bp' => $vital->bp,
                    'temp' => $vital->temp,
                    'pulse' => $vital->pulse,
                    'assessment' => $vital->assessment,
                ],
            );

            if ($advance) {
                return $this->forwardTo(
                    $visit,
                    Station::Doctor,
                    $actor,
                    'Recorded Nurse vital signs & assessment and forwarded to doctor.'
                );
            }

            $visit->forceFill(['status' => VisitStatus::InProgress->value])->save();

            return $visit;
        });
    }

    /**
     * Record Doctor consultation (encrypted), optional lab request, and prescription; optionally forward to Lab or Pharmacy.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateDoctorConsultation(Visit $visit, User $actor, array $data): Visit
    {
        return DB::transaction(function () use ($visit, $actor, $data): Visit {
            $advance = (bool) ($data['advance'] ?? true);
            $needsLab = (bool) ($data['needs_laboratory'] ?? false);

            $consultation = Consultation::query()->updateOrCreate(
                ['visit_id' => $visit->id],
                [
                    'doctor_id' => $actor->id,
                    'diagnosis' => (string) $data['diagnosis'],
                    'disease_category_id' => ! empty($data['disease_category_id']) ? (int) $data['disease_category_id'] : null,
                    'treatment_notes' => (string) $data['treatment_notes'],
                ],
            );

            if ($needsLab && ! empty($data['lab_service_id'])) {
                LabRequest::query()->create([
                    'visit_id' => $visit->id,
                    'lab_service_id' => (int) $data['lab_service_id'],
                    'type' => (string) ($data['lab_type'] ?? 'onsite'),
                    'status' => 'pending',
                    'requested_by' => $actor->id,
                ]);
            }

            if (! empty($data['medicine_id']) && ! empty($data['prescription_quantity'])) {
                Prescription::query()->create([
                    'visit_id' => $visit->id,
                    'medicine_id' => (int) $data['medicine_id'],
                    'quantity' => (int) $data['prescription_quantity'],
                    'instructions' => $data['prescription_instructions'] ?? null,
                ]);
            }

            $this->auditLogService->log(
                user: $actor,
                action: 'update',
                record: $visit,
                decision: 'allow',
                reason: 'Doctor saved consultation notes.',
                changes: [
                    'diagnosis' => $consultation->diagnosis,
                    'treatment_notes' => $consultation->treatment_notes,
                    'disease_category_id' => $consultation->disease_category_id,
                ],
            );

            if ($advance) {
                $nextStation = Station::Doctor->nextStation($needsLab);

                return $this->forwardTo(
                    $visit,
                    $nextStation,
                    $actor,
                    "Doctor saved consultation and forwarded visit to {$nextStation->value}."
                );
            }

            $visit->forceFill(['status' => VisitStatus::InProgress->value])->save();

            return $visit;
        });
    }

    /**
     * Add a LabRequest (onsite or external) to an active Visit at the doctor station.
     *
     * @param  array<string, mixed>  $data
     */
    public function addLabRequest(Visit $visit, User $actor, array $data): LabRequest
    {
        $labRequest = LabRequest::query()->create([
            'visit_id' => $visit->id,
            'lab_service_id' => (int) $data['lab_service_id'],
            'type' => (string) ($data['type'] ?? 'onsite'),
            'status' => 'pending',
            'requested_by' => $actor->id,
        ]);

        $this->auditLogService->log(
            user: $actor,
            action: 'create',
            record: $labRequest,
            decision: 'allow',
            reason: "Doctor requested lab service #{$labRequest->lab_service_id} ({$labRequest->type}) for visit {$visit->visit_no}.",
            changes: [
                'lab_service_id' => $labRequest->lab_service_id,
                'type' => $labRequest->type,
            ],
            recordTypeOverride: 'LabRequest',
        );

        return $labRequest;
    }

    /**
     * Add a Prescription line item to an active Visit at the doctor station.
     *
     * @param  array<string, mixed>  $data
     */
    public function addPrescription(Visit $visit, User $actor, array $data): Prescription
    {
        $prescription = Prescription::query()->create([
            'visit_id' => $visit->id,
            'medicine_id' => (int) $data['medicine_id'],
            'quantity' => (int) $data['quantity'],
            'instructions' => $data['instructions'] ?? null,
        ]);

        $this->auditLogService->log(
            user: $actor,
            action: 'create',
            record: $prescription,
            decision: 'allow',
            reason: "Doctor prescribed medicine #{$prescription->medicine_id} (qty {$prescription->quantity}) for visit {$visit->visit_no}.",
            changes: [
                'medicine_id' => $prescription->medicine_id,
                'quantity' => $prescription->quantity,
                'instructions' => $prescription->instructions,
            ],
            recordTypeOverride: 'Prescription',
        );

        return $prescription;
    }

    /**
     * Encode encrypted Laboratory results for pending LabRequests and optionally forward to Pharmacy.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateLaboratory(Visit $visit, User $actor, array $data): Visit
    {
        return DB::transaction(function () use ($visit, $actor, $data): Visit {
            $advance = (bool) ($data['advance'] ?? true);
            $resultText = (string) $data['result'];

            $requests = $visit->labRequests()->get();
            foreach ($requests as $labRequest) {
                $labRequest->forceFill([
                    'status' => $advance ? 'completed' : (string) ($data['status'] ?? 'in_progress'),
                ])->save();

                LabResult::query()->updateOrCreate(
                    ['lab_request_id' => $labRequest->id],
                    [
                        'result' => $resultText,
                        'encoded_by' => $actor->id,
                    ],
                );
            }

            $this->auditLogService->log(
                user: $actor,
                action: 'update',
                record: $visit,
                decision: 'allow',
                reason: 'Updated laboratory request results.',
                changes: [
                    'result' => $resultText,
                ],
            );

            if ($advance) {
                $targetStation = ($data['return_to'] ?? 'pharmacy') === 'doctor'
                    ? Station::Doctor
                    : Station::Pharmacy;

                return $this->forwardTo(
                    $visit,
                    $targetStation,
                    $actor,
                    "Encoded laboratory results and routed visit to {$targetStation->value}."
                );
            }

            $visit->forceFill(['status' => VisitStatus::InProgress->value])->save();

            return $visit;
        });
    }

    /**
     * Update an individual LabRequest status (pending/in_progress/completed), encode encrypted result,
     * and automatically return the Visit to Doctor once every LabRequest on the Visit is completed.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateLabRequestItem(LabRequest $labRequest, User $actor, array $data): Visit
    {
        return DB::transaction(function () use ($labRequest, $actor, $data): Visit {
            $status = (string) $data['status'];
            $resultText = isset($data['result']) ? trim((string) $data['result']) : '';

            $labRequest->forceFill([
                'status' => $status,
            ])->save();

            if ($resultText !== '') {
                LabResult::query()->updateOrCreate(
                    ['lab_request_id' => $labRequest->id],
                    [
                        'result' => $resultText,
                        'encoded_by' => $actor->id,
                    ],
                );
            }

            $this->auditLogService->log(
                user: $actor,
                action: 'update',
                record: $labRequest,
                decision: 'allow',
                reason: "Updated lab request #{$labRequest->id} status to '{$status}'.",
                changes: array_filter([
                    'status' => $status,
                    'result' => $resultText !== '' ? $resultText : null,
                ], fn ($v) => $v !== null),
                recordTypeOverride: 'LabRequest',
            );

            $visit = $labRequest->visit()->firstOrFail();

            $hasIncomplete = $visit->labRequests()
                ->where('status', '!=', 'completed')
                ->exists();

            if (! $hasIncomplete) {
                return $this->forwardTo(
                    $visit,
                    Station::Doctor,
                    $actor,
                    "All laboratory requests completed for visit {$visit->visit_no}; returned to doctor."
                );
            }

            if ($status === 'in_progress' || $status === 'completed') {
                $visit->forceFill(['status' => VisitStatus::InProgress->value])->save();
            }

            return $visit->fresh() ?? $visit;
        });
    }

    /**
     * Dispense prescriptions from MedicineBatches (FEFO), create DispensingRecords, and forward Visit to Completed.
     *
     * @param  array<string, mixed>  $data
     */
    public function dispensePharmacy(Visit $visit, User $actor, array $data): Visit
    {
        return DB::transaction(function () use ($visit, $actor, $data): Visit {
            $advance = (bool) ($data['advance'] ?? true);

            if ($advance) {
                $visit->loadMissing(['prescriptions.medicine.batches', 'prescriptions.dispensingRecords']);

                foreach ($visit->prescriptions as $prescription) {
                    $alreadyDispensed = (int) $prescription->dispensingRecords->sum('quantity');
                    $remaining = $prescription->quantity - $alreadyDispensed;

                    if ($remaining <= 0) {
                        continue;
                    }

                    $medicine = $prescription->medicine;
                    if (! $medicine instanceof Medicine) {
                        continue;
                    }

                    $available = $medicine->totalStock();
                    if ($available < $remaining) {
                        throw ValidationException::withMessages([
                            'pharmacy_notes' => "Insufficient stock for {$medicine->name} (available: {$available}, required: {$remaining}).",
                        ]);
                    }

                    $batches = $medicine->batches()
                        ->where('quantity', '>', 0)
                        ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')
                        ->orderBy('expiry_date')
                        ->get();

                    foreach ($batches as $batch) {
                        if ($remaining <= 0) {
                            break;
                        }

                        $take = min($remaining, $batch->quantity);
                        $batch->decrement('quantity', $take);

                        DispensingRecord::query()->create([
                            'prescription_id' => $prescription->id,
                            'medicine_id' => $medicine->id,
                            'batch_id' => $batch->id,
                            'quantity' => $take,
                            'dispensed_by' => $actor->id,
                        ]);

                        $remaining -= $take;
                    }
                }

                return $this->forwardTo(
                    $visit,
                    Station::Completed,
                    $actor,
                    "Pharmacy dispensed medications and marked visit {$visit->visit_no} completed."
                );
            }

            $visit->forceFill(['status' => VisitStatus::InProgress->value])->save();

            $this->auditLogService->log(
                user: $actor,
                action: 'update',
                record: $visit,
                decision: 'allow',
                reason: 'Updated pharmacy queue status.',
                changes: ['status' => $visit->status],
            );

            return $visit;
        });
    }
}
