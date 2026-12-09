<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $visit_id
 * @property string $verification_outcome
 * @property string|null $photo_path
 * @property string|null $registration_slip_no
 * @property string|null $authorization_code
 * @property string|null $qr_payload
 * @property float|null $remaining_balance
 * @property int|null $recorded_by
 */
#[Fillable([
    'visit_id',
    'verification_outcome',
    'photo_path',
    'registration_slip_no',
    'authorization_code',
    'qr_payload',
    'remaining_balance',
    'recorded_by',
])]
class PhilhealthRecord extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'remaining_balance' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Visit, $this>
     */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
