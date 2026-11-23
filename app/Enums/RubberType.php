<?php

namespace App\Enums;

/**
 * 對手正手／反手的膠皮配置。表單也可以自訂，自訂的直接存文字，顯示時照原樣。
 */
enum RubberType: string
{
    case Inverted = 'inverted';
    case ShortPips = 'short_pips';
    case MediumPips = 'medium_pips';
    case LongPips = 'long_pips';
    case Anti = 'anti';

    /** 自訂配置的長度上限 */
    public const int MAX_CUSTOM_LENGTH = 30;

    public function label(): string
    {
        return match ($this) {
            self::Inverted => '平面',
            self::ShortPips => '短顆',
            self::MediumPips => '中顆',
            self::LongPips => '長顆',
            self::Anti => 'Anti',
        };
    }

    /**
     * 預設選項顯示中文，自訂的照原樣。
     */
    public static function labelFor(string $value): string
    {
        return self::tryFrom($value)?->label() ?? $value;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case) => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
