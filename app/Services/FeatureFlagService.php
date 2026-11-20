<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\FeatureFlagStatus;
use App\Models\FeatureFlag;
use App\Models\FeatureWaitlist;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;

class FeatureFlagService
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public function allPublic(): array
    {
        return Cache::rememberForever('feature_flags_all', static function (): array {
            $flags = FeatureFlag::query()
                ->select([
                    'key',
                    'name_ar',
                    'description_ar',
                    'phase',
                    'status',
                    'allowed_city_ids',
                    'allowed_area_ids',
                    'config',
                ])
                ->orderBy('phase')
                ->orderBy('id')
                ->get();

            $result = [];
            foreach ($flags as $flag) {
                $status = $flag->status instanceof FeatureFlagStatus
                    ? $flag->status->value
                    : (string) $flag->status;

                $result[$flag->key] = [
                    'key' => $flag->key,
                    'name_ar' => $flag->name_ar,
                    'description_ar' => $flag->description_ar,
                    'phase' => $flag->phase,
                    'status' => $status,
                    'allowed_city_ids' => $flag->allowed_city_ids ?? [],
                    'allowed_area_ids' => $flag->allowed_area_ids ?? [],
                    'config' => $flag->config ?? [],
                ];
            }

            return $result;
        });
    }

    public function find(string $key): ?FeatureFlag
    {
        return Cache::rememberForever("feature_flag_{$key}", static function () use ($key): ?FeatureFlag {
            return FeatureFlag::query()
                ->select([
                    'id',
                    'key',
                    'name_ar',
                    'description_ar',
                    'phase',
                    'status',
                    'allowed_city_ids',
                    'allowed_area_ids',
                    'config',
                    'activated_at',
                ])
                ->where('key', $key)
                ->first();
        });
    }

    public function mode(string $key): FeatureFlagStatus
    {
        return $this->find($key)?->status ?? FeatureFlagStatus::Off;
    }

    public function isEnabled(string $key, ?int $cityId = null, ?int $areaId = null): bool
    {
        $flag = $this->find($key);

        if (! $flag) {
            return false;
        }

        if ($flag->status === FeatureFlagStatus::Live) {
            return true;
        }

        if ($flag->status !== FeatureFlagStatus::Pilot) {
            return false;
        }

        $allowedCities = array_map('intval', $flag->allowed_city_ids ?? []);
        $allowedAreas = array_map('intval', $flag->allowed_area_ids ?? []);

        if ($allowedCities === [] && $allowedAreas === []) {
            return true;
        }

        $cityMatched = $cityId !== null && in_array($cityId, $allowedCities, true);
        $areaMatched = $areaId !== null && in_array($areaId, $allowedAreas, true);

        return $cityMatched || $areaMatched;
    }

    public function config(string $key, string $path, mixed $default = null): mixed
    {
        $config = $this->find($key)?->config ?? [];

        return Arr::get($config, $path, $default);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function joinWaitlist(array $data, ?int $userId = null): FeatureWaitlist
    {
        $existing = FeatureWaitlist::query()
            ->where('feature_key', $data['feature_key'])
            ->where('phone', $data['phone'])
            ->first();

        $attributes = [
            'user_id' => $userId ?? $existing?->user_id,
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'city_id' => $data['city_id'] ?? null,
            'role_type' => $data['role_type'],
            'notes' => $data['notes'] ?? null,
        ];

        if ($existing) {
            $existing->update($attributes);

            return $existing->fresh();
        }

        return FeatureWaitlist::create([
            'feature_key' => $data['feature_key'],
            'phone' => $data['phone'],
            ...$attributes,
        ]);
    }
}
