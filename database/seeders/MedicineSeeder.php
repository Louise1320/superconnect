<?php

namespace Database\Seeders;

use App\Models\DiseaseCategory;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use Illuminate\Database\Seeder;

class MedicineSeeder extends Seeder
{
    public function run(): void
    {
        $categories = DiseaseCategory::query()->pluck('id', 'slug');

        $medicines = [
            ['name' => 'Amoxicillin 500mg Capsule', 'unit' => 'capsule', 'threshold' => 30, 'slug' => 'respiratory', 'batch' => 'AMX-2026-01', 'qty' => 18, 'days' => 240],
            ['name' => 'Paracetamol 500mg Tablet', 'unit' => 'tablet', 'threshold' => 50, 'slug' => 'respiratory', 'batch' => 'PCM-2026-01', 'qty' => 420, 'days' => 360],
            ['name' => 'Salbutamol 100mcg Inhaler', 'unit' => 'inhaler', 'threshold' => 10, 'slug' => 'respiratory', 'batch' => 'SLB-2026-01', 'qty' => 0, 'days' => 180],
            ['name' => 'Lagundi 600mg Tablet', 'unit' => 'tablet', 'threshold' => 30, 'slug' => 'respiratory', 'batch' => 'LAG-2026-01', 'qty' => 180, 'days' => 270],
            ['name' => 'Cetirizine 10mg Tablet', 'unit' => 'tablet', 'threshold' => 25, 'slug' => 'respiratory', 'batch' => 'CET-2026-01', 'qty' => 140, 'days' => 300],
            ['name' => 'Losartan 50mg Tablet', 'unit' => 'tablet', 'threshold' => 40, 'slug' => 'cardiovascular', 'batch' => 'LOS-2026-01', 'qty' => 110, 'days' => 18],
            ['name' => 'Amlodipine 5mg Tablet', 'unit' => 'tablet', 'threshold' => 40, 'slug' => 'cardiovascular', 'batch' => 'AML-2026-01', 'qty' => 240, 'days' => 330],
            ['name' => 'Simvastatin 20mg Tablet', 'unit' => 'tablet', 'threshold' => 30, 'slug' => 'cardiovascular', 'batch' => 'SIM-2026-01', 'qty' => 95, 'days' => 210],
            ['name' => 'Metformin 500mg Tablet', 'unit' => 'tablet', 'threshold' => 40, 'slug' => 'endocrine-metabolic', 'batch' => 'MET-2026-01', 'qty' => 260, 'days' => 320],
            ['name' => 'Gliclazide 80mg Tablet', 'unit' => 'tablet', 'threshold' => 20, 'slug' => 'endocrine-metabolic', 'batch' => 'GLI-2026-01', 'qty' => 15, 'days' => 190],
            ['name' => 'Oral Rehydration Salts (ORS) Sachet', 'unit' => 'sachet', 'threshold' => 40, 'slug' => 'gastrointestinal', 'batch' => 'ORS-2026-01', 'qty' => 310, 'days' => 400],
            ['name' => 'Omeprazole 20mg Capsule', 'unit' => 'capsule', 'threshold' => 25, 'slug' => 'gastrointestinal', 'batch' => 'OME-2026-01', 'qty' => 150, 'days' => 250],
            ['name' => 'Loperamide 2mg Capsule', 'unit' => 'capsule', 'threshold' => 20, 'slug' => 'gastrointestinal', 'batch' => 'LOP-2026-01', 'qty' => 80, 'days' => 22],
            ['name' => 'Doxycycline 100mg Capsule', 'unit' => 'capsule', 'threshold' => 20, 'slug' => 'vector-borne', 'batch' => 'DOX-2026-01', 'qty' => 75, 'days' => 280],
            ['name' => 'Hydrocortisone 1% Cream 15g', 'unit' => 'tube', 'threshold' => 15, 'slug' => 'dermatological', 'batch' => 'HYD-2026-01', 'qty' => 34, 'days' => 220],
        ];

        foreach ($medicines as $item) {
            $medicine = Medicine::query()->updateOrCreate(
                ['name' => $item['name']],
                [
                    'unit' => $item['unit'],
                    'stock_threshold' => $item['threshold'],
                    'disease_category_id' => $categories[$item['slug']] ?? null,
                ],
            );

            MedicineBatch::query()->updateOrCreate(
                [
                    'medicine_id' => $medicine->id,
                    'batch_no' => $item['batch'],
                ],
                [
                    'quantity' => $item['qty'],
                    'expiry_date' => now()->addDays($item['days'])->toDateString(),
                ],
            );
        }
    }
}
