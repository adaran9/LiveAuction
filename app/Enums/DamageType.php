<?php

namespace App\Enums;

enum DamageType: string
{
    case Scratch = 'scratch';
    case Dent = 'dent';
    case Rust = 'rust';
    case Paint = 'paint';
    case Crack = 'crack';
    case Missing = 'missing';

    public function label(): string
    {
        return match ($this) {
            self::Scratch => __('Scratch'),
            self::Dent => __('Dent'),
            self::Rust => __('Rust'),
            self::Paint => __('Paint damage'),
            self::Crack => __('Crack'),
            self::Missing => __('Missing part'),
        };
    }
}
