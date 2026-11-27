<?php

namespace App\Enums\Goza;

enum GozaIncidentCategory: string
{
    case BoundaryViolation = 'boundary_violation';
    case GarbageViolation = 'garbage_violation';
    case NoiseSpeaker = 'noise_speaker';
    case PrivateProperty = 'private_property';
    case SafetyFire = 'safety_fire';
    case AttitudeComplaint = 'attitude_complaint';
    case EquipmentDamage = 'equipment_damage';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::BoundaryViolation => '越境・ハミ出し陳列',
            self::GarbageViolation => 'ゴミ排出ルール違反',
            self::NoiseSpeaker => '拡声器・音量違反',
            self::PrivateProperty => '私有地無断荷置き',
            self::SafetyFire => '火気・防風ウエイト不備',
            self::AttitudeComplaint => '接客態度・苦情対応',
            self::EquipmentDamage => '貸出備品破損・紛失',
            self::Other => 'その他事象',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
