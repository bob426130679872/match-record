<?php

namespace App\Enums;

enum MatchFormat: string
{
    case Singles = 'singles';
    case Doubles = 'doubles';

    public function label(): string
    {
        return match ($this) {
            self::Singles => '單打',
            self::Doubles => '雙打',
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
