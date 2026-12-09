<x-guest-layout title="Sign In">
    <div class="sc-auth-split">
        {{-- Left Branding Panel --}}
        <section class="sc-auth-brand-panel" aria-label="SuperConnect Overview">
            <div class="sc-auth-brand-logo">
                <span class="sc-auth-brand-mark">
                    <i class="bi bi-heart-pulse-fill" aria-hidden="true"></i>
                </span>
                <div>
                    <div class="fw-bold fs-4 lh-1">SuperConnect</div>
                    <div class="small opacity-75 mt-1">Healthcare Operations Platform</div>
                </div>
            </div>

            <div class="sc-auth-hero my-5">
                <h1 class="sc-auth-hero-title">
                    Calm, coordinated care across every station.
                </h1>
                <p class="sc-auth-hero-copy">
                    Connect reception, triage, consultations, pharmacy inventory, and billing in one unified clinical workspace.
                </p>

                <ul class="sc-auth-feature-list">
                    <li class="sc-auth-feature-item">
                        <span class="sc-auth-feature-icon">
                            <i class="bi bi-clipboard2-pulse" aria-hidden="true"></i>
                        </span>
                        <span>Real-time patient queue &amp; station handoffs</span>
                    </li>
                    <li class="sc-auth-feature-item">
                        <span class="sc-auth-feature-icon">
                            <i class="bi bi-capsule" aria-hidden="true"></i>
                        </span>
                        <span>Pharmacy stock, low-stock &amp; near-expiry tracking</span>
                    </li>
                    <li class="sc-auth-feature-item">
                        <span class="sc-auth-feature-icon">
                            <i class="bi bi-printer" aria-hidden="true"></i>
                        </span>
                        <span>Instant printable queue, Rx, and payment slips</span>
                    </li>
                </ul>
            </div>

            <div class="sc-auth-brand-footer">
                &copy; {{ date('Y') }} SuperConnect Clinical Systems. Authorized staff only.
            </div>
        </section>

        {{-- Right Login Form Panel --}}
        <main class="sc-auth-form-panel">
            <div class="sc-auth-card">
                <div class="mb-4">
                    <span class="sc-station-badge sc-station-teal mb-3">
                        <i class="bi bi-shield-lock" aria-hidden="true"></i>
                        <span>Staff Portal</span>
                    </span>
                    <h2 class="h4 fw-bold text-dark mb-1">Sign in to your station</h2>
                    <p class="text-muted small mb-0">
                        Enter your clinical credentials to access your role workspace.
                    </p>
                </div>

                @if ($status ?? session('status'))
                    <x-alert type="success" class="mb-3">
                        {{ $status ?? session('status') }}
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
                                id="remember"
                                @checked(old('remember'))
                            >
                            <label class="form-check-label small text-secondary" for="remember">
                                Keep me signed in
                            </label>
                        </div>

                        @if ($canResetPassword ?? false)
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

                @if ($canRegister ?? false)
                    <div class="text-center mt-4 pt-3 border-top">
                        <span class="text-muted small">Need a staff account?</span>
                        <a href="{{ route('register') }}" class="small fw-semibold text-decoration-none ms-1">
                            Register
                        </a>
                    </div>
                @endif
            </div>
        </main>
    </div>
</x-guest-layout>
