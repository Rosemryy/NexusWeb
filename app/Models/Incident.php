<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Incident extends Model
{
    protected $fillable = [
        'router_id',
        'type',
        'severity',
        'title',
        'root_cause',
        'recommendation',
        'notified_telegram',
        'notified_whatsapp',
        'acknowledged_at',
        'resolved_at',
    ];

    protected $casts = [
        'notified_telegram' => 'boolean',
        'notified_whatsapp' => 'boolean',
        'acknowledged_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }
}
