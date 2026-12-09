<x-layout title="Live Queue Monitor" page-title="Registration Live Queue Monitor">
    <div
        data-sc-poll-url="{{ route('poll.registration-queue-monitor') }}"
        data-sc-poll-type="queue-monitor"
        data-sc-poll-interval="5000"
    >
        <x-page-header
            title="Live Queue Monitor"
            subtitle="Tracks every active patient across clinic stations. Auto-refreshes every 5 seconds without page reload."
        >
            <x-slot:actions>
                <span class="sc-poll-badge" data-sc-polled-at>
                    <i class="bi bi-broadcast" aria-hidden="true"></i>
                    Auto-refresh (5s)
                </span>
                <a href="{{ route('patients.index') }}" class="btn btn-outline-primary">
                    <i class="bi bi-search me-1" aria-hidden="true"></i>
                    Search / Open Visit
                </a>
                <a href="{{ route('patients.create') }}" class="btn btn-primary">
                    <i class="bi bi-person-plus me-1" aria-hidden="true"></i>
                    New Patient
                </a>
            </x-slot:actions>
        </x-page-header>

        <div class="row g-3 mb-4">
            @foreach ($workflowStations as $st)
                <div class="col-6 col-md-4 col-xl-2">
                    <x-stat-card
                        :icon="$st->icon()"
                        :value="(string) ($stationCounts[$st->value] ?? 0)"
                        :label="$st->label()"
                        variant="primary"
                        data-sc-monitor-station="{{ $st->value }}"
                    />
                </div>
            @endforeach
        </div>

        <x-card
            title="Active Patients in Clinic"
            subtitle="Total active: {{ $visits->count() }} • Operational queue view only (no clinical notes displayed)"
        >
            <x-slot:actions>
                <span class="badge bg-light text-dark border">
                    Active: <strong data-sc-monitor-active-count>{{ $visits->count() }}</strong>
                </span>
            </x-slot:actions>

            <div class="table-responsive">
                <table class="table sc-table align-middle">
                    <thead>
                        <tr>
                            <th>Visit No.</th>
                            <th>Patient</th>
                            <th>Barangay</th>
                            <th>Current Station</th>
                            <th>Status</th>
                            <th>Waiting Time</th>
                            <th>Started</th>
                        </tr>
                    </thead>
                    <tbody data-sc-monitor-tbody>
                        @forelse ($visits as $row)
                            <tr>
                                <td class="fw-semibold text-dark">{{ $row['visit_no'] }}</td>
                                <td>
                                    <div class="fw-medium text-dark">{{ $row['patient_name'] }}</div>
                                    <div class="text-muted small">{{ $row['patient_no'] }}</div>
                                </td>
                                <td>{{ $row['barangay'] }}</td>
                                <td>
                                    <x-station-badge :station="$row['station_label']" :variant="$row['station_variant']" />
                                </td>
                                <td>
                                    <x-status-badge :status="$row['status']" :label="$row['status_label']" />
                                </td>
                                <td class="fw-semibold text-dark">{{ $row['waiting_time'] }}</td>
                                <td class="text-muted">{{ $row['started_at'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <div class="sc-table-empty">
                                        <div class="sc-table-empty-icon">
                                            <i class="bi bi-inbox" aria-hidden="true"></i>
                                        </div>
                                        <div class="fw-semibold text-dark mb-1">No active visits in queue</div>
                                        <div class="text-muted small">Open a new visit from Registration to begin tracking.</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</x-layout>
