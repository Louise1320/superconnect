<?php

namespace Tests\Feature;

use App\Enums\Station;
use App\Enums\UserRole;
use App\Enums\VisitStatus;
use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use App\Models\VisitStationLog;
use App\Services\VisitWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class RegistrationAndWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_can_search_create_patient_with_digos_barangay_and_open_visit_at_philhealth(): void
    {
        $registration = User::factory()->withRole(UserRole::Registration)->create();

        // Invalid barangay is rejected
        $this->actingAs($registration)->post(route('patients.store'), [
            'first_name' => 'Elena',
            'last_name' => 'Mendoza',
            'birthdate' => '1992-03-10',
            'sex' => 'female',
            'contact_no' => '0917-000-1234',
            'barangay' => 'NonExistentBarangay',
            'address' => 'Purok 1',
        ])->assertSessionHasErrors('barangay');

        // Valid Digos City barangay creates patient + opens visit V-YYYYMMDD-001 at philhealth
        $this->actingAs($registration)->post(route('patients.store'), [
            'first_name' => 'Elena',
            'last_name' => 'Mendoza',
            'birthdate' => '1992-03-10',
            'sex' => 'female',
            'contact_no' => '0917-000-1234',
            'barangay' => 'Tres de Mayo',
            'address' => 'Purok 3, Brgy. Tres de Mayo, Digos City',
            'visit_type' => 'yakap',
            'create_visit' => '1',
        ])->assertRedirect();

        $patient = Patient::query()->firstOrFail();
        $visit = Visit::query()->firstOrFail();

        $this->assertMatchesRegularExpression('/^V-\d{8}-001$/', $visit->visit_no);
        $this->assertSame(Station::Philhealth->value, $visit->current_station);

        // Search patient by barangay and open a second visit
        $this->actingAs($registration)->get(route('patients.index', ['search' => 'Tres de Mayo']))
            ->assertOk()
            ->assertSee('Elena Mendoza');

        $this->actingAs($registration)->post(route('visits.store'), [
            'patient_id' => $patient->id,
            'visit_type' => 'follow_up',
            'advance_immediately' => '1',
        ])->assertRedirect();

        $secondVisit = Visit::query()->latest('id')->firstOrFail();
        $this->assertMatchesRegularExpression('/^V-\d{8}-002$/', $secondVisit->visit_no);
        $this->assertSame(Station::Philhealth->value, $secondVisit->current_station);
    }

    public function test_forward_to_enforces_workflow_order_and_manages_station_logs_and_audit_logs(): void
    {
        $actor = User::factory()->withRole(UserRole::Registration)->create();
        $workflow = app(VisitWorkflowService::class);

        $patient = Patient::factory()->create();
        $visit = $workflow->registerVisit($patient, $actor, [
            'visit_type' => 'outpatient',
            'advance_immediately' => false,
        ]);

        $this->assertSame(Station::Registration->value, $visit->current_station);

        // Invalid jump: registration -> doctor must fail
        $this->expectException(InvalidArgumentException::class);
        $workflow->forwardTo($visit, Station::Doctor, $actor);
    }

    public function test_forward_to_completes_valid_paths_with_and_without_laboratory(): void
    {
        $actor = User::factory()->withRole(UserRole::Doctor)->create();
        $workflow = app(VisitWorkflowService::class);
        $patient = Patient::factory()->create();

        // Path A: registration -> philhealth -> nurse -> doctor -> laboratory -> pharmacy -> completed
        $visitWithLab = $workflow->registerVisit($patient, $actor, ['advance_immediately' => false]);
        foreach ([
            Station::Philhealth,
            Station::Nurse,
            Station::Doctor,
            Station::Laboratory,
            Station::Pharmacy,
            Station::Completed,
        ] as $next) {
            $from = $visitWithLab->current_station;
            $visitWithLab = $workflow->forwardTo($visitWithLab, $next, $actor);

            $this->assertSame($next->value, $visitWithLab->current_station);

            $closedLog = VisitStationLog::query()
                ->where('visit_id', $visitWithLab->id)
                ->where('station', $from)
                ->first();
            $this->assertNotNull($closedLog?->completed_at);
            $this->assertSame($actor->id, $closedLog?->handled_by);

            if ($next !== Station::Completed) {
                $openLog = VisitStationLog::query()
                    ->where('visit_id', $visitWithLab->id)
                    ->where('station', $next->value)
                    ->whereNull('completed_at')
                    ->first();
                $this->assertNotNull($openLog);
            }

            $this->assertDatabaseHas('audit_logs', [
                'visit_id' => $visitWithLab->id,
                'action' => 'forward',
                'decision' => 'allow',
            ]);
        }

        $this->assertSame(VisitStatus::Completed->value, $visitWithLab->status);

        // Path B: optional laboratory skipped (doctor -> pharmacy -> completed)
        $visitNoLab = $workflow->registerVisit($patient, $actor, ['advance_immediately' => false]);
        $visitNoLab = $workflow->forwardTo($visitNoLab, Station::Philhealth, $actor);
        $visitNoLab = $workflow->forwardTo($visitNoLab, Station::Nurse, $actor);
        $visitNoLab = $workflow->forwardTo($visitNoLab, Station::Doctor, $actor);
        $visitNoLab = $workflow->forwardTo($visitNoLab, Station::Pharmacy, $actor);
        $visitNoLab = $workflow->forwardTo($visitNoLab, Station::Completed, $actor);

        $this->assertSame(Station::Completed->value, $visitNoLab->current_station);
        $this->assertSame(VisitStatus::Completed->value, $visitNoLab->status);
    }

    public function test_forward_to_rejects_backwards_and_completed_transitions(): void
    {
        $workflow = app(VisitWorkflowService::class);
        $visit = Visit::factory()->atStation(Station::Doctor, VisitStatus::Waiting)->create();

        try {
            $workflow->forwardTo($visit, Station::Nurse);
            $this->fail('Expected InvalidArgumentException for backwards transition.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Invalid workflow transition', $e->getMessage());
        }

        $completedVisit = Visit::factory()->atStation(Station::Completed, VisitStatus::Completed)->create();
        $this->expectException(InvalidArgumentException::class);
        $workflow->forwardTo($completedVisit, Station::Pharmacy);
    }

    public function test_registration_live_queue_monitor_and_five_second_polling_endpoint(): void
    {
        $registration = User::factory()->withRole(UserRole::Registration)->create();
        $nurse = User::factory()->withRole(UserRole::Nurse)->create();

        $activePhilhealth = Visit::factory()->atStation(Station::Philhealth, VisitStatus::Waiting)->create();
        $activeDoctor = Visit::factory()->atStation(Station::Doctor, VisitStatus::InProgress)->create();
        $completed = Visit::factory()->atStation(Station::Completed, VisitStatus::Completed)->create();

        $this->actingAs($registration)->get(route('registration.queue-monitor'))
            ->assertOk()
            ->assertSee('data-sc-poll-interval="5000"', false)
            ->assertSee($activePhilhealth->visit_no)
            ->assertSee($activeDoctor->visit_no)
            ->assertDontSee($completed->visit_no);

        $this->actingAs($registration)->getJson(route('poll.registration-queue-monitor'))
            ->assertOk()
            ->assertJsonPath('authorized', true)
            ->assertJsonPath('active_count', 2)
            ->assertJsonStructure([
                'authorized',
                'active_count',
                'station_counts',
                'visits' => [
                    '*' => ['visit_no', 'patient_name', 'patient_no', 'barangay', 'current_station', 'station_label', 'status', 'status_label', 'waiting_time'],
                ],
                'polled_at',
            ]);

        // Non-registration staff are blocked from queue monitor & polling
        $this->actingAs($nurse)->get(route('registration.queue-monitor'))->assertForbidden();
        $this->actingAs($nurse)->getJson(route('poll.registration-queue-monitor'))->assertForbidden();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $nurse->id,
            'action' => 'access_denied',
            'decision' => 'deny',
        ]);
    }

    public function test_my_queue_lists_only_visits_at_current_users_station(): void
    {
        $nurse = User::factory()->withRole(UserRole::Nurse)->create();
        $doctor = User::factory()->withRole(UserRole::Doctor)->create();

        $nurseVisit = Visit::factory()->atStation(Station::Nurse, VisitStatus::Waiting)->create();
        $doctorVisit = Visit::factory()->atStation(Station::Doctor, VisitStatus::Waiting)->create();

        $this->actingAs($nurse)->get(route('station.queue'))
            ->assertOk()
            ->assertSee('My Queue')
            ->assertSee($nurseVisit->visit_no)
            ->assertDontSee($doctorVisit->visit_no);

        $this->actingAs($doctor)->get(route('station.queue'))
            ->assertOk()
            ->assertSee('My Queue')
            ->assertSee($doctorVisit->visit_no)
            ->assertDontSee($nurseVisit->visit_no);

        // Off-duty staff cannot access My Queue
        $offDutyNurse = User::factory()->withRole(UserRole::Nurse)->offDuty()->create();
        $this->actingAs($offDutyNurse)->get(route('station.queue'))->assertForbidden();
    }
}
