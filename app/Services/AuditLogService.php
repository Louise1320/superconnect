<?php

namespace App\Services;

use App\Enums\RecordSensitivity;
use App\Models\AuditLog;
use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuditLogService
{
    /**
     * Sensitive fields redacted from audit log diff payloads.
     *
     * @var array<int, string>
     */
    private const REDACTED_FIELDS = [
        'contact_no',
        'address',
        'philhealth_pin',
        'assessment',
        'diagnosis',
        'treatment_notes',
        'result',
        'instructions',
        'password',
    ];

    /**
     * Write an audit log entry for any access or mutation event.
     *
     * @param  array<string, mixed>|null  $changes
     */
    public function log(
        ?User $user,
        string $action,
        ?Model $record = null,
        string $decision = 'allow',
        ?string $reason = null,
        ?array $changes = null,
        ?Request $request = null,
        ?string $recordTypeOverride = null,
    ): AuditLog {
        $req = $request ?? (app()->runningInConsole() ? null : request());

        $visitId = $record instanceof Visit
            ? $record->id
            : ($record !== null && isset($record->visit_id) ? (int) $record->visit_id : null);

        $modelName = $recordTypeOverride ?? ($record !== null ? class_basename($record) : 'system');

        $sensitivity = match (true) {
            $record instanceof Visit => $record->sensitivity,
            $record instanceof Patient => $record->sensitivity,
            default => RecordSensitivity::Standard->value,
        };

        $stationAtEvent = $record instanceof Visit
            ? $record->current_station
            : ($user !== null ? ($user->assigned_station ?? $user->stationLabel()) : null);

        return AuditLog::query()->create([
            'user_id' => $user?->id,
            'action' => $action,
            'model' => $modelName,
            'model_id' => $record?->getKey(),
            'ip' => $req?->ip() ?? '127.0.0.1',
            'decision' => $decision,
            'visit_id' => $visitId,
            'details' => [
                'user_name' => $user !== null ? $user->name : 'System / Guest',
                'user_role' => $user !== null ? $user->role : 'guest',
                'station_at_event' => $stationAtEvent,
                'sensitivity' => $sensitivity,
                'reason' => $reason,
                'changes' => $changes !== null ? $this->sanitizeChanges($changes) : null,
            ],
            'created_at' => now(),
        ]);
    }

    /**
     * Record an ABAC access decision (allow or deny) into audit_logs.
     */
    public function logDecision(
        User $user,
        string $action,
        AbacDecision $decision,
        ?Model $record = null,
        ?string $recordTypeOverride = null,
        ?Request $request = null,
    ): void {
        $this->log(
            user: $user,
            action: $decision->allowed ? $action : 'access_denied',
            record: $record,
            decision: $decision->allowed ? 'allow' : 'deny',
            reason: "[{$action}] {$decision->reason}",
            request: $request,
            recordTypeOverride: $recordTypeOverride,
        );
    }

    /**
     * Build a safe diff payload from an Eloquent model's dirty attributes.
     *
     * @param  array<string, mixed>  $dirty
     * @return array<string, mixed>
     */
    public function sanitizeChanges(array $dirty): array
    {
        $sanitized = [];

        foreach ($dirty as $field => $value) {
            if (in_array($field, ['updated_at', 'created_at', 'remember_token'], true)) {
                continue;
            }

            $sanitized[$field] = in_array($field, self::REDACTED_FIELDS, true)
                ? '[ENCRYPTED_REDACTED]'
                : $value;
        }

        return $sanitized;
    }
}
