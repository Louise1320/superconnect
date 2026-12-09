<?php

namespace Database\Seeders;

use App\Enums\RecordSensitivity;
use App\Enums\Station;
use App\Enums\VisitStatus;
use App\Models\DiseaseCategory;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class DummyHistoricalDataSeeder extends Seeder
{
    /**
     * Generate ~24 months of realistic synthetic visits, diagnoses, station wait logs,
     * prescriptions, and dispensing records with seasonal dengue (Jun-Oct) and respiratory peaks
     * distributed across Digos City barangays for descriptive analytics and future ML modeling.
     */
    public function run(): void
    {
        if (User::query()->count() === 0 || DiseaseCategory::query()->count() === 0 || Patient::query()->count() === 0) {
            $this->call([
                UserSeeder::class,
                DiseaseCategorySeeder::class,
                LabServiceSeeder::class,
                MedicineSeeder::class,
                PatientSeeder::class,
            ]);
        }

        if (Visit::query()->where('visit_no', 'like', 'H-%')->exists()) {
            return;
        }

        mt_srand(20261208);

        $usersByRole = User::query()->get()->keyBy('role');
        $categories = DiseaseCategory::query()->get()->keyBy('slug');
        $patients = Patient::query()->orderBy('id')->get();
        $medicines = Medicine::query()->with('batches')->get()->groupBy('disease_category_id');
        $fallbackMedicine = Medicine::query()->with('batches')->first();

        if ($patients->isEmpty() || $categories->isEmpty() || ! $fallbackMedicine instanceof Medicine) {
            return;
        }

        $dengueProneBarangays = ['Aplaya', 'Tres de Mayo', 'Cogon', 'Zone 1', 'Zone 2', 'Zone 3', 'San Jose'];
        $denguePatients = $patients->filter(
            fn (Patient $p): bool => in_array($p->barangay, $dengueProneBarangays, true)
        )->values();
        $allPatients = $patients->values();

        $diagnosesBySlug = [
            'vector-borne' => [
                'Suspected Dengue Fever (NS1 Reactive)',
                'Dengue Without Warning Signs',
                'Dengue With Warning Signs — Monitoring',
                'Leptospirosis (Suspect)',
            ],
            'respiratory' => [
                'Acute Upper Respiratory Tract Infection',
                'Acute Bronchitis',
                'Community-Acquired Pneumonia (Mild)',
                'Allergic Rhinitis / Bronchial Asthma',
            ],
            'gastrointestinal' => [
                'Acute Gastroenteritis (Mild Dehydration)',
                'Acid Peptic Disease / Gastritis',
                'Acute Viral Diarrhea',
            ],
            'cardiovascular' => [
                'Essential Hypertension (Stage 1)',
                'Hypertensive Urgency Follow-Up',
                'Dyslipidemia Maintenance Check',
            ],
            'endocrine-metabolic' => [
                'Type 2 Diabetes Mellitus Follow-Up',
                'Impaired Fasting Glucose Counseling',
            ],
            'dermatological' => [
                'Contact Dermatitis',
                'Fungal Skin Infection (Tinea Corporis)',
            ],
            'genitourinary' => [
                'Uncomplicated Urinary Tract Infection',
                'Acute Cystitis (Outpatient)',
            ],
            'musculoskeletal' => [
                'Acute Myalgia / Muscle Strain',
                'Osteoarthritis (Knee Pain)',
            ],
            'ophthalmologic-ent' => [
                'Acute Viral Conjunctivitis',
                'Acute Otitis Media',
            ],
            'infectious-febrile' => [
                'Acute Undifferentiated Febrile Illness',
                'Viral Exanthem (Outpatient)',
            ],
            'nutritional-preventive' => [
                'Iron-Deficiency Anemia (Mild)',
                'Micronutrient Supplementation Checkup',
            ],
        ];

        $sampleDiagnosis = Crypt::encryptString('Synthetic Clinical Consultation');
        $sampleTreatment = Crypt::encryptString('Outpatient supportive therapy, hydration, and follow-up instructions.');
        $sampleInstructions = Crypt::encryptString('Take as prescribed with meals.');

        $startMonth = Carbon::today()->subMonths(23)->startOfMonth();

        for ($mOffset = 0; $mOffset < 24; $mOffset++) {
            $monthStart = $startMonth->copy()->addMonths($mOffset);
            $monthNum = (int) $monthStart->month;
            $daysInMonth = $mOffset === 23 ? max(1, (int) Carbon::today()->day) : (int) $monthStart->daysInMonth;

            $isRainyDengueSeason = $monthNum >= 6 && $monthNum <= 10;
            $isRespiratoryPeak = in_array($monthNum, [10, 11, 12, 1, 2], true);

            // Monthly visit volume rises during rainy/respiratory months
            $baseVisits = 28 + ($isRainyDengueSeason ? 12 : 0) + ($isRespiratoryPeak ? 8 : 0);
            $visitCountThisMonth = $mOffset === 23 ? min(18, $baseVisits) : $baseVisits + mt_rand(0, 6);

            $logPayloads = [];
            $consultationPayloads = [];
            $prescriptionPayloads = [];

            for ($i = 1; $i <= $visitCountThisMonth; $i++) {
                if ($mOffset === 23) {
                    $visitDate = Carbon::today()->subDays(($i - 1) % 14);
                } else {
                    $day = ($i % $daysInMonth) + 1;
                    $visitDate = $monthStart->copy()->day($day);
                    if ($visitDate->gt(Carbon::today())) {
                        $visitDate = Carbon::today();
                    }
                }

                // Weighted seasonal category roll (1-100 across 11 categories)
                $roll = mt_rand(1, 100);
                if ($isRainyDengueSeason) {
                    $slug = match (true) {
                        $roll <= 32 => 'vector-borne',
                        $roll <= 54 => 'respiratory',
                        $roll <= 66 => 'gastrointestinal',
                        $roll <= 74 => 'cardiovascular',
                        $roll <= 81 => 'genitourinary',
                        $roll <= 86 => 'infectious-febrile',
                        $roll <= 90 => 'endocrine-metabolic',
                        $roll <= 93 => 'musculoskeletal',
                        $roll <= 96 => 'ophthalmologic-ent',
                        $roll <= 98 => 'dermatological',
                        default => 'nutritional-preventive',
                    };
                } elseif ($isRespiratoryPeak) {
                    $slug = match (true) {
                        $roll <= 38 => 'respiratory',
                        $roll <= 46 => 'vector-borne',
                        $roll <= 58 => 'gastrointestinal',
                        $roll <= 68 => 'cardiovascular',
                        $roll <= 76 => 'genitourinary',
                        $roll <= 82 => 'ophthalmologic-ent',
                        $roll <= 87 => 'musculoskeletal',
                        $roll <= 92 => 'endocrine-metabolic',
                        $roll <= 95 => 'infectious-febrile',
                        $roll <= 98 => 'dermatological',
                        default => 'nutritional-preventive',
                    };
                } else {
                    $slug = match (true) {
                        $roll <= 22 => 'respiratory',
                        $roll <= 35 => 'cardiovascular',
                        $roll <= 47 => 'gastrointestinal',
                        $roll <= 57 => 'genitourinary',
                        $roll <= 65 => 'endocrine-metabolic',
                        $roll <= 73 => 'musculoskeletal',
                        $roll <= 80 => 'vector-borne',
                        $roll <= 86 => 'ophthalmologic-ent',
                        $roll <= 92 => 'dermatological',
                        $roll <= 96 => 'infectious-febrile',
                        default => 'nutritional-preventive',
                    };
                }

                $category = $categories->get($slug) ?? $categories->first();
                $patientPool = ($slug === 'vector-borne' && $denguePatients->isNotEmpty() && mt_rand(1, 10) <= 7)
                    ? $denguePatients
                    : $allPatients;
                $patient = $patientPool[($mOffset * 7 + $i) % $patientPool->count()];

                $hour = 8 + ($i % 8);
                $queueStart = $visitDate->copy()->setTime($hour, mt_rand(0, 45), 0);
                $regMinutes = mt_rand(5, 11);
                $phMinutes = mt_rand(8, 16);
                $nurseMinutes = mt_rand(7, 14);
                $docMinutes = mt_rand(12, 26);
                $needsLab = ($slug === 'vector-borne' && mt_rand(1, 10) <= 8) || mt_rand(1, 10) <= 3;
                $labMinutes = $needsLab ? mt_rand(18, 34) : 0;
                $pharmMinutes = mt_rand(6, 13);

                $totalDuration = $regMinutes + $phMinutes + $nurseMinutes + $docMinutes + $labMinutes + $pharmMinutes;
                $completedAt = $queueStart->copy()->addMinutes($totalDuration);

                $visitNo = 'H-'.$visitDate->format('Ym').'-'.str_pad((string) (($mOffset * 100) + $i), 4, '0', STR_PAD_LEFT);

                $diagList = $diagnosesBySlug[$slug];
                $diagText = $diagList[$i % count($diagList)];

                $visitId = DB::table('visits')->insertGetId([
                    'patient_id' => $patient->id,
                    'visit_no' => $visitNo,
                    'visit_date' => $visitDate->toDateString(),
                    'current_station' => Station::Completed->value,
                    'status' => VisitStatus::Completed->value,
                    'visit_type' => 'outpatient',
                    'sensitivity' => RecordSensitivity::Standard->value,
                    'opened_by' => $usersByRole->get('registration')?->id,
                    'queue_started_at' => $queueStart->toDateTimeString(),
                    'completed_at' => $completedAt->toDateTimeString(),
                    'created_at' => $queueStart->toDateTimeString(),
                    'updated_at' => $completedAt->toDateTimeString(),
                ]);

                // Build station workflow logs with realistic waiting times
                $cursor = $queueStart->copy();
                $stationDurations = [
                    'registration' => $regMinutes,
                    'philhealth' => $phMinutes,
                    'nurse' => $nurseMinutes,
                    'doctor' => $docMinutes,
                ];
                if ($needsLab) {
                    $stationDurations['laboratory'] = $labMinutes;
                }
                $stationDurations['pharmacy'] = $pharmMinutes;

                foreach ($stationDurations as $stationName => $mins) {
                    $finish = $cursor->copy()->addMinutes($mins);
                    $logPayloads[] = [
                        'visit_id' => $visitId,
                        'station' => $stationName,
                        'received_at' => $cursor->toDateTimeString(),
                        'completed_at' => $finish->toDateTimeString(),
                        'handled_by' => $usersByRole->get($stationName)?->id,
                        'created_at' => $cursor->toDateTimeString(),
                        'updated_at' => $finish->toDateTimeString(),
                    ];
                    $cursor = $finish;
                }

                // Encrypt unique diagnosis label or reuse sample when matching default
                $consultationPayloads[] = [
                    'visit_id' => $visitId,
                    'doctor_id' => $usersByRole->get('doctor')?->id,
                    'diagnosis' => $i <= 4 ? Crypt::encryptString($diagText) : $sampleDiagnosis,
                    'disease_category_id' => $category->id,
                    'treatment_notes' => $sampleTreatment,
                    'created_at' => $cursor->toDateTimeString(),
                    'updated_at' => $cursor->toDateTimeString(),
                ];

                // Prescription + Dispensing linked to category medicine group
                $catMeds = $medicines->get($category->id) ?? collect();
                /** @var Medicine $chosenMed */
                $chosenMed = $catMeds->isNotEmpty()
                    ? $catMeds[$i % $catMeds->count()]
                    : $fallbackMedicine;

                $qty = match ($chosenMed->unit) {
                    'bottle', 'inhaler', 'tube' => 1,
                    'sachet' => 6,
                    default => mt_rand(10, 21),
                };

                $prescriptionId = DB::table('prescriptions')->insertGetId([
                    'visit_id' => $visitId,
                    'medicine_id' => $chosenMed->id,
                    'quantity' => $qty,
                    'instructions' => $sampleInstructions,
                    'created_at' => $cursor->toDateTimeString(),
                    'updated_at' => $cursor->toDateTimeString(),
                ]);

                $batch = $chosenMed->batches->first();
                $prescriptionPayloads[] = [
                    'prescription_id' => $prescriptionId,
                    'medicine_id' => $chosenMed->id,
                    'batch_id' => $batch?->id,
                    'quantity' => $qty,
                    'dispensed_by' => $usersByRole->get('pharmacy')?->id,
                    'created_at' => $completedAt->toDateTimeString(),
                    'updated_at' => $completedAt->toDateTimeString(),
                ];
            }

            foreach (array_chunk($logPayloads, 200) as $chunk) {
                DB::table('visit_station_logs')->insert($chunk);
            }
            foreach (array_chunk($consultationPayloads, 200) as $chunk) {
                DB::table('consultations')->insert($chunk);
            }
            foreach (array_chunk($prescriptionPayloads, 200) as $chunk) {
                DB::table('dispensing_records')->insert($chunk);
            }
        }

        $this->seedActiveStationSamples($usersByRole, $allPatients, $categories);
    }

    /**
     * Ensure live active visits exist across stations for queue & wait-time monitoring demos.
     *
     * @param  Collection<string, User>  $usersByRole
     * @param  Collection<int, Patient>  $patients
     * @param  Collection<string, DiseaseCategory>  $categories
     */
    private function seedActiveStationSamples($usersByRole, $patients, $categories): void
    {
        if (Visit::query()->where('visit_no', 'like', 'LIVE-%')->exists()) {
            return;
        }

        $stationSpecs = [
            ['station' => Station::Registration->value, 'status' => VisitStatus::Waiting->value, 'wait' => 14, 'prev' => []],
            ['station' => Station::Philhealth->value, 'status' => VisitStatus::InProgress->value, 'wait' => 26, 'prev' => [Station::Registration->value => 8]],
            ['station' => Station::Nurse->value, 'status' => VisitStatus::Waiting->value, 'wait' => 38, 'prev' => [Station::Registration->value => 7, Station::Philhealth->value => 14]],
            ['station' => Station::Doctor->value, 'status' => VisitStatus::InProgress->value, 'wait' => 52, 'prev' => [Station::Registration->value => 6, Station::Philhealth->value => 12, Station::Nurse->value => 15]],
            ['station' => Station::Laboratory->value, 'status' => VisitStatus::Waiting->value, 'wait' => 75, 'prev' => [Station::Registration->value => 9, Station::Philhealth->value => 11, Station::Nurse->value => 13, Station::Doctor->value => 19]],
            ['station' => Station::Pharmacy->value, 'status' => VisitStatus::Waiting->value, 'wait' => 19, 'prev' => [Station::Registration->value => 5, Station::Philhealth->value => 10, Station::Nurse->value => 11, Station::Doctor->value => 21]],
        ];

        $respId = $categories->get('respiratory')?->id;
        $med = Medicine::query()->first();
        $labService = DB::table('lab_services')->first();
        $idx = 1;

        foreach ($stationSpecs as $spec) {
            /** @var Patient $patient */
            $patient = $patients[($idx * 3) % $patients->count()];
            $totalPrev = array_sum($spec['prev']);
            $startedAt = now()->subMinutes($totalPrev + $spec['wait']);

            $visit = Visit::query()->create([
                'patient_id' => $patient->id,
                'visit_no' => 'LIVE-'.now()->format('Ymd').'-'.str_pad((string) $idx, 3, '0', STR_PAD_LEFT),
                'visit_date' => now()->toDateString(),
                'current_station' => $spec['station'],
                'status' => $spec['status'],
                'visit_type' => 'outpatient',
                'sensitivity' => RecordSensitivity::Standard->value,
                'opened_by' => $usersByRole->get('registration')?->id,
                'queue_started_at' => $startedAt,
            ]);

            $cursor = $startedAt->copy();
            foreach ($spec['prev'] as $prevStation => $mins) {
                $done = $cursor->copy()->addMinutes($mins);
                DB::table('visit_station_logs')->insert([
                    'visit_id' => $visit->id,
                    'station' => $prevStation,
                    'received_at' => $cursor->toDateTimeString(),
                    'completed_at' => $done->toDateTimeString(),
                    'handled_by' => $usersByRole->get($prevStation)?->id,
                    'created_at' => $cursor->toDateTimeString(),
                    'updated_at' => $done->toDateTimeString(),
                ]);
                $cursor = $done;
            }

            DB::table('visit_station_logs')->insert([
                'visit_id' => $visit->id,
                'station' => $spec['station'],
                'received_at' => $cursor->toDateTimeString(),
                'completed_at' => null,
                'handled_by' => null,
                'created_at' => $cursor->toDateTimeString(),
                'updated_at' => $cursor->toDateTimeString(),
            ]);

            if (in_array($spec['station'], [Station::Doctor->value, Station::Laboratory->value, Station::Pharmacy->value], true)) {
                DB::table('vital_signs')->insert([
                    'visit_id' => $visit->id,
                    'recorded_by' => $usersByRole->get('nurse')?->id,
                    'bp' => '120/80',
                    'temp' => '37.4 °C',
                    'pulse' => '82 bpm',
                    'resp_rate' => '18 /min',
                    'weight' => '61',
                    'height' => '164',
                    'chief_complaint' => 'Persistent cough and mild fever for 3 days',
                    'assessment' => Crypt::encryptString('Patient alert and oriented, mild pharyngeal erythema.'),
                    'created_at' => $cursor->toDateTimeString(),
                    'updated_at' => $cursor->toDateTimeString(),
                ]);
            }

            if ($spec['station'] === Station::Laboratory->value && $labService !== null) {
                DB::table('lab_requests')->insert([
                    'visit_id' => $visit->id,
                    'lab_service_id' => $labService->id,
                    'type' => 'onsite',
                    'status' => 'pending',
                    'requested_by' => $usersByRole->get('doctor')?->id,
                    'created_at' => $cursor->toDateTimeString(),
                    'updated_at' => $cursor->toDateTimeString(),
                ]);
            }

            if ($spec['station'] === Station::Pharmacy->value && $med instanceof Medicine) {
                DB::table('consultations')->insert([
                    'visit_id' => $visit->id,
                    'doctor_id' => $usersByRole->get('doctor')?->id,
                    'diagnosis' => Crypt::encryptString('Acute Upper Respiratory Tract Infection'),
                    'disease_category_id' => $respId,
                    'treatment_notes' => Crypt::encryptString('Oral hydration and full course of prescribed antibiotics.'),
                    'created_at' => $cursor->toDateTimeString(),
                    'updated_at' => $cursor->toDateTimeString(),
                ]);
                DB::table('prescriptions')->insert([
                    'visit_id' => $visit->id,
                    'medicine_id' => $med->id,
                    'quantity' => 10,
                    'instructions' => Crypt::encryptString('Take 1 dose every 8 hours after meals.'),
                    'created_at' => $cursor->toDateTimeString(),
                    'updated_at' => $cursor->toDateTimeString(),
                ]);
            }

            $idx++;
        }
    }
}
