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

            $categories = DB::table('categories')
                ->select(['id', 'name', 'slug', 'marketplace_id'])
                ->limit(200)
                ->get();

            return [
                'marketplaces' => $marketplaces,
                'cities' => $cities,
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
            $words = array_filter(explode(' ', $keyword));
            $query->where(static function ($q) use ($keyword, $words): void {
                $q->where('ads.title', 'LIKE', "%{$keyword}%")
                    ->orWhere('ads.description', 'LIKE', "%{$keyword}%")
                    ->orWhere('categories.name', 'LIKE', "%{$keyword}%")
                    ->orWhere('marketplaces.name', 'LIKE', "%{$keyword}%")
                    ->orWhere('marketplaces.slug', 'LIKE', "%{$keyword}%")
                    ->orWhere('areas.name', 'LIKE', "%{$keyword}%");

                foreach ($words as $word) {
                    if (mb_strlen($word) >= 2) {
                        $q->orWhere('ads.title', 'LIKE', "%{$word}%")
                            ->orWhere('ads.description', 'LIKE', "%{$word}%")
                            ->orWhere('categories.name', 'LIKE', "%{$word}%")
                            ->orWhere('marketplaces.name', 'LIKE', "%{$word}%");
                    }
                }
            });
        }

        $this->applySmartFilters($query, $filters);
        $this->applySmartSorting($query, $filters['sort'] ?? 'latest');

        $paginator = $query->paginate($perPage);

        collect($paginator->items())->transform(fn (object $item): object => $this->normalizeAdCardItem($item));

        return $paginator;
    }
}
