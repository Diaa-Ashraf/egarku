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
        .slice(0, 5);
}

function resolveSlot(idx, activeIndex, total) {
    if (idx === activeIndex) return 'center';
    if (total === 2) return 'right';
    const nextIdx = (activeIndex + 1) % total;
    const prevIdx = (activeIndex - 1 + total) % total;
    if (idx === nextIdx) return 'right';
    if (idx === prevIdx) return 'left';
    return 'hidden';
}

export default function MarketplaceHeroShowcase3D({
    ads = [],
    marketplaceName = '',
    loading = false,
}) {
    const reduceMotion = useReducedMotion();
    const [activeIndex, setActiveIndex] = useState(0);
    const [isPaused, setIsPaused] = useState(false);
    const [isCoarsePointer, setIsCoarsePointer] = useState(false);
    const [isMobileViewport, setIsMobileViewport] = useState(false);

    const featuredAds = useMemo(() => pickShowcaseAds(ads), [ads]);
    const featuredIdsKey = featuredAds.map((ad) => ad.id).join(',');

    useEffect(() => {
        setActiveIndex(0);
    }, [featuredIdsKey, marketplaceName]);

    useEffect(() => {
        if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') {
            return undefined;
        }
        const coarseMq = window.matchMedia('(pointer: coarse)');
        const mobileMq = window.matchMedia('(max-width: 639px)');
        const sync = () => {
            setIsCoarsePointer(coarseMq.matches);
            setIsMobileViewport(mobileMq.matches);
        };
        sync();

        if (typeof coarseMq.addEventListener === 'function') {
            coarseMq.addEventListener('change', sync);
            mobileMq.addEventListener('change', sync);
            return () => {
                coarseMq.removeEventListener('change', sync);
                mobileMq.removeEventListener('change', sync);
            };
        }
        coarseMq.addListener(sync);
        mobileMq.addListener(sync);
        return () => {
            coarseMq.removeListener(sync);
            mobileMq.removeListener(sync);
        };
    }, []);

    // Auto-Orbit continuously every 3.4s unless user interacts or prefers reduced motion
    useEffect(() => {
        if (reduceMotion || isPaused || featuredAds.length <= 1) {
            return undefined;
        }
        const timer = window.setInterval(() => {
            setActiveIndex((prev) => (prev + 1) % featuredAds.length);
        }, 3400);
        return () => window.clearInterval(timer);
    }, [reduceMotion, isPaused, featuredAds.length]);

    const tiltEnabled = !reduceMotion && !isCoarsePointer;
    const rawX = useMotionValue(0);
    const rawY = useMotionValue(0);
    const springX = useSpring(rawX, { stiffness: 160, damping: 22, mass: 0.6 });
    const springY = useSpring(rawY, { stiffness: 160, damping: 22, mass: 0.6 });

    const rotateY = useTransform(springX, [-0.5, 0.5], [-7, 7]);
    const rotateX = useTransform(springY, [-0.5, 0.5], [5, -5]);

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
        setIsPaused(false);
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
            <div className="mx-auto flex h-[234px] w-full max-w-[360px] flex-col justify-end rounded-3xl border border-white/15 bg-white/10 p-4 shadow-2xl backdrop-blur-md lg:mx-0">
                <div className="h-4 w-2/3 animate-pulse rounded-lg bg-white/20" />
                <div className="mt-2 h-3.5 w-1/2 animate-pulse rounded-lg bg-white/15" />
            </div>
        );
    }

    if (featuredAds.length === 0) {
        return (
            <motion.div
                initial={reduceMotion ? false : { opacity: 0, y: 12 }}
                animate={{ opacity: 1, y: 0 }}
                transition={reduceMotion ? { duration: 0 } : { duration: 0.3, ease: [0.22, 1, 0.36, 1] }}
                className="mx-auto w-full max-w-[360px] rounded-3xl border border-white/20 bg-white/10 p-5 text-start text-white shadow-2xl backdrop-blur-md lg:mx-0"
            >
                <div className="flex h-10 w-10 items-center justify-center rounded-2xl border border-[#E68A2E]/40 bg-[#E68A2E]/15 text-[#E68A2E]">
                    <Building2 className="h-5 w-5" />
                </div>
                <h3 className="mt-3 text-base font-black text-white">
                    كن أول من يضيف وحدته في {marketplaceName || 'هذا السوق'}
                </h3>
                <p className="mt-1.5 text-xs leading-relaxed text-white/80">
                    أضف إعلانك خلال دقائق واحصل على ظهور فوري أمام الباحثين الجادين بدون عمولات وسيط.
                </p>
                <Link
                    to="/dashboard?tab=create"
                    className="mt-4 inline-flex items-center gap-2 rounded-xl bg-[#C9731C] px-4 py-2 text-xs font-extrabold text-white shadow-lg transition hover:bg-[#b56315]"
                >
                    <PlusCircle className="h-4 w-4" />
                    <span>أضف وحدتك الآن</span>
                </Link>
            </motion.div>
        );
    }

    const sideShiftX = isMobileViewport ? 54 : 112;

    return (
        <div
            className="relative mx-auto w-full max-w-[460px] select-none lg:mx-0"
            onPointerEnter={() => setIsPaused(true)}
            onPointerMove={handlePointerMove}
            onPointerLeave={handlePointerLeave}
            onFocusCapture={() => setIsPaused(true)}
            onBlurCapture={() => setIsPaused(false)}
        >
            {/* 3D Coverflow Perspective Stage */}
            <div
                className="relative flex h-[242px] w-full items-center justify-center sm:h-[262px]"
                style={{ perspective: '1050px' }}
            >
                {/* Grounded 3D Floor Shadow */}
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute bottom-1.5 h-4 w-44 rounded-full bg-black/45 blur-md sm:w-52"
                />

                <motion.div
                    style={
                        tiltEnabled
                            ? { rotateX, rotateY, transformStyle: 'preserve-3d' }
                            : { transformStyle: 'preserve-3d' }
                    }
                    className="relative flex h-full w-full items-center justify-center"
                >
                    {featuredAds.map((ad, idx) => {
                        const slot = resolveSlot(idx, activeIndex, featuredAds.length);
                        const isFront = slot === 'center';
                        const isHidden = slot === 'hidden';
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

                        const targetAnimate = reduceMotion || isMobileViewport
                            ? {
                                  x: 0,
                                  z: 0,
                                  scale: isFront ? 1 : 0.94,
                                  rotateY: 0,
                                  opacity: isFront ? 1 : 0,
                              }
                            : slot === 'center'
                              ? {
                                    x: 0,
                                    z: 30,
                                    scale: 1,
                                    rotateY: 0,
                                    opacity: 1,
                                }
                              : slot === 'right'
                                ? {
                                      x: sideShiftX,
                                      z: -90,
                                      scale: 0.78,
                                      rotateY: -32,
                                      opacity: 0.76,
                                  }
                                : slot === 'left'
                                  ? {
                                        x: -sideShiftX,
                                        z: -90,
                                        scale: 0.78,
                                        rotateY: 32,
                                        opacity: 0.76,
                                    }
                                  : {
                                        x: 0,
                                        z: -160,
                                        scale: 0.65,
                                        rotateY: 0,
                                        opacity: 0,
                                    };

                        const zIndexClass = isFront ? 'z-30' : isHidden ? 'z-0' : 'z-20';
                        const isClickableSide = !isMobileViewport && !reduceMotion && !isFront && !isHidden;

                        return (
                            <motion.div
                                key={ad.id}
                                initial={false}
                                animate={targetAnimate}
                                transition={
                                    reduceMotion
                                        ? { duration: 0 }
                                        : {
                                              type: 'spring',
                                              stiffness: 210,
                                              damping: 26,
                                              mass: 0.85,
                                          }
                                }
                                style={{ transformStyle: 'preserve-3d' }}
                                aria-hidden={!isFront}
                                className={`absolute h-[220px] w-[min(100%,300px)] sm:h-[234px] sm:w-[258px] ${zIndexClass} ${
                                    isFront || isClickableSide
                                        ? 'pointer-events-auto'
                                        : 'pointer-events-none'
                                }`}
                            >
                                <motion.div
                                    animate={
                                        !reduceMotion && isFront
                                            ? { y: [0, -6, 0] }
                                            : { y: 0 }
                                    }
                                    transition={
                                        !reduceMotion && isFront
                                            ? {
                                                  duration: 3.6,
                                                  repeat: Infinity,
                                                  ease: 'easeInOut',
                                              }
                                            : { duration: 0.25 }
                                    }
                                    className={`relative h-full w-full overflow-hidden rounded-3xl border shadow-2xl ${
                                        isFront
                                            ? 'border-white/35 shadow-[0_24px_48px_-12px_rgba(0,0,0,0.6)]'
                                            : 'border-white/20 opacity-95'
                                    }`}
                                >
                                    {isClickableSide && (
                                        <button
                                            type="button"
                                            tabIndex={-1}
                                            aria-hidden="true"
                                            onClick={() => setActiveIndex(idx)}
                                            className="absolute inset-0 z-40 cursor-pointer bg-transparent"
                                        />
                                    )}

                                    {/* Full-Bleed Photo */}
                                    <img
                                        src={imageSrc}
                                        alt={ad?.title || marketplaceName || 'وحدة للإيجار'}
                                        onError={(e) => {
                                            e.currentTarget.onerror = null;
                                            e.currentTarget.src = '/images/placeholder-unit.jpg';
                                        }}
                                        className="absolute inset-0 h-full w-full object-cover"
                                        loading={isFront ? 'eager' : 'lazy'}
                                    />

                                    {/* Architectural Dark Brand Scrim */}
                                    <div className="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#122550]/95 via-[#122550]/45 to-black/15" />

                                    {isFront && (
                                        <>
                                            {/* Top Overlay Badges */}
                                            <div className="absolute inset-x-3 top-3 z-10 flex flex-wrap items-center justify-between gap-1">
                                                {ad?.is_featured ? (
                                                    <span className="inline-flex items-center gap-1 rounded-full bg-[#C9731C] px-2.5 py-0.5 text-[10px] font-extrabold text-white shadow-sm">
                                                        <Sparkles className="h-2.5 w-2.5" />
                                                        <span>مميز</span>
                                                    </span>
                                                ) : (
                                                    <span className="inline-flex items-center gap-1 rounded-full border border-white/20 bg-[#122550]/85 px-2.5 py-0.5 text-[10px] font-bold text-white backdrop-blur-xs">
                                                        <ShieldCheck className="h-2.5 w-2.5 text-[#E68A2E]" />
                                                        <span>موثق</span>
                                                    </span>
                                                )}

                                                {isDirectOwner && (
                                                    <span className="inline-flex items-center gap-1 rounded-full bg-white/95 px-2 py-0.5 text-[10px] font-extrabold text-[#19326A] shadow-sm">
                                                        <BadgeCheck className="h-2.5 w-2.5 text-[#0F766E]" />
                                                        <span>مالك مباشر</span>
                                                    </span>
                                                )}
                                            </div>

                                            {/* Bottom Overlaid Content */}
                                            <div className="absolute inset-x-0 bottom-0 z-10 p-3.5 text-start">
                                                <div className="flex items-center gap-1 text-[10px] font-bold text-white/85">
                                                    <MapPin className="h-3 w-3 shrink-0 text-[#E68A2E]" />
                                                    <span className="truncate">{locationText}</span>
                                                </div>

                                                <h3 className="mt-1 line-clamp-1 text-xs font-black text-white sm:text-sm">
                                                    {ad?.title}
                                                </h3>

                                                <div className="mt-2.5 flex items-center justify-between gap-2 border-t border-white/15 pt-2">
                                                    <div className="min-w-0">
                                                        <div className="flex items-baseline gap-1 font-black text-[#F5B056] tabular-nums">
                                                            <span className="text-sm sm:text-base">
                                                                {formatPrice(ad?.price)}
                                                            </span>
                                                            <span className="text-[10px] font-bold text-white/80">
                                                                {unitLabel}
                                                            </span>
                                                        </div>
                                                    </div>

                                                    <Link
                                                        to={`/ads/${ad.id}`}
                                                        aria-label={`عرض تفاصيل ${ad?.title || 'الوحدة'}`}
                                                        className="inline-flex h-8 shrink-0 items-center gap-1 rounded-xl bg-white px-2.5 text-[11px] font-extrabold text-[#19326A] shadow-md transition hover:bg-[#E68A2E] hover:text-white"
                                                    >
                                                        <span>عرض</span>
                                                        <ArrowUpLeft className="h-3.5 w-3.5" />
                                                    </Link>
                                                </div>
                                            </div>
                                        </>
                                    )}
                                </motion.div>
                            </motion.div>
                        );
                    })}
                </motion.div>
            </div>

            {/* Compact Interactive Controls */}
            {featuredAds.length > 1 && (
                <div className="mt-1.5 flex items-center justify-center gap-3">
                    <button
                        type="button"
                        onClick={handlePrev}
                        aria-label="الوحدة السابقة"
                        className="inline-flex h-7 w-7 items-center justify-center rounded-full border border-white/25 bg-white/10 text-white transition hover:bg-white/20"
                    >
                        <ChevronRight className="h-3.5 w-3.5" />
                    </button>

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
                                        className={`h-1.5 rounded-full transition-colors duration-200 ${
                                            selected
                                                ? 'w-6 bg-[#E68A2E]'
                                                : 'w-2 bg-white/35 hover:bg-white/60'
                                        }`}
                                    />
                                </button>
                            );
                        })}
                    </div>

                    <button
                        type="button"
                        onClick={handleNext}
                        aria-label="الوحدة التالية"
                        className="inline-flex h-7 w-7 items-center justify-center rounded-full border border-white/25 bg-white/10 text-white transition hover:bg-white/20"
                    >
                        <ChevronLeft className="h-3.5 w-3.5" />
                    </button>
                </div>
            )}
        </div>
    );
}
