import React, { useMemo } from 'react';
import { Link } from 'react-router-dom';
import { motion, useReducedMotion } from 'motion/react';
import {
    ArrowLeft,
    BadgeCheck,
    BedDouble,
    Building2,
    Camera,
    CheckCircle2,
    MapPin,
    PlusCircle,
    Scale,
    ShieldCheck,
    Sparkles,
    TrendingUp,
} from 'lucide-react';
import AdCard from '../ui/AdCard';

function normalizeMonthlyPrice(price, priceUnit) {
    const numeric = Number(price || 0);
    if (!Number.isFinite(numeric) || numeric <= 0) {
        return 0;
    }

    switch (priceUnit) {
        case 'daily':
            return numeric * 30;
        case 'weekly':
            return numeric * 4;
        case 'yearly':
            return numeric / 12;
        default:
            return numeric;
    }
}

export function SmartToolsShowcaseSection() {
    const reduceMotion = useReducedMotion();

    const secondaryTools = [
        {
            id: 'inspections',
            to: '/inspections',
            icon: Camera,
            badge: 'حماية للطرفين',
            title: 'محضر الاستلام بالصور والفيديو',
            description:
                'وثّق حالة الشقة والمرافق بالصور والفيديو قبل الاستلام لتجنب أي خلاف على مبلغ التأمين عند المغادرة.',
            cta: 'إنشاء أو استعراض المحاضر',
        },
        {
            id: 'old-rent',
            to: '/old-rent',
            icon: Scale,
            badge: 'تسعير واقعي',
            title: 'مسار الإيجار القديم وحاسبة السعر العادل',
            description:
                'احسب القيمة الإيجارية الحقيقية لمنطقتك وقارن بين البدائل المتاحة مباشرة من المالك بدون وسطاء.',
            cta: 'افتح حاسبة الأسعار والبدائل',
        },
        {
            id: 'rooms',
            to: '/rooms',
            icon: BedDouble,
            badge: 'بدون عمولة منصة',
            title: 'إيجار بالغرفة للطلبة والمغتربين',
            description:
                'تصفح غرفاً مستقلة ومشتركة بضمان المنصة ومواصفات واضحة للإنترنت والمرافق وعقد إلكتروني.',
            cta: 'استكشف الغرف المتاحة',
        },
    ];

    return (
        <section className="w-full px-4 py-10 sm:px-6 lg:px-8 2xl:px-10">
            <div className="flex flex-col items-start justify-between gap-3 border-b border-[#E5E7EB] pb-4 sm:flex-row sm:items-end">
                <div>
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-[#FAF8F2] px-3 py-1 text-[11px] font-extrabold text-[#C9731C]">
                        <Sparkles className="h-3.5 w-3.5" />
                        <span>منظومة إيجار ذكية متكاملة</span>
                    </span>
                    <h2 className="mt-2 text-2xl font-black text-[#19326A] sm:text-3xl">
                        أدوات <span className="text-[#E68A2E]">إيجاركو</span> الذكية
                    </h2>
                    <p className="mt-1 text-xs font-semibold text-zinc-500 sm:text-sm">
                        حلول عملية تسهل اختيار الوحدة، توثق الاستلام، وتحسب السعر الحقيقي في السوق
                    </p>
                </div>
            </div>

            <div className="mt-6 grid grid-cols-1 gap-5 lg:grid-cols-12">
                {/* Flagship Start Card: Smart Matching */}
                <motion.div
                    initial={reduceMotion ? false : { opacity: 0, y: 14 }}
                    whileInView={{ opacity: 1, y: 0 }}
                    viewport={{ once: true, amount: 0.15 }}
                    transition={
                        reduceMotion ? { duration: 0 } : { duration: 0.32, ease: [0.22, 1, 0.36, 1] }
                    }
                    className="flex flex-col justify-between rounded-3xl bg-gradient-to-br from-[#19326A] to-[#122550] p-6 text-start text-white shadow-lg sm:p-8 lg:col-span-5"
                >
                    <div>
                        <span className="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[11px] font-extrabold text-[#F5B056]">
                            <Sparkles className="h-3.5 w-3.5" />
                            <span>تطابق لحظي بالعربي</span>
                        </span>
                        <h3 className="mt-4 text-2xl font-black text-white sm:text-[26px]">
                            التطابق الذكي والتنبيهات الفورية
                        </h3>
                        <p className="mt-2.5 text-xs leading-relaxed text-white/80 sm:text-sm">
                            بدل ما تلف وسط مئات الإعلانات، اكتب ميزانيتك ومنطقتك بالعربي والمنصة ترتبلك أعلى الوحدات تطابقاً وتبعتلك إشعار أول ما تنزل شقة تناسبك.
                        </p>

                        <ul className="mt-5 space-y-2.5 text-xs font-bold text-white/90">
                            <li className="flex items-center gap-2">
                                <CheckCircle2 className="h-4 w-4 shrink-0 text-[#F5B056]" />
                                <span>ترتيب تلقائي حسب نسبة التطابق مع طلبك</span>
                            </li>
                            <li className="flex items-center gap-2">
                                <CheckCircle2 className="h-4 w-4 shrink-0 text-[#F5B056]" />
                                <span>تصفية تلقائية للوحدات فوق الميزانية</span>
                            </li>
                            <li className="flex items-center gap-2">
                                <CheckCircle2 className="h-4 w-4 shrink-0 text-[#F5B056]" />
                                <span>دعوات معاينة مباشرة من الملاك الجادين</span>
                            </li>
                        </ul>
                    </div>

                    <div className="mt-7">
                        <Link
                            to="/matching"
                            className="inline-flex items-center gap-2 rounded-xl bg-[#C9731C] px-5 py-3 text-xs font-extrabold text-white shadow-md transition hover:bg-[#b56315] sm:text-sm"
                        >
                            <span>ابدأ التطابق الذكي الآن</span>
                            <ArrowLeft className="h-4 w-4" />
                        </Link>
                    </div>
                </motion.div>

                {/* End Architectural Stack: 3 Practical PropTech Tools */}
                <div className="flex flex-col justify-between gap-4 lg:col-span-7">
                    {secondaryTools.map((tool, index) => {
                        const Icon = tool.icon;
                        return (
                            <motion.div
                                key={tool.id}
                                initial={reduceMotion ? false : { opacity: 0, y: 14 }}
                                whileInView={{ opacity: 1, y: 0 }}
                                viewport={{ once: true, amount: 0.15 }}
                                transition={
                                    reduceMotion
                                        ? { duration: 0 }
                                        : {
                                              duration: 0.3,
                                              delay: index * 0.05,
                                              ease: [0.22, 1, 0.36, 1],
                                          }
                                }
                            >
                                <Link
                                    to={tool.to}
                                    className="group flex flex-col justify-between gap-4 rounded-2xl border border-[#E5E7EB] bg-white p-5 text-start shadow-xs transition-[transform,border-color,box-shadow] duration-200 hover:-translate-y-0.5 hover:border-[#19326A]/35 hover:shadow-md sm:flex-row sm:items-center"
                                >
                                    <div className="flex items-start gap-4">
                                        <span className="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[#EEF2FA] text-[#19326A] transition-colors group-hover:bg-[#19326A] group-hover:text-white">
                                            <Icon className="h-5 w-5" />
                                        </span>
                                        <div className="min-w-0">
                                            <span className="inline-block text-[11px] font-extrabold text-[#C9731C]">
                                                {tool.badge}
                                            </span>
                                            <h3 className="mt-0.5 text-base font-black text-[#19326A] sm:text-lg">
                                                {tool.title}
                                            </h3>
                                            <p className="mt-1 text-xs leading-relaxed text-zinc-600">
                                                {tool.description}
                                            </p>
                                        </div>
                                    </div>

                                    <span className="inline-flex shrink-0 items-center gap-1.5 self-end rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] px-3.5 py-2 text-xs font-extrabold text-[#19326A] transition group-hover:border-[#19326A] group-hover:bg-[#19326A] group-hover:text-white sm:self-center">
                                        <span>{tool.cta}</span>
                                        <ArrowLeft className="h-3.5 w-3.5 transition-transform group-hover:-translate-x-0.5" />
                                    </span>
                                </Link>
                            </motion.div>
                        );
                    })}
                </div>
            </div>
        </section>
    );
}

export function DirectOwnerSpotlightSection({ ads = [] }) {
    if (!Array.isArray(ads) || ads.length === 0) {
        return null;
    }

    const visibleAds = ads.slice(0, 4);

    return (
        <section className="border-y border-[#E5E7EB] bg-[#FAF8F2] py-10">
            <div className="w-full px-4 sm:px-6 lg:px-8 2xl:px-10">
                <div className="flex flex-col items-start justify-between gap-3 border-b border-[#E5E7EB] pb-4 sm:flex-row sm:items-end">
                    <div>
                        <span className="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 text-[11px] font-extrabold text-[#0F766E] shadow-2xs">
                            <ShieldCheck className="h-3.5 w-3.5" />
                            <span>توثيق ملكية بدون عمولة سمسرة</span>
                        </span>
                        <h2 className="mt-2 text-2xl font-black text-[#19326A] sm:text-3xl">
                            وحدات من <span className="text-[#E68A2E]">المالك المباشر</span>
                        </h2>
                        <p className="mt-1 text-xs font-semibold text-zinc-600 sm:text-sm">
                            تواصل مباشرة مع ملاك موثقين لوحداتهم ووفّر مصاريف السمسرة
                        </p>
                    </div>

                    <Link
                        to="/search?direct_owner_only=1"
                        className="inline-flex items-center gap-1.5 text-xs font-extrabold text-[#19326A] transition hover:text-[#C9731C] sm:text-sm"
                    >
                        <span>عرض كل وحدات المالك المباشر</span>
                        <ArrowLeft className="h-4 w-4" />
                    </Link>
                </div>

                <div className="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    {visibleAds.map((ad, idx) => (
                        <AdCard key={ad.id} ad={ad} index={idx} />
                    ))}
                </div>
            </div>
        </section>
    );
}

export function RentPricePulseSection({ ads = [], topCities = [] }) {
    const reduceMotion = useReducedMotion();

    const pulseItems = useMemo(() => {
        if (!Array.isArray(ads) || ads.length === 0) {
            return [];
        }

        const cityIdByName = new Map();
        if (Array.isArray(topCities)) {
            topCities.forEach((city) => {
                if (city?.name && city?.id) {
                    cityIdByName.set(String(city.name).trim(), city.id);
                }
            });
        }

        const buckets = new Map();

        ads.forEach((ad) => {
            if (!ad) return;
            const monthly = normalizeMonthlyPrice(ad.price, ad.price_unit);
            if (monthly <= 0) return;

            const areaName = ad.area_name ? String(ad.area_name).trim() : '';
            const cityName = ad.city_name ? String(ad.city_name).trim() : '';
            const label = areaName || cityName;
            if (!label) return;

            const key = `${areaName}|${cityName}`;
            const existing = buckets.get(key);
            const resolvedCityId =
                ad.city_id || (cityName ? cityIdByName.get(cityName) : null) || null;

            if (!existing) {
                buckets.set(key, {
                    key,
                    title: label,
                    subtitle: areaName && cityName && areaName !== cityName ? cityName : 'سوق نشط',
                    sum: monthly,
                    min: monthly,
                    max: monthly,
                    count: 1,
                    to: areaName
                        ? `/search?q=${encodeURIComponent(areaName)}`
                        : resolvedCityId
                          ? `/search?city_id=${resolvedCityId}`
                          : `/search?q=${encodeURIComponent(cityName)}`,
                });
            } else {
                existing.sum += monthly;
                existing.min = Math.min(existing.min, monthly);
                existing.max = Math.max(existing.max, monthly);
                existing.count += 1;
            }
        });

        return Array.from(buckets.values())
            .map((b) => ({
                ...b,
                avg: Math.round(b.sum / b.count),
                minRounded: Math.round(b.min),
                maxRounded: Math.round(b.max),
            }))
            .sort((a, b) => b.count - a.count || b.avg - a.avg)
            .slice(0, 4);
    }, [ads, topCities]);

    if (pulseItems.length === 0) {
        return null;
    }

    return (
        <section className="w-full px-4 py-10 sm:px-6 lg:px-8 2xl:px-10">
            <div className="flex flex-col items-start justify-between gap-3 border-b border-[#E5E7EB] pb-4 sm:flex-row sm:items-end">
                <div>
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-[#EEF2FA] px-3 py-1 text-[11px] font-extrabold text-[#19326A]">
                        <TrendingUp className="h-3.5 w-3.5 text-[#E68A2E]" />
                        <span>مرجع أسعار من السوق الفعلي</span>
                    </span>
                    <h2 className="mt-2 text-2xl font-black text-[#19326A] sm:text-3xl">
                        مؤشر متوسط <span className="text-[#E68A2E]">أسعار الإيجار</span>
                    </h2>
                    <p className="mt-1 text-xs font-semibold text-zinc-500 sm:text-sm">
                        متوسطات شهرية محسوبة من الوحدات النشطة حالياً على إيجاركو
                    </p>
                </div>

                <Link
                    to="/old-rent"
                    className="inline-flex items-center gap-1.5 text-xs font-extrabold text-[#19326A] transition hover:text-[#C9731C] sm:text-sm"
                >
                    <span>افتح حاسبة السعر العادل</span>
                    <ArrowLeft className="h-4 w-4" />
                </Link>
            </div>

            <div className="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {pulseItems.map((item, idx) => (
                    <motion.div
                        key={item.key}
                        initial={reduceMotion ? false : { opacity: 0, y: 12 }}
                        whileInView={{ opacity: 1, y: 0 }}
                        viewport={{ once: true, amount: 0.15 }}
                        transition={
                            reduceMotion
                                ? { duration: 0 }
                                : { duration: 0.28, delay: idx * 0.04, ease: [0.22, 1, 0.36, 1] }
                        }
                    >
                        <Link
                            to={item.to}
                            className="group flex h-full flex-col justify-between rounded-2xl border border-[#E5E7EB] bg-white p-5 text-start shadow-xs transition-[transform,border-color,box-shadow] duration-200 hover:-translate-y-0.5 hover:border-[#19326A]/40 hover:shadow-md"
                        >
                            <div>
                                <div className="flex items-start justify-between gap-2">
                                    <div className="min-w-0">
                                        <div className="flex items-center gap-1.5 text-xs font-bold text-zinc-500">
                                            <MapPin className="h-3.5 w-3.5 shrink-0 text-[#E68A2E]" />
                                            <span className="truncate">{item.subtitle}</span>
                                        </div>
                                        <h3 className="mt-1 truncate text-lg font-black text-[#19326A]">
                                            {item.title}
                                        </h3>
                                    </div>
                                    <span className="shrink-0 rounded-full bg-[#FAF8F2] px-2.5 py-1 text-[11px] font-extrabold text-[#C9731C] tabular-nums">
                                        {item.count.toLocaleString('en-US')} وحدة
                                    </span>
                                </div>

                                <div className="mt-4 border-t border-zinc-100 pt-3">
                                    <div className="text-[11px] font-bold text-zinc-500">
                                        المتوسط الشهري التقديري
                                    </div>
                                    <div className="mt-0.5 flex items-baseline gap-1.5 font-black text-[#19326A] tabular-nums">
                                        <span className="text-2xl">
                                            {item.avg.toLocaleString('en-US')}
                                        </span>
                                        <span className="text-xs font-bold text-zinc-500">
                                            ج.م / شهر
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div className="mt-4 flex items-center justify-between gap-2 text-[11px] font-bold text-zinc-500 tabular-nums">
                                <span>
                                    النطاق: {item.minRounded.toLocaleString('en-US')} -{' '}
                                    {item.maxRounded.toLocaleString('en-US')} ج.م
                                </span>
                                <span className="inline-flex items-center gap-1 font-extrabold text-[#19326A] transition-colors group-hover:text-[#C9731C]">
                                    <span>تصفح</span>
                                    <ArrowLeft className="h-3.5 w-3.5 transition-transform group-hover:-translate-x-0.5" />
                                </span>
                            </div>
                        </Link>
                    </motion.div>
                ))}
            </div>
        </section>
    );
}

export function DualConversionCtaSection({ user = null }) {
    const landlordTarget = user ? '/dashboard?tab=create' : '/register?type=vendor';

    return (
        <section className="w-full px-4 pb-12 pt-4 sm:px-6 lg:px-8 2xl:px-10">
            <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                {/* Landlord Value Card */}
                <div className="flex flex-col justify-between rounded-3xl border border-[#E5E7EB] bg-[#FAF8F2] p-6 text-start shadow-xs sm:p-8">
                    <div>
                        <span className="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 text-[11px] font-extrabold text-[#19326A] shadow-2xs">
                            <Building2 className="h-3.5 w-3.5 text-[#C9731C]" />
                            <span>للملاك والشركات والمطورين</span>
                        </span>
                        <h2 className="mt-3 text-2xl font-black text-[#19326A] sm:text-[28px]">
                            عندك وحدة عايز تأجرها أسرع؟
                        </h2>
                        <p className="mt-2 text-xs leading-relaxed text-zinc-600 sm:text-sm">
                            انشر وحدتك في دقائق واستفد من أدوات مخصصة لمضاعفة الاستفسارات الجادة بدون تشتيت.
                        </p>

                        <ul className="mt-5 space-y-2.5 text-xs font-bold text-[#19326A]">
                            <li className="flex items-center gap-2">
                                <BadgeCheck className="h-4 w-4 shrink-0 text-[#0F766E]" />
                                <span>شارة مالك مباشر موثق لرفع ثقة المستأجرين</span>
                            </li>
                            <li className="flex items-center gap-2">
                                <CheckCircle2 className="h-4 w-4 shrink-0 text-[#C9731C]" />
                                <span>رابط مشاركة مستقل للوحدة بدون ظهور إعلانات منافسين</span>
                            </li>
                            <li className="flex items-center gap-2">
                                <Sparkles className="h-4 w-4 shrink-0 text-[#C9731C]" />
                                <span>وصول لقائمة المستأجرين المطابقين وإرسال دعوات معاينة</span>
                            </li>
                        </ul>
                    </div>

                    <div className="mt-7 flex flex-wrap items-center gap-3">
                        <Link
                            to={landlordTarget}
                            className="inline-flex items-center gap-2 rounded-xl bg-[#19326A] px-6 py-3 text-xs font-extrabold text-white shadow-sm transition hover:bg-[#122550] sm:text-sm"
                        >
                            <PlusCircle className="h-4 w-4" />
                            <span>أضف إعلانك مجاناً</span>
                        </Link>
                    </div>
                </div>

                {/* Tenant Smart Match + Coming Soon Strip */}
                <div className="flex flex-col justify-between rounded-3xl bg-gradient-to-br from-[#19326A] to-[#122550] p-6 text-start text-white shadow-lg sm:p-8">
                    <div>
                        <span className="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[11px] font-extrabold text-[#F5B056]">
                            <Sparkles className="h-3.5 w-3.5" />
                            <span>للباحثين عن سكن أو مكتب</span>
                        </span>
                        <h2 className="mt-3 text-2xl font-black text-white sm:text-[28px]">
                            بتدور على وحدة بمواصفات محددة؟
                        </h2>
                        <p className="mt-2 text-xs leading-relaxed text-white/80 sm:text-sm">
                            سجّل طلبك مرة واحدة وخلي نظام التطابق الذكي يوصلك بالوحدات المتاحة فعلياً ويحذرك قبل ما تضيع الفرص المناسبة لميزانيتك.
                        </p>

                        <div className="mt-5 rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-xs">
                            <div className="text-[11px] font-extrabold text-[#F5B056]">
                                قريباً في المرحلة القادمة
                            </div>
                            <p className="mt-1 text-xs font-semibold text-white/85">
                                حماية مبلغ التأمين، سكن الشركات B2B، وإدارة الأملاك المتكاملة
                            </p>
                            <Link
                                to="/coming-soon"
                                className="mt-2.5 inline-flex items-center gap-1.5 text-xs font-extrabold text-white underline-offset-4 hover:text-[#F5B056] hover:underline"
                            >
                                <span>استكشف خارطة الطريق وقائمة الانتظار</span>
                                <ArrowLeft className="h-3.5 w-3.5" />
                            </Link>
                        </div>
                    </div>

                    <div className="mt-7 flex flex-wrap items-center gap-3">
                        <Link
                            to="/matching"
                            className="inline-flex items-center gap-2 rounded-xl bg-[#C9731C] px-6 py-3 text-xs font-extrabold text-white shadow-md transition hover:bg-[#b56315] sm:text-sm"
                        >
                            <span>فعّل التطابق الذكي الآن</span>
                            <ArrowLeft className="h-4 w-4" />
                        </Link>
                    </div>
                </div>
            </div>
        </section>
    );
}
