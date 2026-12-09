<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            'MATERNITÉ/GYNÉCO',
            'ORL',
            'KINÉ',
            'OPHTALMO',
            'CABINET DENTAIRE',
            'CHIRURGIE',
            'MÉDECINE',
            'PÉDIATRIE',
            'UNT',
            'CARDIOLOGIE',
            'DERMATOLOGIE',
            'RADIOLOGIE',
            'LABORATOIRE',
            'SERVICE VIH',
            'GESTION DE DONNÉES',
            'SERVICE HYGIÈNE',
        ];

        foreach ($services as $nom) {
            Service::firstOrCreate(
                ['nom_service' => $nom],
                ['description' => "Service hospitalier : {$nom}"],
            );
        }
    }
}
