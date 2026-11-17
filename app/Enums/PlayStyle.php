<?php

namespace App\Enums;

/**
 * 對手打法快速標籤。
 */
enum PlayStyle: string
{
    case RightHanded = 'right';
    case LeftHanded = 'left';
    case Shakehand = 'shakehand';
    case Penhold = 'penhold';
    case Inverted = 'inverted';
    case LongPips = 'long_pips';
    case ShortPips = 'short_pips';
    case Chopper = 'chopper';

    public function label(): string
    {
        return match ($this) {
            self::RightHanded => '右手',
            self::LeftHanded => '左手',
            self::Shakehand => '橫拍',
            self::Penhold => '直拍',
            self::Inverted => '反膠',
            self::LongPips => '長顆',
            self::ShortPips => '生顆',
            self::Chopper => '削球',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case) => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
