<?php

namespace App\Models;

use App\Enums\DeviceStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Device extends Model
{
    use HasFactory;

    protected $fillable = [
        'device_id',
        'name',
        'location_note',
        'latitude',
        'longitude',
        'fw_version',
        'ip_address',
        'status',
        'last_seen_at',
        'last_reading_id',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'status' => DeviceStatus::class,
            'last_seen_at' => 'datetime',
            'is_active' => 'boolean',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function sensorReadings(): HasMany
    {
        return $this->hasMany(SensorReading::class);
    }

    public function readingsHourly(): HasMany
    {
        return $this->hasMany(ReadingHourly::class);
    }

    public function alarms(): HasMany
    {
        return $this->hasMany(Alarm::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(DeviceStatusLog::class);
    }

    public function thresholds(): HasMany
    {
        return $this->hasMany(Threshold::class);
    }

    public function lastReading(): BelongsTo
    {
        return $this->belongsTo(SensorReading::class, 'last_reading_id');
    }
}
