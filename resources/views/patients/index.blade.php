<x-layout title="Patient Directory" page-title="Registration — Patient Search &amp; Intake">
    <x-page-header
        title="Patient Search &amp; Registration"
        subtitle="Search dummy patients across Digos City barangays or create a new profile and open a visit to PhilHealth/YAKAP."
    >
        <x-slot:actions>
            <a href="{{ route('registration.queue-monitor') }}" class="btn btn-outline-primary">
                <i class="bi bi-broadcast me-1" aria-hidden="true"></i>
                Live Queue Monitor
            </a>
            <a href="{{ route('patients.create') }}" class="btn btn-primary">
                <i class="bi bi-person-plus me-1" aria-hidden="true"></i>
                Register New Patient
            </a>
        </x-slot:actions>
    </x-page-header>

    <x-data-table
        :columns="['Patient No.', 'Full Name', 'Sex / Age', 'Barangay', 'Contact (Encrypted)', 'Sensitivity', ['label' => 'Actions', 'class' => 'text-end']]"
        :rows="$patients"
        :search-action="route('patients.index')"
        :search-value="$search"
        search-placeholder="Search patient no., name, or barangay..."
    >
        @foreach ($patients as $patient)
            <tr>
                <td class="fw-semibold text-dark">{{ $patient->patient_no }}</td>
                <td class="fw-medium text-dark">{{ $patient->fullName() }}</td>
                <td>{{ ucfirst($patient->sex) }} &bull; {{ $patient->age() }} yrs</td>
                <td>{{ $patient->barangay }}</td>
                <td>{{ $patient->contact_no }}</td>
                <td>
                    <x-status-badge
                        :status="$patient->sensitivity === 'restricted' ? 'near-expiry' : 'completed'"
                        :label="ucfirst($patient->sensitivity)"
                        size="sm"
                    />
                </td>
                <td class="text-end">
                    <div class="d-inline-flex align-items-center gap-1">
                        <form method="POST" action="{{ route('visits.store') }}">
                            @csrf
                            <input type="hidden" name="patient_id" value="{{ $patient->id }}">
                            <input type="hidden" name="visit_type" value="outpatient">
                            <input type="hidden" name="sensitivity" value="{{ $patient->sensitivity }}">
                            <input type="hidden" name="advance_immediately" value="1">
                            <button type="submit" class="btn btn-sm btn-primary">
                                Open Visit
                            </button>
                        </form>
                        <a href="{{ route('patients.show', $patient) }}" class="btn btn-sm btn-outline-primary">
                            Profile
                        </a>
                    </div>
                </td>
            </tr>
        @endforeach
    </x-data-table>
</x-layout>
