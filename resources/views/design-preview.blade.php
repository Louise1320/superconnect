<x-layout title="Design Preview" page-title="SuperConnect Design System">
    <x-page-header
        title="SuperConnect Design System Preview"
        subtitle="Admin-only component reference, Bootstrap primary overrides, printable slip, and per-role dashboard layouts."
    >
        <x-slot:actions>
            <button type="button" class="btn btn-outline-primary" data-sc-print>
                <i class="bi bi-printer me-1" aria-hidden="true"></i>
                Print Sample Slip
            </button>
            <button
                type="button"
                class="btn btn-primary"
                data-bs-toggle="modal"
                data-bs-target="#preview-patient-modal"
            >
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>
                Open Sample Modal
            </button>
        </x-slot:actions>
    </x-page-header>

    {{-- 1. Tokens & Primary Override --}}
    <div class="row g-4 mb-4 no-print">
        <div class="col-12 col-xl-7">
            <x-card title="Color Tokens &amp; Surface System" subtitle="CSS variables defined in resources/css/superconnect.css">
                <div class="row g-3">
                    <div class="col-6 col-md-4">
                        <div class="sc-swatch">
                            <div class="sc-swatch-color sc-swatch-primary"></div>
                            <div class="p-2">
                                <div class="fw-semibold small">Primary Teal</div>
                                <div class="text-muted small">--sc-primary</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="sc-swatch">
                            <div class="sc-swatch-color sc-swatch-primary-hover"></div>
                            <div class="p-2">
                                <div class="fw-semibold small">Primary Hover</div>
                                <div class="text-muted small">--sc-primary-hover</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="sc-swatch">
                            <div class="sc-swatch-color sc-swatch-primary-soft"></div>
                            <div class="p-2">
                                <div class="fw-semibold small">Primary Soft</div>
                                <div class="text-muted small">--sc-primary-soft</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="sc-swatch">
                            <div class="sc-swatch-color sc-swatch-accent"></div>
                            <div class="p-2">
                                <div class="fw-semibold small">Clinical Blue</div>
                                <div class="text-muted small">--sc-accent</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="sc-swatch">
                            <div class="sc-swatch-color sc-swatch-bg"></div>
                            <div class="p-2">
                                <div class="fw-semibold small">Page Background</div>
                                <div class="text-muted small">--sc-bg</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="sc-swatch">
                            <div class="sc-swatch-color sc-swatch-surface"></div>
                            <div class="p-2">
                                <div class="fw-semibold small">Card Surface</div>
                                <div class="text-muted small">12px radius</div>
                            </div>
                        </div>
                    </div>
                </div>
            </x-card>
        </div>

        <div class="col-12 col-xl-5">
            <x-card title="Buttons &amp; Badges" subtitle="Bootstrap primary overrides, status pills, and station tags">
                <div class="mb-4">
                    <div class="text-muted small fw-semibold text-uppercase mb-2">Buttons</div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-primary">Primary</button>
                        <button type="button" class="btn btn-outline-primary">Outline Primary</button>
                        <button type="button" class="btn btn-soft-primary">Soft Primary</button>
                        <button type="button" class="btn btn-light border">Neutral</button>
                        <button type="button" class="btn btn-danger">Danger</button>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="text-muted small fw-semibold text-uppercase mb-2">Status Badges</div>
                    <div class="d-flex flex-wrap gap-2">
                        <x-status-badge status="waiting" />
                        <x-status-badge status="in_progress" />
                        <x-status-badge status="completed" />
                        <x-status-badge status="low-stock" />
                        <x-status-badge status="out-of-stock" />
                        <x-status-badge status="near-expiry" />
                    </div>
                </div>

                <div>
                    <div class="text-muted small fw-semibold text-uppercase mb-2">Station Badges</div>
                    <div class="d-flex flex-wrap gap-2">
                        <x-station-badge station="Triage Desk 1" variant="indigo" />
                        <x-station-badge station="Consultation Room 2" variant="teal" />
                        <x-station-badge station="Main Pharmacy" variant="slate" icon="bi-capsule" />
                        <x-station-badge station="Billing Counter 1" variant="neutral" icon="bi-receipt" />
                    </div>
                </div>
            </x-card>
        </div>
    </div>

    {{-- 2. Stat Cards --}}
    <div class="mb-4 no-print">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h2 class="h5 fw-bold mb-0">Stat Cards</h2>
            <span class="text-muted small">Component: <code>&lt;x-stat-card&gt;</code></span>
        </div>
        <div class="row g-3">
            <div class="col-12 col-sm-6 col-lg-4 col-xl-2">
                <x-stat-card icon="bi-people" value="148" label="Patients Today" variant="primary" trend="+12%" trend-type="up" />
            </div>
            <div class="col-12 col-sm-6 col-lg-4 col-xl-2">
                <x-stat-card icon="bi-hourglass-split" value="14" label="Waiting" variant="warning" trend="6m avg" trend-type="neutral" />
            </div>
            <div class="col-12 col-sm-6 col-lg-4 col-xl-2">
                <x-stat-card icon="bi-heart-pulse" value="8" label="In Progress" variant="info" trend="4 rooms" trend-type="neutral" />
            </div>
            <div class="col-12 col-sm-6 col-lg-4 col-xl-2">
                <x-stat-card icon="bi-check-circle" value="112" label="Completed" variant="success" trend="+9%" trend-type="up" />
            </div>
            <div class="col-12 col-sm-6 col-lg-4 col-xl-2">
                <x-stat-card icon="bi-x-octagon" value="2" label="Out of Stock" variant="danger" trend="Urgent" trend-type="down" />
            </div>
            <div class="col-12 col-sm-6 col-lg-4 col-xl-2">
                <x-stat-card icon="bi-calendar-event" value="5" label="Near Expiry" variant="purple" trend="Within 30d" trend-type="neutral" />
            </div>
        </div>
    </div>

    {{-- 3. Sample Role Dashboards --}}
    <div class="mb-4 no-print">
        <x-card title="Sample Role Dashboard Layouts" subtitle="Placeholder stat cards and navigation overview for every SuperConnect role">
            <ul class="nav nav-pills mb-4" id="role-preview-tabs" role="tablist">
                @foreach ($roleDashboards as $index => $entry)
                    @php $r = $entry['role']; @endphp
                    <li class="nav-item" role="presentation">
                        <button
                            class="nav-link @if($index === 0) active @endif"
                            id="tab-{{ $r->value }}"
                            data-bs-toggle="pill"
                            data-bs-target="#pane-{{ $r->value }}"
                            type="button"
                            role="tab"
                            aria-controls="pane-{{ $r->value }}"
                            aria-selected="{{ $index === 0 ? 'true' : 'false' }}"
                        >
                            <i class="bi {{ $r->icon() }} me-1" aria-hidden="true"></i>
                            {{ $r->label() }}
                        </button>
                    </li>
                @endforeach
            </ul>

            <div class="tab-content" id="role-preview-tab-content">
                @foreach ($roleDashboards as $index => $entry)
                    @php $r = $entry['role']; @endphp
                    <div
                        class="tab-pane fade @if($index === 0) show active @endif"
                        id="pane-{{ $r->value }}"
                        role="tabpanel"
                        aria-labelledby="tab-{{ $r->value }}"
                        tabindex="0"
                    >
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div>
                                <div class="fw-semibold text-dark">{{ $r->label() }} Workspace</div>
                                <div class="text-muted small">Default Station: {{ $r->defaultStation() }}</div>
                            </div>
                            <x-station-badge :station="$r->defaultStation()" :variant="$r->stationVariant()" />
                        </div>

                        <div class="row g-3 mb-3">
                            @foreach ($entry['stats'] as $stat)
                                <div class="col-12 col-sm-6 col-xl-3">
                                    <x-stat-card
                                        :icon="$stat['icon']"
                                        :value="$stat['value']"
                                        :label="$stat['label']"
                                        :variant="$stat['variant']"
                                        :trend="$stat['trend'] ?? null"
                                        :trend-type="$stat['trendType'] ?? 'neutral'"
                                    />
                                </div>
                            @endforeach
                        </div>

                        <div class="p-3 rounded-3 bg-light border d-flex flex-wrap align-items-center gap-2">
                            <span class="small fw-semibold text-secondary me-2">Role Sidebar Menu:</span>
                            @foreach ($entry['menu'] as $group)
                                @foreach ($group['items'] as $menuItem)
                                    <span class="badge bg-white text-dark border fw-medium py-2 px-2">
                                        <i class="bi {{ $menuItem['icon'] }} text-primary me-1" aria-hidden="true"></i>
                                        {{ $menuItem['label'] }}
                                    </span>
                                @endforeach
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </x-card>
    </div>

    {{-- 4. Data Table (Search, Pagination, Empty State) --}}
    <div class="row g-4 mb-4 no-print">
        <div class="col-12">
            <x-data-table
                :columns="['Token / SKU', 'Patient / Item', 'Category', 'Station', 'Status', 'Updated', ['label' => 'Actions', 'class' => 'text-end']]"
                :rows="$records"
                :search-action="route('design-preview')"
                :search-value="$search"
                search-placeholder="Search patient, SKU, station, or status..."
            >
                <x-slot:filters>
                    <span class="text-muted small">Server-paginated demo ({{ $records->total() }} total)</span>
                </x-slot:filters>

                @foreach ($records as $record)
                    <tr>
                        <td class="fw-semibold text-dark">{{ $record['queue'] }}</td>
                        <td class="fw-medium text-dark">{{ $record['patient'] }}</td>
                        <td>{{ $record['service'] }}</td>
                        <td>
                            <x-station-badge :station="$record['station']" :variant="$record['station_variant']" />
                        </td>
                        <td>
                            <x-status-badge :status="$record['status']" />
                        </td>
                        <td class="text-muted">{{ $record['time'] }}</td>
                        <td class="text-end">
                            <button
                                type="button"
                                class="btn btn-sm btn-outline-primary"
                                data-bs-toggle="modal"
                                data-bs-target="#preview-patient-modal"
                            >
                                View
                            </button>
                            <button
                                type="button"
                                class="btn btn-sm btn-outline-danger"
                                data-sc-confirm="preview-confirm-dialog"
                                data-sc-confirm-title="Cancel {{ $record['queue'] }}?"
                                data-sc-confirm-message="This will remove {{ $record['patient'] }} from the preview queue."
                            >
                                Cancel
                            </button>
                        </td>
                    </tr>
                @endforeach
            </x-data-table>
        </div>

        <div class="col-12">
            <x-data-table
                :columns="['Token', 'Patient', 'Station', 'Status']"
                :rows="collect()"
                :searchable="false"
                empty-icon="bi-clipboard2-check"
                empty-title="Empty State Preview"
                empty-message="When a module query returns zero records, data-table automatically renders this empty state."
            >
                <x-slot:emptyAction>
                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#preview-patient-modal">
                        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>
                        Add Sample Entry
                    </button>
                </x-slot:emptyAction>
            </x-data-table>
        </div>
    </div>

    {{-- 5. Form Components & Validation Errors --}}
    <div class="row g-4 mb-4 no-print">
        <div class="col-12 col-lg-6">
            <x-card title="Form Inputs &amp; Selects" subtitle="Standard inputs, icons, hints, and validation error styling">
                <form onsubmit="return false;">
                    <div class="row">
                        <div class="col-md-6">
                            <x-form-input
                                name="demo_patient_name"
                                label="Patient Full Name"
                                icon="bi-person"
                                value="Elena Mendoza"
                                placeholder="Enter full name"
                                required
                            />
                        </div>
                        <div class="col-md-6">
                            <x-form-select
                                name="demo_station_valid"
                                label="Assign Station"
                                :options="[
                                    'triage-1' => 'Triage Desk 1',
                                    'consult-1' => 'Consultation Room 1',
                                    'pharmacy' => 'Main Pharmacy',
                                ]"
                                selected="consult-1"
                                required
                            />
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <x-form-input
                                name="demo_patient_id"
                                label="Patient Code (Error State)"
                                icon="bi-upc-scan"
                                value="INVALID-CODE"
                                bag="preview"
                                :error="$sampleErrors->getBag('preview')->first('demo_patient_id')"
                                hint="Expected format: SC-2026-0001"
                                required
                            />
                        </div>
                        <div class="col-md-6">
                            <x-form-select
                                name="demo_department"
                                label="Department (Error State)"
                                placeholder="Choose department..."
                                :options="['opd' => 'Outpatient', 'rx' => 'Pharmacy']"
                                bag="preview"
                                :error="$sampleErrors->getBag('preview')->first('demo_department')"
                                required
                            />
                        </div>
                    </div>

                    <x-form-input
                        name="demo_notes"
                        type="textarea"
                        label="Clinical Notes"
                        placeholder="Enter chief complaint or dispensing instructions..."
                        rows="2"
                    />

                    <div class="d-flex justify-content-end gap-2">
                        <button type="reset" class="btn btn-light border">Reset</button>
                        <button type="button" class="btn btn-primary" data-sc-toast-target="preview-toast-success">
                            Save Demo Form
                        </button>
                    </div>
                </form>
            </x-card>
        </div>

        {{-- 6. Alerts, Toasts, Modal & Confirm Dialog Triggers --}}
        <div class="col-12 col-lg-6">
            <x-card title="Alerts, Toasts &amp; Dialogs" subtitle="Inline feedback banners, live toast triggers, and confirmation modals">
                <div class="d-grid gap-2 mb-4">
                    <x-alert type="info" title="Shift Notice">
                        Triage Desk 2 opens at 10:00 AM for afternoon outpatient intake.
                    </x-alert>
                    <x-alert type="success" :dismissible="false">
                        Prescription batch synced cleanly with Main Pharmacy inventory.
                    </x-alert>
                    <x-alert type="warning">
                        5 medication batches are within 30 days of expiration.
                    </x-alert>
                    <x-alert type="danger">
                        Salbutamol Inhaler is out of stock at Main Pharmacy.
                    </x-alert>
                </div>

                <div class="border-top pt-3">
                    <div class="text-muted small fw-semibold text-uppercase mb-2">Interactive Triggers</div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-sm btn-outline-primary" data-sc-toast-target="preview-toast-success">
                            <i class="bi bi-bell me-1" aria-hidden="true"></i>
                            Success Toast
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-warning" data-sc-toast-target="preview-toast-warning">
                            <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>
                            Warning Toast
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#preview-patient-modal">
                            <i class="bi bi-window me-1" aria-hidden="true"></i>
                            Sample Modal
                        </button>
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-danger"
                            data-sc-confirm="preview-confirm-dialog"
                            data-sc-confirm-title="Void Queue Slip?"
                            data-sc-confirm-message="Voiding slip A-042 will notify Triage Desk 1."
                        >
                            <i class="bi bi-shield-exclamation me-1" aria-hidden="true"></i>
                            Confirm Dialog
                        </button>
                    </div>
                </div>
            </x-card>
        </div>
    </div>

    {{-- 7. Printable Slip Preview --}}
    <div class="mb-4">
        <x-card title="Printable Queue / Consultation Slip" subtitle="Uses resources/css/print.css — click Print Sample Slip to verify print-friendly output">
            <x-slot:actions>
                <button type="button" class="btn btn-sm btn-outline-primary" data-sc-print>
                    <i class="bi bi-printer me-1" aria-hidden="true"></i>
                    Print Slip
                </button>
            </x-slot:actions>

            <div class="sc-slip">
                <div class="sc-slip-header">
                    <div>
                        <div class="fw-bold text-dark">SuperConnect Clinic</div>
                        <div class="text-muted small">Outpatient Queue &amp; Triage Slip</div>
                    </div>
                    <div class="text-end">
                        <div class="sc-slip-token">#A-041</div>
                        <div class="text-muted small">Dec 08, 2026 &bull; 09:42 AM</div>
                    </div>
                </div>

                <div class="row g-2 small mb-3">
                    <div class="col-6">
                        <div class="text-muted">Patient</div>
                        <div class="fw-semibold text-dark">Elena Mendoza</div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted">Assigned Station</div>
                        <div class="mt-1">
                            <x-station-badge station="Consultation Room 1" variant="teal" />
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted">Visit Type</div>
                        <div class="fw-medium text-dark">General Consultation</div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted">Current Status</div>
                        <div class="mt-1">
                            <x-status-badge status="in_progress" />
                        </div>
                    </div>
                </div>

                <div class="sc-slip-footer d-flex justify-content-between">
                    <span>Issued by: Maya Cruz (Triage Desk 1)</span>
                    <span>Keep this slip for pharmacy &amp; billing</span>
                </div>
            </div>
        </x-card>
    </div>

    {{-- Sample Modal & Confirm Dialog --}}
    @push('modals')
        <x-modal id="preview-patient-modal" title="Quick Station Handoff" subtitle="Reusable modal component">
            <x-form-input
                name="modal_patient"
                label="Patient Name"
                value="Elena Mendoza"
                icon="bi-person"
            />
            <x-form-select
                name="modal_next_station"
                label="Route To Station"
                :options="[
                    'consult-1' => 'Consultation Room 1',
                    'pharmacy' => 'Main Pharmacy',
                    'billing' => 'Billing Counter 1',
                ]"
                selected="pharmacy"
            />

            <x-slot:footer>
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal" data-sc-toast-target="preview-toast-success">
                    Confirm Handoff
                </button>
            </x-slot:footer>
        </x-modal>

        <x-confirm-dialog
            id="preview-confirm-dialog"
            title="Confirm Action"
            message="Are you sure you want to proceed with this preview action?"
            confirm-text="Yes, Proceed"
            variant="danger"
        />
    @endpush

    {{-- Live Demo Toasts --}}
    @push('toasts')
        <x-toast
            id="preview-toast-success"
            type="success"
            title="Action Completed"
            message="Station handoff has been queued for Main Pharmacy."
        />
        <x-toast
            id="preview-toast-warning"
            type="warning"
            title="Low Stock Notice"
            message="Amoxicillin 500mg dropped below the 20-box threshold."
        />
    @endpush
</x-layout>
