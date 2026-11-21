import React, { useEffect, useMemo, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import {
    ArrowLeft,
    Building2,
    Compass,
    Home,
    MapPin,
    Search,
    ShieldCheck,
    Sparkles,
    Users,
    Zap,
} from 'lucide-react';
import { publicApi } from '../../api/modules/publicApi';
import { useAppConfig } from '../../contexts/AppContext';
import AdCard from '../../components/ui/AdCard';
import SkeletonCard from '../../components/ui/SkeletonCard';

const FALLBACK_PARTNERS = [
    { id: 'p1', name: 'EMAAR', logo: '/images/partners/emaar.svg', website: 'https://emaar.com' },
    { id: 'p2', name: 'MOUNTAIN VIEW', logo: '/images/partners/mountain-view.svg', website: 'https://mountainviewegypt.com' },
    { id: 'p3', name: 'HASSAN ALLAM', logo: '/images/partners/hassan-allam.svg', website: 'https://hassanallam.com' },
    { id: 'p4', name: 'CITY EDGE', logo: '/images/partners/city-edge.svg', website: 'https://cityedgedevelopments.com' },
    { id: 'p5', name: 'PALM HILLS', logo: '/images/partners/palm-hills.svg', website: 'https://palmhillsdevelopments.com' },
    { id: 'p6', name: 'OUD الشرقيون', logo: '/images/partners/oud.svg', website: 'https://oud-egypt.com' },
    { id: 'p7', name: 'معمار المرشدى', logo: '/images/partners/marshady.svg', website: 'https://morshedy.com' },
    { id: 'p8', name: 'SODIC', logo: '/images/partners/sodic.svg', website: 'https://sodic.com' },
];

const CITY_CARDS = [
    { id: 1, name: 'القاهرة', image: '/images/cities/cairo.png', adsCount: '+1,234 إعلان متاح' },
    { id: 2, name: 'الأسكندرية', image: '/images/cities/alexandria.png', adsCount: '+1,234 إعلان متاح' },
    { id: 3, name: 'الجيزة', image: '/images/cities/giza.png', adsCount: '+1,234 إعلان متاح' },
];

export default function HomePage() {
    const navigate = useNavigate();
    const { marketplaces } = useAppConfig();
    const [homeData, setHomeData] = useState(null);
    const [loading, setLoading] = useState(true);
    const [activeMpSlug, setActiveMpSlug] = useState('all');

    // Hero search state
    const [searchQ, setSearchQ] = useState('');
    const [searchMp, setSearchMp] = useState('');

    useEffect(() => {
        let mounted = true;
        setLoading(true);
        publicApi
            .getHome()
            .then((res) => {
                if (mounted) setHomeData(res?.data || {});
            })
            .catch(() => {
                if (mounted) setHomeData({});
            })
            .finally(() => {
                if (mounted) setLoading(false);
            });
        return () => {
            mounted = false;
        };
    }, []);

    const handleSearchSubmit = (e) => {
        e.preventDefault();
        const params = new URLSearchParams();
        if (searchQ.trim()) params.set('q', searchQ.trim());
        if (searchMp) {
            navigate(`/m/${searchMp}?${params.toString()}`);
            return;
        }
        navigate(`/search?${params.toString()}`);
    };

    const allHomeAds = useMemo(() => {
        const byMp = (homeData?.ads_by_marketplace || []).flatMap((g) =>
            (g.ads || []).map((ad) => ({
                ...ad,
                marketplace_name: g.name,
                marketplace_slug: g.slug,
            }))
        );
        const nearby = homeData?.latest_nearby_ads || [];
        const map = new Map();
        [...byMp, ...nearby].forEach((ad) => {
            if (ad?.id && !map.has(ad.id)) map.set(ad.id, ad);
        });
        return Array.from(map.values());
    }, [homeData]);

    // Featured ads filtered by active tab - STRICTLY 2 ROWS (8 ads in 4-column grid)
    const featuredAds = useMemo(() => {
        const raw = homeData?.featured_ads || [];
        let list = [];
        if (raw.length > 0 && Array.isArray(raw[0]?.ads)) {
            if (activeMpSlug === 'all') {
                list = raw.flatMap((group) =>
                    (group.ads || []).map((ad) => ({
                        ...ad,
                        is_featured: true,
                        marketplace_name: group.name,
                        marketplace_slug: group.slug,
                    }))
                );
            } else if (activeMpSlug === 'expats') {
                list = allHomeAds
                    .filter((ad) => ad.is_for_expats || ad.is_for_students || ad.marketplace_slug === 'expats')
                    .map((ad) => ({ ...ad, is_featured: true }));
            } else if (activeMpSlug === 'rooms') {
                list = allHomeAds
                    .filter((ad) => ad.is_room_rental || ad.marketplace_slug === 'rooms')
                    .map((ad) => ({ ...ad, is_featured: true }));
            } else if (activeMpSlug === 'direct-owner') {
                list = allHomeAds
                    .filter((ad) => ad.is_direct_owner_verified || ad.ownership_verified)
                    .map((ad) => ({ ...ad, is_featured: true }));
            } else {
                const match = raw.find((g) => g.slug === activeMpSlug);
                list = (match?.ads || []).map((ad) => ({
                    ...ad,
                    is_featured: true,
                    marketplace_name: match?.name,
                    marketplace_slug: match?.slug,
                }));
            }
        } else {
            if (activeMpSlug === 'all') {
                list = raw;
            } else if (activeMpSlug === 'expats') {
                list = allHomeAds.filter((ad) => ad.is_for_expats || ad.is_for_students);
            } else if (activeMpSlug === 'rooms') {
                list = allHomeAds.filter((ad) => ad.is_room_rental);
            } else if (activeMpSlug === 'direct-owner') {
                list = allHomeAds.filter((ad) => ad.is_direct_owner_verified || ad.ownership_verified);
            } else {
                list = raw.filter((ad) => ad.marketplace_slug === activeMpSlug);
            }
        }

        // Fill up to ensure 8 cards (exactly 2 rows)
        if (list.length < 8) {
            const existingIds = new Set(list.map((a) => a.id));
            const extras = allHomeAds
                .filter((a) => {
                    if (existingIds.has(a.id)) return false;
                    if (activeMpSlug === 'all') return true;
                    if (activeMpSlug === 'expats') return a.is_for_expats || a.is_for_students;
                    if (activeMpSlug === 'rooms') return a.is_room_rental;
                    if (activeMpSlug === 'direct-owner') return a.is_direct_owner_verified || a.ownership_verified;
                    return a.marketplace_slug === activeMpSlug;
                })
                .map((a) => ({ ...a, is_featured: Boolean(a.is_featured ?? true) }));
            list = [...list, ...extras];
        }

        // EXACTLY 2 ROWS (8 ads in 4-column desktop layout)
        return list.slice(0, 8);
    }, [homeData, activeMpSlug, allHomeAds]);

    const partners = useMemo(() => {
        const apiPartners = homeData?.featured_partners || [];
        if (apiPartners.length > 0) {
            return apiPartners.map((p) => ({
                ...p,
                logo: p.logo || `/images/partners/${p.name.toLowerCase().replace(/\s+/g, '-')}.svg`,
            }));
        }
        return FALLBACK_PARTNERS;
    }, [homeData]);

    const duplicatedPartners = useMemo(() => {
        if (!partners || partners.length === 0) return [];
        // Ensure at least 16 cards per track so total width is > 3,200px (covers up to 4K displays with zero gap)
        const repeats = Math.max(2, Math.ceil(16 / partners.length));
        return Array.from({ length: repeats }, () => partners).flat();
    }, [partners]);

    const topBanner = homeData?.top_banners?.[0] || {
        image: '/images/promo-banner.png',
        link: '/m/real-estate',
        title: 'شاليهات وفيلات زهرة - الساحل الشمالي',
    };

    const midBanner = homeData?.mid_banners?.[0] || {
        image: '/images/promo-banner.png',
        link: '/search?is_for_expats=1',
        title: 'سكن المغتربين والطلبة مع ضمان منصة إيجاركو',
    };

    // Category sections for "تصفح حسب الفئة"
    const categorySections = useMemo(() => {
        const fromApi = homeData?.ads_by_marketplace || [];
        if (fromApi.length > 0) return fromApi;

        return [
            { slug: 'real-estate', name: 'العقارات السكنية', ads: allHomeAds.filter((a) => a.marketplace_slug === 'real-estate').slice(0, 4) },
            { slug: 'hotels', name: 'الفنادق والمنتجعات', ads: allHomeAds.filter((a) => a.marketplace_slug === 'hotels').slice(0, 4) },
            { slug: 'cars', name: 'السيارات ووسائل النقل', ads: allHomeAds.filter((a) => a.marketplace_slug === 'cars').slice(0, 4) },
            { slug: 'expats', name: 'سكن للمغتربين والطلبة', ads: allHomeAds.filter((a) => a.is_for_expats || a.marketplace_slug === 'expats').slice(0, 4) },
        ];
    }, [homeData, allHomeAds]);

    return (
        <div className="min-h-screen bg-[#F8F9FC]">
            {/* 1. COMPACT REAL PHOTOGRAPHY HERO SECTION */}
            <section className="relative overflow-hidden bg-[#09152B] py-10 sm:py-14 text-white">
                {/* High-Resolution Luxury Modern Villa Background */}
                <img
                    src="/images/hero-bg.jpg"
                    alt=""
                    aria-hidden="true"
                    className="pointer-events-none absolute inset-0 h-full w-full select-none object-cover object-center"
                />
                {/* Sleek Dark Navy Overlay with Crisp Readability */}
                <div className="absolute inset-0 bg-gradient-to-b from-[#09152B]/85 via-[#0F2248]/80 to-[#19326A]/90 backdrop-blur-[0.5px]" />

                <div className="relative z-10 mx-auto max-w-4xl px-4 text-center sm:px-6">
                    {/* Live Badge */}
                    <div className="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3.5 py-1 text-xs font-bold text-white shadow-md backdrop-blur-md">
                        <span className="h-2 w-2 rounded-full bg-emerald-400 animate-pulse" />
                        <span>المنصة الأولى الموثقة للإيجارات فقط في مصر</span>
                    </div>

                    {/* Headline */}
                    <h1 className="mt-3 text-2xl font-black leading-tight sm:text-4xl lg:text-5xl">
                        ابحث عن <span className="text-[#E68A2E]">أفضل الإيجارات</span> بسهولة
                    </h1>
                    <p className="mx-auto mt-2 max-w-2xl text-xs font-medium text-slate-200 sm:text-sm">
                        منصتك الموثوقة للعثور على العقارات، الشاليهات، الغرف المستقلة، الفنادق، والسيارات
                    </p>

                    {/* Compact Unified Search Box */}
                    <form
                        onSubmit={handleSearchSubmit}
                        className="mx-auto mt-6 flex max-w-3xl flex-col items-stretch gap-2 rounded-2xl bg-white p-2.5 text-[#18181B] shadow-2xl sm:flex-row sm:items-center sm:gap-2.5"
                    >
                        {/* Category Select */}
                        <div className="flex items-center gap-2 rounded-xl bg-zinc-50 px-3 py-2 sm:w-52 sm:bg-transparent sm:py-0">
                            <Building2 className="h-4 w-4 shrink-0 text-[#19326A]" />
                            <select
                                value={searchMp}
                                onChange={(e) => setSearchMp(e.target.value)}
                                className="w-full cursor-pointer bg-transparent text-xs font-bold text-zinc-800 outline-none sm:text-sm"
                            >
                                <option value="">كل الفئات والأسواق</option>
                                {marketplaces.map((mp) => (
                                    <option key={mp.id} value={mp.slug}>
                                        {mp.name}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div className="hidden h-8 w-px bg-zinc-200 sm:block" />

                        {/* Location / Keyword Input */}
                        <div className="relative flex flex-1 items-center rounded-xl bg-zinc-50 px-3 py-1 sm:bg-transparent sm:py-0">
                            <MapPin className="h-4 w-4 shrink-0 text-zinc-400" />
                            <input
                                type="text"
                                value={searchQ}
                                onChange={(e) => setSearchQ(e.target.value)}
                                placeholder="المدينة، المنطقة (التجمع، زايد، المعادي...) أو اسم الوحدة"
                                className="h-10 w-full bg-transparent px-2.5 text-xs font-semibold text-zinc-800 placeholder-zinc-400 outline-none sm:text-sm"
                            />
                        </div>

                        {/* Search + AI Matching Buttons */}
                        <div className="flex items-center gap-2">
                            <button
                                type="submit"
                                className="flex h-11 flex-1 items-center justify-center gap-2 rounded-xl bg-[#19326A] px-7 text-xs font-bold text-white shadow-md transition hover:bg-[#122550] sm:flex-none sm:text-sm"
                            >
                                <Search className="h-4 w-4" />
                                <span>بحث</span>
                            </button>

                            <Link
                                to="/matching"
                                className="flex h-11 items-center justify-center gap-1.5 rounded-xl border border-amber-200 bg-amber-50 px-3.5 text-xs font-extrabold text-[#C9731C] transition hover:bg-amber-100"
                                title="ابحث بالمواصفات الطبيعية عبر الذكاء الاصطناعي"
                            >
                                <Sparkles className="h-3.5 w-3.5 text-[#E68A2E]" />
                                <span className="hidden sm:inline">تطابق ذكي</span>
                            </Link>
                        </div>
                    </form>

                    {/* Popular Chips with Smart Filters */}
                    <div className="mx-auto mt-4 flex max-w-3xl flex-wrap items-center justify-center gap-2 text-xs">
                        <span className="font-semibold text-slate-300">الأكثر بحثاً:</span>
                        {[
                            { label: 'شقق في القاهرة', to: '/search?q=القاهرة' },
                            { label: 'فيلات كمبوند', to: '/search?q=كمبوند' },
                            { label: 'شاليهات الساحل', to: '/search?q=الساحل' },
                            { label: 'سكن للمغتربين', to: '/search?is_for_expats=1' },
                            { label: 'مالك مباشر فقط', to: '/search?direct_owner_only=1' },
                            { label: 'غرف بضمان المنصة', to: '/rooms' },
                        ].map((chip) => (
                            <Link
                                key={chip.label}
                                to={chip.to}
                                className="rounded-lg bg-white/10 px-3 py-1 font-semibold text-white backdrop-blur-xs transition hover:bg-white hover:text-[#19326A]"
                            >
                                {chip.label}
                            </Link>
                        ))}
                    </div>
                </div>
            </section>

            {/* 2. FULL-WIDTH FEATURED ADS — EXACTLY 2 ROWS (8 ADS) */}
            <section className="w-full px-4 py-10 sm:px-8 md:px-12 lg:px-14 xl:px-16 2xl:px-20">
                <div className="text-center">
                    <h2 className="text-2xl font-black text-[#19326A] sm:text-3xl lg:text-4xl">
                        الإعلانات <span className="text-[#E68A2E]">المميزة</span>
                    </h2>
                    <p className="mt-1.5 text-xs font-semibold text-zinc-500 sm:text-sm">
                        اكتشف أفضل الوحدات المختارة بعناية والموثقة بضمان منصة إيجاركو
                    </p>

                    {/* Filter Tabs with Integrated New Features */}
                    <div className="mt-5 inline-flex flex-wrap items-center justify-center gap-1.5 rounded-2xl border border-zinc-200/80 bg-white p-1.5 shadow-xs">
                        {[
                            { slug: 'all', name: 'كل الإعلانات' },
                            { slug: 'real-estate', name: 'عقارات سكنية' },
                            { slug: 'expats', name: 'سكن للمغتربين والطلبة' },
                            { slug: 'rooms', name: 'إيجار بالغرفة' },
                            { slug: 'direct-owner', name: 'مالك مباشر فقط' },
                            { slug: 'hotels', name: 'فنادق وشاليهات' },
                            { slug: 'cars', name: 'سيارات' },
                        ].map((tab) => {
                            const isActive = activeMpSlug === tab.slug;
                            return (
                                <button
                                    key={tab.slug}
                                    type="button"
                                    onClick={() => setActiveMpSlug(tab.slug)}
                                    className={`rounded-xl px-4 py-2 text-xs font-bold transition sm:text-sm ${
                                        isActive
                                            ? 'bg-[#EAEFF8] text-[#19326A] shadow-2xs'
                                            : 'text-zinc-600 hover:text-zinc-900'
                                    }`}
                                >
                                    {tab.name}
                                </button>
                            );
                        })}
                    </div>
                </div>

                {/* Exactly 2 Rows: 4 columns x 2 rows = 8 ads */}
                <div className="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    {loading
                        ? Array.from({ length: 8 }).map((_, i) => <SkeletonCard key={i} />)
                        : featuredAds.map((ad, idx) => <AdCard key={ad.id} ad={ad} index={idx} />)}
                </div>

                <div className="mt-8 text-center">
                    <Link
                        to={activeMpSlug !== 'all' ? `/m/${activeMpSlug}` : '/search'}
                        className="inline-flex items-center gap-2 rounded-xl bg-[#19326A] px-8 py-2.5 text-xs font-bold text-white shadow-md transition hover:bg-[#122550] sm:text-sm"
                    >
                        <span>عرض المزيد من الإعلانات</span>
                        <ArrowLeft className="h-4 w-4" />
                    </Link>
                </div>
            </section>

            {/* 3. TOP PROMOTIONAL BANNER */}
            <section className="w-full px-4 py-3 sm:px-8 md:px-12 lg:px-14 xl:px-16 2xl:px-20">
                <Link
                    to={topBanner.link || '/m/real-estate'}
                    className="group relative block h-56 w-full overflow-hidden rounded-2xl bg-[#19326A] shadow-lg transition-transform duration-300 hover:-translate-y-0.5 hover:shadow-xl sm:h-72 md:h-80"
                >
                    <img
                        src={topBanner.image || '/images/promo-banner.png'}
                        alt={topBanner.title || 'بانر ترويجي'}
                        className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.01]"
                        loading="lazy"
                    />
                    <div className="absolute bottom-4 end-6 flex items-center gap-1.5 rounded-full bg-black/40 px-3 py-1 backdrop-blur-xs">
                        <span className="h-1.5 w-6 rounded-full bg-white" />
                        <span className="h-1.5 w-2 rounded-full bg-white/40" />
                        <span className="h-1.5 w-2 rounded-full bg-white/40" />
                    </div>
                </Link>
            </section>

            {/* 4. SEAMLESS DUAL-TRACK INFINITE MARQUEE PARTNERS */}
            <section className="relative overflow-hidden border-y border-zinc-200/60 bg-[#FAF8F2] py-8">
                <div className="mb-5 text-center">
                    <h2 className="text-xl font-black text-[#19326A] sm:text-2xl">
                        <span className="text-[#E68A2E]">شركاؤنا</span> المميزون
                    </h2>
                    <p className="mt-1 text-xs font-semibold text-zinc-500">
                        نعتز بشراكتنا مع كبرى شركات التطوير العقاري وإدارة الأصول في مصر
                    </p>
                </div>

                {/* Fade edges */}
                <div className="pointer-events-none absolute inset-y-0 start-0 z-10 w-16 bg-gradient-to-r from-[#FAF8F2] to-transparent sm:w-28" />
                <div className="pointer-events-none absolute inset-y-0 end-0 z-10 w-16 bg-gradient-to-l from-[#FAF8F2] to-transparent sm:w-28" />

                {/* Continuous Dual-Track Infinite Loop — Never Gaps */}
                <div className="marquee-container flex overflow-hidden py-2" dir="ltr">
                    {/* Track 1 */}
                    <div className="animate-marquee-loop flex shrink-0 items-center gap-6 pe-6">
                        {duplicatedPartners.map((partner, idx) => (
                            <Link
                                key={`t1-${partner.id || partner.name}-${idx}`}
                                to={partner.website || (partner.vendor_profile_id ? `/vendors/${partner.vendor_profile_id}` : '/search')}
                                target={partner.website ? '_blank' : '_self'}
                                rel="noopener noreferrer"
                                className="flex h-16 min-w-[180px] shrink-0 items-center justify-center rounded-xl border border-zinc-200/80 bg-white px-5 py-2.5 shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:border-[#19326A] hover:shadow-md"
                            >
                                {partner.logo ? (
                                    <img
                                        src={partner.logo}
                                        alt={partner.name}
                                        className="h-9 w-auto max-w-[140px] object-contain"
                                        loading="lazy"
                                    />
                                ) : (
                                    <span className="text-xs font-black tracking-wide text-[#19326A]">{partner.name}</span>
                                )}
                            </Link>
                        ))}
                    </div>

                    {/* Track 2 (Immediately follows Track 1 for seamless infinite stream) */}
                    <div className="animate-marquee-loop flex shrink-0 items-center gap-6 pe-6" aria-hidden="true">
                        {duplicatedPartners.map((partner, idx) => (
                            <Link
                                key={`t2-${partner.id || partner.name}-${idx}`}
                                to={partner.website || (partner.vendor_profile_id ? `/vendors/${partner.vendor_profile_id}` : '/search')}
                                target={partner.website ? '_blank' : '_self'}
                                rel="noopener noreferrer"
                                tabIndex={-1}
                                className="flex h-16 min-w-[180px] shrink-0 items-center justify-center rounded-xl border border-zinc-200/80 bg-white px-5 py-2.5 shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:border-[#19326A] hover:shadow-md"
                            >
                                {partner.logo ? (
                                    <img
                                        src={partner.logo}
                                        alt={partner.name}
                                        className="h-9 w-auto max-w-[140px] object-contain"
                                        loading="lazy"
                                    />
                                ) : (
                                    <span className="text-xs font-black tracking-wide text-[#19326A]">{partner.name}</span>
                                )}
                            </Link>
                        ))}
                    </div>
                </div>
            </section>

            {/* 5. FULL-WIDTH BROWSE BY CATEGORY */}
            {categorySections.length > 0 && (
                <section className="w-full space-y-14 px-4 py-10 sm:px-8 md:px-12 lg:px-14 xl:px-16 2xl:px-20">
                    <div className="text-center">
                        <h2 className="text-2xl font-black text-[#19326A] sm:text-3xl lg:text-4xl">
                            تصفح <span className="text-[#E68A2E]">حسب الفئة</span>
                        </h2>
                        <p className="mt-1.5 text-xs font-semibold text-zinc-500 sm:text-sm">
                            اختر السوق المناسب واستكشف آلاف الوحدات المعروضة للإيجار مباشرة
                        </p>
                    </div>

                    {categorySections.map((group) => {
                        const groupAds =
                            group.ads && group.ads.length > 0
                                ? group.ads.slice(0, 4)
                                : allHomeAds.filter((a) => a.marketplace_slug === group.slug).slice(0, 4);

                        return (
                            <div key={group.id || group.slug}>
                                <div className="mb-4 flex items-center justify-between border-b border-zinc-200/70 pb-3">
                                    <h3 className="text-xl font-extrabold text-[#19326A]">{group.name}</h3>
                                    <Link
                                        to={`/m/${group.slug}`}
                                        className="flex items-center gap-1 text-xs font-bold text-[#E68A2E] transition hover:text-[#C9731C] sm:text-sm"
                                    >
                                        <span>عرض الكل</span>
                                        <ArrowLeft className="h-4 w-4" />
                                    </Link>
                                </div>

                                <div className="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                                    {groupAds.length > 0
                                        ? groupAds.map((ad, idx) => (
                                              <AdCard
                                                  key={ad.id}
                                                  ad={{ ...ad, marketplace_name: group.name, marketplace_slug: group.slug }}
                                                  index={idx}
                                              />
                                          ))
                                        : Array.from({ length: 4 }).map((_, i) => <SkeletonCard key={i} />)}
                                </div>

                                <div className="mt-6 text-center">
                                    <Link
                                        to={`/m/${group.slug}`}
                                        className="inline-flex items-center gap-2 rounded-xl bg-[#19326A] px-7 py-2 text-xs font-bold text-white transition hover:bg-[#122550] sm:text-sm"
                                    >
                                        <span>عرض المزيد من {group.name}</span>
                                        <ArrowLeft className="h-3.5 w-3.5" />
                                    </Link>
                                </div>
                            </div>
                        );
                    })}
                </section>
            )}

            {/* 6. MID PROMOTIONAL BANNER */}
            <section className="w-full px-4 py-3 sm:px-8 md:px-12 lg:px-14 xl:px-16 2xl:px-20">
                <Link
                    to={midBanner.link || '/search?is_for_expats=1'}
                    className="group relative block h-56 w-full overflow-hidden rounded-2xl bg-[#0E1E45] shadow-lg transition-transform duration-300 hover:-translate-y-0.5 hover:shadow-xl sm:h-72 md:h-80"
                >
                    <img
                        src={midBanner.image || '/images/promo-banner.png'}
                        alt={midBanner.title || 'بانر إعلاني'}
                        className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.01]"
                        loading="lazy"
                    />
                    <div className="absolute bottom-4 end-6 flex items-center gap-1.5 rounded-full bg-black/40 px-3 py-1 backdrop-blur-xs">
                        <span className="h-1.5 w-6 rounded-full bg-white" />
                        <span className="h-1.5 w-2 rounded-full bg-white/40" />
                        <span className="h-1.5 w-2 rounded-full bg-white/40" />
                    </div>
                </Link>
            </section>

            {/* 7. NEARBY REGIONS & CITIES */}
            <section className="w-full px-4 py-12 sm:px-8 md:px-12 lg:px-14 xl:px-16 2xl:px-20">
                <div className="text-center">
                    <h2 className="text-2xl font-black text-[#19326A] sm:text-3xl lg:text-4xl">
                        تصفح أحدث الإعلانات في <span className="text-[#E68A2E]">أقرب المناطق ليك</span>
                    </h2>
                    <p className="mt-1.5 text-xs font-semibold text-zinc-500 sm:text-sm">
                        استكشف أشهر المدن والمحافظات ذات الكثافة والطلب الإيجاري العالي
                    </p>
                </div>

                <div className="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-3">
                    {CITY_CARDS.map((city) => (
                        <Link
                            key={city.id}
                            to={`/search?city_id=${city.id}`}
                            className="group relative flex h-60 items-end justify-center overflow-hidden rounded-2xl bg-zinc-900 p-6 text-center text-white shadow-md transition-transform duration-300 hover:-translate-y-1 hover:shadow-xl sm:h-64"
                        >
                            <img
                                src={city.image}
                                alt={city.name}
                                loading="lazy"
                                className="absolute inset-0 h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                            />
                            <div className="absolute inset-0 bg-gradient-to-t from-black/85 via-black/25 to-transparent" />
                            <div className="relative z-10">
                                <p className="text-2xl font-black sm:text-3xl">{city.name}</p>
                                <p className="mt-1 text-xs font-semibold text-slate-200 tabular-nums">{city.adsCount}</p>
                            </div>
                        </Link>
                    ))}
                </div>
            </section>
        </div>
    );
}
