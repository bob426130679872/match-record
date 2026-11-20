<?php

namespace App\Http\Requests;

use App\Enums\MatchFormat;
use App\Enums\PlayStyle;
use App\Enums\TournamentCategory;
use App\Support\MatchScore;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * 新增與編輯賽事共用：賽事資料＋個人對戰（matchups）＋團體對決（team_ties，含各點 rubbers）。
 */
class TournamentRequest extends FormRequest
{
    public const int MAX_MATCHUPS = 50;

    public const int MAX_TEAM_TIES = 30;

    public const int MAX_RUBBERS = 9;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'venue' => ['nullable', 'string', 'max:120'],
            'category' => ['required', Rule::enum(TournamentCategory::class)],
            'result_label' => ['nullable', 'string', 'max:50'],
            'team_name' => ['nullable', 'string', 'max:100'],
            'summary' => ['nullable', 'string', 'max:20000'],
            'is_public' => ['required', 'boolean'],
            // 編輯時表單載入當下的版本，用來偵測共編衝突
            'lock_version' => ['nullable', 'integer', 'min:0'],

            'matchups' => ['present', 'array', 'max:'.self::MAX_MATCHUPS],
            ...$this->matchRules('matchups.*', withOwnerToggle: false),

            'team_ties' => ['present', 'array', 'max:'.self::MAX_TEAM_TIES],
            'team_ties.*.opponent_team' => ['required', 'string', 'max:100'],
            'team_ties.*.stage' => ['nullable', 'string', 'max:50'],
            'team_ties.*.points_manual' => ['required', 'boolean'],
            'team_ties.*.our_points' => ['nullable', 'integer', 'between:0,9'],
            'team_ties.*.their_points' => ['nullable', 'integer', 'between:0,9'],
            'team_ties.*.notes' => ['nullable', 'string', 'max:5000'],
            'team_ties.*.rubbers' => ['present', 'array', 'max:'.self::MAX_RUBBERS],
            'team_ties.*.rubbers.*.rubber_no' => ['required', 'integer', 'between:1,'.self::MAX_RUBBERS],
            ...$this->matchRules('team_ties.*.rubbers.*', withOwnerToggle: true),
        ];
    }

    /**
     * 個人賽一場與團體賽一點共用的欄位規則。
     *
     * @return array<string, array<mixed>>
     */
    private function matchRules(string $prefix, bool $withOwnerToggle): array
    {
        $rules = [
            "$prefix.format" => ['required', Rule::enum(MatchFormat::class)],
            "$prefix.stage" => ['nullable', 'string', 'max:50'],
            "$prefix.teammates" => ['nullable', 'string', 'max:100'],
            // 團體賽的點可以整點留白（未記錄），沒留白時是否填齊在 checkRubber 檢查
            "$prefix.opponent_name" => [$withOwnerToggle ? 'nullable' : 'required', 'string', 'max:100'],
            "$prefix.play_styles" => ['present', 'array'],
            // 不用 distinct：在多層萬用字元下它會跨所有場次比對，重複的標籤改在儲存時去掉
            "$prefix.play_styles.*" => [Rule::enum(PlayStyle::class)],
            // 比分不詳時兩格都留空，改填 won
            "$prefix.our_games" => ['nullable', "required_with:$prefix.their_games", 'integer', 'between:0,'.MatchScore::MAX_GAMES_TO_WIN],
            "$prefix.their_games" => ['nullable', "required_with:$prefix.our_games", 'integer', 'between:0,'.MatchScore::MAX_GAMES_TO_WIN],
            "$prefix.won" => $withOwnerToggle ? ['nullable', 'boolean'] : ['nullable', "required_without:$prefix.our_games", 'boolean'],
            "$prefix.game_scores" => ['present', 'array', 'max:'.(MatchScore::MAX_GAMES_TO_WIN * 2 - 1)],
            "$prefix.game_scores.*" => ['array', 'size:2'],
            "$prefix.game_scores.*.*" => ['required', 'integer', 'between:0,99'],
            "$prefix.notes" => ['nullable', 'string', 'max:5000'],
        ];

        if ($withOwnerToggle) {
            $rules["$prefix.involves_owner"] = ['required', 'boolean'];
        }

        return $rules;
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var list<array<string, mixed>> $matchups */
                $matchups = $this->input('matchups', []);
                foreach ($matchups as $i => $match) {
                    $this->checkScore($validator, "matchups.$i", $match);
                }

                /** @var list<array<string, mixed>> $ties */
                $ties = $this->input('team_ties', []);
                foreach ($ties as $t => $tie) {
                    $this->checkTeamTie($validator, "team_ties.$t", $tie);
                }
            },
        ];
    }

    /**
     * @param  array<string, mixed>  $match
     */
    private function checkScore(Validator $validator, string $key, array $match): void
    {
        /** @var list<array{0: int|string, 1: int|string}> $games */
        $games = $match['game_scores'];
        $games = array_map(fn (array $game) => [(int) $game[0], (int) $game[1]], $games);

        if (($match['our_games'] ?? null) === null) {
            if ($games !== []) {
                $validator->errors()->add("$key.our_games", '有逐局小分時請一併填寫大比分。');
            }

            return;
        }

        $error = MatchScore::error((int) $match['our_games'], (int) $match['their_games'], $games);
        if ($error !== null) {
            $validator->errors()->add("$key.our_games", $error);
        }
    }

    /**
     * @param  array<string, mixed>  $tie
     */
    private function checkTeamTie(Validator $validator, string $key, array $tie): void
    {
        /** @var list<array<string, mixed>> $rubbers */
        $rubbers = $tie['rubbers'];

        $numbers = array_map(fn (array $rubber) => (int) $rubber['rubber_no'], $rubbers);
        if (count($numbers) !== count(array_unique($numbers))) {
            $validator->errors()->add("$key.rubbers", '同一場團體對決的點次不能重複。');
        }

        foreach ($rubbers as $r => $rubber) {
            if (self::isUnrecordedRubber($rubber)) {
                continue;
            }

            $this->checkScore($validator, "$key.rubbers.$r", $rubber);

            if (blank($rubber['opponent_name'] ?? null)) {
                $validator->errors()->add("$key.rubbers.$r.opponent_name", '請填寫對方出賽選手，或整點留白當作未記錄。');
            }
            if (($rubber['our_games'] ?? null) === null && ($rubber['won'] ?? null) === null) {
                $validator->errors()->add("$key.rubbers.$r.won", '請填寫比分或勝負，或整點留白當作未記錄。');
            }
            if (! filter_var($rubber['involves_owner'], FILTER_VALIDATE_BOOLEAN) && blank($rubber['teammates'] ?? null)) {
                $validator->errors()->add("$key.rubbers.$r.teammates", '不是你出賽時，請填寫我方出賽選手。');
            }
        }

        if (filter_var($tie['points_manual'], FILTER_VALIDATE_BOOLEAN)) {
            if (($tie['our_points'] ?? null) === null || ($tie['their_points'] ?? null) === null) {
                $validator->errors()->add("$key.our_points", '請填寫團體總點數。');
            }
        } elseif ($rubbers === []) {
            $validator->errors()->add("$key.our_points", '請新增各點明細，或改成手動填寫總點數。');
        }
    }

    /**
     * 團體賽沒記到的點：選手、比分、勝負、打法、逐局、備註全部留白。
     *
     * @param  array<string, mixed>  $rubber
     */
    public static function isUnrecordedRubber(array $rubber): bool
    {
        return blank($rubber['opponent_name'] ?? null)
            && blank($rubber['teammates'] ?? null)
            && blank($rubber['stage'] ?? null)
            && ($rubber['our_games'] ?? null) === null
            && ($rubber['their_games'] ?? null) === null
            && ($rubber['won'] ?? null) === null
            && ($rubber['play_styles'] ?? []) === []
            && ($rubber['game_scores'] ?? []) === []
            && blank($rubber['notes'] ?? null);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'team_name' => '隊名',
            'matchups.*.opponent_name' => '對手姓名',
            'matchups.*.our_games' => '我方局數',
            'matchups.*.their_games' => '對方局數',
            'matchups.*.won' => '勝負',
            'matchups.*.teammates' => '雙打搭檔',
            'matchups.*.stage' => '賽程階段',
            'matchups.*.notes' => '戰術筆記',
            'team_ties.*.opponent_team' => '對手隊伍名稱',
            'team_ties.*.stage' => '賽程階段',
            'team_ties.*.our_points' => '我方勝點',
            'team_ties.*.their_points' => '對方勝點',
            'team_ties.*.notes' => '團體賽備註',
            'team_ties.*.rubbers.*.rubber_no' => '點次',
            'team_ties.*.rubbers.*.opponent_name' => '對方出賽選手',
            'team_ties.*.rubbers.*.teammates' => '我方出賽選手',
            'team_ties.*.rubbers.*.our_games' => '我方局數',
            'team_ties.*.rubbers.*.their_games' => '對方局數',
            'team_ties.*.rubbers.*.won' => '勝負',
            'team_ties.*.rubbers.*.notes' => '該點筆記',
        ];
    }
}
