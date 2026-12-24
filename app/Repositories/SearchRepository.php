<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Helpers\StorageUrlHelper;
use App\Interfaces\SearchRepositoryInterface;
use App\Support\CacheVersion;
use App\Traits\AppliesSmartAdFilters;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SearchRepository implements SearchRepositoryInterface
{
    use AppliesSmartAdFilters;

    /** @var array<string, Collection>|null */
    private ?array $cachedDictionaries = null;

    public function getActiveMarketplaces(): Collection
    {
        return $this->getDictionaries()['marketplaces'];
    }

    public function getActiveCities(): Collection
    {
        return $this->getDictionaries()['cities'];
    }

    public function getActiveAreas(): Collection
    {
        return $this->getDictionaries()['areas'];
    }

    public function getActiveCategories(): Collection
    {
        return $this->getDictionaries()['categories'];
    }

    /**
     * Load search lookup dictionaries under a single cached entry per version bump.
     *
     * @return array<string, Collection>
     */
    private function getDictionaries(): array
    {
        if ($this->cachedDictionaries !== null) {
            return $this->cachedDictionaries;
        }

        return $this->cachedDictionaries = CacheVersion::remember('search', 'dictionaries', [], 43200, static function (): array {
            $marketplaces = DB::table('marketplaces')
                ->where('is_active', true)
                ->select(['id', 'name', 'slug', 'icon'])
                ->orderBy('sort_order')
                ->limit(50)
                ->get();
            StorageUrlHelper::transformCollection($marketplaces, 'icon');

            $cities = DB::table('cities')
                ->select(['id', 'name'])
                ->limit(200)
                ->get();

            $areas = DB::table('areas')
                ->select(['id', 'name', 'city_id'])
                ->limit(500)
                ->get();

            $categories = DB::table('categories')
                ->select(['id', 'name', 'slug', 'marketplace_id'])
                ->limit(200)
                ->get();

            return [
                'marketplaces' => $marketplaces,
                'cities' => $cities,
                'areas' => $areas,
                'categories' => $categories,
            ];
        });
    }

    public function searchAds(string $keyword, ?int $cityId, ?int $marketplaceId, int $perPage = 20, array $filters = []): LengthAwarePaginator
    {
        $query = $this->baseAdCardQuery();

        if ($cityId) {
            $query->where('cities.id', $cityId);
        }

        if ($marketplaceId) {
            $query->where('ads.marketplace_id', $marketplaceId);
        }

        if ($keyword !== '') {
            $this->applyKeywordFilter($query, $keyword);
        }

        $this->applySmartFilters($query, $filters);
        $this->applySmartSorting($query, $filters['sort'] ?? 'latest');

        $paginator = $query->paginate($perPage);

        collect($paginator->items())->transform(fn (object $item): object => $this->normalizeAdCardItem($item));

        return $paginator;
    }
}
