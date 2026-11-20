<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * 標籤庫管理：列出用過的標籤與使用次數，可以改名、合併、刪除。
 */
class TagController extends Controller
{
    public function edit(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('settings/Tags', [
            'tags' => $user->tags()->withCount('entries')->get()
                ->map(fn (Tag $tag) => ['id' => $tag->id, 'name' => $tag->name, 'entries_count' => $tag->entries_count])
                ->values()
                ->all(),
        ]);
    }

    /**
     * 改名；改成已經有的標籤名稱時，把兩個標籤合併成一個。
     */
    public function update(Request $request, Tag $tag): RedirectResponse
    {
        $this->authorizeTag($request, $tag);

        $name = trim((string) $request->validate([
            'name' => ['required', 'string', 'max:'.Tag::MAX_LENGTH],
        ])['name']);

        if ($name === $tag->name) {
            return back();
        }

        $existing = Tag::query()->where('user_id', $tag->user_id)->where('name', $name)->first();

        if ($existing === null) {
            $tag->update(['name' => $name]);
            Inertia::flash('toast', ['type' => 'success', 'message' => "已改名為「{$name}」。"]);

            return back();
        }

        DB::transaction(function () use ($tag, $existing) {
            $entryIds = $tag->entries()->pluck('tournament_entries.id')->all();
            $existing->entries()->syncWithoutDetaching($entryIds);
            $tag->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => "已合併到「{$name}」。"]);

        return back();
    }

    public function destroy(Request $request, Tag $tag): RedirectResponse
    {
        $this->authorizeTag($request, $tag);

        $tag->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => "已刪除標籤「{$tag->name}」。"]);

        return back();
    }

    private function authorizeTag(Request $request, Tag $tag): void
    {
        abort_unless($tag->user_id === $request->user()?->id, 404);
    }
}
