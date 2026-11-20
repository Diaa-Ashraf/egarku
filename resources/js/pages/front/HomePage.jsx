import React, { useEffect, useMemo, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import {
    ArrowLeft,
    Building2,
    ChevronLeft,
    ChevronRight,
    MapPin,
    Search,
} from 'lucide-react';
import { publicApi } from '../../api/modules/publicApi';
import { useAppConfig } from '../../contexts/AppContext';
import AdCard from '../../components/ui/AdCard';
import SkeletonCard from '../../components/ui/SkeletonCard';

const FALLBACK_PARTNERS = [
    { id: 'p1', name: 'MOUNTAIN VIEW' },
    { id: 'p2', name: 'HASSAN ALLAM' },
    { id: 'p3', name: 'EMAAR' },
    { id: 'p4', name: 'OUD الشرقيون' },
    { id: 'p5', name: 'CITY EDGE' },
    { id: 'p6', name: 'PALM HILLS' },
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

        // Ensure rich 8-12 cards grid matching Home.png
        if (list.length < 8) {
            const existingIds = new Set(list.map((a) => a.id));
            const extras = allHomeAds
                .filter((a) => !existingIds.has(a.id) && (activeMpSlug === 'all' || a.marketplace_slug === activeMpSlug))
                .map((a) => ({ ...a, is_featured: Boolean(a.is_featured ?? true) }));
            list = [...list, ...extras];
        }

        return list.slice(0, 12);
    }, [homeData, activeMpSlug, allHomeAds]);

    const partners = homeData?.featured_partners?.length > 0 ? homeData.featured_partners : FALLBACK_PARTNERS;

    // Structured category groups for "تصفح حسب الفئة"
    const categorySections = useMemo(() => {
        const fromApi = homeData?.ads_by_marketplace || [];
        if (fromApi.length > 0) return fromApi;

        // Fallback default categories matching Home.png
        return [
            { slug: 'real-estate', name: 'العقارات', ads: allHomeAds.filter((a) => a.marketplace_slug === 'real-estate').slice(0, 4) },
            { slug: 'hotels', name: 'فنادق', ads: allHomeAds.filter((a) => a.marketplace_slug === 'hotels').slice(0, 4) },
            { slug: 'cars', name: 'سيارات', ads: allHomeAds.filter((a) => a.marketplace_slug === 'cars').slice(0, 4) },
            { slug: 'expats', name: 'سكن للمغتربين', ads: allHomeAds.filter((a) => a.is_for_expats || a.marketplace_slug === 'expats').slice(0, 4) },
        ];
    }, [homeData, allHomeAds]);

    return (
        <div className="bg-[#F4F6FA]">
            {/* Hero Section — Exact pixel-faithful reproduction of Home.png */}
            <section className="relative overflow-hidden bg-gradient-to-b from-[#172E65] via-[#142858] to-[#0E1E45] pb-16 pt-12 text-white sm:pb-20 sm:pt-16">
                {/* Decorative glowing circles matching Home.png */}
                <div className="pointer-events-none absolute -bottom-10 right-4 h-64 w-64 rounded-full border-[18px] border-white/5 opacity-80 blur-xs sm:right-12 lg:right-20" />
                <div className="pointer-events-none absolute right-24 top-12 h-32 w-32 rounded-full bg-blue-400/5 blur-2xl" />

                {/* Clean architectural modern building anchored to bottom-left (LTR left / RTL left) */}
                <img
                    src="/images/hero-building-clean.png"
                    alt=""
                    aria-hidden="true"
                    className="pointer-events-none absolute bottom-0 left-0 z-0 hidden h-64 w-auto select-none object-contain object-bottom sm:block md:h-72 lg:h-84 xl:h-96"
                />

                <div className="relative z-10 mx-auto max-w-4xl px-4 text-center sm:px-6">
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-white px-4 py-1 text-[11px] font-bold text-[#19326A] shadow-sm">
                        <span className="h-1.5 w-1.5 rounded-full bg-[#19326A]" />
                        المنصة الأولى للإيجارات في المنطقة
                    </span>

                    <h1 className="mt-4 text-3xl font-extrabold leading-tight sm:text-5xl">
                        ابحث عن أفضل الإيجارات بسهولة
                    </h1>
                    <p className="mt-3 text-sm text-slate-200 sm:text-base">
                        منصتك الموثوقة للعثور على أفضل العقارات والسيارات والفنادق وسكن للمغتربين للإيجار
                    </p>

                    {/* White Search Box matching Home.png */}
                    <form
                        onSubmit={handleSearchSubmit}
                        className="mx-auto mt-8 flex max-w-3xl flex-col items-stretch gap-2 rounded-2xl bg-white p-2.5 text-[#18181B] shadow-2xl sm:flex-row sm:items-center"
                    >
                        <div className="flex items-center gap-2 px-3 sm:w-48">
                            <Building2 className="h-4 w-4 shrink-0 text-[#19326A]" />
                            <select
                                value={searchMp}
                                onChange={(e) => setSearchMp(e.target.value)}
                                className="w-full cursor-pointer bg-transparent text-xs font-bold text-zinc-700 outline-none sm:text-sm"
                            >
                                <option value="">عقارات سكنية</option>
                                {marketplaces.map((mp) => (
                                    <option key={mp.id} value={mp.slug}>
                                        {mp.name}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div className="hidden h-8 w-px bg-zinc-200 sm:block" />

                        <div className="relative flex flex-1 items-center">
                            <MapPin className="ms-3 h-4 w-4 shrink-0 text-zinc-400" />
                            <input
                                type="text"
                                value={searchQ}
                                onChange={(e) => setSearchQ(e.target.value)}
                                placeholder="المدينة أو المنطقة..."
                                className="h-11 w-full bg-transparent px-3 text-xs font-medium text-zinc-800 placeholder-zinc-400 outline-none sm:text-sm"
                            />
                        </div>

                        <button
                            type="submit"
                            className="flex h-11 items-center justify-center gap-2 rounded-xl bg-[#19326A] px-8 text-sm font-bold text-white shadow-sm transition hover:bg-[#122550]"
                        >
                            <Search className="h-4 w-4" />
                            <span>بحث</span>
                        </button>
                    </form>

                    {/* Popular Search Chips matching Home.png */}
                    <div className="mx-auto mt-4 flex max-w-2xl flex-wrap items-center justify-center gap-2 text-xs">
                        <span className="font-semibold text-slate-300">الأكثر بحثاً:</span>
                        {[
                            { label: 'شقق في القاهرة', to: '/search?q=القاهرة' },
                            { label: 'سيارات مرسيدس', to: '/search?q=مرسيدس' },
                            { label: 'شاليهات الساحل', to: '/search?q=الساحل' },
                            { label: 'سكن للمغتربين', to: '/search?is_for_expats=1' },
                        ].map((chip) => (
                            <Link
                                key={chip.label}
                                to={chip.to}
                                className="rounded-md bg-white px-3.5 py-1 text-xs font-bold text-[#19326A] shadow-xs transition hover:bg-slate-100"
                            >
                                {chip.label}
                            </Link>
                        ))}
                    </div>

                    {/* Dots indicator matching Home.png */}
                    <div className="mt-4 flex items-center justify-center gap-1.5 opacity-60">
                        <span className="h-1 w-6 rounded-full bg-white/80" />
                        <span className="h-1 w-2 rounded-full bg-white/40" />
                        <span className="h-1 w-2 rounded-full bg-white/40" />
                    </div>
                </div>
            </section>

            {/* الإعلانات المميزة Section — Exact match to Home.png */}
            <section className="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div className="text-center">
                    <h2 className="text-2xl font-extrabold text-[#19326A] sm:text-3xl">
                        الاعلانات <span className="text-[#E07A2E]">المميزة</span>
                    </h2>
                    <p className="mt-2 text-xs font-semibold text-zinc-500 sm:text-sm">
                        اكتشف أفضل الإعلانات المختارة بعناية من قبل خبرائنا
                    </p>

                    {/* Filter Tabs matching Home.png */}
                    <div className="mt-6 inline-flex flex-wrap items-center justify-center gap-2 rounded-2xl border border-zinc-200/80 bg-white p-1.5 shadow-xs">
                        {[
                            { slug: 'all', name: 'الكل' },
                            { slug: 'real-estate', name: 'عقارات' },
                            { slug: 'hotels', name: 'فنادق' },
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

                <div className="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    {loading
                        ? Array.from({ length: 8 }).map((_, i) => <SkeletonCard key={i} />)
                        : featuredAds.map((ad, idx) => <AdCard key={ad.id} ad={ad} index={idx} />)}
                </div>

                <div className="mt-10 text-center">
                    <Link
                        to={activeMpSlug !== 'all' ? `/m/${activeMpSlug}` : '/search'}
                        className="inline-flex items-center gap-2 rounded-xl bg-[#19326A] px-8 py-3 text-sm font-bold text-white shadow-md transition hover:bg-[#122550]"
                    >
                        <span>عرض المزيد</span>
                        <ArrowLeft className="h-4 w-4" />
                    </Link>
                </div>
            </section>

            {/* شركاؤنا المميزون — Exact match to Home.png */}
            <section className="border-y border-zinc-200/60 bg-[#FAF8F2] py-10">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <h2 className="text-center text-2xl font-extrabold text-[#19326A] sm:text-3xl">
                        <span className="text-[#E07A2E]">شركاؤنا</span> المميزون
                    </h2>

                    <div className="mt-8 flex items-center justify-center gap-3">
                        <span className="hidden h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white text-zinc-500 shadow-xs sm:flex">
                            <ChevronRight className="h-5 w-5" />
                        </span>
                        <div className="grid flex-1 grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-6">
                            {partners.slice(0, 6).map((partner, idx) => (
                                <Link
                                    key={partner.id || idx}
                                    to={partner.vendor_profile_id ? `/vendors/${partner.vendor_profile_id}` : '/search'}
                                    className="flex h-20 items-center justify-center rounded-xl bg-white p-3 text-center text-xs font-black tracking-wider text-[#19326A] shadow-xs transition hover:shadow-md"
                                >
                                    {partner.logo ? (
                                        <img src={partner.logo} alt={partner.name} className="max-h-12 object-contain" loading="lazy" />
                                    ) : (
                                        <span>{partner.name}</span>
                                    )}
                                </Link>
                            ))}
                        </div>
                        <span className="hidden h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white text-zinc-500 shadow-xs sm:flex">
                            <ChevronLeft className="h-5 w-5" />
                        </span>
                    </div>

                    <div className="mt-6 flex items-center justify-center gap-1.5 opacity-60">
                        <span className="h-1 w-6 rounded-full bg-[#19326A]" />
                        <span className="h-1 w-2 rounded-full bg-zinc-300" />
                        <span className="h-1 w-2 rounded-full bg-zinc-300" />
                    </div>
                </div>
            </section>

            {/* تصفح حسب الفئة — Exact match to Home.png */}
            {categorySections.length > 0 && (
                <section className="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                    <h2 className="text-center text-2xl font-extrabold text-[#19326A] sm:text-3xl">
                        تصفح <span className="text-[#E07A2E]">حسب الفئة</span>
                    </h2>

                    <div className="mt-10 space-y-14">
                        {categorySections.map((group) => {
                            const groupAds = (group.ads && group.ads.length > 0)
                                ? group.ads.slice(0, 4)
                                : allHomeAds.filter((a) => a.marketplace_slug === group.slug).slice(0, 4);

                            return (
                                <div key={group.id || group.slug}>
                                    <div className="mb-4 flex items-center justify-between">
                                        <h3 className="text-xl font-extrabold text-[#19326A]">{group.name}</h3>
                                    </div>
                                    <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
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
                                    <div className="mt-8 text-center">
                                        <Link
                                            to={`/m/${group.slug}`}
                                            className="inline-flex items-center gap-2 rounded-xl bg-[#19326A] px-7 py-2.5 text-xs font-bold text-white transition hover:bg-[#122550] sm:text-sm"
                                        >
                                            <span>عرض المزيد من {group.name}</span>
                                            <ArrowLeft className="h-3.5 w-3.5" />
                                        </Link>
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                </section>
            )}

            {/* تصفح أحدث الإعلانات في أقرب المناطق ليك — Exact match to Home.png */}
            <section className="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <h2 className="text-center text-2xl font-extrabold text-[#19326A] sm:text-3xl">
                    تصفح أحدث الإعلانات في <span className="text-[#E07A2E]">أقرب المناطق ليك</span>
                </h2>
                <div className="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-3">
                    {CITY_CARDS.map((city) => (
                        <Link
                            key={city.id}
                            to={`/search?city_id=${city.id}`}
                            className="group relative flex h-64 items-end justify-center overflow-hidden rounded-2xl bg-zinc-900 p-6 text-center text-white shadow-md transition-transform duration-300 hover:-translate-y-1"
                        >
                            <img
                                src={city.image}
                                alt={city.name}
                                loading="lazy"
                                className="absolute inset-0 h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                            />
                            <div className="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent" />
                            <div className="relative z-10">
                                <p className="text-2xl font-extrabold">{city.name}</p>
                                <p className="mt-1 text-xs font-semibold text-slate-200 tabular-nums">{city.adsCount}</p>
                            </div>
                        </Link>
                    ))}
                </div>
            </section>
        </div>
    );
}
