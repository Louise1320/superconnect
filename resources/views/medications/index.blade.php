<x-layout title="Pharmacy Inventory" page-title="Medicine Inventory & Batches">
    <x-page-header title="Medicine Inventory">
        <x-slot:actions>
            @if ($canManage)
                <a href="{{ route('medications.stock-in') }}" class="btn btn-outline-primary">
                    <i class="bi bi-box-arrow-in-down me-1" aria-hidden="true"></i>
                    Stock-In Batch
                </a>
                <button
                    type="button"
                    class="btn btn-primary"
                    data-bs-toggle="modal"
                    data-bs-target="#add-medication-modal"
                >
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>
                    Add Medicine
                </button>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <x-stat-card icon="bi-check-circle" :value="$stockSummary['available']" label="Available" variant="success" />
        </div>
        <div class="col-6 col-md-3">
            <x-stat-card icon="bi-exclamation-triangle" :value="$stockSummary['low_stock']" label="Low-stock (Below Threshold)" variant="warning" />
        </div>
        <div class="col-6 col-md-3">
            <x-stat-card icon="bi-x-octagon" :value="$stockSummary['out_of_stock']" label="Out-of-stock" variant="danger" />
        </div>
        <div class="col-6 col-md-3">
            <x-stat-card icon="bi-calendar-event" :value="$stockSummary['near_expiry']" label="Near-expiry (Within 90 Days)" variant="info" />
        </div>
    </div>

    <x-data-table
        :columns="['Medicine', 'Category', 'Batches / Nearest Expiry', 'Total Stock', 'Status', ['label' => 'Actions', 'class' => 'text-end']]"
        :rows="$medications"
        :search-action="route('medications.index')"
        :search-value="$search"
        search-placeholder="Search medicine name or batch no..."
    >
        @foreach ($medications as $med)
            @php $latestBatch = $med->batches->where('quantity', '>', 0)->sortBy('expiry_date')->first() ?? $med->batches->sortBy('expiry_date')->first(); @endphp
            <tr>
                <td>
                    <div class="fw-semibold text-dark">{{ $med->name }}</div>
                    <div class="text-muted small">Unit: {{ $med->unit }}</div>
                </td>
                <td>{{ $med->diseaseCategory?->name ?? 'General' }}</td>
                <td class="small">
                    <div>{{ $med->batches->count() }} batch(es) @if($latestBatch) &bull; {{ $latestBatch->batch_no }} @endif</div>
                    <div class="text-muted">{{ $med->nearestExpiryDate()?->format('M d, Y') ?? 'No expiry' }}</div>
                </td>
                <td>
                    <span class="fw-semibold text-dark">{{ $med->totalStock() }}</span>
                    <span class="text-muted small">{{ $med->unit }} (min {{ $med->stock_threshold }})</span>
                </td>
                <td>
                    <div class="d-flex flex-wrap gap-1">
                        <x-status-badge :status="$med->stockStatus()" :label="$med->stockStatusLabel()" />
                        @if ($med->isNearExpiry(90))
                            <x-status-badge status="near-expiry" label="Near-expiry" />
                        @endif
                    </div>
                </td>
                <td class="text-end">
                    @if ($canManage)
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-primary"
                            data-bs-toggle="modal"
                            data-bs-target="#edit-med-modal-{{ $med->id }}"
                        >
                            Update Batch
                        </button>
                    @else
                        <span class="text-muted small">Read-only</span>
                    @endif
                </td>
            </tr>
        @endforeach
    </x-data-table>

    <div class="row g-4 mt-2">
        <div class="col-12 col-lg-7">
            <x-card title="Top Dispensed Medicines">
                @if ($topDispensed->isEmpty())
                    <div class="text-muted small py-3 text-center">
                        No dispensing records logged yet.
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table sc-table table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>Rank</th>
                                    <th>Medicine</th>
                                    <th class="text-end">Total Dispensed</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($topDispensed as $idx => $entry)
                                    <tr>
                                        <td class="text-muted fw-semibold">#{{ $idx + 1 }}</td>
                                        <td class="fw-medium text-dark">{{ $entry->medicine?->name ?? 'Medicine #'.$entry->medicine_id }}</td>
                                        <td class="text-end fw-semibold">
                                            {{ (int) $entry->getAttribute('total_dispensed') }} {{ $entry->medicine?->unit }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>
        </div>

        <div class="col-12 col-lg-5">
            <x-card title="Forecast / Stock-depletion estimate">
                <x-alert type="info" title="Placeholder (to be built later)" :dismissible="false">
                    Reserved for future stock-depletion forecasting.
                </x-alert>
            </x-card>
        </div>
    </div>

    @if ($canManage)
        @push('modals')
            <x-modal id="add-medication-modal" title="Add Medicine &amp; Initial Batch">
                <form method="POST" action="{{ route('medications.store') }}">
                    @csrf
                    <x-form-input name="name" label="Medicine Name" required />
                    <div class="row">
                        <div class="col-md-4">
                            <x-form-input name="unit" label="Unit" value="tablet" required />
                        </div>
                        <div class="col-md-4">
                            <x-form-input name="stock_threshold" type="number" label="Threshold" value="25" required />
                        </div>
                        <div class="col-md-4">
                            <x-form-select
                                name="disease_category_id"
                                label="Category"
                                placeholder="General"
                                :options="$diseaseCategories->pluck('name', 'id')->all()"
                            />
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <x-form-input name="batch_no" label="Batch No." placeholder="BATCH-2026-01" required />
                        </div>
                        <div class="col-md-4">
                            <x-form-input name="quantity" type="number" label="Quantity" value="100" required />
                        </div>
                        <div class="col-md-4">
                            <x-form-input name="expiry_date" type="date" label="Expiry Date" />
                        </div>
                    </div>
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Medicine</button>
                    </div>
                </form>
            </x-modal>

            @foreach ($medications as $med)
                @php $firstBatch = $med->batches->first(); @endphp
                <x-modal id="edit-med-modal-{{ $med->id }}" title="Update Batch: {{ $med->name }}">
                    <form method="POST" action="{{ route('medications.update', $med) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="name" value="{{ $med->name }}">
                        <input type="hidden" name="unit" value="{{ $med->unit }}">
                        <input type="hidden" name="disease_category_id" value="{{ $med->disease_category_id }}">

                        <div class="row">
                            <div class="col-md-6">
                                <x-form-input name="stock_threshold" type="number" label="Stock Threshold" :value="$med->stock_threshold" required />
                            </div>
                            <div class="col-md-6">
                                <x-form-input name="batch_no" label="Batch No." :value="$firstBatch?->batch_no ?? 'BATCH-NEW'" required />
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <x-form-input name="quantity" type="number" label="Batch Quantity" :value="$firstBatch?->quantity ?? 0" required />
                            </div>
                            <div class="col-md-6">
                                <x-form-input name="expiry_date" type="date" label="Expiry Date" :value="$firstBatch?->expiry_date?->toDateString()" />
                            </div>
                        </div>
                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Update Inventory</button>
                        </div>
                    </form>
                </x-modal>
            @endforeach
        @endpush
    @endif
</x-layout>
