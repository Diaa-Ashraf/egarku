<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\PlanTargetAudience;
use App\Models\Plan;
use Illuminate\Database\Seeder;

class BusinessPlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'slug' => 'owner_direct',
                'name' => 'باقة المالك المباشر',
                'target_audience' => PlanTargetAudience::Owner->value,
                'price' => 299.00,
                'duration_days' => 30,
                'ad_limit' => 5,
                'featured_limit' => 1,
                'has_banner' => false,
                'has_analytics' => true,
                'has_support' => false,
                'includes_verified_badge' => true,
                'includes_owner_badge' => true,
                'matching_leads_limit' => 10,
                'has_single_player_pro' => true,
                'marketing_boost_credits' => 1,
                'priority_matching_boost' => 10,
                'features_json' => [
                    'شارة مالك وليس وسيط بعد إثبات الملكية',
                    'وضع اللاعب الفردي Pro مع رابط مشاركة احترافي',
                    '10 طلبات مستأجرين مطابقين لوحدتك شهرياً',
                    'إعلان واحد مميز شهرياً',
                ],
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'slug' => 'verified_pro',
                'name' => 'باقة المعلن الموثق',
                'target_audience' => PlanTargetAudience::Broker->value,
                'price' => 799.00,
                'duration_days' => 30,
                'ad_limit' => 25,
                'featured_limit' => 5,
                'has_banner' => false,
                'has_analytics' => true,
                'has_support' => true,
                'includes_verified_badge' => true,
                'includes_owner_badge' => false,
                'matching_leads_limit' => 30,
                'has_single_player_pro' => true,
                'marketing_boost_credits' => 3,
                'priority_matching_boost' => 20,
                'features_json' => [
                    'توثيق رسمي لحساب المعلن',
                    'حتى 25 إعلان نشط و5 إعلانات مميزة',
                    '30 طلب مستأجر مطابق شهرياً',
                    'مساعد الذكاء الاصطناعي وتحليلات الأداء التفصيلية',
                ],
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'slug' => 'enterprise_agency',
                'name' => 'باقة الشركات والمكاتب',
                'target_audience' => PlanTargetAudience::Company->value,
                'price' => 1999.00,
                'duration_days' => 30,
                'ad_limit' => -1,
                'featured_limit' => 15,
                'has_banner' => true,
                'has_analytics' => true,
                'has_support' => true,
                'includes_verified_badge' => true,
                'includes_owner_badge' => false,
                'matching_leads_limit' => -1,
                'has_single_player_pro' => true,
                'marketing_boost_credits' => 10,
                'priority_matching_boost' => 35,
                'features_json' => [
                    'إعلانات غير محدودة و15 إعلاناً مميزاً',
                    'ظهور في الشركاء المميزين والبانرات الإعلانية',
                    'أولوية في طلبات سكن الشركات (B2B)',
                    'دعم فني مخصص وطلبات مطابقة مفتوحة',
                ],
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'slug' => 'room_host',
                'name' => 'باقة مستضيف الغرف',
                'target_audience' => PlanTargetAudience::RoomHost->value,
                'price' => 199.00,
                'duration_days' => 30,
                'ad_limit' => 5,
                'featured_limit' => 1,
                'has_banner' => false,
                'has_analytics' => false,
                'has_support' => false,
                'includes_verified_badge' => true,
                'includes_owner_badge' => false,
                'matching_leads_limit' => 15,
                'has_single_player_pro' => true,
                'marketing_boost_credits' => 1,
                'priority_matching_boost' => 15,
                'features_json' => [
                    'عرض غرف مشتركة أو خاصة بضمان المنصة',
                    'محرك حساب التوافق مع المتقدمين قبل المعاينة',
                    'الاطلاع على ملف الثقة ودرجة Credit Score للمتقدم',
                    'عقد إلكتروني منظم وحماية للمدفوعات',
                ],
                'is_active' => true,
                'sort_order' => 4,
            ],
        ];

        foreach ($plans as $planData) {
            Plan::updateOrCreate(
                ['slug' => $planData['slug']],
                $planData
            );
        }
    }
}
