<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SensorReading extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'device_id',
        'temperature',
        'humidity',
        'pm1_0',
        'pm2_5',
        'pm10',
        'gas_ppm',
        'gas_raw',
        'gas_warming_up',
        'rssi',
        'uptime',
        'seq',
        'recorded_at',
        'received_at',
    ];

    protected function casts(): array
    {
        return [
            'temperature' => 'decimal:2',
            'humidity' => 'decimal:2',
            'pm1_0' => 'decimal:1',
            'pm2_5' => 'decimal:1',
            'pm10' => 'decimal:1',
            'gas_warming_up' => 'boolean',
            'recorded_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
