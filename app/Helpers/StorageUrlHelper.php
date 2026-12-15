<?php

declare(strict_types=1);

namespace App\Helpers;

use Illuminate\Support\Collection;

class StorageUrlHelper
{
    /**
     * تحويل مسار نسبي إلى URL كامل من الـ public disk
     * لو المسار null بيرجع null
     * لو المسار URL كامل أصلاً بيرجعه زي ما هو
     */
    public static function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        // لو URL كامل أصلاً، رجعه زي ما هو
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $trimmed = ltrim($path, '/');

        if (str_starts_with($trimmed, 'images/')) {
            return '/'.$trimmed;
        }

        // تنظيف المسار من أي كلمة storage مكررة لو كانت محفوظة بالغلط في الداتا بيز
        $cleanPath = preg_replace('#^storage/#', '', $trimmed) ?? $trimmed;

        // Fallback to git-tracked seeded ad assets when public/storage symlink does not contain them
        if (str_starts_with($cleanPath, 'ads/')) {
            $filename = basename($cleanPath);
            if (
                $cleanPath === 'ads/'.$filename
                && ! is_file(public_path('storage/'.$cleanPath))
                && is_file(public_path('images/seed-ads/'.$filename))
            ) {
                return '/images/seed-ads/'.$filename;
            }
        }

        // إرجاع مسار نسبي يبدأ بـ /storage/ لضمان عمل الصور مع الكاش على أي دومين أو بورت
        return '/storage/'.$cleanPath;
    }

    /**
     * تحويل حقل صورة في كائن stdClass
     * بيعدل الكائن مباشرة ويرجعه
     */
    public static function transformField(object $item, string $field): object
    {
        if (isset($item->{$field})) {
            $item->{$field} = self::url($item->{$field});
        }

        return $item;
    }

    /**
     * تحويل حقول صور متعددة في كائن واحد
     */
    public static function transformFields(object $item, array $fields): object
    {
        foreach ($fields as $field) {
            self::transformField($item, $field);
        }

        return $item;
    }

    /**
     * تحويل حقل صورة في مجموعة من الكائنات (Collection)
     *
     * @param  string|array<int, string>  $fields
     */
    public static function transformCollection(Collection $collection, string|array $fields): Collection
    {
        $fieldsArray = is_array($fields) ? $fields : [$fields];

        return $collection->transform(function (object $item) use ($fieldsArray): object {
            return self::transformFields($item, $fieldsArray);
        });
    }
}
