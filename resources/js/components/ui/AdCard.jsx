import React, { useRef, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { motion, useMotionValue, useReducedMotion, useSpring } from 'motion/react';
import {
    Armchair,
    ArrowUpLeft,
    BadgeCheck,
    Bath,
    BedDouble,
    Building2,
    Car,
    Compass,
    Flag,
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
    'real-estate': 'bg-[#19326A]',
    real_estate: 'bg-[#19326A]',
    apartments: 'bg-[#19326A]',
    hotels: 'bg-[#0F766E]',
    cars: 'bg-[#C9731C]',
    expats: 'bg-[#1D4E4E]',
    student_housing: 'bg-[#1D4E4E]',
    projects: 'bg-[#122550]',
    ateliers: 'bg-[#9A3412]',
};

const PRICE_UNIT_LABELS = {
    daily: 'يوم',
    weekly: 'أسبوع',
    monthly: 'شهر',
    yearly: 'سنة',
};

const PROPERTY_TYPE_LABELS = {
    apartment: 'شقة سكنية',
    studio: 'استوديو',
    villa: 'فيلا مستقلة',
    duplex: 'دوبلكس',
    room: 'غرفة خاصة',
    chalet: 'شاليه',
    office: 'مكتب إداري',
    shop: 'محل تجاري',
};

function buildSpecs(ad) {
    const specs = [];
    const isCar = ad?.marketplace_slug === 'cars' || ad?.category_slug === 'cars';

    if (isCar) {
        if (ad?.car_brand || ad?.brand) {
            specs.push({ id: 'brand', icon: Car, label: String(ad.car_brand || ad.brand) });
        }
        if (ad?.model_year || ad?.year) {
            specs.push({ id: 'year', icon: Sparkles, label: `موديل ${ad.model_year || ad.year}` });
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
            const bedUnit = isExpatOrStudent ? 'سرير' : bedCount > 2 && bedCount <= 10 ? 'غرف' : 'غرفة';
            specs.push({ id: 'beds', icon: BedDouble, label: `${bedCount} ${bedUnit}` });
        }

        const bathCount = Number(ad?.bathrooms_count ?? 0);
        if (bathCount > 0) {
            specs.push({ id: 'baths', icon: Bath, label: `${bathCount} حمام` });
        }

        const areaNum = Number(ad?.area_sqm ?? 0);
        if (areaNum > 0) {
            specs.push({ id: 'area', icon: Maximize2, label: `${areaNum} م²` });
        }

        if (specs.length < 3 && ad?.is_furnished !== undefined && ad?.is_furnished !== null) {
            specs.push({ id: 'furnished', icon: Armchair, label: ad.is_furnished ? 'مفروش' : 'غير مفروش' });
        }

        if (specs.length < 3 && ad?.property_type) {
            specs.push({
                id: 'property_type',
                icon: Building2,
                label: PROPERTY_TYPE_LABELS[ad.property_type] || ad.property_type,
            });
        }
    }

    if (specs.length === 0) {
        specs.push(
            { id: 'category', icon: Building2, label: ad?.marketplace_name || ad?.category_name || 'وحدة معتمدة' },
            { id: 'location', icon: MapPin, label: ad?.city_name || 'مصر' },
            { id: 'status', icon: ShieldCheck, label: 'متاح للحجز' }
        );
    }

    return specs.slice(0, 3);
}

export default function AdCard({ ad, index = 0, viewMode = 'grid', onToggleSave }) {
    const navigate = useNavigate();
    const reduceMotion = useReducedMotion();
    const cardRef = useRef(null);
    const { user, isAdSaved, setAdSavedState } = useAuth();
    const [saving, setSaving] = useState(false);
    const [avatarError, setAvatarError] = useState(false);

    const tiltX = useMotionValue(0);
    const tiltY = useMotionValue(0);
    const springX = useSpring(tiltX, { stiffness: 220, damping: 24, mass: 0.5 });
    const springY = useSpring(tiltY, { stiffness: 220, damping: 24, mass: 0.5 });

    const handleCardPointerMove = (e) => {
        if (reduceMotion || e.pointerType !== 'mouse' || !cardRef.current) return;
        const rect = cardRef.current.getBoundingClientRect();
        const px = (e.clientX - rect.left) / rect.width - 0.5;
        const py = (e.clientY - rect.top) / rect.height - 0.5;
        tiltY.set(px * 6);
        tiltX.set(-py * 5);
    };

    const handleCardPointerLeave = () => {
        tiltX.set(0);
        tiltY.set(0);
    };

    const saved = Boolean(user ? isAdSaved(ad?.id) : ad?.is_saved);

    const imageSrc = ad?.main_image || ad?.image || '/images/placeholder-unit.jpg';
    const priceLabel = Number(ad?.price || 0).toLocaleString('ar-EG');
    const unitLabel = PRICE_UNIT_LABELS[ad?.price_unit] || ad?.price_unit || 'شهر';
    const isDirectOwner = Boolean(
        ad?.ownership_verified || ad?.is_direct_owner_verified || ad?.vendor?.is_direct_owner_verified
    );
    const isVerifiedListing = Boolean(ad?.is_verified_listing);
    const isVerified = Boolean(
        ad?.vendor_is_verified ?? ad?.vendor?.is_verified ?? ad?.is_verified ?? false
    );
    const ownerName = ad?.vendor_name || ad?.vendor?.display_name || ad?.user_name || ad?.user?.name || 'معلن إيجاركو';
    const ownerAvatar = ad?.user_avatar || ad?.vendor?.logo_url || ad?.vendor?.logo || ad?.user?.avatar_url || ad?.user?.avatar;
    const categoryBadgeColor = BADGE_PALETTE[ad?.marketplace_slug] || 'bg-[#19326A]';
    const locationText = [ad?.area_name, ad?.city_name].filter(Boolean).join('، ') || 'القاهرة';
    const rawUpdated = ad?.availability_updated_at || ad?.last_availability_confirmed_at || ad?.updated_at || ad?.created_at;
    const dateText = rawUpdated ? String(rawUpdated).slice(0, 10) : 'حديثاً';
    const specs = buildSpecs(ad);

    const handleImgError = (e) => {
        e.currentTarget.onerror = null;
        e.currentTarget.src = '/images/placeholder-unit.jpg';
    };

    const handleSave = async (e) => {
        e.preventDefault();
        e.stopPropagation();
        if (!user) {
            navigate('/login');
            return;
        }
        if (saving) return;
        setSaving(true);
        try {
            const res = await adsApi.toggleSave(ad.id);
            const nextSaved = Boolean(res?.data?.saved ?? !saved);
            setAdSavedState(ad.id, nextSaved);
            if (typeof onToggleSave === 'function') {
                onToggleSave(ad.id, nextSaved);
            }
        } catch {
            // Ignore transient error
        } finally {
            setSaving(false);
        }
    };

    const motionProps = {
        initial: reduceMotion ? false : { opacity: 0, y: 12 },
        animate: { opacity: 1, y: 0 },
        transition: { duration: 0.24, delay: Math.min(index * 0.035, 0.25), ease: [0.22, 1, 0.36, 1] },
        style: reduceMotion
            ? undefined
            : {
                  transformPerspective: 1000,
                  rotateX: springX,
                  rotateY: springY,
              },
    };

    const hasVirtualTour = Boolean(ad?.virtual_tour_url);

    const renderMediaBadges = (bottomClass) => (
        <>
            {Boolean(ad.is_featured) && (
                <span className="absolute start-0 top-0 inline-flex items-center gap-1 rounded-ee-2xl bg-gradient-to-l from-[#E68A2E] to-[#C9731C] px-3.5 py-1 text-[11px] font-extrabold text-white shadow">
                    <Sparkles className="h-3 w-3" />
                    مميز
                </span>
            )}

            {hasVirtualTour && (
                <span
                    className={`absolute start-3 ${Boolean(ad.is_featured) ? 'top-9' : 'top-3'} inline-flex items-center gap-1 rounded-full bg-[#122550]/90 px-2.5 py-1 text-[10px] font-extrabold text-white shadow`}
                >
                    <Compass className="h-3 w-3 text-[#E68A2E]" />
                    جولة 360°
                </span>
            )}

            <button
                type="button"
                onClick={handleSave}
                aria-label={saved ? 'إزالة من المحفوظات' : 'حفظ الإعلان'}
                className={`absolute end-3 top-3 flex h-8 w-8 items-center justify-center rounded-full bg-white/95 shadow-sm transition hover:scale-105 ${
                    saved ? 'text-rose-600' : 'text-zinc-700'
                }`}
            >
                <Heart className={`h-4 w-4 ${saved ? 'fill-current' : ''}`} />
            </button>

            <span
                className={`absolute ${bottomClass} start-3 inline-flex items-center gap-1 rounded-lg px-3 py-1 text-[11px] font-bold text-white shadow ${categoryBadgeColor}`}
            >
                <Building2 className="h-3 w-3" />
                {ad.marketplace_name || ad.category_name || 'عقارات'}
            </span>
        </>
    );

    const renderSpecsBar = (dense = false) => (
        <div
            className={`flex items-center ${dense ? 'justify-between border-t border-zinc-100 pt-2.5 text-[11px]' : 'gap-4 text-xs'} font-semibold text-zinc-600 tabular-nums`}
        >
            {specs.map((spec) => {
                const IconComponent = spec.icon;
                return (
                    <span key={spec.id} className="inline-flex items-center gap-1">
                        <IconComponent className={`${dense ? 'h-3.5 w-3.5' : 'h-4 w-4'} shrink-0 text-[#E68A2E]`} />
                        <span className="truncate">{spec.label}</span>
                    </span>
                );
            })}
        </div>
    );

    if (viewMode === 'list') {
        return (
            <motion.article
                ref={cardRef}
                onPointerMove={handleCardPointerMove}
                onPointerLeave={handleCardPointerLeave}
                {...motionProps}
                className="group flex flex-col overflow-hidden rounded-2xl border border-[#E5E7EB] bg-white shadow-[0_8px_24px_-14px_rgba(25,50,106,0.16)] transition-[transform,border-color,box-shadow] duration-200 hover:-translate-y-0.5 hover:border-[#19326A]/35 hover:shadow-[0_18px_36px_-14px_rgba(25,50,106,0.22)] sm:flex-row"
            >
                <div className="relative aspect-[4/3] w-full shrink-0 overflow-hidden bg-zinc-100 sm:h-52 sm:w-72 sm:min-w-[280px]">
                    <Link to={`/ads/${ad.id}`} className="relative block h-full w-full">
                        <img
                            src={imageSrc}
                            alt={ad.title}
                            loading="lazy"
                            decoding="async"
                            onError={handleImgError}
                            className="absolute inset-0 h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.04]"
                        />
                    </Link>
                    {renderMediaBadges('bottom-3')}
                </div>

                <div className="flex min-w-0 flex-1 flex-col justify-between p-4 sm:p-5">
                    <div>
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
                                    {isVerifiedListing && (
                                        <span className="inline-flex shrink-0 items-center gap-0.5 rounded-full bg-[#EEF2FA] px-2.5 py-0.5 text-[11px] font-bold text-[#19326A]">
                                            <BadgeCheck className="h-3 w-3" />
                                            إعلان موثّق
                                        </span>
                                    )}
                                </div>

                                <div className="mt-1.5 flex items-center gap-2 text-xs text-zinc-500">
                                    <MapPin className="h-3.5 w-3.5 shrink-0 text-[#E68A2E]" />
                                    <span>{locationText}</span>
                                    <span className="text-zinc-300">•</span>
                                    <span className="tabular-nums">آخر تحديث: {dateText}</span>
                                </div>
                            </div>

                            <div className="shrink-0 text-end">
                                <div className="flex items-baseline gap-1 text-[#19326A]">
                                    <span className="text-xl font-extrabold tabular-nums">{priceLabel}</span>
                                    <span className="text-xs font-bold text-zinc-600">ج.م</span>
                                </div>
                                <span className="text-[11px] font-semibold text-zinc-400">لكل {unitLabel}</span>
                            </div>
                        </div>

                        <div className="mt-3 flex items-center gap-2 text-xs font-bold text-zinc-600">
                            <div className="relative flex h-6 w-6 shrink-0 items-center justify-center overflow-hidden rounded-full bg-[#EEF2FA] text-[10px] text-[#19326A]">
                                {ownerAvatar && !avatarError ? (
                                    <img
                                        src={ownerAvatar}
                                        alt={ownerName}
                                        onError={() => setAvatarError(true)}
                                        className="h-full w-full object-cover"
                                        loading="lazy"
                                    />
                                ) : (
                                    <span>{ownerName[0]}</span>
                                )}
                            </div>
                            <span className="truncate">{ownerName}</span>
                            {isVerified && <BadgeCheck className="h-3.5 w-3.5 shrink-0 text-[#0F766E]" />}
                        </div>
                    </div>

                    <div className="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-zinc-100 pt-3">
                        {renderSpecsBar(false)}

                        <div className="flex items-center gap-2">
                            <Link
                                to={`/ads/${ad.id}#contact`}
                                className="inline-flex h-9 items-center gap-1.5 rounded-xl bg-[#19326A] px-4 text-xs font-bold text-white shadow-xs transition hover:bg-[#122550]"
                            >
                                <Phone className="h-3.5 w-3.5" />
                                <span>اتصال</span>
                            </Link>
                            <Link
                                to={`/ads/${ad.id}#report`}
                                aria-label="بلاغ عن إعلان"
                                title="بلاغ عن إعلان"
                                className="flex h-9 w-9 items-center justify-center rounded-xl border border-[#E5E7EB] bg-white text-zinc-500 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600"
                            >
                                <Flag className="h-3.5 w-3.5" />
                            </Link>
                            <Link
                                to={`/ads/${ad.id}`}
                                aria-label="عرض التفاصيل"
                                className="flex h-9 w-9 items-center justify-center rounded-xl bg-[#EEF2FA] text-[#19326A] transition hover:bg-[#DCE4F5]"
                            >
                                <ArrowUpLeft className="h-4 w-4" />
                            </Link>
                        </div>
                    </div>
                </div>
            </motion.article>
        );
    }

    return (
        <motion.article
            ref={cardRef}
            onPointerMove={handleCardPointerMove}
            onPointerLeave={handleCardPointerLeave}
            {...motionProps}
            className="group flex flex-col overflow-hidden rounded-2xl border border-[#E5E7EB] bg-white shadow-[0_10px_28px_-14px_rgba(25,50,106,0.16)] transition-[transform,border-color,box-shadow] duration-200 hover:-translate-y-1 hover:border-[#19326A]/35 hover:shadow-[0_20px_40px_-14px_rgba(25,50,106,0.25)]"
        >
            <div className="relative w-full">
                <Link to={`/ads/${ad.id}`} className="relative block aspect-[4/3] w-full overflow-hidden bg-zinc-100">
                    <img
                        src={imageSrc}
                        alt={ad.title}
                        loading="lazy"
                        decoding="async"
                        onError={handleImgError}
                        className="absolute inset-0 h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.04]"
                    />
                    <span
                        aria-hidden="true"
                        className="pointer-events-none absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-[#122550]/35 via-transparent to-transparent"
                    />
                </Link>

                {renderMediaBadges('-bottom-3')}

                <div className="absolute -bottom-4 end-3 flex items-center">
                    <div className="relative flex h-10 w-10 items-center justify-center overflow-hidden rounded-full border-2 border-white bg-[#EEF2FA] text-xs font-extrabold text-[#19326A] shadow">
                        {ownerAvatar && !avatarError ? (
                            <img
                                src={ownerAvatar}
                                alt={ownerName}
                                onError={() => setAvatarError(true)}
                                className="h-full w-full object-cover"
                                loading="lazy"
                            />
                        ) : (
                            <span>{ownerName[0]}</span>
                        )}
                    </div>
                    {isVerified && (
                        <BadgeCheck className="-ms-2.5 mt-5 h-4 w-4 rounded-full bg-white text-[#0F766E]" />
                    )}
                </div>
            </div>

            <div className="flex min-w-0 flex-1 flex-col px-4 pb-3 pt-6">
                <div className="min-w-0">
                    {(isDirectOwner || isVerifiedListing) && (
                        <div className="mb-1.5 flex flex-wrap items-center gap-1.5">
                            {isDirectOwner && (
                                <span className="inline-flex shrink-0 items-center gap-0.5 rounded-full bg-[#E8F5EE] px-2 py-0.5 text-[10px] font-bold text-[#0F5132]">
                                    <ShieldCheck className="h-2.5 w-2.5" />
                                    مالك مباشر
                                </span>
                            )}
                            {isVerifiedListing && (
                                <span className="inline-flex shrink-0 items-center gap-0.5 rounded-full bg-[#EEF2FA] px-2 py-0.5 text-[10px] font-bold text-[#19326A]">
                                    <BadgeCheck className="h-2.5 w-2.5" />
                                    موثّق
                                </span>
                            )}
                        </div>
                    )}

                    <Link
                        to={`/ads/${ad.id}`}
                        className="block truncate text-base font-extrabold text-[#18181B] transition hover:text-[#19326A]"
                    >
                        {ad.title}
                    </Link>

                    <div className="mt-1 flex items-center gap-1 text-xs text-zinc-500">
                        <MapPin className="h-3.5 w-3.5 shrink-0 text-[#E68A2E]" />
                        <span className="truncate">{locationText}</span>
                    </div>

                    <p className="mt-1 text-[11px] text-zinc-400 tabular-nums">آخر تحديث: {dateText}</p>
                </div>

                <div className="mt-3 flex flex-wrap items-center justify-between gap-2">
                    <div className="min-w-0">
                        <div className="flex items-baseline gap-1 text-[#19326A]">
                            <span className="whitespace-nowrap text-base font-black tabular-nums">{priceLabel} ج.م</span>
                            <span className="shrink-0 text-xs font-semibold text-zinc-500">/ {unitLabel}</span>
                        </div>
                    </div>

                    <div className="flex shrink-0 items-center gap-1.5">
                        <Link
                            to={`/ads/${ad.id}#contact`}
                            aria-label="اتصال"
                            className="flex h-9 w-9 items-center justify-center rounded-xl bg-[#19326A] text-white shadow-xs transition hover:bg-[#122550]"
                        >
                            <Phone className="h-4 w-4" />
                        </Link>
                        <Link
                            to={`/ads/${ad.id}#report`}
                            aria-label="بلاغ عن إعلان"
                            title="بلاغ عن إعلان"
                            className="flex h-9 w-9 items-center justify-center rounded-xl border border-[#E5E7EB] bg-white text-zinc-500 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600"
                        >
                            <Flag className="h-3.5 w-3.5" />
                        </Link>
                        <Link
                            to={`/ads/${ad.id}`}
                            aria-label="عرض التفاصيل"
                            className="flex h-9 w-9 items-center justify-center rounded-xl bg-[#EEF2FA] text-[#19326A] transition hover:bg-[#DCE4F5]"
                        >
                            <ArrowUpLeft className="h-4 w-4" />
                        </Link>
                    </div>
                </div>

                <div className="mt-3.5">{renderSpecsBar(true)}</div>
            </div>
        </motion.article>
    );
}
