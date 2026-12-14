<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\FeatureFlagStatus;
use App\Models\FeatureFlag;
use Illuminate\Database\Seeder;

class FeatureFlagSeeder extends Seeder
{
    public function run(): void
    {
        $flags = [
            // Phase 1 — Active immediately
            [
                'key' => 'room_rental',
                'name_ar' => 'سوق إيجار بالغرفة',
                'description_ar' => 'إتاحة تأجير الغرف المشتركة والخاصة عبر المنصة مع حساب توافق المستأجرين ومجاني بالكامل (0% عمولة) في المرحلة الأولى.',
                'phase' => 1,
                'status' => FeatureFlagStatus::Live->value,
                'config' => ['platform_fee_pct' => 0],
                'activated_at' => now(),
            ],
            [
                'key' => 'credit_score',
                'name_ar' => 'التقييم الائتماني للإيجار Credit Score',
                'description_ar' => 'بناء سجل ثقة للمستأجر والمالك (300 إلى 850) مع امتيازات وخصومات وتقسيط التأمين للمتميزين.',
                'phase' => 1,
                'status' => FeatureFlagStatus::Live->value,
                'config' => ['min_score' => 300, 'max_score' => 850, 'default_score' => 600],
                'activated_at' => now(),
            ],
            [
                'key' => 'b2b_housing',
                'name_ar' => 'سكن الشركات الأسبوعي والشهري B2B',
                'description_ar' => 'حلول سكن موظفي الشركات وفرق المشاريع بنظام أسبوعي أو 3 إلى 12 شهر مع فاتورة ضريبية شهرية موحدة.',
                'phase' => 2,
                'status' => FeatureFlagStatus::Waitlist->value,
                'config' => ['default_payment_terms_days' => 15],
                'activated_at' => null,
            ],
            [
                'key' => 'electronic_contracts',
                'name_ar' => 'العقود الإلكترونية والتوقيع الموثق',
                'description_ar' => 'إصدار وتوقيع عقود الإيجار إلكترونياً مع جدول الدفعات الشهرية وحفظ نسخة موثقة للطرفين.',
                'phase' => 2,
                'status' => FeatureFlagStatus::Waitlist->value,
                'config' => [],
                'activated_at' => null,
            ],
            [
                'key' => 'smart_matching',
                'name_ar' => 'محرك التطابق الذكي والتنبيهات الفورية',
                'description_ar' => 'مطابقة ثنائية بين تفضيلات المستأجرين والوحدات المناسبة مع تنبيه فوري عند نزول عقار مطابق.',
                'phase' => 1,
                'status' => FeatureFlagStatus::Live->value,
                'config' => ['default_min_score' => 75, 'top_matches_limit' => 10],
                'activated_at' => now(),
            ],
            [
                'key' => 'single_player_mode',
                'name_ar' => 'وضع اللاعب الفردي للمالك',
                'description_ar' => 'أدوات تنظيم وإدارة للمالك تشمل رابط إعلان احترافي للمشاركة وتحليلات المصادر وحالة التوفر.',
                'phase' => 1,
                'status' => FeatureFlagStatus::Live->value,
                'config' => [],
                'activated_at' => now(),
            ],
            [
                'key' => 'vacant_marketing',
                'name_ar' => 'باقة تسويق وتأجير الوحدة الفاضية',
                'description_ar' => 'باقات تسويق احترافية للوحدات الفاضية لرفع سرعة التأجير وجودة المتقدمين.',
                'phase' => 1,
                'status' => FeatureFlagStatus::Live->value,
                'config' => [],
                'activated_at' => now(),
            ],

            // Phase 2 — Prepared & gated behind Feature Flags (default waitlist)
            [
                'key' => 'guaranteed_rent',
                'name_ar' => 'تأجير مضمون: إيجارك بيوصل كل شهر',
                'description_ar' => 'تضمن المنصة للمالك دخلاً شهرياً ثابتاً (90–95% من القيمة السوقية) وتدير المستأجر والتحصيل.',
                'phase' => 2,
                'status' => FeatureFlagStatus::Waitlist->value,
                'config' => [
                    'guarantee_pct_min' => 90,
                    'guarantee_pct_max' => 95,
                    'management_fee_pct_min' => 8,
                    'management_fee_pct_max' => 12,
                ],
                'activated_at' => null,
            ],
            [
                'key' => 'lease_transfer',
                'name_ar' => 'خلاص من العقد: نقل عقد الإيجار',
                'description_ar' => 'تمكين المستأجر من نقل باقي مدة العقد لمستأجر بديل مع توثيق التسليم وتحويل التأمين.',
                'phase' => 2,
                'status' => FeatureFlagStatus::Waitlist->value,
                'config' => [
                    'seller_fixed_fee_min' => 500,
                    'seller_fixed_fee_max' => 2000,
                    'seller_commission_pct_min' => 5,
                    'seller_commission_pct_max' => 10,
                ],
                'activated_at' => null,
            ],
            [
                'key' => 'rent_in_7_days',
                'name_ar' => 'شقتك بتتأجر في 7 أيام',
                'description_ar' => 'خدمة تسويق ومعاينات مفلترة بضمان إتمام التأجير خلال 7 أيام مقابل رسوم نجاح أو باقة سريعة.',
                'phase' => 2,
                'status' => FeatureFlagStatus::Waitlist->value,
                'config' => [
                    'sla_days' => 7,
                    'success_fee_pct_min' => 50,
                    'success_fee_pct_max' => 100,
                ],
                'activated_at' => null,
            ],
            [
                'key' => 'deposit_escrow',
                'name_ar' => 'حماية التأمين: التأمين بيرجع لك',
                'description_ar' => 'حفظ مبلغ التأمين لدى المنصة كطرف محايد مع تقارير استلام وتسليم مصورة وحسم النزاعات.',
                'phase' => 2,
                'status' => FeatureFlagStatus::Waitlist->value,
                'config' => [
                    'protection_fee_pct_min' => 1,
                    'protection_fee_pct_max' => 3,
                ],
                'activated_at' => null,
            ],
            [
                'key' => 'managed_furnished',
                'name_ar' => 'تأجير مفروش مُدار: سلّمنا الشقة',
                'description_ar' => 'إدارة تشغيلية متكاملة للوحدات المفروشة تشمل التسعير والحجوزات والتنظيف والصيانة وتقارير الدخل.',
                'phase' => 2,
                'status' => FeatureFlagStatus::Waitlist->value,
                'config' => [
                    'commission_pct_min' => 15,
                    'commission_pct_max' => 25,
                ],
                'activated_at' => null,
            ],
        ];

        foreach ($flags as $flag) {
            FeatureFlag::updateOrCreate(
                ['key' => $flag['key']],
                $flag
            );
        }
    }
}
