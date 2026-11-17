<?php

namespace App\Enums;

enum TournamentCategory: string
{
    case Singles = 'singles';
    case Doubles = 'doubles';
    case Team = 'team';
    case Friendly = 'friendly';

    public function label(): string
    {
        return match ($this) {
            self::Singles => '個人單打',
            self::Doubles => '雙打',
            self::Team => '團體賽',
            self::Friendly => '友誼賽／積分賽',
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
