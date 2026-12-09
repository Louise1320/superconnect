<x-layout title="New Patient Intake" page-title="Register New Patient">
    <x-page-header
        title="Patient Registration"
        subtitle="Creates an encrypted dummy patient record and optionally queues a shared Visit to PhilHealth / YAKAP."
    >
        <x-slot:actions>
            <a href="{{ route('patients.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
                Back to Directory
            </a>
        </x-slot:actions>
    </x-page-header>

    <x-card title="Demographics &amp; Contact Information" subtitle="Sensitive fields (contact_no, address, philhealth_pin) use Laravel encrypted casts.">
        <form method="POST" action="{{ route('patients.store') }}">
            @csrf

            <div class="row">
                <div class="col-md-6">
                    <x-form-input name="first_name" label="First Name" required />
                </div>
                <div class="col-md-6">
                    <x-form-input name="last_name" label="Last Name" required />
                </div>
            </div>

            <div class="row">
                <div class="col-md-4">
                    <x-form-input name="birthdate" type="date" label="Birthdate" required />
                </div>
                <div class="col-md-4">
                    <x-form-select
                        name="sex"
                        label="Sex"
                        :options="['female' => 'Female', 'male' => 'Male', 'other' => 'Other']"
                        placeholder="Select sex..."
                        required
                    />
                </div>
                <div class="col-md-4">
                    <x-form-input name="contact_no" label="Contact No." icon="bi-telephone" placeholder="0917-000-0000" required />
                </div>
            </div>

            <div class="row">
                <div class="col-md-5">
                    <x-form-select
                        name="barangay"
                        label="Barangay (Digos City)"
                        placeholder="Select Digos City barangay..."
                        :options="\App\Support\DigosBarangays::options()"
                        required
                    />
                </div>
                <div class="col-md-7">
                    <x-form-input name="address" label="Street / Purok Address" icon="bi-geo-alt" placeholder="Purok 2, Digos City, Davao del Sur" required />
                </div>
            </div>

            <div class="row">
                <div class="col-md-4">
                    <x-form-input name="philhealth_pin" label="PhilHealth PIN (Optional)" icon="bi-card-checklist" placeholder="00-000000000-0" />
                </div>
                <div class="col-md-4">
                    <x-form-select
                        name="visit_type"
                        label="Initial Visit Type"
                        :options="[
                            'outpatient' => 'Outpatient Consultation',
                            'yakap' => 'PhilHealth YAKAP Encounter',
                            'follow_up' => 'Follow-up Checkup',
                            'emergency' => 'Priority / Urgent Care',
                        ]"
                        selected="outpatient"
                    />
                </div>
                <div class="col-md-4">
                    <x-form-select
                        name="sensitivity"
                        label="Record Sensitivity"
                        :options="[
                            'standard' => 'Standard Clinical',
                            'restricted' => 'Restricted / Confidential',
                        ]"
                        selected="standard"
                    />
                </div>
            </div>

            <div class="form-check mb-4">
                <input type="hidden" name="create_visit" value="0">
                <input class="form-check-input" type="checkbox" name="create_visit" value="1" id="create-visit" checked>
                <label class="form-check-label fw-medium" for="create-visit">
                    Immediately create today's Visit and forward to PhilHealth / YAKAP window
                </label>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('patients.index') }}" class="btn btn-light border">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg me-1" aria-hidden="true"></i>
                    Save Patient Record
                </button>
            </div>
        </form>
    </x-card>
</x-layout>
