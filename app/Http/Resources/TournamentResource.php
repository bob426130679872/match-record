<?php

namespace App\Http\Resources;

use App\Models\Photo;
use App\Models\Tournament;
use App\Models\TournamentDocument;
use App\Models\TournamentEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * 卡片用的精簡資料；detail() 再加上心得、對戰與相簿。
 *
 * @mixin Tournament
 */
class TournamentResource extends JsonResource
{
    private bool $detailed = false;

    public function detailed(): static
    {
        $this->detailed = true;

        return $this;
    }

    /**
     * 建立者與共編者看得到全部文件；其他人只看得到設為公開的。
     *
     * @return list<array{id: int, name: string, size: int, mime_type: string, is_public: bool, url: string, uploaded_at: string|null}>
     */
    private function documentsFor(Request $request): array
    {
        $user = $request->user();
        $canEdit = $user !== null && $this->resource->isEditableBy($user);

        return array_values($this->documents
            ->filter(fn (TournamentDocument $document) => $canEdit || $document->is_public)
            ->map(fn (TournamentDocument $document) => $document->toPayload())
            ->all());
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $cover = $this->coverPhoto;

        $data = [
            'id' => $this->id,
            'title' => $this->title,
            'starts_on' => $this->starts_on->toDateString(),
            'ends_on' => $this->ends_on?->toDateString(),
            'venue' => $this->venue,
            'category' => $this->category->value,
            'category_label' => $this->category->label(),
            'result_label' => $this->result_label,
            'team_name' => $this->team_name,
            'roster' => $this->roster ?? [],
            'entries' => $this->whenLoaded('entries', fn () => array_values(
                $this->entries->map(fn (TournamentEntry $entry) => $entry->toPayload())->all(),
            ), []),
            'is_public' => $this->is_public,
            'cover_thumb_url' => $cover?->thumbUrl(),
            'cover_url' => $cover?->url(),
            'wins' => $this->wins_count ?? null,
            'losses' => $this->losses_count ?? null,
            'doubles_wins' => $this->doubles_wins_count ?? null,
            'doubles_losses' => $this->doubles_losses_count ?? null,
            'user' => $this->whenLoaded('user', fn () => [
                'username' => $this->user->username,
                'name' => $this->user->name,
                'avatar' => $this->user->avatar,
            ]),
        ];

        if (! $this->detailed) {
            return $data;
        }

        return [
            ...$data,
            'summary' => $this->summary,
            'summary_html' => $this->summary === null ? null : Str::markdown($this->summary, [
                'html_input' => 'escape',
                'allow_unsafe_links' => false,
            ]),
            'cover_photo_id' => $cover?->id,
            'lock_version' => $this->lock_version,
            'matchups' => MatchupResource::collection($this->matchups)->resolve($request),
            'team_ties' => TeamTieResource::collection($this->teamTies)->resolve($request),
            'photos' => $this->photos->map(fn (Photo $photo) => $photo->toPayload())->all(),
            'documents' => $this->documentsFor($request),
        ];
    }
}
