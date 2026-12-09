<?php

namespace Database\Seeders;

use App\Models\DiseaseCategory;
use Illuminate\Database\Seeder;

class DiseaseCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Respiratory', 'slug' => 'respiratory'],
            ['name' => 'Vector-Borne', 'slug' => 'vector-borne'],
            ['name' => 'Gastrointestinal', 'slug' => 'gastrointestinal'],
            ['name' => 'Cardiovascular', 'slug' => 'cardiovascular'],
            ['name' => 'Endocrine & Metabolic', 'slug' => 'endocrine-metabolic'],
            ['name' => 'Dermatological', 'slug' => 'dermatological'],
            ['name' => 'Genitourinary (UTI)', 'slug' => 'genitourinary'],
            ['name' => 'Musculoskeletal', 'slug' => 'musculoskeletal'],
            ['name' => 'Ophthalmologic & ENT', 'slug' => 'ophthalmologic-ent'],
            ['name' => 'Infectious & Febrile', 'slug' => 'infectious-febrile'],
            ['name' => 'Nutritional & Preventive', 'slug' => 'nutritional-preventive'],
        ];

        foreach ($categories as $category) {
            DiseaseCategory::query()->updateOrCreate(
                ['slug' => $category['slug']],
                ['name' => $category['name']],
            );
        }
    }
}
