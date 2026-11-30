<?php

namespace App\Enums;

/** Equipment a seller can tick; grouped for the car page. Labels are English keys, translated in the UI. */
enum Equipment: string
{
    // Comfort
    case AirConditioning = 'air_conditioning';
    case ClimateControl = 'climate_control';
    case HeatedSeats = 'heated_seats';
    case VentilatedSeats = 'ventilated_seats';
    case ElectricSeats = 'electric_seats';
    case Leather = 'leather';
    case HeatedSteering = 'heated_steering';
    case KeylessEntry = 'keyless_entry';
    case CruiseControl = 'cruise_control';
    case PanoramicRoof = 'panoramic_roof';
    // Safety & assistance
    case ParkingSensors = 'parking_sensors';
    case RearCamera = 'rear_camera';
    case Camera360 = 'camera_360';
    case AdaptiveCruise = 'adaptive_cruise';
    case BlindSpot = 'blind_spot';
    case LaneAssist = 'lane_assist';
    case LedHeadlights = 'led_headlights';
    case Isofix = 'isofix';
    // Multimedia
    case Navigation = 'navigation';
    case AppleCarPlay = 'apple_carplay';
    case AndroidAuto = 'android_auto';
    case Bluetooth = 'bluetooth';
    case PremiumAudio = 'premium_audio';
    case WirelessCharging = 'wireless_charging';
    case HeadUpDisplay = 'head_up_display';
    case DigitalCockpit = 'digital_cockpit';
    // Exterior
    case AlloyWheels = 'alloy_wheels';
    case TowBar = 'tow_bar';
    case RoofRails = 'roof_rails';
    case SportPackage = 'sport_package';

    public function group(): string
    {
        return match ($this) {
            self::AirConditioning, self::ClimateControl, self::HeatedSeats, self::VentilatedSeats, self::ElectricSeats,
            self::Leather, self::HeatedSteering, self::KeylessEntry, self::CruiseControl, self::PanoramicRoof => 'Comfort',
            self::ParkingSensors, self::RearCamera, self::Camera360, self::AdaptiveCruise, self::BlindSpot,
            self::LaneAssist, self::LedHeadlights, self::Isofix => 'Safety & assistance',
            self::Navigation, self::AppleCarPlay, self::AndroidAuto, self::Bluetooth, self::PremiumAudio,
            self::WirelessCharging, self::HeadUpDisplay, self::DigitalCockpit => 'Multimedia',
            self::AlloyWheels, self::TowBar, self::RoofRails, self::SportPackage => 'Exterior',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::AirConditioning => 'Air conditioning',
            self::ClimateControl => 'Automatic climate control',
            self::HeatedSeats => 'Heated seats',
            self::VentilatedSeats => 'Ventilated seats',
            self::ElectricSeats => 'Electric seats',
            self::Leather => 'Leather interior',
            self::HeatedSteering => 'Heated steering wheel',
            self::KeylessEntry => 'Keyless entry',
            self::CruiseControl => 'Cruise control',
            self::PanoramicRoof => 'Panoramic roof',
            self::ParkingSensors => 'Parking sensors',
            self::RearCamera => 'Rear camera',
            self::Camera360 => '360° camera',
            self::AdaptiveCruise => 'Adaptive cruise control',
            self::BlindSpot => 'Blind spot assist',
            self::LaneAssist => 'Lane keeping assist',
            self::LedHeadlights => 'LED headlights',
            self::Isofix => 'Isofix',
            self::Navigation => 'Navigation',
            self::AppleCarPlay => 'Apple CarPlay',
            self::AndroidAuto => 'Android Auto',
            self::Bluetooth => 'Bluetooth',
            self::PremiumAudio => 'Premium audio',
            self::WirelessCharging => 'Wireless charging',
            self::HeadUpDisplay => 'Head-up display',
            self::DigitalCockpit => 'Digital cockpit',
            self::AlloyWheels => 'Alloy wheels',
            self::TowBar => 'Tow bar',
            self::RoofRails => 'Roof rails',
            self::SportPackage => 'Sport package',
        };
    }
}
