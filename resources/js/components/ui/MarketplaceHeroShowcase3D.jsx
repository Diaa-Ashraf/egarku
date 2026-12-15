import React, { useEffect, useMemo, useState } from 'react';
import { Link } from 'react-router-dom';
import {
    motion,
    useMotionValue,
    useReducedMotion,
    useSpring,
    useTransform,
} from 'motion/react';
import {
    ArrowUpLeft,
    BadgeCheck,
    Building2,
    ChevronLeft,
    ChevronRight,
    Layers,
    MapPin,
    PlusCircle,
    ShieldCheck,
    Sparkles,
} from 'lucide-react';

const PRICE_UNIT_LABELS = {
    daily: 'ج.م / يوم',
    weekly: 'ج.م / أسبوع',
    monthly: 'ج.م / شهر',
    yearly: 'ج.م / سنة',
};

function formatPrice(value) {
    const num = Number(value || 0);
    if (!Number.isFinite(num) || num <= 0) {
        return 'عند الطلب';
    }
    return num.toLocaleString('en-US');
}

function pickShowcaseAds(ads) {
    if (!Array.isArray(ads) || ads.length === 0) {
        return [];
    }

    return ads
        .filter((ad) => ad && ad.id != null)
        .sort((a, b) => {
            const featuredDiff = Number(Boolean(b?.is_featured)) - Number(Boolean(a?.is_featured));
            if (featuredDiff !== 0) return featuredDiff;
            const imageDiff =
                Number(Boolean(b?.main_image || b?.image)) - Number(Boolean(a?.main_image || a?.image));
            if (imageDiff !== 0) return imageDiff;
            return Number(b?.id || 0) - Number(a?.id || 0);
        })
        .slice(0, 3);
}

export default function MarketplaceHeroShowcase3D({
    ads = [],
    marketplaceName = '',
    loading = false,
}) {
    const reduceMotion = useReducedMotion();
    const [activeIndex, setActiveIndex] = useState(0);
    const [isCoarsePointer, setIsCoarsePointer] = useState(false);

    const featuredAds = useMemo(() => pickShowcaseAds(ads), [ads]);
    const featuredIdsKey = featuredAds.map((ad) => ad.id).join(',');

    useEffect(() => {
        setActiveIndex(0);
    }, [featuredIdsKey, marketplaceName]);

    useEffect(() => {
        if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') {
            return undefined;
        }
        const mq = window.matchMedia('(pointer: coarse)');
        const update = () => setIsCoarsePointer(mq.matches);
        update();

        if (typeof mq.addEventListener === 'function') {
            mq.addEventListener('change', update);
            return () => mq.removeEventListener('change', update);
        }
        mq.addListener(update);
        return () => mq.removeListener(update);
    }, []);

    const tiltEnabled = !reduceMotion && !isCoarsePointer;

    const rawX = useMotionValue(0);
    const rawY = useMotionValue(0);
    const springX = useSpring(rawX, { stiffness: 160, damping: 22, mass: 0.6 });
    const springY = useSpring(rawY, { stiffness: 160, damping: 22, mass: 0.6 });

    const rotateY = useTransform(springX, [-0.5, 0.5], [-8, 8]);
    const rotateX = useTransform(springY, [-0.5, 0.5], [6, -6]);

    const handlePointerMove = (e) => {
        if (!tiltEnabled) return;
        const rect = e.currentTarget.getBoundingClientRect();
        if (!rect.width || !rect.height) return;
        const nx = (e.clientX - rect.left) / rect.width - 0.5;
        const ny = (e.clientY - rect.top) / rect.height - 0.5;
        rawX.set(Math.max(-0.5, Math.min(0.5, nx)));
        rawY.set(Math.max(-0.5, Math.min(0.5, ny)));
    };

    const handlePointerLeave = () => {
        rawX.set(0);
        rawY.set(0);
    };

    const handlePrev = () => {
        if (featuredAds.length <= 1) return;
        setActiveIndex((prev) => (prev - 1 + featuredAds.length) % featuredAds.length);
    };

    const handleNext = () => {
        if (featuredAds.length <= 1) return;
        setActiveIndex((prev) => (prev + 1) % featuredAds.length);
    };

    if (loading) {
        return (
            <div className="mx-auto w-full max-w-[390px] rounded-3xl border border-white/15 bg-white/10 p-4 shadow-2xl backdrop-blur-md">
                <div className="h-52 w-full animate-pulse rounded-2xl bg-white/15" />
                <div className="mt-4 space-y-2.5">
                    <div className="h-4 w-3/4 animate-pulse rounded-lg bg-white/20" />
                    <div className="h-3.5 w-1/2 animate-pulse rounded-lg bg-white/15" />
                    <div className="mt-3 flex items-center justify-between pt-2">
                        <div className="h-5 w-24 animate-pulse rounded-lg bg-white/20" />
                        <div className="h-9 w-28 animate-pulse rounded-xl bg-white/20" />
                    </div>
                </div>
            </div>
        );
    }

    if (featuredAds.length === 0) {
        return (
            <motion.div
                initial={reduceMotion ? false : { opacity: 0, y: 16 }}
                animate={{ opacity: 1, y: 0 }}
                transition={{ duration: 0.35, ease: [0.22, 1, 0.36, 1] }}
                className="mx-auto w-full max-w-[390px] rounded-3xl border border-white/20 bg-white/10 p-6 text-start text-white shadow-2xl backdrop-blur-md"
            >
                <div className="flex h-12 w-12 items-center justify-center rounded-2xl border border-[#E68A2E]/40 bg-[#E68A2E]/15 text-[#E68A2E]">
                    <Building2 className="h-6 w-6" />
                </div>
                <h3 className="mt-4 text-lg font-black text-white">
                    كن أول من يضيف وحدته في {marketplaceName || 'هذا السوق'}
                </h3>
                <p className="mt-2 text-xs leading-relaxed text-white/80">
                    أضف إعلانك خلال دقائق واحصل على ظهور فوري أمام الباحثين الجادين بدون عمولات وسيط.
                </p>
                <Link
                    to="/dashboard?tab=create"
                    className="mt-5 inline-flex items-center gap-2 rounded-xl bg-[#C9731C] px-5 py-2.5 text-xs font-extrabold text-white shadow-lg transition hover:bg-[#b56315]"
                >
                    <PlusCircle className="h-4 w-4" />
                    <span>أضف وحدتك الآن</span>
                </Link>
            </motion.div>
        );
    }

    return (
        <div
            className="relative mx-auto w-full max-w-[400px] select-none lg:mx-0"
            onPointerMove={handlePointerMove}
            onPointerLeave={handlePointerLeave}
        >
            {/* Header badge above 3D deck */}
            <div className="mb-3 flex items-center justify-between px-1 text-[11px] font-bold text-white/85">
                <span className="inline-flex items-center gap-1.5">
                    <Layers className="h-3.5 w-3.5 text-[#E68A2E]" />
                    <span>مختارات مميزة من السوق</span>
                </span>
                <span className="tabular-nums text-white/70">
                    {activeIndex + 1} / {featuredAds.length}
                </span>
            </div>

            {/* 3D Perspective Stage */}
            <div
                className="relative pt-4 sm:pt-5"
                style={{ perspective: '1200px' }}
            >
                <motion.div
                    style={
                        tiltEnabled
                            ? { rotateX, rotateY, transformStyle: 'preserve-3d' }
                            : { transformStyle: 'preserve-3d' }
                    }
                    className="relative min-h-[348px] w-full sm:min-h-[364px]"
                >
                    {featuredAds.map((ad, idx) => {
                        const offset =
                            (idx - activeIndex + featuredAds.length) % featuredAds.length;
                        const isFront = offset === 0;
                        const imageSrc =
                            ad?.main_image || ad?.image || '/images/placeholder-unit.jpg';
                        const locationText =
                            [ad?.area_name, ad?.city_name].filter(Boolean).join('، ') || 'مصر';
                        const unitLabel =
                            PRICE_UNIT_LABELS[ad?.price_unit] || PRICE_UNIT_LABELS.monthly;
                        const isDirectOwner = Boolean(
                            ad?.ownership_verified ||
                                ad?.is_direct_owner ||
                                ad?.is_direct_owner_verified ||
                                ad?.vendor?.is_direct_owner_verified
                        );

                        // Layered 3D transforms kept compact vertically/horizontally to avoid mobile overflow
                        const cardAnimate = reduceMotion
                            ? {
                                  opacity: isFront ? 1 : 0,
                                  y: 0,
                                  scale: 1,
                              }
                            : {
                                  opacity: isFront ? 1 : offset === 1 ? 0.88 : 0.72,
                                  y: isFront ? 0 : offset === 1 ? -14 : -26,
                                  scale: isFront ? 1 : offset === 1 ? 0.94 : 0.88,
                                  rotateZ: isFront ? 0 : offset === 1 ? -1.8 : -3.4,
                              };

                        const zIndexClass =
                            offset === 0 ? 'z-30' : offset === 1 ? 'z-20' : 'z-10';

                        return (
                            <motion.div
                                key={ad.id}
                                initial={false}
                                animate={cardAnimate}
                                transition={
                                    reduceMotion
                                        ? { duration: 0 }
                                        : {
                                              type: 'spring',
                                              stiffness: 260,
                                              damping: 26,
                                          }
                                }
                                aria-hidden={!isFront}
                                className={`absolute inset-x-0 bottom-0 overflow-hidden rounded-3xl border border-white/25 bg-white text-[#19326A] shadow-2xl ${zIndexClass} ${
                                    isFront
                                        ? 'pointer-events-auto'
                                        : 'hover:border-[#E68A2E]/60'
                                }`}
                            >
                                {!isFront && (
                                    <button
                                        type="button"
                                        tabIndex={-1}
                                        aria-hidden="true"
                                        onClick={() => setActiveIndex(idx)}
                                        className="absolute inset-0 z-40 cursor-pointer bg-transparent"
                                    />
                                )}
                                {/* Real Unit Image */}
                                <div className="relative h-44 w-full overflow-hidden bg-zinc-100 sm:h-48">
                                    <img
                                        src={imageSrc}
                                        alt={ad?.title || marketplaceName || 'وحدة للإيجار'}
                                        onError={(e) => {
                                            e.currentTarget.onerror = null;
                                            e.currentTarget.src = '/images/placeholder-unit.jpg';
                                        }}
                                        className="h-full w-full object-cover transition duration-500"
                                        loading={isFront ? 'eager' : 'lazy'}
                                    />
                                    <div className="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/55 via-black/10 to-transparent" />

                                    {/* Top Badges */}
                                    <div className="absolute inset-x-3 top-3 flex flex-wrap items-center justify-between gap-1.5">
                                        {ad?.is_featured ? (
                                            <span className="inline-flex items-center gap-1 rounded-full bg-[#C9731C] px-2.5 py-1 text-[10px] font-extrabold text-white shadow-sm">
                                                <Sparkles className="h-3 w-3" />
                                                <span>مميز</span>
                                            </span>
                                        ) : (
                                            <span className="inline-flex items-center gap-1 rounded-full bg-[#19326A]/90 px-2.5 py-1 text-[10px] font-bold text-white backdrop-blur-xs">
                                                <ShieldCheck className="h-3 w-3 text-[#E68A2E]" />
                                                <span>إعلان موثق</span>
                                            </span>
                                        )}

                                        {isDirectOwner && (
                                            <span className="inline-flex items-center gap-1 rounded-full bg-white/95 px-2.5 py-1 text-[10px] font-extrabold text-[#19326A] shadow-sm">
                                                <BadgeCheck className="h-3 w-3 text-[#0F766E]" />
                                                <span>مالك مباشر</span>
                                            </span>
                                        )}
                                    </div>

                                    {/* Bottom Location Overlay */}
                                    <div className="absolute inset-x-3 bottom-2.5 flex items-center gap-1.5 text-[11px] font-bold text-white">
                                        <MapPin className="h-3.5 w-3.5 shrink-0 text-[#E68A2E]" />
                                        <span className="truncate">{locationText}</span>
                                    </div>
                                </div>

                                {/* Card Content */}
                                <div className="p-4 text-start">
                                    <h3 className="line-clamp-1 text-sm font-black text-[#19326A] sm:text-base">
                                        {ad?.title}
                                    </h3>

                                    <div className="mt-3 flex items-center justify-between gap-3 border-t border-zinc-100 pt-3">
                                        <div className="min-w-0">
                                            <div className="text-[10px] font-bold text-zinc-500">
                                                الإيجار المطلوب
                                            </div>
                                            <div className="flex items-baseline gap-1 font-black text-[#19326A] tabular-nums">
                                                <span className="text-base sm:text-lg">
                                                    {formatPrice(ad?.price)}
                                                </span>
                                                <span className="text-[11px] font-bold text-zinc-500">
                                                    {unitLabel}
                                                </span>
                                            </div>
                                        </div>

                                        {isFront ? (
                                            <Link
                                                to={`/ads/${ad.id}`}
                                                className="inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-[#19326A] px-3.5 py-2 text-xs font-extrabold text-white transition hover:bg-[#122550]"
                                            >
                                                <span>عرض التفاصيل</span>
                                                <ArrowUpLeft className="h-3.5 w-3.5" />
                                            </Link>
                                        ) : (
                                            <span className="inline-flex shrink-0 items-center rounded-xl bg-[#FAF8F2] px-3 py-2 text-[11px] font-bold text-[#19326A]">
                                                اضغط للمعاينة
                                            </span>
                                        )}
                                    </div>
                                </div>
                            </motion.div>
                        );
                    })}
                </motion.div>
            </div>

            {/* Interactive Controls */}
            {featuredAds.length > 1 && (
                <div className="mt-3.5 flex items-center justify-between px-1">
                    <div className="flex items-center gap-0.5" role="group" aria-label="وحدات العرض">
                        {featuredAds.map((ad, idx) => {
                            const selected = idx === activeIndex;
                            return (
                                <button
                                    key={ad.id}
                                    type="button"
                                    aria-pressed={selected}
                                    aria-label={`عرض الوحدة ${idx + 1}: ${ad.title || ''}`}
                                    onClick={() => setActiveIndex(idx)}
                                    className="flex min-h-8 min-w-6 items-center justify-center px-1"
                                >
                                    <span
                                        className={`h-2 rounded-full transition-colors duration-200 ${
                                            selected
                                                ? 'w-7 bg-[#E68A2E]'
                                                : 'w-2.5 bg-white/35 hover:bg-white/60'
                                        }`}
                                    />
                                </button>
                            );
                        })}
                    </div>

                    <div className="flex items-center gap-1.5">
                        <button
                            type="button"
                            onClick={handlePrev}
                            aria-label="الوحدة السابقة"
                            className="inline-flex h-8 w-8 items-center justify-center rounded-full border border-white/25 bg-white/10 text-white transition hover:bg-white/20"
                        >
                            <ChevronRight className="h-4 w-4" />
                        </button>
                        <button
                            type="button"
                            onClick={handleNext}
                            aria-label="الوحدة التالية"
                            className="inline-flex h-8 w-8 items-center justify-center rounded-full border border-white/25 bg-white/10 text-white transition hover:bg-white/20"
                        >
                            <ChevronLeft className="h-4 w-4" />
                        </button>
                    </div>
                </div>
            )}
        </div>
    );
}
