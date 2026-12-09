<?php

namespace App\Models;

use App\Enums\RecordSensitivity;
use Database\Factories\PatientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $patient_no
 * @property string $first_name
 * @property string $last_name
 * @property Carbon $birthdate
 * @property string $sex
 * @property string $contact_no
 * @property string $barangay
 * @property string $address
 * @property string|null $philhealth_pin
 * @property string $sensitivity
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'patient_no',
    'first_name',
    'last_name',
    'birthdate',
    'sex',
    'contact_no',
    'barangay',
    'address',
    'philhealth_pin',
    'sensitivity',
    'created_by',
])]
class Patient extends Model
{
    /** @use HasFactory<PatientFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birthdate' => 'date',
            'contact_no' => 'encrypted',
            'address' => 'encrypted',
            'philhealth_pin' => 'encrypted',
        ];
    }

    public function fullName(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function age(): int
    {
        return $this->birthdate->age;
    }

    public function sensitivityEnum(): RecordSensitivity
    {
        return RecordSensitivity::tryFrom((string) $this->sensitivity) ?? RecordSensitivity::Standard;
    }

    /**
     * @return HasMany<Visit, $this>
     */
    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }

    /**
     * @return HasMany<PhilhealthTransaction, $this>
     */
    public function philhealthTransactions(): HasMany
    {
        return $this->hasMany(PhilhealthTransaction::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
