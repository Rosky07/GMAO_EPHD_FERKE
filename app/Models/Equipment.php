<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\URL;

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
        'reception_id',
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

    public function reception(): BelongsTo
    {
        return $this->belongsTo(Reception::class);
    }

    public function affectations(): HasMany
    {
        return $this->hasMany(Affectation::class, 'equipement_id');
    }

    public function maintenances(): HasMany
    {
        return $this->hasMany(Maintenance::class, 'equipement_id');
    }

    public function interventionRequests(): HasMany
    {
        return $this->hasMany(InterventionRequest::class, 'equipement_id');
    }

    /**
     * Lien imprimé dans le QR code pour signaler une panne sans compte.
     * La signature est relative : l'étiquette reste valable si l'adresse du serveur change.
     */
    public function reportUrl(): string
    {
        return url(URL::signedRoute('interventions.public.create', $this, absolute: false));
    }
}
