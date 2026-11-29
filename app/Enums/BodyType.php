<?php

namespace App\Enums;

enum BodyType: string
{
    case Hatchback = 'hatchback';
    case Sedan = 'sedan';
    case Estate = 'estate';
    case Suv = 'suv';
    case Coupe = 'coupe';
    case Convertible = 'convertible';
    case Van = 'van';

    public function label(): string
    {
        return match ($this) {
            self::Hatchback => __('Hatchback'),
            self::Sedan => __('Sedan'),
            self::Estate => __('Estate'),
            self::Suv => __('SUV'),
            self::Coupe => __('Coupe'),
            self::Convertible => __('Convertible'),
            self::Van => __('Van'),
        };
    }
}
