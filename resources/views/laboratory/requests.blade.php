<x-layout title="Laboratory Requests" page-title="Laboratory Requests (Onsite &amp; External)">
    <x-page-header title="Laboratory Requests">
        <x-slot:actions>
            <a href="{{ route('station.queue') }}" class="btn btn-outline-primary">
                <i class="bi bi-list-ol me-1" aria-hidden="true"></i>
                Visit Queue
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <x-stat-card icon="bi-eyedropper" :value="$counts['total']" label="Active Lab Requests" variant="primary" />
        </div>
        <div class="col-6 col-md-3">
            <x-stat-card icon="bi-building-check" :value="$counts['onsite']" label="Onsite Tests" variant="info" />
        </div>
        <div class="col-6 col-md-3">
            <x-stat-card icon="bi-box-arrow-up-right" :value="$counts['external']" label="External Referrals" variant="warning" />
        </div>
        <div class="col-6 col-md-3">
            <x-stat-card icon="bi-check2-circle" :value="$counts['completed']" label="Completed Items" variant="success" />
        </div>
    </div>

    <x-card class="mb-4">
        <form method="GET" action="{{ route('laboratory.requests.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <x-form-input name="search" label="Search Patient / Visit" placeholder="Visit no, patient no, or name..." :value="$search" />
            </div>
            <div class="col-md-3">
                <x-form-select
                    name="type"
                    label="Request Type"
                    placeholder="All Types"
                    :options="['onsite' => 'Onsite', 'external' => 'External']"
                    :selected="$type"
                />
            </div>
            <div class="col-md-3">
                <x-form-select
                    name="status"
                    label="Status"
                    placeholder="All Statuses"
                    :options="['pending' => 'Pending', 'in_progress' => 'In Progress', 'completed' => 'Completed']"
                    :selected="$status"
                />
            </div>
            <div class="col-md-2 mb-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100">Filter</button>
                <a href="{{ route('laboratory.requests.index') }}" class="btn btn-light border">Reset</a>
            </div>
        </form>
    </x-card>

    <x-card title="Active Requests">
        @if ($labRequests->isEmpty())
            <div class="text-center py-4 text-muted">
                No onsite or external lab requests currently queued at the Laboratory station.
            </div>
        @else
            <div class="d-grid gap-3">
                @foreach ($labRequests as $labReq)
                    @php
                        $visit = $labReq->visit;
                        $patient = $visit?->patient;
                        $badgeStatus = match ($labReq->status) {
                            'completed' => 'completed',
                            'in_progress' => 'in_progress',
                            default => 'waiting',
                        };
                    @endphp
                    <div class="p-3 rounded-3 border bg-light">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                            <div>
                                <div class="fw-semibold text-dark">
                                    {{ $labReq->labService?->code }} — {{ $labReq->labService?->name }}
                                    <span class="badge bg-white text-dark border ms-1">{{ ucfirst($labReq->type) }}</span>
                                </div>
                                <div class="small text-muted">
                                    Visit <a href="{{ $visit ? route('visits.show', $visit) : '#' }}" class="fw-medium">{{ $visit?->visit_no }}</a>
                                    &bull; {{ $patient?->fullName() }} ({{ $patient?->patient_no }})
                                    &bull; Requested by {{ $labReq->requester?->name ?? 'Doctor' }}
                                </div>
                            </div>
                            <x-status-badge :status="$badgeStatus" :label="ucfirst(str_replace('_', ' ', $labReq->status))" />
                        </div>

                        <form method="POST" action="{{ route('laboratory.requests.update', $labReq) }}" class="row g-2 align-items-end">
                            @csrf
                            @method('PATCH')
                            <div class="col-md-3">
                                <label class="form-label sc-form-label" for="req-status-{{ $labReq->id }}">Status</label>
                                <select id="req-status-{{ $labReq->id }}" name="status" class="form-select">
                                    <option value="pending" @selected($labReq->status === 'pending')>Pending</option>
                                    <option value="in_progress" @selected($labReq->status === 'in_progress')>In Progress</option>
                                    <option value="completed" @selected($labReq->status === 'completed')>Completed</option>
                                </select>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label sc-form-label" for="req-result-{{ $labReq->id }}">Encrypted Lab Result</label>
                                <input
                                    type="text"
                                    id="req-result-{{ $labReq->id }}"
                                    name="result"
                                    class="form-control"
                                    value="{{ $labReq->labResult?->result }}"
                                    placeholder="Enter encoded laboratory findings (encrypted at rest)..."
                                >
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary w-100">
                                    Save
                                </button>
                            </div>
                        </form>
                    </div>
                @endforeach
            </div>

            <div class="mt-3">
                {{ $labRequests->links() }}
            </div>
        @endif
    </x-card>
</x-layout>
