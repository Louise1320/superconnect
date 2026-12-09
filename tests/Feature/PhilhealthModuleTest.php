<?php

namespace Tests\Feature;

use App\Enums\Station;
use App\Enums\UserRole;
use App\Enums\VisitStatus;
use App\Models\Patient;
use App\Models\PhilhealthRecord;
use App\Models\PhilhealthTransaction;
use App\Models\User;
use App\Models\Visit;
use App\Models\VisitStationLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhilhealthModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_philhealth_officer_can_view_patient_profile_and_save_outcomes_with_webcam_or_file_upload(): void
    {
        Storage::fake('local');

        $philhealth = User::factory()->withRole(UserRole::Philhealth)->create();
        $nurse = User::factory()->withRole(UserRole::Nurse)->create();
        $patient = Patient::factory()->create([
            'first_name' => 'Clarissa',
            'last_name' => 'Ramos',
            'barangay' => 'Cogon',
        ]);
        $visit = Visit::factory()->for($patient)->atStation(Station::Philhealth, VisitStatus::Waiting)->create();

        // Nurse cannot access visit at philhealth station
        $this->actingAs($nurse)->get(route('visits.show', $visit))->assertForbidden();

        // PhilHealth officer views profile & visit
        $this->actingAs($philhealth)->get(route('visits.show', $visit))
            ->assertOk()
            ->assertSee('Clarissa Ramos')
            ->assertSee($patient->patient_no)
            ->assertSee('Cogon');

        // 1. Webcam base64 photo capture + newly_registered_yakap outcome
        $tinyPngBase64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
        $this->actingAs($philhealth)->patch(route('visits.philhealth', $visit), [
            'verification_outcome' => 'newly_registered_yakap',
            'photo_data' => $tinyPngBase64,
        ])->assertRedirect(route('visits.show', $visit));

        $record = PhilhealthRecord::query()->where('visit_id', $visit->id)->firstOrFail();
        $this->assertSame('newly_registered_yakap', $record->verification_outcome);
        $this->assertNotNull($record->photo_path);
        Storage::disk('local')->assertExists($record->photo_path);

        // Authorized PhilHealth officer can fetch stored photo; Nurse cannot
        $this->actingAs($philhealth)->get(route('visits.philhealth.photo', $visit))->assertOk();
        $this->actingAs($nurse)->get(route('visits.philhealth.photo', $visit))->assertForbidden();

        // 2. File upload fallback + registered_other_facility outcome
        $upload = UploadedFile::fake()->image('patient-fallback.jpg', 120, 120);
        $this->actingAs($philhealth)->patch(route('visits.philhealth', $visit), [
            'verification_outcome' => 'registered_other_facility',
            'photo_file' => $upload,
        ])->assertRedirect(route('visits.show', $visit));

        $record->refresh();
        $this->assertSame('registered_other_facility', $record->verification_outcome);
        Storage::disk('local')->assertExists($record->photo_path);
    }

    public function test_printable_registration_and_qr_authorization_slips_include_disclaimer_and_audit_logs(): void
    {
        $philhealth = User::factory()->withRole(UserRole::Philhealth)->create();
        $visit = Visit::factory()->atStation(Station::Philhealth, VisitStatus::InProgress)->create();

        $this->actingAs($philhealth)->patch(route('visits.philhealth', $visit), [
            'verification_outcome' => 'newly_registered_yakap',
            'registration_slip_no' => 'PH-SLIP-1001',
            'authorization_code' => 'YAKAP-AUTH99',
        ])->assertRedirect();

        $disclaimer = 'System-generated copy for health center record-keeping only. Not an official PhilHealth document.';

        $this->actingAs($philhealth)->get(route('visits.philhealth.registration-slip', $visit))
            ->assertOk()
            ->assertSee('PH-SLIP-1001')
            ->assertSee($disclaimer);

        $this->actingAs($philhealth)->get(route('visits.philhealth.authorization-slip', $visit))
            ->assertOk()
            ->assertSee('YAKAP-AUTH99')
            ->assertSee('<svg', false)
            ->assertSee($disclaimer);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $philhealth->id,
            'visit_id' => $visit->id,
            'action' => 'print_slip',
            'decision' => 'allow',
        ]);
    }

    public function test_remaining_yearly_balance_is_computed_strictly_from_recorded_transactions(): void
    {
        config()->set('superconnect.philhealth.yearly_limit', 10000.00);

        $philhealth = User::factory()->withRole(UserRole::Philhealth)->create();
        $patient = Patient::factory()->create();
        $visit = Visit::factory()->for($patient)->atStation(Station::Philhealth, VisitStatus::InProgress)->create();

        // Prior-year transaction must NOT affect current year's remaining balance
        PhilhealthTransaction::query()->create([
            'patient_id' => $patient->id,
            'visit_id' => $visit->id,
            'amount' => 4000.00,
            'description' => 'Previous Year Consultation',
            'date' => now()->subYear()->toDateString(),
        ]);

        // Record current-year transactions
        $this->actingAs($philhealth)->post(route('visits.philhealth.transactions.store', $visit), [
            'amount' => 1500.00,
            'description' => 'YAKAP Initial Benefit',
            'date' => now()->toDateString(),
        ])->assertRedirect(route('visits.show', $visit));

        $this->actingAs($philhealth)->post(route('visits.philhealth.transactions.store', $visit), [
            'amount' => 2500.00,
            'description' => 'Diagnostic Benefit',
            'date' => now()->toDateString(),
        ])->assertRedirect(route('visits.show', $visit));

        // 10000 - (1500 + 2500) = 6000.00
        $this->actingAs($philhealth)->get(route('visits.show', $visit))
            ->assertOk()
            ->assertSee('PHP 10,000.00')
            ->assertSee('PHP 4,000.00')
            ->assertSee('PHP 6,000.00');

        // Exceeding remaining yearly limit (6000.00) must fail validation
        $this->actingAs($philhealth)->post(route('visits.philhealth.transactions.store', $visit), [
            'amount' => 7000.00,
            'description' => 'Over Limit Benefit',
            'date' => now()->toDateString(),
        ])->assertSessionHasErrors('amount');
    }

    public function test_forward_to_nurse_transitions_visit_and_immediately_revokes_philhealth_access(): void
    {
        $philhealth = User::factory()->withRole(UserRole::Philhealth)->create();
        $nurse = User::factory()->withRole(UserRole::Nurse)->create();
        $visit = Visit::factory()->atStation(Station::Philhealth, VisitStatus::InProgress)->create();

        VisitStationLog::query()->create([
            'visit_id' => $visit->id,
            'station' => Station::Philhealth->value,
            'received_at' => now()->subMinutes(5),
        ]);

        $this->actingAs($philhealth)->patch(route('visits.philhealth.forward', $visit))
            ->assertRedirect(route('station.queue'));

        $visit->refresh();
        $this->assertSame(Station::Nurse->value, $visit->current_station);
        $this->assertSame(VisitStatus::Waiting->value, $visit->status);

        $closedPhilhealthLog = VisitStationLog::query()
            ->where('visit_id', $visit->id)
            ->where('station', Station::Philhealth->value)
            ->firstOrFail();
        $this->assertNotNull($closedPhilhealthLog->completed_at);
        $this->assertSame($philhealth->id, $closedPhilhealthLog->handled_by);

        $this->assertDatabaseHas('visit_station_logs', [
            'visit_id' => $visit->id,
            'station' => Station::Nurse->value,
            'completed_at' => null,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $philhealth->id,
            'visit_id' => $visit->id,
            'action' => 'forward',
            'decision' => 'allow',
        ]);

        // PhilHealth loses access immediately after forwarding; Nurse gains access
        $this->actingAs($philhealth)->get(route('visits.show', $visit))->assertForbidden();
        $this->actingAs($nurse)->get(route('visits.show', $visit))->assertOk();
    }
}
