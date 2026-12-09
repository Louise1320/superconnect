<x-layout title="{{ $patient->fullName() }}" page-title="Patient Profile">
    <x-page-header
        title="{{ $patient->fullName() }}"
        subtitle="Patient No: {{ $patient->patient_no }} • {{ ucfirst($patient->sex) }}, {{ $patient->age() }} yrs • Brgy. {{ $patient->barangay }}"
    >
        <x-slot:actions>
            <a href="{{ route('patients.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
                Directory
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4">
        <div class="col-12 col-lg-5">
            <x-card title="Encrypted Patient Details" subtitle="Decrypted only for authorized ABAC session">
                <dl class="row mb-0 small">
                    <dt class="col-sm-5 text-muted">Patient No.</dt>
                    <dd class="col-sm-7 fw-semibold">{{ $patient->patient_no }}</dd>

                    <dt class="col-sm-5 text-muted">Birthdate</dt>
                    <dd class="col-sm-7">{{ $patient->birthdate->format('M d, Y') }}</dd>

                    <dt class="col-sm-5 text-muted">Barangay</dt>
                    <dd class="col-sm-7">{{ $patient->barangay }}</dd>

                    <dt class="col-sm-5 text-muted">Contact No.</dt>
                    <dd class="col-sm-7">{{ $patient->contact_no }}</dd>

                    <dt class="col-sm-5 text-muted">Address</dt>
                    <dd class="col-sm-7">{{ $patient->address }}</dd>

                    <dt class="col-sm-5 text-muted">PhilHealth PIN</dt>
                    <dd class="col-sm-7">{{ $patient->philhealth_pin ?: 'Not provided' }}</dd>

                    <dt class="col-sm-5 text-muted">Sensitivity</dt>
                    <dd class="col-sm-7">{{ ucfirst($patient->sensitivity) }}</dd>
                </dl>
            </x-card>
        </div>

        <div class="col-12 col-lg-7">
            <x-card title="Queue New Visit" subtitle="Creates a shared Visit record starting at PhilHealth / YAKAP window" class="mb-4">
                <form method="POST" action="{{ route('visits.store') }}" class="row g-3 align-items-end">
                    @csrf
                    <input type="hidden" name="patient_id" value="{{ $patient->id }}">
                    <input type="hidden" name="advance_immediately" value="1">

                    <div class="col-md-5">
                        <x-form-select
                            name="visit_type"
                            label="Visit Type"
                            :options="[
                                'outpatient' => 'Outpatient Consultation',
                                'yakap' => 'PhilHealth YAKAP',
                                'follow_up' => 'Follow-up Checkup',
                                'emergency' => 'Priority / Urgent',
                            ]"
                            selected="outpatient"
                        />
                    </div>
                    <div class="col-md-4">
                        <x-form-select
                            name="sensitivity"
                            label="Sensitivity"
                            :options="['standard' => 'Standard', 'restricted' => 'Restricted']"
                            :selected="$patient->sensitivity"
                        />
                    </div>
                    <div class="col-md-3 mb-3">
                        <button type="submit" class="btn btn-primary w-100">Queue Visit</button>
                    </div>
                </form>
            </x-card>

            <x-data-table
                :columns="['Visit No.', 'Current Station', 'Status', 'Date', ['label' => 'Slip', 'class' => 'text-end']]"
                :rows="$patient->visits"
                :searchable="false"
                empty-title="No visits recorded"
                empty-message="Use the form above to queue this patient for a clinic visit."
            >
                @foreach ($patient->visits as $visit)
                    <tr>
                        <td class="fw-semibold text-dark">{{ $visit->visit_no }}</td>
                        <td><x-station-badge :station="$visit->currentStationEnum()->label()" :variant="$visit->currentStationEnum()->badgeVariant()" /></td>
                        <td><x-status-badge :status="$visit->status" /></td>
                        <td class="text-muted small">{{ $visit->visit_date->format('M d, Y') }}</td>
                        <td class="text-end">
                            <a href="{{ route('visits.slip', $visit) }}" class="btn btn-sm btn-outline-secondary">Slip</a>
                        </td>
                    </tr>
                @endforeach
            </x-data-table>
        </div>
    </div>
</x-layout>
