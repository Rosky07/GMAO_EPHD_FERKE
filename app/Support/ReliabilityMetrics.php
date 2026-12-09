<?php

namespace App\Support;

use App\Models\Equipment;
use App\Models\Maintenance;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Indicateurs de fiabilité d'un équipement, calculés sur ses interventions terminées.
 *
 * - Pannes : interventions de type Corrective ou Réparation.
 * - MTTR (temps moyen de réparation) : durée moyenne d'intervention des pannes.
 * - MTBF (temps moyen entre pannes) : (heures de service − temps d'arrêt) / nombre de pannes.
 * - Disponibilité : (heures de service − temps d'arrêt) / heures de service.
 *
 * La relation « maintenances » doit être chargée : aucun accès base n'est fait ici.
 */
class ReliabilityMetrics
{
    /**
     * @return array{interventions: int, failures: int, downtime_hours: float, mttr_hours: ?float, mtbf_hours: ?float, availability_percent: ?float, service_hours: float}
     */
    public static function forEquipment(Equipment $equipment, ?CarbonInterface $from = null, ?CarbonInterface $to = null): array
    {
        $serviceStart = CarbonImmutable::parse($equipment->date_acquisition ?? $equipment->created_at ?? now())->startOfDay();
        $start = $from !== null && $from->greaterThan($serviceStart) ? CarbonImmutable::parse($from)->startOfDay() : $serviceStart;
        $end = $to !== null ? CarbonImmutable::parse($to)->endOfDay() : CarbonImmutable::now();
        if ($end->greaterThan(CarbonImmutable::now())) {
            $end = CarbonImmutable::now();
        }

        $completed = $equipment->maintenances
            ->filter(fn (Maintenance $maintenance): bool => $maintenance->statut === 'terminée'
                && ($maintenance->date_execution === null
                    || ($maintenance->date_execution->betweenIncluded($start->startOfDay(), $end))));
        $failures = $completed->filter(fn (Maintenance $maintenance): bool => $maintenance->isFailure());
        $repairDurations = $failures->pluck('duree_intervention_heures')->filter(fn ($hours): bool => $hours !== null);

        $serviceHours = max(0.0, (float) $start->diffInMinutes($end) / 60);
        $downtime = (float) $completed->sum(fn (Maintenance $maintenance): float => (float) $maintenance->temps_arret_heures);
        $uptime = max(0.0, $serviceHours - $downtime);

        return [
            'interventions' => $completed->count(),
            'failures' => $failures->count(),
            'downtime_hours' => $downtime,
            'mttr_hours' => $repairDurations->isEmpty() ? null : (float) $repairDurations->avg(),
            'mtbf_hours' => $failures->isEmpty() ? null : $uptime / $failures->count(),
            'availability_percent' => $serviceHours > 0 ? $uptime / $serviceHours * 100 : null,
            'service_hours' => $serviceHours,
        ];
    }
}
