<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fournisseur extends Model
{
    public const TYPES = [
        'fournisseur' => 'Fournisseur',
        'partenaire' => 'Partenaire',
        'donateur' => 'Donateur',
    ];

    protected $table = 'fournisseurs';

    protected $fillable = [
        'nom_fournisseur',
        'type_fournisseur',
        'telephone',
        'email',
        'adresse',
    ];

    public function typeLabel(): string
    {
        return self::TYPES[$this->type_fournisseur] ?? ucfirst((string) $this->type_fournisseur);
    }

    public function receptions(): HasMany
    {
        return $this->hasMany(Reception::class);
    }
}
