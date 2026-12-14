import React, { useRef, useState } from 'react';
import { Link } from 'react-router-dom';
import { motion, useMotionValue, useReducedMotion, useSpring } from 'motion/react';
import { ArrowUpLeft, BadgeCheck, Building2, Compass, Layers, MapPin, ShieldCheck, Sparkles } from 'lucide-react';

const PRICE_UNIT_LABELS = {
    daily: 'يوم',
    weekly: 'أسبوع',
    monthly: 'شهر',
    yearly: 'سنة',
};

export default function Hero3DShowcase({ ad = null, totalCities = 0, totalMarketplaces = 0 }) {
    const reduceMotion = useReducedMotion();
    const containerRef = useRef(null);
    const [imgFailed, setImgFailed] = useState(false);

    const rotateX = useMotionValue(0);
    const rotateY = useMotionValue(0);

    const smoothX = useSpring(rotateX, { stiffness: 180, damping: 22, mass: 0.6 });
    const smoothY = useSpring(rotateY, { stiffness: 180, damping: 22, mass: 0.6 });

    const handlePointerMove = (e) => {
        if (reduceMotion || e.pointerType !== 'mouse' || !containerRef.current) return;
        const rect = containerRef.current.getBoundingClientRect();
        const px = (e.clientX - rect.left) / rect.width - 0.5;
        const py = (e.clientY - rect.top) / rect.height - 0.5;
        rotateY.set(px * 11);
        rotateX.set(-py * 9);
    };

    const handlePointerLeave = () => {
        rotateX.set(0);
        rotateY.set(0);
    };

    const imageSrc = !imgFailed && (ad?.main_image || ad?.image) ? ad.main_image || ad.image : '/images/hero-bg.webp';
    const priceLabel = ad?.price ? Number(ad.price).toLocaleString('ar-EG') : null;
    const unitLabel = PRICE_UNIT_LABELS[ad?.price_unit] || 'شهر';
    const locationText = [ad?.area_name, ad?.city_name].filter(Boolean).join('، ');

    return (
        <div
            ref={containerRef}
            onPointerMove={handlePointerMove}
            onPointerLeave={handlePointerLeave}
            className="perspective-stage relative mx-auto w-full max-w-[440px] py-2 lg:mx-0"
        >
            <motion.div
                initial={reduceMotion ? false : { opacity: 0, y: 18 }}
                animate={{ opacity: 1, y: 0 }}
                transition={{ duration: 0.35, ease: [0.22, 1, 0.36, 1] }}
                style={reduceMotion ? undefined : { rotateX: smoothX, rotateY: smoothY }}
                className="preserve-3d relative"
            >
                {/* Back Isometric Blueprint Plate */}
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute -inset-3 hidden rounded-3xl border border-white/15 bg-white/[0.04] sm:block"
                    style={reduceMotion ? undefined : { transform: 'translateZ(-24px) rotate(-1.5deg)' }}
                />

                {/* Main Elevated Architectural Card */}
                <div
                    className="relative overflow-hidden rounded-3xl border border-white/20 bg-white p-3 text-[#18181B] shadow-[0_28px_60px_-15px_rgba(0,0,0,0.45)]"
                    style={reduceMotion ? undefined : { transform: 'translateZ(18px)' }}
                >
                    <Link to={ad?.id ? `/ads/${ad.id}` : '/search'} className="group block">
                        <div className="relative aspect-[16/10] overflow-hidden rounded-2xl bg-[#EEF2FA]">
                            <img
                                src={imageSrc}
                                alt={ad?.title || 'عرض معماري لوحدات إيجاركو'}
                                onError={() => setImgFailed(true)}
                                decoding="async"
                                className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.04]"
                            />
                            <div className="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#122550]/70 via-transparent to-transparent" />

                            <div className="absolute start-3 top-3 flex flex-wrap items-center gap-1.5">
                                <span className="inline-flex items-center gap-1 rounded-full bg-[#19326A]/95 px-2.5 py-1 text-[11px] font-bold text-white shadow">
                                    <ShieldCheck className="h-3.5 w-3.5 text-[#E68A2E]" />
                                    {ad?.is_verified_listing ? 'إعلان موثّق' : 'مراجعة وجودة معتمدة'}
                                </span>
                                {Boolean(ad?.virtual_tour_url) && (
                                    <span className="inline-flex items-center gap-1 rounded-full bg-[#E68A2E] px-2.5 py-1 text-[11px] font-extrabold text-white shadow">
                                        <Compass className="h-3 w-3" />
                                        جولة 360°
                                    </span>
                                )}
                            </div>

                            {priceLabel && (
                                <div className="absolute bottom-3 end-3 rounded-xl bg-white/95 px-3 py-1.5 text-end shadow-lg">
                                    <span className="text-base font-black text-[#19326A] tabular-nums">{priceLabel} ج.م</span>
                                    <span className="ms-1 text-[11px] font-bold text-zinc-500">/ {unitLabel}</span>
                                </div>
                            )}
                        </div>

                        <div className="mt-3 flex items-center justify-between gap-3 px-1 pb-1">
                            <div className="min-w-0 flex-1 text-start">
                                <p className="truncate text-sm font-extrabold text-[#18181B]">
                                    {ad?.title || 'استكشف أحدث العقارات والغرف الموثقة'}
                                </p>
                                <p className="mt-0.5 flex items-center gap-1 truncate text-xs font-semibold text-zinc-500">
                                    <MapPin className="h-3.5 w-3.5 shrink-0 text-[#E68A2E]" />
                                    <span className="truncate">{locationText || 'وحدات محدثة في مختلف محافظات مصر'}</span>
                                </p>
                            </div>
                            <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#EEF2FA] text-[#19326A] transition group-hover:bg-[#19326A] group-hover:text-white">
                                <ArrowUpLeft className="h-4 w-4" />
                            </span>
                        </div>
                    </Link>
                </div>

                {/* Floating Foreground Architectural Telemetry Strip */}
                <div
                    className="mt-3 grid grid-cols-2 gap-2.5 sm:mt-0 sm:flex sm:items-center sm:justify-between"
                    style={reduceMotion ? undefined : { transform: 'translateZ(42px)' }}
                >
                    <div className="sm:absolute sm:-bottom-5 sm:start-4 flex items-center gap-2.5 rounded-2xl border border-[#E5E7EB] bg-white px-3.5 py-2.5 text-[#18181B] shadow-xl">
                        <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-[#FFF4E5] text-[#C9731C]">
                            <Layers className="h-4 w-4" />
                        </span>
                        <div className="min-w-0 text-start">
                            <p className="truncate text-[11px] font-bold text-zinc-500">أسواق متخصصة</p>
                            <p className="truncate text-sm font-black text-[#19326A] tabular-nums">{totalMarketplaces || 1}+ سوق</p>
                        </div>
                    </div>

                    <div className="sm:absolute sm:-bottom-5 sm:end-4 flex items-center gap-2.5 rounded-2xl border border-[#E5E7EB] bg-white px-3.5 py-2.5 text-[#18181B] shadow-xl">
                        <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-[#E8F5EE] text-[#0F766E]">
                            <Building2 className="h-4 w-4" />
                        </span>
                        <div className="min-w-0 text-start">
                            <p className="truncate text-[11px] font-bold text-zinc-500">تغطية المدن</p>
                            <p className="truncate text-sm font-black text-[#19326A] tabular-nums">{totalCities || 1}+ محافظة</p>
                        </div>
                    </div>
                </div>

                {/* Floating Verified Seal Top-End */}
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute -top-4 end-3 hidden items-center gap-1.5 rounded-full border border-[#E68A2E]/40 bg-[#122550] px-3 py-1.5 text-[11px] font-extrabold text-white shadow-lg sm:inline-flex"
                    style={reduceMotion ? undefined : { transform: 'translateZ(50px)' }}
                >
                    <Sparkles className="h-3.5 w-3.5 text-[#E68A2E]" />
                    <span>تطابق ذكي بالمعايير</span>
                    <BadgeCheck className="h-3.5 w-3.5 text-emerald-400" />
                </div>
            </motion.div>
        </div>
    );
}
