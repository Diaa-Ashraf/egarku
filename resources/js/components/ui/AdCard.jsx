import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import { motion, useReducedMotion } from 'motion/react';
import {
    BadgeCheck,
    Bath,
    BedDouble,
    Building2,
    Calendar,
    Heart,
    MapPin,
    Maximize2,
    MessageSquare,
    Phone,
    ShieldCheck,
    Sparkles,
} from 'lucide-react';
import { adsApi } from '../../api/modules/adsApi';
import { useAuth } from '../../contexts/AuthContext';

const BADGE_PALETTE = {
    real_estate: 'bg-[#4F46E5]',
    apartments: 'bg-[#4F46E5]',
    hotels: 'bg-[#15803D]',
    cars: 'bg-[#EA580C]',
    expats: 'bg-[#6366F1]',
    student_housing: 'bg-[#6366F1]',
    projects: 'bg-[#0284C7]',
    ateliers: 'bg-[#7C3AED]',
};

export default function AdCard({ ad, index = 0 }) {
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
    const isVerified = Boolean(ad?.vendor?.is_verified || ad?.is_verified);
    const ownerName = ad?.vendor?.display_name || ad?.user?.name || 'معلن إيجاركو';
    const ownerAvatar = ad?.vendor?.logo || ad?.user?.avatar;
    const categoryBadgeColor = BADGE_PALETTE[ad?.marketplace_slug] || 'bg-[#19326A]';
    const bedrooms = ad?.bedrooms_count ?? ad?.rooms_count;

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

    return (
        <motion.article
            initial={reduceMotion ? false : { opacity: 0, y: 12 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.24, delay: Math.min(index * 0.035, 0.25), ease: [0.22, 1, 0.36, 1] }}
            className="group flex flex-col overflow-hidden rounded-2xl border border-[#E5E7EB] bg-white shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lg"
        >
            <div className="relative">
                <Link to={`/ads/${ad.id}`} className="block aspect-[4/3] overflow-hidden bg-zinc-100">
                    <img
                        src={imageSrc}
                        alt={ad.title}
                        loading="lazy"
                        decoding="async"
                        className="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.04]"
                    />
                </Link>

                {ad.is_featured && (
                    <span className="absolute start-3 top-3 inline-flex items-center gap-1 rounded-full bg-gradient-to-l from-[#E68A2E] to-[#F59E0B] px-3 py-1 text-[11px] font-extrabold text-white shadow">
                        <Sparkles className="h-3 w-3" />
                        مميز
                    </span>
                )}

                <button
                    type="button"
                    onClick={handleSave}
                    aria-label="حفظ الإعلان"
                    className={`absolute end-3 top-3 flex h-9 w-9 items-center justify-center rounded-full bg-white/95 shadow-sm transition hover:scale-105 ${
                        saved ? 'text-rose-600' : 'text-zinc-600'
                    }`}
                >
                    <Heart className={`h-4 w-4 ${saved ? 'fill-current' : ''}`} />
                </button>

                {(ad.marketplace_name || ad.category_name) && (
                    <span
                        className={`absolute bottom-2.5 end-3 inline-flex items-center gap-1 rounded-lg px-2.5 py-1 text-[11px] font-bold text-white shadow ${categoryBadgeColor}`}
                    >
                        <Building2 className="h-3 w-3" />
                        {ad.marketplace_name || ad.category_name}
                    </span>
                )}

                <div className="absolute -bottom-4 start-3 flex items-center">
                    <div className="relative flex h-10 w-10 items-center justify-center overflow-hidden rounded-full border-2 border-white bg-[#EEF2FA] text-xs font-extrabold text-[#19326A] shadow">
                        {ownerAvatar ? (
                            <img src={ownerAvatar} alt={ownerName} className="h-full w-full object-cover" loading="lazy" />
                        ) : (
                            <span>{ownerName[0]}</span>
                        )}
                    </div>
                    {isVerified && <BadgeCheck className="-ms-2.5 mt-5 h-4 w-4 rounded-full bg-white text-[#19326A]" />}
                </div>
            </div>

            <div className="flex flex-1 flex-col px-4 pb-4 pt-6">
                <div className="flex items-start justify-between gap-2">
                    <Link
                        to={`/ads/${ad.id}`}
                        className="line-clamp-1 text-sm font-extrabold text-[#18181B] transition hover:text-[#19326A] sm:text-base"
                    >
                        {ad.title}
                    </Link>
                    {isDirectOwner && (
                        <span className="inline-flex shrink-0 items-center gap-0.5 rounded-full bg-[#E8F5EE] px-2 py-0.5 text-[10px] font-bold text-[#0F5132]">
                            <ShieldCheck className="h-3 w-3" />
                            مالك مباشر
                        </span>
                    )}
                </div>

                {(ad.is_for_expats || ad.is_for_students || ad.is_furnished) && (
                    <div className="mt-1.5 flex flex-wrap gap-1">
                        {ad.is_for_expats && (
                            <span className="rounded-md bg-[#EEF2FA] px-2 py-0.5 text-[10px] font-bold text-[#19326A]">سكن مغتربين</span>
                        )}
                        {ad.is_for_students && (
                            <span className="rounded-md bg-[#FFF4E5] px-2 py-0.5 text-[10px] font-bold text-[#C9731C]">سكن طلبة</span>
                        )}
                        {ad.is_furnished && (
                            <span className="rounded-md bg-zinc-100 px-2 py-0.5 text-[10px] font-bold text-zinc-700">مفروش</span>
                        )}
                    </div>
                )}

                <div className="mt-1.5 flex items-baseline gap-1 text-[#19326A]">
                    <span className="text-lg font-extrabold tabular-nums">{priceLabel} ج.م</span>
                    <span className="text-xs font-semibold text-zinc-500">/ {unitLabel}</span>
                </div>

                <div className="mt-2 flex items-center justify-between gap-2 text-[11px] text-zinc-500">
                    <span className="inline-flex items-center gap-1 truncate">
                        <MapPin className="h-3.5 w-3.5 shrink-0 text-[#E68A2E]" />
                        <span className="truncate">{[ad.area_name, ad.city_name].filter(Boolean).join('، ') || 'مصر'}</span>
                    </span>
                    {ad.created_at && (
                        <span className="inline-flex shrink-0 items-center gap-1 tabular-nums text-zinc-400">
                            <Calendar className="h-3 w-3" />
                            {String(ad.created_at).slice(0, 10)}
                        </span>
                    )}
                </div>

                <div className="mt-3 grid grid-cols-3 divide-x divide-x-reverse divide-zinc-200 rounded-xl border border-zinc-100 bg-[#F8F9FC] py-2 text-center text-[11px] font-semibold text-zinc-600 tabular-nums">
                    <span className="flex items-center justify-center gap-1">
                        <BedDouble className="h-3.5 w-3.5 text-[#19326A]" />
                        {bedrooms ? `${bedrooms} غرف` : 'مميز'}
                    </span>
                    <span className="flex items-center justify-center gap-1">
                        <Bath className="h-3.5 w-3.5 text-[#19326A]" />
                        {ad.bathrooms_count ? `${ad.bathrooms_count} حمام` : 'تشطيب حديث'}
                    </span>
                    <span className="flex items-center justify-center gap-1">
                        <Maximize2 className="h-3.5 w-3.5 text-[#19326A]" />
                        {ad.area_sqm ? `${ad.area_sqm} م²` : 'جاهز'}
                    </span>
                </div>

                <div className="mt-auto flex items-center gap-2 pt-3.5">
                    <Link
                        to={`/ads/${ad.id}`}
                        className="flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-[#19326A] px-3 py-2 text-xs font-bold text-white transition hover:bg-[#122550]"
                    >
                        <Phone className="h-3.5 w-3.5" />
                        <span>تفاصيل وتواصل</span>
                    </Link>
                    <Link
                        to={`/ads/${ad.id}#contact`}
                        aria-label="استفسار"
                        className="flex h-9 w-9 items-center justify-center rounded-xl border border-[#E5E7EB] bg-[#F8F9FC] text-[#19326A] transition hover:border-[#19326A] hover:bg-[#EEF2FA]"
                    >
                        <MessageSquare className="h-4 w-4" />
                    </Link>
                </div>
            </div>
        </motion.article>
    );
}
