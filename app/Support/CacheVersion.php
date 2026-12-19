<?php

declare(strict_types=1);

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;

class CacheVersion
{
    /** @var array<string, int> */
    private static array $localVersions = [];

    public static function resetLocal(): void
    {
        self::$localVersions = [];
    }

    public static function getVersion(string $module): int
    {
        if (isset(self::$localVersions[$module])) {
            return self::$localVersions[$module];
        }

        return self::$localVersions[$module] = (int) Cache::rememberForever(
            self::versionKey($module),
            static fn (): int => 1
        );
    }

    public static function bump(string ...$modules): void
    {
        foreach (array_unique(array_filter($modules)) as $module) {
            unset(self::$localVersions[$module]);

            $key = self::versionKey($module);
            Cache::add($key, 1);
            $next = Cache::increment($key);
            if ($next === false) {
                $next = self::getVersion($module) + 1;
                Cache::forever($key, $next);
            }
            self::$localVersions[$module] = (int) $next;

            if (self::supportsTags()) {
                Cache::tags([$module])->flush();
            }
        }
    }

    public static function key(string $module, string $scope, array $params = []): string
    {
        $normalized = self::normalizeParams($params);
        $hash = sha1((string) json_encode($normalized, JSON_UNESCAPED_UNICODE));
        $version = self::getVersion($module);

        return "{$module}:v{$version}:{$scope}:{$hash}";
    }

    public static function remember(
        string $module,
        string $scope,
        array $params,
        int $ttlSeconds,
        Closure $callback
    ): mixed {
        if (self::supportsTags()) {
            return Cache::tags([$module])->remember(
                self::key($module, $scope, $params),
                $ttlSeconds,
                $callback
            );
        }

        return Cache::remember(
            self::key($module, $scope, $params),
            $ttlSeconds,
            $callback
        );
    }

    private static function supportsTags(): bool
    {
        $driver = (string) config('cache.default');

        return in_array($driver, ['redis', 'memcached', 'array'], true);
    }

    private static function versionKey(string $module): string
    {
        return "cache_ver:{$module}";
    }

    private static function normalizeParams(array $params): array
    {
        ksort($params);

        return array_map(
            static fn (mixed $val): mixed => is_array($val) ? self::normalizeParams($val) : $val,
            $params
        );
    }
}
