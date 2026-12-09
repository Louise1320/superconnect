<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $visit_id
 * @property int $lab_service_id
 * @property string $type
 * @property string $status
 * @property int|null $requested_by
 */
#[Fillable(['visit_id', 'lab_service_id', 'type', 'status', 'requested_by'])]
class LabRequest extends Model
{
    /**
     * @return BelongsTo<Visit, $this>
     */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    /**
     * @return BelongsTo<LabService, $this>
     */
    public function labService(): BelongsTo
    {
        return $this->belongsTo(LabService::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return HasOne<LabResult, $this>
     */
    public function labResult(): HasOne
    {
        return $this->hasOne(LabResult::class);
    }
}
