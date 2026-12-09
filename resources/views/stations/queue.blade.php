<x-layout title="My Queue — {{ $station->label() }}" page-title="My Queue — {{ $station->label() }}">
    <div
        data-sc-poll-url="{{ route('poll.station-queue') }}"
        data-sc-poll-type="station"
        data-sc-poll-interval="{{ config('superconnect.polling_interval_ms', 7000) }}"
    >
        <x-page-header
            title="My Queue — {{ $station->label() }}"
        >
            <x-slot:actions>
                <span class="sc-poll-badge" data-sc-polled-at>
                    <i class="bi bi-arrow-repeat" aria-hidden="true"></i>
                    Live &bull; 7s
                </span>
                @if ($station === \App\Enums\Station::Registration)
                    <button
                        type="button"
                        class="btn btn-outline-primary"
                        data-bs-toggle="modal"
                        data-bs-target="#new-visit-modal"
                    >
                        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>
                        Queue Existing Patient
                    </button>
                    <a href="{{ route('patients.create') }}" class="btn btn-primary">
                        <i class="bi bi-person-plus me-1" aria-hidden="true"></i>
                        New Patient Intake
                    </a>
                @endif
            </x-slot:actions>
        </x-page-header>

        <x-data-table
            :columns="['Visit #', 'Patient', 'Visit Type', 'Status', 'Started', ['label' => 'Actions', 'class' => 'text-end']]"
            :rows="$visits"
            :search-action="route('station.queue')"
            :search-value="$search"
            :tbody-poll="true"
            search-placeholder="Search visit #, patient no, barangay, or name..."
            empty-icon="{{ $station->icon() }}"
            empty-title="No visits waiting"
            empty-message="Incoming visits appear automatically."
        >
            <x-slot:filters>
                <span class="text-muted small">
                    Waiting: <strong data-sc-station-count="waiting">{{ $visits->where('status', 'waiting')->count() }}</strong>
                    &bull;
                    In Progress: <strong data-sc-station-count="in_progress">{{ $visits->where('status', 'in_progress')->count() }}</strong>
                </span>
            </x-slot:filters>

            @foreach ($visits as $visit)
                <tr>
                    <td class="fw-semibold text-dark">{{ $visit->visit_no }}</td>
                    <td>
                        <div class="fw-medium text-dark">{{ $visit->patient?->fullName() }}</div>
                        <div class="text-muted small">{{ $visit->patient?->patient_no }} &bull; {{ $visit->patient?->barangay }}</div>
                    </td>
                    <td>{{ ucfirst(str_replace('_', ' ', $visit->visit_type)) }}</td>
                    <td><x-status-badge :status="$visit->status" /></td>
                    <td class="text-muted">{{ $visit->queue_started_at?->format('h:i A') ?? '-' }}</td>
                    <td class="text-end">
                        <a href="{{ route('visits.show', $visit) }}" class="btn btn-sm btn-primary">
                            Open Record
                        </a>
                        <a href="{{ route('visits.slip', $visit) }}" class="btn btn-sm btn-outline-secondary">
                            Slip
                        </a>
                    </td>
                </tr>
            @endforeach
        </x-data-table>
    </div>

    @if ($station === \App\Enums\Station::Registration)
        @push('modals')
            <x-modal id="new-visit-modal" title="Create Visit for Registered Patient" subtitle="Starts a shared Visit record and routes it to PhilHealth / YAKAP">
                <form method="POST" action="{{ route('visits.store') }}">
                    @csrf

                    <x-form-select
                        name="patient_id"
                        label="Patient"
                        placeholder="Select registered patient..."
                        :options="$patientsForRegistration->mapWithKeys(fn ($p) => [$p->id => $p->patient_no . ' — ' . $p->fullName() . ' (' . $p->barangay . ')'])->all()"
                        required
                    />

                    <x-form-select
                        name="visit_type"
                        label="Visit Type"
                        :options="[
                            'outpatient' => 'Outpatient Consultation',
                            'yakap' => 'PhilHealth YAKAP Encounter',
                            'follow_up' => 'Follow-up Checkup',
                            'emergency' => 'Priority / Urgent Care',
                        ]"
                        selected="outpatient"
                        required
                    />

                    <x-form-select
                        name="sensitivity"
                        label="Record Sensitivity (ABAC)"
                        :options="[
                            'standard' => 'Standard Clinical',
                            'restricted' => 'Restricted / Confidential',
                        ]"
                        selected="standard"
                    />

                    <div class="form-check mb-3">
                        <input type="hidden" name="advance_immediately" value="0">
                        <input class="form-check-input" type="checkbox" name="advance_immediately" value="1" id="advance-immediately" checked>
                        <label class="form-check-label" for="advance-immediately">
                            Immediately forward to PhilHealth / YAKAP window
                        </label>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create Visit &amp; Print Slip</button>
                    </div>
                </form>
            </x-modal>
        @endpush
    @endif
</x-layout>
