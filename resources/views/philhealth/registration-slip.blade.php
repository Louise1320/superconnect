<x-layout title="PhilHealth Registration Slip" page-title="PhilHealth / YAKAP Registration Slip">
    <x-page-header
        title="Printable Registration Slip"
        subtitle="System-generated internal copy formatted for printing"
        class="no-print"
    >
        <x-slot:actions>
            <button type="button" class="btn btn-primary" data-sc-print>
                <i class="bi bi-printer me-1" aria-hidden="true"></i>
                Print Registration Slip
            </button>
            <a href="{{ route('visits.philhealth.authorization-slip', $visit) }}" class="btn btn-outline-primary">
                <i class="bi bi-qr-code me-1" aria-hidden="true"></i>
                QR Authorization Slip
            </a>
            <a href="{{ route('visits.show', $visit) }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
                Back to Visit
            </a>
        </x-slot:actions>
    </x-page-header>

    @php
        $outcomeLabel = match ($record?->verification_outcome) {
            'registered_other_facility' => 'Verified — Registered with Another Facility',
            'newly_registered_yakap' => 'Verified — Newly Registered under YAKAP',
            default => 'Not Verified',
        };
    @endphp

    <div class="sc-slip mx-auto">
        <div class="sc-slip-header">
            <div>
                <div class="fw-bold text-dark">Super Health Digos</div>
                <div class="text-muted small">PhilHealth / YAKAP Registration Slip</div>
            </div>
            <div class="text-end">
                <div class="sc-slip-token">{{ $record?->registration_slip_no ?? $visit->visit_no }}</div>
                <div class="text-muted small">{{ now()->format('M d, Y • h:i A') }}</div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
            <div class="row g-2 small flex-grow-1">
                <div class="col-6">
                    <div class="text-muted">Patient Name</div>
                    <div class="fw-semibold text-dark">{{ $visit->patient?->fullName() }}</div>
                </div>
                <div class="col-6">
                    <div class="text-muted">Patient No.</div>
                    <div class="fw-semibold text-dark">{{ $visit->patient?->patient_no }}</div>
                </div>
                <div class="col-6">
                    <div class="text-muted">Visit No.</div>
                    <div class="fw-medium text-dark">{{ $visit->visit_no }}</div>
                </div>
                <div class="col-6">
                    <div class="text-muted">Barangay</div>
                    <div class="fw-medium text-dark">{{ $visit->patient?->barangay }}</div>
                </div>
                <div class="col-12">
                    <div class="text-muted">Verification Outcome</div>
                    <div class="fw-semibold text-primary">{{ $outcomeLabel }}</div>
                </div>
            </div>

            @if ($record?->photo_path)
                <img
                    src="{{ route('visits.philhealth.photo', $visit) }}"
                    alt="Patient photo"
                    class="sc-slip-photo"
                >
            @endif
        </div>

        <div class="sc-slip-disclaimer">
            System-generated copy for health center record-keeping only. Not an official PhilHealth document.
        </div>

        <div class="sc-slip-footer d-flex justify-content-between gap-2">
            <span>Recorded by: {{ auth()->user()->name }}</span>
            <span>{{ $visit->visit_date->format('Y-m-d') }}</span>
        </div>
    </div>
</x-layout>
