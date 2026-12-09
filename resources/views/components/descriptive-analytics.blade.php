@props([
    'analytics',
])

<div class="row g-4 mb-4">
    <div class="col-12 col-lg-6">
        <x-card title="Daily Patient Visits">
            <div class="sc-chart-wrap">
                <canvas
                    id="sc-chart-daily-visits"
                    data-sc-chart="line"
                    data-sc-chart-key="dailyVisits"
                    data-sc-dataset-label="Daily Visits"
                    data-sc-labels="{{ json_encode($analytics['dailyVisits']['labels']) }}"
                    data-sc-values="{{ json_encode($analytics['dailyVisits']['values']) }}"
                ></canvas>
            </div>
        </x-card>
    </div>

    <div class="col-12 col-lg-6">
        <x-card title="Monthly Patient Visits">
            <div class="sc-chart-wrap">
                <canvas
                    id="sc-chart-monthly-visits"
                    data-sc-chart="line"
                    data-sc-chart-key="monthlyVisits"
                    data-sc-dataset-label="Monthly Visits"
                    data-sc-labels="{{ json_encode($analytics['monthlyVisits']['labels']) }}"
                    data-sc-values="{{ json_encode($analytics['monthlyVisits']['values']) }}"
                ></canvas>
            </div>
        </x-card>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-12 col-lg-6">
        <x-card title="Top 10 Common Illnesses">
            <div class="sc-chart-wrap">
                <canvas
                    id="sc-chart-top-diseases"
                    data-sc-chart="horizontalBar"
                    data-sc-chart-key="topDiseases"
                    data-sc-dataset-label="Cases"
                    data-sc-labels="{{ json_encode($analytics['topDiseases']['labels']) }}"
                    data-sc-values="{{ json_encode($analytics['topDiseases']['values']) }}"
                ></canvas>
            </div>
            @if (count($analytics['topDiseases']['labels']) === 0)
                <div class="text-center text-muted small mt-2">
                    No diagnoses yet.
                </div>
            @endif
        </x-card>
    </div>

    <div class="col-12 col-lg-6">
        <x-card title="Visits by Digos City Barangay">
            <div class="sc-chart-wrap">
                <canvas
                    id="sc-chart-barangay-visits"
                    data-sc-chart="horizontalBar"
                    data-sc-chart-key="barangayVisits"
                    data-sc-dataset-label="Visits"
                    data-sc-labels="{{ json_encode($analytics['barangayVisits']['labels']) }}"
                    data-sc-values="{{ json_encode($analytics['barangayVisits']['values']) }}"
                ></canvas>
            </div>
            @if (count($analytics['barangayVisits']['labels']) === 0)
                <div class="text-center text-muted small mt-2">
                    No barangay records yet.
                </div>
            @endif
        </x-card>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-12 col-lg-6">
        <x-card title="Service Utilization per Station">
            <div class="sc-chart-wrap">
                <canvas
                    id="sc-chart-station-utilization"
                    data-sc-chart="bar"
                    data-sc-chart-key="stationUtilization"
                    data-sc-dataset-label="Encounters"
                    data-sc-labels="{{ json_encode($analytics['stationUtilization']['labels']) }}"
                    data-sc-values="{{ json_encode($analytics['stationUtilization']['values']) }}"
                ></canvas>
            </div>
        </x-card>
    </div>

    <div class="col-12 col-lg-6">
        <x-card title="Average Waiting Time per Station">
            <div class="sc-chart-wrap">
                <canvas
                    id="sc-chart-station-wait"
                    data-sc-chart="bar"
                    data-sc-chart-key="stationAvgWait"
                    data-sc-dataset-label="Avg Wait (min)"
                    data-sc-labels="{{ json_encode($analytics['stationAvgWait']['labels']) }}"
                    data-sc-values="{{ json_encode($analytics['stationAvgWait']['values']) }}"
                ></canvas>
            </div>
        </x-card>
    </div>
</div>
