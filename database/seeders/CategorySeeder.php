<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['nom_categorie' => 'Médical', 'description' => 'Équipements médicaux de diagnostic et de traitement'],
            ['nom_categorie' => 'Paramédical', 'description' => 'Matériel paramédical et de soins'],
            ['nom_categorie' => 'Informatique', 'description' => 'Matériel informatique et périphériques'],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(
                ['nom_categorie' => $category['nom_categorie']],
                ['description' => $category['description']],
            );
        }
    }
}
