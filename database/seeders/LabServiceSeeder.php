<?php

namespace Database\Seeders;

use App\Models\LabService;
use Illuminate\Database\Seeder;

class LabServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            ['code' => 'LAB-CBC', 'name' => 'Complete Blood Count (CBC)', 'category' => 'Hematology'],
            ['code' => 'LAB-UA', 'name' => 'Routine Urinalysis', 'category' => 'Clinical Microscopy'],
            ['code' => 'LAB-FA', 'name' => 'Fecalysis (Stool Exam)', 'category' => 'Clinical Microscopy'],
            ['code' => 'LAB-FBS', 'name' => 'Fasting Blood Sugar (FBS)', 'category' => 'Clinical Chemistry'],
            ['code' => 'LAB-LIPID', 'name' => 'Lipid Profile', 'category' => 'Clinical Chemistry'],
            ['code' => 'LAB-HBA1C', 'name' => 'HbA1c Glycated Hemoglobin', 'category' => 'Clinical Chemistry'],
            ['code' => 'LAB-CREAT', 'name' => 'Serum Creatinine & BUN', 'category' => 'Clinical Chemistry'],
            ['code' => 'LAB-DENGUE', 'name' => 'Dengue NS1 / IgG-IgM Rapid Test', 'category' => 'Serology'],
            ['code' => 'LAB-SPUTUM', 'name' => 'AFB Sputum Microscopy', 'category' => 'Microbiology'],
            ['code' => 'LAB-CXR', 'name' => 'Chest X-Ray (PA View)', 'category' => 'Radiology'],
        ];

        foreach ($services as $service) {
            LabService::query()->updateOrCreate(
                ['code' => $service['code']],
                [
                    'name' => $service['name'],
                    'category' => $service['category'],
                    'is_active' => true,
                ],
            );
        }
    }
}
