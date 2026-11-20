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
            {/* Hero Section matching Home.png + Hero Building Image */}
            <section className="relative overflow-hidden rounded-b-[2.5rem] bg-gradient-to-b from-[#1A3570] via-[#172E63] to-[#112452] pb-16 pt-12 text-white shadow-lg sm:pb-24 sm:pt-16">
                <img
                    src="/images/hero-villa.jpg"
                    alt=""
                    aria-hidden="true"
                    className="pointer-events-none absolute bottom-0 end-0 hidden h-[85%] w-[34%] object-cover opacity-35 mix-blend-luminosity lg:block"
                    style={{ maskImage: 'linear-gradient(to left, black 40%, transparent 100%)' }}
                />

                <div className="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="mx-auto max-w-3xl text-center">
                        <span className="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-4 py-1 text-xs font-bold text-slate-100 backdrop-blur-xs">
                            <ShieldCheck className="h-3.5 w-3.5 text-[#E68A2E]" />
                            المنصة الأولى للإيجارات في المنطقة
                        </span>
                        <h1 className="mt-4 text-3xl font-extrabold leading-tight sm:text-5xl">
                            ابحث عن أفضل الإيجارات بسهولة
                        </h1>
                        <p className="mt-3 text-sm text-slate-200 sm:text-base">
                            منصتك الموثوقة للعثور على أفضل العقارات والسيارات والفنادق وسكن للمغتربين للإيجار
                        </p>
                    </div>

                    {/* Centered Pill Search Bar */}
                    <form
                        onSubmit={handleSearchSubmit}
                        className="mx-auto mt-8 flex max-w-4xl flex-col items-stretch gap-2 rounded-3xl bg-white p-2.5 text-[#18181B] shadow-2xl sm:flex-row sm:items-center sm:rounded-full"
                    >
                        <select
                            value={searchMp}
                            onChange={(e) => setSearchMp(e.target.value)}
                            className="h-11 rounded-full bg-[#F8F9FC] px-4 text-sm font-bold text-[#19326A] outline-none sm:w-44"
                        >
                            <option value="">كل الفئات</option>
                            {marketplaces.map((mp) => (
                                <option key={mp.id} value={mp.slug}>
                                    {mp.name}
                                </option>
                            ))}
                        </select>

                        <select
                            value={searchCity}
                            onChange={(e) => setSearchCity(e.target.value)}
                            className="h-11 rounded-full bg-[#F8F9FC] px-4 text-sm font-semibold text-zinc-700 outline-none sm:w-40"
                        >
                            <option value="">كل المدن</option>
                            {cities.map((c) => (
                                <option key={c.id} value={c.id}>
                                    {c.name}
                                </option>
                            ))}
                        </select>

                        <input
                            type="text"
                            value={searchQ}
                            onChange={(e) => setSearchQ(e.target.value)}
                            placeholder="المدينة أو المنطقة أو اسم الوحدة..."
                            className="h-11 flex-1 bg-transparent px-4 text-sm outline-none"
                        />

                        <button
                            type="submit"
                            className="flex h-11 items-center justify-center gap-1.5 rounded-full bg-[#19326A] px-7 text-sm font-bold text-white transition hover:bg-[#122550]"
                        >
                            <Search className="h-4 w-4" />
                            <span>بحث</span>
                        </button>
                    </form>

                    {/* Popular Search Chips matching Hero design */}
                    <div className="mx-auto mt-5 flex max-w-3xl flex-wrap items-center justify-center gap-2 text-xs">
                        <span className="text-slate-300">الأكثر بحثاً:</span>
                        {['شقق في القاهرة', 'فيلات كمبوند', 'شاليهات الساحل', 'غرف للطلبة'].map((chip) => (
                            <button
                                key={chip}
                                type="button"
                                onClick={() => navigate(`/search?q=${encodeURIComponent(chip)}`)}
                                className="rounded-full border border-white/20 bg-white/10 px-3 py-1 font-semibold text-white transition hover:bg-white/20"
                            >
                                {chip}
                            </button>
                        ))}
                    </div>
                </div>
            </section>

            {/* New Business Features Strip */}
            <section className="mx-auto -mt-8 max-w-6xl px-4 sm:px-6 lg:px-8">
                <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    {[
                        { to: '/rooms', title: 'إيجار بالغرفة', desc: 'توافق ذكي وعقد موثق', icon: BedDouble },
                        { to: '/matching', title: 'التطابق الذكي', desc: 'أقرب 10 شقق لميزانيتك', icon: Sparkles },
                        { to: '/b2b', title: 'سكن الشركات B2B', desc: 'أسبوعي وشهري بفاتورة موحدة', icon: Building2 },
                        { to: '/credit-score', title: 'التقييم الائتماني', desc: 'خصومات وتقسيط التأمين', icon: TrendingUp },
                    ].map((item) => (
                        <Link
                            key={item.to}
                            to={item.to}
                            className="flex items-center gap-3 rounded-2xl border border-[#E5E7EB] bg-white p-3.5 shadow-sm transition hover:-translate-y-0.5 hover:border-[#19326A] hover:shadow-md"
                        >
                            <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#EEF2FA] text-[#19326A]">
                                <item.icon className="h-5 w-5" />
                            </span>
                            <div className="min-w-0">
                                <p className="truncate text-xs font-extrabold text-[#18181B] sm:text-sm">{item.title}</p>
                                <p className="truncate text-[11px] text-zinc-500">{item.desc}</p>
                            </div>
                        </Link>
                    ))}
                </div>
            </section>

            {/* Featured Ads Section matching Home.png */}
            <section className="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div className="text-center">
                    <h2 className="text-2xl font-extrabold text-[#18181B] sm:text-3xl">
                        الإعلانات <span className="text-[#E68A2E]">المميزة</span>
                    </h2>
                    <p className="mt-1.5 text-sm text-zinc-500">اكتشف أفضل الإعلانات المختارة بعناية من قبل خبرائنا</p>

                    <div className="mt-5 inline-flex flex-wrap justify-center gap-1.5 rounded-2xl border border-[#E5E7EB] bg-white p-1.5 shadow-xs">
                        <button
                            type="button"
                            onClick={() => setActiveMpSlug('all')}
                            className={`rounded-xl px-4 py-1.5 text-xs font-bold transition ${
                                activeMpSlug === 'all' ? 'bg-[#19326A] text-white' : 'text-zinc-600 hover:bg-zinc-100'
                            }`}
                        >
                            الكل
                        </button>
                        {marketplaces.map((mp) => (
                            <button
                                key={mp.id}
                                type="button"
                                onClick={() => setActiveMpSlug(mp.slug)}
                                className={`rounded-xl px-4 py-1.5 text-xs font-bold transition ${
                                    activeMpSlug === mp.slug ? 'bg-[#19326A] text-white' : 'text-zinc-600 hover:bg-zinc-100'
                                }`}
                            >
                                {mp.name}
                            </button>
                        ))}
                    </div>
                </div>

                <div className="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    {loading
                        ? Array.from({ length: 8 }).map((_, i) => <SkeletonCard key={i} />)
                        : filteredFeatured.slice(0, 12).map((ad, idx) => <AdCard key={ad.id} ad={ad} index={idx} />)}
                </div>

                <div className="mt-8 text-center">
                    <Link
                        to="/search"
                        className="inline-flex items-center gap-2 rounded-full bg-[#19326A] px-7 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-[#122550]"
                    >
                        <span>عرض المزيد</span>
                        <ArrowLeft className="h-4 w-4" />
                    </Link>
                </div>
            </section>

            {/* Featured Partners */}
            {homeData?.featured_partners?.length > 0 && (
                <section className="border-y border-[#E5E7EB] bg-white py-10">
                    <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                        <h2 className="text-center text-2xl font-extrabold text-[#18181B]">
                            شركاؤنا <span className="text-[#E68A2E]">المميزون</span>
                        </h2>
                        <div className="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-6">
                            {homeData.featured_partners.map((partner) => (
                                <Link
                                    key={partner.id}
                                    to={partner.vendor_profile_id ? `/vendors/${partner.vendor_profile_id}` : '#'}
                                    className="flex h-20 items-center justify-center rounded-2xl border border-[#E5E7EB] bg-[#F8F9FC] p-3 text-center text-sm font-bold text-[#19326A] transition hover:border-[#19326A]"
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

            {/* Browse By Dynamic Category */}
            {(homeData?.ads_by_marketplace || []).length > 0 && (
                <section className="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                    <h2 className="text-center text-2xl font-extrabold text-[#18181B] sm:text-3xl">
                        تصفح <span className="text-[#E68A2E]">حسب الفئة</span>
                    </h2>

                    <div className="mt-8 space-y-12">
                        {(homeData?.ads_by_marketplace || []).map((group) => (
                            <div key={group.marketplace_id || group.slug}>
                                <h3 className="text-xl font-extrabold text-[#18181B]">{group.name}</h3>
                                <div className="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                                    {(group.ads || []).slice(0, 4).map((ad, idx) => (
                                        <AdCard key={ad.id} ad={ad} index={idx} />
                                    ))}
                                </div>
                                <div className="mt-6 text-center">
                                    <Link
                                        to={`/m/${group.slug}`}
                                        className="inline-flex items-center gap-2 rounded-full bg-[#19326A] px-6 py-2 text-xs font-bold text-white transition hover:bg-[#122550]"
                                    >
                                        <span>عرض المزيد من {group.name}</span>
                                        <ArrowLeft className="h-3.5 w-3.5" />
                                    </Link>
                                </div>
                            </div>
                        ))}
                    </div>
                </section>
            )}

            {/* Latest Nearby / Cities Strip */}
            {cities.length > 0 && (
                <section className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                    <h2 className="text-center text-2xl font-extrabold text-[#18181B]">
                        تصفح أحدث الإعلانات في <span className="text-[#E68A2E]">أقرب المناطق ليك</span>
                    </h2>
                    <div className="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
                        {cities.slice(0, 3).map((city) => (
                            <Link
                                key={city.id}
                                to={`/search?city_id=${city.id}`}
                                className="group relative flex h-44 items-end overflow-hidden rounded-2xl bg-[#19326A] p-5 text-white shadow-md"
                            >
                                <img
                                    src="/images/hero-villa.jpg"
                                    alt={city.name}
                                    loading="lazy"
                                    className="absolute inset-0 h-full w-full object-cover opacity-50 transition-transform duration-300 group-hover:scale-105"
                                />
                                <div className="absolute inset-0 bg-gradient-to-t from-[#0E1B3D]/90 via-[#0E1B3D]/30 to-transparent" />
                                <div className="relative flex w-full items-center justify-between">
                                    <div>
                                        <p className="text-lg font-extrabold">{city.name}</p>
                                        <p className="text-xs text-slate-200">استكشف الإعلانات المتاحة الآن</p>
                                    </div>
                                    <MapPin className="h-5 w-5 text-[#E68A2E]" />
                                </div>
                            </Link>
                        ))}
                    </div>
                </section>
            )}
        </div>
    );
}
