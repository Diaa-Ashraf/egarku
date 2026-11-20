import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import { motion, useReducedMotion } from 'motion/react';
import { BadgeCheck, Heart, MapPin, Phone, ShieldCheck, Sparkles, BedDouble, Bath, Maximize2 } from 'lucide-react';
import { adsApi } from '../../api/modules/adsApi';
import { useAuth } from '../../contexts/AuthContext';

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
    const isDirectOwner = Boolean(ad?.ownership_verified || ad?.vendor?.is_direct_owner_verified);
    const isVerified = Boolean(ad?.vendor?.is_verified || ad?.is_verified);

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
            transition={{ duration: 0.25, delay: Math.min(index * 0.04, 0.28), ease: [0.22, 1, 0.36, 1] }}
            className="group flex flex-col overflow-hidden rounded-2xl border border-[#E5E7EB] bg-white transition-shadow duration-200 hover:shadow-lg"
        >
            <Link to={`/ads/${ad.id}`} className="relative block aspect-[4/3] overflow-hidden bg-zinc-100">
                <img
                    src={imageSrc}
                    alt={ad.title}
                    loading="lazy"
                    decoding="async"
                    className="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]"
                />

                <div className="absolute inset-x-3 top-3 flex items-start justify-between gap-2">
                    <div className="flex flex-wrap gap-1.5">
                        {ad.is_featured && (
                            <span className="inline-flex items-center gap-1 rounded-full bg-[#D97706] px-2.5 py-1 text-xs font-bold text-white shadow-sm">
                                <Sparkles className="h-3 w-3" />
                                مميز
                            </span>
                        )}
                        {isDirectOwner && (
                            <span className="inline-flex items-center gap-1 rounded-full bg-[#0F5132] px-2.5 py-1 text-xs font-bold text-white shadow-sm">
                                <ShieldCheck className="h-3 w-3" />
                                مالك مباشر
                            </span>
                        )}
                    </div>

                    <button
                        type="button"
                        onClick={handleSave}
                        aria-label="حفظ الإعلان"
                        className={`flex h-9 w-9 items-center justify-center rounded-full bg-white/95 shadow-sm transition hover:scale-105 ${
                            saved ? 'text-rose-600' : 'text-zinc-600'
                        }`}
                    >
                        <Heart className={`h-4 w-4 ${saved ? 'fill-current' : ''}`} />
                    </button>
                </div>

                {ad.category_name && (
                    <span className="absolute bottom-3 start-3 rounded-lg bg-zinc-900/75 px-2.5 py-1 text-xs font-semibold text-white backdrop-blur-xs">
                        {ad.category_name}
                    </span>
                )}
            </Link>

            <div className="flex flex-1 flex-col p-4">
                <div className="flex items-start justify-between gap-2">
                    <Link
                        to={`/ads/${ad.id}`}
                        className="line-clamp-1 text-base font-bold text-[#18181B] transition hover:text-[#0F5132]"
                    >
                        {ad.title}
                    </Link>
                    {isVerified && (
                        <BadgeCheck className="h-4 w-4 shrink-0 text-[#0F5132]" title="معلن موثق" />
                    )}
                </div>

                <div className="mt-1.5 flex items-baseline gap-1 text-[#0F5132]">
                    <span className="text-lg font-extrabold tabular-nums">{priceLabel}</span>
                    <span className="text-xs font-semibold text-zinc-600">ج.م / {unitLabel}</span>
                </div>

                <div className="mt-2 flex items-center gap-1.5 text-xs text-zinc-500">
                    <MapPin className="h-3.5 w-3.5 shrink-0 text-[#D97706]" />
                    <span className="line-clamp-1">
                        {[ad.area_name, ad.city_name].filter(Boolean).join('، ') || 'مصر'}
                    </span>
                </div>

                {(ad.rooms_count || ad.bathrooms_count || ad.area_sqm) && (
                    <div className="mt-3 flex flex-wrap items-center gap-3 border-t border-zinc-100 pt-3 text-xs text-zinc-600 tabular-nums">
                        {ad.rooms_count && (
                            <span className="inline-flex items-center gap-1">
                                <BedDouble className="h-3.5 w-3.5 text-zinc-400" />
                                {ad.rooms_count} غرف
                            </span>
                        )}
                        {ad.bathrooms_count && (
                            <span className="inline-flex items-center gap-1">
                                <Bath className="h-3.5 w-3.5 text-zinc-400" />
                                {ad.bathrooms_count} حمام
                            </span>
                        )}
                        {ad.area_sqm && (
                            <span className="inline-flex items-center gap-1">
                                <Maximize2 className="h-3.5 w-3.5 text-zinc-400" />
                                {ad.area_sqm} م²
                            </span>
                        )}
                    </div>
                )}

                <div className="mt-auto flex items-center gap-2 pt-4">
                    <Link
                        to={`/ads/${ad.id}`}
                        className="flex flex-1 items-center justify-center rounded-xl bg-[#0F5132] px-3 py-2 text-xs font-bold text-white transition hover:bg-[#0B3E26]"
                    >
                        عرض التفاصيل
                    </Link>
                    <Link
                        to={`/ads/${ad.id}#contact`}
                        aria-label="تواصل"
                        className="flex h-9 w-9 items-center justify-center rounded-xl border border-[#E5E7EB] text-[#0F5132] transition hover:border-[#0F5132] hover:bg-[#E8F5EE]"
                    >
                        <Phone className="h-4 w-4" />
                    </Link>
                </div>
            </div>
        </motion.article>
    );
}
