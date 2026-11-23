<?php

namespace App\Actions\Tournaments;

use App\Enums\MatchFormat;
use App\Http\Requests\TournamentRequest;
use App\Models\Matchup;
use App\Models\TeamTie;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * 儲存賽事與底下所有對戰。對戰與團體對決每次整批重建（照片不動），
 * 表單送來的順序就是顯示順序。
 *
 * 共同編輯：賽事永遠屬於建立者，共編者存檔不會改變擁有者。
 * 編輯時帶上表單載入當下的 lock_version，若期間有人存過檔就擋下，避免整批覆蓋別人的修改。
 */
class SaveTournament
{
    /**
     * @param  User  $user  新增時是建立者；編輯時不使用（賽事擁有者不變）
     * @param  array<string, mixed>  $data  TournamentRequest 驗證過的資料
     *
     * @throws ValidationException 編輯期間有人先存過檔
     */
    public function handle(User $user, array $data, ?Tournament $tournament = null): Tournament
    {
        return DB::transaction(function () use ($user, $data, $tournament) {
            if ($tournament === null) {
                $tournament = new Tournament;
                $tournament->user()->associate($user);
            } else {
                $this->guardAgainstStaleEdit($tournament, $data['lock_version'] ?? null);
                $tournament->lock_version++;
            }

            /** @var list<array<string, mixed>> $ties */
            $ties = $data['team_ties'];
            // 團體賽各點填到的我方選手也加進參賽選手名單，下次可以直接選
            $ourPlayers = array_merge(...array_map(
                fn (array $tie) => self::rubberNames($tie['rubbers'] ?? [], 'teammates'),
                $ties,
            ));

            $tournament->fill([
                'title' => $data['title'],
                'starts_on' => $data['starts_on'],
                'ends_on' => ($data['ends_on'] ?? null) === $data['starts_on'] ? null : ($data['ends_on'] ?? null),
                'venue' => $data['venue'] ?? null,
                'roster' => self::roster([...$data['roster'] ?? [], ...$ourPlayers]),
                'summary' => $data['summary'] ?? null,
                'is_public' => (bool) $data['is_public'],
            ]);
            $tournament->save();

            $tournament->allMatchups()->delete();
            $tournament->teamTies()->delete();
            $tournament->entries()->delete();

            $entryIds = $this->createEntries($tournament, $data['entries'] ?? []);

            /** @var list<array<string, mixed>> $matchups */
            $matchups = $data['matchups'];
            foreach ($matchups as $index => $match) {
                $tournament->allMatchups()->create([
                    ...$this->matchAttributes($match),
                    'tournament_entry_id' => self::entryId($entryIds, $match),
                    'involves_owner' => true,
                    'sort_order' => $index,
                ]);
            }

            foreach ($ties as $index => $tieData) {
                $this->createTeamTie($tournament, $tieData, $index, self::entryId($entryIds, $tieData));
            }

            return $tournament;
        });
    }

    /**
     * 鎖住這一列再比對版本，兩個人同時按儲存也只有一個會成功。
     */
    private function guardAgainstStaleEdit(Tournament $tournament, mixed $expected): void
    {
        $current = (int) Tournament::query()->whereKey($tournament->id)->lockForUpdate()->value('lock_version');
        $tournament->lock_version = $current;

        if ($expected !== null && (int) $expected !== $current) {
            throw ValidationException::withMessages([
                'lock_version' => '這場賽事在你編輯期間被其他人修改過了。請先複製你改的內容，重新整理頁面後再修改。',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createTeamTie(Tournament $tournament, array $data, int $sortOrder, ?int $entryId): void
    {
        /** @var list<array<string, mixed>> $rubbers */
        $rubbers = $data['rubbers'];
        $manual = (bool) $data['points_manual'];

        $tie = $tournament->teamTies()->create([
            'tournament_entry_id' => $entryId,
            'opponent_team' => self::text($data['opponent_team'] ?? null) ?? TeamTie::UNKNOWN_TEAM,
            // 各點填到的對方選手也加進對手名單
            'opponent_roster' => self::roster([...$data['opponent_roster'] ?? [], ...self::rubberNames($rubbers, 'opponent_name')]),
            'stage' => $data['stage'] ?? null,
            'points_manual' => $manual,
            'our_points' => $manual ? $data['our_points'] : $this->countRubbers($rubbers, won: true),
            'their_points' => $manual ? $data['their_points'] : $this->countRubbers($rubbers, won: false),
            'notes' => $data['notes'] ?? null,
            'sort_order' => $sortOrder,
        ]);

        foreach ($rubbers as $index => $rubber) {
            $tournament->allMatchups()->create([
                ...$this->matchAttributes($rubber, isRubber: true),
                'team_tie_id' => $tie->id,
                // 各點跟著所屬團體對決的參賽項目，統計時才能依項目或標籤篩選
                'tournament_entry_id' => $entryId,
                'rubber_no' => $rubber['rubber_no'],
                'involves_owner' => (bool) $rubber['involves_owner'],
                'sort_order' => $index,
            ]);
        }
    }

    /**
     * 建立參賽項目並掛上標籤；標籤記在賽事擁有者的標籤庫，沒有的就新增。
     *
     * @param  list<array<string, mixed>>  $entries
     * @return array<int, int> 表單 key => 項目 id
     */
    private function createEntries(Tournament $tournament, array $entries): array
    {
        $ids = [];

        foreach ($entries as $index => $data) {
            $entry = $tournament->entries()->create([
                'name' => trim((string) $data['name']),
                'team_name' => self::text($data['team_name'] ?? null),
                'result' => self::text($data['result'] ?? null),
                'sort_order' => $index,
            ]);

            /** @var list<string> $names */
            $names = $data['tags'] ?? [];
            $names = array_values(array_unique(array_filter(array_map('trim', $names), fn (string $n) => $n !== '')));
            $tagIds = array_map(
                fn (string $name) => $tournament->user->tags()->firstOrCreate(['name' => $name])->id,
                $names,
            );
            $entry->tags()->sync($tagIds);

            $ids[(int) $data['key']] = $entry->id;
        }

        return $ids;
    }

    /**
     * @param  array<int, int>  $entryIds
     * @param  array<string, mixed>  $item
     */
    private static function entryId(array $entryIds, array $item): ?int
    {
        $key = $item['entry_key'] ?? null;

        // 只有一個參賽項目時，沒指定的對戰就歸到它
        if ($key === null) {
            return count($entryIds) === 1 ? (int) array_values($entryIds)[0] : null;
        }

        return $entryIds[(int) $key] ?? null;
    }

    private static function text(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * @param  list<array<string, mixed>>  $rubbers
     */
    private function countRubbers(array $rubbers, bool $won): int
    {
        return count(array_filter(
            $rubbers,
            fn (array $rubber) => self::matchWon($rubber) === $won,
        ));
    }

    /**
     * 有大比分就看局數（平手是沒打完，null），比分不詳時用表單勾的勝負；團體賽未記錄的點是 null。
     *
     * @param  array<string, mixed>  $match
     */
    private static function matchWon(array $match): ?bool
    {
        if (($match['our_games'] ?? null) !== null && ($match['their_games'] ?? null) !== null) {
            $ours = (int) $match['our_games'];
            $theirs = (int) $match['their_games'];

            return $ours === $theirs ? null : $ours > $theirs;
        }

        return ($match['won'] ?? null) === null ? null : (bool) $match['won'];
    }

    /**
     * @param  array<string, mixed>  $match
     * @return array<string, mixed>
     */
    private function matchAttributes(array $match, bool $isRubber = false): array
    {
        /** @var list<array{0: int|string, 1: int|string}> $games */
        $games = $match['game_scores'];
        // 只有雙打有第二位對手
        $doubles = MatchFormat::from($match['format']) === MatchFormat::Doubles;
        $second = fn (string $field) => $doubles ? ($match["second_opponent_$field"] ?? null) : null;

        return [
            'format' => MatchFormat::from($match['format']),
            'stage' => $match['stage'] ?? null,
            'teammates' => $match['teammates'] ?? null,
            'opponent_name' => self::opponentName($match, $isRubber),
            'opponent_hand' => $match['opponent_hand'] ?? null,
            'opponent_grip' => $match['opponent_grip'] ?? null,
            'opponent_forehand' => $match['opponent_forehand'] ?? null,
            'opponent_backhand' => $match['opponent_backhand'] ?? null,
            'second_opponent_hand' => $second('hand'),
            'second_opponent_grip' => $second('grip'),
            'second_opponent_forehand' => $second('forehand'),
            'second_opponent_backhand' => $second('backhand'),
            'our_games' => $match['our_games'] ?? null,
            'their_games' => $match['their_games'] ?? null,
            'won' => self::matchWon($match),
            'game_scores' => $games === [] ? null : array_map(fn (array $g) => [(int) $g[0], (int) $g[1]], $games),
            'notes' => $match['notes'] ?? null,
        ];
    }

    /**
     * 對手沒填就記「姓名不詳」；只有團體賽完全沒記錄的點維持 null，賽事頁才會顯示「未記錄」。
     *
     * @param  array<string, mixed>  $match
     */
    private static function opponentName(array $match, bool $isRubber): ?string
    {
        $name = self::text($match['opponent_name'] ?? null);

        if ($name !== null) {
            return $name;
        }

        return $isRubber && self::isBlankRubber($match) ? null : Matchup::UNKNOWN_OPPONENT;
    }

    /**
     * 團體賽的點什麼都沒填（與前端 isBlankRubber 一致）。
     *
     * @param  array<string, mixed>  $match
     */
    private static function isBlankRubber(array $match): bool
    {
        $fields = [
            'stage', 'teammates', 'notes', 'our_games', 'their_games', 'won',
            'opponent_hand', 'opponent_grip', 'opponent_forehand', 'opponent_backhand',
            'second_opponent_hand', 'second_opponent_grip', 'second_opponent_forehand', 'second_opponent_backhand',
        ];

        foreach ($fields as $field) {
            if (! blank($match[$field] ?? null)) {
                return false;
            }
        }

        return ($match['game_scores'] ?? []) === [];
    }

    /**
     * 團體賽各點填的選手名字；雙打兩位用「 / 」分隔，拆成兩個人。
     *
     * @param  list<array<string, mixed>>  $rubbers
     * @return list<string>
     */
    private static function rubberNames(array $rubbers, string $field): array
    {
        $names = [];
        foreach ($rubbers as $rubber) {
            foreach (explode('/', (string) ($rubber[$field] ?? '')) as $name) {
                $names[] = $name;
            }
        }

        return $names;
    }

    /**
     * 名單去掉空白與重複的名字（最多 TournamentRequest::MAX_ROSTER 位），沒有人就存 null。
     *
     * @param  array<mixed>|null  $names
     * @return list<string>|null
     */
    private static function roster(?array $names): ?array
    {
        $names = array_values(array_unique(array_filter(
            array_map(fn (mixed $name) => is_string($name) ? trim($name) : '', $names ?? []),
            fn (string $name) => $name !== '',
        )));

        return $names === [] ? null : array_slice($names, 0, TournamentRequest::MAX_ROSTER);
    }
}
