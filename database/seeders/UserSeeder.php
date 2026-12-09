<?php

namespace Database\Seeders;

use App\Enums\Station;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Dr. Elena Santos',
                'email' => 'admin@superconnect.test',
                'role' => UserRole::Admin->value,
                'assigned_station' => null,
                'station' => 'Admin Office',
            ],
            [
                'name' => 'Maya Cruz',
                'email' => 'registration@superconnect.test',
                'role' => UserRole::Registration->value,
                'assigned_station' => Station::Registration->value,
                'station' => Station::Registration->deskLabel(),
            ],
            [
                'name' => 'Paolo Villanueva',
                'email' => 'philhealth@superconnect.test',
                'role' => UserRole::Philhealth->value,
                'assigned_station' => Station::Philhealth->value,
                'station' => Station::Philhealth->deskLabel(),
            ],
            [
                'name' => 'Nurse Clara Bautista',
                'email' => 'nurse@superconnect.test',
                'role' => UserRole::Nurse->value,
                'assigned_station' => Station::Nurse->value,
                'station' => Station::Nurse->deskLabel(),
            ],
            [
                'name' => 'Dr. Marcus Reyes',
                'email' => 'doctor@superconnect.test',
                'role' => UserRole::Doctor->value,
                'assigned_station' => Station::Doctor->value,
                'station' => Station::Doctor->deskLabel(),
            ],
            [
                'name' => 'Jessa Navarro, RMT',
                'email' => 'laboratory@superconnect.test',
                'role' => UserRole::Laboratory->value,
                'assigned_station' => Station::Laboratory->value,
                'station' => Station::Laboratory->deskLabel(),
            ],
            [
                'name' => 'Claire Mendoza, RPh',
                'email' => 'pharmacy@superconnect.test',
                'role' => UserRole::Pharmacy->value,
                'assigned_station' => Station::Pharmacy->value,
                'station' => Station::Pharmacy->deskLabel(),
            ],
        ];

        foreach ($accounts as $account) {
            User::query()->updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'role' => $account['role'],
                    'assigned_station' => $account['assigned_station'],
                    'station' => $account['station'],
                    'duty_status' => 'on_duty',
                    'is_active' => true,
                    'email_verified_at' => now(),
                    'password' => 'password',
                ],
            );
        }
    }
}
