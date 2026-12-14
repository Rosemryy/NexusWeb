<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AlertSetting extends Model
{
    protected $fillable = [
        'telegram_enabled',
        'telegram_chat_id',
        'whatsapp_enabled',
        'whatsapp_number',
        'cpu_threshold_pct',
        'latency_threshold_ms',
        'packet_loss_threshold_pct',
    ];

    protected $casts = [
        'telegram_enabled' => 'boolean',
        'whatsapp_enabled' => 'boolean',
    ];
}
