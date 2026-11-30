<?php

namespace App\Enums;

enum DamageZone: string
{
    case FrontBumper = 'front_bumper';
    case Hood = 'hood';
    case Windshield = 'windshield';
    case Roof = 'roof';
    case RearWindow = 'rear_window';
    case Trunk = 'trunk';
    case RearBumper = 'rear_bumper';
    case FrontLeftFender = 'front_left_fender';
    case FrontLeftDoor = 'front_left_door';
    case RearLeftDoor = 'rear_left_door';
    case RearLeftFender = 'rear_left_fender';
    case FrontRightFender = 'front_right_fender';
    case FrontRightDoor = 'front_right_door';
    case RearRightDoor = 'rear_right_door';
    case RearRightFender = 'rear_right_fender';
    case Wheels = 'wheels';

    public function label(): string
    {
        return match ($this) {
            self::FrontBumper => __('Front bumper'),
            self::Hood => __('Hood'),
            self::Windshield => __('Windshield'),
            self::Roof => __('Roof'),
            self::RearWindow => __('Rear window'),
            self::Trunk => __('Trunk / tailgate'),
            self::RearBumper => __('Rear bumper'),
            self::FrontLeftFender => __('Front left wing'),
            self::FrontLeftDoor => __('Front left door'),
            self::RearLeftDoor => __('Rear left door'),
            self::RearLeftFender => __('Rear left wing'),
            self::FrontRightFender => __('Front right wing'),
            self::FrontRightDoor => __('Front right door'),
            self::RearRightDoor => __('Rear right door'),
            self::RearRightFender => __('Rear right wing'),
            self::Wheels => __('Wheels / tyres'),
        };
    }
}
