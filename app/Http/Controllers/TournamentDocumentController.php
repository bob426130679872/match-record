<?php

namespace App\Http\Controllers;

use App\Models\Tournament;
use App\Models\TournamentDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * 賽事相關文件：上傳、改名／切換公開、刪除、下載。
 * 一律用附件方式下載（不在瀏覽器內直接開），避免上傳的檔案被當成網頁執行。
 */
class TournamentDocumentController extends Controller
{
    public const int MAX_DOCUMENTS = 30;

    public const int MAX_KILOBYTES = 15 * 1024;

    public const array EXTENSIONS = [
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'csv', 'txt',
        'jpg', 'jpeg', 'png', 'webp', 'heic',
    ];

    public function store(Request $request, Tournament $tournament): RedirectResponse
    {
        Gate::authorize('update', $tournament);

        $request->validate([
            'document' => ['required', 'file', 'extensions:'.implode(',', self::EXTENSIONS), 'max:'.self::MAX_KILOBYTES],
        ], [
            'document.extensions' => '只能上傳 PDF、Word、Excel、PowerPoint、CSV、文字檔或圖片。',
        ]);

        if ($tournament->documents()->count() >= self::MAX_DOCUMENTS) {
            return back()->withErrors(['document' => '每個賽事最多 '.self::MAX_DOCUMENTS.' 個檔案。']);
        }

        /** @var UploadedFile $file */
        $file = $request->file('document');
        $extension = strtolower($file->getClientOriginalExtension());
        $path = $file->storeAs(
            $tournament->documentDirectory(),
            Str::random(32).'.'.$extension,
            TournamentDocument::DISK,
        );

        $tournament->documents()->create([
            'uploaded_by' => $request->user()?->id,
            'name' => $this->cleanName($file->getClientOriginalName()),
            'path' => $path,
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'size' => $file->getSize(),
            'sort_order' => (int) $tournament->documents()->max('sort_order') + 1,
        ]);

        return back();
    }

    public function update(Request $request, TournamentDocument $document): RedirectResponse
    {
        Gate::authorize('update', $document->tournament);

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:200'],
            'is_public' => ['sometimes', 'boolean'],
        ]);

        if (isset($data['name'])) {
            $data['name'] = $this->cleanName((string) $data['name'], keepExtensionOf: $document->name);
        }

        $document->update($data);

        return back();
    }

    public function destroy(TournamentDocument $document): RedirectResponse
    {
        Gate::authorize('update', $document->tournament);

        $document->delete();

        return back();
    }

    public function download(Request $request, TournamentDocument $document): StreamedResponse
    {
        $tournament = $document->tournament;
        $user = $request->user();
        $canEdit = $user !== null && $tournament->isEditableBy($user);

        // 不能看的一律回 404，不透露檔案存在
        abort_unless($canEdit || ($tournament->is_public && $document->is_public), 404);

        return Storage::disk(TournamentDocument::DISK)->download($document->path, $document->name, [
            'Content-Disposition' => HeaderUtils::makeDisposition(
                HeaderUtils::DISPOSITION_ATTACHMENT,
                $document->name,
                $this->asciiFallbackName($document),
            ),
            'Content-Type' => $document->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * 不支援 UTF-8 檔名的舊瀏覽器用的備用檔名；中文檔名轉不出英數字時改用 document-{id}。
     */
    private function asciiFallbackName(TournamentDocument $document): string
    {
        $extension = pathinfo($document->name, PATHINFO_EXTENSION);
        $base = trim((string) preg_replace('/[^A-Za-z0-9._ -]+/', '', pathinfo($document->name, PATHINFO_FILENAME)), ' .-_');

        $base = $base === '' ? "document-{$document->id}" : $base;

        return $extension === '' ? $base : "{$base}.{$extension}";
    }

    /**
     * 檔名去掉路徑與控制字元；改名時沒打副檔名就沿用原本的。
     */
    private function cleanName(string $name, ?string $keepExtensionOf = null): string
    {
        $name = trim((string) preg_replace('/[\x00-\x1F\x7F\/\\\\]+/u', ' ', $name));
        $name = $name === '' ? 'file' : $name;

        if ($keepExtensionOf !== null) {
            $extension = pathinfo($keepExtensionOf, PATHINFO_EXTENSION);
            if ($extension !== '' && strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== strtolower($extension)) {
                $name .= '.'.$extension;
            }
        }

        return Str::limit($name, 200, '');
    }
}
