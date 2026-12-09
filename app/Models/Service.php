<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    protected $fillable = [
        'nom_service',
        'description',
    ];

    public function affectations(): HasMany
    {
        return $this->hasMany(Affectation::class, 'service_id');
    }
}
