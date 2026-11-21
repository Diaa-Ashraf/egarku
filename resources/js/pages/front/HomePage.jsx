import React, { useEffect, useMemo, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import {
    ArrowLeft,
    Award,
    BadgeCheck,
    BedDouble,
    Bot,
    Building2,
    CalendarCheck,
    ChevronLeft,
    ChevronRight,
    Compass,
    FileCheck2,
    Home,
    MapPin,
    Search,
    ShieldCheck,
    Sparkles,
    TrendingUp,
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
    const { marketplaces, isFeatureLive } = useAppConfig();
    const [homeData, setHomeData] = useState(null);
    const [loading, setLoading] = useState(true);
    const [activeMpSlug, setActiveMpSlug] = useState('all');

    // Hero search state
    const [searchQ, setSearchQ] = useState('');
    const [searchMp, setSearchMp] = useState('');
    const [searchTypeTab, setSearchTypeTab] = useState('real-estate');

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
        const targetMp = searchMp || (searchTypeTab !== 'all' ? searchTypeTab : '');
        if (targetMp) {
            navigate(`/m/${targetMp}?${params.toString()}`);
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
            list = activeMpSlug === 'all' ? raw : raw.filter((ad) => ad.marketplace_slug === activeMpSlug);
        }

        // Fill up to 12-15 ads so wide full-width screens look rich and complete
        if (list.length < 10) {
            const existingIds = new Set(list.map((a) => a.id));
            const extras = allHomeAds
                .filter((a) => !existingIds.has(a.id) && (activeMpSlug === 'all' || a.marketplace_slug === activeMpSlug))
                .map((a) => ({ ...a, is_featured: Boolean(a.is_featured ?? true) }));
            list = [...list, ...extras];
        }

        return list.slice(0, 15);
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

    // Duplicated partners for seamless infinite marquee loop
    const marqueePartners = useMemo(() => [...partners, ...partners], [partners]);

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
            { slug: 'real-estate', name: 'العقارات السكنية', ads: allHomeAds.filter((a) => a.marketplace_slug === 'real-estate').slice(0, 5) },
            { slug: 'hotels', name: 'الفنادق والمنتجعات', ads: allHomeAds.filter((a) => a.marketplace_slug === 'hotels').slice(0, 5) },
            { slug: 'cars', name: 'السيارات ووسائل النقل', ads: allHomeAds.filter((a) => a.marketplace_slug === 'cars').slice(0, 5) },
            { slug: 'expats', name: 'سكن للمغتربين والطلبة', ads: allHomeAds.filter((a) => a.is_for_expats || a.marketplace_slug === 'expats').slice(0, 5) },
        ];
    }, [homeData, allHomeAds]);

    return (
        <div className="min-h-screen bg-[#F8F9FC]">
            {/* 1. DISTINCTIVE LUXURY HERO SECTION */}
            <section className="relative overflow-hidden bg-gradient-to-b from-[#09152B] via-[#0F2248] to-[#19326A] pb-20 pt-14 text-white sm:pb-24 sm:pt-20">
                {/* Background Ambient Lighting & Subtle Grid */}
                <div className="pointer-events-none absolute inset-0 opacity-15 [background-image:radial-gradient(#ffffff_1px,transparent_1px)] [background-size:24px_24px]" />
                <div className="pointer-events-none absolute -top-40 start-1/2 h-96 w-[700px] -translate-x-1/2 rounded-full bg-gradient-to-br from-blue-400/20 via-sky-300/10 to-transparent blur-3xl" />
                <div className="pointer-events-none absolute bottom-0 end-10 h-72 w-72 rounded-full bg-[#E68A2E]/10 blur-3xl" />

                <div className="relative z-10 mx-auto max-w-5xl px-4 text-center sm:px-6 lg:px-8">
                    {/* Live Badge */}
                    <div className="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-4 py-1.5 text-xs font-bold text-white shadow-lg backdrop-blur-md">
                        <span className="flex h-2 w-2 rounded-full bg-emerald-400 animate-pulse" />
                        <span>المنصة الأولى الموثقة للإيجارات فقط في مصر</span>
                        <span className="rounded-full bg-[#E68A2E] px-2 py-0.5 text-[10px] font-extrabold text-white">جديد</span>
                    </div>

                    {/* Headline & Subtitle */}
                    <h1 className="mt-5 text-3xl font-black leading-tight tracking-tight sm:text-5xl lg:text-6xl">
                        وجهتك الذكية لعالم <span className="bg-gradient-to-r from-[#F59E0B] via-[#E68A2E] to-[#FBBF24] bg-clip-text text-transparent">الإيجار الموثوق</span>
                    </h1>
                    <p className="mx-auto mt-4 max-w-3xl text-sm font-medium leading-relaxed text-slate-200 sm:text-base lg:text-lg">
                        ابحث واستأجر بسهولة: شقق سكنية، مصايف، غرف مستقلة للمغتربين، فنادق وسيارات، مع عقود رسمية موثقة وضمان كامل لحقوقك.
                    </p>

                    {/* Fast Search Mode Tabs */}
                    <div className="mx-auto mt-8 flex max-w-2xl flex-wrap items-center justify-center gap-1.5 rounded-2xl border border-white/10 bg-white/10 p-1.5 backdrop-blur-md">
                        {[
                            { slug: 'real-estate', name: 'عقارات سكنية', icon: Building2 },
                            { slug: 'hotels', name: 'فنادق وشاليهات', icon: Compass },
                            { slug: 'expats', name: 'سكن مغتربين وطلبة', icon: Users },
                            { slug: 'cars', name: 'سيارات', icon: Zap },
                            { slug: 'all', name: 'كل الأسواق', icon: Home },
                        ].map((tab) => {
                            const isSelected = searchTypeTab === tab.slug;
                            const IconComponent = tab.icon;
                            return (
                                <button
                                    key={tab.slug}
                                    type="button"
                                    onClick={() => {
                                        setSearchTypeTab(tab.slug);
                                        if (tab.slug !== 'all') setSearchMp(tab.slug);
                                        else setSearchMp('');
                                    }}
                                    className={`flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-bold transition-all sm:text-sm ${
                                        isSelected
                                            ? 'bg-white text-[#19326A] shadow-md scale-[1.02]'
                                            : 'text-slate-200 hover:bg-white/10 hover:text-white'
                                    }`}
                                >
                                    <IconComponent className="h-4 w-4" />
                                    <span>{tab.name}</span>
                                </button>
                            );
                        })}
                    </div>

                    {/* Unified Search Box */}
                    <form
                        onSubmit={handleSearchSubmit}
                        className="mx-auto mt-4 flex max-w-4xl flex-col items-stretch gap-2.5 rounded-2xl bg-white p-2.5 text-[#18181B] shadow-2xl transition-all sm:flex-row sm:items-center sm:gap-3"
                    >
                        {/* Marketplace Select */}
                        <div className="flex items-center gap-2 rounded-xl bg-zinc-50 px-3.5 py-2.5 sm:w-56 sm:bg-transparent sm:py-0">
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

                        <div className="hidden h-9 w-px bg-zinc-200 sm:block" />

                        {/* Location / Keyword Input */}
                        <div className="relative flex flex-1 items-center rounded-xl bg-zinc-50 px-3 py-1 sm:bg-transparent sm:py-0">
                            <MapPin className="h-4 w-4 shrink-0 text-zinc-400" />
                            <input
                                type="text"
                                value={searchQ}
                                onChange={(e) => setSearchQ(e.target.value)}
                                placeholder="اكتب المدينة، المنطقة (التجمع، زايد، المعادي...) أو اسم الوحدة"
                                className="h-11 w-full bg-transparent px-2.5 text-xs font-semibold text-zinc-800 placeholder-zinc-400 outline-none sm:text-sm"
                            />
                        </div>

                        {/* Actions: Search Button + Smart AI Chat Button */}
                        <div className="flex items-center gap-2">
                            <button
                                type="submit"
                                className="flex h-12 flex-1 items-center justify-center gap-2 rounded-xl bg-[#19326A] px-7 text-sm font-bold text-white shadow-md transition hover:bg-[#122550] hover:shadow-lg sm:flex-none"
                            >
                                <Search className="h-4 w-4" />
                                <span>بحث</span>
                            </button>

                            <Link
                                to="/matching"
                                className="flex h-12 items-center justify-center gap-1.5 rounded-xl border border-amber-200 bg-amber-50 px-4 text-xs font-extrabold text-[#C9731C] transition hover:bg-amber-100 sm:text-sm"
                                title="ابحث بالمواصفات الطبيعية عبر الذكاء الاصطناعي"
                            >
                                <Sparkles className="h-4 w-4 text-[#E68A2E]" />
                                <span className="hidden md:inline">تطابق ذكي</span>
                            </Link>
                        </div>
                    </form>

                    {/* Popular Chips */}
                    <div className="mx-auto mt-4 flex max-w-3xl flex-wrap items-center justify-center gap-2 text-xs">
                        <span className="font-semibold text-slate-300">الأكثر بحثاً:</span>
                        {[
                            { label: 'شقق التجمع الخامس', to: '/search?q=التجمع' },
                            { label: 'فيلات الشيخ زايد', to: '/search?q=الشيخ زايد' },
                            { label: 'شاليهات الساحل الشمالي', to: '/search?q=الساحل' },
                            { label: 'سكن للمغتربين', to: '/search?is_for_expats=1' },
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

                    {/* Trust Metrics Bar */}
                    <div className="mx-auto mt-10 grid max-w-4xl grid-cols-2 gap-3 border-t border-white/10 pt-8 sm:grid-cols-4 sm:gap-4">
                        <div className="flex items-center justify-center gap-2 rounded-xl bg-white/5 p-2.5 backdrop-blur-xs">
                            <BadgeCheck className="h-5 w-5 text-sky-400" />
                            <div className="text-start">
                                <p className="text-xs font-black text-white">+10,000</p>
                                <p className="text-[10px] text-slate-300">إعلان موثق</p>
                            </div>
                        </div>
                        <div className="flex items-center justify-center gap-2 rounded-xl bg-white/5 p-2.5 backdrop-blur-xs">
                            <ShieldCheck className="h-5 w-5 text-emerald-400" />
                            <div className="text-start">
                                <p className="text-xs font-black text-white">0% عمولة</p>
                                <p className="text-[10px] text-slate-300">للمالك المباشر</p>
                            </div>
                        </div>
                        <div className="flex items-center justify-center gap-2 rounded-xl bg-white/5 p-2.5 backdrop-blur-xs">
                            <FileCheck2 className="h-5 w-5 text-amber-400" />
                            <div className="text-start">
                                <p className="text-xs font-black text-white">عقود رسمية</p>
                                <p className="text-[10px] text-slate-300">موثقة إلكترونياً</p>
                            </div>
                        </div>
                        <div className="flex items-center justify-center gap-2 rounded-xl bg-white/5 p-2.5 backdrop-blur-xs">
                            <TrendingUp className="h-5 w-5 text-purple-400" />
                            <div className="text-start">
                                <p className="text-xs font-black text-white">تقييم ائتماني</p>
                                <p className="text-[10px] text-slate-300">خصم وتقسيط التأمين</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {/* 2. FULL-WIDTH FEATURED ADS SECTION */}
            <section className="w-full px-4 py-12 sm:px-8 md:px-12 lg:px-14 xl:px-16 2xl:px-20">
                <div className="text-center">
                    <h2 className="text-2xl font-black text-[#19326A] sm:text-3xl lg:text-4xl">
                        الإعلانات <span className="text-[#E68A2E]">المميزة</span>
                    </h2>
                    <p className="mt-2 text-xs font-semibold text-zinc-500 sm:text-sm">
                        اكتشف أفضل الوحدات المختارة بعناية والموثقة بضمان منصة إيجاركو
                    </p>

                    {/* Filter Tabs */}
                    <div className="mt-6 inline-flex flex-wrap items-center justify-center gap-1.5 rounded-2xl border border-zinc-200/80 bg-white p-1.5 shadow-xs">
                        {[
                            { slug: 'all', name: 'كل الإعلانات' },
                            { slug: 'real-estate', name: 'عقارات سكنية' },
                            { slug: 'hotels', name: 'فنادق وشاليهات' },
                            { slug: 'cars', name: 'سيارات' },
                            { slug: 'expats', name: 'سكن للمغتربين' },
                        ].map((tab) => {
                            const isActive = activeMpSlug === tab.slug;
                            return (
                                <button
                                    key={tab.slug}
                                    type="button"
                                    onClick={() => setActiveMpSlug(tab.slug)}
                                    className={`rounded-xl px-5 py-2 text-xs font-bold transition sm:text-sm ${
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

                {/* Fluid Full-Width Grid: 4 to 5 cards on large displays */}
                <div className="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-5">
                    {loading
                        ? Array.from({ length: 10 }).map((_, i) => <SkeletonCard key={i} />)
                        : featuredAds.map((ad, idx) => <AdCard key={ad.id} ad={ad} index={idx} />)}
                </div>

                <div className="mt-10 text-center">
                    <Link
                        to={activeMpSlug !== 'all' ? `/m/${activeMpSlug}` : '/search'}
                        className="inline-flex items-center gap-2 rounded-xl bg-[#19326A] px-10 py-3 text-sm font-bold text-white shadow-md transition hover:bg-[#122550] hover:shadow-lg"
                    >
                        <span>عرض المزيد من الإعلانات</span>
                        <ArrowLeft className="h-4 w-4" />
                    </Link>
                </div>
            </section>

            {/* 3. TOP PROMOTIONAL BANNER */}
            <section className="w-full px-4 py-4 sm:px-8 md:px-12 lg:px-14 xl:px-16 2xl:px-20">
                <Link
                    to={topBanner.link || '/m/real-estate'}
                    className="group relative block h-60 w-full overflow-hidden rounded-2xl bg-[#19326A] shadow-lg transition-transform duration-300 hover:-translate-y-0.5 hover:shadow-xl sm:h-72 md:h-84 lg:h-96"
                >
                    <img
                        src={topBanner.image || '/images/promo-banner.png'}
                        alt={topBanner.title || 'بانر إعلاني مميز'}
                        className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.02]"
                        loading="lazy"
                    />
                    {/* Visual indicator dashes */}
                    <div className="absolute bottom-4 end-6 flex items-center gap-1.5 rounded-full bg-black/40 px-3 py-1 backdrop-blur-xs">
                        <span className="h-1.5 w-6 rounded-full bg-white" />
                        <span className="h-1.5 w-2 rounded-full bg-white/40" />
                        <span className="h-1.5 w-2 rounded-full bg-white/40" />
                    </div>
                </Link>
            </section>

            {/* 4. INFINITE SMOOTH MARQUEE PARTNERS SECTION */}
            <section className="relative overflow-hidden border-y border-zinc-200/60 bg-[#FAF8F2] py-10">
                <div className="mb-6 text-center">
                    <h2 className="text-2xl font-black text-[#19326A] sm:text-3xl">
                        <span className="text-[#E68A2E]">شركاؤنا</span> المميزون
                    </h2>
                    <p className="mt-1 text-xs font-semibold text-zinc-500 sm:text-sm">
                        نعتز بشراكتنا مع كبرى شركات التطوير العقاري وإدارة الأصول في مصر
                    </p>
                </div>

                {/* Fade edges */}
                <div className="pointer-events-none absolute inset-y-0 start-0 z-10 w-16 bg-gradient-to-r from-[#FAF8F2] to-transparent sm:w-28" />
                <div className="pointer-events-none absolute inset-y-0 end-0 z-10 w-16 bg-gradient-to-l from-[#FAF8F2] to-transparent sm:w-28" />

                {/* Continuous Infinite Marquee Ticker */}
                <div className="flex overflow-hidden py-3">
                    <div className="animate-marquee flex items-center gap-6 pe-6">
                        {marqueePartners.map((partner, idx) => (
                            <Link
                                key={`${partner.id || partner.name}-${idx}`}
                                to={partner.website || (partner.vendor_profile_id ? `/vendors/${partner.vendor_profile_id}` : '/search')}
                                target={partner.website ? '_blank' : '_self'}
                                rel="noopener noreferrer"
                                className="group flex h-20 min-w-[200px] shrink-0 items-center justify-center rounded-2xl border border-zinc-200/80 bg-white px-6 py-3 shadow-xs transition-all duration-200 hover:-translate-y-1 hover:border-[#19326A] hover:shadow-md"
                            >
                                {partner.logo ? (
                                    <img
                                        src={partner.logo}
                                        alt={partner.name}
                                        className="h-10 w-auto max-w-[150px] object-contain transition-transform duration-200 group-hover:scale-105"
                                        loading="lazy"
                                    />
                                ) : (
                                    <span className="text-sm font-black tracking-wide text-[#19326A]">{partner.name}</span>
                                )}
                            </Link>
                        ))}
                    </div>
                </div>
            </section>

            {/* 5. FULL-WIDTH BROWSE BY CATEGORY */}
            {categorySections.length > 0 && (
                <section className="w-full space-y-16 px-4 py-12 sm:px-8 md:px-12 lg:px-14 xl:px-16 2xl:px-20">
                    <div className="text-center">
                        <h2 className="text-2xl font-black text-[#19326A] sm:text-3xl lg:text-4xl">
                            تصفح <span className="text-[#E68A2E]">حسب الفئة</span>
                        </h2>
                        <p className="mt-2 text-xs font-semibold text-zinc-500 sm:text-sm">
                            اختر السوق المناسب واستكشف آلاف الوحدات المعروضة للإيجار مباشرة
                        </p>
                    </div>

                    {categorySections.map((group) => {
                        const groupAds =
                            group.ads && group.ads.length > 0
                                ? group.ads.slice(0, 5)
                                : allHomeAds.filter((a) => a.marketplace_slug === group.slug).slice(0, 5);

                        return (
                            <div key={group.id || group.slug}>
                                <div className="mb-5 flex items-center justify-between border-b border-zinc-200/70 pb-3">
                                    <h3 className="text-xl font-extrabold text-[#19326A] sm:text-2xl">{group.name}</h3>
                                    <Link
                                        to={`/m/${group.slug}`}
                                        className="flex items-center gap-1 text-xs font-bold text-[#E68A2E] transition hover:text-[#C9731C] sm:text-sm"
                                    >
                                        <span>عرض الكل</span>
                                        <ArrowLeft className="h-4 w-4" />
                                    </Link>
                                </div>

                                <div className="grid grid-cols-1 gap-6 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-5">
                                    {groupAds.length > 0
                                        ? groupAds.map((ad, idx) => (
                                              <AdCard
                                                  key={ad.id}
                                                  ad={{ ...ad, marketplace_name: group.name, marketplace_slug: group.slug }}
                                                  index={idx}
                                              />
                                          ))
                                        : Array.from({ length: 5 }).map((_, i) => <SkeletonCard key={i} />)}
                                </div>

                                <div className="mt-8 text-center">
                                    <Link
                                        to={`/m/${group.slug}`}
                                        className="inline-flex items-center gap-2 rounded-xl bg-[#19326A] px-8 py-2.5 text-xs font-bold text-white transition hover:bg-[#122550] sm:text-sm"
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
            <section className="w-full px-4 py-4 sm:px-8 md:px-12 lg:px-14 xl:px-16 2xl:px-20">
                <Link
                    to={midBanner.link || '/search?is_for_expats=1'}
                    className="group relative block h-60 w-full overflow-hidden rounded-2xl bg-[#0E1E45] shadow-lg transition-transform duration-300 hover:-translate-y-0.5 hover:shadow-xl sm:h-72 md:h-84 lg:h-96"
                >
                    <img
                        src={midBanner.image || '/images/promo-banner.png'}
                        alt={midBanner.title || 'بانر عروض إيجاركو الحصرية'}
                        className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.02]"
                        loading="lazy"
                    />
                    <div className="absolute bottom-4 end-6 flex items-center gap-1.5 rounded-full bg-black/40 px-3 py-1 backdrop-blur-xs">
                        <span className="h-1.5 w-6 rounded-full bg-white" />
                        <span className="h-1.5 w-2 rounded-full bg-white/40" />
                        <span className="h-1.5 w-2 rounded-full bg-white/40" />
                    </div>
                </Link>
            </section>

            {/* 7. EXCLUSIVE EJARKU SOLUTIONS & NEW FEATURES */}
            <section className="w-full border-t border-zinc-200/60 bg-gradient-to-b from-[#F4F6FA] to-white px-4 py-16 sm:px-8 md:px-12 lg:px-14 xl:px-16 2xl:px-20">
                <div className="mx-auto max-w-4xl text-center">
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-[#EEF2FA] px-4 py-1 text-xs font-bold text-[#19326A]">
                        <Sparkles className="h-3.5 w-3.5 text-[#E68A2E]" />
                        حلول رقمية مبتكرة
                    </span>
                    <h2 className="mt-3 text-2xl font-black text-[#19326A] sm:text-3xl lg:text-4xl">
                        ميزات حصرية <span className="text-[#E68A2E]">تغيّر مفهوم الإيجار</span>
                    </h2>
                    <p className="mt-2 text-xs font-semibold text-zinc-500 sm:text-base">
                        خدمات ذكية صُممت خصيصاً لتوفير أقصى درجات الأمان والسرعة للمستأجرين والملاك
                    </p>
                </div>

                <div className="mt-12 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    {/* Feature 1: Smart Matching */}
                    <div className="group relative flex flex-col justify-between overflow-hidden rounded-2xl border border-zinc-200/90 bg-white p-6 shadow-xs transition-all duration-300 hover:-translate-y-1 hover:border-[#19326A] hover:shadow-xl">
                        <div className="absolute -end-6 -top-6 h-24 w-24 rounded-full bg-amber-500/10 transition-transform group-hover:scale-150" />
                        <div>
                            <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-50 text-[#C9731C] shadow-xs">
                                <Sparkles className="h-6 w-6" />
                            </div>
                            <span className="mt-4 inline-block rounded-md bg-amber-100/80 px-2.5 py-0.5 text-[11px] font-extrabold text-[#C9731C]">
                                ذكاء اصطناعي
                            </span>
                            <h3 className="mt-2 text-lg font-black text-[#18181B]">محرك التطابق الذكي</h3>
                            <p className="mt-2 text-xs leading-relaxed text-zinc-600">
                                اكتب مواصفات سكنك بالعامية في ثوانٍ، وسيقوم الذكاء الاصطناعي بفرز الوحدات وعرض أفضل 10 شقق مناسبة لميزانيتك.
                            </p>
                        </div>
                        <Link
                            to="/matching"
                            className="mt-6 inline-flex items-center gap-1.5 text-xs font-bold text-[#19326A] group-hover:text-[#E68A2E]"
                        >
                            <span>جرب التطابق الذكي الآن</span>
                            <ArrowLeft className="h-3.5 w-3.5 transition-transform group-hover:-translate-x-1" />
                        </Link>
                    </div>

                    {/* Feature 2: Room Rental */}
                    <div className="group relative flex flex-col justify-between overflow-hidden rounded-2xl border border-zinc-200/90 bg-white p-6 shadow-xs transition-all duration-300 hover:-translate-y-1 hover:border-[#19326A] hover:shadow-xl">
                        <div className="absolute -end-6 -top-6 h-24 w-24 rounded-full bg-blue-500/10 transition-transform group-hover:scale-150" />
                        <div>
                            <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-[#EEF2FA] text-[#19326A] shadow-xs">
                                <BedDouble className="h-6 w-6" />
                            </div>
                            <span className="mt-4 inline-block rounded-md bg-[#EEF2FA] px-2.5 py-0.5 text-[11px] font-extrabold text-[#19326A]">
                                حماية وضمان
                            </span>
                            <h3 className="mt-2 text-lg font-black text-[#18181B]">سوق إيجار بالغرفة</h3>
                            <p className="mt-2 text-xs leading-relaxed text-zinc-600">
                                سكن مستقل واقتصادي للمغتربين والطلبة مع فحص دقيق لزملاء السكن، ضمان استرداد التأمين، وعقد رقمي موحد.
                            </p>
                        </div>
                        <Link
                            to="/rooms"
                            className="mt-6 inline-flex items-center gap-1.5 text-xs font-bold text-[#19326A] group-hover:text-[#E68A2E]"
                        >
                            <span>تصفح الغرف بضمان</span>
                            <ArrowLeft className="h-3.5 w-3.5 transition-transform group-hover:-translate-x-1" />
                        </Link>
                    </div>

                    {/* Feature 3: B2B Housing */}
                    <div className="group relative flex flex-col justify-between overflow-hidden rounded-2xl border border-zinc-200/90 bg-white p-6 shadow-xs transition-all duration-300 hover:-translate-y-1 hover:border-[#19326A] hover:shadow-xl">
                        <div className="absolute -end-6 -top-6 h-24 w-24 rounded-full bg-indigo-500/10 transition-transform group-hover:scale-150" />
                        <div>
                            <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-700 shadow-xs">
                                <Building2 className="h-6 w-6" />
                            </div>
                            <span className="mt-4 inline-block rounded-md bg-indigo-100/80 px-2.5 py-0.5 text-[11px] font-extrabold text-indigo-800">
                                حلول المؤسسات
                            </span>
                            <h3 className="mt-2 text-lg font-black text-[#18181B]">سكن الشركات B2B</h3>
                            <p className="mt-2 text-xs leading-relaxed text-zinc-600">
                                حلول إسكان موظفي الشركات والوفود شهرياً وأسبوعياً بفاتورة ضريبية موحدة، وإدارة مخصصة للوحدات المخصصة.
                            </p>
                        </div>
                        <Link
                            to="/b2b"
                            className="mt-6 inline-flex items-center gap-1.5 text-xs font-bold text-[#19326A] group-hover:text-[#E68A2E]"
                        >
                            <span>بوابة سكن الشركات</span>
                            <ArrowLeft className="h-3.5 w-3.5 transition-transform group-hover:-translate-x-1" />
                        </Link>
                    </div>

                    {/* Feature 4: Credit Score */}
                    <div className="group relative flex flex-col justify-between overflow-hidden rounded-2xl border border-zinc-200/90 bg-white p-6 shadow-xs transition-all duration-300 hover:-translate-y-1 hover:border-[#19326A] hover:shadow-xl">
                        <div className="absolute -end-6 -top-6 h-24 w-24 rounded-full bg-emerald-500/10 transition-transform group-hover:scale-150" />
                        <div>
                            <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700 shadow-xs">
                                <Award className="h-6 w-6" />
                            </div>
                            <span className="mt-4 inline-block rounded-md bg-emerald-100/80 px-2.5 py-0.5 text-[11px] font-extrabold text-emerald-800">
                                توفير وخصومات
                            </span>
                            <h3 className="mt-2 text-lg font-black text-[#18181B]">التقييم الائتماني الإيجاري</h3>
                            <p className="mt-2 text-xs leading-relaxed text-zinc-600">
                                ابنِ سجلك الإيجاري مع كل التزام بالدفع، واستفد من خصومات فورية وتقسيط ميسر لمبلغ التأمين عبر المنصة.
                            </p>
                        </div>
                        <Link
                            to="/credit-score"
                            className="mt-6 inline-flex items-center gap-1.5 text-xs font-bold text-[#19326A] group-hover:text-[#E68A2E]"
                        >
                            <span>احسب تقييمك ومزاياك</span>
                            <ArrowLeft className="h-3.5 w-3.5 transition-transform group-hover:-translate-x-1" />
                        </Link>
                    </div>
                </div>
            </section>

            {/* 8. NEARBY POPULAR REGIONS & CITIES */}
            <section className="w-full px-4 py-16 sm:px-8 md:px-12 lg:px-14 xl:px-16 2xl:px-20">
                <div className="text-center">
                    <h2 className="text-2xl font-black text-[#19326A] sm:text-3xl lg:text-4xl">
                        تصفح أحدث الإعلانات في <span className="text-[#E68A2E]">أقرب المناطق ليك</span>
                    </h2>
                    <p className="mt-2 text-xs font-semibold text-zinc-500 sm:text-sm">
                        استكشف أشهر المدن والمحافظات ذات الكثافة والطلب الإيجاري العالي
                    </p>
                </div>

                <div className="mt-10 grid grid-cols-1 gap-6 sm:grid-cols-3">
                    {CITY_CARDS.map((city) => (
                        <Link
                            key={city.id}
                            to={`/search?city_id=${city.id}`}
                            className="group relative flex h-64 items-end justify-center overflow-hidden rounded-2xl bg-zinc-900 p-6 text-center text-white shadow-md transition-transform duration-300 hover:-translate-y-1 hover:shadow-xl sm:h-72"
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
