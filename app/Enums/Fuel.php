<?php

namespace App\Enums;

enum Fuel: string
{
    case Petrol = 'petrol';
    case Diesel = 'diesel';
    case Electric = 'electric';
    case Hybrid = 'hybrid';
    case PluginHybrid = 'plugin_hybrid';
    case Lpg = 'lpg';

    public function label(): string
    {
        return match ($this) {
            self::Petrol => 'Petrol',
            self::Diesel => 'Diesel',
            self::Electric => 'Electric',
            self::Hybrid => 'Hybrid',
            self::PluginHybrid => 'Plug-in hybrid',
            self::Lpg => 'LPG',
        };
    }
}
