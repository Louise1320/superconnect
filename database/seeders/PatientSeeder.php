<?php

namespace Database\Seeders;

use App\Enums\RecordSensitivity;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Seeder;

class PatientSeeder extends Seeder
{
    public function run(): void
    {
        $creatorId = User::query()->where('role', 'registration')->value('id');

        $barangays = [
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
            'Matti',
            'Igpit',
            'Kapatagan',
            'Dulangan',
            'Colorado',
        ];

        $firstNames = [
            'Mateo', 'Lucia', 'Ramon', 'Hannah', 'Gabriel',
            'Camille', 'Rafael', 'Sofia', 'Andres', 'Beatriz',
            'Lorenzo', 'Clarissa', 'Miguel', 'Teresita', 'Daniel',
            'Angela', 'Marco', 'Nadia', 'Enrique', 'Patricia',
            'Adrian', 'Bianca', 'Victor', 'Marisol', 'Tomas',
            'Isabel', 'Cesar', 'Liza', 'Eduardo', 'Rowena',
        ];

        $lastNames = [
            'Alvarez', 'Soriano', 'Delgado', 'Pineda', 'Velasco',
            'Ocampo', 'Bautista', 'Mendoza', 'Villanueva', 'Ramos',
            'Navarro', 'Castro', 'Salazar', 'Torres', 'Flores',
            'Aquino', 'Morales', 'Castillo', 'Mercado', 'Rivera',
            'Padilla', 'Domingo', 'Ferrer', 'Miranda', 'Valdez',
            'Cabrera', 'Santiago', 'De Leon', 'Magno', 'Tolentino',
        ];

        for ($i = 1; $i <= 30; $i++) {
            $patientNo = 'SHD-2026-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT);
            $barangay = $barangays[($i - 1) % count($barangays)];
            $firstName = $firstNames[$i - 1];
            $lastName = $lastNames[$i - 1];
            $sex = $i % 2 === 0 ? 'female' : 'male';
            $birthYear = 1958 + (($i * 3) % 48);
            $birthMonth = str_pad((string) ((($i * 5) % 12) + 1), 2, '0', STR_PAD_LEFT);
            $birthDay = str_pad((string) ((($i * 7) % 27) + 1), 2, '0', STR_PAD_LEFT);

            Patient::query()->updateOrCreate(
                ['patient_no' => $patientNo],
                [
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'birthdate' => "{$birthYear}-{$birthMonth}-{$birthDay}",
                    'sex' => $sex,
                    'contact_no' => '0917-000-'.str_pad((string) (1000 + $i), 4, '0', STR_PAD_LEFT),
                    'barangay' => $barangay,
                    'address' => 'Purok '.(($i % 7) + 1).", Brgy. {$barangay}, Digos City, Davao del Sur",
                    'philhealth_pin' => $i % 5 === 0 ? null : '00-'.str_pad((string) (100000000 + ($i * 1234)), 9, '0', STR_PAD_LEFT).'-'.($i % 9),
                    'sensitivity' => $i % 6 === 0 ? RecordSensitivity::Restricted->value : RecordSensitivity::Standard->value,
                    'created_by' => $creatorId,
                ],
            );
        }
    }
}
