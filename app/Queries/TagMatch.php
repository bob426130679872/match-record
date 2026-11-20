<?php

namespace App\Queries;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * 依標籤篩選：選了多個標籤時，參賽項目要同時有這些標籤才算符合。
 * 標籤屬於賽事擁有者的標籤庫，所以一律以擁有者 id 查。
 */
final class TagMatch
{
    public const int MAX_TAGS = 5;

    /**
     * 同時有這些標籤的參賽項目 id（子查詢）。
     *
     * @param  list<string>  $tags
     */
    public static function entryIds(int $ownerId, array $tags): Builder
    {
        return DB::table('entry_tag')
            ->join('tags', 'tags.id', '=', 'entry_tag.tag_id')
            ->where('tags.user_id', $ownerId)
            ->whereIn('tags.name', $tags)
            ->groupBy('entry_tag.tournament_entry_id')
            ->havingRaw('count(distinct tags.id) = ?', [count($tags)])
            ->select('entry_tag.tournament_entry_id');
    }

    /**
     * 有任一參賽項目符合這些標籤的賽事 id（子查詢）。
     *
     * @param  list<string>  $tags
     */
    public static function tournamentIds(int $ownerId, array $tags): Builder
    {
        return DB::table('tournament_entries')
            ->whereIn('tournament_entries.id', self::entryIds($ownerId, $tags))
            ->select('tournament_entries.tournament_id');
    }

    /**
     * 網址參數的標籤：去空白、去重複、最多 MAX_TAGS 個。
     *
     * @return list<string>
     */
    public static function fromInput(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $tags = array_map(fn ($tag) => mb_substr(trim((string) $tag), 0, 30), array_filter($value, 'is_scalar'));

        return array_slice(array_values(array_unique(array_filter($tags, fn (string $tag) => $tag !== ''))), 0, self::MAX_TAGS);
    }
}
