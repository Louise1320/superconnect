<x-layout title="Descriptive Analytics" page-title="Analytics">
    <x-page-header title="Descriptive Analytics">
        <x-slot:actions>
            <a href="{{ route('dashboard') }}" class="btn btn-light border">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
                Dashboard
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <x-stat-card icon="bi-people" :value="(string) $analytics['kpis']['total_visits']" label="Total Visits" variant="primary" />
        </div>
        <div class="col-6 col-xl-3">
            <x-stat-card icon="bi-clipboard2-pulse" :value="(string) $analytics['kpis']['total_consultations']" label="Consultations" variant="info" />
        </div>
        <div class="col-6 col-xl-3">
            <x-stat-card icon="bi-capsule" :value="(string) $analytics['kpis']['total_dispensed']" label="Dispensed Units" variant="success" />
        </div>
        <div class="col-6 col-xl-3">
            <x-stat-card icon="bi-clock-history" :value="$analytics['kpis']['overall_avg_wait_min'].' min'" label="Avg Wait Time" variant="warning" />
        </div>
    </div>

    <x-descriptive-analytics :analytics="$analytics" />
</x-layout>
