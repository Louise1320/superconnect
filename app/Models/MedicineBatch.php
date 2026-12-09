<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $medicine_id
 * @property string $batch_no
 * @property int $quantity
 * @property Carbon|null $expiry_date
 */
#[Fillable(['medicine_id', 'batch_no', 'quantity', 'expiry_date'])]
class MedicineBatch extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'expiry_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Medicine, $this>
     */
    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    /**
     * @return HasMany<DispensingRecord, $this>
     */
    public function dispensingRecords(): HasMany
    {
        return $this->hasMany(DispensingRecord::class, 'batch_id');
    }
}
