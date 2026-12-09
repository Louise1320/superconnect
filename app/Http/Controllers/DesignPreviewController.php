<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Support\Navigation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

class DesignPreviewController extends Controller
{
    public function __invoke(Request $request): View
    {
        $allRecords = collect([
            [
                'queue' => 'V-20261208-001',
                'patient' => 'Mateo Alvarez',
                'service' => 'Doctor Consultation',
                'station' => 'Doctor Consultation Room',
                'station_variant' => 'teal',
                'status' => 'in_progress',
                'time' => '09:42 AM',
            ],
            [
                'queue' => 'V-20261208-002',
                'patient' => 'Lucia Soriano',
                'service' => 'PhilHealth / YAKAP',
                'station' => 'PhilHealth / YAKAP Window',
                'station_variant' => 'indigo',
                'status' => 'waiting',
                'time' => '09:48 AM',
            ],
            [
                'queue' => 'MED-AMX500',
                'patient' => 'Amoxicillin 500mg',
                'service' => 'Antibiotic Stock',
                'station' => 'Main Pharmacy',
                'station_variant' => 'slate',
                'status' => 'low-stock',
                'time' => '18 capsules left',
            ],
            [
                'queue' => 'MED-SLB001',
                'patient' => 'Salbutamol Inhaler',
                'service' => 'Respiratory Stock',
                'station' => 'Main Pharmacy',
                'station_variant' => 'slate',
                'status' => 'out-of-stock',
                'time' => '0 units',
            ],
            [
                'queue' => 'MED-LOS050',
                'patient' => 'Losartan 50mg Tablet',
                'service' => 'Batch #SHD-2026-L7',
                'station' => 'Main Pharmacy',
                'station_variant' => 'slate',
                'status' => 'near-expiry',
                'time' => 'Expires in 18d',
            ],
            [
                'queue' => 'V-20261208-007',
                'patient' => 'Camille Ocampo',
                'service' => 'Pharmacy Dispensed',
                'station' => 'Discharged / Completed',
                'station_variant' => 'neutral',
                'status' => 'completed',
                'time' => '09:30 AM',
            ],
        ]);

        $search = trim((string) $request->query('search', ''));

        $filtered = $search !== ''
            ? $allRecords->filter(function (array $row) use ($search): bool {
                $needle = mb_strtolower($search);

                return str_contains(mb_strtolower($row['queue']), $needle)
                    || str_contains(mb_strtolower($row['patient']), $needle)
                    || str_contains(mb_strtolower($row['service']), $needle)
                    || str_contains(mb_strtolower($row['station']), $needle)
                    || str_contains(mb_strtolower($row['status']), $needle);
            })->values()
            : $allRecords;

        $perPage = 4;
        $page = max(1, (int) $request->query('page', 1));
        $paginator = new LengthAwarePaginator(
            $filtered->forPage($page, $perPage)->values(),
            $filtered->count(),
            $perPage,
            $page,
            [
                'path' => route('design-preview'),
                'query' => $request->query(),
            ],
        );

        $sampleErrors = new ViewErrorBag;
        $sampleErrors->put('preview', new MessageBag([
            'demo_patient_id' => ['Patient ID must follow the SC-YYYY-XXXX format.'],
            'demo_department' => ['Please select an assigned clinical station.'],
        ]));

        $roleDashboards = collect(UserRole::cases())->map(fn (UserRole $role): array => [
            'role' => $role,
            'stats' => $role->sampleStats(),
            'menu' => Navigation::forRole($role),
        ])->all();

        return view('design-preview', [
            'records' => $paginator,
            'search' => $search,
            'sampleErrors' => $sampleErrors,
            'roleDashboards' => $roleDashboards,
        ]);
    }
}
