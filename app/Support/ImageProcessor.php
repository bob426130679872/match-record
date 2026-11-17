<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Imagick;

/**
 * 把上傳的照片轉成網站用的 WebP：依 EXIF 轉正、移除所有中繼資料（含 GPS 位置）、縮到適合的尺寸。
 * HEIC 需要 libheif 的 HEVC 解碼器（Ubuntu：libheif-plugin-libde265）。Sail 映像檔沒有，
 * 讀不到時丟 ImagickException，由呼叫端回覆「無法讀取」。前端選檔用 image/*，
 * iPhone 會自動轉成 JPEG 上傳，所以手機使用者不受影響。
 */
class ImageProcessor
{
    public const int DISPLAY_EDGE = 2048;

    public const int THUMB_EDGE = 640;

    public const int AVATAR_SIZE = 256;

    private const int QUALITY = 82;

    /**
     * 正式機只有 2 GB 記憶體、和 predict-web 共用。一張 1200 萬畫素的照片解碼後要好幾百 MB，
     * 超過上限時 ImageMagick 改用硬碟暫存（比較慢但不會把主機記憶體吃光）。
     */
    private const int MEMORY_LIMIT_BYTES = 256 * 1024 * 1024;

    private const int MAP_LIMIT_BYTES = 512 * 1024 * 1024;

    public function __construct()
    {
        Imagick::setResourceLimit(Imagick::RESOURCETYPE_MEMORY, self::MEMORY_LIMIT_BYTES);
        Imagick::setResourceLimit(Imagick::RESOURCETYPE_MAP, self::MAP_LIMIT_BYTES);
        Imagick::setResourceLimit(Imagick::RESOURCETYPE_THREAD, 1);
    }

    /**
     * @return array{display_path: string, thumb_path: string, width: int, height: int}
     */
    public function storePhoto(UploadedFile $file, string $directory, string $disk): array
    {
        $image = $this->load($file);
        $name = Str::random(24);

        $display = clone $image;
        $this->fitWithin($display, self::DISPLAY_EDGE);
        $displayPath = "$directory/$name.webp";
        Storage::disk($disk)->put($displayPath, $this->encode($display));

        $thumb = clone $image;
        $this->fitWithin($thumb, self::THUMB_EDGE);
        $thumbPath = "$directory/{$name}_thumb.webp";
        Storage::disk($disk)->put($thumbPath, $this->encode($thumb));

        return [
            'display_path' => $displayPath,
            'thumb_path' => $thumbPath,
            'width' => $display->getImageWidth(),
            'height' => $display->getImageHeight(),
        ];
    }

    /**
     * 頭像：裁成正方形。
     */
    public function storeAvatar(UploadedFile $file, string $directory, string $disk): string
    {
        $image = $this->load($file);
        $image->cropThumbnailImage(self::AVATAR_SIZE, self::AVATAR_SIZE);

        $path = "$directory/".Str::random(24).'.webp';
        Storage::disk($disk)->put($path, $this->encode($image));

        return $path;
    }

    private function load(UploadedFile $file): Imagick
    {
        $image = new Imagick;
        $image->readImage($file->getRealPath().'[0]');
        $image->autoOrient();
        $image->stripImage();
        $image->setImageColorspace(Imagick::COLORSPACE_SRGB);

        return $image;
    }

    private function fitWithin(Imagick $image, int $edge): void
    {
        if ($image->getImageWidth() > $edge || $image->getImageHeight() > $edge) {
            $image->thumbnailImage($edge, $edge, true);
        }
    }

    private function encode(Imagick $image): string
    {
        $image->setImageFormat('webp');
        $image->setImageCompressionQuality(self::QUALITY);

        return $image->getImageBlob();
    }
}
