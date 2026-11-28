<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\CacheVersion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'group'];

    public static function get(string $key, mixed $default = null): mixed
    {
        return Cache::rememberForever("setting_{$key}", static function () use ($key, $default) {
            $setting = self::query()
                ->where('key', $key)
                ->select(['value'])
                ->first();

            return $setting ? $setting->value : $default;
        });
    }

    public static function set(string $key, mixed $value, string $group = 'general'): self
    {
        return self::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'group' => $group]
        );
    }

    protected static function booted(): void
    {
        $flush = static function (self $setting): void {
            Cache::forget("setting_{$setting->key}");
            CacheVersion::bump('settings', 'home');
        };

        static::saved($flush);
        static::deleted($flush);
    }
}
