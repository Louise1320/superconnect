<x-layout title="ABAC Policy Settings" page-title="ABAC Policy Settings">
    <x-page-header
        title="ABAC Policy Settings"
        subtitle="Configure environment, duty status, and clinical privacy enforcement evaluated by AbacService."
    />

    <div class="row g-4">
        <div class="col-12 col-lg-8">
            <x-card title="Active Policy Rules" subtitle="Changes take effect immediately across all Laravel Policies and ABAC middleware">
                <form method="POST" action="{{ route('admin.abac-settings.update') }}">
                    @csrf
                    @method('PATCH')

                    <div class="p-3 rounded-3 bg-light border mb-3">
                        <div class="form-check form-switch mb-2">
                            <input type="hidden" name="enforce_duty_status" value="0">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                role="switch"
                                name="enforce_duty_status"
                                value="1"
                                id="enforce-duty-status"
                                @checked($settings->enforce_duty_status)
                            >
                            <label class="form-check-label fw-semibold" for="enforce-duty-status">
                                Enforce On-Duty Status for Clinical Access
                            </label>
                        </div>
                        <div class="text-muted small">
                            When enabled, clinical staff marked <code>off_duty</code> are denied access to station queues, visits, prescriptions, and lab results.
                        </div>
                    </div>

                    <div class="p-3 rounded-3 bg-light border mb-3">
                        <div class="form-check form-switch mb-3">
                            <input type="hidden" name="enforce_clinic_hours" value="0">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                role="switch"
                                name="enforce_clinic_hours"
                                value="1"
                                id="enforce-clinic-hours"
                                @checked($settings->enforce_clinic_hours)
                            >
                            <label class="form-check-label fw-semibold" for="enforce-clinic-hours">
                                Enforce Allowed Clinic Operating Hours
                            </label>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <x-form-input
                                    name="allowed_start_hour"
                                    type="number"
                                    label="Opening Hour (0–23)"
                                    :value="$settings->allowed_start_hour"
                                    required
                                />
                            </div>
                            <div class="col-md-6">
                                <x-form-input
                                    name="allowed_end_hour"
                                    type="number"
                                    label="Closing Hour (1–24)"
                                    :value="$settings->allowed_end_hour"
                                    required
                                />
                            </div>
                        </div>
                    </div>

                    <div class="p-3 rounded-3 bg-light border mb-3">
                        <div class="form-check form-switch mb-2">
                            <input type="hidden" name="enforce_ip_restriction" value="0">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                role="switch"
                                name="enforce_ip_restriction"
                                value="1"
                                id="enforce-ip-restriction"
                                @checked($settings->enforce_ip_restriction)
                            >
                            <label class="form-check-label fw-semibold" for="enforce-ip-restriction">
                                Enforce Terminal IP Restrictions
                            </label>
                        </div>
                        <x-form-input
                            name="allowed_terminal_ips"
                            label="Global Allowed Terminal IPs (Optional)"
                            :value="$settings->allowed_terminal_ips"
                            placeholder="e.g. 127.0.0.1, 192.168.1.50"
                            hint="Leave blank to allow any IP unless restricted on an individual user account."
                        />
                    </div>

                    <div class="p-3 rounded-3 bg-light border mb-4">
                        <div class="form-check form-switch mb-2">
                            <input type="hidden" name="deny_admin_clinical_details" value="0">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                role="switch"
                                name="deny_admin_clinical_details"
                                value="1"
                                id="deny-admin-clinical"
                                @checked($settings->deny_admin_clinical_details)
                            >
                            <label class="form-check-label fw-semibold" for="deny-admin-clinical">
                                Hide Clinical Diagnosis &amp; Treatment Details from Administrators (Default)
                            </label>
                        </div>

                        <div class="form-check form-switch mt-3">
                            <input type="hidden" name="allow_doctor_continuity_of_care" value="0">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                role="switch"
                                name="allow_doctor_continuity_of_care"
                                value="1"
                                id="allow-doctor-continuity"
                                @checked($settings->allow_doctor_continuity_of_care)
                            >
                            <label class="form-check-label fw-semibold" for="allow-doctor-continuity">
                                Allow Doctors to View Patient's Completed Previous Visits (Continuity of Care)
                            </label>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-shield-check me-1" aria-hidden="true"></i>
                            Save ABAC Policy Settings
                        </button>
                    </div>
                </form>
            </x-card>
        </div>

        <div class="col-12 col-lg-4">
            <x-card title="Policy Summary" subtitle="Evaluated attributes">
                <ul class="list-unstyled small mb-0 d-grid gap-2">
                    <li><i class="bi bi-person-badge text-primary me-2"></i><strong>User:</strong> role, assigned_station, duty_status, is_active</li>
                    <li><i class="bi bi-file-earmark-lock text-primary me-2"></i><strong>Record:</strong> model type, sensitivity</li>
                    <li><i class="bi bi-arrow-left-right text-primary me-2"></i><strong>Visit:</strong> current_station, status</li>
                    <li><i class="bi bi-clock-history text-primary me-2"></i><strong>Environment:</strong> request hour, client IP</li>
                </ul>
            </x-card>
        </div>
    </div>
</x-layout>
