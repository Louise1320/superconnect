<?php

namespace Tests\Feature;

use App\Enums\Station;
use App\Enums\UserRole;
use App\Enums\VisitStatus;
use App\Models\AuditLog;
use App\Models\Consultation;
use App\Models\DiseaseCategory;
use App\Models\DispensingRecord;
use App\Models\LabRequest;
use App\Models\LabResult;
use App\Models\LabService;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\User;
use App\Models\Visit;
use App\Models\VisitStationLog;
use App\Models\VitalSign;
use App\Services\AbacService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class SuperConnectWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_populates_all_required_domain_records(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(7, User::query()->count());
        foreach (UserRole::cases() as $role) {
            $this->assertDatabaseHas('users', ['role' => $role->value]);
        }

        $this->assertGreaterThanOrEqual(4, DiseaseCategory::query()->count());
        $this->assertSame(15, Medicine::query()->count());
        $this->assertGreaterThanOrEqual(15, MedicineBatch::query()->count());
        $this->assertSame(10, LabService::query()->count());
        $this->assertSame(30, Patient::query()->count());
        $this->assertGreaterThan(1, Patient::query()->distinct('barangay')->count('barangay'));
    }

    public function test_only_personnel_at_current_station_can_view_or_update_visit(): void
    {
        $nurse = User::factory()->withRole(UserRole::Nurse)->create();
        $doctor = User::factory()->withRole(UserRole::Doctor)->create();
        $admin = User::factory()->admin()->create();

        $visit = Visit::factory()->atStation(Station::Nurse, VisitStatus::Waiting)->create();

        $this->actingAs($nurse)->get(route('visits.show', $visit))->assertOk();
        $this->actingAs($doctor)->get(route('visits.show', $visit))->assertForbidden();
        $this->actingAs($admin)->get(route('visits.show', $visit))->assertForbidden();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $doctor->id,
            'action' => 'access_denied',
            'decision' => 'deny',
            'visit_id' => $visit->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'access_denied',
            'decision' => 'deny',
            'visit_id' => $visit->id,
        ]);
    }

    public function test_off_duty_inactive_and_ip_restricted_users_are_denied_by_abac(): void
    {
        $visit = Visit::factory()->atStation(Station::Philhealth, VisitStatus::Waiting)->create();

        $offDuty = User::factory()->withRole(UserRole::Philhealth)->offDuty()->create();
        $this->actingAs($offDuty)->get(route('visits.show', $visit))->assertForbidden();

        $inactive = User::factory()->withRole(UserRole::Philhealth)->inactive()->create();
        $this->actingAs($inactive)->get(route('visits.show', $visit))->assertForbidden();

        $wrongIp = User::factory()->withRole(UserRole::Philhealth)->create([
            'allowed_ip' => '10.20.30.40',
        ]);
        $this->actingAs($wrongIp)->get(route('visits.show', $visit))->assertForbidden();
    }

    public function test_full_visit_workflow_with_laboratory_encryption_batch_deduction_and_audit_redaction(): void
    {
        $registration = User::factory()->withRole(UserRole::Registration)->create();
        $philhealth = User::factory()->withRole(UserRole::Philhealth)->create();
        $nurse = User::factory()->withRole(UserRole::Nurse)->create();
        $doctor = User::factory()->withRole(UserRole::Doctor)->create();
        $lab = User::factory()->withRole(UserRole::Laboratory)->create();
        $pharmacy = User::factory()->withRole(UserRole::Pharmacy)->create();

        $category = DiseaseCategory::query()->create(['name' => 'Respiratory', 'slug' => 'respiratory']);
        $labService = LabService::query()->create(['code' => 'LAB-CBC', 'name' => 'CBC', 'category' => 'Hematology', 'is_active' => true]);

        $medicine = Medicine::query()->create([
            'name' => 'Amoxicillin 500mg',
            'unit' => 'capsule',
            'stock_threshold' => 10,
            'disease_category_id' => $category->id,
        ]);

        $batch = MedicineBatch::query()->create([
            'medicine_id' => $medicine->id,
            'batch_no' => 'AMX-TEST-01',
            'quantity' => 50,
            'expiry_date' => now()->addMonths(6)->toDateString(),
        ]);

        // 1. Registration creates patient & shared Visit (routes to PhilHealth/YAKAP)
        $this->actingAs($registration)->post(route('patients.store'), [
            'first_name' => 'Mateo',
            'last_name' => 'Alvarez',
            'birthdate' => '1990-05-15',
            'sex' => 'male',
            'contact_no' => '0917-000-9999',
            'barangay' => 'Zone 1',
            'address' => 'Purok 2, Brgy. Zone 1, Digos City',
            'visit_type' => 'yakap',
            'create_visit' => '1',
        ])->assertRedirect();

        $patient = Patient::query()->firstOrFail();
        $visit = Visit::query()->firstOrFail();

        $this->assertSame(Station::Philhealth->value, $visit->current_station);
        $this->assertSame(2, VisitStationLog::query()->where('visit_id', $visit->id)->count());

        // Verify patient contact_no encrypted at rest
        $rawPatient = DB::table('patients')->where('id', $patient->id)->first();
        $this->assertNotSame('0917-000-9999', $rawPatient->contact_no);
        $this->assertSame('0917-000-9999', $patient->contact_no);

        // 2. PhilHealth / YAKAP window records outcome & transaction -> routes to Nurse
        $this->actingAs($philhealth)->patch(route('visits.philhealth', $visit), [
            'verification_outcome' => 'newly_registered_yakap',
            'remaining_balance' => 1500.00,
            'transaction_amount' => 300.00,
            'transaction_description' => 'YAKAP Initial Consultation Benefit',
            'advance' => '1',
        ])->assertRedirect(route('station.queue'));

        $this->assertSame(Station::Nurse->value, $visit->fresh()->current_station);
        $this->assertDatabaseHas('philhealth_records', [
            'visit_id' => $visit->id,
            'verification_outcome' => 'newly_registered_yakap',
        ]);
        $this->assertDatabaseHas('philhealth_transactions', [
            'visit_id' => $visit->id,
            'patient_id' => $patient->id,
        ]);

        // 3. Nurse records vital_signs & encrypted assessment -> routes to Doctor
        $this->actingAs($nurse)->patch(route('visits.nurse', $visit), [
            'bp' => '120/80',
            'temp' => '38.1 °C',
            'pulse' => '86 bpm',
            'chief_complaint' => 'Fever and sore throat',
            'assessment' => 'Confidential triage observation',
            'advance' => '1',
        ])->assertRedirect(route('station.queue'));

        $this->assertSame(Station::Doctor->value, $visit->fresh()->current_station);
        $this->assertInstanceOf(VitalSign::class, $visit->fresh()->vitalSign);

        // 4. Doctor records encrypted consultation, orders LabRequest & Prescription -> routes to Laboratory
        $this->actingAs($doctor)->patch(route('visits.doctor', $visit), [
            'diagnosis' => 'Acute tonsillopharyngitis',
            'disease_category_id' => $category->id,
            'treatment_notes' => 'Oral antibiotic course and hydration',
            'needs_laboratory' => '1',
            'lab_service_id' => $labService->id,
            'lab_type' => 'onsite',
            'medicine_id' => $medicine->id,
            'prescription_quantity' => 15,
            'prescription_instructions' => '1 cap TID x 5 days',
            'advance' => '1',
        ])->assertRedirect(route('station.queue'));

        $this->assertSame(Station::Laboratory->value, $visit->fresh()->current_station);
        $consultation = Consultation::query()->where('visit_id', $visit->id)->firstOrFail();
        $labRequest = LabRequest::query()->where('visit_id', $visit->id)->firstOrFail();

        // 5. Laboratory encodes encrypted LabResult -> routes to Pharmacy
        $this->actingAs($lab)->patch(route('visits.laboratory', $visit), [
            'result' => 'WBC 11.8 x10^9/L, Platelet normal',
            'advance' => '1',
        ])->assertRedirect(route('station.queue'));

        $this->assertSame(Station::Pharmacy->value, $visit->fresh()->current_station);
        $labResult = LabResult::query()->where('lab_request_id', $labRequest->id)->firstOrFail();

        // 6. Pharmacy dispenses Prescription from batch, creates DispensingRecord, marks Visit completed
        $this->actingAs($pharmacy)->patch(route('visits.pharmacy', $visit), [
            'pharmacy_notes' => 'Dispensed full antibiotic course with counseling.',
            'advance' => '1',
        ])->assertRedirect(route('station.queue'));

        $visit->refresh();
        $batch->refresh();

        $this->assertSame(Station::Completed->value, $visit->current_station);
        $this->assertSame(VisitStatus::Completed->value, $visit->status);
        $this->assertSame(35, $batch->quantity);
        $this->assertSame(1, DispensingRecord::query()->where('medicine_id', $medicine->id)->count());

        // Verify sensitive clinical fields are encrypted at rest in raw DB
        $rawConsultation = DB::table('consultations')->where('id', $consultation->id)->first();
        $rawLabResult = DB::table('lab_results')->where('id', $labResult->id)->first();
        $this->assertNotSame('Acute tonsillopharyngitis', $rawConsultation->diagnosis);
        $this->assertNotSame('WBC 11.8 x10^9/L, Platelet normal', $rawLabResult->result);
        $this->assertSame('Acute tonsillopharyngitis', $consultation->diagnosis);
        $this->assertSame('WBC 11.8 x10^9/L, Platelet normal', $labResult->result);

        // Verify audit logs redacted encrypted values and recorded forward action
        $doctorLog = AuditLog::query()
            ->where('user_id', $doctor->id)
            ->where('visit_id', $visit->id)
            ->where('action', 'update')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('[ENCRYPTED_REDACTED]', $doctorLog->details['changes']['diagnosis']);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $doctor->id,
            'visit_id' => $visit->id,
            'action' => 'forward',
        ]);
    }

    public function test_doctor_can_route_directly_to_pharmacy_when_lab_not_needed(): void
    {
        $doctor = User::factory()->withRole(UserRole::Doctor)->create();
        $visit = Visit::factory()->atStation(Station::Doctor, VisitStatus::InProgress)->create();

        $this->actingAs($doctor)->patch(route('visits.doctor', $visit), [
            'diagnosis' => 'Tension headache',
            'treatment_notes' => 'Rest and hydration',
            'needs_laboratory' => '0',
            'advance' => '1',
        ])->assertRedirect(route('station.queue'));

        $this->assertSame(Station::Pharmacy->value, $visit->fresh()->current_station);
    }

    public function test_admin_analytics_dashboard_and_polling_endpoints_enforce_abac(): void
    {
        $admin = User::factory()->admin()->create();
        $nurse = User::factory()->withRole(UserRole::Nurse)->create();
        $offDutyNurse = User::factory()->withRole(UserRole::Nurse)->offDuty()->create();

        Visit::factory()->atStation(Station::Nurse, VisitStatus::Waiting)->create();

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('admin-stations-chart', false)
            ->assertSee('admin-status-chart', false);

        $this->actingAs($admin)->getJson(route('poll.admin-metrics'))
            ->assertOk()
            ->assertJsonPath('authorized', true);

        $this->actingAs($nurse)->getJson(route('poll.admin-metrics'))->assertForbidden();

        $this->actingAs($nurse)->getJson(route('poll.station-queue'))
            ->assertOk()
            ->assertJsonPath('authorized', true)
            ->assertJsonPath('station', 'nurse')
            ->assertJsonCount(1, 'visits');

        $this->actingAs($offDutyNurse)->getJson(route('poll.station-queue'))->assertForbidden();
        $this->actingAs($admin)->getJson(route('poll.station-queue'))->assertForbidden();
    }

    public function test_each_role_redirects_to_own_dashboard_on_login_and_cross_role_access_is_denied_and_logged(): void
    {
        foreach (UserRole::cases() as $role) {
            $user = User::factory()->withRole($role)->create();

            $response = $this->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'password',
            ]);

            $response->assertRedirect(route($role->dashboardRouteName(), absolute: false));
            $this->actingAs($user)->get(route($role->dashboardRouteName()))->assertOk();

            $otherRoute = $role === UserRole::Doctor ? 'nurse.dashboard' : 'doctor.dashboard';
            $this->actingAs($user)->get(route($otherRoute))->assertForbidden();

            $this->assertDatabaseHas('audit_logs', [
                'user_id' => $user->id,
                'action' => 'access_denied',
                'decision' => 'deny',
            ]);

            $this->post(route('logout'));
        }
    }

    public function test_nurse_cannot_open_visit_at_doctor_station_and_access_flips_when_forwarded(): void
    {
        $nurse = User::factory()->withRole(UserRole::Nurse)->create();
        $doctor = User::factory()->withRole(UserRole::Doctor)->create();

        $visitAtDoctor = Visit::factory()->atStation(Station::Doctor, VisitStatus::Waiting)->create();
        $this->actingAs($nurse)->get(route('visits.show', $visitAtDoctor))->assertForbidden();

        // Start a visit at Nurse station: Nurse can open it, Doctor cannot
        $visit = Visit::factory()->atStation(Station::Nurse, VisitStatus::Waiting)->create();
        $this->actingAs($nurse)->get(route('visits.show', $visit))->assertOk();
        $this->actingAs($doctor)->get(route('visits.show', $visit))->assertForbidden();

        // Forward visit from Nurse to Doctor
        $this->actingAs($nurse)->patch(route('visits.nurse', $visit), [
            'bp' => '120/80',
            'temp' => '37.0 °C',
            'pulse' => '76 bpm',
            'chief_complaint' => 'Mild cough',
            'advance' => '1',
        ])->assertRedirect(route('station.queue'));

        $this->assertSame(Station::Doctor->value, $visit->fresh()->current_station);

        // Immediately after forwarding, access flips: Nurse is denied, Doctor is allowed
        $this->actingAs($nurse)->get(route('visits.show', $visit))->assertForbidden();
        $this->actingAs($doctor)->get(route('visits.show', $visit))->assertOk();
    }

    public function test_prescription_lab_consultation_policies_and_doctor_continuity_of_care(): void
    {
        $admin = User::factory()->admin()->create();
        $doctor = User::factory()->withRole(UserRole::Doctor)->create();
        $pharmacist = User::factory()->withRole(UserRole::Pharmacy)->create();
        $offDutyPharmacist = User::factory()->withRole(UserRole::Pharmacy)->offDuty()->create();
        $labTech = User::factory()->withRole(UserRole::Laboratory)->create();

        $patient = Patient::factory()->create();
        $medicine = Medicine::query()->create(['name' => 'Paracetamol', 'unit' => 'tablet', 'stock_threshold' => 10]);
        $labService = LabService::query()->create(['code' => 'LAB-UA', 'name' => 'Urinalysis', 'category' => 'Microscopy', 'is_active' => true]);

        // Completed previous visit for continuity of care
        $previousVisit = Visit::factory()->for($patient)->atStation(Station::Completed, VisitStatus::Completed)->create([
            'visit_date' => now()->subDays(10)->toDateString(),
            'completed_at' => now()->subDays(10),
        ]);
        $prevConsultation = Consultation::query()->create([
            'visit_id' => $previousVisit->id,
            'doctor_id' => $doctor->id,
            'diagnosis' => 'Prior viral URTI',
            'treatment_notes' => 'Supportive fluids',
        ]);

        // Active visit at Doctor station
        $activeVisit = Visit::factory()->for($patient)->atStation(Station::Doctor, VisitStatus::InProgress)->create();
        $prescription = Prescription::query()->create([
            'visit_id' => $activeVisit->id,
            'medicine_id' => $medicine->id,
            'quantity' => 10,
            'instructions' => 'Take PRN',
        ]);
        $labRequest = LabRequest::query()->create([
            'visit_id' => $activeVisit->id,
            'lab_service_id' => $labService->id,
            'type' => 'onsite',
            'status' => 'pending',
            'requested_by' => $doctor->id,
        ]);

        // Doctor can view active chart AND completed previous visit for continuity of care
        $this->actingAs($doctor)->get(route('visits.show', $activeVisit))
            ->assertOk()
            ->assertSee('Prior viral URTI');
        $this->assertTrue(Gate::forUser($doctor)->allows('viewContinuity', $previousVisit));

        // Admin cannot view diagnosis/treatment details by default
        $this->assertFalse(Gate::forUser($admin)->allows('view', $prevConsultation));
        $this->assertFalse(Gate::forUser($admin)->allows('view', $activeVisit));

        // Pharmacist CANNOT view prescription while visit is still at doctor station
        $this->assertFalse(Gate::forUser($pharmacist)->allows('view', $prescription));

        // Move visit to laboratory: labTech can update LabRequest, pharmacist still denied
        $activeVisit->update(['current_station' => Station::Laboratory->value]);
        $this->assertTrue(Gate::forUser($labTech)->allows('update', $labRequest->fresh()));
        $this->assertFalse(Gate::forUser($pharmacist)->allows('view', $prescription->fresh()));

        // Move visit to pharmacy: on-duty pharmacist allowed, off-duty pharmacist denied
        $activeVisit->update(['current_station' => Station::Pharmacy->value]);
        $this->assertTrue(Gate::forUser($pharmacist)->allows('view', $prescription->fresh()));
        $this->assertTrue(Gate::forUser($pharmacist)->allows('dispense', $prescription->fresh()));
        $this->assertFalse(Gate::forUser($offDutyPharmacist)->allows('view', $prescription->fresh()));
    }

    public function test_admin_user_management_audit_filters_and_abac_policy_settings(): void
    {
        $admin = User::factory()->admin()->create();
        $nurse = User::factory()->withRole(UserRole::Nurse)->offDuty()->create();
        $visit = Visit::factory()->atStation(Station::Nurse, VisitStatus::Waiting)->create();

        // Admin creates a new staff user
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'New Lab Tech',
            'email' => 'newlab@superconnect.test',
            'password' => 'password123',
            'role' => UserRole::Laboratory->value,
            'assigned_station' => Station::Laboratory->value,
            'duty_status' => 'on_duty',
            'is_active' => '1',
        ])->assertRedirect(route('admin.users.index'));

        $created = User::query()->where('email', 'newlab@superconnect.test')->firstOrFail();
        $this->assertTrue($created->is_active);

        // Admin deactivates the user -> ABAC denies access
        $this->actingAs($admin)->patch(route('admin.users.toggle-active', $created))
            ->assertRedirect(route('admin.users.index'));
        $this->assertFalse($created->fresh()->is_active);
        $this->actingAs($created->fresh())->get(route('station.queue'))->assertForbidden();

        // Admin views ABAC settings and toggles enforce_duty_status = false
        $this->actingAs($admin)->get(route('admin.abac-settings.edit'))->assertOk();
        $this->actingAs($admin)->patch(route('admin.abac-settings.update'), [
            'enforce_clinic_hours' => '0',
            'allowed_start_hour' => 6,
            'allowed_end_hour' => 22,
            'enforce_duty_status' => '0',
            'enforce_ip_restriction' => '1',
            'deny_admin_clinical_details' => '1',
            'allow_doctor_continuity_of_care' => '1',
        ])->assertRedirect(route('admin.abac-settings.edit'));

        // Off-duty nurse can now open visit because admin toggled enforce_duty_status = false
        $this->actingAs($nurse)->get(route('visits.show', $visit))->assertOk();

        // When clinic hours are enforced and request time is 23:00 (outside 6..22), AbacService denies
        $this->actingAs($admin)->patch(route('admin.abac-settings.update'), [
            'enforce_clinic_hours' => '1',
            'allowed_start_hour' => 6,
            'allowed_end_hour' => 22,
            'enforce_duty_status' => '1',
            'enforce_ip_restriction' => '1',
            'deny_admin_clinical_details' => '1',
            'allow_doctor_continuity_of_care' => '1',
        ])->assertRedirect(route('admin.abac-settings.edit'));

        $abac = app(AbacService::class);
        $afterHours = $abac->computeDecision($created->fresh()->forceFill(['is_active' => true]), 'view_station_queue', null, [
            'time' => now()->setTime(23, 0),
        ]);
        $this->assertFalse($afterHours->allowed);

        // Admin filters audit logs by decision=deny
        $this->actingAs($admin)->get(route('admin.audit-logs.index', ['decision' => 'deny']))
            ->assertOk()
            ->assertSee('DENY');
    }
}
