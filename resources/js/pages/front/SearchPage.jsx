import React, { useEffect, useState } from 'react';
import { useSearchParams, useNavigate } from 'react-router-dom';
import { Search, Sparkles } from 'lucide-react';
import { publicApi } from '../../api/modules/publicApi';
import { featuresApi } from '../../api/modules/featuresApi';
import { useAppConfig } from '../../contexts/AppContext';
import { useAuth } from '../../contexts/AuthContext';
import AdCard from '../../components/ui/AdCard';
import SkeletonCard from '../../components/ui/SkeletonCard';
import Pagination from '../../components/ui/Pagination';

export default function SearchPage() {
    const [searchParams, setSearchParams] = useSearchParams();
    const navigate = useNavigate();
    const { cities, marketplaces } = useAppConfig();
    const { user } = useAuth();

    const [q, setQ] = useState(searchParams.get('q') || '');
    const [cityId, setCityId] = useState(searchParams.get('city_id') || '');
    const [marketplaceId, setMarketplaceId] = useState(searchParams.get('marketplace_id') || '');
    const [priceMax, setPriceMax] = useState(searchParams.get('price_max') || '');
    const [page, setPage] = useState(Number(searchParams.get('page') || 1));

    const [ads, setAds] = useState([]);
    const [meta, setMeta] = useState(null);
    const [loading, setLoading] = useState(true);
    const [savedMsg, setSavedMsg] = useState('');

    useEffect(() => {
        setLoading(true);
        const params = {};
        if (q.trim()) params.q = q.trim();
        if (cityId) params.city_id = cityId;
        if (marketplaceId) params.marketplace_id = marketplaceId;
        if (priceMax) params.price_max = priceMax;
        params.page = page;

        publicApi
            .search(params)
            .then((res) => {
                setAds(res?.data || []);
                setMeta(res?.meta || null);
            })
            .catch(() => setAds([]))
            .finally(() => setLoading(false));
    }, [q, cityId, marketplaceId, priceMax, page]);

    const handleSubmit = (e) => {
        e.preventDefault();
        setPage(1);
        const next = {};
        if (q.trim()) next.q = q.trim();
        if (cityId) next.city_id = cityId;
        if (marketplaceId) next.marketplace_id = marketplaceId;
        if (priceMax) next.price_max = priceMax;
        setSearchParams(next);
    };

    const saveAsMatchProfile = async () => {
        if (!user) {
            navigate('/login');
            return;
        }
        try {
            await featuresApi.createMatchProfile({
                title: q.trim() || 'تنبيه بحث مخصص',
                city_id: cityId ? Number(cityId) : null,
                budget_max: priceMax ? Number(priceMax) : null,
                instant_alerts: true,
            });
            setSavedMsg('تم حفظ البحث كملف تطابق ذكي مع تفعيل التنبيهات الفورية.');
        } catch {
            setSavedMsg('تعذر حفظ ملف التطابق.');
        }
    };

    return (
        <div className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <form
                onSubmit={handleSubmit}
                className="grid grid-cols-1 gap-3 rounded-2xl border border-[#E5E7EB] bg-white p-4 shadow-xs sm:grid-cols-12"
            >
                <input
                    type="text"
                    value={q}
                    onChange={(e) => setQ(e.target.value)}
                    placeholder="ابحث بالكلمات المفتاحية أو المنطقة..."
                    className="h-11 rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3.5 text-sm outline-none focus:border-[#0F5132] sm:col-span-4"
                />
                <select
                    value={marketplaceId}
                    onChange={(e) => setMarketplaceId(e.target.value)}
                    className="h-11 rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-sm outline-none sm:col-span-3"
                >
                    <option value="">كل الأسواق</option>
                    {marketplaces.map((m) => (
                        <option key={m.id} value={m.id}>{m.name}</option>
                    ))}
                </select>
                <select
                    value={cityId}
                    onChange={(e) => setCityId(e.target.value)}
                    className="h-11 rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-sm outline-none sm:col-span-2"
                >
                    <option value="">كل المدن</option>
                    {cities.map((c) => (
                        <option key={c.id} value={c.id}>{c.name}</option>
                    ))}
                </select>
                <input
                    type="number"
                    value={priceMax}
                    onChange={(e) => setPriceMax(e.target.value)}
                    placeholder="أقصى ميزانية"
                    className="h-11 rounded-xl border border-[#E5E7EB] bg-[#FAF9F6] px-3 text-sm outline-none sm:col-span-2"
                />
                <button
                    type="submit"
                    className="flex h-11 items-center justify-center gap-1.5 rounded-xl bg-[#0F5132] px-4 text-sm font-bold text-white hover:bg-[#0B3E26] sm:col-span-1"
                >
                    <Search className="h-4 w-4" />
                </button>
            </form>

            <div className="mt-4 flex flex-wrap items-center justify-between gap-3">
                <p className="text-sm font-bold text-zinc-700 tabular-nums">
                    النتائج: {meta?.total ?? ads.length} إعلان
                </p>
                <button
                    type="button"
                    onClick={saveAsMatchProfile}
                    className="inline-flex items-center gap-1.5 rounded-xl border border-[#D97706] bg-[#FEF3C7] px-3.5 py-2 text-xs font-bold text-[#B45309] transition hover:bg-[#FDE68A]"
                >
                    <Sparkles className="h-4 w-4" />
                    حفظ البحث وتفعيل تنبيهات النزول
                </button>
            </div>

            {savedMsg && (
                <div className="mt-3 rounded-xl bg-[#E8F5EE] px-4 py-2.5 text-xs font-bold text-[#0F5132]">
                    {savedMsg}
                </div>
            )}

            <div className="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                {loading
                    ? Array.from({ length: 8 }).map((_, i) => <SkeletonCard key={i} />)
                    : ads.map((ad, idx) => <AdCard key={ad.id} ad={ad} index={idx} />)}
            </div>

            <Pagination meta={meta} onPageChange={setPage} />
        </div>
    );
}
