<?php

namespace App\Support;

use App\Models\Equipment;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Création d'appareils identifiés individuellement : une ligne par unité, chacune avec son code unique.
 * Utilisé par l'ajout manuel d'équipements et par les réceptions fournisseurs.
 */
class EquipmentUnits
{
    /**
     * Valide la liste de numéros de série (un par ligne, facultative) pour la quantité donnée.
     *
     * @return Collection<int, string>
     */
    public static function serialNumbers(?string $input, int $quantity, string $field = 'numeros_serie'): Collection
    {
        $serials = collect(preg_split('/\R/u', $input ?? '') ?: [])
            ->map(fn (string $serial): string => trim($serial))
            ->filter()
            ->values();

        if ($serials->isNotEmpty() && $serials->count() !== $quantity) {
            throw ValidationException::withMessages([$field => 'Indiquez un numéro de série par appareil, ou laissez ce champ vide.']);
        }
        if ($serials->count() !== $serials->unique()->count()) {
            throw ValidationException::withMessages([$field => 'Chaque numéro de série doit être unique.']);
        }
        if ($serials->isNotEmpty() && Equipment::whereIn('numero_serie', $serials)->exists()) {
            throw ValidationException::withMessages([$field => 'Un numéro de série existe déjà dans le parc.']);
        }

        return $serials;
    }

    /**
     * Crée $quantity appareils en stock à partir des attributs communs. À appeler dans une transaction.
     *
     * @param  Collection<int, string>  $serials
     * @return Collection<int, Equipment>
     */
    public static function create(array $attributes, int $quantity, Collection $serials, int $userId): Collection
    {
        $created = collect();
        for ($unit = 0; $unit < $quantity; $unit++) {
            $created->push(Equipment::create($attributes + [
                'code_unique' => self::uniqueCode(),
                'numero_serie' => $serials->get($unit),
                'quantite' => 1,
                'etat' => 'en stock',
                'user_id' => $userId,
            ]));
        }

        return $created;
    }

    public static function uniqueCode(): string
    {
        do {
            $code = 'EQ-'.now()->format('Y').'-'.Str::upper(Str::random(10));
        } while (Equipment::where('code_unique', $code)->exists());

        return $code;
    }
}
