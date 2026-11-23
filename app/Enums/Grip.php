<?php

namespace App\Enums;

/**
 * 對手持拍方式。
 */
enum Grip: string
{
    case Shakehand = 'shakehand';
    case Penhold = 'penhold';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Shakehand => '橫板',
            self::Penhold => '直板',
            self::Other => '其他',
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
