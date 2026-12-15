<?php

namespace Database\Seeders;

use App\Enums\Station;
use App\Enums\VisitStatus;
use App\Models\AuditLog;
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
use App\Models\VisitStationLog;
use App\Models\VitalSign;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoLiveQueueSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::query()->get()->keyBy('role');
        if (
            ! $users->has('registration')
            || ! $users->has('philhealth')
            || ! $users->has('nurse')
            || ! $users->has('doctor')
            || ! $users->has('laboratory')
            || ! $users->has('pharmacy')
        ) {
            return;
        }

        $patients = Patient::query()->orderBy('id')->take(16)->get()->values();
        if ($patients->count() < 15) {
            return;
        }

        $respiratoryId = DiseaseCategory::query()->where('slug', 'respiratory')->value('id');
        $vectorId = DiseaseCategory::query()->where('slug', 'vector-borne')->value('id') ?? $respiratoryId;
        $gastroId = DiseaseCategory::query()->where('slug', 'gastrointestinal')->value('id') ?? $respiratoryId;
        $cardioId = DiseaseCategory::query()->where('slug', 'cardiovascular')->value('id') ?? $respiratoryId;
        $utiId = DiseaseCategory::query()->where('slug', 'genitourinary-uti')->value('id') ?? $respiratoryId;

        $cbcId = LabService::query()->where('code', 'LAB-CBC')->value('id');
        $uaId = LabService::query()->where('code', 'LAB-UA')->value('id');
        $fbsId = LabService::query()->where('code', 'LAB-FBS')->value('id');
        $lipidId = LabService::query()->where('code', 'LAB-LIPID')->value('id');
        $dengueId = LabService::query()->where('code', 'LAB-DENGUE')->value('id') ?? $cbcId;

        $amox = Medicine::query()->where('name', 'like', 'Amoxicillin%')->first();
        $pcm = Medicine::query()->where('name', 'like', 'Paracetamol%')->first();
        $lagundi = Medicine::query()->where('name', 'like', 'Lagundi%')->first();
        $losartan = Medicine::query()->where('name', 'like', 'Losartan%')->first();
        $amlodipine = Medicine::query()->where('name', 'like', 'Amlodipine%')->first();

        $today = now()->toDateString();
        $prefix = 'V-'.now()->format('Ymd').'-';

        $lastSequence = 0;
        $existingNos = Visit::query()
            ->where('visit_no', 'like', $prefix.'%')
            ->pluck('visit_no');

        foreach ($existingNos as $no) {
            $suffix = (int) substr((string) $no, strlen($prefix));
            if ($suffix > $lastSequence) {
                $lastSequence = $suffix;
            }
        }

        $nextVisitNo = function () use ($prefix, &$lastSequence): string {
            $lastSequence++;

            return $prefix.str_pad((string) $lastSequence, 3, '0', STR_PAD_LEFT);
        };

        $regUser = $users->get('registration');
        $phUser = $users->get('philhealth');
        $nurseUser = $users->get('nurse');
        $doctorUser = $users->get('doctor');
        $labUser = $users->get('laboratory');
        $pharmUser = $users->get('pharmacy');

        if (
            ! $regUser instanceof User
            || ! $phUser instanceof User
            || ! $nurseUser instanceof User
            || ! $doctorUser instanceof User
            || ! $labUser instanceof User
            || ! $pharmUser instanceof User
        ) {
            return;
        }

        DB::transaction(function () use (
            $patients,
            $nextVisitNo,
            $today,
            $regUser,
            $phUser,
            $nurseUser,
            $doctorUser,
            $labUser,
            $pharmUser,
            $respiratoryId,
            $vectorId,
            $gastroId,
            $cardioId,
            $utiId,
            $cbcId,
            $uaId,
            $fbsId,
            $lipidId,
            $dengueId,
            $amox,
            $pcm,
            $lagundi,
            $losartan,
            $amlodipine,
        ): void {
            $now = now();

            // -----------------------------------------------------------------
            // Continuity-of-care past completed visits (so Doctor sees history
            // and duplicate-lab warning for today's patients)
            // -----------------------------------------------------------------
            $histDate1 = $now->copy()->subDays(4);
            $histVisit1 = Visit::query()->create([
                'patient_id' => $patients[3]->id,
                'visit_no' => 'V-'.$histDate1->format('Ymd').'-901',
                'visit_date' => $histDate1->toDateString(),
                'current_station' => Station::Completed->value,
                'status' => VisitStatus::Completed->value,
                'visit_type' => 'outpatient',
                'opened_by' => $regUser->id,
                'queue_started_at' => $histDate1->copy()->subMinutes(55),
                'completed_at' => $histDate1->copy()->subMinutes(10),
            ]);
            VitalSign::query()->create([
                'visit_id' => $histVisit1->id,
                'recorded_by' => $nurseUser->id,
                'bp' => '118/76',
                'temp' => '37.8 °C',
                'pulse' => '86 bpm',
                'resp_rate' => '19 /min',
                'weight' => '56',
                'height' => '160',
                'chief_complaint' => 'Intermittent fever and mild chills',
                'assessment' => 'Hydrated; advised CBC baseline screening.',
            ]);
            Consultation::query()->create([
                'visit_id' => $histVisit1->id,
                'doctor_id' => $doctorUser->id,
                'diagnosis' => 'Acute viral syndrome, rule out dengue fever',
                'disease_category_id' => $vectorId,
                'treatment_notes' => 'Increase oral fluids; return immediately if fever persists beyond 48 hours.',
            ]);
            if ($cbcId !== null) {
                $histLab = LabRequest::query()->create([
                    'visit_id' => $histVisit1->id,
                    'lab_service_id' => $cbcId,
                    'type' => 'onsite',
                    'status' => 'completed',
                    'requested_by' => $doctorUser->id,
                ]);
                LabResult::query()->create([
                    'lab_request_id' => $histLab->id,
                    'result' => 'WBC: 5.4 x10^9/L | Hgb: 132 g/L | Hematocrit: 0.40 | Platelets: 195 x10^9/L (Normal baseline).',
                    'encoded_by' => $labUser->id,
                ]);
            }
            if ($pcm !== null) {
                Prescription::query()->create([
                    'visit_id' => $histVisit1->id,
                    'medicine_id' => $pcm->id,
                    'quantity' => 10,
                    'instructions' => '1 tablet every 6 hours PRN for fever >= 38.0 C',
                ]);
            }

            $histDate2 = $now->copy()->subDays(28);
            $histVisit2 = Visit::query()->create([
                'patient_id' => $patients[6]->id,
                'visit_no' => 'V-'.$histDate2->format('Ymd').'-902',
                'visit_date' => $histDate2->toDateString(),
                'current_station' => Station::Completed->value,
                'status' => VisitStatus::Completed->value,
                'visit_type' => 'outpatient',
                'opened_by' => $regUser->id,
                'queue_started_at' => $histDate2->copy()->subMinutes(50),
                'completed_at' => $histDate2->copy()->subMinutes(12),
            ]);
            VitalSign::query()->create([
                'visit_id' => $histVisit2->id,
                'recorded_by' => $nurseUser->id,
                'bp' => '114/74',
                'temp' => '37.1 °C',
                'pulse' => '80 bpm',
                'resp_rate' => '18 /min',
                'weight' => '63',
                'height' => '167',
                'chief_complaint' => 'Epigastric pain after meals for 4 days',
                'assessment' => 'Mild epigastric tenderness, soft abdomen.',
            ]);
            Consultation::query()->create([
                'visit_id' => $histVisit2->id,
                'doctor_id' => $doctorUser->id,
                'diagnosis' => 'Acute gastritis',
                'disease_category_id' => $gastroId,
                'treatment_notes' => 'Avoid spicy/acidic food; take proton-pump inhibitor before breakfast.',
            ]);

            // -----------------------------------------------------------------
            // 1. PHILHEALTH / YAKAP (2 active visits)
            // -----------------------------------------------------------------
            $ph1 = Visit::query()->create([
                'patient_id' => $patients[7]->id,
                'visit_no' => $nextVisitNo(),
                'visit_date' => $today,
                'current_station' => Station::Philhealth->value,
                'status' => VisitStatus::Waiting->value,
                'visit_type' => 'yakap',
                'opened_by' => $regUser->id,
                'queue_started_at' => $now->copy()->subMinutes(12),
            ]);
            $this->seedLogs($ph1, [
                [Station::Registration, $now->copy()->subMinutes(12), $now->copy()->subMinutes(9), $regUser->id],
                [Station::Philhealth, $now->copy()->subMinutes(9), null, null],
            ]);

            $ph2 = Visit::query()->create([
                'patient_id' => $patients[8]->id,
                'visit_no' => $nextVisitNo(),
                'visit_date' => $today,
                'current_station' => Station::Philhealth->value,
                'status' => VisitStatus::InProgress->value,
                'visit_type' => 'yakap',
                'opened_by' => $regUser->id,
                'queue_started_at' => $now->copy()->subMinutes(20),
            ]);
            $this->seedLogs($ph2, [
                [Station::Registration, $now->copy()->subMinutes(20), $now->copy()->subMinutes(16), $regUser->id],
                [Station::Philhealth, $now->copy()->subMinutes(16), null, $phUser->id],
            ]);

            // -----------------------------------------------------------------
            // 2. NURSE TRIAGE (2 active visits)
            // -----------------------------------------------------------------
            $n1 = Visit::query()->create([
                'patient_id' => $patients[9]->id,
                'visit_no' => $nextVisitNo(),
                'visit_date' => $today,
                'current_station' => Station::Nurse->value,
                'status' => VisitStatus::Waiting->value,
                'visit_type' => 'yakap',
                'opened_by' => $regUser->id,
                'queue_started_at' => $now->copy()->subMinutes(18),
            ]);
            $this->seedLogs($n1, [
                [Station::Registration, $now->copy()->subMinutes(18), $now->copy()->subMinutes(15), $regUser->id],
                [Station::Philhealth, $now->copy()->subMinutes(15), $now->copy()->subMinutes(11), $phUser->id],
                [Station::Nurse, $now->copy()->subMinutes(11), null, null],
            ]);
            PhilhealthRecord::query()->create([
                'visit_id' => $n1->id,
                'verification_outcome' => 'newly_registered_yakap',
                'registration_slip_no' => 'PH-'.$now->format('Ymd').'-101',
                'authorization_code' => 'YAKAP-'.substr($n1->visit_no, -3),
                'remaining_balance' => 1500.00,
                'recorded_by' => $phUser->id,
            ]);

            $n2 = Visit::query()->create([
                'patient_id' => $patients[10]->id,
                'visit_no' => $nextVisitNo(),
                'visit_date' => $today,
                'current_station' => Station::Nurse->value,
                'status' => VisitStatus::InProgress->value,
                'visit_type' => 'outpatient',
                'opened_by' => $regUser->id,
                'queue_started_at' => $now->copy()->subMinutes(25),
            ]);
            $this->seedLogs($n2, [
                [Station::Registration, $now->copy()->subMinutes(25), $now->copy()->subMinutes(22), $regUser->id],
                [Station::Philhealth, $now->copy()->subMinutes(22), $now->copy()->subMinutes(18), $phUser->id],
                [Station::Nurse, $now->copy()->subMinutes(18), null, $nurseUser->id],
            ]);
            PhilhealthRecord::query()->create([
                'visit_id' => $n2->id,
                'verification_outcome' => 'registered_other_facility',
                'registration_slip_no' => 'PH-'.$now->format('Ymd').'-102',
                'authorization_code' => 'PHIC-'.substr($n2->visit_no, -3),
                'remaining_balance' => 1250.00,
                'recorded_by' => $phUser->id,
            ]);

            // -----------------------------------------------------------------
            // 3. DOCTOR CONSULTATION (4 active visits with vitals & history!)
            // -----------------------------------------------------------------
            // Doctor Visit 1: In Progress, has prior CBC 4 days ago (continuity + duplicate lab warning)
            $d1 = Visit::query()->create([
                'patient_id' => $patients[3]->id,
                'visit_no' => $nextVisitNo(),
                'visit_date' => $today,
                'current_station' => Station::Doctor->value,
                'status' => VisitStatus::InProgress->value,
                'visit_type' => 'outpatient',
                'opened_by' => $regUser->id,
                'queue_started_at' => $now->copy()->subMinutes(24),
            ]);
            $this->seedLogs($d1, [
                [Station::Registration, $now->copy()->subMinutes(24), $now->copy()->subMinutes(21), $regUser->id],
                [Station::Philhealth, $now->copy()->subMinutes(21), $now->copy()->subMinutes(16), $phUser->id],
                [Station::Nurse, $now->copy()->subMinutes(16), $now->copy()->subMinutes(8), $nurseUser->id],
                [Station::Doctor, $now->copy()->subMinutes(8), null, $doctorUser->id],
            ]);
            PhilhealthRecord::query()->create([
                'visit_id' => $d1->id,
                'verification_outcome' => 'newly_registered_yakap',
                'registration_slip_no' => 'PH-'.$now->format('Ymd').'-201',
                'authorization_code' => 'YAKAP-'.substr($d1->visit_no, -3),
                'remaining_balance' => 1500.00,
                'recorded_by' => $phUser->id,
            ]);
            VitalSign::query()->create([
                'visit_id' => $d1->id,
                'recorded_by' => $nurseUser->id,
                'bp' => '122/80',
                'temp' => '38.2 °C',
                'pulse' => '94 bpm',
                'resp_rate' => '20 /min',
                'weight' => '56',
                'height' => '160',
                'chief_complaint' => 'Persistent high-grade fever, headache, and body malaise for 4 days',
                'assessment' => 'Febrile and flushed; tourniquet test negative; repeat CBC / Dengue NS1 advised.',
            ]);

            // Doctor Visit 2: Waiting, returned from Laboratory with completed FBS & Lipid Profile results!
            $d2 = Visit::query()->create([
                'patient_id' => $patients[4]->id,
                'visit_no' => $nextVisitNo(),
                'visit_date' => $today,
                'current_station' => Station::Doctor->value,
                'status' => VisitStatus::Waiting->value,
                'visit_type' => 'follow_up',
                'opened_by' => $regUser->id,
                'queue_started_at' => $now->copy()->subMinutes(46),
            ]);
            $this->seedLogs($d2, [
                [Station::Registration, $now->copy()->subMinutes(46), $now->copy()->subMinutes(43), $regUser->id],
                [Station::Philhealth, $now->copy()->subMinutes(43), $now->copy()->subMinutes(38), $phUser->id],
                [Station::Nurse, $now->copy()->subMinutes(38), $now->copy()->subMinutes(31), $nurseUser->id],
                [Station::Doctor, $now->copy()->subMinutes(31), $now->copy()->subMinutes(25), $doctorUser->id],
                [Station::Laboratory, $now->copy()->subMinutes(25), $now->copy()->subMinutes(14), $labUser->id],
                [Station::Doctor, $now->copy()->subMinutes(14), null, null],
            ]);
            PhilhealthRecord::query()->create([
                'visit_id' => $d2->id,
                'verification_outcome' => 'newly_registered_yakap',
                'registration_slip_no' => 'PH-'.$now->format('Ymd').'-202',
                'authorization_code' => 'YAKAP-'.substr($d2->visit_no, -3),
                'remaining_balance' => 1350.00,
                'recorded_by' => $phUser->id,
            ]);
            VitalSign::query()->create([
                'visit_id' => $d2->id,
                'recorded_by' => $nurseUser->id,
                'bp' => '138/86',
                'temp' => '36.8 °C',
                'pulse' => '78 bpm',
                'resp_rate' => '18 /min',
                'weight' => '68',
                'height' => '169',
                'chief_complaint' => 'Hypertension follow-up and fasting laboratory review',
                'assessment' => 'Mildly elevated BP; compliant with morning dose; fasting specimen extracted.',
            ]);
            Consultation::query()->create([
                'visit_id' => $d2->id,
                'doctor_id' => $doctorUser->id,
                'diagnosis' => 'Essential hypertension, stage 1 (for lab review)',
                'disease_category_id' => $cardioId,
                'treatment_notes' => 'Pending fasting blood sugar and lipid panel prior to adjusting maintenance meds.',
            ]);
            if ($fbsId !== null) {
                $fbsReq = LabRequest::query()->create([
                    'visit_id' => $d2->id,
                    'lab_service_id' => $fbsId,
                    'type' => 'onsite',
                    'status' => 'completed',
                    'requested_by' => $doctorUser->id,
                ]);
                LabResult::query()->create([
                    'lab_request_id' => $fbsReq->id,
                    'result' => 'Fasting Blood Glucose: 5.9 mmol/L (106 mg/dL) — mildly impaired fasting glucose.',
                    'encoded_by' => $labUser->id,
                ]);
            }
            if ($lipidId !== null) {
                $lipidReq = LabRequest::query()->create([
                    'visit_id' => $d2->id,
                    'lab_service_id' => $lipidId,
                    'type' => 'onsite',
                    'status' => 'completed',
                    'requested_by' => $doctorUser->id,
                ]);
                LabResult::query()->create([
                    'lab_request_id' => $lipidReq->id,
                    'result' => 'Total Cholesterol: 214 mg/dL | Triglycerides: 162 mg/dL | HDL: 44 mg/dL | LDL: 138 mg/dL.',
                    'encoded_by' => $labUser->id,
                ]);
            }

            // Doctor Visit 3: Waiting, Respiratory cough/wheezing
            $d3 = Visit::query()->create([
                'patient_id' => $patients[5]->id,
                'visit_no' => $nextVisitNo(),
                'visit_date' => $today,
                'current_station' => Station::Doctor->value,
                'status' => VisitStatus::Waiting->value,
                'visit_type' => 'outpatient',
                'opened_by' => $regUser->id,
                'queue_started_at' => $now->copy()->subMinutes(34),
            ]);
            $this->seedLogs($d3, [
                [Station::Registration, $now->copy()->subMinutes(34), $now->copy()->subMinutes(31), $regUser->id],
                [Station::Philhealth, $now->copy()->subMinutes(31), $now->copy()->subMinutes(26), $phUser->id],
                [Station::Nurse, $now->copy()->subMinutes(26), $now->copy()->subMinutes(19), $nurseUser->id],
                [Station::Doctor, $now->copy()->subMinutes(19), null, null],
            ]);
            PhilhealthRecord::query()->create([
                'visit_id' => $d3->id,
                'verification_outcome' => 'not_verified',
                'registration_slip_no' => 'PH-'.$now->format('Ymd').'-203',
                'authorization_code' => 'WALKIN-'.substr($d3->visit_no, -3),
                'remaining_balance' => 1500.00,
                'recorded_by' => $phUser->id,
            ]);
            VitalSign::query()->create([
                'visit_id' => $d3->id,
                'recorded_by' => $nurseUser->id,
                'bp' => '112/74',
                'temp' => '37.6 °C',
                'pulse' => '88 bpm',
                'resp_rate' => '21 /min',
                'weight' => '52',
                'height' => '157',
                'chief_complaint' => 'Dry cough for 5 days with mild nocturnal wheezing',
                'assessment' => 'Mild expiratory wheeze on auscultation; SpO2 98% room air.',
            ]);

            // Doctor Visit 4: Waiting, Dysuria/UTI with continuity history
            $d4 = Visit::query()->create([
                'patient_id' => $patients[6]->id,
                'visit_no' => $nextVisitNo(),
                'visit_date' => $today,
                'current_station' => Station::Doctor->value,
                'status' => VisitStatus::Waiting->value,
                'visit_type' => 'yakap',
                'opened_by' => $regUser->id,
                'queue_started_at' => $now->copy()->subMinutes(41),
            ]);
            $this->seedLogs($d4, [
                [Station::Registration, $now->copy()->subMinutes(41), $now->copy()->subMinutes(37), $regUser->id],
                [Station::Philhealth, $now->copy()->subMinutes(37), $now->copy()->subMinutes(32), $phUser->id],
                [Station::Nurse, $now->copy()->subMinutes(32), $now->copy()->subMinutes(25), $nurseUser->id],
                [Station::Doctor, $now->copy()->subMinutes(25), null, null],
            ]);
            PhilhealthRecord::query()->create([
                'visit_id' => $d4->id,
                'verification_outcome' => 'newly_registered_yakap',
                'registration_slip_no' => 'PH-'.$now->format('Ymd').'-204',
                'authorization_code' => 'YAKAP-'.substr($d4->visit_no, -3),
                'remaining_balance' => 1500.00,
                'recorded_by' => $phUser->id,
            ]);
            VitalSign::query()->create([
                'visit_id' => $d4->id,
                'recorded_by' => $nurseUser->id,
                'bp' => '116/76',
                'temp' => '38.4 °C',
                'pulse' => '96 bpm',
                'resp_rate' => '19 /min',
                'weight' => '63',
                'height' => '167',
                'chief_complaint' => 'Painful urination, urinary frequency, and lower abdominal discomfort for 3 days',
                'assessment' => 'Suprapubic tenderness present; recommend Routine Urinalysis.',
            ]);

            // -----------------------------------------------------------------
            // 4. LABORATORY (2 active visits)
            // -----------------------------------------------------------------
            $l1 = Visit::query()->create([
                'patient_id' => $patients[11]->id,
                'visit_no' => $nextVisitNo(),
                'visit_date' => $today,
                'current_station' => Station::Laboratory->value,
                'status' => VisitStatus::Waiting->value,
                'visit_type' => 'outpatient',
                'opened_by' => $regUser->id,
                'queue_started_at' => $now->copy()->subMinutes(36),
            ]);
            $this->seedLogs($l1, [
                [Station::Registration, $now->copy()->subMinutes(36), $now->copy()->subMinutes(33), $regUser->id],
                [Station::Philhealth, $now->copy()->subMinutes(33), $now->copy()->subMinutes(28), $phUser->id],
                [Station::Nurse, $now->copy()->subMinutes(28), $now->copy()->subMinutes(20), $nurseUser->id],
                [Station::Doctor, $now->copy()->subMinutes(20), $now->copy()->subMinutes(12), $doctorUser->id],
                [Station::Laboratory, $now->copy()->subMinutes(12), null, null],
            ]);
            PhilhealthRecord::query()->create([
                'visit_id' => $l1->id,
                'verification_outcome' => 'newly_registered_yakap',
                'registration_slip_no' => 'PH-'.$now->format('Ymd').'-301',
                'authorization_code' => 'YAKAP-'.substr($l1->visit_no, -3),
                'remaining_balance' => 1500.00,
                'recorded_by' => $phUser->id,
            ]);
            VitalSign::query()->create([
                'visit_id' => $l1->id,
                'recorded_by' => $nurseUser->id,
                'bp' => '108/70',
                'temp' => '38.7 °C',
                'pulse' => '102 bpm',
                'resp_rate' => '22 /min',
                'weight' => '51',
                'height' => '155',
                'chief_complaint' => 'Sudden onset fever for 3 days with retro-orbital pain',
                'assessment' => 'Warm skin, mild dehydration; urgent Dengue NS1 and CBC ordered.',
            ]);
            Consultation::query()->create([
                'visit_id' => $l1->id,
                'doctor_id' => $doctorUser->id,
                'diagnosis' => 'Suspected Dengue Fever without warning signs',
                'disease_category_id' => $vectorId,
                'treatment_notes' => 'Run CBC and Dengue NS1 stat; return to Doctor immediately after results.',
            ]);
            if ($cbcId !== null) {
                LabRequest::query()->create([
                    'visit_id' => $l1->id,
                    'lab_service_id' => $cbcId,
                    'type' => 'onsite',
                    'status' => 'pending',
                    'requested_by' => $doctorUser->id,
                ]);
            }
            if ($dengueId !== null && $dengueId !== $cbcId) {
                LabRequest::query()->create([
                    'visit_id' => $l1->id,
                    'lab_service_id' => $dengueId,
                    'type' => 'onsite',
                    'status' => 'pending',
                    'requested_by' => $doctorUser->id,
                ]);
            }

            $l2 = Visit::query()->create([
                'patient_id' => $patients[12]->id,
                'visit_no' => $nextVisitNo(),
                'visit_date' => $today,
                'current_station' => Station::Laboratory->value,
                'status' => VisitStatus::InProgress->value,
                'visit_type' => 'outpatient',
                'opened_by' => $regUser->id,
                'queue_started_at' => $now->copy()->subMinutes(48),
            ]);
            $this->seedLogs($l2, [
                [Station::Registration, $now->copy()->subMinutes(48), $now->copy()->subMinutes(44), $regUser->id],
                [Station::Philhealth, $now->copy()->subMinutes(44), $now->copy()->subMinutes(39), $phUser->id],
                [Station::Nurse, $now->copy()->subMinutes(39), $now->copy()->subMinutes(31), $nurseUser->id],
                [Station::Doctor, $now->copy()->subMinutes(31), $now->copy()->subMinutes(20), $doctorUser->id],
                [Station::Laboratory, $now->copy()->subMinutes(20), null, $labUser->id],
            ]);
            VitalSign::query()->create([
                'visit_id' => $l2->id,
                'recorded_by' => $nurseUser->id,
                'bp' => '120/78',
                'temp' => '37.9 °C',
                'pulse' => '86 bpm',
                'resp_rate' => '18 /min',
                'weight' => '64',
                'height' => '166',
                'chief_complaint' => 'Flank discomfort and cloudy urine',
                'assessment' => 'Mild flank tenderness; urinalysis specimen collected.',
            ]);
            Consultation::query()->create([
                'visit_id' => $l2->id,
                'doctor_id' => $doctorUser->id,
                'diagnosis' => 'Uncomplicated Urinary Tract Infection (to confirm)',
                'disease_category_id' => $utiId,
                'treatment_notes' => 'Await routine urinalysis microscopy.',
            ]);
            if ($uaId !== null) {
                LabRequest::query()->create([
                    'visit_id' => $l2->id,
                    'lab_service_id' => $uaId,
                    'type' => 'onsite',
                    'status' => 'in_progress',
                    'requested_by' => $doctorUser->id,
                ]);
            }

            // -----------------------------------------------------------------
            // 5. PHARMACY (2 active visits ready for FEFO dispensing)
            // -----------------------------------------------------------------
            $p1 = Visit::query()->create([
                'patient_id' => $patients[13]->id,
                'visit_no' => $nextVisitNo(),
                'visit_date' => $today,
                'current_station' => Station::Pharmacy->value,
                'status' => VisitStatus::Waiting->value,
                'visit_type' => 'yakap',
                'opened_by' => $regUser->id,
                'queue_started_at' => $now->copy()->subMinutes(39),
            ]);
            $this->seedLogs($p1, [
                [Station::Registration, $now->copy()->subMinutes(39), $now->copy()->subMinutes(35), $regUser->id],
                [Station::Philhealth, $now->copy()->subMinutes(35), $now->copy()->subMinutes(29), $phUser->id],
                [Station::Nurse, $now->copy()->subMinutes(29), $now->copy()->subMinutes(21), $nurseUser->id],
                [Station::Doctor, $now->copy()->subMinutes(21), $now->copy()->subMinutes(7), $doctorUser->id],
                [Station::Pharmacy, $now->copy()->subMinutes(7), null, null],
            ]);
            VitalSign::query()->create([
                'visit_id' => $p1->id,
                'recorded_by' => $nurseUser->id,
                'bp' => '114/76',
                'temp' => '37.8 °C',
                'pulse' => '84 bpm',
                'resp_rate' => '19 /min',
                'weight' => '55',
                'height' => '158',
                'chief_complaint' => 'Sore throat, painful swallowing, and mild fever',
                'assessment' => 'Tonsillar hyperemia noted.',
            ]);
            Consultation::query()->create([
                'visit_id' => $p1->id,
                'doctor_id' => $doctorUser->id,
                'diagnosis' => 'Acute bacterial tonsillopharyngitis',
                'disease_category_id' => $respiratoryId,
                'treatment_notes' => 'Complete 5-day oral antibiotic course and warm saline gargle.',
            ]);
            if ($amox !== null) {
                Prescription::query()->create([
                    'visit_id' => $p1->id,
                    'medicine_id' => $amox->id,
                    'quantity' => 15,
                    'instructions' => '1 capsule every 8 hours for 5 days',
                ]);
            }
            if ($pcm !== null) {
                Prescription::query()->create([
                    'visit_id' => $p1->id,
                    'medicine_id' => $pcm->id,
                    'quantity' => 10,
                    'instructions' => '1 tablet every 6 hours PRN for fever or throat pain',
                ]);
            }

            $p2 = Visit::query()->create([
                'patient_id' => $patients[14]->id,
                'visit_no' => $nextVisitNo(),
                'visit_date' => $today,
                'current_station' => Station::Pharmacy->value,
                'status' => VisitStatus::InProgress->value,
                'visit_type' => 'follow_up',
                'opened_by' => $regUser->id,
                'queue_started_at' => $now->copy()->subMinutes(44),
            ]);
            $this->seedLogs($p2, [
                [Station::Registration, $now->copy()->subMinutes(44), $now->copy()->subMinutes(40), $regUser->id],
                [Station::Philhealth, $now->copy()->subMinutes(40), $now->copy()->subMinutes(34), $phUser->id],
                [Station::Nurse, $now->copy()->subMinutes(34), $now->copy()->subMinutes(26), $nurseUser->id],
                [Station::Doctor, $now->copy()->subMinutes(26), $now->copy()->subMinutes(15), $doctorUser->id],
                [Station::Pharmacy, $now->copy()->subMinutes(15), null, $pharmUser->id],
            ]);
            VitalSign::query()->create([
                'visit_id' => $p2->id,
                'recorded_by' => $nurseUser->id,
                'bp' => '142/88',
                'temp' => '36.7 °C',
                'pulse' => '76 bpm',
                'resp_rate' => '18 /min',
                'weight' => '70',
                'height' => '170',
                'chief_complaint' => 'Monthly antihypertensive refill and BP check',
                'assessment' => 'Asymptomatic; advised low-sodium diet and daily BP log.',
            ]);
            Consultation::query()->create([
                'visit_id' => $p2->id,
                'doctor_id' => $doctorUser->id,
                'diagnosis' => 'Essential hypertension, controlled on dual maintenance',
                'disease_category_id' => $cardioId,
                'treatment_notes' => 'Continue Losartan 50mg and Amlodipine 5mg daily; follow up in 30 days.',
            ]);
            if ($losartan !== null) {
                Prescription::query()->create([
                    'visit_id' => $p2->id,
                    'medicine_id' => $losartan->id,
                    'quantity' => 30,
                    'instructions' => '1 tablet once daily every morning',
                ]);
            }
            if ($amlodipine !== null) {
                Prescription::query()->create([
                    'visit_id' => $p2->id,
                    'medicine_id' => $amlodipine->id,
                    'quantity' => 30,
                    'instructions' => '1 tablet once daily at bedtime',
                ]);
            }

            // -----------------------------------------------------------------
            // 6. COMPLETED TODAY (2 recent completed visits for turnaround metrics)
            // -----------------------------------------------------------------
            $c1 = Visit::query()->create([
                'patient_id' => $patients[1]->id,
                'visit_no' => $nextVisitNo(),
                'visit_date' => $today,
                'current_station' => Station::Completed->value,
                'status' => VisitStatus::Completed->value,
                'visit_type' => 'outpatient',
                'opened_by' => $regUser->id,
                'queue_started_at' => $now->copy()->subMinutes(125),
                'completed_at' => $now->copy()->subMinutes(65),
            ]);
            $this->seedLogs($c1, [
                [Station::Registration, $now->copy()->subMinutes(125), $now->copy()->subMinutes(118), $regUser->id],
                [Station::Philhealth, $now->copy()->subMinutes(118), $now->copy()->subMinutes(107), $phUser->id],
                [Station::Nurse, $now->copy()->subMinutes(107), $now->copy()->subMinutes(94), $nurseUser->id],
                [Station::Doctor, $now->copy()->subMinutes(94), $now->copy()->subMinutes(76), $doctorUser->id],
                [Station::Pharmacy, $now->copy()->subMinutes(76), $now->copy()->subMinutes(65), $pharmUser->id],
            ]);
            Consultation::query()->create([
                'visit_id' => $c1->id,
                'doctor_id' => $doctorUser->id,
                'diagnosis' => 'Acute bronchitis, mild',
                'disease_category_id' => $respiratoryId,
                'treatment_notes' => 'Hydration and oral mucolytic/cough relief.',
            ]);
            if ($lagundi !== null) {
                Prescription::query()->create([
                    'visit_id' => $c1->id,
                    'medicine_id' => $lagundi->id,
                    'quantity' => 15,
                    'instructions' => '1 tablet 3 times a day for 5 days',
                ]);
            }

            $c2 = Visit::query()->create([
                'patient_id' => $patients[2]->id,
                'visit_no' => $nextVisitNo(),
                'visit_date' => $today,
                'current_station' => Station::Completed->value,
                'status' => VisitStatus::Completed->value,
                'visit_type' => 'yakap',
                'opened_by' => $regUser->id,
                'queue_started_at' => $now->copy()->subMinutes(95),
                'completed_at' => $now->copy()->subMinutes(48),
            ]);
            $this->seedLogs($c2, [
                [Station::Registration, $now->copy()->subMinutes(95), $now->copy()->subMinutes(90), $regUser->id],
                [Station::Philhealth, $now->copy()->subMinutes(90), $now->copy()->subMinutes(81), $phUser->id],
                [Station::Nurse, $now->copy()->subMinutes(81), $now->copy()->subMinutes(68), $nurseUser->id],
                [Station::Doctor, $now->copy()->subMinutes(68), $now->copy()->subMinutes(55), $doctorUser->id],
                [Station::Pharmacy, $now->copy()->subMinutes(55), $now->copy()->subMinutes(48), $pharmUser->id],
            ]);
            Consultation::query()->create([
                'visit_id' => $c2->id,
                'doctor_id' => $doctorUser->id,
                'diagnosis' => 'Allergic rhinitis',
                'disease_category_id' => $respiratoryId,
                'treatment_notes' => 'Avoid dust triggers; bedtime antihistamine for 5 nights.',
            ]);

            AuditLog::query()->create([
                'user_id' => $regUser->id,
                'action' => 'demo_queue_seeded',
                'model' => 'Visit',
                'ip' => '127.0.0.1',
                'decision' => 'allow',
                'details' => [
                    'user_name' => $regUser->name,
                    'user_role' => $regUser->role,
                    'reason' => 'Seeded live active queue visits across PhilHealth, Nurse, Doctor, Laboratory, and Pharmacy for presentation.',
                ],
                'created_at' => $now,
            ]);
        });
    }

    /**
     * @param  array<int, array{0: Station, 1: CarbonInterface, 2: CarbonInterface|null, 3: int|null}>  $steps
     */
    private function seedLogs(Visit $visit, array $steps): void
    {
        foreach ($steps as [$station, $receivedAt, $completedAt, $handledBy]) {
            VisitStationLog::query()->create([
                'visit_id' => $visit->id,
                'station' => $station->value,
                'received_at' => $receivedAt,
                'completed_at' => $completedAt,
                'handled_by' => $handledBy,
            ]);
        }
    }
}
