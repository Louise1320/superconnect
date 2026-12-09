<?php

namespace App\Models;

use App\Enums\Station;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $role
 * @property string|null $assigned_station
 * @property string|null $station
 * @property string $duty_status
 * @property bool $is_active
 * @property string|null $allowed_ip
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'role', 'assigned_station', 'station', 'duty_status', 'is_active', 'allowed_ip', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
            /* @chisel-2fa */
            'two_factor_confirmed_at' => 'datetime',
            /* @end-chisel-2fa */
        ];
    }

    public function roleEnum(): UserRole
    {
        return UserRole::tryFrom((string) $this->role) ?? UserRole::Registration;
    }

    public function assignedStationEnum(): ?Station
    {
        if ($this->isAdmin()) {
            return null;
        }

        if ($this->assigned_station !== null) {
            return Station::tryFrom($this->assigned_station);
        }

        return $this->roleEnum()->station();
    }

    public function isOnDuty(): bool
    {
        return $this->duty_status === 'on_duty';
    }

    public function isAccountActive(): bool
    {
        return (bool) $this->is_active;
    }

    public function isAdmin(): bool
    {
        return $this->roleEnum() === UserRole::Admin;
    }

    /**
     * @param  UserRole|string|array<int, UserRole|string>  $roles
     */
    public function hasRole(UserRole|string|array $roles): bool
    {
        $allowed = is_array($roles) ? $roles : [$roles];
        $current = $this->roleEnum();

        foreach ($allowed as $role) {
            $value = $role instanceof UserRole ? $role->value : $role;
            if ($current->value === $value) {
                return true;
            }
        }

        return false;
    }

    public function roleLabel(): string
    {
        return $this->roleEnum()->label();
    }

    public function stationLabel(): string
    {
        return $this->station ?: $this->roleEnum()->defaultStation();
    }

    public function dashboardRouteName(): string
    {
        return $this->roleEnum()->dashboardRouteName();
    }

    public function initials(): string
    {
        return Str::of($this->name)
            ->trim()
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => Str::upper(Str::substr($part, 0, 1)))
            ->implode('') ?: 'SC';
    }

    /**
     * @return HasMany<Visit, $this>
     */
    public function openedVisits(): HasMany
    {
        return $this->hasMany(Visit::class, 'opened_by');
    }

    /**
     * @return HasMany<VisitStationLog, $this>
     */
    public function handledStationLogs(): HasMany
    {
        return $this->hasMany(VisitStationLog::class, 'handled_by');
    }

    /**
     * @return HasMany<Consultation, $this>
     */
    public function consultations(): HasMany
    {
        return $this->hasMany(Consultation::class, 'doctor_id');
    }

    /**
     * @return HasMany<AuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }
}
