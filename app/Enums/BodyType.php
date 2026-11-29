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
            self::Hatchback => 'Hatchback',
            self::Sedan => 'Sedan',
            self::Estate => 'Estate',
            self::Suv => 'SUV',
            self::Coupe => 'Coupe',
            self::Convertible => 'Convertible',
            self::Van => 'Van',
        };
    }
}
