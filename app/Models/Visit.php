<?php

namespace App\Models;

use App\Enums\RecordSensitivity;
use App\Enums\Station;
use App\Enums\VisitStatus;
use Database\Factories\VisitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $patient_id
 * @property string $visit_no
 * @property Carbon $visit_date
 * @property string $current_station
 * @property string $status
 * @property string $visit_type
 * @property string $sensitivity
 * @property int|null $opened_by
 * @property Carbon|null $queue_started_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'patient_id',
    'visit_no',
    'visit_date',
    'current_station',
    'status',
    'visit_type',
    'sensitivity',
    'opened_by',
    'queue_started_at',
    'completed_at',
])]
class Visit extends Model
{
    /** @use HasFactory<VisitFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
            'queue_started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function currentStationEnum(): Station
    {
        return Station::tryFrom((string) $this->current_station) ?? Station::Registration;
    }

    public function statusEnum(): VisitStatus
    {
        return VisitStatus::tryFrom((string) $this->status) ?? VisitStatus::Waiting;
    }

    public function sensitivityEnum(): RecordSensitivity
    {
        return RecordSensitivity::tryFrom((string) $this->sensitivity) ?? RecordSensitivity::Standard;
    }

    /**
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function openedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    /**
     * @return HasMany<VisitStationLog, $this>
     */
    public function stationLogs(): HasMany
    {
        return $this->hasMany(VisitStationLog::class);
    }

    /**
     * @return HasOne<PhilhealthRecord, $this>
     */
    public function philhealthRecord(): HasOne
    {
        return $this->hasOne(PhilhealthRecord::class);
    }

    /**
     * @return HasMany<PhilhealthTransaction, $this>
     */
    public function philhealthTransactions(): HasMany
    {
        return $this->hasMany(PhilhealthTransaction::class);
    }

    /**
     * @return HasOne<VitalSign, $this>
     */
    public function vitalSign(): HasOne
    {
        return $this->hasOne(VitalSign::class);
    }

    /**
     * @return HasOne<Consultation, $this>
     */
    public function consultation(): HasOne
    {
        return $this->hasOne(Consultation::class);
    }

    /**
     * @return HasMany<LabRequest, $this>
     */
    public function labRequests(): HasMany
    {
        return $this->hasMany(LabRequest::class);
    }

    /**
     * @return HasMany<Prescription, $this>
     */
    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class);
    }

    /**
     * @return HasMany<AuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }
}
