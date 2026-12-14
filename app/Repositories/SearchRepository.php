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
            $words = array_values(array_filter(
                preg_split('/\s+/u', trim($keyword)) ?: [],
                static fn (string $word): bool => mb_strlen($word) >= 2
            ));

            foreach ($words as $word) {
                $variants = $this->expandArabicWordVariants($word);
                $query->where(static function ($wordQuery) use ($variants): void {
                    foreach ($variants as $idx => $variant) {
                        $escaped = addcslashes($variant, '\\%_');
                        $method = $idx === 0 ? 'where' : 'orWhere';
                        $wordQuery->{$method}('ads.title', 'LIKE', "%{$escaped}%")
                            ->orWhere('ads.description', 'LIKE', "%{$escaped}%")
                            ->orWhere('categories.name', 'LIKE', "%{$escaped}%")
                            ->orWhere('marketplaces.name', 'LIKE', "%{$escaped}%")
                            ->orWhere('marketplaces.slug', 'LIKE', "%{$escaped}%")
                            ->orWhere('areas.name', 'LIKE', "%{$escaped}%");
                    }
                });
            }
        }

        $this->applySmartFilters($query, $filters);
        $this->applySmartSorting($query, $filters['sort'] ?? 'latest');

        $paginator = $query->paginate($perPage);

        collect($paginator->items())->transform(fn (object $item): object => $this->normalizeAdCardItem($item));

        return $paginator;
    }

    /**
     * @return array<int, string>
     */
    private function expandArabicWordVariants(string $word): array
    {
        $normalized = preg_replace(['/[إأآ]/u', '/ى/u'], ['ا', 'ي'], $word) ?? $word;
        $bases = array_values(array_unique([$word, $normalized]));
        $variants = $bases;

        foreach ($bases as $base) {
            if (str_ends_with($base, 'ة')) {
                $variants[] = mb_substr($base, 0, -1).'ه';
            } elseif (str_ends_with($base, 'ه')) {
                $variants[] = mb_substr($base, 0, -1).'ة';
            }

            if (str_ends_with($base, 'ي')) {
                $variants[] = mb_substr($base, 0, -1).'ى';
            } elseif (str_ends_with($base, 'ى')) {
                $variants[] = mb_substr($base, 0, -1).'ي';
            }

            if (str_starts_with($base, 'ا')) {
                $tail = mb_substr($base, 1);
                $variants[] = 'أ'.$tail;
                $variants[] = 'إ'.$tail;
            } elseif (str_starts_with($base, 'أ') || str_starts_with($base, 'إ')) {
                $variants[] = 'ا'.mb_substr($base, 1);
            }
        }

        return array_values(array_unique($variants));
    }
}
