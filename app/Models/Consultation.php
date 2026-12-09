<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $visit_id
 * @property int|null $doctor_id
 * @property string $diagnosis
 * @property int|null $disease_category_id
 * @property string $treatment_notes
 */
#[Fillable(['visit_id', 'doctor_id', 'diagnosis', 'disease_category_id', 'treatment_notes'])]
class Consultation extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'diagnosis' => 'encrypted',
            'treatment_notes' => 'encrypted',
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
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    /**
     * @return BelongsTo<DiseaseCategory, $this>
     */
    public function diseaseCategory(): BelongsTo
    {
        return $this->belongsTo(DiseaseCategory::class);
    }
}
