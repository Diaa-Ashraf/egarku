<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AvailabilityStatus;
use App\Enums\FinishingType;
use App\Enums\PropertyType;
use App\Models\Ad;
use App\Models\Amenity;
use App\Models\Category;
use App\Models\Marketplace;
use App\Models\MarketplaceField;
use App\Models\User;
use App\Models\VendorProfile;
use App\Support\CacheVersion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Replaces sample marketplaces and test listings with a single Real Estate
 * marketplace populated with 12 complete Arabic property listings and WebP images.
 */
class RealEstateCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $this->syncSeedAdImages();

        DB::transaction(function (): void {
            $realEstate = $this->syncRealEstateMarketplace();
            $this->relinkDependencies($realEstate->id);
            $this->resetOldCatalogAndMarketplaces($realEstate->id);
            $this->syncPromotions($realEstate->id);

            $categories = $this->syncCategories($realEstate->id);
            $amenities = $this->syncAmenities($realEstate->id);
            $fields = $this->syncFields($realEstate->id);
            $vendors = $this->resolveVendorPool($realEstate->id);

            $this->seedListings($realEstate->id, $categories, $amenities, $fields, $vendors);
        });

        Cache::flush();
        CacheVersion::bump('home', 'marketplace', 'ads', 'search', 'vendors', 'banners');
        CacheVersion::resetLocal();
    }

    private function syncRealEstateMarketplace(): Marketplace
    {
        return Marketplace::withoutEvents(function (): Marketplace {
            $marketplace = Marketplace::query()->firstWhere('slug', 'real-estate')
                ?? new Marketplace(['slug' => 'real-estate']);

            $marketplace->forceFill([
                'name' => 'عقارات سكنية وتجارية',
                'slug' => 'real-estate',
                'icon' => null,
                'is_active' => true,
                'sort_order' => 1,
            ])->save();

            return $marketplace;
        });
    }

    private function relinkDependencies(int $marketplaceId): void
    {
        DB::table('vendor_profiles')
            ->where('marketplace_id', '!=', $marketplaceId)
            ->update(['marketplace_id' => $marketplaceId]);

        DB::table('vendor_profiles')
            ->where(function ($query): void {
                $query->whereNull('display_name')->orWhere('display_name', '');
            })
            ->whereNotNull('company_name')
            ->update(['display_name' => DB::raw('company_name')]);

        DB::table('tenant_match_profiles')
            ->whereNotNull('marketplace_id')
            ->where('marketplace_id', '!=', $marketplaceId)
            ->update(['marketplace_id' => $marketplaceId]);
    }

    private function resetOldCatalogAndMarketplaces(int $marketplaceId): void
    {
        $adIds = DB::table('ads')->pluck('id');

        if ($adIds->isNotEmpty()) {
            DB::table('ad_images')->whereIn('ad_id', $adIds)->delete();
            DB::table('ad_field_values')->whereIn('ad_id', $adIds)->delete();
            DB::table('ad_amenities')->whereIn('ad_id', $adIds)->delete();
            DB::table('saved_ads')->whereIn('ad_id', $adIds)->delete();
            DB::table('contact_logs')->whereIn('ad_id', $adIds)->delete();
            DB::table('ads')->delete();
        }

        DB::table('marketplace_fields')->delete();
        DB::table('amenities')->delete();
        DB::table('categories')->delete();

        Marketplace::withoutEvents(static function () use ($marketplaceId): void {
            Marketplace::query()->whereKeyNot($marketplaceId)->delete();
        });
    }

    private function syncPromotions(int $marketplaceId): void
    {
        $publicPromo = public_path('images/promo-banner.png');
        $storagePromo = storage_path('app/public/images/promo-banner.png');
        if (is_file($publicPromo) && ! is_file($storagePromo)) {
            @mkdir(dirname($storagePromo), 0775, true);
            @copy($publicPromo, $storagePromo);
        }

        $publicPartnersDir = public_path('images/partners');
        $storagePartnersDir = storage_path('app/public/images/partners');
        if (is_dir($publicPartnersDir)) {
            @mkdir($storagePartnersDir, 0775, true);
            foreach (glob($publicPartnersDir.'/*.svg') ?: [] as $svgFile) {
                $targetSvg = $storagePartnersDir.'/'.basename($svgFile);
                if (! is_file($targetSvg)) {
                    @copy($svgFile, $targetSvg);
                }
            }
        }

        DB::table('featured_partners')
            ->where(function ($query): void {
                $query->where('logo', 'default_partner.png')
                    ->orWhereNotNull('vendor_profile_id')
                    ->orWhere('expires_at', '<=', now());
            })
            ->delete();

        DB::table('banners')
            ->where(function ($query): void {
                $query->where('is_active', false)
                    ->orWhere('link', 'like', '%example.com%')
                    ->orWhere('link', 'like', '%cyrifux%');
            })
            ->delete();

        $hasSearchBanner = DB::table('banners')
            ->where('position', 'search_page')
            ->where('is_active', true)
            ->exists();

        if (! $hasSearchBanner) {
            DB::table('banners')->insert([
                'marketplace_id' => $marketplaceId,
                'vendor_profile_id' => null,
                'city_id' => null,
                'image' => 'images/promo-banner.png',
                'link' => '/m/real-estate',
                'position' => 'search_page',
                'price' => 450.00,
                'starts_at' => now()->subDay(),
                'expires_at' => now()->addMonths(6),
                'is_active' => true,
                'impressions' => 45,
                'clicks' => 6,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * @return array<string, int>
     */
    private function syncCategories(int $marketplaceId): array
    {
        $definitions = [
            'apartments' => 'شقق سكنية',
            'studios' => 'استوديو ومفروش',
            'villas' => 'فيلات وتوين هاوس',
            'duplexes' => 'دوبلكس وبنتهاوس',
            'chalets' => 'شاليهات ومصايف',
            'expats' => 'سكن مغتربين وطلبة',
            'offices' => 'مكاتب إدارية وتجارية',
        ];

        $map = [];
        $order = 1;

        foreach ($definitions as $slug => $name) {
            $category = Category::query()->create([
                'marketplace_id' => $marketplaceId,
                'parent_id' => null,
                'name' => $name,
                'slug' => $slug,
                'icon' => null,
                'sort_order' => $order++,
            ]);
            $map[$slug] = (int) $category->id;
        }

        return $map;
    }

    /**
     * @return array<string, int>
     */
    private function syncAmenities(int $marketplaceId): array
    {
        $names = [
            'pool' => 'مسبح',
            'ac' => 'تكييف مركزي',
            'security' => 'أمن وحراسة 24 ساعة',
            'parking' => 'جراج خاص',
            'elevator' => 'مصعد',
            'fiber' => 'إنترنت فايبر',
            'garden' => 'حديقة خاصة',
            'view' => 'إطلالة مميزة',
            'metro' => 'قريب من المترو والمواصلات',
            'smart' => 'نظام تحكم ذكي',
            'natural_gas' => 'غاز طبيعي',
            'private_meter' => 'عداد كهرباء ومياه مستقل',
            'balcony' => 'بلكونة / تراس',
            'appliances' => 'أجهزة كهربائية كاملة',
            'intercom' => 'انتركم وكاميرات مراقبة',
            'pets' => 'مسموح بالحيوانات الأليفة',
        ];

        $map = [];

        foreach ($names as $key => $name) {
            $amenity = Amenity::query()->create([
                'marketplace_id' => $marketplaceId,
                'name' => $name,
                'icon' => null,
            ]);
            $map[$key] = (int) $amenity->id;
        }

        return $map;
    }

    /**
     * @return array<string, int>
     */
    private function syncFields(int $marketplaceId): array
    {
        $definitions = [
            [
                'key' => 'floor',
                'name' => 'الدور / الطابق',
                'type' => 'select',
                'options' => ['الأرضي', 'الأول', 'الثاني', 'الثالث', 'الرابع', 'الخامس فأعلى'],
                'is_required' => false,
                'is_filterable' => true,
                'sort_order' => 1,
            ],
            [
                'key' => 'view',
                'name' => 'الإطلالة',
                'type' => 'select',
                'options' => ['شارع رئيسي', 'حديقة', 'إطلالة مفتوحة', 'واجهة بحرية / نيل'],
                'is_required' => false,
                'is_filterable' => true,
                'sort_order' => 2,
            ],
            [
                'key' => 'kitchen_type',
                'name' => 'نوع المطبخ',
                'type' => 'select',
                'options' => ['أمريكان مفتوح', 'مطبخ مغلق مجهز', 'مطبخ رئيسي + أوفيس'],
                'is_required' => false,
                'is_filterable' => true,
                'sort_order' => 3,
            ],
            [
                'key' => 'ac_type',
                'name' => 'نظام التكييف',
                'type' => 'select',
                'options' => ['تكييف مركزي', 'سبليت في كل الغرف', 'غير مكيف'],
                'is_required' => false,
                'is_filterable' => true,
                'sort_order' => 4,
            ],
            [
                'key' => 'meter_type',
                'name' => 'عدادات المرافق',
                'type' => 'select',
                'options' => ['عداد مستقل كارت', 'عداد قديم', 'شامل المرافق'],
                'is_required' => false,
                'is_filterable' => true,
                'sort_order' => 5,
            ],
            [
                'key' => 'balconies_count',
                'name' => 'عدد البلكونات / التراس',
                'type' => 'select',
                'options' => ['بدون', '1', '2', '3 فأكثر'],
                'is_required' => false,
                'is_filterable' => false,
                'sort_order' => 6,
            ],
            [
                'key' => 'year_built',
                'name' => 'سنة البناء / التسليم',
                'type' => 'text',
                'options' => null,
                'is_required' => false,
                'is_filterable' => false,
                'sort_order' => 7,
            ],
        ];

        $map = [];
        foreach ($definitions as $def) {
            $field = MarketplaceField::query()->create([
                'marketplace_id' => $marketplaceId,
                'name' => $def['name'],
                'key' => $def['key'],
                'type' => $def['type'],
                'options' => $def['options'],
                'is_required' => $def['is_required'],
                'is_filterable' => $def['is_filterable'],
                'sort_order' => $def['sort_order'],
            ]);
            $map[$def['key']] = (int) $field->id;
        }

        return $map;
    }

    /**
     * @return array<int, array{user_id: int, vendor_profile_id: int}>
     */
    private function resolveVendorPool(int $marketplaceId): array
    {
        $vendors = DB::table('vendor_profiles')
            ->where('marketplace_id', $marketplaceId)
            ->orderBy('id')
            ->get(['id', 'user_id']);

        if ($vendors->isNotEmpty()) {
            return $vendors->map(static fn (object $row): array => [
                'user_id' => (int) $row->user_id,
                'vendor_profile_id' => (int) $row->id,
            ])->all();
        }

        $user = User::query()->first();
        if (! $user) {
            $user = User::query()->create([
                'name' => 'إدارة عقارات إيجاركو',
                'email' => 'real-estate@ejarku.com',
                'phone' => '01000001010',
                'password' => Hash::make('Ejarku@2026!'),
            ]);
        }

        $profile = VendorProfile::withoutEvents(static fn (): VendorProfile => VendorProfile::query()->create([
            'user_id' => $user->id,
            'marketplace_id' => $marketplaceId,
            'vendor_type' => 'company',
            'advertiser_role' => 'owner',
            'display_name' => 'مجموعة إيجاركو العقارية',
            'company_name' => 'مجموعة إيجاركو العقارية',
            'work_phone' => '01000001010',
            'whatsapp' => '201000001010',
            'is_verified' => true,
            'is_direct_owner_verified' => true,
            'owner_verified_at' => now(),
            'verification_status' => 'approved',
        ]));

        return [[
            'user_id' => (int) $user->id,
            'vendor_profile_id' => (int) $profile->id,
        ]];
    }

    /**
     * @param  array<string, int>  $categories
     * @param  array<string, int>  $amenities
     * @param  array<string, int>  $fields
     * @param  array<int, array{user_id: int, vendor_profile_id: int}>  $vendors
     */
    private function seedListings(
        int $marketplaceId,
        array $categories,
        array $amenities,
        array $fields,
        array $vendors
    ): void {
        $areaIndex = DB::table('areas')
            ->join('cities', 'cities.id', '=', 'areas.city_id')
            ->get(['areas.id as area_id', 'areas.name as area_name', 'cities.name as city_name']);

        $fallbackAreaId = (int) ($areaIndex->first()?->area_id ?? 1);
        $now = now();

        Ad::withoutEvents(function () use ($marketplaceId, $categories, $amenities, $fields, $vendors, $areaIndex, $fallbackAreaId, $now): void {
            foreach ($this->realEstateListings() as $idx => $spec) {
                $vendor = $vendors[$idx % count($vendors)];
                $matchedArea = $areaIndex->first(static fn (object $row): bool => $row->area_name === $spec['area'] && $row->city_name === $spec['city'])
                    ?? $areaIndex->first(static fn (object $row): bool => $row->city_name === $spec['city']);
                $areaId = (int) ($matchedArea?->area_id ?? $fallbackAreaId);

                $createdAt = $now->copy()->subHours((12 - $idx) * 4);

                $ad = new Ad;
                $ad->forceFill([
                    'user_id' => $vendor['user_id'],
                    'vendor_profile_id' => $vendor['vendor_profile_id'],
                    'marketplace_id' => $marketplaceId,
                    'category_id' => $categories[$spec['category']],
                    'area_id' => $areaId,
                    'property_type' => $spec['property_type']->value,
                    'bedrooms_count' => $spec['bedrooms'],
                    'bathrooms_count' => $spec['bathrooms'],
                    'area_sqm' => $spec['area_sqm'],
                    'finishing_type' => $spec['finishing']->value,
                    'is_furnished' => $spec['furnished'],
                    'min_rental_months' => $spec['min_months'],
                    'pets_allowed' => $spec['pets'],
                    'has_parking' => $spec['parking'],
                    'ownership_verified' => $spec['direct_owner'],
                    'is_b2b_ready' => $spec['b2b'],
                    'is_for_expats' => $spec['expats'],
                    'is_for_students' => $spec['students'],
                    'is_featured' => $spec['featured'],
                    'featured_until' => $spec['featured'] ? $now->copy()->addDays(45) : null,
                    'title' => $spec['title'],
                    'share_slug' => $spec['slug'],
                    'description' => $spec['description'],
                    'price' => $spec['price'],
                    'weekly_price' => $spec['weekly_price'],
                    'price_unit' => $spec['price_unit'],
                    'status' => 'active',
                    'availability_status' => AvailabilityStatus::Available->value,
                    'availability_updated_at' => $createdAt,
                    'address' => $spec['address'],
                    'latitude' => $spec['lat'],
                    'longitude' => $spec['lng'],
                    'views_count' => 80 + ($idx * 17),
                    'contacts_count' => 4 + ($idx % 7),
                    'available_from' => $now->toDateString(),
                    'expires_at' => $now->copy()->addDays(90),
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
                $ad->save();

                $imageRows = [];
                foreach ($spec['images'] as $sortIdx => $path) {
                    $imageRows[] = [
                        'ad_id' => $ad->id,
                        'path' => $path,
                        'is_main' => $sortIdx === 0,
                        'sort_order' => $sortIdx + 1,
                        'created_at' => $createdAt,
                        'updated_at' => $createdAt,
                    ];
                }
                DB::table('ad_images')->insert($imageRows);

                $amenityRows = [];
                foreach ($spec['amenities'] as $amenityKey) {
                    if (isset($amenities[$amenityKey])) {
                        $amenityRows[] = [
                            'ad_id' => $ad->id,
                            'amenity_id' => $amenities[$amenityKey],
                        ];
                    }
                }
                if ($amenityRows !== []) {
                    DB::table('ad_amenities')->insert($amenityRows);
                }

                DB::table('ad_field_values')->insert([
                    [
                        'ad_id' => $ad->id,
                        'field_id' => $fields['floor'],
                        'value' => $spec['floor'],
                        'created_at' => $createdAt,
                        'updated_at' => $createdAt,
                    ],
                    [
                        'ad_id' => $ad->id,
                        'field_id' => $fields['view'],
                        'value' => $spec['view'],
                        'created_at' => $createdAt,
                        'updated_at' => $createdAt,
                    ],
                ]);
            }
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function realEstateListings(): array
    {
        return [
            [
                'slug' => 'ej-maadi-degla-01',
                'title' => 'شقة فاخرة 3 غرف بإطلالة خضراء في المعادي دجلة',
                'description' => 'شقة سكنية راقية في قلب دجلة المعادي بمساحة 185 متراً، ريسبشن 3 قطع بأرضيات باركيه طبيعي وتراس واسع على الأشجار، 3 غرف نوم ماستر وحمامين ومطبخ حديث بالكامل. تعاقد مباشر مع المالك بدون وسيط.',
                'category' => 'apartments',
                'property_type' => PropertyType::Apartment,
                'finishing' => FinishingType::SuperLux,
                'city' => 'القاهرة',
                'area' => 'المعادى',
                'address' => 'دجلة المعادي، شارع 216، القاهرة',
                'lat' => 29.9589100,
                'lng' => 31.2672400,
                'price' => 24500.00,
                'weekly_price' => 7500.00,
                'price_unit' => 'monthly',
                'bedrooms' => 3,
                'bathrooms' => 2,
                'area_sqm' => 185,
                'furnished' => true,
                'min_months' => 6,
                'pets' => true,
                'parking' => true,
                'direct_owner' => true,
                'b2b' => true,
                'expats' => false,
                'students' => false,
                'featured' => true,
                'floor' => 'الثالث',
                'view' => 'حديقة',
                'amenities' => ['ac', 'elevator', 'parking', 'fiber', 'security'],
                'images' => ['ads/unit-01.webp', 'ads/gallery-01.webp'],
            ],
            [
                'slug' => 'ej-tagamoa-villa-02',
                'title' => 'فيلا مستقلة بمسبح خاص وحديقة في التجمع الخامس',
                'description' => 'فيلا مستقلة بالكامل داخل كمبوند راقٍ في التجمع الخامس بمساحة 420 متراً، تضم 5 غرف نوم، 4 حمامات، مسبح خاص، حديقة مزروعة، وجراج لسيارتين مع أمن وحراسة على مدار الساعة.',
                'category' => 'villas',
                'property_type' => PropertyType::Villa,
                'finishing' => FinishingType::FurnishedModern,
                'city' => 'القاهرة',
                'area' => 'القاهرة الجديدة',
                'address' => 'منطقة الفيلات، التجمع الخامس، القاهرة الجديدة',
                'lat' => 30.0176000,
                'lng' => 31.4342000,
                'price' => 85000.00,
                'weekly_price' => null,
                'price_unit' => 'monthly',
                'bedrooms' => 5,
                'bathrooms' => 4,
                'area_sqm' => 420,
                'furnished' => true,
                'min_months' => 12,
                'pets' => true,
                'parking' => true,
                'direct_owner' => false,
                'b2b' => true,
                'expats' => false,
                'students' => false,
                'featured' => true,
                'floor' => 'الأرضي',
                'view' => 'حديقة',
                'amenities' => ['pool', 'garden', 'security', 'parking', 'ac', 'smart'],
                'images' => ['ads/unit-02.webp', 'ads/gallery-06.webp'],
            ],
            [
                'slug' => 'ej-zamalek-nile-03',
                'title' => 'شقة مفروشة مودرن جاهزة للسكن في الزمالك',
                'description' => 'شقة مفروشة بالكامل بتصميم عصري في أرقى شوارع الزمالك، غرفتا نوم، ريسبشن مضيء بنوافذ بانورامية، مطبخ مجهز بأحدث الأجهزة، ومناسبة للمغتربين وكبار موظفي الشركات.',
                'category' => 'apartments',
                'property_type' => PropertyType::Apartment,
                'finishing' => FinishingType::FurnishedModern,
                'city' => 'القاهرة',
                'area' => 'الزمالك',
                'address' => 'شارع البرازيل، الزمالك، القاهرة',
                'lat' => 30.0609000,
                'lng' => 31.2197000,
                'price' => 32000.00,
                'weekly_price' => 9800.00,
                'price_unit' => 'monthly',
                'bedrooms' => 2,
                'bathrooms' => 2,
                'area_sqm' => 155,
                'furnished' => true,
                'min_months' => 3,
                'pets' => false,
                'parking' => true,
                'direct_owner' => true,
                'b2b' => true,
                'expats' => true,
                'students' => false,
                'featured' => true,
                'floor' => 'الخامس فأعلى',
                'view' => 'واجهة بحرية / نيل',
                'amenities' => ['ac', 'elevator', 'fiber', 'view', 'security'],
                'images' => ['ads/unit-03.webp', 'ads/gallery-01.webp'],
            ],
            [
                'slug' => 'ej-nasr-city-studio-04',
                'title' => 'استوديو مودرن مؤثث بالكامل قريب من الخدمات بمدينة نصر',
                'description' => 'استوديو مستقل وهادئ بمدينة نصر الحي السابع بالقرب من المحاور الرئيسية والجامعات، مجهز بسرير مريح، مكتب دراسة، إنترنت فايبر سريع، ومطبخ متكامل الأجهزة. مناسب للطلبة والمغتربين.',
                'category' => 'studios',
                'property_type' => PropertyType::Studio,
                'finishing' => FinishingType::FurnishedModern,
                'city' => 'القاهرة',
                'area' => 'مدينة نصر',
                'address' => 'امتداد عباس العقاد، مدينة نصر، القاهرة',
                'lat' => 30.0566000,
                'lng' => 31.3301000,
                'price' => 11500.00,
                'weekly_price' => 3400.00,
                'price_unit' => 'monthly',
                'bedrooms' => 1,
                'bathrooms' => 1,
                'area_sqm' => 68,
                'furnished' => true,
                'min_months' => 1,
                'pets' => false,
                'parking' => false,
                'direct_owner' => true,
                'b2b' => false,
                'expats' => true,
                'students' => true,
                'featured' => true,
                'floor' => 'الثاني',
                'view' => 'شارع رئيسي',
                'amenities' => ['ac', 'fiber', 'elevator', 'metro'],
                'images' => ['ads/unit-04.webp', 'ads/gallery-04.webp'],
            ],
            [
                'slug' => 'ej-zayed-duplex-05',
                'title' => 'دوبلكس فاخر بحديقة ومسبح في كمبوند بالشيخ زايد',
                'description' => 'دوبلكس مميز دورين بمدخل خاص وتراس مطل على حمام السباحة داخل كمبوند متكامل الخدمات في الشيخ زايد، 4 غرف نوم، حمام رئيسي بإطلالة مفتوحة، ومطبخ أمريكي مجهز.',
                'category' => 'duplexes',
                'property_type' => PropertyType::Duplex,
                'finishing' => FinishingType::SuperLux,
                'city' => 'الجيزة',
                'area' => 'الشيخ زايد',
                'address' => 'بيفرلي هيلز، الشيخ زايد، الجيزة',
                'lat' => 30.0558000,
                'lng' => 30.9718000,
                'price' => 42000.00,
                'weekly_price' => null,
                'price_unit' => 'monthly',
                'bedrooms' => 4,
                'bathrooms' => 3,
                'area_sqm' => 280,
                'furnished' => true,
                'min_months' => 6,
                'pets' => true,
                'parking' => true,
                'direct_owner' => false,
                'b2b' => true,
                'expats' => false,
                'students' => false,
                'featured' => true,
                'floor' => 'الأرضي',
                'view' => 'حديقة',
                'amenities' => ['pool', 'garden', 'security', 'parking', 'ac'],
                'images' => ['ads/unit-05.webp', 'ads/gallery-02.webp'],
            ],
            [
                'slug' => 'ej-north-coast-chalet-06',
                'title' => 'شاليه بإطلالة بحرية وتراس خاص في الساحل الشمالي',
                'description' => 'شاليه مصيفي مشمس صف أول على البحر في الساحل الشمالي، غرفتا نوم، تراس واسع بإطلالة مفتوحة، تكييف كامل، وقريب من الشاطئ والخدمات السياحية للإيجار اليومي أو الأسبوعي.',
                'category' => 'chalets',
                'property_type' => PropertyType::Chalet,
                'finishing' => FinishingType::FurnishedModern,
                'city' => 'الأسكندرية',
                'area' => 'الساحل الشمالي',
                'address' => 'سيدي عبد الرحمن، الساحل الشمالي',
                'lat' => 30.9710000,
                'lng' => 28.7240000,
                'price' => 3800.00,
                'weekly_price' => 24000.00,
                'price_unit' => 'daily',
                'bedrooms' => 2,
                'bathrooms' => 2,
                'area_sqm' => 125,
                'furnished' => true,
                'min_months' => null,
                'pets' => false,
                'parking' => true,
                'direct_owner' => true,
                'b2b' => false,
                'expats' => false,
                'students' => false,
                'featured' => true,
                'floor' => 'الثاني',
                'view' => 'واجهة بحرية / نيل',
                'amenities' => ['pool', 'view', 'ac', 'security', 'parking'],
                'images' => ['ads/unit-06.webp', 'ads/gallery-02.webp'],
            ],
            [
                'slug' => 'ej-october-lux-07',
                'title' => 'شقة تشطيب ألترا سوبر لوكس 165م في السادس من أكتوبر',
                'description' => 'شقة جديدة لم تسكن من قبل بتشطيب ألترا سوبر لوكس بأرقى أحياء السادس من أكتوبر، أرضيات بورسلين، إضاءة مخفية جبسون بورد، 3 غرف نوم وتراس كبير، عقد طويل الأجل من المالك مباشرة.',
                'category' => 'apartments',
                'property_type' => PropertyType::Apartment,
                'finishing' => FinishingType::SuperLux,
                'city' => 'الجيزة',
                'area' => 'السادس من أكتوبر',
                'address' => 'الحي المتميز، السادس من أكتوبر، الجيزة',
                'lat' => 29.9611000,
                'lng' => 30.9296000,
                'price' => 14500.00,
                'weekly_price' => null,
                'price_unit' => 'monthly',
                'bedrooms' => 3,
                'bathrooms' => 2,
                'area_sqm' => 165,
                'furnished' => false,
                'min_months' => 12,
                'pets' => false,
                'parking' => true,
                'direct_owner' => true,
                'b2b' => false,
                'expats' => false,
                'students' => false,
                'featured' => true,
                'floor' => 'الثالث',
                'view' => 'إطلالة مفتوحة',
                'amenities' => ['elevator', 'parking', 'security'],
                'images' => ['ads/unit-07.webp', 'ads/gallery-01.webp'],
            ],
            [
                'slug' => 'ej-smouha-alex-08',
                'title' => 'شقة عائلية مفروشة حديثة في قلب سموحة بالأسكندرية',
                'description' => 'شقة عائلية فسيحة 150 متراً في منطقة سموحة الهادئة بالأسكندرية، ريسبشن وسفرة متصلة بمطبخ بار أمريكي مشمس، 3 غرف نوم، تشطيب لوكس ومفروشة بالكامل قريبة من النادي والمحاور.',
                'category' => 'apartments',
                'property_type' => PropertyType::Apartment,
                'finishing' => FinishingType::Lux,
                'city' => 'الأسكندرية',
                'area' => 'سموحة',
                'address' => 'شارع فوزي معاذ، سموحة، الأسكندرية',
                'lat' => 31.2133000,
                'lng' => 29.9463000,
                'price' => 17500.00,
                'weekly_price' => 5200.00,
                'price_unit' => 'monthly',
                'bedrooms' => 3,
                'bathrooms' => 2,
                'area_sqm' => 150,
                'furnished' => true,
                'min_months' => 3,
                'pets' => false,
                'parking' => false,
                'direct_owner' => false,
                'b2b' => true,
                'expats' => false,
                'students' => false,
                'featured' => true,
                'floor' => 'الرابع',
                'view' => 'شارع رئيسي',
                'amenities' => ['ac', 'elevator', 'fiber', 'metro'],
                'images' => ['ads/unit-08.webp', 'ads/gallery-03.webp'],
            ],
            [
                'slug' => 'ej-dokki-student-09',
                'title' => 'سكن مجهز للطلبة والمغتربين بالدقي بجوار جامعة القاهرة',
                'description' => 'وحدة مفروشة ومكيفة بعناية في الدقي على بعد دقائق من جامعة القاهرة ومحطة المترو، تضم غرفتي نوم مريحتين، مساحة للمذاكرة، حماماً حديثاً وإنترنت فايبر فائق السرعة بعقد مرن.',
                'category' => 'expats',
                'property_type' => PropertyType::Room,
                'finishing' => FinishingType::FurnishedClassic,
                'city' => 'الجيزة',
                'area' => 'الدقى',
                'address' => 'شارع مصدق، الدقي، الجيزة',
                'lat' => 30.0385000,
                'lng' => 31.2116000,
                'price' => 9800.00,
                'weekly_price' => 2800.00,
                'price_unit' => 'monthly',
                'bedrooms' => 2,
                'bathrooms' => 1,
                'area_sqm' => 110,
                'furnished' => true,
                'min_months' => 1,
                'pets' => false,
                'parking' => false,
                'direct_owner' => true,
                'b2b' => false,
                'expats' => true,
                'students' => true,
                'featured' => false,
                'floor' => 'الثاني',
                'view' => 'شارع رئيسي',
                'amenities' => ['ac', 'fiber', 'metro', 'elevator'],
                'images' => ['ads/unit-09.webp', 'ads/gallery-04.webp'],
            ],
            [
                'slug' => 'ej-madinaty-townhouse-10',
                'title' => 'تاون هاوس فاخر بحديقة أمامية في مجموعة فيلات مدينتي',
                'description' => 'تاون هاوس في أرقى مراحل فيلات مدينتي بمساحة 260 متراً، 4 غرف نوم منها غرفة ماستر بدريسنج، ممشى أخضر هادئ، جراج خاص، متاح لإسكان العائلات والشركات لمدد سنوية.',
                'category' => 'villas',
                'property_type' => PropertyType::Villa,
                'finishing' => FinishingType::SuperLux,
                'city' => 'القاهرة',
                'area' => 'مدينتي',
                'address' => 'منطقة الفيلات VG2، مدينتي، القاهرة',
                'lat' => 30.0888000,
                'lng' => 31.6443000,
                'price' => 54000.00,
                'weekly_price' => null,
                'price_unit' => 'monthly',
                'bedrooms' => 4,
                'bathrooms' => 3,
                'area_sqm' => 260,
                'furnished' => false,
                'min_months' => 12,
                'pets' => true,
                'parking' => true,
                'direct_owner' => false,
                'b2b' => true,
                'expats' => false,
                'students' => false,
                'featured' => false,
                'floor' => 'الأرضي',
                'view' => 'حديقة',
                'amenities' => ['garden', 'security', 'parking', 'smart'],
                'images' => ['ads/unit-10.webp', 'ads/gallery-06.webp'],
            ],
            [
                'slug' => 'ej-sheraton-office-11',
                'title' => 'مكتب إداري متكامل التجهيز في شيراتون مصر الجديدة',
                'description' => 'مقر إداري مرخص بمساحة 140 متراً في مبنى إداري حديث بشيراتون هليوبوليس، مقسم بقواطيع زجاجية إلى غرفة اجتماعات ومساحة عمل مفتوحة، تكييف مركزي، شبكة فايبر وجراج سيارات.',
                'category' => 'offices',
                'property_type' => PropertyType::Office,
                'finishing' => FinishingType::SuperLux,
                'city' => 'القاهرة',
                'area' => 'شيراتون',
                'address' => 'مساكن شيراتون، مصر الجديدة، القاهرة',
                'lat' => 30.1045000,
                'lng' => 31.3752000,
                'price' => 38000.00,
                'weekly_price' => null,
                'price_unit' => 'monthly',
                'bedrooms' => 3,
                'bathrooms' => 2,
                'area_sqm' => 140,
                'furnished' => true,
                'min_months' => 12,
                'pets' => false,
                'parking' => true,
                'direct_owner' => true,
                'b2b' => true,
                'expats' => false,
                'students' => false,
                'featured' => false,
                'floor' => 'الرابع',
                'view' => 'شارع رئيسي',
                'amenities' => ['ac', 'elevator', 'parking', 'fiber', 'security', 'smart'],
                'images' => ['ads/unit-11.webp', 'ads/gallery-05.webp'],
            ],
            [
                'slug' => 'ej-shorouk-twin-12',
                'title' => 'فيلا توين هاوس بمسبح خاص وتراس في مدينة الشروق',
                'description' => 'توين هاوس مميز داخل كمبوند هادئ في مدينة الشروق على طريق السويس، يضم حمام سباحة خاص، حديقة محيطة، 4 غرف نوم، تشطيب فاخر ومكيف بالكامل مع تعاقد مباشر مع المالك.',
                'category' => 'duplexes',
                'property_type' => PropertyType::Duplex,
                'finishing' => FinishingType::FurnishedModern,
                'city' => 'القاهرة',
                'area' => 'مدينة الشروق',
                'address' => 'حي الفيلات، مدينة الشروق، القاهرة',
                'lat' => 30.1211000,
                'lng' => 31.6119000,
                'price' => 46000.00,
                'weekly_price' => 14000.00,
                'price_unit' => 'monthly',
                'bedrooms' => 4,
                'bathrooms' => 3,
                'area_sqm' => 310,
                'furnished' => true,
                'min_months' => 6,
                'pets' => true,
                'parking' => true,
                'direct_owner' => true,
                'b2b' => true,
                'expats' => false,
                'students' => false,
                'featured' => false,
                'floor' => 'الأرضي',
                'view' => 'حديقة',
                'amenities' => ['pool', 'garden', 'parking', 'security', 'ac'],
                'images' => ['ads/unit-12.webp', 'ads/gallery-02.webp'],
            ],
        ];
    }

    /**
     * Ensure git-tracked seed ad images exist on the public storage disk.
     */
    private function syncSeedAdImages(): void
    {
        $seedDir = public_path('images/seed-ads');

        if (! is_dir($seedDir)) {
            return;
        }

        $files = glob($seedDir.'/*.webp') ?: [];

        foreach ($files as $file) {
            $filename = basename($file);
            $targetPath = 'ads/'.$filename;

            if (! Storage::disk('public')->exists($targetPath)) {
                $contents = file_get_contents($file);
                if ($contents !== false) {
                    Storage::disk('public')->put($targetPath, $contents);
                }
            }
        }
    }
}
