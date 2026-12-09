<x-layout title="Dashboard" page-title="{{ $station->label() }}">
    <div
        data-sc-poll-url="{{ $isOnDuty ? route('poll.station-queue') : '' }}"
        data-sc-poll-type="station"
        data-sc-poll-interval="{{ config('superconnect.polling_interval_ms', 7000) }}"
    >
        <x-page-header title="Welcome, {{ auth()->user()->name }}">
            <x-slot:actions>
                @if ($isOnDuty)
                    <span class="sc-poll-badge" data-sc-polled-at>
                        <i class="bi bi-arrow-repeat" aria-hidden="true"></i>
                        Live &bull; 7s
                    </span>
                @endif
                <a href="{{ route('station.queue') }}" class="btn btn-primary btn-sm">
                    <i class="bi {{ $station->icon() }} me-1" aria-hidden="true"></i>
                    My Queue
                </a>
                @if ($station === \App\Enums\Station::Doctor)
                    <a href="{{ route('analytics.index') }}" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-bar-chart-line me-1" aria-hidden="true"></i>
                        Analytics
                    </a>
                @endif
                @if ($station === \App\Enums\Station::Registration)
                    <a href="{{ route('registration.queue-monitor') }}" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-broadcast me-1" aria-hidden="true"></i>
                        Queue Monitor
                    </a>
                    <a href="{{ route('patients.create') }}" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-person-plus me-1" aria-hidden="true"></i>
                        Register Patient
                    </a>
                @endif
            </x-slot:actions>
        </x-page-header>

        @if (! $isOnDuty)
            <x-alert type="warning" title="Off Duty" class="mb-4" :dismissible="false">
                Switch to <strong>On Duty</strong> in the top bar to open patient records.
            </x-alert>
        @endif

        <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-xl-4">
                <x-stat-card
                    icon="bi-hourglass-split"
                    :value="(string) $waitingCount"
                    label="Waiting"
                    variant="warning"
                />
            </div>
            <div class="col-12 col-sm-6 col-xl-4">
                <x-stat-card
                    icon="{{ $station->icon() }}"
                    :value="(string) $inProgressCount"
                    label="In Progress"
                    variant="info"
                />
            </div>
            <div class="col-12 col-sm-6 col-xl-4">
                <x-stat-card
                    icon="bi-check2-circle"
                    :value="(string) $completedTodayCount"
                    label="Completed Today"
                    variant="success"
                />
            </div>
        </div>

        <x-card title="{{ $station->label() }} Queue">
            <x-slot:actions>
                <a href="{{ route('station.queue') }}" class="btn btn-sm btn-outline-primary">
                    View All
                </a>
            </x-slot:actions>

            <div class="table-responsive">
                <table class="table sc-table align-middle">
                    <thead>
                        <tr>
                            <th>Visit #</th>
                            <th>Patient</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Time</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody data-sc-poll-tbody>
                        @forelse ($stationVisits as $visit)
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
                                        Open
                                    </a>
                                    <a href="{{ route('visits.slip', $visit) }}" class="btn btn-sm btn-outline-secondary">
                                        Slip
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="sc-table-empty">
                                        <div class="sc-table-empty-icon">
                                            <i class="bi bi-inbox" aria-hidden="true"></i>
                                        </div>
                                        <div class="fw-semibold text-dark mb-1">
                                            {{ $isOnDuty ? 'No visits waiting' : 'Queue hidden while Off Duty' }}
                                        </div>
                                        <div class="text-muted small">
                                            {{ $isOnDuty ? 'Auto-refreshes every 7 seconds.' : 'Toggle On Duty above to view.' }}
                                        </div>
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
