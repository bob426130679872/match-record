<?php

namespace App\Support;

use App\Enums\Grip;
use App\Enums\Handedness;
use App\Enums\RubberType;

/**
 * 對手打法：持拍手、持拍方式、正手配置、反手配置四區，各自單選（正反手可以自訂文字）。
 * 勝率篩選用「區:值」表示一個條件，例如 hand:left、backhand:long_pips。
 */
class OpponentStyle
{
    /** 篩選條件的區 => matchups 欄位 */
    public const array FILTER_COLUMNS = [
        'hand' => 'opponent_hand',
        'grip' => 'opponent_grip',
        'forehand' => 'opponent_forehand',
        'backhand' => 'opponent_backhand',
    ];

    /**
     * 編輯表單的選項。
     *
     * @return array{hands: list<array{value: string, label: string}>, grips: list<array{value: string, label: string}>, rubbers: list<array{value: string, label: string}>}
     */
    public static function formOptions(): array
    {
        return ['hands' => Handedness::options(), 'grips' => Grip::options(), 'rubbers' => RubberType::options()];
    }

    /**
     * 勝率篩選的選項，依區分組。
     *
     * @return list<array{label: string, options: list<array{value: string, label: string}>}>
     */
    public static function filterOptions(): array
    {
        $rubbers = fn (string $section, string $prefix) => array_map(
            fn (RubberType $type) => ['value' => "$section:{$type->value}", 'label' => $prefix.$type->label()],
            RubberType::cases(),
        );

        return [
            ['label' => '持拍手', 'options' => array_map(
                fn (Handedness $hand) => ['value' => "hand:{$hand->value}", 'label' => $hand->label()],
                Handedness::cases(),
            )],
            ['label' => '持拍方式', 'options' => array_map(
                fn (Grip $grip) => ['value' => "grip:{$grip->value}", 'label' => $grip->label()],
                Grip::cases(),
            )],
            ['label' => '正手配置', 'options' => $rubbers('forehand', '正手')],
            ['label' => '反手配置', 'options' => $rubbers('backhand', '反手')],
        ];
    }

    /**
     * 解析篩選條件，不認得的回傳 null。
     *
     * @return array{0: string, 1: string}|null [欄位, 值]
     */
    public static function parseFilter(string $input): ?array
    {
        [$section, $value] = array_pad(explode(':', $input, 2), 2, '');

        $valid = match ($section) {
            'hand' => Handedness::tryFrom($value) !== null,
            'grip' => Grip::tryFrom($value) !== null,
            'forehand', 'backhand' => RubberType::tryFrom($value) !== null,
            default => false,
        };

        return $valid ? [self::FILTER_COLUMNS[$section], $value] : null;
    }

    /**
     * 顯示用的標籤，例如 ['左手', '直板', '正手平面', '反手長顆']。持拍方式「其他」單獨看不懂，顯示成「其他持拍」。
     *
     * @return list<string>
     */
    public static function labels(?string $hand, ?string $grip, ?string $forehand, ?string $backhand): array
    {
        return array_values(array_filter([
            $hand === null ? null : (Handedness::tryFrom($hand)?->label() ?? $hand),
            $grip === null ? null : match (Grip::tryFrom($grip)) {
                Grip::Other => '其他持拍',
                null => $grip,
                default => Grip::from($grip)->label(),
            },
            $forehand === null ? null : '正手'.RubberType::labelFor($forehand),
            $backhand === null ? null : '反手'.RubberType::labelFor($backhand),
        ]));
    }
}
