<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ImageProcessor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class AvatarController extends Controller
{
    private const string DISK = 'public';

    public function store(Request $request, ImageProcessor $images): RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,heic,heif', 'max:'.(15 * 1024)],
        ]);

        /** @var User $user */
        $user = $request->user();
        /** @var UploadedFile $file */
        $file = $request->file('avatar');

        try {
            $path = $images->storeAvatar($file, 'avatars', self::DISK);
        } catch (\ImagickException) {
            return back()->withErrors(['avatar' => '這張照片無法讀取，請換一張或轉成 JPG 再上傳。']);
        }

        $old = $user->avatar_path;
        $user->update(['avatar_path' => $path]);
        if ($old) {
            Storage::disk(self::DISK)->delete($old);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => '頭像已更新。']);

        return back();
    }

    public function destroy(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->avatar_path) {
            Storage::disk(self::DISK)->delete($user->avatar_path);
            $user->update(['avatar_path' => null]);
        }

        return back();
    }
}
