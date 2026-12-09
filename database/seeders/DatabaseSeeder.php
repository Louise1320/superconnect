<?php

namespace Database\Seeders;

use App\Enums\RecordSensitivity;
use App\Enums\Station;
use App\Enums\VisitStatus;
use App\Models\AuditLog;
use App\Models\Consultation;
use App\Models\DiseaseCategory;
use App\Models\LabRequest;
use App\Models\LabService;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\PhilhealthRecord;
use App\Models\Prescription;
use App\Models\User;
use App\Models\Visit;
use App\Models\VisitStationLog;
use App\Models\VitalSign;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with synthetic Super Health Digos data.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            DiseaseCategorySeeder::class,
            LabServiceSeeder::class,
            MedicineSeeder::class,
            PatientSeeder::class,
        ]);

        if (Visit::query()->count() > 0) {
            return;
        }

        $users = User::query()->get()->keyBy('role');
        $patients = Patient::query()->orderBy('id')->take(7)->get()->values();
        $respiratoryId = DiseaseCategory::query()->where('slug', 'respiratory')->value('id');
        $cardioId = DiseaseCategory::query()->where('slug', 'cardiovascular')->value('id');
        $cbcId = LabService::query()->where('code', 'LAB-CBC')->value('id');
        $amox = Medicine::query()->where('name', 'like', 'Amoxicillin%')->first();
        $pcm = Medicine::query()->where('name', 'like', 'Paracetamol%')->first();

        $todayPrefix = 'V-'.now()->format('Ymd');

        // 1. Registration
        $v1 = Visit::query()->create([
            'patient_id' => $patients[0]->id,
            'visit_no' => "{$todayPrefix}-001",
            'visit_date' => now()->toDateString(),
            'current_station' => Station::Registration->value,
            'status' => VisitStatus::Waiting->value,
            'visit_type' => 'yakap',
            'opened_by' => $users['registration']->id,
            'queue_started_at' => now()->subMinutes(15),
        ]);
        VisitStationLog::query()->create([
            'visit_id' => $v1->id,
            'station' => Station::Registration->value,
            'received_at' => now()->subMinutes(15),
        ]);

        // 2. PhilHealth / YAKAP
        $v2 = Visit::query()->create([
            'patient_id' => $patients[1]->id,
            'visit_no' => "{$todayPrefix}-002",
            'visit_date' => now()->toDateString(),
            'current_station' => Station::Philhealth->value,
            'status' => VisitStatus::Waiting->value,
            'visit_type' => 'yakap',
            'opened_by' => $users['registration']->id,
            'queue_started_at' => now()->subMinutes(28),
        ]);
        VisitStationLog::query()->create([
            'visit_id' => $v2->id,
            'station' => Station::Philhealth->value,
            'received_at' => now()->subMinutes(24),
        ]);

        // 3. Nurse Triage
        $v3 = Visit::query()->create([
            'patient_id' => $patients[2]->id,
            'visit_no' => "{$todayPrefix}-003",
            'visit_date' => now()->toDateString(),
            'current_station' => Station::Nurse->value,
            'status' => VisitStatus::InProgress->value,
            'visit_type' => 'outpatient',
            'opened_by' => $users['registration']->id,
            'queue_started_at' => now()->subMinutes(40),
        ]);
        PhilhealthRecord::query()->create([
            'visit_id' => $v3->id,
            'verification_outcome' => 'newly_registered_yakap',
            'registration_slip_no' => 'PH-'.now()->format('Ymd').'-0003',
            'authorization_code' => 'YAKAP-DEMO03',
            'remaining_balance' => 1500.00,
            'recorded_by' => $users['philhealth']->id,
        ]);

        // 4. Doctor Consultation
        $v4 = Visit::query()->create([
            'patient_id' => $patients[3]->id,
            'visit_no' => "{$todayPrefix}-004",
            'visit_date' => now()->toDateString(),
            'current_station' => Station::Doctor->value,
            'status' => VisitStatus::Waiting->value,
            'visit_type' => 'outpatient',
            'opened_by' => $users['registration']->id,
            'queue_started_at' => now()->subMinutes(55),
        ]);
        VitalSign::query()->create([
            'visit_id' => $v4->id,
            'recorded_by' => $users['nurse']->id,
            'bp' => '118/78',
            'temp' => '37.9 °C',
            'pulse' => '84 bpm',
            'resp_rate' => '18 /min',
            'weight' => '54',
            'height' => '160',
            'chief_complaint' => 'Persistent cough and low-grade fever for 3 days',
            'assessment' => 'Alert and oriented; mild throat erythema noted.',
        ]);

        // 5. Laboratory
        $v5 = Visit::query()->create([
            'patient_id' => $patients[4]->id,
            'visit_no' => "{$todayPrefix}-005",
            'visit_date' => now()->toDateString(),
            'current_station' => Station::Laboratory->value,
            'status' => VisitStatus::InProgress->value,
            'visit_type' => 'follow_up',
            'sensitivity' => RecordSensitivity::Restricted->value,
            'opened_by' => $users['registration']->id,
            'queue_started_at' => now()->subMinutes(80),
        ]);
        Consultation::query()->create([
            'visit_id' => $v5->id,
            'doctor_id' => $users['doctor']->id,
            'diagnosis' => 'Essential hypertension, stage 1 (monitoring)',
            'disease_category_id' => $cardioId,
            'treatment_notes' => 'Continue maintenance therapy; verify CBC.',
        ]);
        if ($cbcId !== null) {
            LabRequest::query()->create([
                'visit_id' => $v5->id,
                'lab_service_id' => $cbcId,
                'type' => 'onsite',
                'status' => 'in_progress',
                'requested_by' => $users['doctor']->id,
            ]);
        }

        // 6. Pharmacy
        $v6 = Visit::query()->create([
            'patient_id' => $patients[5]->id,
            'visit_no' => "{$todayPrefix}-006",
            'visit_date' => now()->toDateString(),
            'current_station' => Station::Pharmacy->value,
            'status' => VisitStatus::Waiting->value,
            'visit_type' => 'outpatient',
            'opened_by' => $users['registration']->id,
            'queue_started_at' => now()->subMinutes(95),
        ]);
        Consultation::query()->create([
            'visit_id' => $v6->id,
            'doctor_id' => $users['doctor']->id,
            'diagnosis' => 'Acute bacterial pharyngitis',
            'disease_category_id' => $respiratoryId,
            'treatment_notes' => 'Oral antibiotic course for 7 days.',
        ]);
        if ($amox !== null) {
            Prescription::query()->create([
                'visit_id' => $v6->id,
                'medicine_id' => $amox->id,
                'quantity' => 10,
                'instructions' => '1 capsule every 8 hours for 7 days',
            ]);
        }
        if ($pcm !== null) {
            Prescription::query()->create([
                'visit_id' => $v6->id,
                'medicine_id' => $pcm->id,
                'quantity' => 10,
                'instructions' => '1 tablet every 6 hours PRN for fever',
            ]);
        }

        // 7. Completed
        Visit::query()->create([
            'patient_id' => $patients[6]->id,
            'visit_no' => "{$todayPrefix}-007",
            'visit_date' => now()->toDateString(),
            'current_station' => Station::Completed->value,
            'status' => VisitStatus::Completed->value,
            'visit_type' => 'follow_up',
            'opened_by' => $users['registration']->id,
            'queue_started_at' => now()->subHours(3),
            'completed_at' => now()->subMinutes(90),
        ]);

        AuditLog::query()->create([
            'user_id' => $users['admin']->id,
            'action' => 'system_seed',
            'model' => 'System',
            'ip' => '127.0.0.1',
            'decision' => 'allow',
            'details' => [
                'user_name' => $users['admin']->name,
                'user_role' => $users['admin']->role,
                'reason' => 'Initial synthetic Super Health Digos dataset seeded.',
            ],
            'created_at' => now(),
        ]);
    }
}
