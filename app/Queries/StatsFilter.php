<?php

namespace App\Queries;

use App\Enums\PlayStyle;
use App\Enums\TournamentCategory;
use Illuminate\Http\Request;

/**
 * 戰績牆「勝率分析」的篩選條件，網址參數是 stats[...]。
 * 單打和雙打一律分開計算，所以這裡沒有「類型」條件。
 */
final readonly class StatsFilter
{
    public const string SOURCE_ALL = 'all';

    public const string SOURCE_INDIVIDUAL = 'individual';

    public const string SOURCE_TEAM = 'team';

    public function __construct(
        public string $source = self::SOURCE_ALL,
        public ?int $year = null,
        public ?string $category = null,
        public ?string $stage = null,
        public ?string $playStyle = null,
        public ?string $opponent = null,
        /** @var list<string> 參賽項目要同時有這些標籤 */
        public array $tags = [],
    ) {}

    public static function fromRequest(Request $request): self
    {
        $input = fn (string $key) => trim((string) $request->input("stats.$key", ''));

        $source = $input('source');

        return new self(
            source: in_array($source, [self::SOURCE_INDIVIDUAL, self::SOURCE_TEAM], true) ? $source : self::SOURCE_ALL,
            year: (int) $input('year') ?: null,
            category: TournamentCategory::tryFrom($input('category'))?->value,
            stage: mb_substr($input('stage'), 0, 50) ?: null,
            playStyle: PlayStyle::tryFrom($input('play_style'))?->value,
            opponent: mb_substr($input('opponent'), 0, 100) ?: null,
            tags: TagMatch::fromInput($request->input('stats.tags')),
        );
    }

    /**
     * 給前端顯示目前的條件。
     *
     * @return array{source: string, year: int|null, category: string|null, stage: string|null, play_style: string|null, opponent: string|null, tags: list<string>}
     */
    public function toArray(): array
    {
        return [
            'source' => $this->source,
            'year' => $this->year,
            'category' => $this->category,
            'stage' => $this->stage,
            'play_style' => $this->playStyle,
            'opponent' => $this->opponent,
            'tags' => $this->tags,
        ];
    }
}
