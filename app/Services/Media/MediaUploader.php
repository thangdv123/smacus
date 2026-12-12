<?php

namespace App\Services\Media;

use App\Models\Media;
use GdImage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Lưu file vào thư viện media.
 * - Ảnh (jpg/png/webp/gif): chuyển WebP, xoay theo EXIF, giới hạn cạnh dài, sinh các kích thước.
 * - PDF: lưu nguyên.
 * Chỉ dùng GD có sẵn của PHP (không cần package ngoài).
 */
class MediaUploader
{
    public const IMAGE_MIMES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    public const DOCUMENT_MIMES = ['application/pdf'];

    /** Đuôi file cho phép (dùng cho rule mimes của validator). */
    public const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    public const DOCUMENT_EXTENSIONS = ['pdf'];

    /** Dung lượng tối đa mỗi file (KB). */
    public const MAX_KB = 10240;

    /** Ảnh lớn hơn số điểm ảnh này bị từ chối để tránh hết bộ nhớ. */
    private const MAX_PIXELS = 40_000_000;

    private const WEBP_QUALITY = 82;

    private const DISK = 'media';

    public function store(UploadedFile $file, ?int $userId = null, ?int $folderId = null): Media
    {
        $mime = (string) $file->getMimeType();

        $media = match (true) {
            in_array($mime, self::IMAGE_MIMES, true) => $this->storeImage($file, $userId),
            in_array($mime, self::DOCUMENT_MIMES, true) => $this->storeDocument($file, $userId),
            default => throw new InvalidArgumentException('Loại file không được hỗ trợ.'),
        };

        if ($folderId !== null) {
            $media->update(['folder_id' => $folderId]);
        }

        return $media;
    }

    private function storeImage(UploadedFile $file, ?int $userId): Media
    {
        $source = $file->getRealPath();
        $info = @getimagesize($source);

        if (! $info) {
            throw new InvalidArgumentException('File ảnh bị lỗi hoặc không đọc được.');
        }

        if ($info[0] * $info[1] > self::MAX_PIXELS) {
            throw new InvalidArgumentException('Ảnh quá lớn (tối đa 40 megapixel).');
        }

        $image = $this->load($source);
        $image = $this->fixOrientation($image, $source, $info['mime']);

        $storage = Storage::disk(self::DISK);
        $directory = now()->format('Y/m');
        $name = $this->uniqueName($storage, $directory, $this->baseName($file), withVariants: true);
        $written = [];

        try {
            $full = $this->fit($image, Media::MAX_DIMENSION);
            $path = "{$directory}/{$name}.webp";
            $this->writeWebp($storage, $path, $full);
            $written[] = $path;

            $width = imagesx($full);
            $height = imagesy($full);
            $variants = [];

            foreach (Media::VARIANTS as $variant => $max) {
                if (max($width, $height) <= $max) {
                    continue; // ảnh đã nhỏ hơn kích thước này, không phóng to
                }

                $variantPath = "{$directory}/{$name}-{$max}.webp";
                $this->writeWebp($storage, $variantPath, $this->fit($full, $max));
                $written[] = $variantPath;
                $variants[$variant] = $variantPath;
            }

            return Media::create([
                'disk' => self::DISK,
                'directory' => $directory,
                'filename' => "{$name}.webp",
                'original_name' => $file->getClientOriginalName(),
                'title' => $this->title($file),
                'mime_type' => 'image/webp',
                'size' => $storage->size($path),
                'width' => $width,
                'height' => $height,
                'variants' => $variants,
                'uploaded_by' => $userId,
            ]);
        } catch (Throwable $e) {
            $storage->delete($written);

            throw $e;
        }
    }

    private function storeDocument(UploadedFile $file, ?int $userId): Media
    {
        $storage = Storage::disk(self::DISK);
        $directory = now()->format('Y/m');
        $extension = strtolower($file->getClientOriginalExtension()) ?: 'pdf';
        $name = $this->uniqueName($storage, $directory, $this->baseName($file), extension: $extension);
        $filename = "{$name}.{$extension}";

        $storage->putFileAs($directory, $file, $filename);

        return Media::create([
            'disk' => self::DISK,
            'directory' => $directory,
            'filename' => $filename,
            'original_name' => $file->getClientOriginalName(),
            'title' => $this->title($file),
            'mime_type' => (string) $file->getMimeType(),
            'size' => $storage->size("{$directory}/{$filename}"),
            'uploaded_by' => $userId,
        ]);
    }

    private function load(string $path): GdImage
    {
        $image = @imagecreatefromstring((string) file_get_contents($path));

        if (! $image) {
            throw new InvalidArgumentException('Không đọc được nội dung ảnh.');
        }

        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }

        imagealphablending($image, false);
        imagesavealpha($image, true);

        return $image;
    }

    /** Ảnh chụp điện thoại thường lưu chiều xoay trong EXIF: xoay lại cho đúng. */
    private function fixOrientation(GdImage $image, string $path, string $mime): GdImage
    {
        if ($mime !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

        $orientation = (int) (@exif_read_data($path)['Orientation'] ?? 1);

        switch ($orientation) {
            case 2:
                imageflip($image, IMG_FLIP_HORIZONTAL);
                break;
            case 3:
                $image = imagerotate($image, 180, 0);
                break;
            case 4:
                imageflip($image, IMG_FLIP_VERTICAL);
                break;
            case 5:
                imageflip($image, IMG_FLIP_VERTICAL);
                $image = imagerotate($image, -90, 0);
                break;
            case 6:
                $image = imagerotate($image, -90, 0);
                break;
            case 7:
                imageflip($image, IMG_FLIP_HORIZONTAL);
                $image = imagerotate($image, -90, 0);
                break;
            case 8:
                $image = imagerotate($image, 90, 0);
                break;
        }

        return $image;
    }

    /** Thu nhỏ để cạnh dài nhất <= $max (giữ tỉ lệ, không phóng to, giữ nền trong suốt). */
    private function fit(GdImage $image, int $max): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);

        if (max($width, $height) <= $max) {
            return $image;
        }

        $ratio = $max / max($width, $height);
        $newWidth = max(1, (int) round($width * $ratio));
        $newHeight = max(1, (int) round($height * $ratio));

        $resized = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagefilledrectangle($resized, 0, 0, $newWidth, $newHeight, imagecolorallocatealpha($resized, 0, 0, 0, 127));
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        return $resized;
    }

    private function writeWebp(Filesystem $storage, string $path, GdImage $image): void
    {
        ob_start();
        $ok = imagewebp($image, null, self::WEBP_QUALITY);
        $data = (string) ob_get_clean();

        if (! $ok || $data === '') {
            throw new RuntimeException('Không chuyển được ảnh sang WebP.');
        }

        $storage->put($path, $data);
    }

    /**
     * Tên file không trùng (kể cả với các file kích thước của ảnh khác): ten, ten-2, ten-3…
     */
    private function uniqueName(Filesystem $storage, string $directory, string $base, string $extension = 'webp', bool $withVariants = false): string
    {
        for ($i = 1; ; $i++) {
            $name = $i === 1 ? $base : "{$base}-{$i}";
            $paths = ["{$directory}/{$name}.{$extension}"];

            if ($withVariants) {
                foreach (Media::VARIANTS as $max) {
                    $paths[] = "{$directory}/{$name}-{$max}.{$extension}";
                }
            }

            if (! collect($paths)->contains(fn (string $path): bool => $storage->exists($path))) {
                return $name;
            }
        }
    }

    private function baseName(UploadedFile $file): string
    {
        $slug = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));

        return Str::limit($slug, 80, '') ?: 'file';
    }

    private function title(UploadedFile $file): string
    {
        return Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 250, '');
    }
}
