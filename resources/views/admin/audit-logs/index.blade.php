<x-layout title="Audit Logs" page-title="Security &amp; Clinical Audit Trail">
    <x-page-header
        title="Audit Logs"
        subtitle="Immutable trail of every record view, creation, update, station handoff, slip print, and ABAC access denial."
    />

    <x-card title="Filter Audit Trail" class="mb-4">
        <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="row g-3 align-items-end">
            <div class="col-12 col-md-3">
                <x-form-input
                    name="search"
                    label="Keyword / IP / Model"
                    :value="$search"
                    placeholder="Search action, model, IP..."
                />
            </div>
            <div class="col-6 col-md-2">
                <x-form-select
                    name="decision"
                    label="Decision"
                    placeholder="All"
                    :options="['allow' => 'Allow', 'deny' => 'Deny']"
                    :selected="$decisionFilter"
                />
            </div>
            <div class="col-6 col-md-2">
                <x-form-select
                    name="action"
                    label="Action"
                    placeholder="All Actions"
                    :options="$actions->mapWithKeys(fn ($a) => [$a => $a])->all()"
                    :selected="$actionFilter"
                />
            </div>
            <div class="col-12 col-md-2">
                <x-form-select
                    name="user_id"
                    label="Staff User"
                    placeholder="All Users"
                    :options="$users->mapWithKeys(fn ($u) => [(string) $u->id => $u->name])->all()"
                    :selected="$userFilter"
                />
            </div>
            <div class="col-6 col-md-1">
                <x-form-input name="date_from" type="date" label="From" :value="$dateFrom" />
            </div>
            <div class="col-6 col-md-2">
                <div class="d-flex gap-2 mb-3">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                    <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </div>
        </form>
    </x-card>

    <x-data-table
        :columns="['Timestamp', 'User', 'Station / IP', 'Action', 'Model', 'Decision', 'Details']"
        :rows="$logs"
        :searchable="false"
    >
        @foreach ($logs as $log)
            <tr>
                <td class="text-muted small">{{ $log->created_at->format('Y-m-d h:i:s A') }}</td>
                <td>
                    <div class="fw-medium text-dark">{{ $log->user?->name ?? ($log->details['user_name'] ?? 'System') }}</div>
                    <div class="text-muted small">{{ $log->user?->role ?? ($log->details['user_role'] ?? 'guest') }}</div>
                </td>
                <td class="small">
                    <div>{{ $log->details['station_at_event'] ?? '-' }}</div>
                    <div class="text-muted">{{ $log->ip }}</div>
                </td>
                <td><code>{{ $log->action }}</code></td>
                <td class="small">
                    <div>{{ $log->model ?? '-' }} @if($log->model_id) #{{ $log->model_id }} @endif</div>
                    @if (! empty($log->details['sensitivity']))
                        <span class="badge bg-light text-secondary border">{{ $log->details['sensitivity'] }}</span>
                    @endif
                </td>
                <td>
                    <x-status-badge
                        :status="$log->decision === 'allow' ? 'completed' : 'out-of-stock'"
                        :label="strtoupper($log->decision)"
                        size="sm"
                    />
                </td>
                <td class="small text-secondary">
                    <div>{{ $log->details['reason'] ?? '-' }}</div>
                    @if (! empty($log->details['changes']))
                        <div class="text-muted mt-1">
                            Fields: {{ implode(', ', array_keys($log->details['changes'])) }}
                        </div>
                    @endif
                </td>
            </tr>
        @endforeach
    </x-data-table>
</x-layout>
