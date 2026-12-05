<?php

namespace App\Models;

use App\Enums\SensorParameter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Threshold extends Model
{
    protected $fillable = [
        'device_id',
        'parameter',
        'warn_min',
        'warn_max',
        'crit_min',
        'crit_max',
        'hysteresis',
        'min_duration_sec',
        'is_enabled',
    ];

    protected function casts(): array
    {
        return [
            'parameter' => SensorParameter::class,
            'is_enabled' => 'boolean',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
