<?php

namespace Tests\Feature;

use App\Enums\Station;
use App\Enums\UserRole;
use App\Enums\VisitStatus;
use App\Models\AuditLog;
use App\Models\LabService;
use App\Models\User;
use App\Models\Visit;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SystemAuditAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_abac_denials_on_polling_endpoints_and_inactive_duty_toggle_are_audit_logged(): void
    {
        $offDutyNurse = User::factory()->withRole(UserRole::Nurse)->offDuty()->create();
        $doctor = User::factory()->withRole(UserRole::Doctor)->create();
        $inactiveStaff = User::factory()->withRole(UserRole::Pharmacy)->inactive()->create();

        $this->actingAs($offDutyNurse)->getJson(route('poll.station-queue'))->assertForbidden();
        $this->actingAs($doctor)->getJson(route('poll.registration-queue-monitor'))->assertForbidden();
        $this->actingAs($doctor)->getJson(route('poll.admin-metrics'))->assertForbidden();
        $this->actingAs($inactiveStaff)->patch(route('duty-status.toggle'))->assertForbidden();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $offDutyNurse->id,
            'action' => 'access_denied',
            'decision' => 'deny',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $doctor->id,
            'action' => 'access_denied',
            'decision' => 'deny',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $inactiveStaff->id,
            'action' => 'access_denied',
            'decision' => 'deny',
        ]);
    }

    public function test_partial_doctor_route_submission_enforces_consultation_validation(): void
    {
        $doctor = User::factory()->withRole(UserRole::Doctor)->create();
        $visit = Visit::factory()->atStation(Station::Doctor, VisitStatus::InProgress)->create();

        $this->actingAs($doctor)->from(route('visits.show', $visit))
            ->patch(route('visits.doctor.route', [$visit, 'pharmacy']), [
                'diagnosis' => 'Suspected Dengue',
                'treatment_notes' => '',
            ])
            ->assertSessionHasErrors('treatment_notes');

        $this->assertSame(Station::Doctor->value, $visit->fresh()->current_station);
    }

    public function test_queue_and_chart_pages_avoid_n_plus_one_queries(): void
    {
        $this->seed(DatabaseSeeder::class);

        $registration = User::query()->where('role', UserRole::Registration->value)->firstOrFail();
        $labTech = User::query()->where('role', UserRole::Laboratory->value)->firstOrFail();
        $doctor = User::query()->where('role', UserRole::Doctor->value)->firstOrFail();
        $service = LabService::query()->firstOrFail();

        // Create 8 extra active laboratory visits with lab requests to verify constant query count
        $labVisits = Visit::factory()
            ->count(8)
            ->sequence(fn ($seq) => ['visit_no' => 'V-AUDIT-'.str_pad((string) ($seq->index + 1), 3, '0', STR_PAD_LEFT)])
            ->atStation(Station::Laboratory, VisitStatus::Waiting)
            ->create();
        foreach ($labVisits as $lv) {
            $lv->labRequests()->create([
                'lab_service_id' => $service->id,
                'type' => 'onsite',
                'status' => 'pending',
                'requested_by' => $doctor->id,
            ]);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($registration)->get(route('registration.queue-monitor'))->assertOk();
        $queueMonitorQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($labTech)->get(route('laboratory.requests.index'))->assertOk();
        $labWorklistQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($doctor)->get(route('analytics.index'))->assertOk();
        $analyticsQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThan(20, $queueMonitorQueries);
        $this->assertLessThan(20, $labWorklistQueries);
        $this->assertLessThan(20, $analyticsQueries);
        $this->assertGreaterThan(0, AuditLog::query()->count());
    }
}
