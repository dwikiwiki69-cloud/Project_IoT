<?php

namespace App\Models;

use App\Enums\AlarmLevel;
use App\Enums\AlarmParameter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Alarm extends Model
{
    protected $fillable = [
        'device_id',
        'parameter',
        'level',
        'trigger_value',
        'peak_value',
        'message',
        'started_at',
        'ended_at',
        'acknowledged_by',
        'acknowledged_at',
        'ack_note',
        'last_notified_at',
    ];

    protected function casts(): array
    {
        return [
            'parameter' => AlarmParameter::class,
            'level' => AlarmLevel::class,
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'acknowledged_at' => 'datetime',
            'last_notified_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('ended_at');
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function acknowledgedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }

    public function notificationLogs(): HasMany
    {
        return $this->hasMany(NotificationLog::class);
    }
}
