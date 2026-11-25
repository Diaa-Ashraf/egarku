<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Support\CacheVersion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class HomeBannersAndPartnersSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Ensure storage folders exist
        $storagePartnersDir = storage_path('app/public/images/partners');
        if (! File::exists($storagePartnersDir)) {
            File::makeDirectory($storagePartnersDir, 0755, true);
        }
        $publicPartnersDir = public_path('images/partners');
        if (File::exists($publicPartnersDir)) {
            File::copyDirectory($publicPartnersDir, $storagePartnersDir);
        }

        // Copy promo-banner if exists
        $promoBannerSrc = public_path('images/promo-banner.png');
        if (File::exists($promoBannerSrc)) {
            $storageImagesDir = storage_path('app/public/images');
            File::copy($promoBannerSrc, $storageImagesDir.'/promo-banner.png');
        }

        // 2. Seed active banners for homepage_top and homepage_mid
        DB::table('banners')->whereIn('position', ['homepage_top', 'homepage_mid'])->update(['is_active' => false]);

        DB::table('banners')->insert([
            [
                'marketplace_id' => null,
                'vendor_profile_id' => null,
                'city_id' => null,
                'image' => 'images/promo-banner.png',
                'link' => '/m/real-estate',
                'position' => 'homepage_top',
                'price' => 500.00,
                'starts_at' => now()->subDays(1),
                'expires_at' => now()->addMonths(6),
                'is_active' => true,
                'impressions' => 120,
                'clicks' => 15,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'marketplace_id' => null,
                'vendor_profile_id' => null,
                'city_id' => null,
                'image' => 'images/promo-banner.png',
                'link' => '/search?is_for_expats=1',
                'position' => 'homepage_mid',
                'price' => 400.00,
                'starts_at' => now()->subDays(1),
                'expires_at' => now()->addMonths(6),
                'is_active' => true,
                'impressions' => 85,
                'clicks' => 9,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // 3. Seed Featured Partners
        $partners = [
            [
                'name' => 'EMAAR',
                'logo' => 'images/partners/emaar.svg',
                'website' => 'https://emaar.com',
                'sort_order' => 1,
            ],
            [
                'name' => 'MOUNTAIN VIEW',
                'logo' => 'images/partners/mountain-view.svg',
                'website' => 'https://mountainviewegypt.com',
                'sort_order' => 2,
            ],
            [
                'name' => 'HASSAN ALLAM',
                'logo' => 'images/partners/hassan-allam.svg',
                'website' => 'https://hassanallam.com',
                'sort_order' => 3,
            ],
            [
                'name' => 'CITY EDGE',
                'logo' => 'images/partners/city-edge.svg',
                'website' => 'https://cityedgedevelopments.com',
                'sort_order' => 4,
            ],
            [
                'name' => 'PALM HILLS',
                'logo' => 'images/partners/palm-hills.svg',
                'website' => 'https://palmhillsdevelopments.com',
                'sort_order' => 5,
            ],
            [
                'name' => 'OUD الشرقيون',
                'logo' => 'images/partners/oud.svg',
                'website' => 'https://oud-egypt.com',
                'sort_order' => 6,
            ],
            [
                'name' => 'معمار المرشدى',
                'logo' => 'images/partners/marshady.svg',
                'website' => 'https://morshedy.com',
                'sort_order' => 7,
            ],
            [
                'name' => 'SODIC',
                'logo' => 'images/partners/sodic.svg',
                'website' => 'https://sodic.com',
                'sort_order' => 8,
            ],
        ];

        $vendorIds = DB::table('vendor_profiles')
            ->join('ads', 'ads.vendor_profile_id', '=', 'vendor_profiles.id')
            ->where('ads.status', 'active')
            ->whereNull('ads.deleted_at')
            ->distinct()
            ->orderBy('vendor_profiles.id')
            ->pluck('vendor_profiles.id')
            ->values()
            ->all();

        foreach ($partners as $idx => $p) {
            $linkedVendorId = $vendorIds !== [] ? $vendorIds[$idx % count($vendorIds)] : null;

            DB::table('featured_partners')->updateOrInsert(
                ['name' => $p['name']],
                [
                    'marketplace_id' => null,
                    'vendor_profile_id' => $linkedVendorId,
                    'logo' => $p['logo'],
                    'website' => $p['website'],
                    'price' => 1000.00,
                    'starts_at' => now()->subDays(10),
                    'expires_at' => now()->addYear(),
                    'is_active' => true,
                    'sort_order' => $p['sort_order'],
                    'updated_at' => now(),
                ]
            );
        }

        CacheVersion::bump('home', 'banners', 'vendors');
        CacheVersion::resetLocal();
    }
}
