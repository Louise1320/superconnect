<?php

namespace App\Services;

use App\Models\AbacSetting;
use Illuminate\Support\Facades\Schema;

class AbacSettingsService
{
    public function current(): AbacSetting
    {
        if (! Schema::hasTable('abac_settings')) {
            return $this->defaultsModel();
        }

        $setting = AbacSetting::query()->first();

        if ($setting instanceof AbacSetting) {
            return $setting;
        }

        return AbacSetting::query()->create($this->defaultAttributes());
    }

    /**
     * @return array<int, string>
     */
    public function allowedTerminalIps(): array
    {
        $setting = $this->current();

        if (! $setting->enforce_ip_restriction) {
            return [];
        }

        $raw = (string) ($setting->allowed_terminal_ips ?? '');
        if ($raw === '') {
            $configIps = config('superconnect.allowed_terminal_ips', []);

            return is_array($configIps) ? $configIps : [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultAttributes(): array
    {
        $configIps = config('superconnect.allowed_terminal_ips', []);

        return [
            'enforce_clinic_hours' => (bool) config('superconnect.clinic_hours.enforce', false),
            'allowed_start_hour' => (int) config('superconnect.clinic_hours.start_hour', 6),
            'allowed_end_hour' => (int) config('superconnect.clinic_hours.end_hour', 22),
            'enforce_duty_status' => true,
            'enforce_ip_restriction' => true,
            'allowed_terminal_ips' => is_array($configIps) && count($configIps) > 0
                ? implode(', ', $configIps)
                : null,
            'deny_admin_clinical_details' => true,
            'allow_doctor_continuity_of_care' => true,
        ];
    }

    private function defaultsModel(): AbacSetting
    {
        return new AbacSetting($this->defaultAttributes());
    }
}
