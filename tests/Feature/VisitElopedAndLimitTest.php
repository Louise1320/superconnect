<?php

namespace Tests\Feature;

use App\Enums\Station;
use App\Enums\UserRole;
use App\Enums\VisitStatus;
use App\Models\AuditLog;
use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use App\Models\VisitStationLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitElopedAndLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_visit_exceeding_24_hours_automatically_stops_as_eloped_with_capped_duration(): void
    {
        $philhealthUser = User::factory()->withRole(UserRole::Philhealth)->create();
        $patient = Patient::factory()->create();

        $expiredStart = now()->subHours(150)->startOfMinute();
        $expiredVisit = Visit::query()->create([
            'patient_id' => $patient->id,
            'visit_no' => 'V-20261209-099',
            'visit_date' => $expiredStart->toDateString(),
            'current_station' => Station::Philhealth->value,
            'status' => VisitStatus::Waiting->value,
            'visit_type' => 'outpatient',
            'opened_by' => $philhealthUser->id,
            'queue_started_at' => $expiredStart,
        ]);

        $expiredLog = VisitStationLog::query()->create([
            'visit_id' => $expiredVisit->id,
            'station' => Station::Philhealth->value,
            'received_at' => $expiredStart,
        ]);

        $freshStart = now()->subHours(2)->startOfMinute();
        $freshVisit = Visit::query()->create([
            'patient_id' => $patient->id,
            'visit_no' => 'V-20261215-001',
            'visit_date' => $freshStart->toDateString(),
            'current_station' => Station::Philhealth->value,
            'status' => VisitStatus::InProgress->value,
            'visit_type' => 'outpatient',
            'opened_by' => $philhealthUser->id,
            'queue_started_at' => $freshStart,
        ]);

        VisitStationLog::query()->create([
            'visit_id' => $freshVisit->id,
            'station' => Station::Philhealth->value,
            'received_at' => $freshStart,
        ]);

        $this->actingAs($philhealthUser)
            ->get(route('station.queue'))
            ->assertOk()
            ->assertDontSee($expiredVisit->visit_no)
            ->assertSee($freshVisit->visit_no);

        $expiredVisit->refresh();
        $expiredLog->refresh();
        $freshVisit->refresh();

        $expectedCappedAt = $expiredStart->copy()->addHours(24);

        $this->assertSame(VisitStatus::Eloped->value, $expiredVisit->status);
        $this->assertNotNull($expiredVisit->completed_at);
        $this->assertTrue($expiredVisit->completed_at->equalTo($expectedCappedAt));
        $this->assertNotNull($expiredLog->completed_at);
        $this->assertTrue($expiredLog->completed_at->equalTo($expectedCappedAt));

        $this->assertSame(VisitStatus::InProgress->value, $freshVisit->status);
        $this->assertNull($freshVisit->completed_at);

        $this->assertTrue(
            AuditLog::query()
                ->where('action', 'auto_eloped')
                ->where('model', 'Visit')
                ->where('model_id', $expiredVisit->id)
                ->exists()
        );
    }

    public function test_staff_can_mark_active_visit_as_eloped_and_abac_locks_subsequent_edits(): void
    {
        $nurse = User::factory()->withRole(UserRole::Nurse)->create();
        $patient = Patient::factory()->create();

        $visit = Visit::query()->create([
            'patient_id' => $patient->id,
            'visit_no' => 'V-20261215-002',
            'visit_date' => now()->toDateString(),
            'current_station' => Station::Nurse->value,
            'status' => VisitStatus::InProgress->value,
            'visit_type' => 'outpatient',
            'opened_by' => $nurse->id,
            'queue_started_at' => now()->subMinutes(35),
        ]);

        $openLog = VisitStationLog::query()->create([
            'visit_id' => $visit->id,
            'station' => Station::Nurse->value,
            'received_at' => now()->subMinutes(20),
        ]);

        $this->actingAs($nurse)
            ->patch(route('visits.eloped', $visit))
            ->assertRedirect(route('station.queue'));

        $visit->refresh();
        $openLog->refresh();

        $this->assertSame(VisitStatus::Eloped->value, $visit->status);
        $this->assertNotNull($visit->completed_at);
        $this->assertNotNull($openLog->completed_at);
        $this->assertSame($nurse->id, $openLog->handled_by);

        $this->assertTrue(
            AuditLog::query()
                ->where('user_id', $nurse->id)
                ->where('action', 'eloped')
                ->where('model', 'Visit')
                ->where('model_id', $visit->id)
                ->exists()
        );

        // ABAC blocks re-opening or editing an eloped visit
        $this->actingAs($nurse)
            ->patch(route('visits.eloped', $visit))
            ->assertForbidden();

        $this->actingAs($nurse)
            ->patch(route('visits.start', $visit))
            ->assertForbidden();
    }

    public function test_other_station_staff_cannot_mark_visit_at_different_station_as_eloped(): void
    {
        $nurse = User::factory()->withRole(UserRole::Nurse)->create();
        $doctor = User::factory()->withRole(UserRole::Doctor)->create();
        $patient = Patient::factory()->create();

        $visitAtDoctor = Visit::query()->create([
            'patient_id' => $patient->id,
            'visit_no' => 'V-20261215-003',
            'visit_date' => now()->toDateString(),
            'current_station' => Station::Doctor->value,
            'status' => VisitStatus::Waiting->value,
            'visit_type' => 'outpatient',
            'opened_by' => $doctor->id,
            'queue_started_at' => now()->subMinutes(15),
        ]);

        $this->actingAs($nurse)
            ->patch(route('visits.eloped', $visitAtDoctor))
            ->assertForbidden();

        $visitAtDoctor->refresh();
        $this->assertSame(VisitStatus::Waiting->value, $visitAtDoctor->status);
    }

    public function test_artisan_command_closes_expired_visits(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $patient = Patient::factory()->create();

        $started = now()->subHours(30);
        $visit = Visit::query()->create([
            'patient_id' => $patient->id,
            'visit_no' => 'V-20261214-010',
            'visit_date' => $started->toDateString(),
            'current_station' => Station::Nurse->value,
            'status' => VisitStatus::Waiting->value,
            'visit_type' => 'outpatient',
            'opened_by' => $admin->id,
            'queue_started_at' => $started,
        ]);

        VisitStationLog::query()->create([
            'visit_id' => $visit->id,
            'station' => Station::Nurse->value,
            'received_at' => $started,
        ]);

        $this->artisan('visits:close-expired')
            ->assertExitCode(0);

        $visit->refresh();
        $this->assertSame(VisitStatus::Eloped->value, $visit->status);
    }
}
