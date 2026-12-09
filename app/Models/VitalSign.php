<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $visit_id
 * @property int|null $recorded_by
 * @property string $bp
 * @property string $temp
 * @property string $pulse
 * @property string|null $resp_rate
 * @property string|null $weight
 * @property string|null $height
 * @property string $chief_complaint
 * @property string|null $assessment
 */
#[Fillable([
    'visit_id',
    'recorded_by',
    'bp',
    'temp',
    'pulse',
    'resp_rate',
    'weight',
    'height',
    'chief_complaint',
    'assessment',
])]
class VitalSign extends Model
{
    protected $table = 'vital_signs';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'assessment' => 'encrypted',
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
