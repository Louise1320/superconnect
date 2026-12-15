@props([
    'title' => 'Dashboard',
    'pageTitle' => null,
])

@php
    $user = auth()->user();
    $navigation = \App\Support\Navigation::forUser($user);
    $resolvedPageTitle = $pageTitle ?? $title;
    $flashToast = session('toast');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $resolvedPageTitle }} — {{ config('app.name', 'SuperConnect') }}</title>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400..700&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap" rel="stylesheet">

        @vite(['resources/js/superconnect.js', 'resources/css/superconnect.css', 'resources/css/print.css'])
        @stack('styles')
    </head>
    <body>
        <div id="sc-app-shell" class="sc-app-shell">
            <div id="sc-sidebar-backdrop" class="sc-sidebar-backdrop" aria-hidden="true"></div>

            {{-- Collapsible Sidebar --}}
            <aside id="sc-sidebar" class="sc-sidebar no-print" aria-label="Main navigation">
                <div class="sc-sidebar-header">
                    <a href="{{ route('dashboard') }}" class="sc-brand">
                        <img
                            src="{{ asset('images/digos-city-logo.jpg') }}"
                            alt="SuperConnect Logo"
                            class="sc-brand-logo-img"
                        >
                        <span class="sc-brand-text">
                            <span class="sc-brand-name">SuperConnect</span>
                        </span>
                    </a>
                </div>

                <nav class="sc-sidebar-nav">
                    @foreach ($navigation as $group)
                        <div class="sc-nav-section-label">{{ $group['section'] }}</div>
                        <ul class="sc-nav-list">
                            @foreach ($group['items'] as $item)
                                <li>
                                    <a
                                        href="{{ $item['url'] }}"
                                        class="sc-nav-link @if($item['active']) active @endif"
                                        title="{{ $item['label'] }}"
                                    >
                                        <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                                        <span class="sc-nav-label">{{ $item['label'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endforeach
                </nav>

                @if ($user)
                    <div class="sc-sidebar-footer">
                        <div class="sc-sidebar-user">
                            <span class="sc-sidebar-avatar" aria-hidden="true">{{ $user->initials() }}</span>
                            <div class="sc-user-meta sc-sidebar-footer-text text-truncate">
                                <span class="sc-user-name text-truncate">{{ $user->name }}</span>
                                <span class="sc-user-role text-truncate">{{ $user->roleLabel() }}</span>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('logout') }}" class="sc-sidebar-footer-text">
                            @csrf
                            <button type="submit" class="sc-sidebar-signout">
                                <i class="bi bi-box-arrow-left" aria-hidden="true"></i>
                                <span>Sign Out</span>
                            </button>
                        </form>
                    </div>
                @endif
            </aside>

            {{-- Main Content Wrapper --}}
            <div class="sc-main-wrapper">
                {{-- Top Bar --}}
                <header class="sc-topbar no-print">
                    <div class="sc-topbar-left">
                        <button
                            type="button"
                            id="sc-mobile-sidebar-btn"
                            class="sc-sidebar-toggle-btn d-lg-none"
                            aria-label="Open navigation menu"
                        >
                            <i class="bi bi-list fs-5" aria-hidden="true"></i>
                        </button>

                        <button
                            type="button"
                            id="sc-sidebar-collapse-btn"
                            class="sc-sidebar-toggle-btn d-none d-lg-inline-flex"
                            aria-label="Toggle sidebar"
                            title="Collapse / expand sidebar"
                        >
                            <i class="bi bi-layout-sidebar-inset" aria-hidden="true"></i>
                        </button>

                        <h1 class="sc-topbar-title">{{ $resolvedPageTitle }}</h1>
                    </div>

                    @if ($user)
                        <div class="sc-topbar-right">
                            {{-- Duty Status Toggle Indicator --}}
                            <form method="POST" action="{{ route('duty-status.toggle') }}">
                                @csrf
                                @method('PATCH')
                                <button
                                    type="submit"
                                    class="sc-duty-toggle {{ $user->isOnDuty() ? 'is-on-duty' : 'is-off-duty' }}"
                                    title="Click to toggle duty status"
                                >
                                    <span class="sc-duty-dot" aria-hidden="true"></span>
                                    <span>{{ $user->isOnDuty() ? 'On Duty' : 'Off Duty' }}</span>
                                </button>
                            </form>

                            {{-- Station Badge --}}
                            <div class="sc-topbar-station">
                                <x-station-badge
                                    :station="$user->stationLabel()"
                                    :variant="$user->roleEnum()->stationVariant()"
                                />
                            </div>

                            <a href="{{ route('profile.edit') }}" class="sc-topbar-icon-btn" title="Account settings">
                                <i class="bi bi-gear" aria-hidden="true"></i>
                            </a>
                        </div>
                    @endif
                </header>

                {{-- Page Content --}}
                <main class="sc-main-content">
                    {{ $slot }}
                </main>
            </div>
        </div>

        {{-- Toast Notifications Container --}}
        <div id="sc-toast-container" class="toast-container position-fixed bottom-0 end-0 p-3 sc-toast-container no-print">
            @if (is_array($flashToast) && filled($flashToast['message'] ?? null))
                <x-toast
                    :type="$flashToast['type'] ?? 'info'"
                    :title="$flashToast['title'] ?? null"
                    :message="$flashToast['message']"
                    :auto-show="true"
                />
            @endif

            @foreach (['success', 'error', 'warning', 'info'] as $flashKey)
                @if (session()->has($flashKey))
                    <x-toast
                        :type="$flashKey === 'error' ? 'danger' : $flashKey"
                        :message="session($flashKey)"
                        :auto-show="true"
                    />
                @endif
            @endforeach

            @stack('toasts')
        </div>

        @stack('modals')
        @stack('scripts')
    </body>
</html>
