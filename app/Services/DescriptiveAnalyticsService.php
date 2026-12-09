<?php

namespace App\Services;

use App\Enums\Station;
use App\Models\Consultation;
use App\Models\DispensingRecord;
use App\Models\Visit;
use App\Models\VisitStationLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DescriptiveAnalyticsService
{
    /**
     * Build aggregated, non-PII descriptive analytics datasets for Admin and Doctor dashboards.
     *
     * @return array{
     *     kpis: array{total_visits: int, total_consultations: int, total_dispensed: int, overall_avg_wait_min: float},
     *     dailyVisits: array{labels: array<int, string>, values: array<int, int>},
     *     monthlyVisits: array{labels: array<int, string>, values: array<int, int>},
     *     topDiseases: array{labels: array<int, string>, values: array<int, int>},
     *     barangayVisits: array{labels: array<int, string>, values: array<int, int>},
     *     stationUtilization: array{labels: array<int, string>, values: array<int, int>},
     *     stationAvgWait: array{labels: array<int, string>, values: array<int, float>}
     * }
     */
    public function summary(): array
    {
        $now = now();
        $dailyStart = $now->copy()->subDays(13)->startOfDay();
        $monthlyStart = $now->copy()->subMonths(23)->startOfMonth();

        $visitRows = Visit::query()
            ->where('visit_date', '>=', $monthlyStart->toDateString())
            ->select(['visit_date'])
            ->get();

        // 1. Daily Patient Visit Counts (last 14 days)
        $dailyBuckets = [];
        for ($i = 0; $i < 14; $i++) {
            $d = $dailyStart->copy()->addDays($i);
            $dailyBuckets[$d->toDateString()] = 0;
        }
        foreach ($visitRows as $row) {
            $dateStr = $row->visit_date->toDateString();

            if (array_key_exists($dateStr, $dailyBuckets)) {
                $dailyBuckets[$dateStr]++;
            }
        }
        $dailyLabels = array_map(
            fn (string $date): string => Carbon::parse($date)->format('M d'),
            array_keys($dailyBuckets)
        );
        $dailyValues = array_values($dailyBuckets);

        // 2. Monthly Patient Visit Counts (last 24 months)
        $monthlyBuckets = [];
        for ($m = 0; $m < 24; $m++) {
            $monthKey = $monthlyStart->copy()->addMonths($m)->format('Y-m');
            $monthlyBuckets[$monthKey] = 0;
        }
        foreach ($visitRows as $row) {
            $monthKey = $row->visit_date->format('Y-m');

            if (array_key_exists($monthKey, $monthlyBuckets)) {
                $monthlyBuckets[$monthKey]++;
            }
        }
        $monthlyLabels = array_map(
            fn (string $ym): string => Carbon::createFromFormat('Y-m', $ym)?->format('M Y') ?? $ym,
            array_keys($monthlyBuckets)
        );
        $monthlyValues = array_values($monthlyBuckets);

        // 3. Top 10 Common Illnesses by Disease Category
        $diseaseRows = DB::table('consultations')
            ->join('disease_categories', 'consultations.disease_category_id', '=', 'disease_categories.id')
            ->selectRaw('disease_categories.name as category_name, COUNT(consultations.id) as total_cases')
            ->groupBy('disease_categories.id', 'disease_categories.name')
            ->orderByDesc('total_cases')
            ->limit(10)
            ->get();

        $topDiseaseLabels = $diseaseRows->pluck('category_name')->map(fn ($v): string => (string) $v)->all();
        $topDiseaseValues = $diseaseRows->pluck('total_cases')->map(fn ($v): int => (int) $v)->all();

        // 3b. Visits by Digos City Barangay (Top 10)
        $barangayRows = DB::table('visits')
            ->join('patients', 'visits.patient_id', '=', 'patients.id')
            ->selectRaw('patients.barangay as barangay_name, COUNT(visits.id) as total_visits')
            ->groupBy('patients.barangay')
            ->orderByDesc('total_visits')
            ->limit(10)
            ->get();

        $barangayLabels = $barangayRows->pluck('barangay_name')->map(fn ($v): string => (string) $v)->all();
        $barangayValues = $barangayRows->pluck('total_visits')->map(fn ($v): int => (int) $v)->all();

        // 4. Service Utilization & Average Waiting Time per Station
        $stations = Station::workflowStations();
        $utilizationCounts = array_fill_keys(array_map(fn (Station $s): string => $s->value, $stations), 0);
        $waitSums = array_fill_keys(array_map(fn (Station $s): string => $s->value, $stations), 0.0);
        $waitCounts = array_fill_keys(array_map(fn (Station $s): string => $s->value, $stations), 0);

        $logRows = VisitStationLog::query()
            ->select(['station', 'received_at', 'completed_at'])
            ->get();

        foreach ($logRows as $log) {
            if (! array_key_exists($log->station, $utilizationCounts)) {
                continue;
            }

            $utilizationCounts[$log->station]++;

            if ($log->received_at !== null && $log->completed_at !== null) {
                $minutes = max(0.0, $log->received_at->diffInSeconds($log->completed_at, false) / 60);
                $waitSums[$log->station] += $minutes;
                $waitCounts[$log->station]++;
            }
        }

        $stationLabels = [];
        $stationUtilValues = [];
        $stationWaitValues = [];
        $totalWaitMinutes = 0.0;
        $totalWaitEntries = 0;

        foreach ($stations as $st) {
            $key = $st->value;
            $stationLabels[] = $st->label();
            $stationUtilValues[] = $utilizationCounts[$key];

            $count = $waitCounts[$key];
            $avg = $count > 0 ? round($waitSums[$key] / $count, 1) : 0.0;
            $stationWaitValues[] = $avg;

            $totalWaitMinutes += $waitSums[$key];
            $totalWaitEntries += $count;
        }

        return [
            'kpis' => [
                'total_visits' => Visit::query()->count(),
                'total_consultations' => Consultation::query()->count(),
                'total_dispensed' => (int) DispensingRecord::query()->sum('quantity'),
                'overall_avg_wait_min' => $totalWaitEntries > 0 ? round($totalWaitMinutes / $totalWaitEntries, 1) : 0.0,
            ],
            'dailyVisits' => [
                'labels' => $dailyLabels,
                'values' => $dailyValues,
            ],
            'monthlyVisits' => [
                'labels' => $monthlyLabels,
                'values' => $monthlyValues,
            ],
            'topDiseases' => [
                'labels' => $topDiseaseLabels,
                'values' => $topDiseaseValues,
            ],
            'barangayVisits' => [
                'labels' => $barangayLabels,
                'values' => $barangayValues,
            ],
            'stationUtilization' => [
                'labels' => $stationLabels,
                'values' => $stationUtilValues,
            ],
            'stationAvgWait' => [
                'labels' => $stationLabels,
                'values' => $stationWaitValues,
            ],
        ];
    }
}
