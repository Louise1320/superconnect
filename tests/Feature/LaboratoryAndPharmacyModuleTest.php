<?php

namespace Tests\Feature;

use App\Enums\Station;
use App\Enums\UserRole;
use App\Enums\VisitStatus;
use App\Models\DispensingRecord;
use App\Models\LabRequest;
use App\Models\LabResult;
use App\Models\LabService;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Prescription;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LaboratoryAndPharmacyModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_laboratory_lists_onsite_and_external_requests_updates_status_encrypts_results_and_returns_visit_to_doctor_when_all_completed(): void
    {
        $doctor = User::factory()->withRole(UserRole::Doctor)->create();
        $labTech = User::factory()->withRole(UserRole::Laboratory)->create();
        $nurse = User::factory()->withRole(UserRole::Nurse)->create();

        $cbc = LabService::query()->create(['code' => 'LAB-CBC', 'name' => 'Complete Blood Count', 'category' => 'Hematology', 'is_active' => true]);
        $xray = LabService::query()->create(['code' => 'LAB-XRAY', 'name' => 'Chest X-Ray PA', 'category' => 'Imaging', 'is_active' => true]);

        $visit = Visit::factory()->atStation(Station::Doctor, VisitStatus::InProgress)->create();

        $this->actingAs($doctor)->post(route('visits.doctor.lab-requests.store', $visit), [
            'lab_service_id' => $cbc->id,
            'type' => 'onsite',
        ])->assertRedirect();

        $this->actingAs($doctor)->post(route('visits.doctor.lab-requests.store', $visit), [
            'lab_service_id' => $xray->id,
            'type' => 'external',
        ])->assertRedirect();

        $this->actingAs($doctor)->patch(route('visits.doctor.route', [$visit, 'laboratory']))
            ->assertRedirect(route('station.queue'));

        $this->actingAs($nurse)->get(route('laboratory.requests.index'))->assertForbidden();

        $this->actingAs($labTech)->get(route('laboratory.requests.index'))
            ->assertOk()
            ->assertSee('LAB-CBC')
            ->assertSee('LAB-XRAY')
            ->assertSee('Onsite')
            ->assertSee('External');

        $onsiteReq = LabRequest::query()->where('visit_id', $visit->id)->where('type', 'onsite')->firstOrFail();
        $externalReq = LabRequest::query()->where('visit_id', $visit->id)->where('type', 'external')->firstOrFail();

        // Update onsite request to in_progress first
        $this->actingAs($labTech)->patch(route('laboratory.requests.update', $onsiteReq), [
            'status' => 'in_progress',
            'result' => '',
        ])->assertRedirect(route('laboratory.requests.index'));

        $this->assertSame('in_progress', $onsiteReq->fresh()->status);
        $this->assertSame(Station::Laboratory->value, $visit->fresh()->current_station);

        // Complete onsite request while external request is still pending -> visit remains at laboratory
        $this->actingAs($labTech)->patch(route('laboratory.requests.update', $onsiteReq), [
            'status' => 'completed',
            'result' => 'Hgb 138 g/L, WBC 7.4',
        ])->assertRedirect(route('laboratory.requests.index'));

        $this->assertSame('completed', $onsiteReq->fresh()->status);
        $this->assertSame(Station::Laboratory->value, $visit->fresh()->current_station);

        $rawResult = DB::table('lab_results')->where('lab_request_id', $onsiteReq->id)->value('result');
        $this->assertNotSame('Hgb 138 g/L, WBC 7.4', $rawResult);
        $this->assertSame('Hgb 138 g/L, WBC 7.4', LabResult::query()->where('lab_request_id', $onsiteReq->id)->firstOrFail()->result);

        // Complete final (external) request -> automatically returns visit to Doctor!
        $this->actingAs($labTech)->patch(route('laboratory.requests.update', $externalReq), [
            'status' => 'completed',
            'result' => 'No active cardiopulmonary infiltrates',
        ])->assertRedirect(route('laboratory.requests.index'));

        $visit->refresh();
        $this->assertSame(Station::Doctor->value, $visit->current_station);

        $this->actingAs($doctor)->get(route('visits.show', $visit))
            ->assertOk()
            ->assertSee('Hgb 138 g/L, WBC 7.4')
            ->assertSee('No active cardiopulmonary infiltrates');
    }

    public function test_pharmacy_fefo_dispensing_stock_in_and_overstock_prevention(): void
    {
        $pharmacist = User::factory()->withRole(UserRole::Pharmacy)->create();
        $medicine = Medicine::query()->create(['name' => 'Amoxicillin 500mg', 'unit' => 'capsule', 'stock_threshold' => 15]);

        // Stock-in late batch first, then early-expiry batch second
        $this->actingAs($pharmacist)->get(route('medications.stock-in'))->assertOk();

        $this->actingAs($pharmacist)->post(route('medications.stock-in.store'), [
            'medicine_id' => $medicine->id,
            'batch_no' => 'BATCH-LATE',
            'quantity' => 20,
            'expiry_date' => now()->addDays(180)->toDateString(),
        ])->assertRedirect(route('medications.index'));

        $this->actingAs($pharmacist)->post(route('medications.stock-in.store'), [
            'medicine_id' => $medicine->id,
            'batch_no' => 'BATCH-EARLY',
            'quantity' => 10,
            'expiry_date' => now()->addDays(40)->toDateString(),
        ])->assertRedirect(route('medications.index'));

        $earlyBatch = MedicineBatch::query()->where('batch_no', 'BATCH-EARLY')->firstOrFail();
        $lateBatch = MedicineBatch::query()->where('batch_no', 'BATCH-LATE')->firstOrFail();

        // Visit 1 prescribes 15 capsules -> FEFO consumes all 10 from BATCH-EARLY then 5 from BATCH-LATE
        $visit1 = Visit::factory()->atStation(Station::Pharmacy, VisitStatus::Waiting)->create();
        $rx1 = Prescription::query()->create([
            'visit_id' => $visit1->id,
            'medicine_id' => $medicine->id,
            'quantity' => 15,
            'instructions' => '1 cap TID x 5d',
        ]);

        $this->actingAs($pharmacist)->get(route('visits.show', $visit1))
            ->assertOk()
            ->assertSee('Amoxicillin 500mg')
            ->assertSee('1 cap TID x 5d');

        $this->actingAs($pharmacist)->patch(route('visits.pharmacy', $visit1), [
            'pharmacy_notes' => 'FEFO dispensed',
            'advance' => '1',
        ])->assertRedirect(route('station.queue'));

        $this->assertSame(0, $earlyBatch->fresh()->quantity);
        $this->assertSame(15, $lateBatch->fresh()->quantity);
        $this->assertSame(Station::Completed->value, $visit1->fresh()->current_station);
        $this->assertSame(VisitStatus::Completed->value, $visit1->fresh()->status);

        $this->assertDatabaseHas('dispensing_records', [
            'prescription_id' => $rx1->id,
            'batch_id' => $earlyBatch->id,
            'quantity' => 10,
        ]);
        $this->assertDatabaseHas('dispensing_records', [
            'prescription_id' => $rx1->id,
            'batch_id' => $lateBatch->id,
            'quantity' => 5,
        ]);

        // Visit 2 requests 30 capsules when only 15 remain -> prevented by validation error
        $visit2 = Visit::factory()->atStation(Station::Pharmacy, VisitStatus::InProgress)->create();
        Prescription::query()->create([
            'visit_id' => $visit2->id,
            'medicine_id' => $medicine->id,
            'quantity' => 30,
            'instructions' => '1 cap TID',
        ]);

        $this->actingAs($pharmacist)->from(route('visits.show', $visit2))
            ->patch(route('visits.pharmacy', $visit2), ['advance' => '1'])
            ->assertSessionHasErrors('pharmacy_notes');

        $this->assertSame(15, $lateBatch->fresh()->quantity);
        $this->assertSame(Station::Pharmacy->value, $visit2->fresh()->current_station);
    }

    public function test_pharmacy_inventory_displays_all_status_badges_90_day_expiry_top_dispensed_and_forecast_placeholder(): void
    {
        $pharmacist = User::factory()->withRole(UserRole::Pharmacy)->create();

        $availableMed = Medicine::query()->create(['name' => 'Cetirizine 10mg', 'unit' => 'tablet', 'stock_threshold' => 20]);
        $availableBatch = MedicineBatch::query()->create([
            'medicine_id' => $availableMed->id,
            'batch_no' => 'CET-100',
            'quantity' => 80,
            'expiry_date' => now()->addDays(240)->toDateString(),
        ]);

        $lowMed = Medicine::query()->create(['name' => 'Salbutamol Syrup', 'unit' => 'bottle', 'stock_threshold' => 25]);
        MedicineBatch::query()->create([
            'medicine_id' => $lowMed->id,
            'batch_no' => 'SAL-LOW',
            'quantity' => 10,
            'expiry_date' => now()->addDays(180)->toDateString(),
        ]);

        Medicine::query()->create(['name' => 'Metformin 500mg', 'unit' => 'tablet', 'stock_threshold' => 30]);

        $nearExpiryMed = Medicine::query()->create(['name' => 'Azithromycin 500mg', 'unit' => 'tablet', 'stock_threshold' => 10]);
        MedicineBatch::query()->create([
            'medicine_id' => $nearExpiryMed->id,
            'batch_no' => 'AZI-60D',
            'quantity' => 40,
            'expiry_date' => now()->addDays(60)->toDateString(),
        ]);

        $visit = Visit::factory()->atStation(Station::Completed, VisitStatus::Completed)->create();
        $rx = Prescription::query()->create([
            'visit_id' => $visit->id,
            'medicine_id' => $availableMed->id,
            'quantity' => 12,
        ]);
        DispensingRecord::query()->create([
            'prescription_id' => $rx->id,
            'medicine_id' => $availableMed->id,
            'batch_id' => $availableBatch->id,
            'quantity' => 12,
            'dispensed_by' => $pharmacist->id,
        ]);

        $this->assertTrue($nearExpiryMed->isNearExpiry(90));
        $this->assertTrue($lowMed->isLowStock());

        $this->actingAs($pharmacist)->get(route('medications.index'))
            ->assertOk()
            ->assertSee('Available')
            ->assertSee('Low-stock')
            ->assertSee('Out-of-stock')
            ->assertSee('Near-expiry')
            ->assertSee('Top Dispensed Medicines')
            ->assertSee('Cetirizine 10mg')
            ->assertSee('Forecast / Stock-depletion estimate')
            ->assertSee('to be built later');
    }
}
