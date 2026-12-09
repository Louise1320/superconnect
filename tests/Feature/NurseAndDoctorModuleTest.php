<?php

namespace Tests\Feature;

use App\Enums\Station;
use App\Enums\UserRole;
use App\Enums\VisitStatus;
use App\Models\Consultation;
use App\Models\DiseaseCategory;
use App\Models\LabRequest;
use App\Models\LabResult;
use App\Models\LabService;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\PhilhealthRecord;
use App\Models\Prescription;
use App\Models\User;
use App\Models\Visit;
use App\Models\VitalSign;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NurseAndDoctorModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_nurse_views_patient_and_philhealth_status_records_vitals_and_forwards_to_doctor(): void
    {
        $nurse = User::factory()->withRole(UserRole::Nurse)->create();
        $patient = Patient::factory()->create([
            'first_name' => 'Beatriz',
            'last_name' => 'Navarro',
            'barangay' => 'Aplaya',
        ]);
        $visit = Visit::factory()->for($patient)->atStation(Station::Nurse, VisitStatus::Waiting)->create();

        PhilhealthRecord::query()->create([
            'visit_id' => $visit->id,
            'verification_outcome' => 'newly_registered_yakap',
            'registration_slip_no' => 'PH-SLIP-777',
            'authorization_code' => 'YAKAP-777',
        ]);

        // Nurse views patient profile and PhilHealth/YAKAP clearance
        $this->actingAs($nurse)->get(route('visits.show', $visit))
            ->assertOk()
            ->assertSee('Beatriz Navarro')
            ->assertSee('Aplaya')
            ->assertSee('PH-SLIP-777')
            ->assertSee('YAKAP-777');

        // Save vitals without forwarding (advance = 0)
        $this->actingAs($nurse)->patch(route('visits.nurse', $visit), [
            'bp' => '130/85',
            'temp' => '37.5 °C',
            'pulse' => '82 bpm',
            'resp_rate' => '18 /min',
            'weight' => '58',
            'height' => '160',
            'chief_complaint' => 'Persistent headache',
            'assessment' => 'Alert, mild hypertension noted',
            'advance' => '0',
        ])->assertRedirect(route('visits.show', $visit));

        $this->assertSame(Station::Nurse->value, $visit->fresh()->current_station);
        $this->assertSame('Alert, mild hypertension noted', $visit->fresh()->vitalSign->assessment);

        // Forward to Doctor (advance = 1)
        $this->actingAs($nurse)->patch(route('visits.nurse', $visit), [
            'bp' => '130/85',
            'temp' => '37.5 °C',
            'pulse' => '82 bpm',
            'chief_complaint' => 'Persistent headache',
            'assessment' => 'Alert, mild hypertension noted',
            'advance' => '1',
        ])->assertRedirect(route('station.queue'));

        $this->assertSame(Station::Doctor->value, $visit->fresh()->current_station);
        $this->actingAs($nurse)->get(route('visits.show', $visit))->assertForbidden();
    }

    public function test_doctor_chart_displays_vitals_all_previous_visits_across_doctors_and_duplicate_lab_warning(): void
    {
        $doctorA = User::factory()->withRole(UserRole::Doctor)->create(['name' => 'Dr. Alpha']);
        $doctorB = User::factory()->withRole(UserRole::Doctor)->create(['name' => 'Dr. Beta']);

        $category = DiseaseCategory::query()->create(['name' => 'Respiratory', 'slug' => 'respiratory']);
        $labCbc = LabService::query()->create(['code' => 'LAB-CBC', 'name' => 'Complete Blood Count', 'category' => 'Hematology', 'is_active' => true]);
        $med = Medicine::query()->create(['name' => 'Cetirizine 10mg', 'unit' => 'tablet', 'stock_threshold' => 10]);

        $patient = Patient::factory()->create();

        // Two prior completed visits handled by DIFFERENT doctors
        $prev1 = Visit::factory()->for($patient)->atStation(Station::Completed, VisitStatus::Completed)->create([
            'visit_date' => now()->subDays(12)->toDateString(),
            'completed_at' => now()->subDays(12),
        ]);
        Consultation::query()->create([
            'visit_id' => $prev1->id,
            'doctor_id' => $doctorA->id,
            'diagnosis' => 'Allergic rhinitis (Dr. Alpha)',
            'disease_category_id' => $category->id,
            'treatment_notes' => 'Avoid allergens',
        ]);
        Prescription::query()->create([
            'visit_id' => $prev1->id,
            'medicine_id' => $med->id,
            'quantity' => 7,
            'instructions' => '1 tab ODHS',
        ]);

        $prev2 = Visit::factory()->for($patient)->atStation(Station::Completed, VisitStatus::Completed)->create([
            'visit_date' => now()->subDays(5)->toDateString(),
            'completed_at' => now()->subDays(5),
        ]);
        Consultation::query()->create([
            'visit_id' => $prev2->id,
            'doctor_id' => $doctorB->id,
            'diagnosis' => 'Acute bronchitis (Dr. Beta)',
            'disease_category_id' => $category->id,
            'treatment_notes' => 'Hydration and rest',
        ]);
        $prevLab = LabRequest::query()->create([
            'visit_id' => $prev2->id,
            'lab_service_id' => $labCbc->id,
            'type' => 'onsite',
            'status' => 'completed',
            'requested_by' => $doctorB->id,
        ]);
        LabResult::query()->create([
            'lab_request_id' => $prevLab->id,
            'result' => 'WBC 9.2 x10^9/L Normal',
        ]);

        // Active visit at Doctor station with vitals
        $activeVisit = Visit::factory()->for($patient)->atStation(Station::Doctor, VisitStatus::Waiting)->create();
        VitalSign::query()->create([
            'visit_id' => $activeVisit->id,
            'bp' => '118/76',
            'temp' => '37.8 °C',
            'pulse' => '88 bpm',
            'chief_complaint' => 'Productive cough',
            'assessment' => 'Mild wheezing on auscultation',
        ]);

        // Doctor A opens active visit and sees vitals, ALL previous visits (including Dr. Beta's), lab results, Rx, and duplicate lab warning
        $this->actingAs($doctorA)->get(route('visits.show', $activeVisit))
            ->assertOk()
            ->assertSee('Mild wheezing on auscultation')
            ->assertSee('All Previous Visits (2)')
            ->assertSee('Allergic rhinitis (Dr. Alpha)')
            ->assertSee('Acute bronchitis (Dr. Beta)')
            ->assertSee('WBC 9.2 x10^9/L Normal')
            ->assertSee('Cetirizine 10mg')
            ->assertSee('Recent Lab Activity (Duplicate Prevention)')
            ->assertSee('LAB-CBC');

        // Doctor CANNOT edit completed previous visit
        $this->actingAs($doctorA)->patch(route('visits.doctor', $prev1), [
            'diagnosis' => 'Tampered diagnosis',
            'treatment_notes' => 'Tampered',
        ])->assertForbidden();
    }

    public function test_doctor_can_issue_lab_requests_prescriptions_see_results_and_use_all_three_route_buttons(): void
    {
        $doctor = User::factory()->withRole(UserRole::Doctor)->create();
        $labTech = User::factory()->withRole(UserRole::Laboratory)->create();
        $category = DiseaseCategory::query()->create(['name' => 'Cardiovascular', 'slug' => 'cardiovascular']);
        $labService = LabService::query()->create(['code' => 'LAB-FBS', 'name' => 'Fasting Blood Sugar', 'category' => 'Chemistry', 'is_active' => true]);
        $medicine = Medicine::query()->create(['name' => 'Losartan 50mg', 'unit' => 'tablet', 'stock_threshold' => 10]);

        // Visit 1: Diagnosis + Onsite Lab + Send to Laboratory -> Lab encodes -> Doctor sees encoded result -> Send to Pharmacy
        $visit1 = Visit::factory()->atStation(Station::Doctor, VisitStatus::InProgress)->create();

        $this->actingAs($doctor)->patch(route('visits.doctor', $visit1), [
            'diagnosis' => 'Stage 1 Hypertension',
            'disease_category_id' => $category->id,
            'treatment_notes' => 'Monitor BP and check FBS',
            'advance' => '0',
        ])->assertRedirect(route('visits.show', $visit1));

        $this->actingAs($doctor)->post(route('visits.doctor.lab-requests.store', $visit1), [
            'lab_service_id' => $labService->id,
            'type' => 'external',
        ])->assertRedirect(route('visits.show', $visit1));

        $this->actingAs($doctor)->post(route('visits.doctor.prescriptions.store', $visit1), [
            'medicine_id' => $medicine->id,
            'quantity' => 30,
            'instructions' => '1 tablet daily',
        ])->assertRedirect(route('visits.show', $visit1));

        // Button 1: Send to Laboratory
        $this->actingAs($doctor)->patch(route('visits.doctor.route', [$visit1, 'laboratory']))
            ->assertRedirect(route('station.queue'));
        $this->assertSame(Station::Laboratory->value, $visit1->fresh()->current_station);

        // Lab encodes result & routes back to Doctor for review
        $this->actingAs($labTech)->patch(route('visits.laboratory', $visit1), [
            'result' => 'FBS 5.1 mmol/L (Normal)',
            'advance' => '1',
            'return_to' => 'doctor',
        ])->assertRedirect(route('station.queue'));

        $this->assertSame(Station::Doctor->value, $visit1->fresh()->current_station);

        // Doctor sees encoded result on screen
        $this->actingAs($doctor)->get(route('visits.show', $visit1))
            ->assertOk()
            ->assertSee('FBS 5.1 mmol/L (Normal)');

        // Button 2: Send to Pharmacy
        $this->actingAs($doctor)->patch(route('visits.doctor.route', [$visit1, 'pharmacy']))
            ->assertRedirect(route('station.queue'));
        $this->assertSame(Station::Pharmacy->value, $visit1->fresh()->current_station);

        // Visit 2: Button 3: Complete without prescription
        $visit2 = Visit::factory()->atStation(Station::Doctor, VisitStatus::InProgress)->create();
        $this->actingAs($doctor)->patch(route('visits.doctor.route', [$visit2, 'completed']), [
            'diagnosis' => 'Healthy checkup',
            'treatment_notes' => 'No medication required',
        ])->assertRedirect(route('station.queue'));

        $visit2->refresh();
        $this->assertSame(Station::Completed->value, $visit2->current_station);
        $this->assertSame(VisitStatus::Completed->value, $visit2->status);
    }
}
