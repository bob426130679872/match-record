<?php

namespace App\Console\Commands;

use App\Actions\Tournaments\SaveTournament;
use App\Http\Requests\TournamentRequest;
use App\Models\Photo;
use App\Models\Tournament;
use App\Models\User;
use App\Support\ImageProcessor;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * 從 JSON 批次匯入賽事（補登舊紀錄用）。每場都走和表單一樣的驗證與 SaveTournament，
 * 照片走和上傳一樣的 ImageProcessor。同一位使用者已有同名、同日期的賽事就跳過，可以重複執行。
 *
 * JSON 格式：[{ ...TournamentRequest 的欄位, "photos": ["相對於 JSON 檔的路徑", ...] }, ...]
 */
#[Signature('tournaments:import {file : JSON 檔路徑} {--user= : 匯入到哪個帳號（username）} {--dry-run : 只驗證不寫入}')]
#[Description('從 JSON 批次匯入賽事與照片')]
class ImportTournaments extends Command
{
    public function handle(SaveTournament $save, ImageProcessor $images): int
    {
        $path = (string) $this->argument('file');
        $user = User::where('username', (string) $this->option('user'))->first();

        if ($user === null) {
            $this->error('找不到 --user 指定的帳號。');

            return self::FAILURE;
        }

        $raw = @file_get_contents($path);
        $items = $raw === false ? null : json_decode($raw, true);
        if (! is_array($items)) {
            $this->error("讀不到 JSON：$path");

            return self::FAILURE;
        }

        $baseDir = dirname((string) realpath($path));
        $created = $skipped = $failed = 0;

        foreach ($items as $index => $item) {
            /** @var array<string, mixed> $item */
            $photos = (array) ($item['photos'] ?? []);
            unset($item['photos']);
            $label = ($item['starts_on'] ?? '?').' '.($item['title'] ?? "#$index");

            try {
                $data = $this->validate($item);
            } catch (ValidationException $e) {
                $failed++;
                $this->error("✗ {$label}");
                foreach ($e->errors() as $key => $messages) {
                    $this->line("    $key: ".implode(' ', $messages));
                }

                continue;
            }

            $exists = $user->tournaments()
                ->where('title', $data['title'])
                ->whereDate('starts_on', $data['starts_on'])
                ->exists();
            if ($exists) {
                $skipped++;
                $this->line("- {$label}（已存在，跳過）");

                continue;
            }

            if ($this->option('dry-run')) {
                $created++;
                $this->line("✓ {$label}（".count($photos).' 張照片）');

                continue;
            }

            $tournament = $save->handle($user, $data);
            $this->attachPhotos($tournament, $photos, $baseDir, $images);
            $created++;
            $this->info("✓ {$label}");
        }

        $verb = $this->option('dry-run') ? '可匯入' : '已匯入';
        $this->newLine();
        $this->info("$verb {$created} 場，跳過 {$skipped} 場，失敗 {$failed} 場。");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * 用 TournamentRequest 的規則（含比分檢查）驗證一場。
     *
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function validate(array $item): array
    {
        $request = TournamentRequest::create('/', 'POST', $item);
        $request->setContainer($this->laravel)->setRedirector($this->laravel->make('redirect'));
        $request->validateResolved();

        /** @var array<string, mixed> */
        return $request->validated();
    }

    /**
     * @param  array<int, mixed>  $photos
     */
    private function attachPhotos(Tournament $tournament, array $photos, string $baseDir, ImageProcessor $images): void
    {
        foreach (array_values($photos) as $order => $relative) {
            $file = $baseDir.'/'.$relative;
            if (! is_file($file)) {
                $this->warn("    找不到照片：$relative");

                continue;
            }

            try {
                $stored = $images->storePhoto(new UploadedFile($file, basename($file), null, null, true), $tournament->photoDirectory(), Photo::DISK);
            } catch (\ImagickException) {
                $this->warn("    照片無法讀取：$relative");

                continue;
            }

            $tournament->photos()->create([...$stored, 'sort_order' => $order]);
        }

        $tournament->ensureCover();
    }
}
