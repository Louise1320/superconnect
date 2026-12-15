@php
    $station = $visit->currentStationEnum();
    $patient = $visit->patient;
    $philhealth = $visit->philhealthRecord;
    $vitals = $visit->vitalSign;
    $consultation = $visit->consultation;
    $workflowStations = \App\Enums\Station::workflowStations();
    $currentIndex = array_search($station, $workflowStations, true);
@endphp

<x-layout title="Visit {{ $visit->visit_no }}" page-title="Visit {{ $visit->visit_no }} — {{ $station->label() }}">
    <x-page-header
        title="{{ $patient?->fullName() ?? 'Patient Visit' }}"
        subtitle="Visit {{ $visit->visit_no }} • {{ $patient?->patient_no }} • Brgy. {{ $patient?->barangay }} • {{ ucfirst($patient?->sex ?? '') }}, {{ $patient?->age() ?? '-' }} yrs"
    >
        <x-slot:actions>
            <x-status-badge :status="$visit->status" />
            <x-station-badge :station="$station->label()" :variant="$station->badgeVariant()" />
            @if ($visit->status === 'waiting')
                <form method="POST" action="{{ route('visits.start', $visit) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="bi bi-play-circle me-1" aria-hidden="true"></i>
                        Mark In Progress
                    </button>
                </form>
            @endif
            @if (! $visit->statusEnum()->isTerminal())
                <form method="POST" action="{{ route('visits.eloped', $visit) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-outline-danger" onclick="return confirm('Mark this visit as eloped and stop wait tracking?')">
                        <i class="bi bi-person-walking me-1" aria-hidden="true"></i>
                        Mark Eloped
                    </button>
                </form>
            @endif
            <a href="{{ route('visits.slip', $visit) }}" class="btn btn-outline-secondary">
                <i class="bi bi-printer me-1" aria-hidden="true"></i>
                System Slip
            </a>
            <a href="{{ route('station.queue') }}" class="btn btn-light border">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
                Queue
            </a>
        </x-slot:actions>
    </x-page-header>

    {{-- Workflow Progress Stepper --}}
    <x-card class="mb-4">
        <div class="sc-stepper">
            @foreach ($workflowStations as $idx => $stepStation)
                @php
                    $isDone = $currentIndex !== false && $idx < $currentIndex;
                    $isActive = $stepStation === $station;
                @endphp
                <span @class([
                    'sc-step-pill',
                    'is-active' => $isActive,
                    'is-done' => $isDone,
                ])>
                    <i class="bi {{ $isDone ? 'bi-check-circle-fill' : $stepStation->icon() }}" aria-hidden="true"></i>
                    <span>{{ $stepStation->label() }}</span>
                </span>
            @endforeach
        </div>
    </x-card>

    <div class="row g-4">
        {{-- Left Column: Patient & Upstream Station Summary --}}
        <div class="col-12 col-lg-4">
            <x-card title="Patient & Visit Profile" class="mb-4">
                <dl class="row mb-0 small">
                    <dt class="col-5 text-muted">Patient Name</dt>
                    <dd class="col-7 fw-semibold">{{ $patient?->fullName() }}</dd>

                    <dt class="col-5 text-muted">Birthdate / Sex</dt>
                    <dd class="col-7">{{ $patient?->birthdate->format('M d, Y') }} ({{ ucfirst($patient?->sex ?? '-') }})</dd>

                    <dt class="col-5 text-muted">Barangay</dt>
                    <dd class="col-7">{{ $patient?->barangay }}</dd>

                    <dt class="col-5 text-muted">Visit Type</dt>
                    <dd class="col-7 fw-semibold">{{ ucfirst(str_replace('_', ' ', $visit->visit_type)) }}</dd>

                    <dt class="col-5 text-muted">Sensitivity</dt>
                    <dd class="col-7">{{ ucfirst($visit->sensitivity) }}</dd>

                    <dt class="col-5 text-muted">PhilHealth / YAKAP</dt>
                    <dd class="col-7">{{ ucfirst(str_replace('_', ' ', $philhealth?->verification_outcome ?? 'not_verified')) }}</dd>

                    <dt class="col-5 text-muted">Contact No.</dt>
                    <dd class="col-7">{{ $patient?->contact_no }}</dd>

                    <dt class="col-5 text-muted">Address</dt>
                    <dd class="col-7">{{ $patient?->address }}</dd>

                    <dt class="col-5 text-muted">PhilHealth PIN</dt>
                    <dd class="col-7">{{ $patient?->philhealth_pin ?: 'Not provided' }}</dd>
                </dl>
            </x-card>

            @if ($vitals)
                <x-card title="Vital Signs & Assessment" class="mb-4">
                    <dl class="row mb-0 small">
                        <dt class="col-5 text-muted">BP / Pulse</dt>
                        <dd class="col-7 fw-semibold">{{ $vitals->bp }} &bull; {{ $vitals->pulse }}</dd>

                        <dt class="col-5 text-muted">Temp / Resp.</dt>
                        <dd class="col-7">{{ $vitals->temp }} &bull; {{ $vitals->resp_rate ?: '-' }}</dd>

                        @if ($vitals->weight || $vitals->height)
                            <dt class="col-5 text-muted">Wt / Ht</dt>
                            <dd class="col-7">{{ $vitals->weight ?: '-' }} kg &bull; {{ $vitals->height ?: '-' }} cm</dd>
                        @endif

                        <dt class="col-5 text-muted">Complaint</dt>
                        <dd class="col-7">{{ $vitals->chief_complaint }}</dd>

                        @if ($vitals->assessment)
                            <dt class="col-5 text-muted">Assessment</dt>
                            <dd class="col-7">{{ $vitals->assessment }}</dd>
                        @endif
                    </dl>
                </x-card>
            @endif

            @if ($consultation)
                <x-card title="Doctor Consultation">
                    <dl class="row mb-0 small">
                        <dt class="col-5 text-muted">Diagnosis</dt>
                        <dd class="col-7 fw-semibold">{{ $consultation->diagnosis }}</dd>

                        <dt class="col-5 text-muted">Category</dt>
                        <dd class="col-7">{{ $consultation->diseaseCategory?->name ?? '-' }}</dd>

                        <dt class="col-5 text-muted">Treatment</dt>
                        <dd class="col-7">{{ $consultation->treatment_notes }}</dd>

                        @foreach ($visit->labRequests as $labReq)
                            <dt class="col-5 text-muted">Lab Order</dt>
                            <dd class="col-7">
                                {{ $labReq->labService?->name }} ({{ ucfirst($labReq->type) }})
                                @if ($labReq->labResult)
                                    <div class="text-primary fw-medium mt-1">{{ $labReq->labResult->result }}</div>
                                @endif
                            </dd>
                        @endforeach
                    </dl>
                </x-card>
            @endif

            @if (isset($continuityVisits) && $continuityVisits->isNotEmpty())
                <x-card title="All Previous Visits ({{ $continuityVisits->count() }})" class="mt-4">
                    <div class="d-grid gap-3">
                        @foreach ($continuityVisits as $prev)
                            <div class="p-3 rounded-3 bg-light border small">
                                <div class="d-flex justify-content-between fw-semibold text-dark mb-1">
                                    <span>{{ $prev->visit_no }}</span>
                                    <span class="text-muted">{{ $prev->visit_date->format('M d, Y') }}</span>
                                </div>
                                @if ($prev->consultation)
                                    <div class="text-muted mb-1">
                                        Attending: {{ $prev->consultation->doctor?->name ?? 'Physician' }}
                                        @if ($prev->consultation->diseaseCategory)
                                            &bull; <span class="badge bg-white text-dark border">{{ $prev->consultation->diseaseCategory->name }}</span>
                                        @endif
                                    </div>
                                    <div><strong>Diagnosis:</strong> {{ $prev->consultation->diagnosis }}</div>
                                    <div class="text-muted"><strong>Treatment:</strong> {{ $prev->consultation->treatment_notes }}</div>
                                @elseif ($prev->vitalSign)
                                    <div class="text-muted"><strong>Complaint:</strong> {{ $prev->vitalSign->chief_complaint }}</div>
                                @endif

                                @if ($prev->labRequests->isNotEmpty())
                                    <div class="mt-2 pt-2 border-top">
                                        <div class="fw-semibold text-dark">Lab Results:</div>
                                        @foreach ($prev->labRequests as $prevLab)
                                            <div>
                                                {{ $prevLab->labService?->name }} ({{ ucfirst($prevLab->status) }})
                                                @if ($prevLab->labResult)
                                                    — <span class="text-primary">{{ $prevLab->labResult->result }}</span>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                @if ($prev->prescriptions->isNotEmpty())
                                    <div class="mt-2 pt-2 border-top">
                                        <div class="fw-semibold text-dark">Prescriptions:</div>
                                        @foreach ($prev->prescriptions as $prevRx)
                                            <div>
                                                {{ $prevRx->medicine?->name }} &times; {{ $prevRx->quantity }}
                                                @if ($prevRx->instructions)
                                                    ({{ $prevRx->instructions }})
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </x-card>
            @endif
        </div>

        {{-- Right Column: Current Station Action Form --}}
        <div class="col-12 col-lg-8">
            @if ($station === \App\Enums\Station::Registration)
                <x-card title="Registration Window">
                    <p class="text-muted small mb-3">
                        Ready for PhilHealth / YAKAP window.
                    </p>
                    <form method="POST" action="{{ route('visits.advance-registration', $visit) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-arrow-right-circle me-1" aria-hidden="true"></i>
                            Forward to PhilHealth / YAKAP
                        </button>
                    </form>
                </x-card>
            @elseif ($station === \App\Enums\Station::Philhealth)
                <x-card title="PhilHealth / YAKAP Window" class="mb-4">
                    <x-slot:actions>
                        <a href="{{ route('visits.philhealth.registration-slip', $visit) }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-file-earmark-text me-1" aria-hidden="true"></i>
                            Registration Slip
                        </a>
                        <a href="{{ route('visits.philhealth.authorization-slip', $visit) }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-qr-code me-1" aria-hidden="true"></i>
                            QR Authorization Slip
                        </a>
                    </x-slot:actions>

                    <x-alert type="info" class="mb-3" :dismissible="false">
                        Internal system copy only (not connected to PhilHealth).
                    </x-alert>

                    <form method="POST" action="{{ route('visits.philhealth', $visit) }}" enctype="multipart/form-data">
                        @csrf
                        @method('PATCH')

                        <x-form-select
                            name="verification_outcome"
                            label="Verification Outcome"
                            :options="[
                                'not_verified' => 'Not Verified',
                                'registered_other_facility' => 'Verified — Registered with Another Facility',
                                'newly_registered_yakap' => 'Verified — Newly Registered under YAKAP',
                            ]"
                            :selected="$philhealth?->verification_outcome ?? 'not_verified'"
                            required
                        />

                        <div class="row">
                            <div class="col-md-6">
                                <x-form-input name="registration_slip_no" label="Registration Slip No." :value="$philhealth?->registration_slip_no" placeholder="Auto-generated if blank" />
                            </div>
                            <div class="col-md-6">
                                <x-form-input name="authorization_code" label="Authorization Code" :value="$philhealth?->authorization_code" placeholder="Auto-generated if blank" />
                            </div>
                        </div>

                        {{-- Webcam Capture + File Upload Fallback --}}
                        <div class="sc-webcam-box mb-3" data-sc-webcam-widget>
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <div class="fw-semibold small text-dark">
                                    <i class="bi bi-camera me-1 text-primary" aria-hidden="true"></i>
                                    Patient Photo Capture (Webcam or File Fallback)
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-sc-webcam-start>
                                        <i class="bi bi-camera-video me-1" aria-hidden="true"></i>
                                        Start Webcam
                                    </button>
                                    <button type="button" class="btn btn-sm btn-primary d-none" data-sc-webcam-capture>
                                        <i class="bi bi-camera-fill me-1" aria-hidden="true"></i>
                                        Capture Photo
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary d-none" data-sc-webcam-stop>
                                        Stop
                                    </button>
                                </div>
                            </div>

                            <div class="row g-3 align-items-center">
                                <div class="col-md-6">
                                    <video class="sc-webcam-video d-none mb-2" autoplay playsinline data-sc-webcam-video></video>
                                    <canvas class="d-none" data-sc-webcam-canvas></canvas>
                                    <input type="hidden" name="photo_data" data-sc-webcam-input>

                                    <img
                                        src="{{ $philhealth?->photo_path ? route('visits.philhealth.photo', $visit) : '' }}"
                                        alt="Patient capture preview"
                                        class="sc-photo-preview @if(!$philhealth?->photo_path) d-none @endif"
                                        data-sc-webcam-preview
                                    >
                                </div>
                                <div class="col-md-6">
                                    <label for="philhealth-photo-file" class="form-label sc-form-label">Upload Photo Fallback</label>
                                    <input
                                        type="file"
                                        id="philhealth-photo-file"
                                        name="photo_file"
                                        accept="image/*"
                                        class="form-control @error('photo_file') is-invalid @enderror"
                                        data-sc-webcam-file
                                    >
                                    @error('photo_file')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div class="sc-form-hint" data-sc-webcam-status>
                                        Use browser webcam (getUserMedia) or upload a JPEG/PNG image.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-1" aria-hidden="true"></i>
                                Save Verification &amp; Photo
                            </button>
                        </div>
                    </form>
                </x-card>

                {{-- Yearly Utilization Transactions & Computed Remaining Balance --}}
                <x-card title="PhilHealth Balance ({{ now()->year }})" class="mb-4">
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <x-stat-card
                                icon="bi-shield-check"
                                value="PHP {{ number_format($philhealthYearlyLimit, 2) }}"
                                label="Configured Yearly Limit"
                                variant="primary"
                            />
                        </div>
                        <div class="col-md-4">
                            <x-stat-card
                                icon="bi-receipt"
                                value="PHP {{ number_format($philhealthYearlyUtilized, 2) }}"
                                label="Utilized This Year"
                                variant="warning"
                            />
                        </div>
                        <div class="col-md-4">
                            <x-stat-card
                                icon="bi-wallet2"
                                value="PHP {{ number_format($philhealthRemainingBalance, 2) }}"
                                label="Remaining Yearly Balance"
                                variant="success"
                            />
                        </div>
                    </div>

                    <form method="POST" action="{{ route('visits.philhealth.transactions.store', $visit) }}" class="row g-2 align-items-end mb-4">
                        @csrf
                        <div class="col-md-3">
                            <x-form-input name="amount" type="number" step="0.01" label="Amount (PHP)" placeholder="350.00" required />
                        </div>
                        <div class="col-md-5">
                            <x-form-input name="description" label="Utilization Description" placeholder="YAKAP Consultation / Lab Benefit" required />
                        </div>
                        <div class="col-md-2">
                            <x-form-input name="date" type="date" label="Date" :value="now()->toDateString()" />
                        </div>
                        <div class="col-md-2 mb-3">
                            <button type="submit" class="btn btn-outline-primary w-100">Record</button>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table sc-table table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Description</th>
                                    <th>Visit</th>
                                    <th class="text-end">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($philhealthTransactions as $tx)
                                    <tr>
                                        <td class="text-muted">{{ $tx->date->format('M d, Y') }}</td>
                                        <td class="fw-medium text-dark">{{ $tx->description }}</td>
                                        <td class="text-muted">#{{ $tx->visit_id }}</td>
                                        <td class="text-end fw-semibold">PHP {{ number_format((float) $tx->amount, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted small py-3">
                                            No utilization transactions recorded yet for {{ now()->year }}.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-card>

                <x-card title="Forward Visit">
                    <div class="d-flex flex-wrap align-items-center justify-content-end gap-2">
                        <form method="POST" action="{{ route('visits.philhealth.forward', $visit) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-arrow-right-circle me-1" aria-hidden="true"></i>
                                Forward to Nurse
                            </button>
                        </form>
                    </div>
                </x-card>
            @elseif ($station === \App\Enums\Station::Nurse)
                <x-card title="PhilHealth / YAKAP Status" class="mb-4">
                    <div class="row g-3 small">
                        <div class="col-md-4">
                            <div class="text-muted">Verification Outcome</div>
                            <div class="fw-semibold text-dark">{{ ucfirst(str_replace('_', ' ', $philhealth?->verification_outcome ?? 'not_verified')) }}</div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-muted">Registration Slip No.</div>
                            <div class="fw-semibold text-dark">{{ $philhealth?->registration_slip_no ?? '-' }}</div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-muted">Authorization Code</div>
                            <div class="fw-semibold text-dark">{{ $philhealth?->authorization_code ?? '-' }}</div>
                        </div>
                    </div>
                </x-card>

                <x-card title="Vital Signs & Nurse Assessment">
                    <form method="POST" action="{{ route('visits.nurse', $visit) }}">
                        @csrf
                        @method('PATCH')

                        <div class="row">
                            <div class="col-md-4">
                                <x-form-input name="bp" label="Blood Pressure (BP)" placeholder="120/80" :value="$vitals?->bp" required />
                            </div>
                            <div class="col-md-4">
                                <x-form-input name="temp" label="Temperature" placeholder="36.8 °C" :value="$vitals?->temp" required />
                            </div>
                            <div class="col-md-4">
                                <x-form-input name="pulse" label="Pulse Rate" placeholder="78 bpm" :value="$vitals?->pulse" required />
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <x-form-input name="resp_rate" label="Resp. Rate" placeholder="18 /min" :value="$vitals?->resp_rate" />
                            </div>
                            <div class="col-md-4">
                                <x-form-input name="weight" label="Weight (kg)" placeholder="60" :value="$vitals?->weight" />
                            </div>
                            <div class="col-md-4">
                                <x-form-input name="height" label="Height (cm)" placeholder="165" :value="$vitals?->height" />
                            </div>
                        </div>

                        <x-form-input
                            name="chief_complaint"
                            label="Chief Complaint"
                            placeholder="Primary symptoms reported at triage..."
                            :value="$vitals?->chief_complaint"
                            required
                        />

                        <x-form-input
                            name="assessment"
                            type="textarea"
                            label="Nurse Assessment (Encrypted)"
                            placeholder="Initial triage observations..."
                            :value="$vitals?->assessment"
                        />

                        <div class="d-flex flex-wrap justify-content-end gap-2">
                            <button type="submit" name="advance" value="0" class="btn btn-outline-primary">
                                Save Vitals
                            </button>
                            <button type="submit" name="advance" value="1" class="btn btn-primary">
                                <i class="bi bi-arrow-right-circle me-1" aria-hidden="true"></i>
                                Forward to Doctor
                            </button>
                        </div>
                    </form>
                </x-card>
            @elseif ($station === \App\Enums\Station::Doctor)
                @if (isset($recentLabHistory) && $recentLabHistory->isNotEmpty())
                    <x-alert type="warning" title="Recent Lab Activity (Duplicate Prevention)" class="mb-4" :dismissible="false">
                        <div class="small mb-1">This patient already has laboratory tests requested/completed in the past 30 days:</div>
                        <ul class="mb-0 ps-3 small">
                            @foreach ($recentLabHistory as $rl)
                                <li>
                                    <strong>{{ $rl['service_code'] }}</strong> — {{ $rl['service_name'] }}
                                    ({{ ucfirst($rl['status']) }}, {{ $rl['date'] }}, Visit {{ $rl['visit_no'] }})
                                </li>
                            @endforeach
                        </ul>
                    </x-alert>
                @endif

                {{-- Diagnosis & Treatment Notes --}}
                <x-card title="Doctor Consultation" class="mb-4">
                    <form method="POST" action="{{ route('visits.doctor', $visit) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="advance" value="0">

                        <div class="row">
                            <div class="col-md-7">
                                <x-form-input
                                    name="diagnosis"
                                    label="Clinical Diagnosis (Encrypted)"
                                    placeholder="Primary working diagnosis..."
                                    :value="$consultation?->diagnosis"
                                    required
                                />
                            </div>
                            <div class="col-md-5">
                                <x-form-select
                                    name="disease_category_id"
                                    label="Disease Category"
                                    placeholder="Select category..."
                                    :options="$diseaseCategories->pluck('name', 'id')->all()"
                                    :selected="$consultation?->disease_category_id"
                                />
                            </div>
                        </div>

                        <x-form-input
                            name="treatment_notes"
                            type="textarea"
                            label="Treatment Notes (Encrypted)"
                            placeholder="Clinical management and patient advice..."
                            :value="$consultation?->treatment_notes"
                            required
                        />

                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-1" aria-hidden="true"></i>
                                Save Diagnosis &amp; Treatment
                            </button>
                        </div>
                    </form>
                </x-card>

                {{-- Laboratory Requests & Encoded Results --}}
                <x-card title="Laboratory Requests & Results" class="mb-4">
                    <div data-sc-recent-labs="{{ json_encode($recentLabHistory ?? []) }}">
                        <div class="sc-alert sc-alert-warning mb-3 d-none" role="alert" data-sc-lab-duplicate-warning>
                            <i class="bi bi-exclamation-triangle-fill sc-alert-icon" aria-hidden="true"></i>
                            <div class="small" data-sc-lab-duplicate-text></div>
                        </div>

                        <form method="POST" action="{{ route('visits.doctor.lab-requests.store', $visit) }}" class="row g-2 align-items-end mb-3">
                            @csrf
                            <div class="col-md-6">
                                <x-form-select
                                    name="lab_service_id"
                                    label="Lab Service"
                                    placeholder="Select lab test..."
                                    :options="$labServices->mapWithKeys(fn ($s) => [$s->id => $s->code . ' — ' . $s->name])->all()"
                                    required
                                />
                            </div>
                            <div class="col-md-4">
                                <x-form-select
                                    name="type"
                                    label="Type"
                                    :options="['onsite' => 'Onsite Laboratory', 'external' => 'External Referral']"
                                    selected="onsite"
                                    required
                                />
                            </div>
                            <div class="col-md-2 mb-3">
                                <button type="submit" class="btn btn-outline-primary w-100">Add Lab</button>
                            </div>
                        </form>
                    </div>

                    @if ($visit->labRequests->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table sc-table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Test</th>
                                        <th>Type</th>
                                        <th>Status</th>
                                        <th>Encoded Result (Encrypted)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($visit->labRequests as $labReq)
                                        <tr>
                                            <td class="fw-medium">{{ $labReq->labService?->code }} — {{ $labReq->labService?->name }}</td>
                                            <td>{{ ucfirst($labReq->type) }}</td>
                                            <td>
                                                <x-status-badge
                                                    :status="$labReq->status === 'completed' ? 'completed' : ($labReq->status === 'in_progress' ? 'in_progress' : 'waiting')"
                                                    :label="ucfirst(str_replace('_', ' ', $labReq->status))"
                                                    size="sm"
                                                />
                                            </td>
                                            <td class="text-primary fw-medium">
                                                {{ $labReq->labResult?->result ?? 'Awaiting encoding' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-card>

                {{-- Prescriptions --}}
                <x-card title="Prescriptions" class="mb-4">
                    <form method="POST" action="{{ route('visits.doctor.prescriptions.store', $visit) }}" class="row g-2 align-items-end mb-3">
                        @csrf
                        <div class="col-md-5">
                            <x-form-select
                                name="medicine_id"
                                label="Medicine"
                                placeholder="Select medicine..."
                                :options="$medicines->mapWithKeys(fn ($m) => [$m->id => $m->name . ' (' . $m->totalStock() . ' ' . $m->unit . ')'])->all()"
                                required
                            />
                        </div>
                        <div class="col-md-2">
                            <x-form-input name="quantity" type="number" label="Qty" placeholder="15" required />
                        </div>
                        <div class="col-md-3">
                            <x-form-input name="instructions" label="Instructions" placeholder="1 tab TID x 5d" />
                        </div>
                        <div class="col-md-2 mb-3">
                            <button type="submit" class="btn btn-outline-primary w-100">Add Rx</button>
                        </div>
                    </form>

                    @if ($visit->prescriptions->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table sc-table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Medicine</th>
                                        <th>Quantity</th>
                                        <th>Instructions (Encrypted)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($visit->prescriptions as $rx)
                                        <tr>
                                            <td class="fw-medium">{{ $rx->medicine?->name }}</td>
                                            <td>{{ $rx->quantity }} {{ $rx->medicine?->unit }}</td>
                                            <td>{{ $rx->instructions ?: 'As directed' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-card>

                {{-- Doctor Routing Buttons --}}
                <x-card title="Complete / Route Visit">
                    <div class="d-flex flex-wrap justify-content-end gap-2">
                        <form method="POST" action="{{ route('visits.doctor.route', [$visit, 'laboratory']) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-outline-primary">
                                <i class="bi bi-eyedropper me-1" aria-hidden="true"></i>
                                Send to Laboratory
                            </button>
                        </form>

                        <form method="POST" action="{{ route('visits.doctor.route', [$visit, 'pharmacy']) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-capsule me-1" aria-hidden="true"></i>
                                Send to Pharmacy
                            </button>
                        </form>

                        <form method="POST" action="{{ route('visits.doctor.route', [$visit, 'completed']) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-outline-success">
                                <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>
                                Complete without prescription
                            </button>
                        </form>
                    </div>
                </x-card>
            @elseif ($station === \App\Enums\Station::Laboratory)
                <x-card title="Clinical Laboratory" class="mb-4">
                    @if ($visit->labRequests->isNotEmpty())
                        <div class="d-grid gap-3 mb-4">
                            @foreach ($visit->labRequests as $labReq)
                                <div class="p-3 rounded-3 border bg-light">
                                    <div class="d-flex justify-content-between align-items-center mb-2 small">
                                        <span class="fw-semibold text-dark">
                                            {{ $labReq->labService?->code }} — {{ $labReq->labService?->name }}
                                            <span class="badge bg-white text-dark border ms-1">{{ ucfirst($labReq->type) }}</span>
                                        </span>
                                        <x-status-badge
                                            :status="$labReq->status === 'completed' ? 'completed' : ($labReq->status === 'in_progress' ? 'in_progress' : 'waiting')"
                                            :label="ucfirst(str_replace('_', ' ', $labReq->status))"
                                            size="sm"
                                        />
                                    </div>
                                    <form method="POST" action="{{ route('laboratory.requests.update', $labReq) }}" class="row g-2 align-items-end">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="redirect_to" value="visit">
                                        <div class="col-md-3">
                                            <label class="form-label sc-form-label" for="visit-lab-status-{{ $labReq->id }}">Status</label>
                                            <select id="visit-lab-status-{{ $labReq->id }}" name="status" class="form-select">
                                                <option value="pending" @selected($labReq->status === 'pending')>Pending</option>
                                                <option value="in_progress" @selected($labReq->status === 'in_progress')>In Progress</option>
                                                <option value="completed" @selected($labReq->status === 'completed')>Completed</option>
                                            </select>
                                        </div>
                                        <div class="col-md-7">
                                            <label class="form-label sc-form-label" for="visit-lab-result-{{ $labReq->id }}">Result (Encrypted)</label>
                                            <input
                                                type="text"
                                                id="visit-lab-result-{{ $labReq->id }}"
                                                name="result"
                                                class="form-control"
                                                value="{{ $labReq->labResult?->result }}"
                                                placeholder="Encoded test result..."
                                            >
                                        </div>
                                        <div class="col-md-2">
                                            <button type="submit" class="btn btn-outline-primary w-100">Save</button>
                                        </div>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <form method="POST" action="{{ route('visits.laboratory', $visit) }}">
                        @csrf
                        @method('PATCH')

                        <x-form-input
                            name="result"
                            type="textarea"
                            label="Batch Laboratory Summary (Encrypted)"
                            placeholder="Enter laboratory findings and values for all requests..."
                            :value="$visit->labRequests->first()?->labResult?->result"
                            rows="3"
                            required
                        />

                        <x-form-select
                            name="return_to"
                            label="Routing Destination (when completing lab)"
                            :options="[
                                'doctor' => 'Return to Doctor (Review Encoded Results)',
                                'pharmacy' => 'Forward Directly to Pharmacy',
                            ]"
                            selected="doctor"
                        />

                        <div class="form-check mb-4">
                            <input type="hidden" name="advance" value="0">
                            <input class="form-check-input" type="checkbox" name="advance" value="1" id="lab-advance" checked>
                            <label class="form-check-label" for="lab-advance">
                                Complete lab request and forward to selected station
                            </label>
                        </div>

                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-1" aria-hidden="true"></i>
                                Save Results &amp; Route Visit
                            </button>
                        </div>
                    </form>
                </x-card>
            @elseif ($station === \App\Enums\Station::Pharmacy)
                <x-card title="Pharmacy Dispensing">
                    @if ($visit->prescriptions->isNotEmpty())
                        <div class="table-responsive mb-3">
                            <table class="table sc-table table-sm">
                                <thead>
                                    <tr>
                                        <th>Medicine</th>
                                        <th>Instructions (Encrypted)</th>
                                        <th>Ordered Qty</th>
                                        <th>Batch Stock</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($visit->prescriptions as $rx)
                                        <tr>
                                            <td class="fw-medium">{{ $rx->medicine?->name }}</td>
                                            <td>{{ $rx->instructions ?: 'As directed' }}</td>
                                            <td>{{ $rx->quantity }}</td>
                                            <td>
                                                @if ($rx->medicine)
                                                    <x-status-badge :status="$rx->medicine->inventoryStatus()" :label="$rx->medicine->totalStock() . ' ' . $rx->medicine->unit" size="sm" />
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('visits.pharmacy', $visit) }}">
                        @csrf
                        @method('PATCH')

                        <x-form-input
                            name="pharmacy_notes"
                            type="textarea"
                            label="Dispensing Remarks"
                            placeholder="Optional counseling or dispensing notes..."
                            rows="2"
                        />

                        <div class="form-check mb-4">
                            <input type="hidden" name="advance" value="0">
                            <input class="form-check-input" type="checkbox" name="advance" value="1" id="pharm-advance" checked>
                            <label class="form-check-label" for="pharm-advance">
                                Dispense prescriptions (deduct FEFO batch stock) and mark Visit Completed
                            </label>
                        </div>

                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>
                                Dispense &amp; Complete Visit
                            </button>
                        </div>
                    </form>
                </x-card>
            @endif
        </div>
    </div>
</x-layout>
