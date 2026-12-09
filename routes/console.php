<?php

use App\Models\Equipment;
use App\Support\EquipmentStatus;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('gmao:refresh-equipment-status', function () {
    // Équipements dont une maintenance planifiée arrive à échéance aujourd'hui (ou avant).
    $equipments = Equipment::query()
        ->whereNotIn('etat', ['en maintenance', 'retiré'])
        ->whereHas('maintenances', fn ($query) => $query->blocking())
        ->get();

    foreach ($equipments as $equipment) {
        DB::transaction(fn () => EquipmentStatus::refresh($equipment));
    }

    $this->info("{$equipments->count()} équipement(s) passé(s) en maintenance.");
})->purpose('Met en maintenance les équipements dont une intervention planifiée est arrivée à échéance');

Schedule::command('gmao:refresh-equipment-status')->dailyAt('00:05');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
