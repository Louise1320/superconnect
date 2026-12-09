<x-layout title="QR Authorization Slip" page-title="QR-Coded Authorization Slip">
    <x-page-header
        title="QR-Coded Authorization Transaction Slip"
        subtitle="Generated with SimpleSoftwareIO QrCode — internal SuperConnect record only"
        class="no-print"
    >
        <x-slot:actions>
            <button type="button" class="btn btn-primary" data-sc-print>
                <i class="bi bi-printer me-1" aria-hidden="true"></i>
                Print Authorization Slip
            </button>
            <a href="{{ route('visits.philhealth.registration-slip', $visit) }}" class="btn btn-outline-primary">
                <i class="bi bi-file-earmark-text me-1" aria-hidden="true"></i>
                Registration Slip
            </a>
            <a href="{{ route('visits.show', $visit) }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
                Back to Visit
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="sc-slip mx-auto">
        <div class="sc-slip-header">
            <div>
                <div class="fw-bold text-dark">Super Health Digos</div>
                <div class="text-muted small">PhilHealth / YAKAP Authorization Code Slip</div>
            </div>
            <div class="text-end">
                <div class="sc-slip-token">{{ $authCode }}</div>
                <div class="text-muted small">{{ $visit->visit_no }}</div>
            </div>
        </div>

        <div class="text-center mb-3">
            <div class="sc-qr-box">
                {!! $qrSvg !!}
            </div>
            <div class="text-muted small mt-2">
                Authorization Code: <strong class="text-dark">{{ $authCode }}</strong>
            </div>
        </div>

        <div class="row g-2 small mb-3">
            <div class="col-6">
                <div class="text-muted">Patient Name</div>
                <div class="fw-semibold text-dark">{{ $visit->patient?->fullName() }}</div>
            </div>
            <div class="col-6">
                <div class="text-muted">Patient No.</div>
                <div class="fw-semibold text-dark">{{ $visit->patient?->patient_no }}</div>
            </div>
            <div class="col-4">
                <div class="text-muted">Yearly Limit</div>
                <div class="fw-semibold text-dark">PHP {{ number_format($yearlyLimit, 2) }}</div>
            </div>
            <div class="col-4">
                <div class="text-muted">Utilized</div>
                <div class="fw-semibold text-dark">PHP {{ number_format($yearlyUtilized, 2) }}</div>
            </div>
            <div class="col-4">
                <div class="text-muted">Remaining</div>
                <div class="fw-bold text-primary">PHP {{ number_format($remainingBalance, 2) }}</div>
            </div>
        </div>

        @if ($visitTransactions->isNotEmpty())
            <div class="border-top pt-2 mt-2 small">
                <div class="fw-semibold text-dark mb-1">Recorded Utilization (This Visit)</div>
                <ul class="mb-0 ps-3">
                    @foreach ($visitTransactions as $tx)
                        <li>{{ $tx->description }} — PHP {{ number_format((float) $tx->amount, 2) }} ({{ $tx->date->format('M d, Y') }})</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="sc-slip-disclaimer">
            System-generated copy for health center record-keeping only. Not an official PhilHealth document.
        </div>

        <div class="sc-slip-footer d-flex justify-content-between gap-2">
            <span>Issued by: {{ auth()->user()->name }}</span>
            <span>{{ now()->format('M d, Y h:i A') }}</span>
        </div>
    </div>
</x-layout>
