<x-layout title="Pharmacy Stock-In" page-title="Stock-In Medicine Batches">
    <x-page-header
        title="Stock-In Medicine Batch"
        subtitle="Receive incoming pharmacy inventory with batch number, quantity, and expiry date for FEFO dispensing."
    >
        <x-slot:actions>
            <a href="{{ route('medications.index') }}" class="btn btn-light border">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
                Back to Inventory
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4">
        <div class="col-12 col-lg-5">
            <x-card title="Add Batch Stock-In" subtitle="Creates a new batch or adds quantity to an existing batch number">
                <form method="POST" action="{{ route('medications.stock-in.store') }}">
                    @csrf

                    <x-form-select
                        name="medicine_id"
                        label="Medicine"
                        placeholder="Select medicine..."
                        :options="$medicines->mapWithKeys(fn ($m) => [$m->id => $m->name . ' (' . $m->totalStock() . ' ' . $m->unit . ')'])->all()"
                        required
                    />

                    <x-form-input name="batch_no" label="Batch No." placeholder="BATCH-2026-09A" required />

                    <div class="row">
                        <div class="col-md-6">
                            <x-form-input name="quantity" type="number" label="Quantity Received" placeholder="100" required />
                        </div>
                        <div class="col-md-6">
                            <x-form-input name="expiry_date" type="date" label="Expiry Date" />
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('medications.index') }}" class="btn btn-light border">Cancel</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>
                            Record Stock-In
                        </button>
                    </div>
                </form>
            </x-card>
        </div>

        <div class="col-12 col-lg-7">
            <x-card title="Current Batches (FEFO Order)" subtitle="Earliest-expiry batches are dispensed first">
                <div class="table-responsive">
                    <table class="table sc-table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Medicine</th>
                                <th>Batch No.</th>
                                <th>Expiry Date</th>
                                <th class="text-end">Available Qty</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($medicines as $medicine)
                                @forelse ($medicine->batches->where('quantity', '>', 0)->sortBy('expiry_date') as $batch)
                                    <tr>
                                        <td class="fw-medium text-dark">{{ $medicine->name }}</td>
                                        <td>{{ $batch->batch_no }}</td>
                                        <td>
                                            @if ($batch->expiry_date)
                                                <span>{{ $batch->expiry_date->format('M d, Y') }}</span>
                                                @if ($batch->expiry_date->lte(now()->addDays(90)))
                                                    <x-status-badge status="near-expiry" label="Near-expiry" size="sm" class="ms-1" />
                                                @endif
                                            @else
                                                <span class="text-muted">No expiry</span>
                                            @endif
                                        </td>
                                        <td class="text-end fw-semibold">{{ $batch->quantity }} {{ $medicine->unit }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td class="fw-medium text-dark">{{ $medicine->name }}</td>
                                        <td colspan="2" class="text-muted">No active stock batches</td>
                                        <td class="text-end">
                                            <x-status-badge status="out-of-stock" label="Out-of-stock" size="sm" />
                                        </td>
                                    </tr>
                                @endforelse
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>
    </div>
</x-layout>
