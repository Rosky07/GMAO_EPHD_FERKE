<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Equipment extends Model
{
    protected $table = 'equipements';

    protected $fillable = [
        'code_unique',
        'designation',
        'marque',
        'modele',
        'numero_serie',
        'quantite',
        'seuil_alerte',
        'etat',
        'date_acquisition',
        'source_financement',
        'categorie_id',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'date_acquisition' => 'date',
            'quantite' => 'integer',
            'seuil_alerte' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'categorie_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function affectations(): HasMany
    {
        return $this->hasMany(Affectation::class, 'equipement_id');
    }

    public function maintenances(): HasMany
    {
        return $this->hasMany(Maintenance::class, 'equipement_id');
    }
}
