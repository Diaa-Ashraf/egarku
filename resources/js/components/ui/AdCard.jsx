import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import { motion, useReducedMotion } from 'motion/react';
import {
    Armchair,
    ArrowLeftRight,
    BadgeCheck,
    Bath,
    BedDouble,
    Building2,
    Car,
    Heart,
    MapPin,
    Maximize2,
    Phone,
    ShieldCheck,
    Sparkles,
} from 'lucide-react';
import { adsApi } from '../../api/modules/adsApi';
import { useAuth } from '../../contexts/AuthContext';

const BADGE_PALETTE = {
    'real-estate': 'bg-[#5B5CE2]',
    real_estate: 'bg-[#5B5CE2]',
    apartments: 'bg-[#5B5CE2]',
    hotels: 'bg-[#15803D]',
    cars: 'bg-[#EA580C]',
    expats: 'bg-[#6366F1]',
    student_housing: 'bg-[#6366F1]',
    projects: 'bg-[#0284C7]',
    ateliers: 'bg-[#7C3AED]',
};

export default function AdCard({ ad, index = 0, viewMode = 'grid' }) {
    const reduceMotion = useReducedMotion();
    const { user } = useAuth();
    const [saved, setSaved] = useState(Boolean(ad?.is_saved));
    const [saving, setSaving] = useState(false);

    const priceUnitLabels = {
        daily: 'يوم',
        weekly: 'أسبوع',
        monthly: 'شهر',
        yearly: 'سنة',
    };

    const imageSrc = ad?.main_image || ad?.image || '/images/placeholder-unit.jpg';
    const priceLabel = Number(ad?.price || 0).toLocaleString('ar-EG');
    const unitLabel = priceUnitLabels[ad?.price_unit] || ad?.price_unit || 'شهر';
    const isDirectOwner = Boolean(ad?.ownership_verified || ad?.is_direct_owner_verified || ad?.vendor?.is_direct_owner_verified);
    const isVerified = Boolean(ad?.vendor?.is_verified ?? ad?.is_verified ?? true);
    const ownerName = ad?.vendor?.display_name || ad?.user?.name || 'معلن إيجاركو';
    const ownerAvatar = ad?.vendor?.logo || ad?.user?.avatar;
    const categoryBadgeColor = BADGE_PALETTE[ad?.marketplace_slug] || 'bg-[#5B5CE2]';

    // Build dynamic specs list (up to 3 items)
    const specs = [];
    const isCar = ad?.marketplace_slug === 'cars' || ad?.category_slug === 'cars';

    if (isCar) {
        if (ad?.car_brand || ad?.brand) {
            specs.push({
                id: 'brand',
                icon: Car,
                label: String(ad.car_brand || ad.brand),
            });
        }
        if (ad?.model_year || ad?.year) {
            specs.push({
                id: 'year',
                icon: Sparkles,
                label: `موديل ${ad.model_year || ad.year}`,
            });
        }
        if (ad?.transmission) {
            specs.push({
                id: 'transmission',
                icon: ShieldCheck,
                label: ad.transmission === 'automatic' ? 'أوتوماتيك' : 'مانيوال',
            });
        }
    } else {
        const bedCount = Number(ad?.bedrooms_count ?? ad?.rooms_count ?? 0);
        if (bedCount > 0) {
            const isExpatOrStudent = Boolean(
                ad?.is_for_expats ||
                ad?.is_for_students ||
                ad?.property_type === 'room' ||
                ad?.marketplace_slug === 'expats' ||
                ad?.marketplace_slug === 'student_housing'
            );
            const bedUnit = isExpatOrStudent ? 'سرير' : (bedCount > 2 && bedCount <= 10 ? 'غرف' : 'غرفة');
            specs.push({
                id: 'beds',
                icon: BedDouble,
                label: `${bedCount} ${bedUnit}`,
            });
        }

        const bathCount = Number(ad?.bathrooms_count ?? 0);
        if (bathCount > 0) {
            specs.push({
                id: 'baths',
                icon: Bath,
                label: `${bathCount} حمام`,
            });
        }

        const areaNum = Number(ad?.area_sqm ?? 0);
        if (areaNum > 0) {
            specs.push({
                id: 'area',
                icon: Maximize2,
                label: `${areaNum} م²`,
            });
        }

        if (specs.length < 3 && ad?.is_furnished !== undefined && ad?.is_furnished !== null) {
            specs.push({
                id: 'furnished',
                icon: Armchair,
                label: ad.is_furnished ? 'مفروش' : 'غير مفروش',
            });
        }

        if (specs.length < 3 && ad?.property_type) {
            const propertyTypeLabels = {
                apartment: 'شقة سكنية',
                studio: 'استوديو',
                villa: 'فيلا مستقلة',
                duplex: 'دوبلكس',
                room: 'غرفة خاصة',
                chalet: 'شاليه',
                office: 'مكتب إداري',
                shop: 'محل تجاري',
            };
            const pLabel = propertyTypeLabels[ad.property_type] || ad.property_type;
            specs.push({
                id: 'property_type',
                icon: Building2,
                label: pLabel,
            });
        }
    }

    if (specs.length === 0) {
        specs.push({
            id: 'category',
            icon: Building2,
            label: ad?.marketplace_name || ad?.category_name || 'وحدة معتمدة',
        });
        specs.push({
            id: 'location',
            icon: MapPin,
            label: ad?.city_name || 'مصر',
        });
        specs.push({
            id: 'status',
            icon: ShieldCheck,
            label: 'متاح للحجز',
        });
    }

    const handleSave = async (e) => {
        e.preventDefault();
        e.stopPropagation();
        if (!user || saving) return;
        setSaving(true);
        try {
            const res = await adsApi.toggleSave(ad.id);
            setSaved(Boolean(res?.data?.saved ?? !saved));
        } catch {
            // Ignore transient error
        } finally {
            setSaving(false);
        }
    };

    if (viewMode === 'list') {
        return (
            <motion.article
                initial={reduceMotion ? false : { opacity: 0, y: 12 }}
                animate={{ opacity: 1, y: 0 }}
                transition={{ duration: 0.24, delay: Math.min(index * 0.035, 0.25), ease: [0.22, 1, 0.36, 1] }}
                className="group flex flex-col overflow-hidden rounded-2xl border border-[#E5E7EB] bg-white shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md sm:flex-row"
            >
                {/* Image Section (Fixed 288x208 on desktop, 4/3 on mobile) */}
                <div className="relative aspect-[4/3] w-full shrink-0 overflow-hidden bg-zinc-100 sm:w-72 sm:h-52 sm:min-w-[280px]">
                    <Link to={`/ads/${ad.id}`} className="relative block h-full w-full">
                        <img
                            src={imageSrc}
                            alt={ad.title}
                            loading="lazy"
                            decoding="async"
                            className="absolute inset-0 h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.04]"
                        />
                    </Link>

                    {/* Featured Ribbon */}
                    {Boolean(ad.is_featured) && (
                        <span className="absolute start-0 top-0 inline-flex items-center gap-1 rounded-ee-2xl bg-gradient-to-l from-[#F59E0B] to-[#E68A2E] px-3.5 py-1 text-[11px] font-extrabold text-white shadow">
                            <Sparkles className="h-3 w-3" />
                            مميز
                        </span>
                    )}

                    {/* Heart Button */}
                    <button
                        type="button"
                        onClick={handleSave}
                        aria-label="حفظ الإعلان"
                        className={`absolute end-3 top-3 flex h-8 w-8 items-center justify-center rounded-full bg-white/95 shadow-sm transition hover:scale-105 ${
                            saved ? 'text-rose-600' : 'text-zinc-700'
                        }`}
                    >
                        <Heart className={`h-4 w-4 ${saved ? 'fill-current' : ''}`} />
                    </button>

                    {/* Category Pill */}
                    <span
                        className={`absolute bottom-3 start-3 inline-flex items-center gap-1 rounded-lg px-3 py-1 text-[11px] font-bold text-white shadow ${categoryBadgeColor}`}
                    >
                        <Building2 className="h-3 w-3" />
                        {ad.marketplace_name || ad.category_name || 'عقارات'}
                    </span>
                </div>

                {/* Body Section */}
                <div className="flex flex-1 flex-col justify-between p-4 sm:p-5">
                    <div>
                        {/* Title & Direct Owner Badge */}
                        <div className="flex items-start justify-between gap-3">
                            <div className="min-w-0 flex-1">
                                <div className="flex flex-wrap items-center gap-2">
                                    <Link
                                        to={`/ads/${ad.id}`}
                                        className="text-base font-extrabold text-[#18181B] transition hover:text-[#19326A] sm:text-lg"
                                    >
                                        {ad.title}
                                    </Link>
                                    {isDirectOwner && (
                                        <span className="inline-flex shrink-0 items-center gap-0.5 rounded-full bg-[#E8F5EE] px-2.5 py-0.5 text-[11px] font-bold text-[#0F5132]">
                                            <ShieldCheck className="h-3 w-3" />
                                            مالك مباشر
                                        </span>
                                    )}
                                </div>

                                <div className="mt-1.5 flex items-center gap-2 text-xs text-zinc-500">
                                    <MapPin className="h-3.5 w-3.5 shrink-0 text-zinc-400" />
                                    <span>{[ad.area_name, ad.city_name].filter(Boolean).join('، ') || 'القاهرة'}</span>
                                    <span className="text-zinc-300">•</span>
                                    <span className="tabular-nums">{ad.created_at ? String(ad.created_at).slice(0, 10) : 'حديثاً'}</span>
                                </div>
                            </div>

                            {/* Price */}
                            <div className="text-end shrink-0">
                                <div className="flex items-baseline gap-1 text-[#4F46E5]">
                                    <span className="text-xl font-extrabold tabular-nums">{priceLabel}</span>
                                    <span className="text-xs font-bold text-zinc-600">ج.م</span>
                                </div>
                                <span className="text-[11px] font-semibold text-zinc-400">لكل {unitLabel}</span>
                            </div>
                        </div>

                        {/* Owner Info */}
                        <div className="mt-3 flex items-center gap-2 text-xs font-bold text-zinc-600">
                            <div className="relative flex h-6 w-6 items-center justify-center overflow-hidden rounded-full bg-[#EEF2FA] text-[10px] text-[#19326A]">
                                {ownerAvatar ? (
                                    <img src={ownerAvatar} alt={ownerName} className="h-full w-full object-cover" loading="lazy" />
                                ) : (
                                    <span>{ownerName[0]}</span>
                                )}
                            </div>
                            <span className="truncate">{ownerName}</span>
                            {isVerified && <BadgeCheck className="h-3.5 w-3.5 text-[#2563EB]" />}
                        </div>
                    </div>

                    {/* Bottom Specs & Actions Bar */}
                    <div className="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-zinc-100 pt-3">
                        {/* Dynamic Specs */}
                        {specs.length > 0 && (
                            <div className="flex items-center gap-4 text-xs font-semibold text-zinc-600 tabular-nums">
                                {specs.slice(0, 3).map((spec) => {
                                    const IconComponent = spec.icon;
                                    return (
                                        <span key={spec.id} className="inline-flex items-center gap-1.5">
                                            <IconComponent className="h-4 w-4 text-[#5B5CE2]" />
                                            {spec.label}
                                        </span>
                                    );
                                })}
                            </div>
                        )}

                        {/* Contact & Compare Buttons */}
                        <div className="flex items-center gap-2">
                            <Link
                                to={`/ads/${ad.id}#contact`}
                                className="inline-flex h-9 items-center gap-1.5 rounded-xl bg-[#19326A] px-4 text-xs font-bold text-white shadow-xs transition hover:bg-[#122550]"
                            >
                                <Phone className="h-3.5 w-3.5" />
                                <span>اتصال</span>
                            </Link>
                            <Link
                                to={`/ads/${ad.id}`}
                                aria-label="التفاصيل"
                                className="flex h-9 w-9 items-center justify-center rounded-xl bg-[#EEF2FA] text-[#19326A] transition hover:bg-[#DCE4F5]"
                            >
                                <ArrowLeftRight className="h-4 w-4" />
                            </Link>
                        </div>
                    </div>
                </div>
            </motion.article>
        );
    }

    return (
        <motion.article
            initial={reduceMotion ? false : { opacity: 0, y: 12 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.24, delay: Math.min(index * 0.035, 0.25), ease: [0.22, 1, 0.36, 1] }}
            className="group flex flex-col overflow-hidden rounded-2xl border border-[#E5E7EB] bg-white shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lg"
        >
            <div className="relative w-full">
                <Link to={`/ads/${ad.id}`} className="relative block w-full aspect-[4/3] overflow-hidden bg-zinc-100">
                    <img
                        src={imageSrc}
                        alt={ad.title}
                        loading="lazy"
                        decoding="async"
                        className="absolute inset-0 h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.04]"
                    />
                </Link>

                {/* Top-right (RTL start): Orange Featured Ribbon matching Home.png */}
                {Boolean(ad.is_featured) && (
                    <span className="absolute start-0 top-0 inline-flex items-center gap-1 rounded-ee-2xl bg-gradient-to-l from-[#F59E0B] to-[#E68A2E] px-3.5 py-1 text-[11px] font-extrabold text-white shadow">
                        <Sparkles className="h-3 w-3" />
                        مميز
                    </span>
                )}

                {/* Top-left (RTL end): Circular White Heart Button */}
                <button
                    type="button"
                    onClick={handleSave}
                    aria-label="حفظ الإعلان"
                    className={`absolute end-3 top-3 flex h-8 w-8 items-center justify-center rounded-full bg-white/95 shadow-sm transition hover:scale-105 ${
                        saved ? 'text-rose-600' : 'text-zinc-700'
                    }`}
                >
                    <Heart className={`h-4 w-4 ${saved ? 'fill-current' : ''}`} />
                </button>

                {/* Bottom-right (RTL start): Category Pill */}
                <span
                    className={`absolute -bottom-3 start-3 inline-flex items-center gap-1 rounded-lg px-3 py-1 text-[11px] font-bold text-white shadow ${categoryBadgeColor}`}
                >
                    <Building2 className="h-3 w-3" />
                    {ad.marketplace_name || ad.category_name || 'عقارات'}
                </span>

                {/* Bottom-left (RTL end): Overlapping Owner Avatar with Verified Checkmark */}
                <div className="absolute -bottom-4 end-3 flex items-center">
                    <div className="relative flex h-10 w-10 items-center justify-center overflow-hidden rounded-full border-2 border-white bg-[#EEF2FA] text-xs font-extrabold text-[#19326A] shadow">
                        {ownerAvatar ? (
                            <img src={ownerAvatar} alt={ownerName} className="h-full w-full object-cover" loading="lazy" />
                        ) : (
                            <span>{ownerName[0]}</span>
                        )}
                    </div>
                    {isVerified && (
                        <BadgeCheck className="-ms-2.5 mt-5 h-4 w-4 rounded-full bg-white text-[#2563EB]" />
                    )}
                </div>
            </div>

            {/* Card Body matching Home.png & Frame 883.png */}
            <div className="flex flex-1 flex-col px-4 pb-3 pt-6">
                <div className="flex items-end justify-between gap-2">
                    <div className="min-w-0 flex-1">
                        <div className="flex items-center gap-1.5">
                            <Link
                                to={`/ads/${ad.id}`}
                                className="truncate text-base font-extrabold text-[#18181B] transition hover:text-[#19326A]"
                            >
                                {ad.title}
                            </Link>
                            {isDirectOwner && (
                                <span className="inline-flex shrink-0 items-center gap-0.5 rounded-full bg-[#E8F5EE] px-2 py-0.5 text-[10px] font-bold text-[#0F5132]">
                                    <ShieldCheck className="h-2.5 w-2.5" />
                                    مالك مباشر
                                </span>
                            )}
                        </div>

                        <div className="mt-1 flex items-baseline gap-1 text-[#4F46E5]">
                            <span className="text-base font-extrabold tabular-nums">{priceLabel} ج.م</span>
                            <span className="text-xs font-semibold text-zinc-500">/ {unitLabel}</span>
                        </div>

                        <div className="mt-1 flex items-center gap-1 text-xs text-zinc-500">
                            <MapPin className="h-3.5 w-3.5 shrink-0 text-zinc-400" />
                            <span className="truncate">{[ad.area_name, ad.city_name].filter(Boolean).join('، ') || 'القاهرة'}</span>
                        </div>

                        <p className="mt-1 text-[11px] text-zinc-400 tabular-nums">
                            {ad.created_at ? String(ad.created_at).slice(0, 10) : 'تاريخ نشر الإعلان'}
                        </p>
                    </div>

                    {/* Left Side Action Buttons matching Home.png (Navy Phone + Soft Compare/Details) */}
                    <div className="flex shrink-0 items-center gap-1.5 pb-0.5">
                        <Link
                            to={`/ads/${ad.id}#contact`}
                            aria-label="اتصال"
                            className="flex h-9 w-9 items-center justify-center rounded-xl bg-[#19326A] text-white shadow-xs transition hover:bg-[#122550]"
                        >
                            <Phone className="h-4 w-4" />
                        </Link>
                        <Link
                            to={`/ads/${ad.id}`}
                            aria-label="مقارنة وتفاصيل"
                            className="flex h-9 w-9 items-center justify-center rounded-xl bg-[#EEF2FA] text-[#19326A] transition hover:bg-[#DCE4F5]"
                        >
                            <ArrowLeftRight className="h-4 w-4" />
                        </Link>
                    </div>
                </div>

                {/* Bottom Dynamic Spec Footer Bar matching Home.png */}
                {specs.length > 0 && (
                    <div className="mt-3.5 flex items-center justify-between border-t border-zinc-100 pt-2.5 text-[11px] font-semibold text-zinc-500 tabular-nums">
                        {specs.slice(0, 3).map((spec) => {
                            const IconComponent = spec.icon;
                            return (
                                <span key={spec.id} className="inline-flex items-center gap-1">
                                    <IconComponent className="h-3.5 w-3.5 text-[#5B5CE2]" />
                                    {spec.label}
                                </span>
                            );
                        })}
                    </div>
                )}
            </div>
        </motion.article>
    );
}
