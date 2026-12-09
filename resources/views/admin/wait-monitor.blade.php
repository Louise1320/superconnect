<x-layout title="Wait-Time Monitor" page-title="Wait-Time Monitor">
    <div
        data-sc-poll-url="{{ route('poll.admin-wait-monitor', $stationFilter !== '' ? ['station' => $stationFilter] : []) }}"
        data-sc-poll-type="admin-wait"
        data-sc-poll-interval="5000"
    >
        <x-page-header title="Station Wait-Time Monitor">
            <x-slot:actions>
                <span class="sc-poll-badge" data-sc-polled-at>
                    <i class="bi bi-arrow-repeat" aria-hidden="true"></i>
                    Live &bull; 5s
                </span>

                <form method="GET" action="{{ route('admin.wait-monitor.index') }}" class="d-flex align-items-center gap-2">
                    <select name="station" class="form-select form-select-sm" aria-label="Filter by station">
                        <option value="">All Stations</option>
                        @foreach ($workflowStations as $ws)
                            <option value="{{ $ws->value }}" @selected($stationFilter === $ws->value)>
                                {{ $ws->label() }}
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
                </form>
            </x-slot:actions>
        </x-page-header>

        <div class="row g-3 mb-4">
            <div class="col-6 col-xl-3" data-sc-wait-kpi="active_visits">
                <x-stat-card icon="bi-people" :value="(string) $kpis['active_visits']" label="Active Visits" variant="primary" />
            </div>
            <div class="col-6 col-xl-3" data-sc-wait-kpi="longest_wait">
                <x-stat-card icon="bi-hourglass-top" :value="$kpis['longest_wait']" label="Longest Wait" variant="warning" />
            </div>
            <div class="col-6 col-xl-3" data-sc-wait-kpi="over_30m">
                <x-stat-card icon="bi-exclamation-circle" :value="(string) $kpis['over_30m']" label="Waiting 30m+" variant="danger" />
            </div>
            <div class="col-6 col-xl-3" data-sc-wait-kpi="avg_station_wait">
                <x-stat-card icon="bi-stopwatch" :value="$kpis['avg_station_wait']" label="Avg Current Wait" variant="info" />
            </div>
        </div>

        <x-card title="Current Station Wait Times" class="mb-4">
            <div class="table-responsive">
                <table class="table sc-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Visit #</th>
                            <th>Patient Code</th>
                            <th>Current Station</th>
                            <th>Status</th>
                            <th>Entered Station</th>
                            <th>Station Wait</th>
                            <th>Total Wait</th>
                            <th>Completed Stations</th>
                        </tr>
                    </thead>
                    <tbody data-sc-wait-tbody>
                        @forelse ($activeVisits as $row)
                            <tr>
                                <td class="fw-semibold text-dark">{{ $row['visit_no'] }}</td>
                                <td class="text-muted">{{ $row['patient_no'] }}</td>
                                <td>
                                    <x-station-badge :station="$row['station_label']" :variant="$row['station_variant']" />
                                </td>
                                <td>
                                    <x-status-badge :status="$row['status']" :label="$row['status_label']" size="sm" />
                                </td>
                                <td class="text-muted small">{{ $row['entered_at'] }}</td>
                                <td>
                                    <span class="fw-semibold {{ $row['is_delayed'] ? 'text-danger' : 'text-dark' }}">
                                        {{ $row['station_wait_label'] }}
                                    </span>
                                </td>
                                <td class="text-muted small">{{ $row['total_wait_label'] }}</td>
                                <td class="small">
                                    @if (count($row['completed_steps']) === 0)
                                        <span class="text-muted">-</span>
                                    @else
                                        <div class="d-flex flex-wrap gap-1">
                                            @foreach ($row['completed_steps'] as $stepLabel)
                                                <span class="badge bg-light text-dark border">{{ $stepLabel }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8">
                                    <div class="sc-table-empty">
                                        <div class="sc-table-empty-icon">
                                            <i class="bi bi-check2-circle" aria-hidden="true"></i>
                                        </div>
                                        <div class="fw-semibold text-dark mb-1">No active visits waiting</div>
                                        <div class="text-muted small">Updates automatically every 5 seconds.</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        <x-card title="Recent Station Turnarounds">
            <div class="table-responsive">
                <table class="table sc-table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Visit #</th>
                            <th>Station</th>
                            <th>Entered</th>
                            <th>Forwarded</th>
                            <th class="text-end">Waited Before Next Station</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentTurnarounds as $item)
                            <tr>
                                <td class="fw-medium text-dark">{{ $item['visit_no'] }}</td>
                                <td>
                                    <x-station-badge :station="$item['station_label']" :variant="$item['station_variant']" />
                                </td>
                                <td class="text-muted small">{{ $item['received_at'] }}</td>
                                <td class="text-muted small">{{ $item['completed_at'] }}</td>
                                <td class="text-end fw-semibold text-dark">{{ $item['duration_label'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted small py-3">
                                    No completed station transitions recorded yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</x-layout>
