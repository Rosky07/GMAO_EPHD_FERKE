<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Panne signalée par le personnel soignant en scannant l'étiquette QR d'un équipement.
 */
class InterventionRequest extends Model
{
    protected $table = 'demandes_intervention';

    protected $fillable = [
        'equipement_id',
        'service_id',
        'nom_demandeur',
        'telephone',
        'urgence',
        'description',
        'statut',
        'motif_rejet',
        'maintenance_id',
        'traitee_par',
        'traitee_le',
    ];

    protected function casts(): array
    {
        return [
            'traitee_le' => 'datetime',
        ];
    }

    public function scopePending(Builder $query): void
    {
        $query->where('statut', 'nouvelle');
    }

    public function isPending(): bool
    {
        return $this->statut === 'nouvelle';
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipement_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function maintenance(): BelongsTo
    {
        return $this->belongsTo(Maintenance::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'traitee_par');
    }
}
