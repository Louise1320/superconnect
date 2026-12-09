<x-layout title="Staff & Stations" page-title="Staff &amp; ABAC Station Access">
    <x-page-header
        title="Staff &amp; Station Assignments"
        subtitle="Create staff accounts, activate or deactivate access, and assign role, station, duty status, and terminal IP locks."
    >
        <x-slot:actions>
            <button
                type="button"
                class="btn btn-primary"
                data-bs-toggle="modal"
                data-bs-target="#create-user-modal"
            >
                <i class="bi bi-person-plus me-1" aria-hidden="true"></i>
                Create User
            </button>
        </x-slot:actions>
    </x-page-header>

    <x-data-table
        :columns="['Staff Member', 'Role', 'Assigned Station', 'Duty Status', 'Account Active', 'Allowed IP', ['label' => 'Manage', 'class' => 'text-end']]"
        :rows="$users"
        :search-action="route('admin.users.index')"
        :search-value="$search"
        search-placeholder="Search staff name, email, or role..."
    >
        @foreach ($users as $staff)
            <tr>
                <td>
                    <div class="fw-semibold text-dark">{{ $staff->name }}</div>
                    <div class="text-muted small">{{ $staff->email }}</div>
                </td>
                <td>{{ $staff->roleLabel() }}</td>
                <td>
                    <x-station-badge :station="$staff->stationLabel()" :variant="$staff->roleEnum()->stationVariant()" />
                </td>
                <td>
                    <x-status-badge
                        :status="$staff->isOnDuty() ? 'completed' : 'waiting'"
                        :label="$staff->isOnDuty() ? 'On Duty' : 'Off Duty'"
                        size="sm"
                    />
                </td>
                <td>
                    <x-status-badge
                        :status="$staff->isAccountActive() ? 'completed' : 'out-of-stock'"
                        :label="$staff->isAccountActive() ? 'Active' : 'Inactive'"
                        size="sm"
                    />
                </td>
                <td class="small text-muted">{{ $staff->allowed_ip ?: 'Any LAN IP' }}</td>
                <td class="text-end">
                    <div class="d-inline-flex align-items-center gap-1">
                        @if (auth()->id() !== $staff->id)
                            <form method="POST" action="{{ route('admin.users.toggle-active', $staff) }}">
                                @csrf
                                @method('PATCH')
                                <button
                                    type="submit"
                                    class="btn btn-sm {{ $staff->isAccountActive() ? 'btn-outline-danger' : 'btn-outline-success' }}"
                                >
                                    {{ $staff->isAccountActive() ? 'Deactivate' : 'Activate' }}
                                </button>
                            </form>
                        @endif
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-primary"
                            data-bs-toggle="modal"
                            data-bs-target="#edit-user-modal-{{ $staff->id }}"
                        >
                            Configure
                        </button>
                    </div>
                </td>
            </tr>
        @endforeach
    </x-data-table>

    @push('modals')
        <x-modal id="create-user-modal" title="Create Staff Account" subtitle="Assign initial role, station, and ABAC attributes">
            <form method="POST" action="{{ route('admin.users.store') }}">
                @csrf

                <x-form-input name="name" label="Full Name" required />
                <x-form-input name="email" type="email" label="Email Address" required />
                <x-form-input name="password" type="password" label="Initial Password" hint="Minimum 8 characters." required />

                <div class="row">
                    <div class="col-md-6">
                        <x-form-select
                            name="role"
                            label="Role"
                            :options="collect($roles)->mapWithKeys(fn ($r) => [$r->value => $r->label()])->all()"
                            selected="registration"
                            required
                        />
                    </div>
                    <div class="col-md-6">
                        <x-form-select
                            name="assigned_station"
                            label="Assigned Station"
                            placeholder="None (Admin only)"
                            :options="collect($stations)->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()"
                            selected="registration"
                        />
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <x-form-select
                            name="duty_status"
                            label="Initial Duty Status"
                            :options="['on_duty' => 'On Duty', 'off_duty' => 'Off Duty']"
                            selected="on_duty"
                            required
                        />
                    </div>
                    <div class="col-md-6">
                        <x-form-input name="allowed_ip" label="Allowed IP (Optional)" placeholder="127.0.0.1" />
                    </div>
                </div>

                <div class="form-check mb-3">
                    <input type="hidden" name="is_active" value="0">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="create-is-active" checked>
                    <label class="form-check-label" for="create-is-active">Account Active</label>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create User</button>
                </div>
            </form>
        </x-modal>

        @foreach ($users as $staff)
            <x-modal id="edit-user-modal-{{ $staff->id }}" title="ABAC Attributes: {{ $staff->name }}" subtitle="{{ $staff->email }}">
                <form method="POST" action="{{ route('admin.users.update', $staff) }}">
                    @csrf
                    @method('PATCH')

                    <x-form-select
                        name="role"
                        label="Role"
                        :options="collect($roles)->mapWithKeys(fn ($r) => [$r->value => $r->label()])->all()"
                        :selected="$staff->role"
                        required
                    />

                    <x-form-select
                        name="assigned_station"
                        label="Assigned Station"
                        placeholder="None (Admin only)"
                        :options="collect($stations)->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()"
                        :selected="$staff->assigned_station"
                    />

                    <x-form-input
                        name="station"
                        label="Station Desk / Room Label"
                        :value="$staff->station"
                        placeholder="e.g. Doctor Consultation Room"
                    />

                    <x-form-select
                        name="duty_status"
                        label="Duty Status"
                        :options="['on_duty' => 'On Duty', 'off_duty' => 'Off Duty']"
                        :selected="$staff->duty_status"
                        required
                    />

                    <x-form-input
                        name="allowed_ip"
                        label="Allowed Terminal IP (Optional)"
                        :value="$staff->allowed_ip"
                        placeholder="e.g. 127.0.0.1"
                        hint="Leave blank to allow any clinic LAN IP."
                    />

                    <div class="form-check mb-3">
                        <input type="hidden" name="is_active" value="0">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            name="is_active"
                            value="1"
                            id="active-{{ $staff->id }}"
                            @checked($staff->is_active)
                        >
                        <label class="form-check-label" for="active-{{ $staff->id }}">
                            Account Active (is_active)
                        </label>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save ABAC Settings</button>
                    </div>
                </form>
            </x-modal>
        @endforeach
    @endpush
</x-layout>
