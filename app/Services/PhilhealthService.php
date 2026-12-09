<?php

namespace App\Services;

use App\Models\Patient;
use App\Models\PhilhealthRecord;
use App\Models\PhilhealthTransaction;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PhilhealthService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function yearlyLimit(): float
    {
        return max(0.0, (float) config('superconnect.philhealth.yearly_limit', 20000.00));
    }

    public function yearlyUtilized(Patient $patient, ?int $year = null): float
    {
        $targetYear = $year ?? (int) now()->year;

        return (float) PhilhealthTransaction::query()
            ->where('patient_id', $patient->id)
            ->whereYear('date', $targetYear)
            ->sum('amount');
    }

    public function remainingYearlyBalance(Patient $patient, ?int $year = null): float
    {
        $remaining = $this->yearlyLimit() - $this->yearlyUtilized($patient, $year);

        return round(max(0.0, $remaining), 2);
    }

    /**
     * Save PhilHealth/YAKAP verification outcome and optional patient photo (webcam data URI or file upload).
     *
     * @param  array<string, mixed>  $data
     */
    public function saveVerification(
        Visit $visit,
        User $actor,
        array $data,
        ?UploadedFile $photoFile = null,
    ): PhilhealthRecord {
        return DB::transaction(function () use ($visit, $actor, $data, $photoFile): PhilhealthRecord {
            $visit->loadMissing('patient');
            $existing = $visit->philhealthRecord;

            $outcome = (string) $data['verification_outcome'];
            $slipNo = ($data['registration_slip_no'] ?? null)
                ?: ($existing?->registration_slip_no ?: ('PH-'.now()->format('Ymd').'-'.str_pad((string) $visit->id, 4, '0', STR_PAD_LEFT)));
            $authCode = ($data['authorization_code'] ?? null)
                ?: ($existing?->authorization_code ?: ('YAKAP-'.Str::upper(Str::random(6))));

            $photoPath = $existing?->photo_path;
            if ($photoFile instanceof UploadedFile) {
                $photoPath = $photoFile->store("philhealth-photos/{$visit->id}", 'local');
            } elseif (! empty($data['photo_data']) && is_string($data['photo_data'])) {
                $stored = $this->storeWebcamDataUri($visit, $data['photo_data']);
                if ($stored !== null) {
                    $photoPath = $stored;
                }
            }

            $patient = $visit->patient;
            $computedRemaining = $patient instanceof Patient
                ? $this->remainingYearlyBalance($patient)
                : $this->yearlyLimit();

            $qrPayload = json_encode([
                'system' => 'SuperConnect-SHD',
                'visit_no' => $visit->visit_no,
                'patient_no' => $patient?->patient_no,
                'slip_no' => $slipNo,
                'authorization_code' => $authCode,
                'outcome' => $outcome,
                'issued_at' => now()->toIso8601String(),
            ], JSON_THROW_ON_ERROR);

            $record = PhilhealthRecord::query()->updateOrCreate(
                ['visit_id' => $visit->id],
                [
                    'verification_outcome' => $outcome,
                    'photo_path' => $photoPath,
                    'registration_slip_no' => $slipNo,
                    'authorization_code' => $authCode,
                    'qr_payload' => $qrPayload,
                    'remaining_balance' => $computedRemaining,
                    'recorded_by' => $actor->id,
                ],
            );

            $this->auditLogService->log(
                user: $actor,
                action: 'update',
                record: $visit,
                decision: 'allow',
                reason: "Saved PhilHealth verification outcome '{$outcome}' (slip {$slipNo}).",
                changes: [
                    'verification_outcome' => $outcome,
                    'registration_slip_no' => $slipNo,
                    'authorization_code' => $authCode,
                    'photo_updated' => $photoPath !== $existing?->photo_path,
                ],
            );

            return $record;
        });
    }

    /**
     * Record a PhilHealth utilization transaction and recompute remaining yearly balance strictly from recorded transactions.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordTransaction(Visit $visit, User $actor, array $data): PhilhealthTransaction
    {
        return DB::transaction(function () use ($visit, $actor, $data): PhilhealthTransaction {
            $visit->loadMissing('patient');
            $patient = $visit->patient;

            if (! $patient instanceof Patient) {
                throw ValidationException::withMessages([
                    'amount' => 'Visit has no associated patient record.',
                ]);
            }

            $amount = round((float) $data['amount'], 2);
            $txDate = ! empty($data['date']) ? (string) $data['date'] : now()->toDateString();
            $txYear = Carbon::parse($txDate)->year;

            $remainingBefore = $this->remainingYearlyBalance($patient, $txYear);

            if ($amount > $remainingBefore) {
                throw ValidationException::withMessages([
                    'amount' => 'Transaction amount (PHP '.number_format($amount, 2).') exceeds remaining yearly limit (PHP '.number_format($remainingBefore, 2).').',
                ]);
            }

            $transaction = PhilhealthTransaction::query()->create([
                'patient_id' => $patient->id,
                'visit_id' => $visit->id,
                'amount' => $amount,
                'description' => (string) $data['description'],
                'date' => $txDate,
            ]);

            $remainingAfter = $this->remainingYearlyBalance($patient, $txYear);

            $visit->philhealthRecord()->update([
                'remaining_balance' => $remainingAfter,
            ]);

            $this->auditLogService->log(
                user: $actor,
                action: 'create',
                record: $visit,
                decision: 'allow',
                reason: "Recorded PhilHealth utilization transaction of PHP {$amount} ({$transaction->description}).",
                changes: [
                    'transaction_id' => $transaction->id,
                    'amount' => $amount,
                    'remaining_balance' => $remainingAfter,
                ],
            );

            return $transaction;
        });
    }

    private function storeWebcamDataUri(Visit $visit, string $dataUri): ?string
    {
        if (preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,(.+)$/i', $dataUri, $matches) !== 1) {
            return null;
        }

        $ext = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
        $binary = base64_decode($matches[2], true);

        if ($binary === false || $binary === '') {
            return null;
        }

        $path = "philhealth-photos/{$visit->id}/capture-".Str::random(10).".{$ext}";
        Storage::disk('local')->put($path, $binary);

        return $path;
    }
}
