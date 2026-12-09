<x-guest-layout title="Welcome">
    <div class="sc-welcome-page">
        <header class="sc-welcome-navbar">
            <a href="{{ route('home') }}" class="sc-welcome-brand">
                <img
                    src="{{ asset('images/digos-city-logo.jpg') }}"
                    alt="Lungsod ng Digos Seal"
                    class="sc-welcome-brand-thumb"
                >
                <div>
                    <div class="sc-welcome-brand-title">City Health Office</div>
                    <div class="sc-welcome-brand-sub">Digos City Super Health Center</div>
                </div>
            </a>

            <nav class="sc-welcome-nav-pills" aria-label="Portal Navigation">
                <a href="{{ route('home') }}" class="sc-welcome-nav-btn">Home</a>
                <button type="button" class="sc-welcome-nav-btn" data-bs-toggle="modal" data-bs-target="#welcome-services-modal">Services</button>
                <button type="button" class="sc-welcome-nav-btn" data-bs-toggle="modal" data-bs-target="#welcome-contact-modal">Contact</button>
                <button type="button" class="sc-welcome-nav-btn" data-bs-toggle="modal" data-bs-target="#welcome-about-modal">About</button>
            </nav>
        </header>

        <main class="sc-welcome-center">
            <div class="sc-welcome-card">
                <img
                    src="{{ asset('images/digos-city-logo.jpg') }}"
                    alt="Lungsod ng Digos Logo"
                    class="sc-welcome-logo"
                >

                <h1 class="sc-welcome-heading">SuperConnect</h1>
                <p class="sc-welcome-copy">
                    Digos City Super Health Center
                </p>

                @auth
                    <a href="{{ route('dashboard') }}" class="sc-welcome-cta">
                        <i class="bi bi-grid-1x2" aria-hidden="true"></i>
                        <span>Open Dashboard</span>
                    </a>
                @else
                    <button
                        type="button"
                        class="sc-welcome-cta"
                        data-bs-toggle="modal"
                        data-bs-target="#welcome-login-modal"
                    >
                        <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                        <span>Sign In to Continue</span>
                    </button>
                @endauth
            </div>
        </main>
    </div>

    <x-modal
        id="welcome-login-modal"
        title="Sign in to your station"
        subtitle="Digos City Super Health Center"
        class="sc-welcome-login-modal"
        data-sc-auto-open-modal="{{ $errors->any() ? 'true' : 'false' }}"
    >
        @if (session('status'))
            <x-alert type="success" class="mb-3">
                {{ session('status') }}
            </x-alert>
        @endif

        @if ($errors->any())
            <x-alert type="danger" title="Sign in failed" class="mb-3">
                {{ $errors->first() }}
            </x-alert>
        @endif

        <form method="POST" action="{{ route('login.store') }}" novalidate>
            @csrf

            <x-form-input
                name="email"
                type="email"
                label="Email Address"
                icon="bi-envelope"
                placeholder="staff@superconnect.test"
                required
                autofocus
                autocomplete="username"
            />

            <x-form-input
                name="password"
                type="password"
                label="Password"
                icon="bi-lock"
                placeholder="Enter your password"
                required
                autocomplete="current-password"
            />

            <div class="d-flex align-items-center justify-content-between mb-4">
                <div class="form-check">
                    <input
                        class="form-check-input"
                        type="checkbox"
                        name="remember"
                        id="welcome-remember"
                        @checked(old('remember'))
                    >
                    <label class="form-check-label small text-secondary" for="welcome-remember">
                        Keep me signed in
                    </label>
                </div>

                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="small text-decoration-none fw-medium">
                        Forgot password?
                    </a>
                @endif
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i>
                Sign In
            </button>
        </form>
    </x-modal>

    <x-modal id="welcome-services-modal" title="Super Health Center Services">
        <ul class="list-group list-group-flush small">
            <li class="list-group-item px-0"><strong>Registration Desk:</strong> Patient intake, barangay profiling, and queue slips</li>
            <li class="list-group-item px-0"><strong>PhilHealth / YAKAP Window:</strong> Internal verification, photo capture, and benefit balance tracking</li>
            <li class="list-group-item px-0"><strong>Nurse Triage:</strong> Vital signs monitoring and clinical assessment</li>
            <li class="list-group-item px-0"><strong>Doctor Consultation:</strong> Digital patient chart, diagnosis, lab orders, and prescriptions</li>
            <li class="list-group-item px-0"><strong>Laboratory &amp; Pharmacy:</strong> Onsite/external diagnostic tracking and FEFO medication dispensing</li>
        </ul>
    </x-modal>

    <x-modal id="welcome-contact-modal" title="Facility Information">
        <div class="small text-secondary">
            <p class="mb-2"><strong>Facility:</strong> Digos City Super Health Center (City Health Office)</p>
            <p class="mb-2"><strong>Clinic Hours:</strong> Monday – Friday, 8:00 AM – 5:00 PM</p>
            <p class="mb-0"><strong>Support:</strong> Contact the System Administrator desk for terminal authorization or password resets.</p>
        </div>
    </x-modal>

    <x-modal id="welcome-about-modal" title="About SuperConnect">
        <p class="small text-secondary mb-0">
            SuperConnect unifies patient flow across clinical stations for Super Health Digos with attribute-based access control (ABAC), encrypted clinical records, and live queue monitoring.
        </p>
    </x-modal>
</x-guest-layout>
