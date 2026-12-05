<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Illuminate\Contracts\Support\Htmlable;

enum SensorParameter: string implements HasLabel
{
    case Pm25 = 'pm2_5';
    case GasPpm = 'gas_ppm';
    case Temperature = 'temperature';
    case Humidity = 'humidity';

    public function label(): string
    {
        return match ($this) {
            self::Pm25 => 'PM2.5 (µg/m³)',
            self::GasPpm => 'Gas (ppm)',
            self::Temperature => 'Suhu (°C)',
            self::Humidity => 'Kelembapan (%RH)',
        };
    }

    public function getLabel(): string|Htmlable|null
    {
        return $this->label();
    }
}
