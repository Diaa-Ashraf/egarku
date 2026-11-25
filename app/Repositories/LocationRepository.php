<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Interfaces\LocationRepositoryInterface;
use App\Support\CacheVersion;
use Illuminate\Support\Facades\DB;

class LocationRepository implements LocationRepositoryInterface
{
    public function getAllCities(): object
    {
        return CacheVersion::remember('locations', 'cities', [], 86400, static function (): object {
            return DB::table('cities')
                ->select(['id', 'name', 'is_expat_city'])
                ->orderBy('name')
                ->limit(200)
                ->get();
        });
    }

    public function getAreasByCity(int $cityId): object
    {
        return CacheVersion::remember('locations', 'areas', ['city_id' => $cityId], 86400, static function () use ($cityId): object {
            return DB::table('areas')
                ->where('city_id', $cityId)
                ->select(['id', 'name'])
                ->orderBy('name')
                ->limit(500)
                ->get();
        });
    }
}
