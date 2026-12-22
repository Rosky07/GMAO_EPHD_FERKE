<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reception extends Model
{
    protected $fillable = [
        'numero_bon_livraison',
        'date_reception',
        'quantite_recue',
        'fournisseur_id',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'date_reception' => 'date',
            'quantite_recue' => 'integer',
        ];
    }

    public function fournisseur(): BelongsTo
    {
        return $this->belongsTo(Fournisseur::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Appareils créés par cette réception. */
    public function equipments(): HasMany
    {
        return $this->hasMany(Equipment::class, 'reception_id');
    }
}
