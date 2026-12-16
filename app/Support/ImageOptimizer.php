<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ImageOptimizer
{
    /**
     * تحويل الصورة المرفوعة إلى WebP مع تغيير الحجم وتدقيق الذاكرة ومعالجة EXIF.
     *
     * تُعاد مسار نسبي على القرص public (مثل menu-items/01J...X.webp) — وهو ما
     * يتوقّعه FileUpload::saveUploadedFileUsing ليخزّنه في القاعدة.
     *
     * @param  string|null  $field  اسم حقل Filament لتوجيه رسالة الخطأ إليه.
     */
    public static function optimize(
        TemporaryUploadedFile|UploadedFile $file,
        string $directory,
        int $maxWidth = 1600,
        int $quality = 80,
        ?string $field = null,
    ): ?string {
        $extension = strtolower($file->getClientOriginalExtension());

        // 1. استثناء GIF و SVG من التحويل (نحفظها كما هي على القرص العام)
        if (in_array($extension, ['gif', 'svg'], true)) {
            return $file->store($directory, 'public');
        }

        $path = $file->getRealPath();
        $imageInfo = @getimagesize($path);

        if (! $imageInfo) {
            return $file->store($directory, 'public');
        }

        [$width, $height, $type] = $imageInfo;

        // 2. تدقيق الذاكرة قبل البدء — نرفض الصورة بدل إسقاط السيرفر
        $estimatedMemory = $width * $height * 5;
        $memoryLimit = self::getMemoryLimit();

        if ($memoryLimit > 0 && $estimatedMemory > $memoryLimit * 0.8) {
            throw ValidationException::withMessages([
                $field ?? 'image' => "الصورة ضخمة جداً ({$width}x{$height}). يرجى تصغير أبعادها قبل الرفع.",
            ]);
        }

        // 3. تخطي الصور الصغيرة جداً لضمان عدم فقدان الجودة
        if ($width < 300 && $height < 300) {
            return $file->store($directory, 'public');
        }

        $image = null;

        try {
            $image = self::createImageFromType($path, $type);
            if (! $image) {
                return $file->store($directory, 'public');
            }

            // 4. دوران الصور (EXIF) — نعيد قراءة الأبعاد لأنها تتبدّل بعد دوران 90/270
            if ($type === IMAGETYPE_JPEG && extension_loaded('exif')) {
                $orientation = @exif_read_data($path)['Orientation'] ?? 0;
                $degrees = match ($orientation) {
                    3 => 180,
                    6 => -90,
                    8 => 90,
                    default => 0,
                };

                if ($degrees !== 0) {
                    $rotated = imagerotate($image, $degrees, 0);
                    if ($rotated !== false) {
                        imagedestroy($image);
                        $image = $rotated;
                        $width = imagesx($image);
                        $height = imagesy($image);
                    }
                }
            }

            // 5. تغيير الحجم إذا لزم الأمر
            if ($width > $maxWidth) {
                $newWidth = $maxWidth;
                $newHeight = (int) ($height * ($maxWidth / $width));
                $resized = imagecreatetruecolor($newWidth, $newHeight);

                // الحفاظ على قناة الشفافية في النسخة المصغّرة
                imagealphablending($resized, false);
                imagesavealpha($resized, true);

                imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                imagedestroy($image);
                $image = $resized;

                $width = $newWidth;
                $height = $newHeight;
            }

            // 6. الشفافية والألوان لـ WebP (الأهم للـ PNG المفهرس)
            if (! imageistruecolor($image)) {
                imagepalettetotruecolor($image);
            }
            imagealphablending($image, true);
            imagesavealpha($image, true);

            // 7. توليد الـ WebP والتحقق من النتيجة قبل الحفظ
            ob_start();
            $encoded = imagewebp($image, null, $quality);
            $webpContent = (string) ob_get_clean();

            if ($encoded === false || $webpContent === '') {
                // فشل التوليد (GD بلا دعم WebP أو خطأ) → نحفظ الأصل تفادياً لفقدان الصورة
                return $file->store($directory, 'public');
            }

            // 8. اسم عشوائي آمن (ULID) يتجنّب الحروف العربية والمسافات على IIS
            $relativeStoragePath = $directory.'/'.Str::ulid().'.webp';
            Storage::disk('public')->put($relativeStoragePath, $webpContent);

            return $relativeStoragePath;
        } catch (\Throwable $e) {
            return $file->store($directory, 'public');
        } finally {
            // 9. تنظيف المورد دائماً
            if ($image instanceof \GdImage) {
                imagedestroy($image);
            }
        }
    }

    private static function createImageFromType(string $path, int $type): \GdImage|false|null
    {
        return match ($type) {
            IMAGETYPE_JPEG => imagecreatefromjpeg($path),
            IMAGETYPE_PNG => imagecreatefrompng($path),
            IMAGETYPE_WEBP => imagecreatefromwebp($path),
            default => null,
        };
    }

    private static function getMemoryLimit(): int
    {
        $limit = (string) ini_get('memory_limit');
        if ($limit === '-1' || $limit === '') {
            return -1;
        }

        if (preg_match('/^(\d+)([KMG])$/i', $limit, $m)) {
            $value = (int) $m[1];

            return match (strtoupper($m[2])) {
                'G' => $value * 1024 * 1024 * 1024,
                'M' => $value * 1024 * 1024,
                'K' => $value * 1024,
                default => $value,
            };
        }

        return (int) $limit;
    }
}
