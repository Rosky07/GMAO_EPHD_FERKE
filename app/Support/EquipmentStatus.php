<?php

namespace App\Support;

use App\Models\Equipment;

/**
 * Recalcule l'état d'un équipement à partir de ses maintenances et de son dernier mouvement.
 */
class EquipmentStatus
{
    public static function refresh(Equipment $equipment): void
    {
        $equipment->update(['etat' => self::compute($equipment)]);
    }

    public static function compute(Equipment $equipment): string
    {
        if ($equipment->maintenances()->blocking()->exists()) {
            return 'en maintenance';
        }

        $latestMovement = $equipment->affectations()
            ->latest('date_affectation')
            ->latest('id')
            ->value('type_mouvement');

        return match ($latestMovement) {
            'affectation', 'transfert' => 'distribué',
            'perte' => 'retiré',
            default => 'en stock',
        };
    }
}
