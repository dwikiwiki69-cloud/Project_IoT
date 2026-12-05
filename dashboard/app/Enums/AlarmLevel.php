<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Contracts\Support\Htmlable;

enum AlarmLevel: string implements HasColor, HasLabel
{
    case Warning = 'warning';
    case Critical = 'critical';

    public function label(): string
    {
        return match ($this) {
            self::Warning => 'Waspada',
            self::Critical => 'Bahaya',
        };
    }

    public function getLabel(): string|Htmlable|null
    {
        return $this->label();
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Warning => 'warning',
            self::Critical => 'danger',
        };
    }
}
