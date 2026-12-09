<x-layout title="Reference Data CRUD" page-title="Reference Data & Medicine Group Mapping">
    <x-page-header title="Reference Data">
        <x-slot:actions>
            <a href="{{ route('admin.dashboard') }}" class="btn btn-light border">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
                Admin Dashboard
            </a>
        </x-slot:actions>
    </x-page-header>

    {{-- 1. Disease Categories & Medicine Group Mapping --}}
    <div class="row g-4 mb-4">
        <div class="col-12 col-lg-6">
            <x-card title="Disease Categories">
                <x-slot:actions>
                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#add-disease-cat-modal">
                        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>
                        Add Category
                    </button>
                </x-slot:actions>

                <div class="table-responsive">
                    <table class="table sc-table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Slug</th>
                                <th>Mapped Meds</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($diseaseCategories as $cat)
                                <tr>
                                    <td class="fw-semibold text-dark">{{ $cat->name }}</td>
                                    <td><code>{{ $cat->slug }}</code></td>
                                    <td>{{ $cat->medicines_count }}</td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#edit-disease-cat-modal-{{ $cat->id }}">
                                                Edit
                                            </button>
                                            <form method="POST" action="{{ route('admin.reference-data.disease-categories.destroy', $cat) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">No disease categories configured.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>

        <div class="col-12 col-lg-6">
            <x-card title="Category ↔ Medicine Mapping">
                <div class="d-grid gap-3">
                    @foreach ($diseaseCategories as $cat)
                        <form method="POST" action="{{ route('admin.reference-data.mappings.update') }}" class="p-3 rounded-3 border bg-light">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="disease_category_id" value="{{ $cat->id }}">

                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-semibold text-dark">{{ $cat->name }}</span>
                                <button type="submit" class="btn btn-sm btn-outline-primary">Save Mapping</button>
                            </div>

                            <div class="row g-2">
                                @foreach ($medicines as $med)
                                    <div class="col-6">
                                        <div class="form-check small">
                                            <input
                                                class="form-check-input"
                                                type="checkbox"
                                                name="medicine_ids[]"
                                                value="{{ $med->id }}"
                                                id="map-cat-{{ $cat->id }}-med-{{ $med->id }}"
                                                @checked((int) $med->disease_category_id === (int) $cat->id)
                                            >
                                            <label class="form-check-label" for="map-cat-{{ $cat->id }}-med-{{ $med->id }}">
                                                {{ $med->name }}
                                            </label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </form>
                    @endforeach
                </div>
            </x-card>
        </div>
    </div>

    {{-- 2. Lab Services CRUD --}}
    <x-card title="Laboratory Services" class="mb-4">
        <x-slot:actions>
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#add-lab-service-modal">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>
                Add Lab Service
            </button>
        </x-slot:actions>

        <div class="table-responsive">
            <table class="table sc-table table-sm mb-0">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Test Name</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($labServices as $service)
                        <tr>
                            <td class="fw-semibold text-dark">{{ $service->code }}</td>
                            <td>{{ $service->name }}</td>
                            <td class="text-muted">{{ $service->category ?: 'General' }}</td>
                            <td>
                                <x-status-badge
                                    :status="$service->is_active ? 'completed' : 'out-of-stock'"
                                    :label="$service->is_active ? 'Active' : 'Inactive'"
                                    size="sm"
                                />
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#edit-lab-service-modal-{{ $service->id }}">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('admin.reference-data.lab-services.destroy', $service) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-3">No lab services configured.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    {{-- 3. Medicines & Stock Thresholds CRUD --}}
    <x-card title="Medicines &amp; Stock Thresholds">
        <x-slot:actions>
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#add-ref-medicine-modal">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>
                Add Medicine
            </button>
        </x-slot:actions>

        <div class="table-responsive">
            <table class="table sc-table table-sm mb-0">
                <thead>
                    <tr>
                        <th>Medicine</th>
                        <th>Unit</th>
                        <th>Stock Threshold</th>
                        <th>Disease Category Group</th>
                        <th>Current Stock</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($medicines as $med)
                        <tr>
                            <td class="fw-semibold text-dark">{{ $med->name }}</td>
                            <td>{{ $med->unit }}</td>
                            <td>{{ $med->stock_threshold }}</td>
                            <td>{{ $med->diseaseCategory?->name ?? 'Unassigned' }}</td>
                            <td>{{ $med->totalStock() }} {{ $med->unit }}</td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#edit-ref-medicine-modal-{{ $med->id }}">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('admin.reference-data.medicines.destroy', $med) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-3">No medicines registered.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    @push('modals')
        {{-- Add Disease Category Modal --}}
        <x-modal id="add-disease-cat-modal" title="Add Disease Category">
            <form method="POST" action="{{ route('admin.reference-data.disease-categories.store') }}">
                @csrf
                <x-form-input name="name" label="Category Name" placeholder="e.g. Infectious & Parasitic" required />
                <x-form-input name="slug" label="Slug (optional)" placeholder="auto-generated if blank" />
                <div class="d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Category</button>
                </div>
            </form>
        </x-modal>

        @foreach ($diseaseCategories as $cat)
            <x-modal id="edit-disease-cat-modal-{{ $cat->id }}" title="Edit Disease Category">
                <form method="POST" action="{{ route('admin.reference-data.disease-categories.update', $cat) }}">
                    @csrf
                    @method('PATCH')
                    <x-form-input name="name" label="Category Name" :value="$cat->name" required />
                    <x-form-input name="slug" label="Slug" :value="$cat->slug" />
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Category</button>
                    </div>
                </form>
            </x-modal>
        @endforeach

        {{-- Add Lab Service Modal --}}
        <x-modal id="add-lab-service-modal" title="Add Laboratory Service">
            <form method="POST" action="{{ route('admin.reference-data.lab-services.store') }}">
                @csrf
                <x-form-input name="code" label="Service Code" placeholder="LAB-ECG" required />
                <x-form-input name="name" label="Service Name" placeholder="12-Lead Electrocardiogram" required />
                <x-form-input name="category" label="Category" placeholder="Cardiology" />
                <div class="form-check mb-3">
                    <input type="hidden" name="is_active" value="0">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="add-lab-active" checked>
                    <label class="form-check-label" for="add-lab-active">Active Service</label>
                </div>
                <div class="d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Lab Service</button>
                </div>
            </form>
        </x-modal>

        @foreach ($labServices as $service)
            <x-modal id="edit-lab-service-modal-{{ $service->id }}" title="Edit Lab Service: {{ $service->code }}">
                <form method="POST" action="{{ route('admin.reference-data.lab-services.update', $service) }}">
                    @csrf
                    @method('PATCH')
                    <x-form-input name="code" label="Service Code" :value="$service->code" required />
                    <x-form-input name="name" label="Service Name" :value="$service->name" required />
                    <x-form-input name="category" label="Category" :value="$service->category" />
                    <div class="form-check mb-3">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="edit-lab-active-{{ $service->id }}" @checked($service->is_active)>
                        <label class="form-check-label" for="edit-lab-active-{{ $service->id }}">Active Service</label>
                    </div>
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Service</button>
                    </div>
                </form>
            </x-modal>
        @endforeach

        {{-- Add Reference Medicine Modal --}}
        <x-modal id="add-ref-medicine-modal" title="Add Medicine &amp; Stock Threshold">
            <form method="POST" action="{{ route('admin.reference-data.medicines.store') }}">
                @csrf
                <x-form-input name="name" label="Medicine Name" placeholder="Azithromycin 500mg Tablet" required />
                <div class="row">
                    <div class="col-md-6">
                        <x-form-input name="unit" label="Unit" value="tablet" required />
                    </div>
                    <div class="col-md-6">
                        <x-form-input name="stock_threshold" type="number" label="Stock Threshold" value="25" required />
                    </div>
                </div>
                <x-form-select
                    name="disease_category_id"
                    label="Disease Category Group"
                    placeholder="Select disease category..."
                    :options="$diseaseCategories->pluck('name', 'id')->all()"
                />
                <div class="d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Medicine</button>
                </div>
            </form>
        </x-modal>

        @foreach ($medicines as $med)
            <x-modal id="edit-ref-medicine-modal-{{ $med->id }}" title="Edit Medicine: {{ $med->name }}">
                <form method="POST" action="{{ route('admin.reference-data.medicines.update', $med) }}">
                    @csrf
                    @method('PATCH')
                    <x-form-input name="name" label="Medicine Name" :value="$med->name" required />
                    <div class="row">
                        <div class="col-md-6">
                            <x-form-input name="unit" label="Unit" :value="$med->unit" required />
                        </div>
                        <div class="col-md-6">
                            <x-form-input name="stock_threshold" type="number" label="Stock Threshold" :value="$med->stock_threshold" required />
                        </div>
                    </div>
                    <x-form-select
                        name="disease_category_id"
                        label="Disease Category Group"
                        placeholder="Select disease category..."
                        :options="$diseaseCategories->pluck('name', 'id')->all()"
                        :selected="$med->disease_category_id"
                    />
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Medicine</button>
                    </div>
                </form>
            </x-modal>
        @endforeach
    @endpush
</x-layout>
