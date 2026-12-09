<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Maintenance extends Model
{
    /** Types d'intervention comptés comme des pannes dans les indicateurs de fiabilité. */
    public const FAILURE_TYPES = ['Corrective', 'Réparation'];

    protected $fillable = [
        'type_maintenance',
        'description',
        'date_prevue',
        'date_execution',
        'statut',
        'periodicite_mois',
        'maintenance_origine_id',
        'duree_intervention_heures',
        'temps_arret_heures',
        'user_id',
        'equipement_id',
        'technicien_id',
    ];

    protected function casts(): array
    {
        return [
            'date_prevue' => 'date',
            'date_execution' => 'date',
            'periodicite_mois' => 'integer',
            'duree_intervention_heures' => 'float',
            'temps_arret_heures' => 'float',
        ];
    }

    /**
     * Intervention encore planifiée alors que sa date prévue est dépassée.
     * Une intervention « en cours » a démarré : elle n'est pas considérée en retard.
     */
    public function scopeOverdue(Builder $query): void
    {
        $query->where('statut', 'planifiée')
            ->whereDate('date_prevue', '<', now()->toDateString());
    }

    /**
     * Intervention qui immobilise l'équipement : en cours, ou planifiée dont la date est arrivée.
     * Une intervention planifiée dans le futur laisse l'équipement disponible.
     */
    public function scopeBlocking(Builder $query): void
    {
        $query->where(function (Builder $query): void {
            $query->where('statut', 'en cours')
                ->orWhere(function (Builder $query): void {
                    $query->where('statut', 'planifiée')
                        ->where(function (Builder $query): void {
                            $query->whereNull('date_prevue')
                                ->orWhereDate('date_prevue', '<=', now()->toDateString());
                        });
                });
        });
    }

    public function isOverdue(): bool
    {
        return $this->statut === 'planifiée'
            && $this->date_prevue !== null
            && $this->date_prevue->lt(now()->startOfDay());
    }

    public function isFailure(): bool
    {
        return in_array($this->type_maintenance, self::FAILURE_TYPES, true);
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipement_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function technicien(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technicien_id');
    }

    public function origine(): BelongsTo
    {
        return $this->belongsTo(self::class, 'maintenance_origine_id');
    }

    public function nextOccurrence(): HasOne
    {
        return $this->hasOne(self::class, 'maintenance_origine_id');
    }
}
