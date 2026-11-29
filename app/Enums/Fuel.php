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
            self::Petrol => __('Petrol'),
            self::Diesel => __('Diesel'),
            self::Electric => __('Electric'),
            self::Hybrid => __('Hybrid'),
            self::PluginHybrid => __('Plug-in hybrid'),
            self::Lpg => __('LPG'),
        };
    }
}
