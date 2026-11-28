<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Amenity;
use App\Models\Category;
use App\Models\Marketplace;
use App\Models\MarketplaceField;
use App\Models\Setting;
use App\Support\CacheVersion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Production-safe, idempotent seeder that ensures the Real Estate marketplace,
 * its categories, dynamic filter fields, amenities, and public site settings exist
 * without deleting or modifying any live user or listing records.
 */
class RealEstateMarketplaceSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $marketplace = Marketplace::withoutEvents(function (): Marketplace {
                return Marketplace::query()->updateOrCreate(
                    ['slug' => 'real-estate'],
                    [
                        'name' => 'عقارات سكنية وتجارية',
                        'is_active' => true,
                        'sort_order' => 1,
                    ]
                );
            });

            $this->seedCategories($marketplace->id);
            $this->seedFields($marketplace->id);
            $this->seedAmenities($marketplace->id);
            $this->seedSiteSettings();
        });

        CacheVersion::bump('home', 'marketplace', 'ads', 'search', 'settings');
        CacheVersion::resetLocal();
    }

    private function seedCategories(int $marketplaceId): void
    {
        $categories = [
            'apartments' => 'شقق سكنية',
            'studios' => 'استوديو ومفروش',
            'villas' => 'فيلات وتوين هاوس',
            'duplexes' => 'دوبلكس وبنتهاوس',
            'chalets' => 'شاليهات ومصايف',
            'expats' => 'سكن مغتربين وطلبة',
            'rooms' => 'غرف وأسرّة مستقلة',
            'offices' => 'مكاتب إدارية',
            'commercial' => 'محلات ومعارض تجارية',
        ];

        $order = 1;
        foreach ($categories as $slug => $name) {
            Category::query()->updateOrCreate(
                [
                    'marketplace_id' => $marketplaceId,
                    'slug' => $slug,
                ],
                [
                    'parent_id' => null,
                    'name' => $name,
                    'sort_order' => $order++,
                ]
            );
        }
    }

    private function seedFields(int $marketplaceId): void
    {
        $fields = [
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
                'key' => 'rooms_count',
                'name' => 'عدد الغرف',
                'type' => 'select',
                'options' => ['استوديو', '1 غرفة', '2 غرفة', '3 غرف', '4 غرف', '5 غرف فأكثر'],
                'is_required' => false,
                'is_filterable' => true,
                'sort_order' => 2,
            ],
            [
                'key' => 'bathrooms_count',
                'name' => 'عدد الحمامات',
                'type' => 'select',
                'options' => ['1', '2', '3', '4 فأكثر'],
                'is_required' => false,
                'is_filterable' => true,
                'sort_order' => 3,
            ],
            [
                'key' => 'area_sqm',
                'name' => 'المساحة بالمتر المربع',
                'type' => 'number',
                'options' => null,
                'is_required' => false,
                'is_filterable' => true,
                'sort_order' => 4,
            ],
            [
                'key' => 'finishing',
                'name' => 'مستوى التشطيب',
                'type' => 'select',
                'options' => ['سوبر لوكس', 'لوكس', 'ألترا لوكس', 'نصف تشطيب', 'تشطيب فندقي'],
                'is_required' => false,
                'is_filterable' => true,
                'sort_order' => 5,
            ],
            [
                'key' => 'furnishing',
                'name' => 'حالة الفرش',
                'type' => 'select',
                'options' => ['مفروش بالكامل', 'نصف مفروش', 'بدون فرش (على المفتاح)'],
                'is_required' => false,
                'is_filterable' => true,
                'sort_order' => 6,
            ],
            [
                'key' => 'contract_term',
                'name' => 'مدة العقد المتاحة',
                'type' => 'select',
                'options' => ['إيجار يومي', 'إيجار شهري', 'إيجار سنوي', 'عقد طويل الأجل (سنتين+)'],
                'is_required' => false,
                'is_filterable' => true,
                'sort_order' => 7,
            ],
            [
                'key' => 'deposit_months',
                'name' => 'عدد شهور التأمين',
                'type' => 'select',
                'options' => ['بدون تأمين', 'شهر واحد', 'شهران', 'حسب الاتفاق'],
                'is_required' => false,
                'is_filterable' => false,
                'sort_order' => 8,
            ],
            [
                'key' => 'view_type',
                'name' => 'الإطلالة',
                'type' => 'select',
                'options' => ['شارع رئيسي', 'حديقة / لاندسكيب', 'إطلالة مفتوحة', 'واجهة بحرية / نيل'],
                'is_required' => false,
                'is_filterable' => true,
                'sort_order' => 9,
            ],
            [
                'key' => 'building_age',
                'name' => 'عمر المبنى / سنة التسليم',
                'type' => 'select',
                'options' => ['بناء حديث (أول سكن)', 'أقل من 5 سنوات', 'من 5 إلى 15 سنة', 'أكثر من 15 سنة'],
                'is_required' => false,
                'is_filterable' => false,
                'sort_order' => 10,
            ],
        ];

        foreach ($fields as $field) {
            MarketplaceField::query()->updateOrCreate(
                [
                    'marketplace_id' => $marketplaceId,
                    'key' => $field['key'],
                ],
                [
                    'name' => $field['name'],
                    'type' => $field['type'],
                    'options' => $field['options'],
                    'is_required' => $field['is_required'],
                    'is_filterable' => $field['is_filterable'],
                    'sort_order' => $field['sort_order'],
                ]
            );
        }
    }

    private function seedAmenities(int $marketplaceId): void
    {
        $amenities = [
            'تكييف مركزي',
            'أمن وحراسة 24 ساعة',
            'جراج خاص',
            'مصعد',
            'إنترنت فايبر',
            'حديقة خاصة',
            'مسبح',
            'إطلالة مميزة',
            'قريب من المترو والمواصلات',
            'نظام تحكم ذكي',
            'غاز طبيعي',
            'عداد كهرباء ومياه مستقل',
            'بلكونة / تراس',
            'أجهزة كهربائية كاملة',
            'انتركم وكاميرات مراقبة',
            'مسموح بالحيوانات الأليفة',
            'مطبخ مجهز',
            'غرفة خادمة',
        ];

        foreach ($amenities as $name) {
            Amenity::query()->firstOrCreate(
                [
                    'marketplace_id' => $marketplaceId,
                    'name' => $name,
                ],
                [
                    'icon' => null,
                ]
            );
        }
    }

    private function seedSiteSettings(): void
    {
        $defaults = [
            'site_tagline' => 'منصة متخصصة في الإيجارات فقط: عقارات، سكن للمغتربين، غرف بضمان، وسكن شركات.',
            'address' => 'القاهرة، مصر',
            'contact_phone' => '',
            'contact_email' => 'info@ejarku.com',
        ];

        foreach ($defaults as $key => $value) {
            Setting::query()->firstOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => 'general']
            );
        }
    }
}
