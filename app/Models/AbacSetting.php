<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property bool $enforce_clinic_hours
 * @property int $allowed_start_hour
 * @property int $allowed_end_hour
 * @property bool $enforce_duty_status
 * @property bool $enforce_ip_restriction
 * @property string|null $allowed_terminal_ips
 * @property bool $deny_admin_clinical_details
 * @property bool $allow_doctor_continuity_of_care
 * @property int|null $updated_by
 */
#[Fillable([
    'enforce_clinic_hours',
    'allowed_start_hour',
    'allowed_end_hour',
    'enforce_duty_status',
    'enforce_ip_restriction',
    'allowed_terminal_ips',
    'deny_admin_clinical_details',
    'allow_doctor_continuity_of_care',
    'updated_by',
])]
class AbacSetting extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enforce_clinic_hours' => 'boolean',
            'allowed_start_hour' => 'integer',
            'allowed_end_hour' => 'integer',
            'enforce_duty_status' => 'boolean',
            'enforce_ip_restriction' => 'boolean',
            'deny_admin_clinical_details' => 'boolean',
            'allow_doctor_continuity_of_care' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updatedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
