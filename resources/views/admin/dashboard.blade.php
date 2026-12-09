<x-layout title="Overview" page-title="Overview">
    <div
        data-sc-poll-url="{{ route('poll.admin-metrics') }}"
        data-sc-poll-type="admin"
        data-sc-poll-interval="{{ config('superconnect.polling_interval_ms', 7000) }}"
    >
        <x-page-header title="Clinic Overview">
            <x-slot:actions>
                <span class="sc-poll-badge" data-sc-polled-at>
                    <i class="bi bi-arrow-repeat" aria-hidden="true"></i>
                    Live &bull; 7s
                </span>
                <a href="{{ route('analytics.index') }}" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-bar-chart-line me-1" aria-hidden="true"></i>
                    Full Analytics
                </a>
            </x-slot:actions>
        </x-page-header>

        <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-xl-3" data-sc-kpi="total_visits">
                <x-stat-card
                    icon="bi-people"
                    :value="(string) $totalVisits"
                    label="Total Visits"
                    variant="primary"
                />
            </div>
            <div class="col-12 col-sm-6 col-xl-3" data-sc-kpi="active_staff">
                <x-stat-card
                    icon="bi-person-check"
                    :value="(string) $activeStaffCount"
                    label="Staff On Duty"
                    variant="success"
                />
            </div>
            <div class="col-12 col-sm-6 col-xl-3" data-sc-kpi="inventory_alerts">
                <x-stat-card
                    icon="bi-exclamation-triangle"
                    :value="(string) $inventoryAlertsCount"
                    label="Stock Alerts"
                    variant="warning"
                />
            </div>
            <div class="col-12 col-sm-6 col-xl-3" data-sc-kpi="audit_today">
                <x-stat-card
                    icon="bi-shield-lock"
                    :value="(string) $auditCountToday"
                    label="Audit Events Today"
                    variant="info"
                />
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-12 col-lg-8">
                <x-card title="Visits by Station">
                    <div class="sc-chart-wrap">
                        <canvas
                            id="admin-stations-chart"
                            data-sc-chart="bar"
                            data-sc-chart-key="stations"
                            data-sc-labels="{{ json_encode($stationLabels) }}"
                            data-sc-values="{{ json_encode($stationValues) }}"
                        ></canvas>
                    </div>
                </x-card>
            </div>
            <div class="col-12 col-lg-4">
                <x-card title="Visit Status">
                    <div class="sc-chart-wrap">
                        <canvas
                            id="admin-status-chart"
                            data-sc-chart="doughnut"
                            data-sc-chart-key="statuses"
                            data-sc-labels="{{ json_encode($statusLabels) }}"
                            data-sc-values="{{ json_encode($statusValues) }}"
                        ></canvas>
                    </div>
                </x-card>
            </div>
        </div>

        <x-data-table
            :columns="['Time', 'Staff', 'Role', 'Action', 'Record', 'Decision']"
            :rows="$recentAuditLogs"
            :searchable="false"
            empty-title="No audit events"
            empty-message="Recent system activity appears here."
        >
            <x-slot:toolbarActions>
                <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-sm btn-outline-primary">
                    View All
                </a>
            </x-slot:toolbarActions>

            @foreach ($recentAuditLogs as $log)
                <tr>
                    <td class="text-muted small">{{ $log->created_at->format('M d, h:i A') }}</td>
                    <td class="fw-medium text-dark">{{ $log->user?->name ?? ($log->details['user_name'] ?? 'System') }}</td>
                    <td class="text-muted small">{{ ucfirst($log->user?->role ?? ($log->details['user_role'] ?? 'guest')) }}</td>
                    <td><code>{{ $log->action }}</code></td>
                    <td class="text-muted">{{ $log->model ?? '-' }}</td>
                    <td>
                        <x-status-badge
                            :status="$log->decision === 'allow' ? 'completed' : 'out-of-stock'"
                            :label="strtoupper($log->decision)"
                            size="sm"
                        />
                    </td>
                </tr>
            @endforeach
        </x-data-table>
    </div>
</x-layout>
