<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\User;

class Navigation
{
    /**
     * Build role-based sidebar navigation sections.
     *
     * @return array<int, array{section: string, items: array<int, array{label: string, icon: string, url: string, active: bool}>}>
     */
    public static function forUser(?User $user): array
    {
        $role = $user?->roleEnum() ?? UserRole::Registration;

        return self::forRole($role);
    }

    /**
     * Build sidebar navigation sections for a specific role.
     *
     * @return array<int, array{section: string, items: array<int, array{label: string, icon: string, url: string, active: bool}>}>
     */
    public static function forRole(UserRole $role): array
    {
        $sections = [
            [
                'section' => 'Overview',
                'items' => [
                    [
                        'label' => 'Dashboard',
                        'icon' => 'bi-grid-1x2',
                        'url' => route($role->dashboardRouteName()),
                        'active' => request()->routeIs($role->dashboardRouteName()) || request()->routeIs('dashboard'),
                    ],
                ],
            ],
        ];

        $roleSections = match ($role) {
            UserRole::Admin => [
                [
                    'section' => 'Governance',
                    'items' => [
                        [
                            'label' => 'Staff',
                            'icon' => 'bi-people',
                            'url' => route('admin.users.index'),
                            'active' => request()->routeIs('admin.users.*'),
                        ],
                        [
                            'label' => 'Access Policies',
                            'icon' => 'bi-sliders',
                            'url' => route('admin.abac-settings.edit'),
                            'active' => request()->routeIs('admin.abac-settings.*'),
                        ],
                        [
                            'label' => 'Audit Logs',
                            'icon' => 'bi-journal-text',
                            'url' => route('admin.audit-logs.index'),
                            'active' => request()->routeIs('admin.audit-logs.*'),
                        ],
                        [
                            'label' => 'Analytics',
                            'icon' => 'bi-bar-chart-line',
                            'url' => route('analytics.index'),
                            'active' => request()->routeIs('analytics.*'),
                        ],
                        [
                            'label' => 'Wait-Time Monitor',
                            'icon' => 'bi-stopwatch',
                            'url' => route('admin.wait-monitor.index'),
                            'active' => request()->routeIs('admin.wait-monitor.*'),
                        ],
                        [
                            'label' => 'Reference Catalog',
                            'icon' => 'bi-database-gear',
                            'url' => route('admin.reference-data.index'),
                            'active' => request()->routeIs('admin.reference-data.*'),
                        ],
                        [
                            'label' => 'Stock Counts',
                            'icon' => 'bi-capsule',
                            'url' => route('medications.index'),
                            'active' => request()->routeIs('medications.*'),
                        ],
                    ],
                ],
                [
                    'section' => 'System',
                    'items' => [
                        [
                            'label' => 'Design Preview',
                            'icon' => 'bi-palette',
                            'url' => route('design-preview'),
                            'active' => request()->routeIs('design-preview'),
                        ],
                    ],
                ],
            ],
            UserRole::Registration => [
                [
                    'section' => 'Registration Desk',
                    'items' => [
                        [
                            'label' => 'My Queue',
                            'icon' => 'bi-list-ol',
                            'url' => route('station.queue'),
                            'active' => request()->routeIs('station.queue') || request()->routeIs('visits.*'),
                        ],
                        [
                            'label' => 'Queue Monitor',
                            'icon' => 'bi-broadcast',
                            'url' => route('registration.queue-monitor'),
                            'active' => request()->routeIs('registration.queue-monitor'),
                        ],
                        [
                            'label' => 'Patient Search & Intake',
                            'icon' => 'bi-person-lines-fill',
                            'url' => route('patients.index'),
                            'active' => request()->routeIs('patients.*'),
                        ],
                    ],
                ],
            ],
            UserRole::Philhealth => [
                [
                    'section' => 'PhilHealth / YAKAP',
                    'items' => [
                        [
                            'label' => 'My Queue',
                            'icon' => 'bi-card-checklist',
                            'url' => route('station.queue'),
                            'active' => request()->routeIs('station.queue') || request()->routeIs('visits.*'),
                        ],
                    ],
                ],
            ],
            UserRole::Nurse => [
                [
                    'section' => 'Nurse Triage',
                    'items' => [
                        [
                            'label' => 'My Queue',
                            'icon' => 'bi-clipboard2-pulse',
                            'url' => route('station.queue'),
                            'active' => request()->routeIs('station.queue') || request()->routeIs('visits.*'),
                        ],
                    ],
                ],
            ],
            UserRole::Doctor => [
                [
                    'section' => 'Doctor Consultation',
                    'items' => [
                        [
                            'label' => 'My Queue',
                            'icon' => 'bi-heart-pulse',
                            'url' => route('station.queue'),
                            'active' => request()->routeIs('station.queue') || request()->routeIs('visits.*'),
                        ],
                        [
                            'label' => 'Analytics',
                            'icon' => 'bi-bar-chart-line',
                            'url' => route('analytics.index'),
                            'active' => request()->routeIs('analytics.*'),
                        ],
                        [
                            'label' => 'Medication Formulary',
                            'icon' => 'bi-capsule',
                            'url' => route('medications.index'),
                            'active' => request()->routeIs('medications.*'),
                        ],
                    ],
                ],
            ],
            UserRole::Laboratory => [
                [
                    'section' => 'Laboratory',
                    'items' => [
                        [
                            'label' => 'My Queue',
                            'icon' => 'bi-eyedropper',
                            'url' => route('station.queue'),
                            'active' => request()->routeIs('station.queue') || request()->routeIs('visits.*'),
                        ],
                        [
                            'label' => 'Lab Requests',
                            'icon' => 'bi-clipboard2-check',
                            'url' => route('laboratory.requests.index'),
                            'active' => request()->routeIs('laboratory.requests.*'),
                        ],
                    ],
                ],
            ],
            UserRole::Pharmacy => [
                [
                    'section' => 'Pharmacy',
                    'items' => [
                        [
                            'label' => 'My Queue',
                            'icon' => 'bi-capsule',
                            'url' => route('station.queue'),
                            'active' => request()->routeIs('station.queue') || request()->routeIs('visits.*'),
                        ],
                        [
                            'label' => 'Inventory & Expiry',
                            'icon' => 'bi-box-seam',
                            'url' => route('medications.index'),
                            'active' => request()->routeIs('medications.index'),
                        ],
                        [
                            'label' => 'Stock-In Batches',
                            'icon' => 'bi-plus-square',
                            'url' => route('medications.stock-in'),
                            'active' => request()->routeIs('medications.stock-in*'),
                        ],
                    ],
                ],
            ],
        };

        return array_merge($sections, $roleSections);
    }
}
