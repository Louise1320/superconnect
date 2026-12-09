<?php

namespace App\Enums;

enum Station: string
{
    case Registration = 'registration';
    case Philhealth = 'philhealth';
    case Nurse = 'nurse';
    case Doctor = 'doctor';
    case Laboratory = 'laboratory';
    case Pharmacy = 'pharmacy';
    case Completed = 'completed';

    /**
     * Active workflow stations (excluding terminal completed state).
     *
     * @return array<int, self>
     */
    public static function workflowStations(): array
    {
        return [
            self::Registration,
            self::Philhealth,
            self::Nurse,
            self::Doctor,
            self::Laboratory,
            self::Pharmacy,
        ];
    }

    public function label(): string
    {
        return match ($this) {
            self::Registration => 'Registration',
            self::Philhealth => 'PhilHealth / YAKAP',
            self::Nurse => 'Nurse Triage',
            self::Doctor => 'Doctor Consultation',
            self::Laboratory => 'Laboratory',
            self::Pharmacy => 'Pharmacy',
            self::Completed => 'Completed',
        };
    }

    public function deskLabel(): string
    {
        return match ($this) {
            self::Registration => 'Registration Window',
            self::Philhealth => 'PhilHealth / YAKAP Window',
            self::Nurse => 'Nurse Triage Station',
            self::Doctor => 'Doctor Consultation Room',
            self::Laboratory => 'Clinical Laboratory',
            self::Pharmacy => 'Main Pharmacy',
            self::Completed => 'Discharged / Completed',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Registration => 'bi-person-plus',
            self::Philhealth => 'bi-card-checklist',
            self::Nurse => 'bi-clipboard2-pulse',
            self::Doctor => 'bi-heart-pulse',
            self::Laboratory => 'bi-eyedropper',
            self::Pharmacy => 'bi-capsule',
            self::Completed => 'bi-check2-circle',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Registration => 'indigo',
            self::Philhealth => 'teal',
            self::Nurse => 'indigo',
            self::Doctor => 'teal',
            self::Laboratory => 'slate',
            self::Pharmacy => 'slate',
            self::Completed => 'neutral',
        };
    }

    public function nextStation(bool $needsLaboratory = false): self
    {
        return match ($this) {
            self::Registration => self::Philhealth,
            self::Philhealth => self::Nurse,
            self::Nurse => self::Doctor,
            self::Doctor => $needsLaboratory ? self::Laboratory : self::Pharmacy,
            self::Laboratory => self::Pharmacy,
            self::Pharmacy, self::Completed => self::Completed,
        };
    }
}
