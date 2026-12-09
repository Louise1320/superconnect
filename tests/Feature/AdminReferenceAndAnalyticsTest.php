<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Consultation;
use App\Models\DiseaseCategory;
use App\Models\DispensingRecord;
use App\Models\LabService;
use App\Models\Medicine;
use App\Models\User;
use App\Models\Visit;
use App\Services\DescriptiveAnalyticsService;
use Database\Seeders\DummyHistoricalDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminReferenceAndAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_reference_data_and_map_disease_categories_to_medicine_groups(): void
    {
        $admin = User::factory()->admin()->create();
        $doctor = User::factory()->withRole(UserRole::Doctor)->create();

        // Non-admin blocked by ABAC
        $this->actingAs($doctor)->get(route('admin.reference-data.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.reference-data.index'))->assertOk();

        // Disease Category CRUD
        $this->actingAs($admin)->post(route('admin.reference-data.disease-categories.store'), [
            'name' => 'Infectious Diseases',
        ])->assertRedirect(route('admin.reference-data.index'));

        $category = DiseaseCategory::query()->where('slug', 'infectious-diseases')->firstOrFail();

        $this->actingAs($admin)->patch(route('admin.reference-data.disease-categories.update', $category), [
            'name' => 'Infectious & Vector',
            'slug' => 'infectious-vector',
        ])->assertRedirect(route('admin.reference-data.index'));
        $this->assertSame('Infectious & Vector', $category->fresh()->name);

        // Lab Service CRUD
        $this->actingAs($admin)->post(route('admin.reference-data.lab-services.store'), [
            'code' => 'lab-ecg',
            'name' => '12-Lead ECG',
            'category' => 'Cardiology',
            'is_active' => '1',
        ])->assertRedirect(route('admin.reference-data.index'));

        $labService = LabService::query()->where('code', 'LAB-ECG')->firstOrFail();

        $this->actingAs($admin)->patch(route('admin.reference-data.lab-services.update', $labService), [
            'code' => 'LAB-ECG',
            'name' => '12-Lead Resting ECG',
            'category' => 'Cardiology',
            'is_active' => '0',
        ])->assertRedirect(route('admin.reference-data.index'));
        $this->assertFalse((bool) $labService->fresh()->is_active);

        // Medicine & Stock Threshold CRUD
        $this->actingAs($admin)->post(route('admin.reference-data.medicines.store'), [
            'name' => 'Azithromycin 500mg',
            'unit' => 'tablet',
            'stock_threshold' => 45,
            'disease_category_id' => $category->id,
        ])->assertRedirect(route('admin.reference-data.index'));

        $medicine = Medicine::query()->where('name', 'Azithromycin 500mg')->firstOrFail();
        $this->assertSame(45, $medicine->stock_threshold);

        $this->actingAs($admin)->patch(route('admin.reference-data.medicines.update', $medicine), [
            'name' => 'Azithromycin 500mg Tab',
            'unit' => 'tablet',
            'stock_threshold' => 60,
            'disease_category_id' => null,
        ])->assertRedirect(route('admin.reference-data.index'));
        $this->assertSame(60, $medicine->fresh()->stock_threshold);

        // Mapping disease category -> medicine group
        $this->actingAs($admin)->put(route('admin.reference-data.mappings.update'), [
            'disease_category_id' => $category->id,
            'medicine_ids' => [$medicine->id],
        ])->assertRedirect(route('admin.reference-data.index'));

        $this->assertSame($category->id, $medicine->fresh()->disease_category_id);

        // Delete records cleanly
        $this->actingAs($admin)->delete(route('admin.reference-data.medicines.destroy', $medicine))
            ->assertRedirect(route('admin.reference-data.index'));
        $this->actingAs($admin)->delete(route('admin.reference-data.lab-services.destroy', $labService))
            ->assertRedirect(route('admin.reference-data.index'));
        $this->actingAs($admin)->delete(route('admin.reference-data.disease-categories.destroy', $category))
            ->assertRedirect(route('admin.reference-data.index'));

        $this->assertNull(Medicine::query()->find($medicine->id));
        $this->assertNull(LabService::query()->find($labService->id));
        $this->assertNull(DiseaseCategory::query()->find($category->id));
        $this->assertGreaterThanOrEqual(6, AuditLog::query()->count());
    }

    public function test_admin_and_on_duty_doctor_can_view_descriptive_analytics_dashboards(): void
    {
        $admin = User::factory()->admin()->create();
        $doctor = User::factory()->withRole(UserRole::Doctor)->create();
        $offDutyDoctor = User::factory()->withRole(UserRole::Doctor)->offDuty()->create();
        $nurse = User::factory()->withRole(UserRole::Nurse)->create();

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('admin-stations-chart')
            ->assertSee('admin-status-chart')
            ->assertDontSee('Risk Heatmap');

        $this->actingAs($admin)->get(route('analytics.index'))
            ->assertOk()
            ->assertSee('sc-chart-daily-visits')
            ->assertSee('sc-chart-monthly-visits')
            ->assertSee('sc-chart-top-diseases')
            ->assertSee('sc-chart-barangay-visits')
            ->assertSee('sc-chart-station-utilization')
            ->assertSee('sc-chart-station-wait')
            ->assertDontSee('Risk Heatmap');

        $this->actingAs($doctor)->get(route('doctor.dashboard'))
            ->assertOk()
            ->assertSee('Analytics');

        $this->actingAs($doctor)->get(route('analytics.index'))
            ->assertOk()
            ->assertSee('sc-chart-daily-visits')
            ->assertSee('sc-chart-top-diseases')
            ->assertSee('sc-chart-station-wait')
            ->assertSee('Daily Patient Visits')
            ->assertSee('Monthly Patient Visits')
            ->assertSee('Top 10 Common Illnesses')
            ->assertSee('Service Utilization per Station')
            ->assertSee('Average Waiting Time per Station');

        $this->actingAs($offDutyDoctor)->get(route('analytics.index'))->assertForbidden();
        $this->actingAs($nurse)->get(route('analytics.index'))->assertForbidden();
    }

    public function test_dummy_historical_data_seeder_populates_24_months_with_seasonal_patterns_and_analytics(): void
    {
        $this->seed(DummyHistoricalDataSeeder::class);

        // ~24 months of visits, consultations, and dispensing records
        $this->assertGreaterThanOrEqual(650, Visit::query()->where('visit_no', 'like', 'H-%')->count());
        $this->assertGreaterThanOrEqual(650, Consultation::query()->count());
        $this->assertGreaterThanOrEqual(650, DispensingRecord::query()->count());

        // Distinct Digos City barangays represented across historical visits
        $barangayCount = DB::table('visits')
            ->join('patients', 'visits.patient_id', '=', 'patients.id')
            ->where('visits.visit_no', 'like', 'H-%')
            ->distinct('patients.barangay')
            ->count('patients.barangay');
        $this->assertGreaterThanOrEqual(10, $barangayCount);

        // Compare rainy dengue months (Jun-Oct) vs baseline dry months (Mar-May)
        $vectorId = DiseaseCategory::query()->where('slug', 'vector-borne')->value('id');
        $respiratoryId = DiseaseCategory::query()->where('slug', 'respiratory')->value('id');

        $junOctDengue = DB::table('consultations')
            ->join('visits', 'consultations.visit_id', '=', 'visits.id')
            ->where('consultations.disease_category_id', $vectorId)
            ->whereRaw("CAST(strftime('%m', visits.visit_date) AS INTEGER) BETWEEN 6 AND 10")
            ->count();

        $marMayDengue = DB::table('consultations')
            ->join('visits', 'consultations.visit_id', '=', 'visits.id')
            ->where('consultations.disease_category_id', $vectorId)
            ->whereRaw("CAST(strftime('%m', visits.visit_date) AS INTEGER) BETWEEN 3 AND 5")
            ->count();

        $this->assertGreaterThan($marMayDengue * 2, $junOctDengue);

        $respiratoryTotal = Consultation::query()->where('disease_category_id', $respiratoryId)->count();
        $this->assertGreaterThan(150, $respiratoryTotal);

        // DescriptiveAnalyticsService summarizes all 24 months cleanly
        $analytics = app(DescriptiveAnalyticsService::class)->summary();
        $this->assertCount(14, $analytics['dailyVisits']['labels']);
        $this->assertCount(24, $analytics['monthlyVisits']['labels']);
        $this->assertGreaterThan(0, array_sum($analytics['monthlyVisits']['values']));
        $this->assertCount(10, $analytics['topDiseases']['labels']);
        $this->assertNotEmpty($analytics['barangayVisits']['labels']);
        $this->assertGreaterThan(0, $analytics['kpis']['overall_avg_wait_min']);
    }
}
