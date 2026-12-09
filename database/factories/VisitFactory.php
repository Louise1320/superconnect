<?php

namespace Database\Factories;

use App\Enums\RecordSensitivity;
use App\Enums\Station;
use App\Enums\VisitStatus;
use App\Models\Patient;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Visit>
 */
class VisitFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'patient_id' => Patient::factory(),
            'visit_no' => 'V-'.now()->format('Ymd').'-'.str_pad((string) fake()->unique()->numberBetween(1, 999), 3, '0', STR_PAD_LEFT),
            'visit_date' => now()->toDateString(),
            'current_station' => Station::Registration->value,
            'status' => VisitStatus::Waiting->value,
            'visit_type' => fake()->randomElement(['outpatient', 'yakap', 'follow_up']),
            'sensitivity' => RecordSensitivity::Standard->value,
            'queue_started_at' => now(),
        ];
    }

    public function atStation(Station $station, VisitStatus $status = VisitStatus::Waiting): static
    {
        return $this->state(fn (array $attributes) => [
            'current_station' => $station->value,
            'status' => $status->value,
        ]);
    }
}
