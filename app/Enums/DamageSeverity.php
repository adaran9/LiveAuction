<?php

namespace App\Enums;

enum DamageSeverity: string
{
    case Minor = 'minor';
    case Major = 'major';

    public function label(): string
    {
        return match ($this) {
            self::Minor => __('Minor'),
            self::Major => __('Major'),
        };
    }
}
