import React, { useEffect, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import {
    ArrowLeft,
    BedDouble,
    Building2,
    MapPin,
    Search,
    ShieldCheck,
    Sparkles,
    TrendingUp,
} from 'lucide-react';
import { publicApi } from '../../api/modules/publicApi';
import { useAppConfig } from '../../contexts/AppContext';
import AdCard from '../../components/ui/AdCard';
import SkeletonCard from '../../components/ui/SkeletonCard';

export default function HomePage() {
    const navigate = useNavigate();
    const { marketplaces, cities } = useAppConfig();
    const [homeData, setHomeData] = useState(null);
    const [loading, setLoading] = useState(true);
    const [activeMpSlug, setActiveMpSlug] = useState('all');

    const [searchQ, setSearchQ] = useState('');
    const [searchCity, setSearchCity] = useState('');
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
        if (searchCity) params.set('city_id', searchCity);
        if (searchMp) {
            navigate(`/m/${searchMp}?${params.toString()}`);
            return;
        }
        navigate(`/search?${params.toString()}`);
    };

    const featuredAds = homeData?.featured_ads || [];
    const filteredFeatured =
        activeMpSlug === 'all'
            ? featuredAds
            : featuredAds.filter((ad) => ad.marketplace_slug === activeMpSlug);

    return (
        <div>
            {/* Hero Section */}
            <section className="relative overflow-hidden bg-[#0F5132] py-14 text-white sm:py-20">
                <div className="absolute inset-0 bg-[radial-gradient(circle_at_top_left,rgba(217,119,6,0.18),transparent_45%)]" />
                <div className="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="mx-auto max-w-3xl text-center">
                        <span className="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3.5 py-1 text-xs font-bold text-[#FDE68A]">
                            <ShieldCheck className="h-3.5 w-3.5" />
                            المنصة الأولى المتخصصة في الإيجارات فقط في مصر
                        </span>
                        <h1 className="mt-4 text-3xl font-extrabold leading-tight sm:text-5xl">
                            ابحث عن أفضل الإيجارات بسهولة وأمان
                        </h1>
                        <p className="mt-3 text-sm text-emerald-100 sm:text-base">
                            عقارات، غرف بضمان المنصة، سكن شركات B2B، سيارات، فنادق، ومشروعات — بتوثيق المالك المباشر وتقييم ائتماني.
                        </p>
                    </div>

                    {/* Smart Search Bar */}
                    <form
                        onSubmit={handleSearchSubmit}
                        className="mx-auto mt-8 grid max-w-4xl grid-cols-1 gap-2.5 rounded-2xl bg-white p-3 text-[#18181B] shadow-xl sm:grid-cols-12"
                    >
                        <div className="sm:col-span-3">
                            <select
                                value={searchMp}
                                onChange={(e) => setSearchMp(e.target.value)}
                                className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-sm font-semibold outline-none focus:border-[#0F5132]"
                            >
                                <option value="">كل الأسواق</option>
                                {marketplaces.map((mp) => (
                                    <option key={mp.id} value={mp.slug}>
                                        {mp.name}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div className="sm:col-span-3">
                            <select
                                value={searchCity}
                                onChange={(e) => setSearchCity(e.target.value)}
                                className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-sm font-semibold outline-none focus:border-[#0F5132]"
                            >
                                <option value="">كل المدن</option>
                                {cities.map((c) => (
                                    <option key={c.id} value={c.id}>
                                        {c.name}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div className="sm:col-span-4">
                            <input
                                type="text"
                                value={searchQ}
                                onChange={(e) => setSearchQ(e.target.value)}
                                placeholder="اكتب المنطقة أو المواصفات..."
                                className="h-11 w-full rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3.5 text-sm outline-none focus:border-[#0F5132]"
                            />
                        </div>

                        <div className="sm:col-span-2">
                            <button
                                type="submit"
                                className="flex h-11 w-full items-center justify-center gap-1.5 rounded-xl bg-[#D97706] px-4 text-sm font-bold text-white transition hover:bg-[#B45309]"
                            >
                                <Search className="h-4 w-4" />
                                <span>بحث</span>
                            </button>
                        </div>
                    </form>

                    {/* Quick Feature Pills */}
                    <div className="mx-auto mt-6 flex max-w-4xl flex-wrap items-center justify-center gap-2.5">
                        <Link
                            to="/rooms"
                            className="inline-flex items-center gap-1.5 rounded-xl bg-white/10 px-3.5 py-2 text-xs font-bold text-white transition hover:bg-white/20"
                        >
                            <BedDouble className="h-4 w-4 text-[#FDE68A]" />
                            سوق إيجار بالغرفة
                        </Link>
                        <Link
                            to="/matching"
                            className="inline-flex items-center gap-1.5 rounded-xl bg-white/10 px-3.5 py-2 text-xs font-bold text-white transition hover:bg-white/20"
                        >
                            <Sparkles className="h-4 w-4 text-[#FDE68A]" />
                            التطابق الذكي (أقرب 10 وحدات)
                        </Link>
                        <Link
                            to="/b2b"
                            className="inline-flex items-center gap-1.5 rounded-xl bg-white/10 px-3.5 py-2 text-xs font-bold text-white transition hover:bg-white/20"
                        >
                            <Building2 className="h-4 w-4 text-[#FDE68A]" />
                            سكن الشركات B2B
                        </Link>
                        <Link
                            to="/credit-score"
                            className="inline-flex items-center gap-1.5 rounded-xl bg-white/10 px-3.5 py-2 text-xs font-bold text-white transition hover:bg-white/20"
                        >
                            <TrendingUp className="h-4 w-4 text-[#FDE68A]" />
                            التقييم الائتماني الإيجاري
                        </Link>
                    </div>
                </div>
            </section>

            {/* Dynamic Marketplaces Strip */}
            {marketplaces.length > 0 && (
                <section className="mx-auto max-w-7xl px-4 pt-10 sm:px-6 lg:px-8">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <h2 className="text-xl font-extrabold text-[#18181B]">تصفح حسب السوق</h2>
                        <Link to="/search" className="text-sm font-bold text-[#0F5132] hover:underline">
                            عرض كل الإعلانات
                        </Link>
                    </div>
                    <div className="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6">
                        {marketplaces.map((mp) => (
                            <Link
                                key={mp.id}
                                to={`/m/${mp.slug}`}
                                className="flex flex-col items-center justify-center rounded-2xl border border-[#E5E7EB] bg-white p-4 text-center transition hover:border-[#0F5132] hover:shadow-md"
                            >
                                <span className="text-sm font-bold text-[#18181B]">{mp.name}</span>
                                {mp.ads_count !== undefined && (
                                    <span className="mt-1 text-xs text-zinc-500 tabular-nums">{mp.ads_count} إعلان</span>
                                )}
                            </Link>
                        ))}
                    </div>
                </section>
            )}

            {/* Featured Ads */}
            <section className="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div className="flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <h2 className="text-2xl font-extrabold text-[#18181B]">
                            الإعلانات <span className="text-[#D97706]">المميزة</span>
                        </h2>
                        <p className="mt-1 text-sm text-zinc-500">أفضل الوحدات والخدمات المختارة بعناية</p>
                    </div>

                    <div className="flex flex-wrap gap-1.5">
                        <button
                            type="button"
                            onClick={() => setActiveMpSlug('all')}
                            className={`rounded-xl px-3.5 py-1.5 text-xs font-bold transition ${
                                activeMpSlug === 'all'
                                    ? 'bg-[#0F5132] text-white'
                                    : 'border border-[#E5E7EB] bg-white text-zinc-700 hover:border-[#0F5132]'
                            }`}
                        >
                            الكل
                        </button>
                        {marketplaces.slice(0, 5).map((mp) => (
                            <button
                                key={mp.id}
                                type="button"
                                onClick={() => setActiveMpSlug(mp.slug)}
                                className={`rounded-xl px-3.5 py-1.5 text-xs font-bold transition ${
                                    activeMpSlug === mp.slug
                                        ? 'bg-[#0F5132] text-white'
                                        : 'border border-[#E5E7EB] bg-white text-zinc-700 hover:border-[#0F5132]'
                                }`}
                            >
                                {mp.name}
                            </button>
                        ))}
                    </div>
                </div>

                <div className="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    {loading
                        ? Array.from({ length: 8 }).map((_, i) => <SkeletonCard key={i} />)
                        : filteredFeatured.slice(0, 8).map((ad, idx) => <AdCard key={ad.id} ad={ad} index={idx} />)}
                </div>
            </section>

            {/* Featured Partners */}
            {homeData?.featured_partners?.length > 0 && (
                <section className="border-y border-[#E5E7EB] bg-white py-10">
                    <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                        <h2 className="text-center text-xl font-extrabold text-[#18181B]">
                            شركاؤنا <span className="text-[#D97706]">المميزون</span>
                        </h2>
                        <div className="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-6">
                            {homeData.featured_partners.map((partner) => (
                                <Link
                                    key={partner.id}
                                    to={partner.vendor_profile_id ? `/vendors/${partner.vendor_profile_id}` : '#'}
                                    className="flex h-20 items-center justify-center rounded-2xl border border-[#E5E7EB] bg-[#FAF9F6] p-3 text-center text-sm font-bold text-zinc-700 transition hover:border-[#0F5132]"
                                >
                                    {partner.logo ? (
                                        <img src={partner.logo} alt={partner.name} className="max-h-12 object-contain" loading="lazy" />
                                    ) : (
                                        <span>{partner.name}</span>
                                    )}
                                </Link>
                            ))}
                        </div>
                    </div>
                </section>
            )}

            {/* Dynamic Ads By Marketplace */}
            {(homeData?.ads_by_marketplace || []).map((group) => (
                <section key={group.marketplace_id || group.slug} className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                    <div className="flex items-center justify-between gap-4">
                        <h3 className="text-xl font-extrabold text-[#18181B]">{group.name}</h3>
                        <Link
                            to={`/m/${group.slug}`}
                            className="inline-flex items-center gap-1 text-sm font-bold text-[#0F5132] hover:underline"
                        >
                            <span>عرض المزيد</span>
                            <ArrowLeft className="h-4 w-4" />
                        </Link>
                    </div>
                    <div className="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                        {(group.ads || []).slice(0, 4).map((ad, idx) => (
                            <AdCard key={ad.id} ad={ad} index={idx} />
                        ))}
                    </div>
                </section>
            ))}

            {/* Latest Nearby Ads */}
            {homeData?.latest_nearby_ads?.length > 0 && (
                <section className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                    <div className="flex items-center gap-2">
                        <MapPin className="h-5 w-5 text-[#D97706]" />
                        <h3 className="text-xl font-extrabold text-[#18181B]">أحدث الإعلانات في أقرب المناطق</h3>
                    </div>
                    <div className="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                        {homeData.latest_nearby_ads.slice(0, 8).map((ad, idx) => (
                            <AdCard key={ad.id} ad={ad} index={idx} />
                        ))}
                    </div>
                </section>
            )}
        </div>
    );
}
