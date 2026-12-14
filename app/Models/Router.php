<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Router extends Model
{
    protected $fillable = [
        'name',
        'location',
        'model',
        'host',
        'api_port',
        'routeros_version',
        'status',
        'cpu_load',
        'ram_usage',
        'latency_ms',
        'rx_mbps',
        'tx_mbps',
        'uptime',
    ];

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }
}
