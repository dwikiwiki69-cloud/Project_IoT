<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReadingHourly extends Model
{
    protected $table = 'readings_hourly';

    public $timestamps = false;

    protected $fillable = [
        'device_id',
        'hour_start',
        'temperature_avg',
        'temperature_min',
        'temperature_max',
        'humidity_avg',
        'humidity_min',
        'humidity_max',
        'pm2_5_avg',
        'pm2_5_min',
        'pm2_5_max',
        'pm10_avg',
        'pm10_min',
        'pm10_max',
        'gas_ppm_avg',
        'gas_ppm_min',
        'gas_ppm_max',
        'samples_count',
    ];

    protected function casts(): array
    {
        return [
            'hour_start' => 'datetime',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
