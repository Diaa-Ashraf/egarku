import React, { useEffect, useMemo, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import {
    ArrowLeft,
    Building2,
    MapPin,
    PlusCircle,
    Search,
    Sparkles,
} from 'lucide-react';
import { publicApi } from '../../api/modules/publicApi';
import { useAppConfig } from '../../contexts/AppContext';
import { useAuth } from '../../contexts/AuthContext';
import AdCard from '../../components/ui/AdCard';
import PartnerMarquee from '../../components/ui/PartnerMarquee';
import SkeletonCard from '../../components/ui/SkeletonCard';

const isRoomListing = (ad) =>
    ad.property_type === 'room' ||
    ad.category_slug === 'rooms' ||
    ad.marketplace_slug === 'rooms' ||
    Boolean(ad.is_room_rental);

export default function HomePage() {
    const navigate = useNavigate();
    const { marketplaces, initialHome, isFeatureLive } = useAppConfig();
    const { user } = useAuth();
    const [homeData, setHomeData] = useState(() => initialHome);
    const [loading, setLoading] = useState(() => initialHome === null);
    const [activeMpSlug, setActiveMpSlug] = useState('all');
    const [topBannerError, setTopBannerError] = useState(false);
    const [midBannerError, setMidBannerError] = useState(false);

    const [searchQ, setSearchQ] = useState('');
    const [searchMp, setSearchMp] = useState('');

    useEffect(() => {
        if (initialHome) {
            return undefined;
        }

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
    }, [initialHome]);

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

    const filterTabs = useMemo(() => {
        const tabs = [{ slug: 'all', name: 'كل الإعلانات', to: '/search' }];

        marketplaces.forEach((mp) => {
            tabs.push({ slug: mp.slug, name: mp.name, to: `/m/${mp.slug}` });
        });

        if (allHomeAds.some((ad) => ad.is_for_expats || ad.is_for_students)) {
            tabs.push({ slug: 'expats', name: 'سكن للمغتربين والطلبة', to: '/search?is_for_expats=1' });
        }

        if (isFeatureLive('room_rental') && allHomeAds.some(isRoomListing)) {
            tabs.push({ slug: 'rooms', name: 'إيجار بالغرفة', to: '/rooms' });
        }

        if (allHomeAds.some((ad) => ad.is_direct_owner_verified || ad.ownership_verified)) {
            tabs.push({ slug: 'direct-owner', name: 'مالك مباشر فقط', to: '/search?direct_owner_only=1' });
        }

        return tabs;
    }, [marketplaces, allHomeAds, isFeatureLive]);

    const activeTabMeta = useMemo(
        () => filterTabs.find((t) => t.slug === activeMpSlug) || filterTabs[0],
        [filterTabs, activeMpSlug]
    );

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
                    .filter((ad) => ad.is_for_expats || ad.is_for_students)
                    .map((ad) => ({ ...ad, is_featured: Boolean(ad.is_featured) }));
            } else if (activeMpSlug === 'rooms') {
                list = allHomeAds
                    .filter(isRoomListing)
                    .map((ad) => ({ ...ad, is_featured: Boolean(ad.is_featured) }));
            } else if (activeMpSlug === 'direct-owner') {
                list = allHomeAds
                    .filter((ad) => ad.is_direct_owner_verified || ad.ownership_verified)
                    .map((ad) => ({ ...ad, is_featured: Boolean(ad.is_featured) }));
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
                list = allHomeAds.filter(isRoomListing);
            } else if (activeMpSlug === 'direct-owner') {
                list = allHomeAds.filter((ad) => ad.is_direct_owner_verified || ad.ownership_verified);
            } else {
                list = raw.filter((ad) => ad.marketplace_slug === activeMpSlug);
            }
        }

        if (list.length < 10) {
            const existingIds = new Set(list.map((a) => a.id));
            const extras = allHomeAds
                .filter((a) => {
                    if (existingIds.has(a.id)) return false;
                    if (activeMpSlug === 'all') return true;
                    if (activeMpSlug === 'expats') return a.is_for_expats || a.is_for_students;
                    if (activeMpSlug === 'rooms') return isRoomListing(a);
                    if (activeMpSlug === 'direct-owner') return a.is_direct_owner_verified || a.ownership_verified;
                    return a.marketplace_slug === activeMpSlug;
                })
                .map((a) => ({ ...a, is_featured: Boolean(a.is_featured) }));
            list = [...list, ...extras];
        }

        return list.slice(0, 10);
    }, [homeData, activeMpSlug, allHomeAds]);

    const topBanner = homeData?.top_banners?.[0] || null;
    const midBanner = homeData?.mid_banners?.[0] || null;
    const featuredPartners = Array.isArray(homeData?.featured_partners) ? homeData.featured_partners : [];
    const categorySections = Array.isArray(homeData?.ads_by_marketplace) ? homeData.ads_by_marketplace : [];
    const topCities = Array.isArray(homeData?.top_cities) ? homeData.top_cities : [];

    const dynamicSearchChips = useMemo(() => {
        const chips = [];
        marketplaces.slice(0, 3).forEach((mp) => {
            chips.push({ label: mp.name, to: `/m/${mp.slug}` });
        });
        topCities.slice(0, 3).forEach((city) => {
            chips.push({ label: `إيجار في ${city.name}`, to: `/search?city_id=${city.id}` });
        });
        if (isFeatureLive('room_rental')) {
            chips.push({ label: 'غرف بضمان المنصة', to: '/rooms' });
        }
        return chips;
    }, [marketplaces, topCities, isFeatureLive]);

    return (
        <div className="min-h-screen bg-[#F8F9FC]">
            {/* 1. AUTHENTIC REAL ESTATE PHOTOGRAPHY HERO SECTION */}
            <section className="relative flex min-h-[380px] items-center overflow-hidden bg-[#18181B] py-12 text-white sm:min-h-[430px] sm:py-16">
                <img
                    src="/images/hero-bg.webp"
                    alt=""
                    aria-hidden="true"
                    fetchPriority="high"
                    decoding="async"
                    className="pointer-events-none absolute inset-0 h-full w-full select-none object-cover object-center"
                />
                <div className="pointer-events-none absolute inset-0 bg-gradient-to-l from-black/75 via-black/55 to-black/40" />

                <div className="relative z-10 w-full px-4 sm:px-6 lg:px-8 2xl:px-10">
                    <div className="max-w-5xl text-start">
                        <h1 className="text-3xl font-black leading-tight sm:text-4xl lg:text-5xl">
                            ابحث عن <span className="text-[#E68A2E]">أفضل الإيجارات</span> في مصر بسهولة
                        </h1>
                        <p className="mt-2.5 max-w-2xl text-sm font-medium text-zinc-100 sm:text-base">
                            شقق سكنية، فيلات، شاليهات، غرف خاصة ومشتركة، ومكاتب إدارية بأسعار واضحة وتواصل مباشر.
                        </p>

                        <form
                            onSubmit={handleSearchSubmit}
                            className="mt-6 flex w-full flex-col items-stretch gap-2 rounded-2xl bg-white p-2 text-[#18181B] shadow-2xl sm:flex-row sm:items-center sm:gap-2.5 sm:p-2.5"
                        >
                            <div className="flex min-w-0 items-center gap-2 rounded-xl bg-zinc-50 px-3 py-2 sm:w-52 sm:shrink-0 sm:bg-transparent sm:py-0">
                                <Building2 className="h-4 w-4 shrink-0 text-[#19326A]" />
                                <select
                                    aria-label="اختر السوق"
                                    value={searchMp}
                                    onChange={(e) => setSearchMp(e.target.value)}
                                    className="w-full min-w-0 cursor-pointer bg-transparent text-xs font-bold text-zinc-800 outline-none sm:text-sm"
                                >
                                    <option value="">كل الفئات والأسواق</option>
                                    {marketplaces.map((mp) => (
                                        <option key={mp.id} value={mp.slug}>
                                            {mp.name}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div className="hidden h-8 w-px shrink-0 bg-zinc-200 sm:block" />

                            <div className="relative flex min-w-0 flex-1 items-center rounded-xl bg-zinc-50 px-3 py-1 sm:bg-transparent sm:py-0">
                                <MapPin className="h-4 w-4 shrink-0 text-[#E68A2E]" />
                                <input
                                    type="text"
                                    value={searchQ}
                                    onChange={(e) => setSearchQ(e.target.value)}
                                    placeholder="المدينة، المنطقة أو اسم الوحدة..."
                                    className="h-10 w-full min-w-0 bg-transparent px-2.5 text-xs font-semibold text-zinc-800 placeholder-zinc-400 outline-none sm:text-sm"
                                />
                            </div>

                            <div className="flex shrink-0 items-center gap-2">
                                <button
                                    type="submit"
                                    className="flex h-11 flex-1 items-center justify-center gap-2 rounded-xl bg-[#19326A] px-7 text-xs font-bold text-white shadow-sm transition hover:bg-[#122550] sm:flex-none sm:text-sm"
                                >
                                    <Search className="h-4 w-4" />
                                    <span>بحث</span>
                                </button>

                                {isFeatureLive('smart_matching') && (
                                    <Link
                                        to="/matching"
                                        aria-label="التطابق الذكي"
                                        className="flex h-11 items-center justify-center gap-1.5 rounded-xl border border-amber-200 bg-[#FFF4E5] px-3.5 text-xs font-extrabold text-[#C9731C] transition hover:bg-amber-100"
                                        title="ابحث بالمواصفات الطبيعية عبر الذكاء الاصطناعي"
                                    >
                                        <Sparkles className="h-3.5 w-3.5 text-[#E68A2E]" />
                                        <span className="hidden sm:inline">تطابق ذكي</span>
                                    </Link>
                                )}
                            </div>
                        </form>

                        {dynamicSearchChips.length > 0 && (
                            <div className="mt-4 flex flex-wrap items-center justify-start gap-2 text-xs">
                                <span className="font-semibold text-zinc-200">روابط سريعة:</span>
                                {dynamicSearchChips.map((chip) => (
                                    <Link
                                        key={chip.label}
                                        to={chip.to}
                                        className="rounded-lg bg-black/40 px-3 py-1.5 font-semibold text-white transition hover:bg-white hover:text-[#19326A]"
                                    >
                                        {chip.label}
                                    </Link>
                                ))}
                            </div>
                        )}
                    </div>
                </div>
            </section>

            {/* 2. FEATURED & LATEST LISTINGS */}
            <section className="w-full px-4 py-10 sm:px-6 lg:px-8 2xl:px-10">
                <div className="flex flex-col items-start justify-between gap-4 border-b border-[#E5E7EB] pb-5 md:flex-row md:items-end">
                    <div>
                        <h2 className="text-2xl font-black text-[#19326A] sm:text-3xl">
                            أحدث <span className="text-[#E68A2E]">الإعلانات</span> المختارة
                        </h2>
                        <p className="mt-1 text-xs font-semibold text-zinc-500 sm:text-sm">
                            وحدات حقيقية وموثقة محدثة باستمرار من قاعدة بيانات المنصة
                        </p>
                    </div>

                    {filterTabs.length > 1 && (
                        <div className="inline-flex max-w-full flex-wrap items-center gap-1.5 rounded-2xl border border-zinc-200/80 bg-white p-1.5 shadow-xs">
                            {filterTabs.map((tab) => {
                                const isActive = activeMpSlug === tab.slug;
                                return (
                                    <button
                                        key={tab.slug}
                                        type="button"
                                        onClick={() => setActiveMpSlug(tab.slug)}
                                        className={`rounded-xl px-3.5 py-2 text-xs font-bold transition sm:text-sm ${
                                            isActive
                                                ? 'bg-[#19326A] text-white shadow-xs'
                                                : 'text-zinc-600 hover:bg-[#EEF2FA] hover:text-[#19326A]'
                                        }`}
                                    >
                                        {tab.name}
                                    </button>
                                );
                            })}
                        </div>
                    )}
                </div>

                {loading ? (
                    <div className="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 2xl:grid-cols-5">
                        {Array.from({ length: 10 }).map((_, i) => (
                            <SkeletonCard key={i} />
                        ))}
                    </div>
                ) : featuredAds.length > 0 ? (
                    <>
                        <div className="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 2xl:grid-cols-5">
                            {featuredAds.map((ad, idx) => (
                                <AdCard key={ad.id} ad={ad} index={idx} />
                            ))}
                        </div>

                        <div className="mt-8 text-center">
                            <Link
                                to={activeTabMeta?.to || '/search'}
                                className="inline-flex items-center gap-2 rounded-xl bg-[#19326A] px-8 py-2.5 text-xs font-bold text-white shadow-md transition hover:bg-[#122550] sm:text-sm"
                            >
                                <span>عرض المزيد من الإعلانات</span>
                                <ArrowLeft className="h-4 w-4" />
                            </Link>
                        </div>
                    </>
                ) : (
                    <div className="mt-8 rounded-2xl border border-[#E5E7EB] bg-white p-10 text-center shadow-xs">
                        <Building2 className="mx-auto h-10 w-10 text-[#E68A2E]" />
                        <h3 className="mt-3 text-base font-extrabold text-[#19326A]">لا توجد إعلانات نشطة في هذا القسم حالياً</h3>
                        <p className="mt-1 text-xs text-zinc-500">أضف إعلانك الأول أو استعرض البحث الشامل للوصول لكل الوحدات المتاحة.</p>
                        <div className="mt-5 flex flex-wrap justify-center gap-3">
                            <Link
                                to={user ? '/dashboard' : '/register'}
                                className="inline-flex items-center gap-1.5 rounded-xl bg-[#19326A] px-6 py-2.5 text-xs font-bold text-white transition hover:bg-[#122550]"
                            >
                                <PlusCircle className="h-4 w-4" />
                                <span>أضف إعلانك</span>
                            </Link>
                            <Link
                                to="/search"
                                className="inline-flex items-center gap-1.5 rounded-xl border border-[#E5E7EB] bg-white px-6 py-2.5 text-xs font-bold text-zinc-700 transition hover:bg-zinc-50"
                            >
                                <Search className="h-4 w-4" />
                                <span>البحث الشامل</span>
                            </Link>
                        </div>
                    </div>
                )}
            </section>

            {/* 3. TOP PROMOTIONAL BANNER (DB ONLY) */}
            {topBanner && !topBannerError && (
                <section className="w-full px-4 py-3 sm:px-6 lg:px-8 2xl:px-10">
                    <Link
                        to={topBanner.link || '/search'}
                        className="group relative block aspect-[16/5] w-full overflow-hidden rounded-2xl bg-[#19326A] shadow-lg transition-transform duration-300 hover:-translate-y-0.5 hover:shadow-xl sm:aspect-[21/6]"
                    >
                        <img
                            src={topBanner.image}
                            alt={topBanner.title || 'بانر ترويجي'}
                            onError={() => setTopBannerError(true)}
                            className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.01]"
                            loading="lazy"
                        />
                    </Link>
                </section>
            )}

            {/* 4. PARTNERS MARQUEE (DB ONLY) */}
            {featuredPartners.length > 0 && (
                <section className="border-y border-[#E5E7EB] bg-[#FAF8F2] py-9">
                    <div className="mb-5 w-full px-4 text-center sm:px-6 lg:px-8 2xl:px-10">
                        <h2 className="text-xl font-black text-[#19326A] sm:text-2xl">
                            <span className="text-[#E68A2E]">شركاؤنا</span> المميزون
                        </h2>
                        <p className="mt-1 text-xs font-semibold text-zinc-500">
                            نخبة من المعلنين وشركات التطوير وإدارة الأصول المسجلين على المنصة
                        </p>
                    </div>

                    <PartnerMarquee apiPartners={featuredPartners} keyPrefix="home" />
                </section>
            )}

            {/* 5. BROWSE BY CATEGORY (DB ONLY) */}
            {categorySections.length > 0 && (
                <section className="w-full space-y-12 px-4 py-10 sm:px-6 lg:px-8 2xl:px-10">
                    <div className="border-b border-[#E5E7EB] pb-4">
                        <h2 className="text-2xl font-black text-[#19326A] sm:text-3xl">
                            تصفح <span className="text-[#E68A2E]">حسب السوق</span>
                        </h2>
                        <p className="mt-1 text-xs font-semibold text-zinc-500 sm:text-sm">
                            اختر السوق المناسب واستكشف الوحدات المعروضة للإيجار مباشرة
                        </p>
                    </div>

                    {categorySections.map((group) => {
                        const groupAds = Array.isArray(group.ads) ? group.ads.slice(0, 4) : [];
                        if (groupAds.length === 0) return null;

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

                                <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                                    {groupAds.map((ad, idx) => (
                                        <AdCard
                                            key={ad.id}
                                            ad={{ ...ad, marketplace_name: group.name, marketplace_slug: group.slug }}
                                            index={idx}
                                        />
                                    ))}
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

            {/* 6. MID PROMOTIONAL BANNER (DB ONLY) */}
            {midBanner && !midBannerError && (
                <section className="w-full px-4 py-3 sm:px-6 lg:px-8 2xl:px-10">
                    <Link
                        to={midBanner.link || '/search'}
                        className="group relative block aspect-[16/5] w-full overflow-hidden rounded-2xl bg-[#122550] shadow-lg transition-transform duration-300 hover:-translate-y-0.5 hover:shadow-xl sm:aspect-[21/6]"
                    >
                        <img
                            src={midBanner.image}
                            alt={midBanner.title || 'بانر إعلاني'}
                            onError={() => setMidBannerError(true)}
                            className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.01]"
                            loading="lazy"
                        />
                    </Link>
                </section>
            )}

            {/* 7. ACTIVE CITIES BY LIVE AD COUNT (DB ONLY) */}
            {topCities.length > 0 && (
                <section className="w-full px-4 py-10 sm:px-6 lg:px-8 2xl:px-10">
                    <div className="flex flex-col items-start justify-between gap-3 border-b border-[#E5E7EB] pb-4 sm:flex-row sm:items-end">
                        <div>
                            <h2 className="text-2xl font-black text-[#19326A] sm:text-3xl">
                                تصفح الإعلانات في <span className="text-[#E68A2E]">أكثر المحافظات طلباً</span>
                            </h2>
                            <p className="mt-1 text-xs font-semibold text-zinc-500 sm:text-sm">
                                أعداد الإعلانات الفعلية المتاحة الآن في كل محافظة
                            </p>
                        </div>
                        <Link
                            to="/search"
                            className="inline-flex items-center gap-1.5 text-xs font-extrabold text-[#19326A] transition hover:text-[#E68A2E] sm:text-sm"
                        >
                            <span>استعراض البحث الكامل</span>
                            <ArrowLeft className="h-4 w-4" />
                        </Link>
                    </div>

                    <div className="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        {topCities.map((city) => (
                            <Link
                                key={city.id}
                                to={`/search?city_id=${city.id}`}
                                className="group relative flex items-center justify-between overflow-hidden rounded-2xl border border-[#E5E7EB] bg-white p-5 shadow-xs transition-[transform,border-color,box-shadow] duration-200 hover:-translate-y-0.5 hover:border-[#19326A]/40 hover:shadow-md"
                            >
                                <div className="flex items-center gap-3.5">
                                    <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#EEF2FA] text-[#19326A] transition-colors group-hover:bg-[#19326A] group-hover:text-white">
                                        <MapPin className="h-5 w-5" />
                                    </span>
                                    <div>
                                        <p className="text-base font-extrabold text-[#19326A]">{city.name}</p>
                                        <p className="mt-0.5 text-xs font-bold text-[#E68A2E] tabular-nums">
                                            {Number(city.ads_count || 0)} إعلان متاح
                                        </p>
                                    </div>
                                </div>
                                <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-zinc-50 text-zinc-400 transition group-hover:-translate-x-0.5 group-hover:bg-[#EEF2FA] group-hover:text-[#19326A]">
                                    <ArrowLeft className="h-4 w-4" />
                                </span>
                            </Link>
                        ))}
                    </div>
                </section>
            )}
        </div>
    );
}
