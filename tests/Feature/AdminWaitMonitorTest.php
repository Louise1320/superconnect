<?php

namespace Tests\Feature;

use App\Enums\Station;
use App\Enums\UserRole;
use App\Enums\VisitStatus;
use App\Models\Consultation;
use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use App\Models\VisitStationLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminWaitMonitorTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_is_denied_from_admin_wait_monitor_and_logged(): void
    {
        $doctor = User::factory()->withRole(UserRole::Doctor)->create();
        $registration = User::factory()->withRole(UserRole::Registration)->create();

        $this->actingAs($doctor)->get(route('admin.wait-monitor.index'))->assertForbidden();
        $this->actingAs($registration)->getJson(route('poll.admin-wait-monitor'))->assertForbidden();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $doctor->id,
            'action' => 'access_denied',
            'decision' => 'deny',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $registration->id,
            'action' => 'access_denied',
            'decision' => 'deny',
        ]);
    }

    public function test_admin_can_monitor_station_wait_times_in_minutes_and_hours_without_clinical_details(): void
    {
        $admin = User::factory()->admin()->create();
        $patient = Patient::factory()->create([
            'patient_no' => 'SHD-WAIT-001',
            'first_name' => 'SecretPatient',
            'last_name' => 'HiddenName',
        ]);

        // Visit 1: spent 18m in Registration, now waiting 1h 30m at Nurse
        $visit1 = Visit::factory()->atStation(Station::Nurse, VisitStatus::Waiting)->create([
            'patient_id' => $patient->id,
            'visit_no' => 'V-WAIT-101',
            'queue_started_at' => now()->subMinutes(108),
        ]);

        VisitStationLog::query()->create([
            'visit_id' => $visit1->id,
            'station' => Station::Registration->value,
            'received_at' => now()->subMinutes(108),
            'completed_at' => now()->subMinutes(90),
        ]);

        VisitStationLog::query()->create([
            'visit_id' => $visit1->id,
            'station' => Station::Nurse->value,
            'received_at' => now()->subMinutes(90),
            'completed_at' => null,
        ]);

        // Visit 2: waiting 45m at Doctor with confidential diagnosis (must remain hidden from Admin)
        $visit2 = Visit::factory()->atStation(Station::Doctor, VisitStatus::InProgress)->create([
            'visit_no' => 'V-WAIT-102',
            'queue_started_at' => now()->subMinutes(45),
        ]);
        VisitStationLog::query()->create([
            'visit_id' => $visit2->id,
            'station' => Station::Doctor->value,
            'received_at' => now()->subMinutes(45),
            'completed_at' => null,
        ]);
        Consultation::query()->create([
            'visit_id' => $visit2->id,
            'diagnosis' => 'Confidential Pulmonary Finding',
            'treatment_notes' => 'Confidential medication plan',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.wait-monitor.index'));

        $response->assertOk()
            ->assertSee('Station Wait-Time Monitor')
            ->assertSee('V-WAIT-101')
            ->assertSee('SHD-WAIT-001')
            ->assertSee('1h 30m')
            ->assertSee('Registration: 18m')
            ->assertSee('V-WAIT-102')
            ->assertSee('45m')
            ->assertDontSee('SecretPatient')
            ->assertDontSee('Confidential Pulmonary Finding');

        // Filter by nurse station only
        $this->actingAs($admin)->get(route('admin.wait-monitor.index', ['station' => 'nurse']))
            ->assertOk()
            ->assertSee('V-WAIT-101')
            ->assertDontSee('V-WAIT-102');
    }

    public function test_admin_wait_monitor_polling_endpoint_returns_live_metrics_without_n_plus_one(): void
    {
        $admin = User::factory()->admin()->create();

        for ($i = 1; $i <= 6; $i++) {
            $visit = Visit::factory()->atStation(Station::Pharmacy, VisitStatus::Waiting)->create([
                'visit_no' => "V-POLL-{$i}",
                'queue_started_at' => now()->subMinutes(10 * $i),
            ]);
            VisitStationLog::query()->create([
                'visit_id' => $visit->id,
                'station' => Station::Pharmacy->value,
                'received_at' => now()->subMinutes(10 * $i),
                'completed_at' => null,
            ]);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $json = $this->actingAs($admin)->getJson(route('poll.admin-wait-monitor'));
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $json->assertOk()
            ->assertJsonPath('authorized', true)
            ->assertJsonPath('kpis.active_visits', 6)
            ->assertJsonPath('kpis.longest_wait', '1h')
            ->assertJsonPath('kpis.over_30m', 4);

        $this->assertLessThan(15, $queryCount);
    }
}
