<?php

namespace Database\Factories;

use App\Enums\RecordSensitivity;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Patient>
 */
class PatientFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $barangay = fake()->randomElement([
            'Zone 1',
            'Zone 2',
            'Zone 3',
            'Tres de Mayo',
            'San Jose',
            'Cogon',
            'Aplaya',
            'Ruparan',
            'Sinawilan',
            'Kiagot',
        ]);

        return [
            'patient_no' => 'SHD-2026-'.str_pad((string) fake()->unique()->numberBetween(1000, 9999), 4, '0', STR_PAD_LEFT),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'birthdate' => fake()->dateTimeBetween('-70 years', '-5 years')->format('Y-m-d'),
            'sex' => fake()->randomElement(['male', 'female']),
            'contact_no' => '0917-000-'.fake()->numerify('####'),
            'barangay' => $barangay,
            'address' => 'Purok '.fake()->numberBetween(1, 8).", Brgy. {$barangay}, Digos City, Davao del Sur",
            'philhealth_pin' => '00-'.fake()->numerify('#########').'-'.fake()->randomDigit(),
            'sensitivity' => RecordSensitivity::Standard->value,
        ];
    }

    public function restricted(): static
    {
        return $this->state(fn (array $attributes) => [
            'sensitivity' => RecordSensitivity::Restricted->value,
        ]);
    }
}
