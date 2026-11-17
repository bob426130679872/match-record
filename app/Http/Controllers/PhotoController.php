<?php

namespace App\Http\Controllers;

use App\Models\Photo;
use App\Models\Tournament;
use App\Support\ImageProcessor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * 相簿照片一張一張上傳，一張失敗不影響其他張。
 */
class PhotoController extends Controller
{
    public const int MAX_PHOTOS = 60;

    public const int MAX_KILOBYTES = 15 * 1024;

    public function store(Request $request, Tournament $tournament, ImageProcessor $images): RedirectResponse
    {
        Gate::authorize('update', $tournament);

        $request->validate([
            'photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,heic,heif', 'max:'.self::MAX_KILOBYTES],
        ]);

        if ($tournament->photos()->count() >= self::MAX_PHOTOS) {
            return back()->withErrors(['photo' => '每個賽事最多 '.self::MAX_PHOTOS.' 張照片。']);
        }

        /** @var UploadedFile $file */
        $file = $request->file('photo');

        try {
            $stored = $images->storePhoto($file, $tournament->photoDirectory(), Photo::DISK);
        } catch (\ImagickException) {
            return back()->withErrors(['photo' => '這張照片無法讀取，請換一張或轉成 JPG 再上傳。']);
        }

        $tournament->photos()->create([
            ...$stored,
            'sort_order' => (int) $tournament->photos()->max('sort_order') + 1,
        ]);
        $tournament->ensureCover();

        return back();
    }

    public function update(Request $request, Photo $photo): RedirectResponse
    {
        Gate::authorize('update', $photo->tournament);

        $data = $request->validate([
            'caption' => ['nullable', 'string', 'max:100'],
            'is_cover' => ['sometimes', 'boolean'],
        ]);

        $photo->update(['caption' => $data['caption'] ?? null]);

        if ($request->boolean('is_cover')) {
            $photo->tournament->update(['cover_photo_id' => $photo->id]);
        }

        return back();
    }

    public function reorder(Request $request, Tournament $tournament): RedirectResponse
    {
        Gate::authorize('update', $tournament);

        $data = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', Rule::exists('photos', 'id')->where('tournament_id', $tournament->id)],
        ]);

        /** @var list<int> $ids */
        $ids = $data['ids'];
        foreach ($ids as $order => $id) {
            $tournament->photos()->whereKey($id)->update(['sort_order' => $order]);
        }

        return back();
    }

    public function destroy(Photo $photo): RedirectResponse
    {
        Gate::authorize('update', $photo->tournament);

        $photo->delete();
        $photo->tournament->ensureCover();

        return back();
    }
}
