<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAbacSettingsRequest;
use App\Services\AbacSettingsService;
use App\Services\AuditLogService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class AdminAbacSettingsController extends Controller
{
    public function __construct(
        private readonly AbacSettingsService $settingsService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function edit(): View
    {
        Gate::authorize('manage-users');

        return view('admin.abac-settings', [
            'settings' => $this->settingsService->current(),
        ]);
    }

    public function update(UpdateAbacSettingsRequest $request): RedirectResponse
    {
        Gate::authorize('manage-users');

        $validated = $request->validated();
        $setting = $this->settingsService->current();

        $setting->fill([
            'enforce_clinic_hours' => (bool) ($validated['enforce_clinic_hours'] ?? false),
            'allowed_start_hour' => (int) $validated['allowed_start_hour'],
            'allowed_end_hour' => (int) $validated['allowed_end_hour'],
            'enforce_duty_status' => (bool) ($validated['enforce_duty_status'] ?? false),
            'enforce_ip_restriction' => (bool) ($validated['enforce_ip_restriction'] ?? false),
            'allowed_terminal_ips' => ($validated['allowed_terminal_ips'] ?? null) ?: null,
            'deny_admin_clinical_details' => (bool) ($validated['deny_admin_clinical_details'] ?? false),
            'allow_doctor_continuity_of_care' => (bool) ($validated['allow_doctor_continuity_of_care'] ?? false),
            'updated_by' => $request->user()?->id,
        ]);

        $dirty = $setting->getDirty();
        $setting->save();

        $this->auditLogService->log(
            user: $request->user(),
            action: 'update_abac_settings',
            record: $setting,
            decision: 'allow',
            reason: 'Updated global ABAC policy settings.',
            changes: $dirty,
            recordTypeOverride: 'AbacSetting',
        );

        return redirect()
            ->route('admin.abac-settings.edit')
            ->with('toast', [
                'type' => 'success',
                'title' => 'ABAC Settings Saved',
                'message' => 'Policy rules updated and applied across all stations.',
            ]);
    }
}
