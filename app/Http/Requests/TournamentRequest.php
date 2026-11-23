<?php

namespace App\Http\Requests;

use App\Enums\Grip;
use App\Enums\Handedness;
use App\Enums\MatchFormat;
use App\Enums\RubberType;
use App\Models\Tag;
use App\Models\TournamentEntry;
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

    public const int MAX_ROSTER = 40;

    public const int MAX_ENTRIES = 10;

    public const int MAX_TAGS_PER_ENTRY = 10;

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
            'roster' => ['nullable', 'array', 'max:'.self::MAX_ROSTER],
            'roster.*' => ['nullable', 'string', 'max:50'],

            // 參賽項目：key 是表單裡的暫時編號，對戰用 entry_key 指向它
            // 每場賽事至少一個參賽項目（組別、隊名、成績都記在項目上）
            'entries' => ['required', 'array', 'min:1', 'max:'.self::MAX_ENTRIES],
            'entries.*.key' => ['required', 'integer'],
            // 名稱沒填就補「項目不詳」（見 prepareForValidation）
            'entries.*.name' => ['required', 'string', 'max:30'],
            'entries.*.team_name' => ['nullable', 'string', 'max:100'],
            'entries.*.result' => ['nullable', 'string', 'max:50'],
            'entries.*.tags' => ['nullable', 'array', 'max:'.self::MAX_TAGS_PER_ENTRY],
            'entries.*.tags.*' => ['required', 'string', 'max:'.Tag::MAX_LENGTH],
            'matchups.*.entry_key' => ['nullable', 'integer'],
            'team_ties.*.entry_key' => ['nullable', 'integer'],
            'summary' => ['nullable', 'string', 'max:20000'],
            'is_public' => ['required', 'boolean'],
            // 編輯時表單載入當下的版本，用來偵測共編衝突
            'lock_version' => ['nullable', 'integer', 'min:0'],

            'matchups' => ['present', 'array', 'max:'.self::MAX_MATCHUPS],
            ...$this->matchRules('matchups.*', withOwnerToggle: false),

            'team_ties' => ['present', 'array', 'max:'.self::MAX_TEAM_TIES],
            // 沒填存成「隊名不詳」
            'team_ties.*.opponent_team' => ['nullable', 'string', 'max:100'],
            'team_ties.*.opponent_roster' => ['nullable', 'array', 'max:'.self::MAX_ROSTER],
            'team_ties.*.opponent_roster.*' => ['nullable', 'string', 'max:50'],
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
     * 不記得的部分盡量不擋：參賽項目沒填名稱補「項目不詳」；整個表單沒有項目時補一個，對戰都歸到它。
     */
    protected function prepareForValidation(): void
    {
        $entries = $this->input('entries');
        if (! is_array($entries)) {
            return;
        }

        $entries = array_map(
            fn ($entry) => is_array($entry) && blank($entry['name'] ?? null)
                ? ['name' => TournamentEntry::UNKNOWN_NAME] + $entry
                : $entry,
            $entries,
        );

        if ($entries === []) {
            $entries = [['key' => 0, 'name' => TournamentEntry::UNKNOWN_NAME]];
            $this->merge([
                'matchups' => self::withoutEntryKey($this->input('matchups')),
                'team_ties' => self::withoutEntryKey($this->input('team_ties')),
            ]);
        }

        $this->merge(['entries' => array_values($entries)]);
    }

    /**
     * 沒有項目時，對戰原本指向的（空白）項目已不存在，改成不指定，存檔時歸到唯一的項目。
     */
    private static function withoutEntryKey(mixed $items): mixed
    {
        return is_array($items)
            ? array_map(fn ($item) => is_array($item) ? ['entry_key' => null] + $item : $item, $items)
            : $items;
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
            // 對手可以留白，存檔時補成「姓名不詳」（團體賽完全沒記的點維持未記錄）
            "$prefix.opponent_name" => ['nullable', 'string', 'max:100'],
            // 對手打法：持拍手選預設值；正反手配置可以選預設值或自訂文字
            "$prefix.opponent_hand" => ['nullable', Rule::enum(Handedness::class)],
            "$prefix.opponent_grip" => ['nullable', Rule::enum(Grip::class)],
            "$prefix.opponent_forehand" => ['nullable', 'string', 'max:'.RubberType::MAX_CUSTOM_LENGTH],
            "$prefix.opponent_backhand" => ['nullable', 'string', 'max:'.RubberType::MAX_CUSTOM_LENGTH],
            // 雙打的第二位對手，四欄規則同上
            "$prefix.second_opponent_hand" => ['nullable', Rule::enum(Handedness::class)],
            "$prefix.second_opponent_grip" => ['nullable', Rule::enum(Grip::class)],
            "$prefix.second_opponent_forehand" => ['nullable', 'string', 'max:'.RubberType::MAX_CUSTOM_LENGTH],
            "$prefix.second_opponent_backhand" => ['nullable', 'string', 'max:'.RubberType::MAX_CUSTOM_LENGTH],
            // 比分不詳時兩格都留空，改填 won
            "$prefix.our_games" => ['nullable', "required_with:$prefix.their_games", 'integer', 'between:0,'.MatchScore::MAX_GAMES_TO_WIN],
            "$prefix.their_games" => ['nullable', "required_with:$prefix.our_games", 'integer', 'between:0,'.MatchScore::MAX_GAMES_TO_WIN],
            // 不記得勝負也可以存，沒有勝負的場次不列入統計
            "$prefix.won" => ['nullable', 'boolean'],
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

                $this->checkEntryKeys($validator);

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
     * 參賽項目的 key 不能重複，對戰指向的項目必須存在。
     */
    private function checkEntryKeys(Validator $validator): void
    {
        /** @var list<array<string, mixed>> $entries */
        $entries = $this->input('entries') ?? [];
        $keys = array_map(fn (array $entry) => (int) $entry['key'], $entries);

        if (count($keys) !== count(array_unique($keys))) {
            $validator->errors()->add('entries', '參賽項目重複了，請重新整理頁面再試一次。');
        }

        foreach (['matchups', 'team_ties'] as $list) {
            /** @var list<array<string, mixed>> $items */
            $items = $this->input($list, []);
            foreach ($items as $i => $item) {
                $key = $item['entry_key'] ?? null;
                if ($key !== null && ! in_array((int) $key, $keys, true)) {
                    $validator->errors()->add("$list.$i.entry_key", '找不到這個參賽項目，請重新選擇。');
                }
            }
        }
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

        // 團體賽的點只記得多少填多少：選手、對手、勝負都可以留白，沒有勝負的點不列入統計
        foreach ($rubbers as $r => $rubber) {
            $this->checkScore($validator, "$key.rubbers.$r", $rubber);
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
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'roster' => '參賽選手名單',
            'roster.*' => '選手姓名',
            'entries' => '參賽項目',
            'entries.*.name' => '參賽項目名稱',
            'entries.*.team_name' => '項目隊名',
            'entries.*.result' => '項目成績',
            'entries.*.tags' => '標籤',
            'entries.*.tags.*' => '標籤',
            'matchups.*.opponent_name' => '對手姓名',
            'matchups.*.our_games' => '我方局數',
            'matchups.*.their_games' => '對方局數',
            'matchups.*.won' => '勝負',
            'matchups.*.teammates' => '雙打搭檔',
            'matchups.*.stage' => '賽程階段',
            'matchups.*.notes' => '戰術筆記',
            'team_ties.*.opponent_team' => '對手隊伍名稱',
            'team_ties.*.opponent_roster' => '對手名單',
            'team_ties.*.opponent_roster.*' => '對手姓名',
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
