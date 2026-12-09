<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Registration = 'registration';
    case Philhealth = 'philhealth';
    case Nurse = 'nurse';
    case Doctor = 'doctor';
    case Laboratory = 'laboratory';
    case Pharmacy = 'pharmacy';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'System Administrator',
            self::Registration => 'Registration Staff',
            self::Philhealth => 'PhilHealth / YAKAP Officer',
            self::Nurse => 'Triage Nurse',
            self::Doctor => 'Physician / Doctor',
            self::Laboratory => 'Medical Technologist',
            self::Pharmacy => 'Pharmacist',
        };
    }

    public function station(): ?Station
    {
        return match ($this) {
            self::Admin => null,
            self::Registration => Station::Registration,
            self::Philhealth => Station::Philhealth,
            self::Nurse => Station::Nurse,
            self::Doctor => Station::Doctor,
            self::Laboratory => Station::Laboratory,
            self::Pharmacy => Station::Pharmacy,
        };
    }

    public function defaultStation(): string
    {
        return $this->station()?->deskLabel() ?? 'Admin Office';
    }

    public function icon(): string
    {
        return $this->station()?->icon() ?? 'bi-shield-check';
    }

    public function stationVariant(): string
    {
        return $this->station()?->badgeVariant() ?? 'teal';
    }

    public function dashboardRouteName(): string
    {
        return match ($this) {
            self::Admin => 'admin.dashboard',
            self::Registration => 'registration.dashboard',
            self::Philhealth => 'philhealth.dashboard',
            self::Nurse => 'nurse.dashboard',
            self::Doctor => 'doctor.dashboard',
            self::Laboratory => 'laboratory.dashboard',
            self::Pharmacy => 'pharmacy.dashboard',
        };
    }

    /**
     * Sample placeholder dashboard stat cards for each role (used in /design-preview).
     *
     * @return array<int, array{icon: string, value: string, label: string, variant: string, trend?: string, trendType?: string}>
     */
    public function sampleStats(): array
    {
        return match ($this) {
            self::Admin => [
                ['icon' => 'bi-people', 'value' => '148', 'label' => 'Total Visits Today', 'variant' => 'primary', 'trend' => '+14% vs yesterday', 'trendType' => 'up'],
                ['icon' => 'bi-person-check', 'value' => '12', 'label' => 'Staff On Duty', 'variant' => 'success', 'trend' => '6 active stations', 'trendType' => 'neutral'],
                ['icon' => 'bi-exclamation-triangle', 'value' => '5', 'label' => 'Pharmacy Alerts', 'variant' => 'warning', 'trend' => 'Stock & expiry', 'trendType' => 'down'],
                ['icon' => 'bi-shield-lock', 'value' => '312', 'label' => 'Audit Events', 'variant' => 'info', 'trend' => 'All access logged', 'trendType' => 'neutral'],
            ],
            self::Registration => [
                ['icon' => 'bi-person-plus', 'value' => '38', 'label' => 'Registered Today', 'variant' => 'primary', 'trend' => 'Walk-in & follow-up', 'trendType' => 'up'],
                ['icon' => 'bi-hourglass-split', 'value' => '6', 'label' => 'Waiting at Window', 'variant' => 'warning', 'trend' => 'Avg. 4m intake', 'trendType' => 'neutral'],
                ['icon' => 'bi-arrow-right-circle', 'value' => '32', 'label' => 'Sent to PhilHealth', 'variant' => 'success', 'trend' => 'Queued smoothly', 'trendType' => 'up'],
                ['icon' => 'bi-printer', 'value' => '38', 'label' => 'Queue Slips Issued', 'variant' => 'info', 'trend' => 'System slips', 'trendType' => 'neutral'],
            ],
            self::Philhealth => [
                ['icon' => 'bi-card-checklist', 'value' => '9', 'label' => 'Pending Verification', 'variant' => 'warning', 'trend' => 'YAKAP & Member', 'trendType' => 'neutral'],
                ['icon' => 'bi-shield-check', 'value' => '24', 'label' => 'YAKAP Recorded', 'variant' => 'success', 'trend' => 'Internal log only', 'trendType' => 'up'],
                ['icon' => 'bi-person-vcard', 'value' => '7', 'label' => 'Non-Member / Indigent', 'variant' => 'info', 'trend' => 'Routed to Nurse', 'trendType' => 'neutral'],
                ['icon' => 'bi-printer', 'value' => '31', 'label' => 'Activity Slips', 'variant' => 'primary', 'trend' => 'System copies', 'trendType' => 'up'],
            ],
            self::Nurse => [
                ['icon' => 'bi-hourglass-split', 'value' => '11', 'label' => 'Waiting for Vitals', 'variant' => 'warning', 'trend' => 'From PhilHealth', 'trendType' => 'neutral'],
                ['icon' => 'bi-clipboard2-pulse', 'value' => '3', 'label' => 'Triage In Progress', 'variant' => 'info', 'trend' => 'BP, Temp, SpO2', 'trendType' => 'neutral'],
                ['icon' => 'bi-check2-circle', 'value' => '29', 'label' => 'Forwarded to Doctor', 'variant' => 'success', 'trend' => 'Vitals recorded', 'trendType' => 'up'],
                ['icon' => 'bi-exclamation-diamond', 'value' => '2', 'label' => 'Priority Cases', 'variant' => 'danger', 'trend' => 'Flagged triage', 'trendType' => 'down'],
            ],
            self::Doctor => [
                ['icon' => 'bi-person-lines-fill', 'value' => '8', 'label' => 'Waiting Consultation', 'variant' => 'warning', 'trend' => 'Vitals ready', 'trendType' => 'neutral'],
                ['icon' => 'bi-heart-pulse', 'value' => '2', 'label' => 'In Consultation', 'variant' => 'info', 'trend' => 'Encrypted notes', 'trendType' => 'neutral'],
                ['icon' => 'bi-eyedropper', 'value' => '5', 'label' => 'Referred to Lab', 'variant' => 'purple', 'trend' => 'CBC / Urinalysis', 'trendType' => 'neutral'],
                ['icon' => 'bi-file-medical', 'value' => '22', 'label' => 'Sent to Pharmacy', 'variant' => 'success', 'trend' => 'Rx issued', 'trendType' => 'up'],
            ],
            self::Laboratory => [
                ['icon' => 'bi-eyedropper', 'value' => '5', 'label' => 'Pending Specimens', 'variant' => 'warning', 'trend' => 'Doctor ordered', 'trendType' => 'neutral'],
                ['icon' => 'bi-activity', 'value' => '2', 'label' => 'Processing Tests', 'variant' => 'info', 'trend' => 'CBC & FBS', 'trendType' => 'neutral'],
                ['icon' => 'bi-check-circle', 'value' => '18', 'label' => 'Results Encoded', 'variant' => 'success', 'trend' => 'Encrypted results', 'trendType' => 'up'],
                ['icon' => 'bi-printer', 'value' => '18', 'label' => 'Lab Slips Ready', 'variant' => 'primary', 'trend' => 'Routed to Pharmacy', 'trendType' => 'neutral'],
            ],
            self::Pharmacy => [
                ['icon' => 'bi-capsule', 'value' => '7', 'label' => 'Pending Dispense', 'variant' => 'info', 'trend' => 'Active Rx queue', 'trendType' => 'neutral'],
                ['icon' => 'bi-box-seam', 'value' => '4', 'label' => 'Low Stock Items', 'variant' => 'warning', 'trend' => 'Below reorder', 'trendType' => 'down'],
                ['icon' => 'bi-x-octagon', 'value' => '1', 'label' => 'Out of Stock', 'variant' => 'danger', 'trend' => 'Restock needed', 'trendType' => 'down'],
                ['icon' => 'bi-calendar-event', 'value' => '3', 'label' => 'Near Expiry (30d)', 'variant' => 'purple', 'trend' => 'Batch check', 'trendType' => 'neutral'],
            ],
        };
    }
}
