<x-guest-layout title="Access Denied (403)">
    <div class="sc-error-page">
        <div class="sc-error-card">
            <div class="sc-error-icon is-403" aria-hidden="true">
                <i class="bi bi-shield-lock-fill"></i>
            </div>
            <div class="sc-error-code">Error 403 &bull; Access Denied</div>
            <h1 class="h3 fw-bold text-dark mb-2">Permission Required</h1>
            <p class="text-muted mb-4">
                {{ isset($exception) && $exception->getMessage() !== '' ? $exception->getMessage() : 'You do not have the required role or clinical permissions to access this page.' }}
            </p>

            @auth
                <div class="mb-4">
                    <x-station-badge
                        :station="auth()->user()->roleLabel() . ' • ' . auth()->user()->stationLabel()"
                        icon="bi-person-badge"
                        variant="slate"
                    />
                </div>
            @endauth

            <div class="d-flex flex-wrap justify-content-center gap-2">
                <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn btn-primary px-4">
                    <i class="bi bi-grid-1x2 me-1" aria-hidden="true"></i>
                    {{ auth()->check() ? 'Return to Dashboard' : 'Go to Sign In' }}
                </a>
                <a href="{{ url()->previous() }}" class="btn btn-outline-secondary px-4">
                    <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
                    Go Back
                </a>
            </div>
        </div>
    </div>
</x-guest-layout>
