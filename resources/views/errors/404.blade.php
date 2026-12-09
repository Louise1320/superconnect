<x-guest-layout title="Page Not Found (404)">
    <div class="sc-error-page">
        <div class="sc-error-card">
            <div class="sc-error-icon is-404" aria-hidden="true">
                <i class="bi bi-compass"></i>
            </div>
            <div class="sc-error-code">Error 404 &bull; Not Found</div>
            <h1 class="h3 fw-bold text-dark mb-2">Page Not Found</h1>
            <p class="text-muted mb-4">
                The station, record, or page you requested could not be found or may have been moved.
            </p>

            <div class="d-flex flex-wrap justify-content-center gap-2">
                <a href="{{ auth()->check() ? route('dashboard') : route('home') }}" class="btn btn-primary px-4">
                    <i class="bi bi-house-door me-1" aria-hidden="true"></i>
                    {{ auth()->check() ? 'Return to Dashboard' : 'Back to Home' }}
                </a>
                @auth
                    <a href="{{ url()->previous() }}" class="btn btn-outline-secondary px-4">
                        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
                        Previous Page
                    </a>
                @endauth
            </div>
        </div>
    </div>
</x-guest-layout>
