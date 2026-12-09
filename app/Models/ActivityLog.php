<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    public $timestamps = false;

    protected $table = 'logs';

    protected $fillable = ['user_id', 'action', 'type_action', 'entity_type', 'entity_id', 'date_action'];

    protected function casts(): array
    {
        return ['date_action' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
