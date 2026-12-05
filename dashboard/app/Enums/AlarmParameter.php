<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Illuminate\Contracts\Support\Htmlable;

enum AlarmParameter: string implements HasLabel
{
    case Pm25 = 'pm2_5';
    case Gas = 'gas';
    case GasLeak = 'gas_leak';
    case SmokeIndication = 'smoke_indication';
    case Temperature = 'temperature';
    case Humidity = 'humidity';
    case Offline = 'offline';
    case SensorNull = 'sensor_null';

    public function label(): string
    {
        return match ($this) {
            self::Pm25 => 'PM2.5',
            self::Gas => 'Gas',
            self::GasLeak => 'Indikasi Kebocoran Gas',
            self::SmokeIndication => 'Indikasi Asap/Pembakaran',
            self::Temperature => 'Suhu',
            self::Humidity => 'Kelembapan',
            self::Offline => 'Perangkat Offline',
            self::SensorNull => 'Sensor Tidak Terbaca',
        };
    }

    public function getLabel(): string|Htmlable|null
    {
        return $this->label();
    }
}
